<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id', 'product_id', 'type', 'description', 'quantity', 'unit_price', 'our_price', 'discount', 'total',
    ];

    protected $casts = [
        'unit_price' => 'float',
        'our_price'  => 'float',
        'discount'   => 'float',
        'total'      => 'float',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
