<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerBill;
use App\Models\Sale;
use Illuminate\Http\Request;

class CustomerBillController extends Controller
{
    public function show(Sale $sale)
    {
        return response()->json($sale->customerBill);
    }

    public function store(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.id'         => 'nullable',
            'items.*.description'=> 'required|string|max:255',
            'items.*.sku'        => 'nullable|string|max:100',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.bill_price' => 'required|numeric|min:0',
            'total'              => 'required|numeric|min:0',
        ]);

        $bill = CustomerBill::updateOrCreate(
            ['sale_id' => $sale->id],
            [
                'items'      => $data['items'],
                'total'      => $data['total'],
                'created_by' => auth()->id(),
            ]
        );

        return response()->json($bill, 201);
    }
}
