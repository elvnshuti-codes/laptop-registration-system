<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DelegationRequest;
use App\Models\Employee;
use App\Models\StaffEntry;
use App\Support\Checkpoint;
use App\Support\Phone;
use App\Support\Sms;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

// At Entry: someone arrives with a delegation code to check a staff member's gadgets in or out for them.
class DelegatedEntryController extends Controller
{
    private function location(): string
    {
        return Checkpoint::staffLocation(auth()->user());
    }

    // Type or scan the code. Requests still waiting are listed below the box.
    public function index(Request $request)
    {
        $typed = strtoupper(preg_replace('/\s+/', '', (string) $request->query('code')));

        if ($typed !== '') {
            $key = 'delegation-lookup:' . $request->user()->id;

            if (RateLimiter::tooManyAttempts($key, 10)) {
                return redirect()->route('entry.delegated.index')
                    ->withErrors(['code' => 'Too many wrong codes. Wait a few minutes, or ask an Administrator.']);
            }

            $found = DelegationRequest::waiting()->where('code', $typed)->first();

            if (! $found) {
                RateLimiter::hit($key, 300);
                AuditLog::record('delegation_code_wrong', 'Typed a delegation code that matched no waiting request.', ['code' => $typed]);

                $old = DelegationRequest::where('code', $typed)->first();
                $why = match (true) {
                    $old === null => 'That code does not match any request. Check it and try again.',
                    $old->status === 'used' => 'That code was already used.',
                    $old->status === 'cancelled' => 'The staff member cancelled that request.',
                    default => 'That code has expired (codes work for 8 hours). The staff member must make a new request.',
                };

                return redirect()->route('entry.delegated.index')->withErrors(['code' => $why]);
            }

            RateLimiter::clear($key);
            session()->put("delegation_code_ok.{$found->id}", now()->timestamp);
            session()->forget("delegation_id_ok.{$found->id}");

            return redirect()->route('entry.delegated.show', $found);
        }

        $waiting = DelegationRequest::waiting()->count();

        return view('entry.delegated.index', compact('waiting'));
    }

    // The request: who, who is collecting, which gadgets. The officer checks the ID and scans the stickers.
    public function show(DelegationRequest $delegation)
    {
        if (! $delegation->isWaiting()) {
            return redirect()->route('entry.delegated.index')
                ->withErrors(['code' => 'That request is no longer waiting (' . strtolower($delegation->statusLabel()) . ').']);
        }

        if (! $this->codeGiven($delegation)) {
            return redirect()->route('entry.delegated.index')
                ->withErrors(['code' => 'Type the delegation code first.']);
        }

        $delegation->load(['employee', 'delegateEmployee', 'devices.device']);

        return view('entry.delegated.show', [
            'd' => $delegation,
            'idOk' => $this->idChecked($delegation),
            'idLocked' => RateLimiter::tooManyAttempts('delegation-id:' . $delegation->id, 5),
        ]);
    }

    // Step 2: the ID of the person at the desk, scanned or typed, must be the one given in the request.
    public function verifyId(Request $request, DelegationRequest $delegation)
    {
        if (! $delegation->isWaiting() || ! $this->codeGiven($delegation)) {
            return redirect()->route('entry.delegated.index')->withErrors(['code' => 'Type the delegation code first.']);
        }

        $request->validate(['id_number' => 'required|string|max:60'], ['id_number.required' => "Scan or type the number on the delegate's ID."]);

        $key = 'delegation-id:' . $delegation->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['id_number' => 'Too many ID numbers that do not match. Do not hand over any gadget. Send this person to the IT department, or ask an Administrator.']);
        }

        $delegation->loadMissing('delegateEmployee');
        $expected = $delegation->delegate_type === 'staff'
            ? ($delegation->delegateEmployee?->employee_id_number ?? '')
            : (string) $delegation->delegate_id_number;

        $norm = fn ($v) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $v));

        if ($norm($expected) === '' || $norm($request->input('id_number')) !== $norm($expected)) {
            RateLimiter::hit($key, 900);
            AuditLog::record('delegation_id_mismatch', "The ID typed at Entry did not match the delegate in request {$delegation->code}.", ['request_id' => $delegation->id]);

            return back()->withErrors(['id_number' => 'That ID number does not match the person named in the request. Check the document and try again.']);
        }

        RateLimiter::clear($key);
        session()->put("delegation_id_ok.{$delegation->id}", now()->timestamp);
        AuditLog::record('delegation_id_verified', "Delegate ID matched for request {$delegation->code}.", ['request_id' => $delegation->id]);

        return redirect()->route('entry.delegated.show', $delegation);
    }

    // The code was typed in the last 30 minutes.
    private function codeGiven(DelegationRequest $d): bool
    {
        return now()->timestamp - (int) session("delegation_code_ok.{$d->id}", 0) < 1800;
    }

    // The ID was matched in the last 30 minutes.
    private function idChecked(DelegationRequest $d): bool
    {
        return now()->timestamp - (int) session("delegation_id_ok.{$d->id}", 0) < 1800;
    }

    public function complete(Request $request, DelegationRequest $delegation)
    {
        // The code and the delegate's ID must both have been given at this desk, in this order.
        if (! $this->codeGiven($delegation) || ! $this->idChecked($delegation)) {
            return redirect()->route('entry.delegated.index')
                ->withErrors(['code' => "Start again: type the code, then check the delegate's ID."]);
        }

        $data = $request->validate([
            'codes' => 'required|array|min:1',
            'codes.*' => 'string|max:60',
            'phone' => 'nullable|string|max:25',
        ], [
            'codes.required' => 'Scan at least one gadget sticker.',
        ]);

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = Phone::normalize($data['phone']);
            if ($phone === null) {
                return back()->withInput()->withErrors(['phone' => 'That mobile number is not valid. Example: 0772 123456 or +256 772 123456.']);
            }
        }

        $codes = array_values(array_unique(array_map(fn ($c) => strtoupper(trim($c)), $data['codes'])));
        $result = null;

        try {
            $result = DB::transaction(function () use ($request, $delegation, $codes, $phone) {
                $d = DelegationRequest::whereKey($delegation->id)->lockForUpdate()->first();

                if (! $d->isWaiting()) {
                    throw new \DomainException('This request is no longer waiting (' . strtolower($d->statusLabel()) . ').');
                }

                $employee = Employee::whereKey($d->employee_id)->lockForUpdate()->first();
                if (! $employee->is_active) {
                    throw new \DomainException('This staff member is no longer active.');
                }

                // Only the gadgets named in the request, and only by their stickers.
                $requested = $d->devices()->with('device')->get()
                    ->keyBy(fn ($row) => strtoupper($row->device->sticker_code));

                foreach ($codes as $code) {
                    if (! $requested->has($code)) {
                        throw new \DomainException("{$code} is not one of the gadgets in this request. Check the sticker.");
                    }
                }

                $devices = collect($codes)->map(fn ($code) => $requested[$code]->device);

                $out = $d->direction === 'in'
                    ? $this->checkIn($request, $employee, $devices, $phone)
                    : $this->checkOut($request, $employee, $devices, $d);

                $d->forceFill(['status' => 'used', 'used_at' => now(), 'used_by' => $request->user()->id])->save();

                $who = $d->delegate_type === 'staff'
                    ? ($d->delegateEmployee?->name ?? $d->delegate_name)
                    : $d->delegate_name;

                AuditLog::record(
                    'delegation_used',
                    "{$d->directionLabel()} of {$employee->name}'s gadgets by {$who} with code {$d->code}.",
                    ['request_id' => $d->id, 'employee_id' => $employee->id, 'devices' => $devices->map->label()->all()]
                );

                return $out + ['who' => $who, 'employee' => $employee, 'direction' => $d->direction, 'devices' => $devices];
            });
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['codes' => $e->getMessage()]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return back()->withErrors(['codes' => 'This person, or one of these devices, is already checked in.']);
            }

            throw $e;
        }

        session()->forget(["delegation_code_ok.{$delegation->id}", "delegation_id_ok.{$delegation->id}"]);

        $this->tellOwner($result);

        $employee = $result['employee'];

        if ($result['direction'] === 'in') {
            return redirect()->route('entry.staff.ticket', $result['entry'])
                ->with('success', "{$employee->name}'s gadgets were checked in by {$result['who']}. Print the ticket and give it to the delegate.");
        }

        return redirect()->route('entry.staff-out.slip', [
            'ids' => '',
            'rows' => implode(',', $result['rowIds']),
            'emp' => $employee->id,
        ])->with('success', "{$employee->name}'s gadgets were checked out by {$result['who']}.");
    }

    // Same rules as the normal staff check-in, applied to the owner's entry.
    private function checkIn(Request $request, Employee $employee, $devices, ?string $phone): array
    {
        $open = StaffEntry::with('devices.device')->where('employee_id', $employee->id)
            ->whereNull('checked_out_at')->lockForUpdate()->first();

        if ($open) {
            if ($open->location !== $this->location()) {
                throw new \DomainException('This person is checked in at ' . ucfirst($open->location) . '. Add or check out their devices there.');
            }

            $insideRows = $open->devices->filter(fn ($row) => $row->open_device_id)
                ->each(fn ($row) => $row->setRelation('entry', $open))->keyBy('staff_device_id');

            foreach ($devices as $device) {
                if ($insideRows->has($device->id)) {
                    throw new \DomainException("{$device->label()} is already checked in on this entry.");
                }
            }

            $blocking = $insideRows->filter(fn ($row) => $row->isFromEarlierDay() && ! $row->left_reason);
            if ($blocking->isNotEmpty()) {
                throw new \DomainException('Refused: not checked out since ' . $open->checked_in_at->format('d M Y, H:i')
                    . '. Still marked inside with no reason: ' . $blocking->map(fn ($row) => $row->device->label())->implode(', ')
                    . '. Keep the device, send the staff member to the IT department, and ask Admin to clear it.');
            }
        }

        foreach ($devices as $device) {
            if (! $device->is_active) {
                throw new \DomainException("{$device->label()} was retired and cannot be checked in.");
            }
            if ($device->isIssuedOpen()) {
                throw new \DomainException("{$device->label()} was issued and never checked out. Keep it and send a request to Admin.");
            }
        }

        $phone = $phone ?: $employee->phone;

        if ($open && ! $open->checked_in_at->isToday()) {
            $open->forceFill(['token' => 'ST-' . Str::upper(Str::random(10))])->save();
        }

        $code = $open ? null : StaffEntry::freshCode($employee->id);

        $entry = $open ?: StaffEntry::create([
            'token' => 'ST-' . Str::upper(Str::random(10)),
            'employee_id' => $employee->id,
            'open_employee_id' => $employee->id,
            'location' => $this->location(),
            'checked_in_by' => $request->user()->id,
            'checked_in_at' => now(),
            'checkout_code' => $code,
            'open_checkout_code' => $code,
            'phone' => $phone,
        ]);

        $updates = [];
        if (! $entry->checkout_code) {
            $fresh = StaffEntry::freshCode($employee->id);
            $updates['checkout_code'] = $fresh;
            $updates['open_checkout_code'] = $fresh;
        }
        if ($phone && $entry->phone !== $phone) {
            $updates['phone'] = $phone;
        }
        if ($updates) {
            $entry->forceFill($updates)->save();
        }
        if ($phone && $employee->phone !== $phone) {
            $employee->forceFill(['phone' => $phone])->save();
        }

        foreach ($devices as $device) {
            $existing = $entry->devices()->where('staff_device_id', $device->id)->first();

            if ($existing) {
                $existing->forceFill([
                    'open_device_id' => $device->id,
                    'checked_out_at' => null,
                    'close_reason' => null,
                    'left_reason' => null,
                    'left_note' => null,
                    'left_recorded_by' => null,
                    'left_recorded_at' => null,
                    'admin_request_id' => null,
                    'added_at' => now(),
                ])->save();
            } else {
                $entry->devices()->create([
                    'staff_device_id' => $device->id,
                    'open_device_id' => $device->id,
                    'added_at' => now(),
                ]);
            }
        }

        return ['entry' => $entry->fresh(), 'phone' => $entry->phone ?: $phone];
    }

    // Same rules as the normal staff check-out, with the delegation code in place of the check-out code.
    private function checkOut(Request $request, Employee $employee, $devices, DelegationRequest $d): array
    {
        $entry = StaffEntry::with('devices.device')->where('employee_id', $employee->id)
            ->whereNull('checked_out_at')->lockForUpdate()->first();

        if (! $entry || $entry->location !== $this->location()) {
            throw new \DomainException("{$employee->name} has no open entry at this checkpoint, so nothing can be checked out here.");
        }

        $onEntry = $entry->devices->whereNotNull('open_device_id')
            ->keyBy(fn ($row) => strtoupper($row->device->sticker_code));

        $codes = $devices->map(fn ($device) => strtoupper($device->sticker_code))->all();

        foreach ($codes as $code) {
            if (! $onEntry->has($code)) {
                throw new \DomainException("{$code} is not on {$employee->name}'s open entry here.");
            }
        }

        // Gadgets that stay inside get a reason on record: nothing stays inside without one.
        $staying = $onEntry->reject(fn ($row, $code) => in_array($code, $codes, true));
        foreach ($staying as $row) {
            if (! $row->left_reason) {
                $row->forceFill([
                    'left_reason' => 'Other',
                    'left_note' => 'Not in delegated check-out ' . $d->code,
                    'left_recorded_by' => $request->user()->id,
                    'left_recorded_at' => now(),
                ])->save();
            }
        }

        $rowIds = [];
        foreach ($codes as $code) {
            $onEntry[$code]->update(['checked_out_at' => now(), 'open_device_id' => null]);
            $rowIds[] = $onEntry[$code]->id;
        }

        if (! $entry->devices()->whereNotNull('open_device_id')->exists()) {
            $entry->update([
                'checked_out_at' => now(),
                'checked_out_by' => $request->user()->id,
                'open_employee_id' => null,
                'open_checkout_code' => null,
            ]);
        }

        return [
            'entry' => $entry,
            'rowIds' => $rowIds,
            'phone' => $entry->phone ?: $employee->phone,
            'staying' => $staying->map(fn ($row) => $row->device->label())->values()->all(),
        ];
    }

    // The owner is told by SMS. Written to the log until the SMS service is connected.
    private function tellOwner(array $r): void
    {
        try {
            $phone = $r['phone'] ?? $r['employee']->phone;
            if (! $phone) {
                return;
            }

            $gadgets = $r['devices']->map->label()->implode('; ');
            $name = $r['who'];

            if ($r['direction'] === 'in') {
                $entry = $r['entry'];
                Sms::send($phone, "UNBS: {$name} checked in your gadgets at " . ucfirst($entry->location) . ' on ' . now()->format('d M Y H:i')
                    . ". Gadgets: {$gadgets}. Check-out code: {$entry->checkout_code}. Keep it private.");
            } else {
                $still = ! empty($r['staying']) ? ' Still marked inside: ' . implode('; ', $r['staying']) . '.' : '';
                Sms::send($phone, "UNBS: {$name} checked out your gadgets on " . now()->format('d M Y H:i') . ". Gadgets: {$gadgets}.{$still}");
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}