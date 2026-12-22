<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Support\Checkpoint;
use App\Support\Phone;
use App\Support\Sms;
use App\Models\StaffDeviceRequest;
use App\Models\StaffEntry;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Check-in of staff devices at a checkpoint. Entry for now; Rig will reuse this with its own location.
class StaffEntryController extends Controller
{
    // 'entry' for the Entry checkpoint, 'rig' for the Rig Officer: a device leaves from where it came in.
    private function location(): string
    {
        return Checkpoint::staffLocation(auth()->user());
    }

    // Find an employee, and see who is inside at this location.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $results = collect();

        if ($q !== '') {
            $query = Employee::where('is_active', true);

            // Every word typed must appear in the name or ID: "elve nshuti" finds "Nshuti Elve".
            foreach (preg_split('/\s+/', $q) as $word) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$word}%")
                    ->orWhere('employee_id_number', 'like', "%{$word}%"));
            }

            $results = $query
                ->withCount(['devices as device_count' => fn ($d) => $d->where('is_active', true)])
                ->orderBy('name')->limit(15)->get();
        }

        $inside = StaffEntry::with(['employee', 'devices.device'])
            ->whereNull('checked_out_at')->where('location', $this->location())
            ->orderByDesc('checked_in_at')->get();

        return view('entry.staff.index', compact('q', 'results', 'inside'));
    }

    // One employee: confirm who they are and choose the devices they bring in.
    public function show(Employee $employee)
    {
        $open = StaffEntry::with(['devices.device', 'checkedInBy'])
            ->where('employee_id', $employee->id)->whereNull('checked_out_at')->first();

        // Devices still marked inside on the open entry. They stay on it: more devices can be added, and all of
        // them can be checked out together.
        $insideRows = $open
            ? $open->devices->filter(fn ($row) => $row->open_device_id)->each(fn ($row) => $row->setRelation('entry', $open))->keyBy('staff_device_id')
            : collect();

        // Check-in is refused only when a device from an earlier day was left inside with NO reason on record.
        // A device left with a reason is simply still inside: the person comes back and adds to the same entry.
        $stale = $insideRows->contains(fn ($row) => $row->isFromEarlierDay() && ! $row->left_reason);
        $devices = $employee->devices()->where('is_active', true)->orderBy('owner_type')->orderBy('device_type')->get();

        $staleDevices = $stale ? $insideRows->values() : collect();

        $staleRequest = $stale
            ? StaffDeviceRequest::where('type', 'stale_entry')->where('staff_entry_id', $open->id)->latest('id')->first()
            : null;

        // The latest request for each issued device (pending, declined or approved today).
        $deviceRequests = StaffDeviceRequest::where('type', 'issued_device')
            ->whereIn('staff_device_id', $devices->pluck('id'))
            ->whereIn('status', ['pending', 'declined', 'approved'])
            ->latest('id')->get()
            ->filter(fn ($r) => $r->status !== 'approved' || ($r->decided_at && $r->decided_at->isToday()))
            ->unique('staff_device_id')->keyBy('staff_device_id');

        // Approved today and not yet used: the devices may now be checked in.
        $approvedToday = StaffDeviceRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')->whereNull('used_at')->latest('id')->get()
            ->filter(fn ($r) => $r->decided_at && $r->decided_at->isToday());

        return view('entry.staff.show', [
            'employee' => $employee,
            'open' => $open,
            'stale' => $stale,
            'devices' => $devices,
            'insideRows' => $insideRows,
            'staleDevices' => $staleDevices,
            'staleRequest' => $staleRequest,
            'deviceRequests' => $deviceRequests,
            'approvedToday' => $approvedToday,
            'issuedOpenIds' => $devices->filter(fn ($d) => $d->isIssuedOpen())->pluck('id')->all(),
        ]);
    }

    public function store(Request $request, Employee $employee)
    {
        abort_unless($employee->is_active, 404);

        $data = $request->validate([
            'codes' => 'required|array|min:1',
            'codes.*' => 'string|max:60',
            'phone' => 'required|string|max:25',
        ], [
            'codes.required' => 'Scan at least one device sticker.',
            'phone.required' => "Enter the staff member's mobile number: the ticket details and the check-out code are sent to it.",
        ]);

        $phone = Phone::normalize($data['phone']);
        if ($phone === null) {
            return back()->withInput()->withErrors(['phone' => 'That mobile number is not valid. Example: 0772 123456 or +256 772 123456.']);
        }

        // Only scanned stickers count: each code must be the sticker of one of this employee's active devices.
        $codes = array_values(array_unique(array_map(fn ($code) => strtoupper(trim($code)), $data['codes'])));
        $devices = $employee->devices()->where('is_active', true)->whereIn('sticker_code', $codes)->get();

        if ($devices->count() !== count($codes)) {
            return back()->withErrors(['codes' => 'A scanned sticker does not belong to this employee, or the device was retired.']);
        }

        // An open entry is continued, not refused: devices left inside stay on it, and the new ones are added.
        $open = StaffEntry::with('devices.device')->where('employee_id', $employee->id)->whereNull('checked_out_at')->first();
        if ($open) {
            if ($open->location !== $this->location()) {
                return redirect()->route('entry.staff.show', $employee)->withErrors([
                    'devices' => 'This person is checked in at ' . ucfirst($open->location) . '. Add or check out their devices there.',
                ]);
            }

            $insideRows = $open->devices->filter(fn ($row) => $row->open_device_id)
                ->each(fn ($row) => $row->setRelation('entry', $open))->keyBy('staff_device_id');

            // A device that is still marked inside is presented at the door: it must have left without being scanned.
            foreach ($devices as $device) {
                $row = $insideRows->get($device->id);
                if (! $row) {
                    continue;
                }

                $message = $row->isFromEarlierDay()
                    ? "Refused: {$device->label()} is still marked inside since " . $row->addedOn()->format('d M Y, H:i')
                        . ($row->left_reason ? " (left inside: {$row->left_reason})" : '')
                        . '. It should not be with the person. Keep the device, send the staff member to the IT department to explain, and ask Admin to clear it.'
                    : "{$device->label()} is already checked in on this entry.";

                return redirect()->route('entry.staff.show', $employee)->withErrors(['devices' => $message]);
            }

            // A device from an earlier day left inside with no reason on record blocks the check-in until Admin clears it.
            $blocking = $insideRows->filter(fn ($row) => $row->isFromEarlierDay() && ! $row->left_reason);
            if ($blocking->isNotEmpty()) {
                $left = $blocking->map(fn ($row) => $row->device->label())->implode(', ');

                return redirect()->route('entry.staff.show', $employee)->withErrors([
                    'devices' => 'Refused: not checked out since ' . $open->checked_in_at->format('d M Y, H:i')
                        . ". Still marked inside with no reason: {$left}. Keep the device, send the staff member to the IT department to explain, and ask Admin to clear it.",
                ]);
            }
        }

        // UNBS devices that were issued to the employee and never checked out are refused.
        $blocked = $devices->filter(fn ($device) => $device->isIssuedOpen());
        if ($blocked->isNotEmpty()) {
            $list = $blocked->map(fn ($device) => $device->label() . ' (issued ' . $device->issued_at->format('d M Y, H:i') . ')')->implode(', ');

            return redirect()->route('entry.staff.show', $employee)->withErrors([
                'devices' => "Refused: {$list} was issued and never checked out. Keep the device and send a request to Admin.",
            ]);
        }

        // Approvals from Admin, given today and not yet used, cover these devices.
        $covered = [];
        $approved = StaffDeviceRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')->whereNull('used_at')->get()
            ->filter(fn ($r) => $r->decided_at && $r->decided_at->isToday());

        foreach ($approved as $approval) {
            if ($approval->type === 'issued_device' && $approval->staff_device_id) {
                $covered[$approval->staff_device_id] = $approval;
            }
            if ($approval->type === 'stale_entry') {
                foreach ((array) $approval->device_ids as $deviceId) {
                    $covered[$deviceId] = $approval;
                }
            }
        }

        try {
            $entry = DB::transaction(function () use ($request, $employee, $devices, $covered, $open, $phone) {
                // Carried over from an earlier day: yesterday's ticket expires and a new one (new barcode) is issued.
                if ($open && ! $open->checked_in_at->isToday()) {
                    $open->forceFill(['token' => 'ST-' . Str::upper(Str::random(10))])->save();
                }

                // A new entry gets its check-out code now; it keeps the same code for as long as it stays open.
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

                // An entry opened before check-out codes existed gets one now, and the phone is kept current.
                $updates = [];
                if (! $entry->checkout_code) {
                    $fresh = StaffEntry::freshCode($employee->id);
                    $updates['checkout_code'] = $fresh;
                    $updates['open_checkout_code'] = $fresh;
                }
                if ($entry->phone !== $phone) {
                    $updates['phone'] = $phone;
                }
                if ($updates) {
                    $entry->forceFill($updates)->save();
                }
                if ($employee->phone !== $phone) {
                    $employee->forceFill(['phone' => $phone])->save();
                }

                $usedRequestIds = [];
                foreach ($devices as $device) {
                    $approval = $covered[$device->id] ?? null;
                    // A device checked out earlier on this same entry and now brought back reuses its row: the
                    // database allows one row per device per entry.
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
                            'admin_request_id' => $approval?->id,
                            'added_at' => now(),
                        ])->save();
                    } else {
                        $entry->devices()->create([
                            'staff_device_id' => $device->id,
                            'open_device_id' => $device->id,
                            'admin_request_id' => $approval?->id,
                            'added_at' => now(),
                        ]);
                    }

                    if ($approval) {
                        $usedRequestIds[] = $approval->id;
                    }
                }

                if ($usedRequestIds) {
                    StaffDeviceRequest::whereIn('id', array_unique($usedRequestIds))
                        ->update(['status' => 'used', 'used_at' => now(), 'open_key' => null]);
                }

                return $entry;
            });
        } catch (QueryException $e) {
            // 1062 = the database refused a duplicate open entry (this person, or one of these devices, is already inside).
            if (($e->errorInfo[1] ?? null) === 1062) {
                return redirect()->route('entry.staff.show', $employee)
                    ->withErrors(['devices' => 'This person, or one of these devices, is already checked in.']);
            }

            throw $e;
        }

        // Every detail on the ticket goes to the staff member's phone, with the check-out code.
        $this->sendPass($entry->fresh(['employee', 'devices.device']));

        $message = $open
            ? "{$devices->count()} device(s) added to {$employee->name}'s entry. Devices left inside earlier stay on it, and all of them can be checked out together."
            : "{$employee->name} checked in with {$devices->count()} device(s).";

        return redirect()->route('entry.staff.ticket', $entry)->with('success', $message)->with('print_ticket', (bool) $open);
    }

    // The ticket to print.
    public function ticket(StaffEntry $entry)
    {
        return view('entry.staff.ticket', ['entry' => $entry->load(['employee', 'devices.device', 'checkedInBy'])]);
    }

    // The ticket's details are sent to the staff member's phone. Written to the log until the SMS service is connected.
    private function sendPass(StaffEntry $entry): void
    {
        try {
            if (! $entry->phone) {
                return;
            }

            $devices = $entry->devices->filter(fn ($row) => $row->open_device_id)
                ->map(fn ($row) => $row->device->label())->implode('; ');

            Sms::send($entry->phone, 'UNBS staff pass: ' . $entry->employee->name . ' (' . $entry->employee->employee_id_number . '). '
                . ucfirst($entry->location) . ', in ' . $entry->checked_in_at->format('d M Y H:i') . '. Devices: ' . $devices
                . '. Check-out code: ' . $entry->checkout_code . '. Show the ticket or give this code when leaving. Keep it private.');
        } catch (\Throwable $e) {
            report($e);
        }
    }
}