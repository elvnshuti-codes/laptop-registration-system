<?php

namespace App\Http\Controllers;

use App\Models\GuardDuty;
use App\Models\StaffEntry;
use App\Models\VisitorVisit;
use Carbon\Carbon;
use Illuminate\Http\Request;

// Who is on site right now: visitors per area, staff with devices inside, and officers on duty.
class OnSiteController extends Controller
{
    // Each area, its stored site value, and the permission that lets a person see it.
    private const AREAS = [
        'standard' => ['label' => 'Standard House', 'site' => 'standard_house', 'permission' => 'view standard house data'],
        'sample' => ['label' => 'Sample House', 'site' => 'sample_house', 'permission' => 'view sample house data'],
        'rig' => ['label' => 'Rig', 'site' => 'rig', 'permission' => 'view rig data'],
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        // "View all areas" shows every area; otherwise only the areas the person may see data for.
        $keys = array_values(array_filter(
            array_keys(self::AREAS),
            fn ($key) => $user->can('view all areas') || $user->can(self::AREAS[$key]['permission'])
        ));
        abort_if(empty($keys), 403, 'Your account is not linked to an area.');

        $sites = array_map(fn ($key) => self::AREAS[$key]['site'], $keys);

        // VIPs are hidden from ordinary queries, so ask for them explicitly and split them out here.
        $visits = VisitorVisit::withoutGlobalScope('hide_vip')
            ->whereNotNull('gate_checked_in_at')->whereNull('gate_checked_out_at')
            ->whereIn('site', $sites)
            ->orderBy('gate_checked_in_at')
            ->get(['id', 'name', 'visit_code', 'purpose', 'site', 'is_vip', 'vip_title', 'vip_host', 'vip_headcount', 'gate_checked_in_at']);

        $startOfToday = today()->startOfDay();

        $areas = [];
        foreach ($keys as $key) {
            $mine = $visits->where('site', self::AREAS[$key]['site']);
            $regular = $mine->filter(fn ($v) => ! $v->is_vip);

            $areas[$key] = [
                'label' => self::AREAS[$key]['label'],
                'visitors' => $regular->count(),
                'older' => $regular->filter(fn ($v) => Carbon::parse($v->gate_checked_in_at)->lt($startOfToday))->count(),
                'vip' => $mine->filter(fn ($v) => (bool) $v->is_vip)->count(),
            ];
        }

        $labels = collect(self::AREAS)->mapWithKeys(fn ($a) => [$a['site'] => $a['label']]);
        $list = $visits->filter(fn ($v) => ! $v->is_vip)->take(200)->values();
        $vips = $user->can('view vip visits') ? $visits->filter(fn ($v) => (bool) $v->is_vip)->values() : collect();

        // Staff with devices inside: Rig is kept apart from the Entry checkpoints.
        $staff = StaffEntry::whereNull('checked_out_at')
            ->selectRaw('location, COUNT(*) as total')->groupBy('location')->pluck('total', 'location');
        $staffRig = in_array('rig', $keys, true) ? (int) ($staff['rig'] ?? 0) : null;
        $staffEntry = array_intersect(['standard', 'sample'], $keys)
            ? (int) $staff->except('rig')->sum()
            : null;

        // Officers on duty: only for people allowed to see the guard attendance report.
        $guards = $user->can('view guard attendance')
            ? GuardDuty::with(['officer', 'post', 'shift'])->whereNotNull('open_guard_id')->orderBy('checked_in_at')->get()
            : null;

        return view('onsite.index', compact('areas', 'list', 'vips', 'labels', 'staffRig', 'staffEntry', 'guards'));
    }
}