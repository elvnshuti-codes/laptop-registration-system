<?php

namespace App\Http\Controllers;

use App\Models\StaffEntry;
use App\Models\VisitorVisit;

// The Rig Officer's home: visitors on site at the Rig, and the staff laptops inside.
class RigController extends Controller
{
    public function index()
    {
        $visits = VisitorVisit::where('site', 'rig')
            ->whereNotNull('gate_checked_in_at')->whereNull('gate_checked_out_at')
            ->withCount(['devices as devices_on_site' => fn ($q) => $q->whereNull('device_checked_out_at')])
            ->orderByDesc('gate_checked_in_at')->get();

        $staffInside = StaffEntry::whereNull('checked_out_at')->where('location', 'rig')->count();

        return view('rig.index', compact('visits', 'staffInside'));
    }
}