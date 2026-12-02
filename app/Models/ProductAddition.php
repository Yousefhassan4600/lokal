<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductAddition extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'addition_id',
        'price',
        'deleted_by',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function addition()
    {
        return $this->belongsTo(Addition::class);
    }
}
