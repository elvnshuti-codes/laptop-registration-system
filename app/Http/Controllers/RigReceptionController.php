<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\VisitException;
use App\Models\VisitorReception;
use App\Models\VisitorVisit;
use App\Models\VisitPurpose;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Reception at the Rig: visitors come straight from the Gate (no Entry step).
class RigReceptionController extends Controller
{
    public const DELIVERY_TO = ['individual' => 'An individual', 'office' => 'An office', 'stores' => 'UNBS Stores'];

    public const CALIBRATION = ['Truck driver', 'Truck supervisor', 'Calibrator', 'Other'];

    private const WAIT_WARN = 30;
    private const WAIT_LATE = 60;

    private function isCalibration(VisitorVisit $visit): bool
    {
        return Str::contains(Str::lower($visit->purpose), 'calibrat');
    }

    // Gym visitors, and Security visitors given a waiver at the Gate, do not go through reception.
    private function skipsReception(VisitorVisit $visit): bool
    {
        $purpose = Str::lower($visit->purpose);

        return Str::contains($purpose, 'gym')
            || (Str::contains($purpose, 'security') && $visit->waivers()->exists());
    }

    private function problem(VisitorVisit $visit): ?string
    {
        if ($visit->site !== 'rig') {
            return "{$visit->name} is not a Rig visitor.";
        }
        if ($visit->gate_checked_out_at) {
            return "{$visit->name} has already left the premises.";
        }
        if ($this->skipsReception($visit)) {
            return "{$visit->name} does not go through reception.";
        }

        return null;
    }

    public function index()
    {
        $visits = VisitorVisit::where('site', 'rig')
            ->whereNotNull('gate_checked_in_at')->whereNull('gate_checked_out_at')
            ->with(['receptions', 'waivers'])
            ->orderBy('gate_checked_in_at')
            ->get();

        $rows = $visits->map(function (VisitorVisit $v) {
            $skips = $this->skipsReception($v);
            $received = $v->receptions->isNotEmpty();
            $allServed = $received && $v->receptions->every(fn ($r) => (bool) $r->served);
            $checkIn = Carbon::parse($v->gate_checked_in_at);
            $minutes = (int) abs(now()->diffInMinutes($checkIn));
            $firstServed = $v->receptions->filter(fn ($r) => (bool) $r->served)->sortBy('served_at')->first();

            return [
                'visit' => $v,
                'stage' => $skips ? 'none' : ($allServed ? 'served' : ($received ? 'progress' : 'waiting')),
                'checkIn' => $checkIn,
                'sameDay' => $checkIn->isToday(),
                'wait' => $minutes < 60 ? "{$minutes} min" : intdiv($minutes, 60) . ' h ' . ($minutes % 60) . ' min',
                'warn' => $minutes >= self::WAIT_WARN,
                'late' => $minutes >= self::WAIT_LATE,
                'servedAt' => $firstServed?->served_at ? Carbon::parse($firstServed->served_at) : null,
                'destination' => $v->receptions->pluck('destination')->filter()->unique()->implode(', '),
            ];
        });

        // Rig visitors the Rig officer recorded as leaving unserved, until someone acknowledges them.
        $unserved = VisitException::where('type', 'left_unserved')
            ->whereNull('acknowledged_at')
            ->whereHas('visit', fn ($q) => $q->where('site', 'rig'))
            ->with(['visit', 'recordedBy'])
            ->latest()
            ->get();

        return view('rig-reception.index', compact('rows', 'unserved'));
    }

    public function lookup(Request $request)
    {
        $request->validate(['code' => 'required|string|max:100']);

        $code = str_replace('/', '-', trim($request->input('code')));
        $visit = VisitorVisit::whereNull('gate_checked_out_at')->where('site', 'rig')
            ->whereRaw("REPLACE(visit_code, '/', '-') = ?", [$code])->first();

        if (! $visit) {
            return back()->withInput()->withErrors(['code' => 'No Rig visitor on site has that code. Check it and try again.']);
        }
        if ($message = $this->problem($visit)) {
            return back()->withInput()->withErrors(['code' => $message]);
        }

        return redirect()->route('rigrec.visits.show', $visit);
    }

    public function show(VisitorVisit $visit)
    {
        if ($message = $this->problem($visit)) {
            return redirect()->route('rigrec.index')->with('error', $message);
        }

        $visit->load(['devices', 'receptions.receivedBy', 'detail.recorder']);

        $isDelivery = VisitPurpose::deliveryNames()->contains($visit->purpose);
        $isCalibration = $this->isCalibration($visit);
        $departments = Department::orderBy('name')->pluck('name');
        $deliveryTo = self::DELIVERY_TO;
        $categories = self::CALIBRATION;

        return view('rig-reception.show', compact('visit', 'isDelivery', 'isCalibration', 'departments', 'deliveryTo', 'categories'));
    }

    public function intake(Request $request, VisitorVisit $visit)
    {
        if ($message = $this->problem($visit)) {
            return redirect()->route('rigrec.index')->with('error', $message);
        }

        $isDelivery = VisitPurpose::deliveryNames()->contains($visit->purpose);
        $isCalibration = $this->isCalibration($visit);
        $category = null;

        if ($isDelivery) {
            $data = $request->validate([
                'delivery_to' => ['required', Rule::in(array_keys(self::DELIVERY_TO))],
                'details' => 'required|string|max:500',
                'delivery_company' => 'required|string|max:255',
                'person_to_see' => 'nullable|required_if:delivery_to,individual|string|max:255',
                'department' => ['nullable', 'required_if:delivery_to,individual', 'required_if:delivery_to,office', 'string', 'max:120', Rule::exists('departments', 'name')],
            ], [
                'delivery_to.required' => 'Choose whether the delivery is for an individual, an office or UNBS Stores.',
                'details.required' => 'Enter what is being delivered.',
                'delivery_company.required' => 'Enter the company making the delivery.',
                'person_to_see.required_if' => 'Enter who the delivery is for.',
                'department.required_if' => 'Choose the department or office the delivery is for.',
            ]);

            if ($data['delivery_to'] === 'stores') {
                $data['person_to_see'] = 'UNBS Stores';
                $data['department'] = 'UNBS Stores';
            }
        } elseif ($isCalibration) {
            $data = $request->validate([
                'calibration_category' => ['required', Rule::in(self::CALIBRATION)],
                'details' => 'required|string|max:500',
                'department' => ['nullable', 'string', 'max:120', Rule::exists('departments', 'name')],
                'person_to_see' => 'nullable|string|max:255',
            ], [
                'calibration_category.required' => 'Choose who the visitor is: truck driver, truck supervisor, calibrator or other.',
                'details.required' => 'Enter what the visitor brought.',
            ]);
            $category = $data['calibration_category'];
        } else {
            $data = $request->validate([
                'details' => 'required|string|max:500',
                'department' => ['nullable', 'string', 'max:120', Rule::exists('departments', 'name')],
                'person_to_see' => 'nullable|string|max:255',
            ], ['details.required' => 'Enter the details of the visit.']);
        }

        DB::transaction(function () use ($request, $visit, $data, $isDelivery, $category) {
            $detail = $visit->detail()->updateOrCreate([], [
                'details' => trim($data['details']),
                'department' => filled($data['department'] ?? null) ? $data['department'] : null,
                'person_to_see' => filled($data['person_to_see'] ?? null) ? trim($data['person_to_see']) : null,
                'delivery_company' => $isDelivery ? trim($data['delivery_company']) : null,
                'recorded_by' => $request->user()->id,
            ]);

            $detail->forceFill(['calibration_category' => $category])->save();

            if ($isDelivery) {
                $visit->forceFill(['delivery_to' => $data['delivery_to']])->save();
            }
        });

        return redirect()->route('rigrec.visits.show', $visit)->with('success', 'Visit details saved.');
    }

    public function store(Request $request, VisitorVisit $visit)
    {
        if ($message = $this->problem($visit)) {
            return redirect()->route('rigrec.index')->with('error', $message);
        }

        if (! $visit->detail()->exists()) {
            return redirect()->route('rigrec.visits.show', $visit)
                ->with('error', 'Record the visit details first, then receive the visitor.');
        }

        $validated = $request->validate(['destination' => 'nullable|string|max:255']);
        $detail = $visit->detail;

        VisitorReception::create([
            'visitor_visit_id' => $visit->id,
            'destination' => filled($validated['destination'] ?? null)
                ? trim($validated['destination'])
                : ($detail->department ?: ($detail->person_to_see ?: 'Rig')),
            'meeting_with' => $detail->person_to_see,
            'purpose_confirmed' => Str::limit($detail->details ?: $visit->purpose, 250, ''),
            'served' => false,
            'received_by' => $request->user()->id,
        ]);

        return redirect()->route('rigrec.visits.show', $visit)->with('success', "{$visit->name} received.");
    }

    public function markServed(Request $request, VisitorReception $reception)
    {
        abort_unless($reception->visit?->site === 'rig', 404);

        if ($reception->served) {
            return back()->with('error', 'That visit is already marked as served.');
        }

        $validated = $request->validate(['note' => 'nullable|string|max:500']);

        $reception->update(['served' => true, 'served_at' => now(), 'note' => $validated['note'] ?? null]);

        return back()->with('success', 'Marked as served.');
    }

    // The receptionist confirms they have seen a "left without being served" record.
    public function acknowledge(Request $request, VisitException $exception)
    {
        abort_unless($exception->type === 'left_unserved' && $exception->visit?->site === 'rig', 404);

        if ($exception->acknowledged_at) {
            return back()->with('error', 'That record was already acknowledged.');
        }

        $exception->update([
            'acknowledged_by' => $request->user()->id,
            'acknowledged_at' => now(),
        ]);

        return back()->with('success', "Acknowledged: {$exception->visit->name}.");
    }
}