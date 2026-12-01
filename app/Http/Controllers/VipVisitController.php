<?php

namespace App\Http\Controllers;

use App\Models\VisitorBooking;
use App\Models\VisitorVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Visitor VIPs (ministers, board members, the President). One registration at any checkpoint covers
// Gate, Entry and Reception, and the VIP can be checked out anywhere. Names are shown only to people
// with "view vip visits"; everyone else sees the ticket code.
class VipVisitController extends Controller
{
    private const SITES = [
        'standard_house' => 'Standard House',
        'sample_house' => 'Sample House',
        'rig' => 'Rig',
    ];

    // Letters and digits without 0/O and 1/I, so a code cannot be misread.
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private function vips()
    {
        return VisitorVisit::withoutGlobalScope('hide_vip')->where('visitor_visits.is_vip', true);
    }

    private function vipBookings()
    {
        return VisitorBooking::withoutGlobalScope('hide_vip')->where('visitor_bookings.is_vip', true);
    }

    private function defaultSite(Request $request): string
    {
        $location = $request->user()->location;

        return $location === 'Rig' ? 'rig' : ($location === 'Sample House' ? 'sample_house' : 'standard_house');
    }

    public function index(Request $request)
    {
        $code = trim((string) $request->query('code'));

        $onSite = $this->vips()->whereNull('gate_checked_out_at')->with('vehicles')
            ->when($code !== '', fn ($q) => $q->where('visit_code', 'like', '%' . strtoupper($code) . '%'))
            ->orderByDesc('gate_checked_in_at')->get();

        $leftToday = $this->vips()->whereNotNull('gate_checked_out_at')
            ->whereDate('gate_checked_out_at', today())->orderByDesc('gate_checked_out_at')->get();

        $expected = $this->vipBookings()->where('status', 'expected')
            ->whereDate('expected_date', '>=', today())
            ->orderBy('expected_date')->orderBy('expected_time')->get();

        return view('vip.index', [
            'code' => $code,
            'onSite' => $onSite,
            'leftToday' => $leftToday,
            'expected' => $expected,
            'canSee' => $request->user()->can('view vip visits'),
            'sites' => self::SITES,
        ]);
    }

    // --- Surprise visit: the host office registers the VIP on the spot ---------------------------

    public function create(Request $request)
    {
        return view('vip.create', ['sites' => self::SITES, 'defaultSite' => $this->defaultSite($request)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'vip_title' => 'required|string|max:120',
            'vip_host' => 'required|string|max:150',
            'vip_headcount' => 'required|integer|min:1|max:500',
            'no_vehicles' => 'nullable|boolean',
            'plates' => 'nullable|array|max:40',
            'plates.*' => 'nullable|string|max:20',
            'site' => 'required|in:' . implode(',', array_keys(self::SITES)),
            'gate_note' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Enter the name of the VIP.',
            'vip_title.required' => "Enter the VIP's title (e.g. Minister of Trade).",
            'vip_host.required' => 'Enter the host office or the representative receiving the VIP.',
            'vip_headcount.required' => 'Count everyone in the entourage, including the VIP.',
        ]);

        $plates = $this->plates($request, $data);
        if ($plates === null) {
            return back()->withInput()->withErrors([
                'plates' => 'Enter the number plate of every car in the entourage, or tick "No vehicles".',
            ]);
        }

        $visit = $this->createVisit($request, [
            'name' => trim($data['name']),
            'id_document_type' => 'Other',
            'id_document_other' => 'VIP: no document taken',
            'id_document_number' => 'VIP-' . strtoupper(Str::random(8)),
            'vip_title' => trim($data['vip_title']),
            'vip_host' => trim($data['vip_host']),
            'vip_headcount' => (int) $data['vip_headcount'],
            'vip_source' => 'surprise',
            'site' => $data['site'],
            'gate_note' => filled($data['gate_note'] ?? null) ? trim($data['gate_note']) : null,
        ], $plates);

        return redirect()->route('vip.ticket', $visit->id)->with('success', 'VIP registered. Print the ticket for protocol.');
    }

    // --- Booked VIP: booked ahead with full details; the officer confirms the arrival ----------

    public function bookingCreate()
    {
        return view('vip.booking-create');
    }

    public function bookingStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'vip_title' => 'required|string|max:120',
            'meeting_with' => 'required|string|max:255',
            'vip_headcount' => 'nullable|integer|min:1|max:500',
            'visitor_mobile_number' => 'nullable|string|max:20',
            'id_document_type' => 'required|in:National ID,Passport,Driving Permit,Other',
            'id_document_other' => 'required_if:id_document_type,Other|nullable|string|max:255',
            'id_document_number' => 'required|string|max:50',
            'expected_date' => 'required|date|after_or_equal:today',
            'expected_time' => 'nullable|date_format:H:i',
        ], [
            'name.required' => 'Enter the name of the VIP.',
            'vip_title.required' => "Enter the VIP's title.",
            'meeting_with.required' => 'Enter the host office or representative.',
            'id_document_number.required' => 'Enter the document number.',
        ]);

        $booking = VisitorBooking::withoutGlobalScope('hide_vip')->create([
            ...$data,
            'id_document_number' => strtoupper(trim($data['id_document_number'])),
            'purpose' => 'Official Business',
            'booking_code' => $this->makeCode(),
            'status' => 'expected',
            'is_vip' => true,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('vip.index')
            ->with('success', "VIP booking created. Code {$booking->booking_code}: the officer scans it on arrival.");
    }

    public function bookingCancel(int $id)
    {
        $booking = $this->vipBookings()->findOrFail($id);

        if ($booking->status !== 'expected') {
            return back()->withErrors(['vip' => 'Only an expected booking can be cancelled.']);
        }

        $booking->update(['status' => 'cancelled']);

        return back()->with('success', "Booking {$booking->booking_code} cancelled.");
    }

    // Scan or type a booking code on the VIP screen.
    public function lookup(Request $request)
    {
        $request->validate(['booking_code' => 'required|string|max:50']);

        return redirect()->route('vip.arrive', strtoupper(trim($request->input('booking_code'))));
    }

    // The officer scanned the booking code: confirm head count and cars, and the VIP is in.
    public function arrive(Request $request, string $code)
    {
        $booking = $this->vipBookings()->where('booking_code', strtoupper($code))->first();

        if ($problem = $this->bookingProblem($booking)) {
            return back()->withErrors(['booking_code' => $problem]);
        }

        return view('vip.arrive', [
            'booking' => $booking,
            'canSee' => $request->user()->can('view vip visits'),
            'sites' => self::SITES,
            'defaultSite' => $this->defaultSite($request),
        ]);
    }

    public function arriveStore(Request $request, string $code)
    {
        $data = $request->validate([
            'vip_headcount' => 'required|integer|min:1|max:500',
            'no_vehicles' => 'nullable|boolean',
            'plates' => 'nullable|array|max:40',
            'plates.*' => 'nullable|string|max:20',
            'site' => 'required|in:' . implode(',', array_keys(self::SITES)),
            'gate_note' => 'nullable|string|max:500',
        ], ['vip_headcount.required' => 'Count everyone in the entourage, including the VIP.']);

        $plates = $this->plates($request, $data);
        if ($plates === null) {
            return back()->withInput()->withErrors([
                'plates' => 'Enter the number plate of every car in the entourage, or tick "No vehicles".',
            ]);
        }

        try {
            $visit = DB::transaction(function () use ($request, $code, $data, $plates) {
                // Lock the booking so one booking can never be used twice.
                $booking = $this->vipBookings()->where('booking_code', strtoupper($code))->lockForUpdate()->first();

                if ($problem = $this->bookingProblem($booking)) {
                    throw ValidationException::withMessages(['booking_code' => $problem]);
                }

                $visit = $this->createVisit($request, [
                    'name' => $booking->name,
                    'visitor_mobile_number' => $booking->visitor_mobile_number,
                    'id_document_type' => $booking->id_document_type,
                    'id_document_other' => $booking->id_document_other,
                    'id_document_number' => $booking->id_document_number,
                    'vip_title' => $booking->vip_title,
                    'vip_host' => $booking->meeting_with,
                    'vip_headcount' => (int) $data['vip_headcount'],
                    'vip_source' => 'booking',
                    'site' => $data['site'],
                    'gate_note' => filled($data['gate_note'] ?? null) ? trim($data['gate_note']) : null,
                ], $plates);

                $booking->update(['status' => 'arrived', 'arrived_at' => now(), 'visitor_visit_id' => $visit->id]);

                return $visit;
            });
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('vip.ticket', $visit->id)->with('success', 'VIP checked in. Print the ticket for protocol.');
    }

    // --- Ticket and check-out ---------------------------------------------------------------------

    public function ticket(Request $request, int $id)
    {
        $visit = $this->vips()->with('vehicles')->findOrFail($id);

        // The name is printed for protocol: only for people allowed to see it, or the one who registered the visit.
        $canSee = $request->user()->can('view vip visits') || $visit->vip_registered_by === $request->user()->id;

        return view('vip.ticket', compact('visit', 'canSee'));
    }

    // Check-out anywhere: one tap.
    public function checkOut(Request $request, int $id)
    {
        $visit = $this->vips()->findOrFail($id);

        if ($visit->gate_checked_out_at) {
            return redirect()->route('vip.index')->withErrors(['vip' => 'This VIP is already checked out.']);
        }

        $visit->update([
            'gate_checked_out_at' => now(),
            'vip_checked_out_by' => $request->user()->id,
        ]);

        return redirect()->route('vip.index')->with('success', "VIP {$visit->visit_code} checked out.");
    }

    // --- Helpers ----------------------------------------------------------------------------------

    private function bookingProblem(?VisitorBooking $booking): ?string
    {
        if (! $booking) {
            return 'No VIP booking found with that code. Check it and try again.';
        }
        if ($booking->status === 'cancelled') {
            return "Booking {$booking->booking_code} was cancelled.";
        }
        if ($booking->status === 'arrived') {
            return "Booking {$booking->booking_code} has already been used.";
        }
        if ($booking->expected_date->isBefore(today())) {
            return "Booking {$booking->booking_code} has expired (it was for {$booking->expected_date->format('d M Y')}).";
        }
        if ($booking->expected_date->isAfter(today())) {
            return "Booking {$booking->booking_code} is for {$booking->expected_date->format('d M Y')}, not today.";
        }

        return null;
    }

    // Every car's plate, tidied. Null when there are no plates and "No vehicles" is not ticked.
    private function plates(Request $request, array $data)
    {
        $plates = collect($data['plates'] ?? [])
            ->map(fn ($plate) => strtoupper(preg_replace('/\s+/', ' ', trim((string) $plate))))
            ->filter()->unique()->values();

        if ($request->boolean('no_vehicles')) {
            return collect();
        }

        return $plates->isEmpty() ? null : $plates;
    }

    private function makeCode(): string
    {
        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = 'BK-' . $suffix;
        } while (VisitorBooking::withoutGlobalScope('hide_vip')->where('booking_code', $code)->exists());

        return $code;
    }

    // One VIP visit: Entry and Reception are skipped, and the visit number comes from the same daily sequence.
    private function createVisit(Request $request, array $fields, $plates): VisitorVisit
    {
        return DB::transaction(function () use ($request, $fields, $plates) {
            $today = now()->toDateString();

            DB::table('visitor_ticket_sequences')->insertOrIgnore([
                'ticket_date' => $today, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $sequence = DB::table('visitor_ticket_sequences')->where('ticket_date', $today)->lockForUpdate()->first();
            $next = $sequence->last_number + 1;
            DB::table('visitor_ticket_sequences')->where('id', $sequence->id)
                ->update(['last_number' => $next, 'updated_at' => now()]);

            $visit = VisitorVisit::withoutGlobalScope('hide_vip')->create([
                ...$fields,
                'visit_code' => sprintf('UNBS/VIP%03d/%s-%s', $next, now()->format('D'), strtoupper(now()->format('dMy'))),
                'purpose' => 'Official Business',
                'visitor_card_number' => 'VIP',
                'gate_checked_in_at' => now(),
                'entry_cleared_at' => now(),
                'entry_cleared_by' => $request->user()->id,
                'is_vip' => true,
                'vip_registered_by' => $request->user()->id,
            ]);

            foreach ($plates as $plate) {
                $visit->vehicles()->create(['plate' => $plate]);
            }

            return $visit;
        });
    }
}