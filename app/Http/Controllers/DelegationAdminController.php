<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DelegationRequest;
use App\Support\Sms;
use Illuminate\Http\Request;

// Admin: every delegated gadget request, with cancel and the 5-year keep period for the delegate's ID details.
class DelegationAdminController extends Controller
{
    public const TABS = [
        'waiting' => 'Waiting',
        'used' => 'Used',
        'expired' => 'Expired',
        'cancelled' => 'Cancelled',
        'all' => 'All',
    ];

    public function index(Request $request)
    {
        $request->validate([
            'tab' => 'nullable|in:' . implode(',', array_keys(self::TABS)),
            'q' => 'nullable|string|max:100',
        ]);

        $tab = (string) $request->input('tab', 'waiting');
        $q = trim((string) $request->input('q'));

        $base = DelegationRequest::query();

        $counts = [
            'waiting' => (clone $base)->waiting()->count(),
            'used' => (clone $base)->where('status', 'used')->count(),
            'expired' => (clone $base)->where('status', 'active')->where('expires_at', '<=', now())->count(),
            'cancelled' => (clone $base)->where('status', 'cancelled')->count(),
            'all' => (clone $base)->count(),
        ];

        $requests = DelegationRequest::query()
            ->with(['employee', 'delegateEmployee', 'devices.device', 'usedBy'])
            ->when($tab === 'waiting', fn ($w) => $w->waiting())
            ->when($tab === 'used', fn ($w) => $w->where('status', 'used'))
            ->when($tab === 'expired', fn ($w) => $w->where('status', 'active')->where('expires_at', '<=', now()))
            ->when($tab === 'cancelled', fn ($w) => $w->where('status', 'cancelled'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('code', 'like', "%{$q}%")
                ->orWhere('delegate_name', 'like', "%{$q}%")
                ->orWhere('delegate_id_number', 'like', "%{$q}%")
                ->orWhereHas('employee', fn ($e) => $e->where('name', 'like', "%{$q}%")->orWhere('employee_id_number', 'like', "%{$q}%"))))
            ->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('admin.delegations.index', compact('requests', 'tab', 'q', 'counts'));
    }

    // A waiting request can be stopped: the code stops working.
    public function cancel(Request $request, DelegationRequest $delegation)
    {
        if (! $delegation->isWaiting()) {
            return back()->withErrors(['delegation' => 'Only a waiting request can be cancelled.']);
        }

        $delegation->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

        AuditLog::record(
            'delegation_cancelled',
            "Admin cancelled the request with code {$delegation->code} for {$delegation->employee->name}.",
            ['request_id' => $delegation->id, 'by_admin' => true]
        );

        try {
            if ($delegation->employee->phone) {
                Sms::send($delegation->employee->phone, "UNBS: Your gadget request with code {$delegation->code} was cancelled by the administrator.");
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "Request {$delegation->code} cancelled.");
    }

    // Keep the delegate's ID details longer than 5 years (for example during an investigation).
    public function extend(Request $request, DelegationRequest $delegation)
    {
        $data = $request->validate(['years' => 'required|integer|in:1,2,5'], ['years.in' => 'Choose 1, 2 or 5 more years.']);

        $from = $delegation->retain_until && $delegation->retain_until->isFuture() ? $delegation->retain_until->copy() : today();
        $delegation->forceFill(['retain_until' => $from->addYears((int) $data['years'])->toDateString()])->save();

        AuditLog::record(
            'delegation_retention_extended',
            "Keep period of request {$delegation->code} extended by {$data['years']} year(s), until {$delegation->retain_until->format('d M Y')}.",
            ['request_id' => $delegation->id]
        );

        return back()->with('success', "Request {$delegation->code} is kept until {$delegation->retain_until->format('d M Y')}.");
    }
}