<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        $staff = User::where('is_super_admin', false)->orderByDesc('id')->paginate(20);
        $superAdmins = User::where('is_super_admin', true)->orderBy('id')->get();
        $modules = config('permissions.modules', []);

        return view('staff.index', compact('staff', 'superAdmins', 'modules'));
    }

    public function create()
    {
        $modules = config('permissions.modules', []);
        $member = new User(['is_active' => true, 'permissions' => ['dashboard']]);

        return view('staff.form', compact('member', 'modules'));
    }

    public function store(Request $request)
    {
        $validKeys = array_keys(config('permissions.modules', []));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'is_active' => ['nullable'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($validKeys)],
        ]);

        $perms = array_values(array_unique($data['permissions'] ?? []));
        if (! in_array('dashboard', $perms, true)) {
            $perms[] = 'dashboard';
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            'password' => Hash::make($data['password']),
            'is_super_admin' => false,
            'is_active' => $request->boolean('is_active', true),
            'permissions' => $perms,
        ]);

        return redirect()->route('staff.index')->with('success', 'New staff user create hoyeche.');
    }

    public function edit(User $staff)
    {
        abort_if($staff->is_super_admin, 403, 'Super admin account edit kora jabe na.');
        $modules = config('permissions.modules', []);
        $member = $staff;

        return view('staff.form', compact('member', 'modules'));
    }

    public function update(Request $request, User $staff)
    {
        abort_if($staff->is_super_admin, 403, 'Super admin account edit kora jabe na.');
        $validKeys = array_keys(config('permissions.modules', []));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'is_active' => ['nullable'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($validKeys)],
        ]);

        $perms = array_values(array_unique($data['permissions'] ?? []));
        if (! in_array('dashboard', $perms, true)) {
            $perms[] = 'dashboard';
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            'is_active' => $request->boolean('is_active'),
            'permissions' => $perms,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $staff->update($payload);

        return redirect()->route('staff.index')->with('success', 'Staff user o permission update hoyeche.');
    }

    public function toggle(User $staff)
    {
        abort_if($staff->is_super_admin, 403);
        $staff->update(['is_active' => ! $staff->is_active]);

        return back()->with('success', "{$staff->name} ekhon " . ($staff->is_active ? 'Active' : 'Inactive') . '.');
    }
}
