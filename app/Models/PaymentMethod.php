<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class PaymentMethod extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'name',
        'slug',
        'sort',
        'image',
        'require_confirmation',
        'is_active',
        'deleted_by', 'cod', 'bank_name', 'payment_number', 'payment_account_holder',
    ];

    public array $translatable = ['name'];
}
