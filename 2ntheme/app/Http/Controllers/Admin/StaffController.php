<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    protected $permissionsList = [
        'destinations' => 'Manage Destinations',
        'hotels'       => 'Manage Hotels',
        'packages'     => 'Manage Packages',
        'transfer'     => 'Manage Transfer (Routes/Vehicles/Bookings)',
        'blog'         => 'Manage Blog Posts & Categories',
        'media'        => 'Manage Media Manager',
        'inquiries'    => 'Manage Inquiries',
        'customers'    => 'Manage Customers',
        'bookings'     => 'Manage Bookings (Package & Transfer)',
        'reports'      => 'View Reports',
        'vendors'      => 'Manage Vendors',
        'settings'     => 'Manage Global Settings & SMTP',
    ];

    public function index()
    {
        $staffMembers = User::where('role', 'staff')->latest()->paginate(20);
        return view('admin.staff.index', compact('staffMembers'));
    }

    public function create()
    {
        $permissions = $this->permissionsList;
        return view('admin.staff.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', Password::defaults()],
            'permissions' => ['nullable', 'array'],
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'staff',
            'permissions' => $request->permissions ?? [],
        ]);

        return redirect()->route('admin.staff.index')->with('success', 'Staff member created successfully.');
    }

    public function edit(User $staff)
    {
        if ($staff->role !== 'staff') {
            abort(403, 'Unauthorized.');
        }

        $permissions = $this->permissionsList;
        return view('admin.staff.edit', compact('staff', 'permissions'));
    }

    public function update(Request $request, User $staff)
    {
        if ($staff->role !== 'staff') {
            abort(403, 'Unauthorized.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $staff->id],
            'password' => ['nullable', Password::defaults()],
            'permissions' => ['nullable', 'array'],
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'permissions' => $request->permissions ?? [],
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $staff->update($data);

        return redirect()->route('admin.staff.index')->with('success', 'Staff member updated successfully.');
    }

    public function destroy(User $staff)
    {
        if ($staff->role !== 'staff') {
            abort(403, 'Unauthorized.');
        }

        $staff->delete();

        return redirect()->route('admin.staff.index')->with('success', 'Staff member deleted successfully.');
    }
}
