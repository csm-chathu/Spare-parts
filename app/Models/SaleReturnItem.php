<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleReturnItem extends Model
{
    protected $fillable = [
        'sale_return_id', 'sale_item_id', 'product_id',
        'description', 'quantity', 'unit_price', 'total',
    ];

    protected $casts = [
        'unit_price' => 'float',
        'total'      => 'float',
    ];

    public function saleReturn() { return $this->belongsTo(SaleReturn::class); }
    public function product()    { return $this->belongsTo(Product::class); }
}
