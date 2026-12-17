<?php

namespace App\Http\Controllers;

use App\Models\GuardDuty;
use App\Models\GuardDutyItem;
use App\Models\GuardEquipment;
use App\Models\GuardPost;
use App\Models\GuardShift;
use App\Support\GuardAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Admin: the lists the guard desk chooses from (where deployed, weapons and tools, shifts).
class GuardSetupController extends Controller
{
    private const KINDS = ['posts' => GuardPost::class, 'equipment' => GuardEquipment::class, 'shifts' => GuardShift::class];

    private function modelFor(string $kind): string
    {
        abort_unless(isset(self::KINDS[$kind]), 404);

        return self::KINDS[$kind];
    }

    public function index()
    {
        return view('admin.guards.setup', [
            'posts' => GuardPost::orderBy('area')->orderBy('name')->get(),
            'equipment' => GuardEquipment::orderBy('name')->get(),
            'shifts' => GuardShift::orderBy('name')->get(),
        ]);
    }

    private function rules(string $kind): array
    {
        return match ($kind) {
            'posts' => ['name' => 'required|string|max:80', 'area' => 'nullable|string|max:80', 'checkpoint' => ['nullable', Rule::in(array_keys(GuardAccess::CHECKPOINTS))]],
            'equipment' => ['name' => 'required|string|max:80'],
            default => ['name' => 'required|string|max:80'],
        };
    }

    private function data(Request $request, string $kind): array
    {
        $data = $request->validate($this->rules($kind), ['name.required' => 'Enter a name.']);
        $data['name'] = trim($data['name']);

        if ($kind === 'posts') {
            $data['area'] = filled($data['area'] ?? null) ? trim($data['area']) : null;
            $data['checkpoint'] = filled($data['checkpoint'] ?? null) ? $data['checkpoint'] : null;
        }
        if ($kind === 'equipment') {
            $data['is_firearm'] = $request->boolean('is_firearm');
        }

        return $data;
    }

    public function store(Request $request, string $kind)
    {
        $model = $this->modelFor($kind);
        $model::create($this->data($request, $kind));

        return back()->with('success', 'Added.');
    }

    public function update(Request $request, string $kind, int $id)
    {
        $model = $this->modelFor($kind);
        $model::findOrFail($id)->update($this->data($request, $kind));

        return back()->with('success', 'Saved.');
    }

    public function toggle(string $kind, int $id)
    {
        $model = $this->modelFor($kind);
        $row = $model::findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);

        return back()->with('success', $row->is_active ? 'Shown in the lists again.' : 'Hidden from the lists.');
    }

    // Deleted if never used. An entry with history is hidden instead, so old records keep their names.
    public function destroy(string $kind, int $id)
    {
        $model = $this->modelFor($kind);
        $row = $model::findOrFail($id);

        $used = match ($kind) {
            'posts' => GuardDuty::where('guard_post_id', $id)->exists(),
            'shifts' => GuardDuty::where('guard_shift_id', $id)->exists(),
            default => GuardDutyItem::where('guard_equipment_id', $id)->exists(),
        };

        if ($used) {
            $row->update(['is_active' => false]);

            return back()->with('success', 'It has history, so it was hidden from the lists instead of deleted.');
        }

        $row->delete();

        return back()->with('success', 'Deleted.');
    }
}