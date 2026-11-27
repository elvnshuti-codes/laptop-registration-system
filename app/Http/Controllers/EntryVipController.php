<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\StaffEntry;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Entry officer: staff VIPs check in and out with one click. All their devices go with them, with no sticker scans.
class EntryVipController extends Controller
{
    private const LOCATION = 'entry';

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $query = Employee::where('is_vip', true)->where('is_active', true)
            ->with(['devices' => fn ($d) => $d->where('is_active', true)->orderBy('device_type')]);

        // A scanned pass code, a name or a staff ID all work.
        if ($q !== '') {
            foreach (preg_split('/\s+/', $q) as $word) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$word}%")
                    ->orWhere('employee_id_number', 'like', "%{$word}%")
                    ->orWhere('vip_code', 'like', "%{$word}%"));
            }
        }

        $vips = $query->orderBy('name')->get();

        $open = StaffEntry::whereNull('checked_out_at')
            ->whereIn('employee_id', $vips->pluck('id'))->get()->keyBy('employee_id');

        return view('entry.vips.index', compact('q', 'vips', 'open'));
    }

    public function checkIn(Request $request, Employee $employee)
    {
        abort_unless($employee->is_vip && $employee->is_active, 404);

        $open = StaffEntry::where('employee_id', $employee->id)->whereNull('checked_out_at')->first();

        if ($open) {
            // A VIP is never refused: an old entry that was never closed is closed for them and flagged to Admin.
            if ($open->isStale()) {
                StaffDeviceRequestController::closeEntry($open, 'vip_auto_closed', null);
            } else {
                return redirect()->route('entry.vips.index')->withErrors(['vip' => "{$employee->name} is already checked in."]);
            }
        }

        $devices = $employee->devices()->where('is_active', true)->get();

        if ($devices->isEmpty()) {
            return redirect()->route('entry.vips.index')
                ->withErrors(['vip' => "{$employee->name} has no registered devices. Register the devices first."]);
        }

        try {
            $entry = DB::transaction(function () use ($request, $employee, $devices) {
                $entry = StaffEntry::create([
                    'token' => 'ST-' . Str::upper(Str::random(10)),
                    'employee_id' => $employee->id,
                    'open_employee_id' => $employee->id,
                    'location' => self::LOCATION,
                    'checked_in_by' => $request->user()->id,
                    'checked_in_at' => now(),
                ]);

                foreach ($devices as $device) {
                    $entry->devices()->create([
                        'staff_device_id' => $device->id,
                        'open_device_id' => $device->id,
                    ]);
                }

                return $entry;
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return redirect()->route('entry.vips.index')
                    ->withErrors(['vip' => 'This VIP, or one of the devices, is already checked in.']);
            }

            throw $e;
        }

        return redirect()->route('entry.staff.ticket', $entry)
            ->with('success', "{$employee->name} checked in with {$devices->count()} device(s).");
    }

    public function checkOut(Request $request, Employee $employee)
    {
        abort_unless($employee->is_vip, 404);

        $entry = StaffEntry::where('employee_id', $employee->id)->whereNull('checked_out_at')->first();

        if (! $entry) {
            return redirect()->route('entry.vips.index')->withErrors(['vip' => "{$employee->name} is not checked in."]);
        }

        if ($entry->location !== self::LOCATION) {
            return redirect()->route('entry.vips.index')
                ->withErrors(['vip' => "{$employee->name} checked in at another checkpoint and must check out there."]);
        }

        $rowIds = [];

        DB::transaction(function () use ($request, $entry, &$rowIds) {
            $rows = $entry->devices()->whereNotNull('open_device_id')->get();

            foreach ($rows as $row) {
                $row->update(['checked_out_at' => now(), 'open_device_id' => null]);
                $rowIds[] = $row->id;
            }

            $entry->update([
                'checked_out_at' => now(),
                'checked_out_by' => $request->user()->id,
                'open_employee_id' => null,
            ]);
        });

        if (empty($rowIds)) {
            return redirect()->route('entry.vips.index')->with('success', "{$employee->name} checked out.");
        }

        // The same summary screen as every other staff check-out.
        return redirect()->route('entry.staff-out.slip', [
            'rows' => implode(',', $rowIds),
            'emp' => $employee->id,
        ])->with('success', "{$employee->name}: check-out recorded.");
    }
}