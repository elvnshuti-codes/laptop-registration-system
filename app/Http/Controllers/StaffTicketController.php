<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\StaffEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// The staff ticket carries the check-out code. The officer who has just checked someone in gets it to print once
// (for 10 minutes after the check-in or the last device added). After that only an Administrator can open it, and
// every reprint is counted on the ticket itself and written to the audit log.
class StaffTicketController extends Controller
{
    private const FRESH_MINUTES = 10;

    public function show(Request $request, StaffEntry $entry)
    {
        $entry->load(['employee', 'devices.device', 'checkedInBy']);
        $user = $request->user();

        $latest = collect([$entry->checked_in_at])->merge($entry->devices->pluck('added_at'))->filter()->max();
        $fresh = $latest !== null && $latest->gt(now()->subMinutes(self::FRESH_MINUTES));

        if (! $fresh && ! $user->hasRole('Administrator')) {
            AuditLog::record('staff_ticket_denied', "{$user->name} tried to open the ticket of {$entry->employee->name} (Administrator only).", ['entry_id' => $entry->id]);

            return redirect()->route('entry.staff.index')
                ->withErrors(['ticket' => 'Only an Administrator can open or reprint a staff ticket. Send the staff member to the Administrator.']);
        }

        if (! $fresh) {
            $entry->forceFill([
                'reprint_count' => (int) $entry->reprint_count + 1,
                'last_reprinted_by' => $user->id,
                'last_reprinted_at' => now(),
            ])->save();

            AuditLog::record(
                'staff_ticket_reprinted',
                "{$user->name} reprinted the ticket of {$entry->employee->name} (reprint no. {$entry->reprint_count}).",
                ['entry_id' => $entry->id, 'reprint_count' => $entry->reprint_count]
            );
        }

        return view('entry.staff.ticket', [
            'entry' => $entry,
            'reprintedBy' => $entry->last_reprinted_by ? User::find($entry->last_reprinted_by) : null,
            'reprintedAt' => $entry->last_reprinted_at ? Carbon::parse($entry->last_reprinted_at) : null,
            'isReprint' => ! $fresh,
        ]);
    }
}