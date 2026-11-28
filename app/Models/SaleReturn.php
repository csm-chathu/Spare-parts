<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleReturn extends Model
{
    protected $fillable = [
        'return_number', 'sale_id', 'user_id', 'branch_id', 'customer_id',
        'total', 'refund_method', 'reason', 'notes',
    ];

    protected $casts = [
        'total' => 'float',
    ];

    public function sale()     { return $this->belongsTo(Sale::class); }
    public function user()     { return $this->belongsTo(User::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function branch()   { return $this->belongsTo(Branch::class); }
    public function items()    { return $this->hasMany(SaleReturnItem::class); }
}
