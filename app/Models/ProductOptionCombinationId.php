<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductOptionCombinationId extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_combination_id',
        'product_option_id',
        'deleted_by',
    ];

    public function combination()
    {
        return $this->belongsTo(ProductOptionCombination::class, 'product_combination_id');
    }

    public function productOption()
    {
        return $this->belongsTo(ProductOption::class);
    }
}
