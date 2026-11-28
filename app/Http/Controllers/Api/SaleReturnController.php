<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleReturnController extends Controller
{
    public function index()
    {
        $user = request()->user();
        $returns = SaleReturn::with(['sale:id,invoice_number', 'customer:id,name', 'user:id,name'])
            ->when(!$user->isAdmin(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->latest()
            ->paginate(request('per_page', 20));

        return response()->json($returns);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sale_id'               => 'required|exists:sales,id',
            'reason'                => 'nullable|string|max:500',
            'notes'                 => 'nullable|string',
            'refund_method'         => 'required|in:cash,card,bank_transfer,store_credit',
            'items'                 => 'required|array|min:1',
            'items.*.sale_item_id'  => 'required|exists:sale_items,id',
            'items.*.quantity'      => 'required|integer|min:1',
        ]);

        $user = $request->user();
        $sale = Sale::with('items')->findOrFail($data['sale_id']);

        if (!$user->isAdmin() && $user->branch_id !== $sale->branch_id) {
            abort(403, 'Forbidden for this branch.');
        }

        $returnItems = [];
        $total = 0;

        foreach ($data['items'] as $row) {
            $saleItem = $sale->items->firstWhere('id', $row['sale_item_id']);
            if (!$saleItem) {
                return response()->json(['message' => 'Sale item not found on this sale.'], 422);
            }
            if ($row['quantity'] > $saleItem->quantity) {
                return response()->json([
                    'message' => "Return quantity ({$row['quantity']}) exceeds sold quantity ({$saleItem->quantity}) for: {$saleItem->description}",
                ], 422);
            }
            $unitPrice  = $saleItem->our_price ?: $saleItem->unit_price;
            $lineTotal  = $unitPrice * $row['quantity'];
            $total     += $lineTotal;

            $returnItems[] = [
                'sale_item_id' => $saleItem->id,
                'product_id'   => $saleItem->product_id,
                'description'  => $saleItem->description,
                'quantity'     => $row['quantity'],
                'unit_price'   => $unitPrice,
                'total'        => $lineTotal,
            ];
        }

        $returnCount  = SaleReturn::where('sale_id', $sale->id)->count();
        $returnNumber = 'RET-' . $sale->invoice_number . '-' . str_pad($returnCount + 1, 2, '0', STR_PAD_LEFT);

        DB::beginTransaction();
        try {
            $saleReturn = SaleReturn::create([
                'return_number' => $returnNumber,
                'sale_id'       => $sale->id,
                'user_id'       => $user->id,
                'branch_id'     => $sale->branch_id,
                'customer_id'   => $sale->customer_id,
                'total'         => $total,
                'refund_method' => $data['refund_method'],
                'reason'        => $data['reason'] ?? null,
                'notes'         => $data['notes'] ?? null,
            ]);

            foreach ($returnItems as $item) {
                SaleReturnItem::create(array_merge($item, ['sale_return_id' => $saleReturn->id]));

                if ($item['product_id']) {
                    \App\Models\Product::where('id', $item['product_id'])
                        ->increment('stock_quantity', $item['quantity']);
                }
            }

            // Mark sale as refunded if fully returned
            $totalReturned = SaleReturn::where('sale_id', $sale->id)->sum('total') + $total;
            if ($totalReturned >= $sale->total) {
                $sale->update(['payment_status' => 'refunded']);
            }

            DB::commit();
            return response()->json(
                $saleReturn->load(['items.product:id,name,sku', 'sale:id,invoice_number', 'customer:id,name', 'user:id,name']),
                201
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(SaleReturn $saleReturn)
    {
        $user = request()->user();
        if (!$user->isAdmin() && $user->branch_id !== $saleReturn->branch_id) {
            abort(403, 'Forbidden for this branch.');
        }
        return response()->json(
            $saleReturn->load(['items.product:id,name,sku', 'sale:id,invoice_number,total', 'customer:id,name,phone', 'user:id,name'])
        );
    }
}
