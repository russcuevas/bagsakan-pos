<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'dr_number',
        'quotation_id',
        'purchase_id',
        'customer_id',
        'warehouse_id',
        'status',
        'delivery_date',
        'delivered_at',
        'delivered_by',
        'proof_of_delivery_image',
        'recipient_name',
        'recipient_contact',
        'delivery_address',
        'notes',
        'sale_id',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'delivered_at' => 'datetime',
    ];

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function deliveredBy()
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function items()
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function getTotalCapitalCostAttribute(): float
    {
        return (float) $this->items->sum(function ($item) {
            return (float) $item->quantity * (float) $item->capital_cost;
        });
    }

    public function getTotalSellingAmountAttribute(): float
    {
        return (float) $this->items->sum('subtotal');
    }
}
