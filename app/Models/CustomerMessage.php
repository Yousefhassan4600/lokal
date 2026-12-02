<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerMessage extends Model
{
    use HasFactory, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'customer_id',
        'message',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function markAsRead()
    {
        $this->is_read = true;
        $this->save();
    }
}
