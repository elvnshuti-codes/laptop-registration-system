<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Guard;
use App\Models\GuardDuty;
use App\Models\GuardDutyItem;
use App\Models\GuardEquipment;
use App\Models\GuardPost;
use App\Models\GuardShift;
use App\Support\GuardUnitScope;
use App\Support\Sms;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// The guard desk: officers clock in and out by scanning their card.
class GuardDeskController extends Controller
{
    // A scan opens the clock-in or clock-out page for this long.
    private const SCAN_MINUTES = 15;

    public function index(Request $request)
    {
        $user = $request->user();

        $onDuty = GuardDuty::with(['officer.unit', 'post', 'shift', 'items.equipment'])
            ->whereNotNull('open_guard_id')->orderBy('checked_in_at');
        $onDuty = GuardUnitScope::limitDuties($onDuty, $user)->get();

        $finished = GuardDuty::with(['officer.unit', 'post', 'shift', 'items.equipment'])
            ->whereNull('open_guard_id')->whereDate('checked_out_at', today())
            ->orderByDesc('checked_out_at');
        $finished = GuardUnitScope::limitDuties($finished, $user)->get();

        $scopeNames = GuardUnitScope::names($user);

        return view('guard-desk.index', compact('onDuty', 'finished', 'scopeNames'));
    }

    // The card was scanned: new duty if the officer is off duty, clock-out if on duty.
    public function scan(Request $request)
    {
        $request->session()->forget('guard_desk.ticket_for');

        $code = strtoupper(trim((string) $request->input('code')));
        $guard = $code !== '' ? Guard::where('card_code', $code)->first() : null;

        if (! $guard) {
            Log::warning('Guard desk: unknown card scanned', ['by' => $request->user()->id]);

            return redirect()->route('guarddesk.index')->with('error', 'Card not recognised. Scan again, or ask an administrator.');
        }

        if (! $guard->is_active) {
            return redirect()->route('guarddesk.index')->with('error', "{$guard->full_name}'s card is switched off. See an administrator.");
        }

        if (! GuardUnitScope::allows($request->user(), $guard)) {
            return redirect()->route('guarddesk.index')->with('error', "{$guard->display_name} belongs to " . ($guard->unit?->name ?? 'another unit') . '. This desk handles ' . GuardUnitScope::names($request->user()) . '.');
        }

        $request->session()->put("guard_desk.scan.{$guard->id}", now()->timestamp);

        $duty = GuardDuty::where('open_guard_id', $guard->id)->first();

        return $duty ? redirect()->route('guarddesk.out', $duty) : redirect()->route('guarddesk.in', $guard);
    }

    public function in(Guard $guard)
    {
        $this->requireScan($guard);

        if ($duty = GuardDuty::where('open_guard_id', $guard->id)->first()) {
            return redirect()->route('guarddesk.out', $duty);
        }

        $posts = GuardPost::where('is_active', true)->orderBy('area')->orderBy('id')->get()
            ->groupBy(fn ($post) => $post->area ?: 'Other');
        $shifts = GuardShift::where('is_active', true)->orderBy('id')->get();
        $equipment = GuardEquipment::where('is_active', true)->orderBy('id')->get();
        $phone = $guard->phone ?: GuardDuty::where('guard_id', $guard->id)->latest('id')->value('phone');

        return view('guard-desk.clock-in', compact('guard', 'posts', 'shifts', 'equipment', 'phone'));
    }

    public function clockIn(Request $request, Guard $guard)
    {
        $this->requireScan($guard);

        $request->validate([
            'guard_post_id' => ['required', Rule::exists('guard_posts', 'id')->where('is_active', true)],
            'guard_shift_id' => ['required', Rule::exists('guard_shifts', 'id')->where('is_active', true)],
            'phone' => 'required|string|max:30',
        ], [
            'guard_post_id.required' => 'Choose where the officer is deployed.',
            'guard_post_id.exists' => 'That deployment place is not available.',
            'guard_shift_id.required' => 'Choose the shift.',
            'guard_shift_id.exists' => 'That shift is not available.',
            'phone.required' => 'Enter the officer\'s phone number.',
        ]);

        $phone = $this->normalisePhone((string) $request->input('phone'));
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid phone number, for example 0772 123 456.']);
        }

        // Weapons and tools: a ticked item needs a quantity; a firearm needs one seal number per piece.
        $inUse = GuardDutyItem::whereNotNull('seal_numbers')
            ->whereHas('duty', fn ($q) => $q->whereNotNull('open_guard_id'))
            ->pluck('seal_numbers')
            ->flatMap(fn ($text) => preg_split('/[\s,;]+/', strtoupper($text), -1, PREG_SPLIT_NO_EMPTY))
            ->all();

        $rows = [];
        $problems = [];
        foreach (GuardEquipment::where('is_active', true)->orderBy('id')->get() as $equipment) {
            $line = (array) $request->input("items.{$equipment->id}", []);
            if (empty($line['on'])) {
                continue;
            }

            $quantity = (int) ($line['quantity'] ?? 0);
            if ($quantity < 1 || $quantity > 99) {
                $problems["items.{$equipment->id}"] = "{$equipment->name}: enter how many.";
                continue;
            }

            $seals = null;
            if ($equipment->is_firearm) {
                $list = preg_split('/[\s,;]+/', strtoupper(trim((string) ($line['seals'] ?? ''))), -1, PREG_SPLIT_NO_EMPTY);

                if (count($list) !== $quantity) {
                    $problems["items.{$equipment->id}"] = "{$equipment->name}: enter {$quantity} seal number(s), one for each, separated by commas.";
                    continue;
                }
                if (count(array_unique($list)) !== count($list)) {
                    $problems["items.{$equipment->id}"] = "{$equipment->name}: the same seal number is entered twice.";
                    continue;
                }
                if ($taken = array_intersect($list, $inUse)) {
                    $problems["items.{$equipment->id}"] = "{$equipment->name}: seal " . implode(', ', $taken) . ' is already issued to an officer on duty.';
                    continue;
                }
                $seals = implode(', ', $list);
            }

            $rows[] = [
                'guard_equipment_id' => $equipment->id,
                'quantity' => $quantity,
                'seal_numbers' => $seals,
                'note' => $equipment->is_firearm ? null : (mb_substr(trim((string) ($line['note'] ?? '')), 0, 255) ?: null),
            ];
        }

        // Anything not in the list: the officer writes the name. Blank rows are ignored.
        foreach (array_slice((array) $request->input('other', []), 0, 5, true) as $i => $line) {
            $name = mb_substr(trim((string) ($line['name'] ?? '')), 0, 80);
            if ($name === '') {
                continue;
            }

            $quantity = (int) ($line['quantity'] ?? 0);
            if ($quantity < 1 || $quantity > 99) {
                $problems["other.{$i}"] = "{$name}: enter how many.";
                continue;
            }

            $rows[] = [
                'guard_equipment_id' => null,
                'other_name' => $name,
                'quantity' => $quantity,
                'seal_numbers' => null,
                'note' => mb_substr(trim((string) ($line['note'] ?? '')), 0, 255) ?: null,
            ];
        }

        if ($problems) {
            throw ValidationException::withMessages($problems);
        }

        try {
            $duty = DB::transaction(function () use ($request, $guard, $phone, $rows) {
                // Lock the officer so two desks cannot clock the same card in at once.
                $locked = Guard::whereKey($guard->id)->lockForUpdate()->first();

                if (GuardDuty::where('open_guard_id', $locked->id)->exists()) {
                    return null;
                }

                $today = today()->toDateString();

                $duty = GuardDuty::create([
                    'guard_id' => $locked->id,
                    'duty_date' => $today,
                    'guard_post_id' => $request->input('guard_post_id'),
                    'guard_shift_id' => $request->input('guard_shift_id'),
                    'phone' => $phone,
                    'checkout_code' => GuardDuty::freshCode($locked->id, $today),
                    'open_guard_id' => $locked->id,
                    'checked_in_by' => $request->user()->id,
                    'checked_in_at' => now(),
                ]);

                foreach ($rows as $row) {
                    $duty->items()->create($row);
                }

                $locked->update(['phone' => $phone]);

                return $duty;
            });
        } catch (QueryException $e) {
            Log::warning('Guard desk: clock-in failed', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'The clock-in could not be saved. Scan the card and try again.');
        }

        if (! $duty) {
            $open = GuardDuty::where('open_guard_id', $guard->id)->first();

            return redirect()->route('guarddesk.out', $open)->with('error', "{$guard->full_name} is already on duty.");
        }

        $duty->load('post', 'shift');
        Sms::send($phone, 'UNBS Security: ' . $guard->display_name . ' clocked in ' . now()->format('d M H:i')
            . ' at ' . $duty->post->label() . ' (' . $duty->shift->name . ' shift). Your clock-out code is '
            . $duty->checkout_code . '. Keep it private.');

        $request->session()->put('guard_desk.ticket_for', $duty->id);

        return redirect()->route('guarddesk.ticket', $duty)->with('ticket_fresh', true);
    }

    // The ticket carries the secret clock-out code, so only the first print is open to the desk;
    // a reprint is for an administrator.
    public function ticket(Request $request, GuardDuty $duty)
    {
        $allowed = (int) $request->session()->get('guard_desk.ticket_for') === $duty->id
            || $request->user()->can('manage guard setup');

        if (! $allowed) {
            return redirect()->route('guarddesk.index')->with('error', 'The ticket can only be reprinted by an administrator.');
        }

        $duty->load('officer.unit', 'post', 'shift', 'items.equipment');
        $this->requireUnit($duty->officer);

        if ((int) $request->session()->get('guard_desk.ticket_for') !== $duty->id) {
            AuditLog::record('ticket_reprinted', "Reprinted the duty ticket of {$duty->officer->display_name} ({$duty->officer->guard_number}) for {$duty->duty_date->format('d M Y')}.");
        }

        return view('guard-desk.ticket', compact('duty'));
    }

    public function out(GuardDuty $duty)
    {
        $duty->load('officer.unit', 'post', 'shift', 'items.equipment');
        $this->requireScan($duty->officer);

        if (! $duty->isOpen()) {
            return redirect()->route('guarddesk.index')->with('error', 'That duty is already closed.');
        }

        return view('guard-desk.clock-out', compact('duty'));
    }

    public function clockOut(Request $request, GuardDuty $duty)
    {
        $duty->load('officer', 'items.equipment');
        $this->requireScan($duty->officer);

        if (! $duty->isOpen()) {
            return redirect()->route('guarddesk.index')->with('error', 'That duty is already closed.');
        }

        $request->validate(['code' => 'required|string|max:10'], ['code.required' => 'Enter the code from the ticket or the SMS.']);

        $key = 'guard-out:' . $duty->id;
        $isAdmin = $request->user()->can('manage guard setup');

        if (! $isAdmin && RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many wrong codes. Ask an administrator.']);
        }

        $typed = strtoupper(preg_replace('/\s+/', '', (string) $request->input('code')));
        if (! hash_equals($duty->checkout_code, $typed)) {
            RateLimiter::hit($key, 600);
            Log::warning('Guard desk: wrong clock-out code', ['duty' => $duty->id, 'by' => $request->user()->id]);
            AuditLog::record('guard_wrong_code', "Wrong clock-out code for {$duty->officer->display_name} ({$duty->officer->guard_number})" . ($isAdmin ? ' by an administrator.' : '.'));

            throw ValidationException::withMessages(['code' => 'That code is not right. Use the code on the ticket or in the SMS.']);
        }
        RateLimiter::clear($key);

        // Every weapon and tool is either handed back or explained.
        $problems = [];
        foreach ($duty->items as $item) {
            $handedBack = (bool) $request->input("returned.{$item->id}");
            $reason = trim((string) $request->input("reason.{$item->id}"));
            if (! $handedBack && $reason === '') {
                $problems["reason.{$item->id}"] = "{$item->label()}: tick \"Handed back\", or write why it was not.";
            }
        }
        if ($problems) {
            throw ValidationException::withMessages($problems);
        }

        $closed = DB::transaction(function () use ($request, $duty) {
            $locked = GuardDuty::whereKey($duty->id)->lockForUpdate()->first();
            if (! $locked->isOpen()) {
                return false;
            }

            foreach ($duty->items as $item) {
                if ($request->input("returned.{$item->id}")) {
                    $item->update(['returned_at' => now(), 'not_returned_reason' => null]);
                } else {
                    $item->update(['returned_at' => null, 'not_returned_reason' => mb_substr(trim((string) $request->input("reason.{$item->id}")), 0, 255)]);
                }
            }

            $locked->update(['open_guard_id' => null, 'checked_out_at' => now(), 'checked_out_by' => $request->user()->id]);

            return true;
        });

        $request->session()->forget("guard_desk.scan.{$duty->guard_id}");

        if (! $closed) {
            return redirect()->route('guarddesk.index')->with('error', 'That duty was already closed.');
        }

        return redirect()->route('guarddesk.done', $duty);
    }

    // The end-of-shift message.
    public function done(GuardDuty $duty)
    {
        if ($duty->isOpen()) {
            return redirect()->route('guarddesk.index');
        }

        $duty->load('officer.unit', 'post', 'shift', 'items.equipment');
        $this->requireUnit($duty->officer);

        return view('guard-desk.done', compact('duty'));
    }

    // A desk limited to some units cannot open another unit's officers, even by typing the address.
    private function requireUnit(Guard $guard): void
    {
        if (! GuardUnitScope::allows(request()->user(), $guard)) {
            throw new HttpResponseException(
                redirect()->route('guarddesk.index')->with('error', 'That officer belongs to a unit this desk does not handle.')
            );
        }
    }

    // Opening the clock-in or clock-out page needs a recent card scan.
    private function requireScan(Guard $guard): void
    {
        $this->requireUnit($guard);

        $at = session("guard_desk.scan.{$guard->id}");

        if (! $at || now()->timestamp - $at > self::SCAN_MINUTES * 60) {
            throw new HttpResponseException(
                redirect()->route('guarddesk.index')->with('error', 'Scan the officer\'s card first.')
            );
        }
    }

    private function normalisePhone(string $raw): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', $raw);

        if (preg_match('/^0(\d{9})$/', $digits, $m)) {
            return '+256' . $m[1];
        }
        if (preg_match('/^256(\d{9})$/', $digits, $m)) {
            return '+256' . $m[1];
        }
        if (preg_match('/^\+\d{10,14}$/', $digits)) {
            return $digits;
        }

        return null;
    }
}