<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (!$request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        $customers = $query->orderBy('name')->paginate($request->get('per_page', 20));

        return response()->json($customers);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20|unique:customers,phone',
            'email' => 'nullable|email|max:255',
            'date_of_birth' => 'nullable|date',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $customer = Customer::create($request->only([
            'name', 'phone', 'email', 'date_of_birth', 'address', 'notes',
        ]));

        return response()->json($customer, 201);
    }

    public function show(Customer $customer)
    {
        $customer->load([
            'prescriptions' => fn($q) => $q->with('examiner:id,name')->limit(3),
            'transactions' => fn($q) => $q->with('user:id,name')->limit(5),
        ]);

        return response()->json($customer);
    }

    public function update(Request $request, Customer $customer)
    {
        $request->validate([
            'name' => 'string|max:255',
            'phone' => 'nullable|string|max:20|unique:customers,phone,' . $customer->id,
            'email' => 'nullable|email|max:255',
            'date_of_birth' => 'nullable|date',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $customer->update($request->only([
            'name', 'phone', 'email', 'date_of_birth', 'address', 'notes', 'is_active',
        ]));

        return response()->json($customer);
    }

    public function destroy(Customer $customer)
    {
        $customer->update(['is_active' => false]);

        return response()->json(['message' => 'Pelanggan dinonaktifkan.']);
    }
}
