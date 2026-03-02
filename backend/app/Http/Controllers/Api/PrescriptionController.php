<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Prescription;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    public function index(Customer $customer)
    {
        $prescriptions = $customer->prescriptions()->with('examiner:id,name')->get();

        return response()->json($prescriptions);
    }

    public function store(Request $request, Customer $customer)
    {
        $request->validate([
            'date_checked' => 'required|date',
            'doctor_name' => 'nullable|string|max:255',
            'r_sph' => 'nullable|numeric|between:-20,20',
            'r_cyl' => 'nullable|numeric|between:-10,10',
            'r_axis' => 'nullable|numeric|between:0,180',
            'r_add' => 'nullable|numeric|between:0,5',
            'l_sph' => 'nullable|numeric|between:-20,20',
            'l_cyl' => 'nullable|numeric|between:-10,10',
            'l_axis' => 'nullable|numeric|between:0,180',
            'l_add' => 'nullable|numeric|between:0,5',
            'pd_right' => 'nullable|numeric|between:20,40',
            'pd_left' => 'nullable|numeric|between:20,40',
            'notes' => 'nullable|string',
        ]);

        $prescription = $customer->prescriptions()->create(
            array_merge(
                $request->only([
                    'date_checked', 'doctor_name',
                    'r_sph', 'r_cyl', 'r_axis', 'r_add',
                    'l_sph', 'l_cyl', 'l_axis', 'l_add',
                    'pd_right', 'pd_left', 'notes',
                ]),
                ['user_id' => $request->user()->id]
            )
        );

        $prescription->load('examiner:id,name');

        return response()->json($prescription, 201);
    }

    public function show(Prescription $prescription)
    {
        $prescription->load(['customer:id,name', 'examiner:id,name']);

        return response()->json($prescription);
    }

    public function update(Request $request, Prescription $prescription)
    {
        $request->validate([
            'date_checked' => 'date',
            'doctor_name' => 'nullable|string|max:255',
            'r_sph' => 'nullable|numeric|between:-20,20',
            'r_cyl' => 'nullable|numeric|between:-10,10',
            'r_axis' => 'nullable|numeric|between:0,180',
            'r_add' => 'nullable|numeric|between:0,5',
            'l_sph' => 'nullable|numeric|between:-20,20',
            'l_cyl' => 'nullable|numeric|between:-10,10',
            'l_axis' => 'nullable|numeric|between:0,180',
            'l_add' => 'nullable|numeric|between:0,5',
            'pd_right' => 'nullable|numeric|between:20,40',
            'pd_left' => 'nullable|numeric|between:20,40',
            'notes' => 'nullable|string',
        ]);

        $prescription->update($request->only([
            'date_checked', 'doctor_name',
            'r_sph', 'r_cyl', 'r_axis', 'r_add',
            'l_sph', 'l_cyl', 'l_axis', 'l_add',
            'pd_right', 'pd_left', 'notes',
        ]));

        return response()->json($prescription);
    }

    public function destroy(Prescription $prescription)
    {
        $prescription->delete();

        return response()->json(['message' => 'Resep dihapus.']);
    }
}
