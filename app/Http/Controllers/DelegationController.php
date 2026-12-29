<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DelegationRequest;
use App\Models\DelegationVerification;
use App\Models\Employee;
use App\Models\StaffEntryDevice;
use App\Support\Phone;
use App\Support\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

// The public page where a staff member asks someone else to check their gadgets in or out.
// No sign-in: an e-mailed code sent to the address on record proves who is asking.
class DelegationController extends Controller
{
    private const ID_TYPES = ['National ID', 'Passport', 'Driving Permit', 'Other'];
    private const CODE_MINUTES = 10;   // how long the e-mailed code works
    private const MAX_TRIES = 5;       // wrong tries per e-mailed code
    private const HOURS = 8;           // how long a delegation code works
    private const MAX_WAITING = 5;     // waiting requests one person may have at a time
    private const SESSION_MINUTES = 20;

    // ---- Step 1: who is asking ----------------------------------------------------------

    public function start()
    {
        return view('delegation.start');
    }

    public function sendCode(Request $request)
    {
        $data = $request->validate(['employee_id_number' => 'required|string|max:40']);
        $number = strtoupper(trim($data['employee_id_number']));

        $ipKey = 'delegate-send-ip:' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 10)) {
            return back()->withInput()->withErrors(['employee_id_number' => 'Too many tries. Please wait a few minutes and try again.']);
        }
        RateLimiter::hit($ipKey, 600);

        $employee = $this->findEmployee($number);

        // The same screen follows whether or not the ID exists, so nobody can test which IDs are real.
        if ($employee && $employee->email) {
            $idKey = 'delegate-send:' . $employee->id;

            if (! RateLimiter::tooManyAttempts($idKey, 3)) {
                RateLimiter::hit($idKey, 3600);
                $this->sendVerification($employee, $request);
            }
        }

        session()->put('delegation_pending', $number);

        return redirect()->route('delegation.verify');
    }

    public function verifyForm()
    {
        if (! session('delegation_pending')) {
            return redirect()->route('delegation.start');
        }

        return view('delegation.verify', ['minutes' => self::CODE_MINUTES]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|string|max:12']);

        $number = session('delegation_pending');
        if (! $number) {
            return redirect()->route('delegation.start');
        }

        $wrong = 'That code is wrong or has expired. Go back and ask for a new code.';

        $employee = $this->findEmployee($number);
        $row = $employee
            ? DelegationVerification::where('employee_id', $employee->id)->whereNull('consumed_at')
                ->where('expires_at', '>', now())->latest('id')->first()
            : null;

        if (! $row) {
            return back()->withErrors(['code' => $wrong]);
        }

        if ($row->attempts >= self::MAX_TRIES) {
            return back()->withErrors(['code' => 'Too many wrong tries. Go back and ask for a new code.']);
        }

        $row->increment('attempts');

        if (! hash_equals($row->code_hash, $this->hash(preg_replace('/\D/', '', (string) $request->input('code'))))) {
            AuditLog::record('delegation_failed', "Wrong e-mail code for the gadget request page ({$employee->name}).", ['employee_id' => $employee->id]);

            return back()->withErrors(['code' => $wrong]);
        }

        $row->forceFill(['consumed_at' => now()])->save();

        $request->session()->regenerate();
        session()->put('delegation_owner', ['id' => $employee->id, 'until' => now()->addMinutes(self::SESSION_MINUTES)->timestamp]);
        session()->forget('delegation_pending');

        AuditLog::record('delegation_verified', "{$employee->name} proved their identity on the gadget request page.", ['employee_id' => $employee->id]);

        return redirect()->route('delegation.request');
    }

    public function finish()
    {
        session()->forget(['delegation_owner', 'delegation_pending']);

        return redirect()->route('delegation.start')->with('done', 'You have signed out of the gadget request page.');
    }

    // ---- Step 2: the request ------------------------------------------------------------

    public function requestForm()
    {
        $owner = $this->owner();
        if (! $owner) {
            return redirect()->route('delegation.start')->withErrors(['employee_id_number' => 'Please start again: the page timed out.']);
        }

        return view('delegation.request', [
            'owner' => $owner,
            'rows' => $this->eligibility($owner),
            'waiting' => DelegationRequest::waiting()->where('employee_id', $owner->id)->with('devices.device')->orderBy('expires_at')->get(),
            'issued' => session('issued'),
            'idTypes' => self::ID_TYPES,
            'hours' => self::HOURS,
        ]);
    }

    public function store(Request $request)
    {
        $owner = $this->owner();
        if (! $owner) {
            return redirect()->route('delegation.start')->withErrors(['employee_id_number' => 'Please start again: the page timed out.']);
        }

        $data = $request->validate([
            'direction' => ['required', Rule::in(['in', 'out'])],
            'delegate_type' => ['required', Rule::in(['staff', 'other'])],
            'confirm' => 'accepted',
        ], [
            'direction.required' => 'Choose whether the gadgets are going in or coming out.',
            'delegate_type.required' => 'Say who will do the check-in or check-out.',
            'confirm.accepted' => 'Tick the box to confirm.',
        ]);

        $direction = $data['direction'];
        $ids = array_values(array_unique(array_map('intval', (array) $request->input("devices_{$direction}", []))));

        if ($ids === []) {
            return back()->withInput()->withErrors(['devices' => 'Tick at least one gadget.']);
        }

        // Who will do it.
        $delegate = ['delegate_type' => $data['delegate_type'], 'delegate_employee_id' => null, 'delegate_department' => null, 'delegate_id_type' => null, 'delegate_phone' => null];

        if ($data['delegate_type'] === 'staff') {
            $request->validate(['delegate_staff_id' => 'required|string|max:40'], ['delegate_staff_id.required' => "Enter the staff member's employee ID."]);

            $person = $this->findEmployee(strtoupper(trim($request->input('delegate_staff_id'))));
            if (! $person) {
                return back()->withInput()->withErrors(['delegate_staff_id' => 'No active staff member has that employee ID.']);
            }
            if ($person->id === $owner->id) {
                return back()->withInput()->withErrors(['delegate_staff_id' => 'Choose someone else. You can check in or out your own gadgets at the checkpoint.']);
            }

            $delegate = array_merge($delegate, [
                'delegate_name' => $person->name,
                'delegate_id_number' => $person->employee_id_number,
                'delegate_employee_id' => $person->id,
                'delegate_department' => $person->department,
            ]);
        } else {
            $other = $request->validate([
                'delegate_name' => 'required|string|max:120',
                'delegate_id_type' => ['required', Rule::in(self::ID_TYPES)],
                'delegate_id_number' => 'required|string|max:50',
                'delegate_phone' => 'nullable|string|max:25',
            ], [
                'delegate_name.required' => "Enter the delegate's full name.",
                'delegate_id_type.required' => 'Choose the type of ID the delegate will bring.',
                'delegate_id_number.required' => "Enter the number of the delegate's ID.",
            ]);

            $phone = filled($other['delegate_phone'] ?? null) ? Phone::normalize($other['delegate_phone']) : null;
            if (filled($other['delegate_phone'] ?? null) && $phone === null) {
                return back()->withInput()->withErrors(['delegate_phone' => "That phone number is not valid. Example: 0772 123456."]);
            }

            $delegate = array_merge($delegate, [
                'delegate_name' => trim($other['delegate_name']),
                'delegate_id_type' => $other['delegate_id_type'],
                'delegate_id_number' => strtoupper(trim($other['delegate_id_number'])),
                'delegate_phone' => $phone,
            ]);
        }

        $limitKey = 'delegate-create:' . $owner->id;
        if (RateLimiter::tooManyAttempts($limitKey, 10)) {
            return back()->withInput()->withErrors(['devices' => 'Too many requests. Please try again later.']);
        }
        RateLimiter::hit($limitKey, 3600);

        $problem = null;

        $created = DB::transaction(function () use ($owner, $direction, $ids, $delegate, $request, &$problem) {
            // One request at a time per person, so the status checks below cannot be raced.
            Employee::lockForUpdate()->find($owner->id);

            if (DelegationRequest::waiting()->where('employee_id', $owner->id)->count() >= self::MAX_WAITING) {
                $problem = 'You already have ' . self::MAX_WAITING . ' requests waiting. Cancel one, or wait for it to expire.';

                return null;
            }

            $rows = $this->eligibility($owner)->keyBy(fn ($row) => $row['device']->id);

            foreach ($ids as $id) {
                $row = $rows->get($id);
                if (! $row) {
                    $problem = 'One of the gadgets is not yours.';

                    return null;
                }
                if ($row[$direction] !== null) {
                    $problem = $row['device']->label() . ': ' . $row[$direction];

                    return null;
                }
            }

            $req = DelegationRequest::create($delegate + [
                'employee_id' => $owner->id,
                'direction' => $direction,
                'code' => DelegationRequest::freshCode(),
                'status' => 'active',
                'expires_at' => now()->addHours(self::HOURS),
                'requested_ip' => $request->ip(),
                'retain_until' => now()->addYears(5)->toDateString(),
            ]);

            foreach ($ids as $id) {
                $req->devices()->create(['staff_device_id' => $id]);
            }

            return $req;
        });

        if (! $created) {
            return back()->withInput()->withErrors(['devices' => $problem ?: 'The request could not be made.']);
        }

        $created->load('devices.device');

        AuditLog::record(
            'delegation_created',
            "{$owner->name} asked {$created->delegate_name} to " . ($direction === 'in' ? 'check in' : 'check out') . ' ' . count($ids) . ' gadget(s). Code ' . $created->code . '.',
            ['employee_id' => $owner->id, 'request_id' => $created->id, 'delegate' => $created->delegate_name]
        );

        $this->notifyOwner($owner, $created);

        return redirect()->route('delegation.request')->with('issued', $created->id);
    }

    public function cancel(DelegationRequest $delegation)
    {
        $owner = $this->owner();
        abort_unless($owner && $delegation->employee_id === $owner->id, 403);

        if ($delegation->isWaiting()) {
            $delegation->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

            AuditLog::record('delegation_cancelled', "{$owner->name} cancelled the request with code {$delegation->code}.", ['request_id' => $delegation->id]);
        }

        return redirect()->route('delegation.request');
    }

    // ---- Helpers ------------------------------------------------------------------------

    private function findEmployee(string $number): ?Employee
    {
        return Employee::where('is_active', true)->whereRaw('UPPER(employee_id_number) = ?', [strtoupper($number)])->first();
    }

    // The staff member who proved who they are in the last 20 minutes.
    private function owner(): ?Employee
    {
        $state = session('delegation_owner');

        if (! $state || ($state['until'] ?? 0) < time()) {
            session()->forget('delegation_owner');

            return null;
        }

        return Employee::where('is_active', true)->find($state['id']);
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function sendVerification(Employee $employee, Request $request): void
    {
        try {
            $code = (string) random_int(100000, 999999);

            DelegationVerification::where('employee_id', $employee->id)->delete();
            DelegationVerification::create([
                'employee_id' => $employee->id,
                'code_hash' => $this->hash($code),
                'expires_at' => now()->addMinutes(self::CODE_MINUTES),
                'ip' => $request->ip(),
            ]);

            Mail::raw(
                "UNBS gadget request\n\nYour verification code is {$code}. It works for " . self::CODE_MINUTES . " minutes.\n\nIf you did not ask for it, ignore this message and do not share the code.",
                fn ($mail) => $mail->to($employee->email)->subject('UNBS gadget request: your verification code')
            );

            AuditLog::record('delegation_code_sent', "A verification code was e-mailed to {$employee->name} for the gadget request page.", ['employee_id' => $employee->id]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // The code is shown on screen, e-mailed, and sent by SMS when a phone number is known.
    private function notifyOwner(Employee $owner, DelegationRequest $req): void
    {
        $gadgets = $req->devices->map(fn ($row) => $row->device->label())->implode('; ');
        $until = $req->expires_at->format('d M Y H:i');
        $what = $req->direction === 'in' ? 'check in' : 'check out';

        try {
            if ($owner->email) {
                Mail::raw(
                    "UNBS gadget request\n\nCode: {$req->code}\nValid until: {$until}\n\n{$req->delegate_name} may {$what}: {$gadgets}.\n\n"
                    . "Give the code to {$req->delegate_name}. They must bring their ID to the Entry checkpoint. The code works once.",
                    fn ($mail) => $mail->to($owner->email)->subject('UNBS gadget request: code ' . $req->code)
                );
            }

            if ($owner->phone) {
                Sms::send($owner->phone, "UNBS: Code {$req->code} lets {$req->delegate_name} {$what} {$gadgets}. Valid until {$until}. Works once. Do not share it with anyone else.");
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // For each of the person's gadgets: can it go in, and can it go out? null = yes, otherwise the reason.
    private function eligibility(Employee $employee): Collection
    {
        $devices = $employee->devices()->where('is_active', true)->orderBy('owner_type')->orderBy('device_type')->get();
        $deviceIds = $devices->pluck('id');

        // Inside now: on an open entry.
        $inside = StaffEntryDevice::whereIn('staff_device_id', $deviceIds)->whereNotNull('open_device_id')->pluck('staff_device_id')->flip();

        // Already in a waiting request.
        $reserved = \App\Models\DelegationRequestDevice::whereIn('staff_device_id', $deviceIds)
            ->whereHas('request', fn ($q) => $q->where('status', 'active')->where('expires_at', '>', now()))
            ->pluck('staff_device_id')->flip();

        // Same rule as at Entry: a gadget left inside from an earlier day with no reason blocks check-in.
        $stuck = StaffEntryDevice::with('entry')
            ->whereHas('entry', fn ($q) => $q->where('employee_id', $employee->id)->whereNull('checked_out_at'))
            ->whereNotNull('open_device_id')->whereNull('left_reason')->get()
            ->contains(fn ($row) => $row->isFromEarlierDay());

        return $devices->map(function ($device) use ($inside, $reserved, $stuck) {
            $in = $out = null;

            if ($device->isIssuedOpen()) {
                $in = $out = 'Issued to you and not yet checked out. Please see the IT department.';
            } elseif ($reserved->has($device->id)) {
                $in = $out = 'Already in a request that is waiting.';
            } else {
                if ($inside->has($device->id)) {
                    $in = 'Already inside.';
                } elseif ($stuck) {
                    $in = 'A gadget from an earlier day is still marked inside. Please see the IT department first.';
                }

                if (! $inside->has($device->id)) {
                    $out = 'Not inside.';
                }
            }

            return ['device' => $device, 'in' => $in, 'out' => $out];
        })->values();
    }
}