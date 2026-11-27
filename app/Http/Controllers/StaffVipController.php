<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\StaffEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Admin: choose which staff are VIPs. A VIP gets a permanent pass code (UNBS-VIP-0001).
class StaffVipController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $results = collect();

        if ($q !== '') {
            $query = Employee::where('is_active', true)->where('is_vip', false);
            foreach (preg_split('/\s+/', $q) as $word) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$word}%")
                    ->orWhere('employee_id_number', 'like', "%{$word}%"));
            }
            $results = $query->orderBy('name')->limit(15)->get();
        }

        $vips = Employee::where('is_vip', true)
            ->withCount(['devices as device_count' => fn ($d) => $d->where('is_active', true)])
            ->orderBy('name')->get();

        // Entries that closed by themselves because a VIP was never checked out.
        $autoClosed = StaffEntry::with('employee')
            ->where('close_reason', 'vip_auto_closed')
            ->latest('checked_out_at')->limit(15)->get();

        return view('admin.vips.index', compact('q', 'results', 'vips', 'autoClosed'));
    }

    public function mark(Request $request, Employee $employee)
    {
        abort_unless($employee->is_active, 404);

        DB::transaction(function () use ($request, $employee) {
            // The pass code never changes: removing and re-adding a VIP keeps the same code.
            if (! $employee->vip_code) {
                $last = Employee::whereNotNull('vip_code')->pluck('vip_code')
                    ->map(fn ($code) => (int) substr($code, -4))->max() ?? 0;
                $employee->forceFill(['vip_code' => sprintf('UNBS-VIP-%04d', $last + 1)]);
            }

            $employee->forceFill([
                'is_vip' => true,
                'vip_marked_by' => $request->user()->id,
                'vip_marked_at' => now(),
            ])->save();
        });

        return redirect()->route('admin.vips.index')->with('success', "{$employee->name} is now a VIP ({$employee->vip_code}).");
    }

    public function remove(Employee $employee)
    {
        $employee->forceFill(['is_vip' => false])->save();

        return redirect()->route('admin.vips.index')->with('success', "{$employee->name} is no longer a VIP. The pass code {$employee->vip_code} is kept for the future.");
    }

    // The pass to print: name, code and barcode, with the registered devices listed.
    public function pass(Employee $employee)
    {
        abort_unless($employee->is_vip, 404);

        $devices = $employee->devices()->where('is_active', true)->orderBy('device_type')->get();

        return view('admin.vips.pass', compact('employee', 'devices'));
    }
}