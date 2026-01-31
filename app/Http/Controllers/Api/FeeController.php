'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FeeStructure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FeeController extends Controller
{
    public function index(Request $request)
    {
        $fees = FeeStructure::where('tenant_id', $request->user()->tenant_id)
            ->when($request->class, function ($q) use ($request) {
                return $q->where('class', $request->class);
            })
            ->when($request->term, function ($q) use ($request) {
                return $q->where('term', $request->term);
            })
            ->paginate(15);

        return response()->json($fees);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'class' => 'required|string',
            'term' => 'required|string',
            'academic_year' => 'required|string',
            'tuition_fee' => 'numeric',
            'registration_fee' => 'numeric',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $feeStructure = FeeStructure::create(array_merge(
            $request->validated(),
            [
                'tenant_id' => $request->user()->tenant_id,
                'created_by' => $request->user()->id,
            ]
        ));

        $feeStructure->calculateTotal();

        return response()->json([
            'message' => 'Fee structure created successfully',
            'fee' => $feeStructure,
        ], 201);
    }

    public function show(Request $request, FeeStructure $fee)
    {
        if ($fee->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($fee);
    }

    public function update(Request $request, FeeStructure $fee)
    {
        if ($fee->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $fee->update($request->all());
        $fee->calculateTotal();

        return response()->json([
            'message' => 'Fee structure updated successfully',
            'fee' => $fee,
        ]);
    }

    public function destroy(Request $request, FeeStructure $fee)
    {
        if ($fee->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $fee->delete();

        return response()->json(['message' => 'Fee structure deleted successfully']);
    }

    public function duplicate(Request $request, FeeStructure $fee)
    {
        if ($fee->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $newFee = $fee->replicate();
        $newFee->save();

        return response()->json([
            'message' => 'Fee structure duplicated successfully',
            'fee' => $newFee,
        ], 201);
    }

    public function getStructures(Request $request)
    {
        $structures = FeeStructure::where('tenant_id', $request->user()->tenant_id)
            ->where('is_active', true)
            ->get();

        return response()->json($structures);
    }

    public function createStructure(Request $request)
    {
        return $this->store($request);
    }

    public function updateStructure(Request $request, FeeStructure $structure)
    {
        return $this->update($request, $structure);
    }

    public function deleteStructure(Request $request, FeeStructure $structure)
    {
        return $this->destroy($request, $structure);
    }
}
'''
