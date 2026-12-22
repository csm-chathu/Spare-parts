<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index()
    {
        $user = request()->user();
        // Invoices that count towards the money columns: completed and not refunded
        $sorts = ['name' => 'name', 'sales' => 'sales_count', 'paid' => 'paid_amount', 'outstanding' => 'outstanding_amount'];
        $sort  = $sorts[request('sort')] ?? 'outstanding_amount';
        $dir   = request('dir') === 'asc' ? 'asc' : 'desc';
        $billed = fn($q) => $q->where('is_draft', false)->where('payment_status', '!=', 'refunded');
        $customers = Customer::withCount('sales')
            // amount_paid can include cash tendered above the total, so cap it
            ->withSum(['sales as paid_amount' => $billed], DB::raw('LEAST(amount_paid, total)'))
            ->withSum(['sales as outstanding_amount' => fn($q) => $billed($q)->due()], DB::raw('total - amount_paid'))
            ->when(!$user->isAdmin(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->orderByRaw("COALESCE($sort, 0) $dir")
            ->orderBy('name')
            ->when(request('search'), fn($q, $s) => $q->where(function ($inner) use ($s) {
                $inner->whereRaw('MATCH(name, phone, vehicle_number) AGAINST(? IN BOOLEAN MODE)', ["$s*"])
                    ->orWhere('email', 'like', "$s%")
                    // customers who bought an item with this name
                    ->orWhereHas('sales', fn($sq) => $sq->where('is_draft', false)
                        ->whereHas('items', fn($iq) => $iq->where('description', 'like', "%$s%")));
            }))
            ->paginate(request('per_page', 20));
        return response()->json($customers);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'email'          => 'nullable|email|unique:customers',
            'phone'          => 'nullable|string|max:30',
            'vehicle_number' => 'nullable|string|max:30',
            'address'        => 'nullable|string',
            'city'           => 'nullable|string|max:100',
            'country'        => 'nullable|string|max:100',
            'date_of_birth'  => 'nullable|date',
            'gender'         => 'nullable|in:male,female,other',
            'notes'          => 'nullable|string',
        ]);
        $data['branch_id'] = $request->user()->branch_id;
        return response()->json(Customer::create($data), 201);
    }

    public function show(Customer $customer)
    {
        $this->authorizeBranch($customer->branch_id);
        return response()->json($customer->load(['sales' => fn($q) => $q->with('items.product')->latest()->take(10)]));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'email'          => 'nullable|email|unique:customers,email,' . $customer->id,
            'phone'          => 'nullable|string|max:30',
            'vehicle_number' => 'nullable|string|max:30',
            'address'        => 'nullable|string',
            'city'           => 'nullable|string|max:100',
            'country'        => 'nullable|string|max:100',
            'date_of_birth'  => 'nullable|date',
            'gender'         => 'nullable|in:male,female,other',
            'notes'          => 'nullable|string',
        ]);
        $this->authorizeBranch($customer->branch_id);
        $customer->update($data);
        return response()->json($customer);
    }

    public function destroy(Customer $customer)
    {
        $this->authorizeBranch($customer->branch_id);
        $customer->delete();
        return response()->json(['message' => 'Customer deleted']);
    }

    public function all()
    {
        $user = request()->user();
        $query = Customer::orderBy('name');
        if (!$user->isAdmin()) {
            $query->where('branch_id', $user->branch_id);
        }
        return response()->json($query->get(['id', 'name', 'phone', 'vehicle_number']));
    }

    private function authorizeBranch(?int $branchId): void
    {
        $user = request()->user();
        if (!$user->isAdmin() && $user->branch_id !== $branchId) {
            abort(403, 'Forbidden for this branch.');
        }
    }
}
