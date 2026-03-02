<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = User::withCount('transactions')
            ->withSum('transactions', 'total');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('employee_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if (!$request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        $employees = $query->orderBy('name')->paginate($request->get('per_page', 20));

        return response()->json($employees);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'employee_number' => 'required|string|max:20|unique:users,employee_number',
            'role' => 'required|in:admin,kasir,optometris,gudang',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|unique:users,email',
        ]);

        $employee = User::create([
            'name' => $request->name,
            'employee_number' => $request->employee_number,
            'role' => $request->role,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make('Karyawan@123'),
            'must_change_password' => true,
            'is_active' => true,
        ]);

        $employee->syncRoles([$request->role]);

        return response()->json($employee->makeHidden(['password']), 201);
    }

    public function show(User $employee)
    {
        $employee->loadCount('transactions');
        $employee->loadSum('transactions', 'total');

        return response()->json($employee->makeHidden(['password']));
    }

    public function update(Request $request, User $employee)
    {
        $request->validate([
            'name' => 'string|max:255',
            'role' => 'in:admin,kasir,optometris,gudang',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|unique:users,email,' . $employee->id,
            'is_active' => 'boolean',
        ]);

        $data = $request->only(['name', 'role', 'phone', 'email', 'is_active']);
        $employee->update($data);

        if ($request->filled('role')) {
            $employee->syncRoles([$request->role]);
        }

        return response()->json($employee->makeHidden(['password']));
    }

    public function resetPassword(User $employee)
    {
        $employee->update([
            'password' => Hash::make('Karyawan@123'),
            'must_change_password' => true,
        ]);

        return response()->json(['message' => 'Password berhasil direset ke "Karyawan@123".']);
    }
}
