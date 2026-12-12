<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;
    protected $fillable = [
        'total',
        'status',
        'session_id',
        'user_address_id',
        'created_by',
        'updated_by',
    ];

    protected $appends = ['payment_status'];

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function userAddress()
    {
        return $this->belongsTo(UserAddress::class, 'user_address_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Latest payment attempt; a declined card can be retried, which adds another
    public function payment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // pending | awaiting_confirmation | paid | failed, for the order pages
    public function getPaymentStatusAttribute(): string
    {
        return match ($this->payment?->status) {
            'success' => 'paid',
            'awaiting_confirmation' => 'awaiting_confirmation',
            'failed', 'rejected' => 'failed',
            default => 'pending',
        };
    }

    // Marks the order paid and takes the stock off, once
    public function markPaid(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $order = static::lockForUpdate()->find($this->id);
            if ($order->status === 'paid') {
                return;
            }

            $payment->update(['status' => 'success', 'processed_at' => now()]);
            $order->update(['status' => 'paid']);

            foreach ($order->orderItems()->with('product', 'variant')->get() as $item) {
                $item->product?->decrement('quantity', $item->quantity);
                $item->variant?->decrement('quantity', $item->quantity);
            }

            $this->setRawAttributes($order->getAttributes());
        });
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
