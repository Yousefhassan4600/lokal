<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Slider extends Model
{
    use HasFactory, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'image',
        'phone_image',
        'url',
        'is_active',
        'deleted_by',
    ];
}
