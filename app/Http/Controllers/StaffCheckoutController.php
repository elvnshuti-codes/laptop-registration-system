<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Support\Checkpoint;
use App\Support\Sms;
use App\Models\StaffEntry;
use App\Models\StaffEntryDevice;
use App\Models\StaffIssueCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

// Check-out of staff devices at Entry. A device must leave from the checkpoint where it came in.
class StaffCheckoutController extends Controller
{
    // Why a device stays inside when its owner checks out.
    public const LEFT_REASONS = [
        'Forgot it inside',
        'Staying inside, authorised',
        'Handed to IT',
        'Lost or misplaced',
        'Other',
    ];

    // 'entry' for the Entry checkpoint, 'rig' for the Rig Officer: a device leaves from where it came in.
    private function location(): string
    {
        return Checkpoint::staffLocation(auth()->user());
    }

    // Scan a staff ticket, or search for the employee. Everyone still inside is listed.
    public function start(Request $request)
    {
        $ticket = strtoupper(trim((string) $request->query('ticket')));
        $q = trim((string) $request->query('q'));

        // The check-out code typed on its own names the entry: straight on to scanning the devices.
        $typed = strtoupper(preg_replace('/\s+/', '', (string) $request->query('code')));
        if ($typed !== '') {
            return $this->openByCode($request, $typed);
        }

        if ($ticket !== '') {
            $entry = StaffEntry::where('token', $ticket)->first();

            if (! $entry) {
                return redirect()->route('entry.staff-out.start')
                    ->withErrors(['ticket' => 'No staff ticket has that code. Scan again or search by name.']);
            }

            return redirect()->route('entry.staff-out.show', $entry->employee_id);
        }

        $results = collect();
        if ($q !== '') {
            $query = Employee::where('is_active', true);
            foreach (preg_split('/\s+/', $q) as $word) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$word}%")
                    ->orWhere('employee_id_number', 'like', "%{$word}%"));
            }
            $results = $query->orderBy('name')->limit(15)->get();
        }

        $inside = StaffEntry::with(['employee', 'devices.device'])
            ->whereNull('checked_out_at')->where('location', $this->location())->orderBy('checked_in_at')->get();

        return view('entry.staff.checkout-start', compact('q', 'results', 'inside'));
    }

    // One employee: what is on their open entry, and any device issued to them that never checked in.
    public function show(Employee $employee)
    {
        $entry = StaffEntry::with(['devices.device', 'devices.adminRequest', 'checkedInBy'])
            ->where('employee_id', $employee->id)->whereNull('checked_out_at')->first();

        $wrongPlace = $entry !== null && $entry->location !== $this->location();
        $onEntry = ($entry && ! $wrongPlace) ? $entry->devices->whereNotNull('open_device_id') : collect();
        $issued = $employee->devices()->where('is_active', true)->issuedOpen()->get();

        // Staff who are inside here must give the check-out code first (Administrators may go on without it).
        if ($this->needsCode($entry, $employee)) {
            return view('entry.staff.checkout-code', [
                'employee' => $employee,
                'entry' => $entry,
                'attemptsLeft' => max(0, 5 - (int) $entry->code_failures),
            ]);
        }

        $leftReasons = self::LEFT_REASONS;

        return view('entry.staff.checkout-show', compact('employee', 'entry', 'wrongPlace', 'onEntry', 'issued', 'leftReasons'));
    }

    public function store(Request $request, Employee $employee)
    {
        // Step one of check-out: the check-out code.
        if ($request->input('step') === 'code') {
            return $this->verifyCode($request, $employee);
        }

        $data = $request->validate([
            'codes' => 'required|array|min:1',
            'codes.*' => 'string|max:60',
        ], ['codes.required' => 'Scan at least one device sticker.']);

        $codes = array_values(array_unique(array_map(fn ($code) => strtoupper(trim($code)), $data['codes'])));

        $entry = StaffEntry::with('devices.device')
            ->where('employee_id', $employee->id)->whereNull('checked_out_at')->first();

        // The devices are only released once the code has been given (or an Administrator is signed in).
        if ($this->needsCode($entry, $employee)) {
            return redirect()->route('entry.staff-out.show', $employee);
        }

        $bypassed = $entry && $entry->location === $this->location() && $entry->checkout_code
            && ! $this->isVerified($employee->id);

        // Only an entry made at this checkpoint can be closed here.
        $onEntry = ($entry && $entry->location === $this->location())
            ? $entry->devices->whereNotNull('open_device_id')->keyBy(fn ($row) => strtoupper($row->device->sticker_code))
            : collect();

        $issued = $employee->devices()->where('is_active', true)->issuedOpen()->get()
            ->keyBy(fn ($device) => strtoupper($device->sticker_code));

        foreach ($codes as $code) {
            if (! $onEntry->has($code) && ! $issued->has($code)) {
                return back()->withErrors([
                    'codes' => "{$code} is not on this person's open entry here, and it is not a device issued to them. Check the sticker.",
                ]);
            }
        }

        // A device on the entry that is not leaving must be explained: nothing stays inside without a reason on record.
        $leftRows = $onEntry->reject(fn ($row, $code) => in_array($code, $codes, true));
        $leftInput = (array) $request->input('left', []);
        $leftData = [];

        foreach ($leftRows as $row) {
            $reason = trim((string) data_get($leftInput, $row->id . '.reason'));
            $note = trim((string) data_get($leftInput, $row->id . '.note'));
            $name = $row->device->label();

            if (! in_array($reason, self::LEFT_REASONS, true)) {
                return back()->withInput()->withErrors(['left' => "Say why {$name} is not leaving with {$employee->name}."]);
            }
            if ($reason === 'Other' && $note === '') {
                return back()->withInput()->withErrors(['left' => "Add a short note for {$name}: why is it not leaving?"]);
            }

            $leftData[$row->id] = ['reason' => $reason, 'note' => $note !== '' ? mb_substr($note, 0, 300) : null];
        }

        $slipIds = [];
        $rowIds = [];

        DB::transaction(function () use ($request, $entry, $onEntry, $issued, $codes, $leftRows, $leftData, &$slipIds, &$rowIds) {
            foreach ($leftRows as $row) {
                $row->forceFill([
                    'left_reason' => $leftData[$row->id]['reason'],
                    'left_note' => $leftData[$row->id]['note'],
                    'left_recorded_by' => $request->user()->id,
                    'left_recorded_at' => now(),
                ])->save();
            }

            foreach ($codes as $code) {
                if ($onEntry->has($code)) {
                    $onEntry[$code]->update(['checked_out_at' => now(), 'open_device_id' => null]);
                    $rowIds[] = $onEntry[$code]->id;
                    continue;
                }

                // Issued during the day and never checked in: record the check-out with its issue time.
                $device = $issued[$code];
                $row = StaffIssueCheckout::create([
                    'staff_device_id' => $device->id,
                    'employee_id' => $device->employee_id,
                    'issued_at' => $device->issued_at,
                    'collected_at' => $device->collected_at,
                    'location' => $this->location(),
                    'checked_out_by' => $request->user()->id,
                    'checked_out_at' => now(),
                ]);
                $device->update(['issue_closed_at' => now()]);
                $slipIds[] = $row->id;
            }

            // The entry closes by itself once nothing is left on it.
            if ($entry && $entry->location === $this->location()
                && ! $entry->devices()->whereNotNull('open_device_id')->exists()) {
                $entry->update([
                    'checked_out_at' => now(),
                    'checked_out_by' => $request->user()->id,
                    'open_employee_id' => null,
                    'open_checkout_code' => null,
                ]);
            }
        });

        session()->forget("staff_out_ok.{$employee->id}");

        if ($bypassed) {
            AuditLog::record('staff_code_bypassed', "Checked out {$employee->name} without the check-out code (Administrator).", ['employee_id' => $employee->id]);
        }

        // The staff member is told by SMS what left and what is still marked inside.
        $this->sendCheckoutSms($employee, $entry, $onEntry, $issued, $codes, $leftRows);

        $message = "{$employee->name}: check-out recorded.";
        if ($leftRows->isNotEmpty()) {
            $message .= ' Still marked inside: ' . $leftRows->map(fn ($row) => $row->device->label())->implode(', ')
                . '. If one of them shows up at Entry later, it is refused and Admin must clear it.';
        }

        // Every check-out ends on a summary screen the officer can print.
        return redirect()->route('entry.staff-out.slip', [
            'ids' => implode(',', $slipIds),
            'rows' => implode(',', $rowIds),
            'emp' => $employee->id,
        ])->with('success', $message);
    }

    // Summary of what just left: devices that were checked in, and devices issued without a check-in.
    public function slip(Request $request)
    {
        $parse = fn ($key) => collect(explode(',', (string) $request->query($key)))
            ->map(fn ($id) => (int) $id)->filter()->unique()->values();

        $issuedIds = $parse('ids');
        $rowIds = $parse('rows');

        abort_if($issuedIds->isEmpty() && $rowIds->isEmpty(), 404);

        $issuedRows = StaffIssueCheckout::with(['device', 'employee', 'checkedOutBy'])->whereIn('id', $issuedIds)->get();
        $entryRows = StaffEntryDevice::with(['device', 'entry.employee'])->whereIn('id', $rowIds)->get();

        $employee = $issuedRows->first()?->employee ?? $entryRows->first()?->entry?->employee;
        abort_if($employee === null, 404);

        return view('entry.staff.issued-slip', compact('issuedRows', 'entryRows', 'employee'));
    }

    // Written to the log until the SMS service is connected.
    private function sendCheckoutSms(Employee $employee, ?StaffEntry $entry, $onEntry, $issued, array $codes, $leftRows): void
    {
        try {
            $phone = $entry?->phone ?: $employee->phone;
            if (! $phone) {
                return;
            }

            $out = collect($codes)
                ->map(fn ($code) => ($onEntry->get($code)?->device ?? $issued->get($code))?->label())
                ->filter()->implode('; ');

            $text = 'UNBS: ' . $employee->name . ' checked out at ' . now()->format('d M Y H:i') . '. Devices out: ' . $out . '.';

            if ($leftRows->isNotEmpty()) {
                $text .= ' Still marked inside: '
                    . $leftRows->map(fn ($row) => $row->device->label() . ' (' . $row->left_reason . ')')->implode('; ') . '.';
            }

            Sms::send($phone, $text);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // ---- Check-out code ----------------------------------------------------------------------

    // The code was given for this person a moment ago (valid for 10 minutes, on this browser only).
    private function isVerified(int $employeeId): bool
    {
        return (int) session("staff_out_ok.{$employeeId}", 0) > time();
    }

    private function markVerified(int $employeeId): void
    {
        session()->put("staff_out_ok.{$employeeId}", now()->addMinutes(10)->timestamp);
    }

    // Someone inside at this checkpoint needs the code. An Administrator may go on without it (lost ticket, no phone).
    private function needsCode(?StaffEntry $entry, Employee $employee): bool
    {
        return $entry !== null
            && $entry->location === $this->location()
            && $entry->checkout_code !== null
            && ! auth()->user()->hasRole('Administrator')
            && ! $this->isVerified($employee->id);
    }

    // The code typed on the code screen (after the ticket was scanned, or the name searched).
    private function verifyCode(Request $request, Employee $employee)
    {
        $request->validate(['checkout_code' => 'required|string|max:10'], ['checkout_code.required' => 'Type the check-out code.']);

        $entry = StaffEntry::where('employee_id', $employee->id)->whereNull('checked_out_at')->first();
        if (! $entry || ! $entry->checkout_code) {
            return redirect()->route('entry.staff-out.show', $employee);
        }

        if ($entry->code_locked_at) {
            return back()->withErrors(['checkout_code' => 'This entry is locked after 5 wrong codes. Ask an Administrator to check this person out.']);
        }

        $key = 'staff-code:' . $request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors(['checkout_code' => 'Too many wrong codes. Wait a few minutes, or ask an Administrator.']);
        }

        $typed = strtoupper(preg_replace('/\s+/', '', (string) $request->input('checkout_code')));

        if (! hash_equals($entry->checkout_code, $typed)) {
            RateLimiter::hit($key, 300);

            $failures = (int) $entry->code_failures + 1;
            $locked = $failures >= 5;
            $entry->forceFill(['code_failures' => $failures, 'code_locked_at' => $locked ? now() : null])->save();

            AuditLog::record(
                $locked ? 'staff_code_locked' : 'staff_code_wrong',
                $locked ? "Check-out of {$employee->name} locked after 5 wrong codes." : "Wrong check-out code for {$employee->name} (try {$failures} of 5).",
                ['employee_id' => $employee->id, 'entry_id' => $entry->id]
            );

            return back()->withErrors(['checkout_code' => $locked
                ? 'Wrong code. This entry is now locked: ask an Administrator to check this person out.'
                : 'Wrong code. ' . (5 - $failures) . ' ' . (5 - $failures === 1 ? 'try' : 'tries') . ' left.']);
        }

        RateLimiter::clear($key);
        $entry->forceFill(['code_failures' => 0])->save();
        $this->markVerified($employee->id);

        return redirect()->route('entry.staff-out.show', $employee);
    }

    // The code typed on the start screen, with no ticket scanned: it names the entry.
    private function openByCode(Request $request, string $typed)
    {
        $key = 'staff-code:' . $request->user()->id;

        if (RateLimiter::tooManyAttempts($key, 10)) {
            return redirect()->route('entry.staff-out.start')
                ->withErrors(['code' => 'Too many wrong codes. Wait a few minutes, or ask an Administrator.']);
        }

        $entry = StaffEntry::whereNull('checked_out_at')->where('checkout_code', $typed)->first();

        if (! $entry || $entry->code_locked_at) {
            RateLimiter::hit($key, 300);
            AuditLog::record('staff_code_wrong', 'Typed a staff check-out code that matched no open entry, or a locked one.', ['code' => $typed]);

            return redirect()->route('entry.staff-out.start')->withErrors(['code' => $entry
                ? 'That entry is locked after 5 wrong codes. Ask an Administrator to check this person out.'
                : 'That code does not match anyone who is inside. Check it and try again.']);
        }

        RateLimiter::clear($key);
        $this->markVerified($entry->employee_id);

        return redirect()->route('entry.staff-out.show', $entry->employee_id);
    }
}