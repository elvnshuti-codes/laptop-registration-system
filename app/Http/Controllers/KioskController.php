<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\GuardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

// Admin: set the browser on a kiosk to one checkpoint. The setting is kept in that browser.
class KioskController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.kiosks.index', ['current' => GuardAccess::kiosk($request)]);
    }

    public function set(Request $request)
    {
        $data = $request->validate(['checkpoint' => ['required', Rule::in(array_keys(GuardAccess::CHECKPOINTS))]]);

        Cookie::queue(Cookie::make('kiosk_checkpoint', $data['checkpoint'], 60 * 24 * 365 * 5));
        AuditLog::record('kiosk_set', 'Set a browser as the kiosk for ' . GuardAccess::CHECKPOINTS[$data['checkpoint']] . '.');

        return back()->with('success', 'This browser is now the kiosk for ' . GuardAccess::CHECKPOINTS[$data['checkpoint']] . '.');
    }

    public function clear()
    {
        Cookie::queue(Cookie::forget('kiosk_checkpoint'));
        AuditLog::record('kiosk_cleared', 'Cleared the kiosk setting of a browser.');

        return back()->with('success', 'This browser is no longer set up as a kiosk.');
    }
}