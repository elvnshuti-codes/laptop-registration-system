<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\AuditLog;
use App\Models\User;
use Spatie\Permission\Models\Role;
class UserManagementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        abort_unless(auth()->user()->can('manage users'), 403);

        $users = User::with('roles')->latest()->get();
    
        return view('users.index', ['users' => $users]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        abort_unless(auth()->user()->can('manage users'), 403);

    $roles = Role::orderBy('name')->get();

    return view('users.create', ['roles' => $roles]);
    }

    // The rules shared by "add" and "edit". A person can hold one or more roles.
    private function roleRules(Request $request): array
    {
        $entryOfficer = in_array('Entry Officer', (array) $request->input('roles', []), true);

        return [
            'roles' => 'required|array|min:1',
            'roles.*' => 'string|exists:roles,name',
            'location' => [Rule::requiredIf($entryOfficer), 'nullable', Rule::in(User::LOCATIONS)],
        ];
    }

    private const ROLE_MESSAGES = [
        'roles.required' => 'Choose at least one role.',
        'roles.min' => 'Choose at least one role.',
        'roles.*.exists' => 'That role does not exist.',
        'location.required' => 'Choose where this Entry Officer works.',
    ];

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('manage users'), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ] + $this->roleRules($request), self::ROLE_MESSAGES);

        $roles = array_values(array_unique($validated['roles']));
    
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'must_change_password' => true,
            // Only Entry Officers have a location.
            'location' => in_array('Entry Officer', $roles, true) ? $validated['location'] : null,
        ]);
    
        $user->syncRoles($roles);

        AuditLog::record('user_created', "Created the user {$user->name} ({$user->email}) with roles: " . implode(', ', $roles) . '.');

        return redirect()->route('users.index')->with('success', 'User created successfully.');

    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        abort_unless(auth()->user()->can('manage users'), 403);

    $roles = Role::orderBy('name')->get();

    return view('users.edit', ['user' => $user, 'roles' => $roles]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        abort_unless(auth()->user()->can('manage users'), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
        ] + $this->roleRules($request), self::ROLE_MESSAGES);

        $roles = array_values(array_unique($validated['roles']));
        $rolesBefore = $user->getRoleNames()->all();

        // Nobody can lock themselves out by removing their own Administrator role.
        if ($user->id === auth()->id() && $user->hasRole('Administrator') && ! in_array('Administrator', $roles, true)) {
            throw ValidationException::withMessages(['roles' => 'You cannot remove the Administrator role from your own account.']);
        }
    
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            // Only Entry Officers have a location.
            'location' => in_array('Entry Officer', $roles, true) ? $validated['location'] : null,
        ]);

        if (!empty($validated['password'])) {
        $user->update([
            'password' => $validated['password'],
            'must_change_password' => true,
        ]);
        }
    
    
        $user->syncRoles($roles);

        $note = "Updated {$user->name} ({$user->email}).";
        if (array_diff($rolesBefore, $roles) || array_diff($roles, $rolesBefore)) {
            $note .= ' Roles: ' . (implode(', ', $rolesBefore) ?: 'none') . ' to ' . implode(', ', $roles) . '.';
        }
        if (! empty($validated['password'])) {
            $note .= ' Password reset.';
        }
        AuditLog::record('user_updated', $note);

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        abort_unless(auth()->user()->can('manage users'), 403);

    abort_if($user->id === auth()->id(), 403, 'You cannot delete your own account.');

    AuditLog::record('user_deleted', "Deleted the user {$user->name} ({$user->email}).");
    $user->delete();

    return redirect()->route('users.index')->with('success', 'User deleted.');
    }
}