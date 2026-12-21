<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Admin: who signed in, who failed to, and every change to access.
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'event' => 'nullable|string|max:60',
            'q' => 'nullable|string|max:100',
        ], ['to.after_or_equal' => 'The "to" date cannot be before the "from" date.']);

        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : today()->subDays(6);
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : today();
        $q = trim((string) $request->input('q'));
        $event = (string) $request->input('event');

        $logs = AuditLog::query()
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($event !== '' && isset(AuditLog::EVENTS[$event]), fn ($query) => $query->where('event', $event))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('user_name', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")
                ->orWhere('ip', 'like', "%{$q}%")))
            ->orderByDesc('id')
            ->paginate(50)->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'events' => AuditLog::EVENTS,
            'f' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'event' => $event, 'q' => $q],
        ]);
    }
}