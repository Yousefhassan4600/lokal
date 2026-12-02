<?php

namespace App\Models;

use App\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Wallet extends Model
{
    protected $fillable = [
        'customer_id',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function deposit(array $data): WalletTransaction
    {
        return DB::transaction(function () use ($data): WalletTransaction {
            $locked = static::query()

                ->lockForUpdate()
                ->findOrFail($this->getKey());

            $amount = (float) data_get($data, 'amount');

            $transaction = $locked->transactions()->create([
                'wallet_id' => $locked->getKey(),
                'customer_id' => $locked->customer_id,
                'amount' => $amount,
                'type' => WalletTransactionType::DEPOSIT,
                'description' => data_get($data, 'description'),
                'source_type' => data_get($data, 'source')?->getMorphClass(),
                'source_id' => data_get($data, 'source')?->getKey(),
            ]);

            $locked->balance = (float) $locked->balance + $amount;
            $locked->save();

            $this->balance = $locked->balance;

            return $transaction;
        });
    }

    public function withdraw(array $data): WalletTransaction
    {
        return DB::transaction(function () use ($data): WalletTransaction {
            $locked = static::query()

                ->lockForUpdate()
                ->findOrFail($this->getKey());

            $amount = (float) data_get($data, 'amount');

            if (! $locked->canWithdraw($amount)) {
                throw ValidationException::withMessages([
                    'amount' => [__('Insufficient wallet balance.')],
                ]);
            }

            $transaction = $locked->transactions()->create([
                'wallet_id' => $locked->getKey(),
                'customer_id' => $locked->customer_id,
                'amount' => $amount,
                'type' => WalletTransactionType::WITHDRAWAL,
                'description' => data_get($data, 'description'),
                'source_type' => data_get($data, 'source')?->getMorphClass(),
                'source_id' => data_get($data, 'source')?->getKey(),
            ]);

            $locked->balance = (float) $locked->balance - $amount;
            $locked->save();

            $this->balance = $locked->balance;

            return $transaction;
        });
    }

    public function canWithdraw(int|float|null $amount = 0): bool
    {
        return is_numeric($amount) && $amount > 0 && (float) $this->balance >= $amount;
    }

    public function hasBalance(): bool
    {
        return is_numeric($this->balance) && (float) $this->balance > 0;
    }
}
