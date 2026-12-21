<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Guard;
use App\Models\GuardUnit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Admin: the register of security officers, the import, and the printable cards.
class GuardController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $unitId = (int) $request->input('unit');

        $guards = Guard::query()->with(['user', 'unit'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('full_name', 'like', "%{$q}%")
                ->orWhere('guard_number', 'like', "%{$q}%")))
            ->when($unitId, fn ($query) => $query->where('guard_unit_id', $unitId))
            ->orderBy('guard_unit_id')->orderBy('serial_no')->orderBy('full_name')
            ->paginate(50)->withQueryString();

        $units = GuardUnit::where('is_active', true)->orderBy('name')->get();

        return view('admin.guards.index', compact('guards', 'q', 'units', 'unitId'));
    }

    private function validated(Request $request, ?Guard $guard = null): array
    {
        $request->merge(['guard_number' => strtoupper(trim((string) $request->input('guard_number')))]);

        $data = $request->validate([
            'serial_no' => 'nullable|integer|min:1|max:99999',
            'full_name' => 'required|string|max:150',
            'guard_number' => ['required', 'string', 'max:60', Rule::unique('guards', 'guard_number')->ignore($guard?->id)],
            'phone' => 'nullable|string|max:20',
            'guard_unit_id' => ['required', Rule::exists('guard_units', 'id')],
            'rank_title' => 'nullable|string|max:40',
        ], [
            'full_name.required' => 'Enter the officer\'s full name.',
            'guard_number.required' => 'Enter the guard number.',
            'guard_number.unique' => 'That guard number is already registered.',
            'guard_unit_id.required' => 'Choose the unit the officer belongs to.',
        ]);

        $data['rank_title'] = filled($data['rank_title'] ?? null) ? strtoupper(trim($data['rank_title'])) : null;

        return $data;
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['full_name'] = trim($data['full_name']);

        $guard = new Guard($data);
        $guard->forceFill(['card_code' => Guard::newCardCode(), 'is_active' => true])->save();

        return back()->with('success', "{$guard->full_name} registered.");
    }

    public function update(Request $request, Guard $guard)
    {
        $data = $this->validated($request, $guard);
        $data['full_name'] = trim($data['full_name']);

        $guard->update($data);

        return back()->with('success', "{$guard->full_name} saved.");
    }

    public function toggle(Guard $guard)
    {
        $guard->update(['is_active' => ! $guard->is_active]);
        AuditLog::record('guard_switched', "Officer {$guard->display_name} ({$guard->guard_number}) was switched " . ($guard->is_active ? 'on.' : 'off.'));

        return back()->with('success', $guard->is_active ? "{$guard->full_name} is active." : "{$guard->full_name} is switched off: the card will no longer clock in.");
    }

    // A login account for an officer who operates a kiosk. It gets the Security Guard role; which
    // checkpoint it may open depends on where the officer is deployed today.
    public function createLogin(Request $request, Guard $guard)
    {
        if ($guard->user_id) {
            return back()->with('error', "{$guard->full_name} already has a login.");
        }

        $data = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ], [
            'email.unique' => 'That email already belongs to another user.',
            'password.min' => 'The temporary password needs at least 8 characters.',
        ]);

        $user = User::create([
            'name' => $guard->full_name,
            'email' => $data['email'],
            'password' => $data['password'],
            'must_change_password' => true,
        ]);
        $user->assignRole('Security Guard');

        $guard->forceFill(['user_id' => $user->id])->save();
        AuditLog::record('guard_login_created', "Created a login ({$user->email}) for officer {$guard->display_name} ({$guard->guard_number}).");

        return back()->with('success', "Login created for {$guard->full_name}. They must change the password at first sign-in.");
    }

    // A lost or copied card: a new secret code, and the old card stops working at once.
    public function reissue(Guard $guard)
    {
        $guard->forceFill(['card_code' => Guard::newCardCode()])->save();
        AuditLog::record('guard_card_reissued', "Issued a new card for officer {$guard->display_name} ({$guard->guard_number}). The old card stopped working.");

        return redirect()->route('admin.guards.cards', ['ids' => [$guard->id]])
            ->with('success', "New card issued for {$guard->full_name}. The old card no longer works: print this one and destroy the old one.");
    }

    // A CSV with the columns S/No, Guard Nbr, Rank (optional) and Full Names, for the unit chosen on the form.
    // Nothing is kept: the file is read and thrown away.
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
            'guard_unit_id' => ['required', Rule::exists('guard_units', 'id')],
        ], [
            'file.required' => 'Choose the CSV file.',
            'file.mimes' => 'Save the list as a CSV file first.',
            'guard_unit_id.required' => 'Choose the unit this list belongs to.',
        ]);
        $unitId = (int) $request->input('guard_unit_id');

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $line = fgets($handle);
        $line = preg_replace('/^\xEF\xBB\xBF/', '', (string) $line);
        $delimiter = substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';

        $key = fn ($text) => preg_replace('/[^a-z0-9]/', '', strtolower((string) $text));
        $columns = [];
        foreach (str_getcsv($line, $delimiter) as $i => $heading) {
            $columns[$key($heading)] = $i;
        }

        $pick = function (array $names) use ($columns) {
            foreach ($names as $n) {
                if (isset($columns[$n])) {
                    return $columns[$n];
                }
            }

            return null;
        };
        $serialAt = $pick(['sno', 'serialno', 'serial']);
        $numberAt = $pick(['guardnbr', 'guardnumber', 'guardno']);
        $nameAt = $pick(['fullnames', 'fullname', 'name', 'names']);
        $rankAt = $pick(['rank', 'ranktitle']);

        if ($numberAt === null || $nameAt === null) {
            fclose($handle);

            return back()->withErrors(['file' => 'The first row must have the headings: S/No, Guard Nbr, Full Names (and Rank for police).']);
        }

        $created = $updated = $skipped = 0;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $number = strtoupper(trim((string) ($row[$numberAt] ?? '')));
            $name = trim((string) ($row[$nameAt] ?? ''));
            $serial = $serialAt !== null ? (int) ($row[$serialAt] ?? 0) : 0;
            $rank = $rankAt !== null ? strtoupper(trim((string) ($row[$rankAt] ?? ''))) : '';

            if ($number === '' || $name === '') {
                $skipped++;
                continue;
            }

            $guard = Guard::where('guard_number', $number)->first();
            if ($guard) {
                $guard->update([
                    'full_name' => $name,
                    'serial_no' => $serial ?: $guard->serial_no,
                    'guard_unit_id' => $unitId,
                    'rank_title' => $rank !== '' ? $rank : $guard->rank_title,
                ]);
                $updated++;
            } else {
                $guard = new Guard([
                    'full_name' => $name, 'guard_number' => $number, 'serial_no' => $serial ?: null,
                    'guard_unit_id' => $unitId, 'rank_title' => $rank !== '' ? $rank : null,
                ]);
                $guard->forceFill(['card_code' => Guard::newCardCode(), 'is_active' => true])->save();
                $created++;
            }
        }
        fclose($handle);

        return back()->with('success', "Import done: {$created} added, {$updated} updated, {$skipped} skipped (missing name or guard number).");
    }

    // Printable cards: the chosen officers, or every active officer.
    public function cards(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));

        $guards = Guard::query()->with('unit')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->where('is_active', true))
            ->orderBy('guard_unit_id')->orderBy('serial_no')->orderBy('full_name')->get();

        return view('admin.guards.cards', compact('guards'));
    }
}