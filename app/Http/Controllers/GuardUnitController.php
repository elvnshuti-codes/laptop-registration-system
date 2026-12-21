<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\GuardUnit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Admin: the units officers belong to (SWATT, police units) and who handles each one at the guard desk.
class GuardUnitController extends Controller
{
    private const HANDLER_PERMISSIONS = ['manage guard desk', 'view guard attendance', 'approve guard access'];

    public function index()
    {
        $units = GuardUnit::withCount('guards')->with('users:id,name')->orderBy('name')->get();
        $candidates = User::permission(self::HANDLER_PERMISSIONS)->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.guards.units', compact('units', 'candidates'));
    }

    private function data(Request $request, ?GuardUnit $unit = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('guard_units', 'name')->ignore($unit?->id)],
            'label' => 'nullable|string|max:20',
        ], [
            'name.required' => 'Enter the unit name.',
            'name.unique' => 'A unit with that name already exists.',
        ]);

        $data['name'] = trim($data['name']);
        $data['label'] = filled($data['label'] ?? null) ? strtoupper(trim($data['label'])) : null;
        $data['is_police'] = $request->boolean('is_police');

        return $data;
    }

    public function store(Request $request)
    {
        GuardUnit::create($this->data($request) + ['is_active' => true]);

        return back()->with('success', 'Unit added.');
    }

    public function update(Request $request, GuardUnit $unit)
    {
        $unit->update($this->data($request, $unit));

        return back()->with('success', 'Unit saved.');
    }

    // A unit with officers is hidden from the "add officer" lists, never deleted.
    public function toggle(GuardUnit $unit)
    {
        $unit->update(['is_active' => ! $unit->is_active]);

        return back()->with('success', $unit->is_active ? 'Unit is available again.' : 'Unit hidden from the lists. Its officers keep it.');
    }

    // Who handles this unit at the guard desk.
    public function handlers(Request $request, GuardUnit $unit)
    {
        $request->validate(['users' => 'nullable|array', 'users.*' => 'integer']);

        $allowed = User::permission(self::HANDLER_PERMISSIONS)->pluck('id')->all();
        $ids = array_values(array_intersect(array_map('intval', (array) $request->input('users', [])), $allowed));

        $unit->users()->sync($ids);

        $names = User::whereIn('id', $ids)->orderBy('name')->pluck('name')->implode(', ');
        AuditLog::record('unit_handlers_changed', "Unit {$unit->name} is now handled by: " . ($names ?: 'nobody in particular (all desk users)') . '.');

        return back()->with('success', $ids ? 'Saved. Those people now see only their own units.' : 'Saved. Nobody is limited to this unit.');
    }
}