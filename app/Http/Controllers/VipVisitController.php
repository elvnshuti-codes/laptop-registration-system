<?php

namespace App\Http\Controllers;

use App\Models\VisitorVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    private function vips()
    {
        return VisitorVisit::withoutGlobalScope('hide_vip')->where('visitor_visits.is_vip', true);
    }

    public function index(Request $request)
    {
        $code = trim((string) $request->query('code'));

        $onSite = $this->vips()->whereNull('gate_checked_out_at')->with('vehicles')
            ->when($code !== '', fn ($q) => $q->where('visit_code', 'like', '%' . strtoupper($code) . '%'))
            ->orderByDesc('gate_checked_in_at')->get();

        $leftToday = $this->vips()->whereNotNull('gate_checked_out_at')
            ->whereDate('gate_checked_out_at', today())->orderByDesc('gate_checked_out_at')->get();

        return view('vip.index', [
            'code' => $code,
            'onSite' => $onSite,
            'leftToday' => $leftToday,
            'canSee' => $request->user()->can('view vip visits'),
            'sites' => self::SITES,
        ]);
    }

    public function create(Request $request)
    {
        $location = $request->user()->location;
        $site = $location === 'Rig' ? 'rig' : ($location === 'Sample House' ? 'sample_house' : 'standard_house');

        return view('vip.create', ['sites' => self::SITES, 'defaultSite' => $site]);
    }

    // A surprise visit: the host office or its representative registers the VIP on the spot.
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

        $plates = collect($data['plates'] ?? [])
            ->map(fn ($plate) => strtoupper(preg_replace('/\s+/', ' ', trim((string) $plate))))
            ->filter()->unique()->values();

        if ($plates->isEmpty() && ! $request->boolean('no_vehicles')) {
            return back()->withInput()->withErrors([
                'plates' => 'Enter the number plate of every car in the entourage, or tick "No vehicles".',
            ]);
        }

        $visit = DB::transaction(function () use ($request, $data, $plates) {
            $today = now()->toDateString();

            DB::table('visitor_ticket_sequences')->insertOrIgnore([
                'ticket_date' => $today, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $sequence = DB::table('visitor_ticket_sequences')->where('ticket_date', $today)->lockForUpdate()->first();
            $next = $sequence->last_number + 1;
            DB::table('visitor_ticket_sequences')->where('id', $sequence->id)
                ->update(['last_number' => $next, 'updated_at' => now()]);

            $visit = VisitorVisit::withoutGlobalScope('hide_vip')->create([
                'visit_code' => sprintf('UNBS/VIP%03d/%s-%s', $next, now()->format('D'), strtoupper(now()->format('dMy'))),
                'name' => trim($data['name']),
                'purpose' => 'Official Business',
                'id_document_type' => 'Other',
                'id_document_other' => 'VIP: no document taken',
                'id_document_number' => 'VIP-' . strtoupper(Str::random(8)),
                'visitor_card_number' => 'VIP',
                'site' => $data['site'],
                'gate_note' => filled($data['gate_note'] ?? null) ? trim($data['gate_note']) : null,
                'gate_checked_in_at' => now(),
                // Entry and Reception are skipped for a VIP.
                'entry_cleared_at' => now(),
                'entry_cleared_by' => $request->user()->id,
                'is_vip' => true,
                'vip_title' => trim($data['vip_title']),
                'vip_host' => trim($data['vip_host']),
                'vip_headcount' => (int) $data['vip_headcount'],
                'vip_source' => 'surprise',
                'vip_registered_by' => $request->user()->id,
            ]);

            foreach ($plates as $plate) {
                $visit->vehicles()->create(['plate' => $plate]);
            }

            return $visit;
        });

        return redirect()->route('vip.ticket', $visit->id)->with('success', 'VIP registered. Print the ticket for protocol.');
    }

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
}