<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory ;

    protected $fillable = [
        'shipment_id',
        'factory_id',
        'invoice_number',
        'amount',
        'commission_type',
        'commission_value',
        'commission_status',
        'status',
        'issue_date',
        'due_date',
    ];

    protected $casts = [
        'status'            => 'integer',
        'commission_status' => 'integer',
        'amount'            => 'float',
        'commission_value'  =>  'float'
    ];

    protected $appends = ['amount_after_commission'];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class , 'shipment_id');
    }

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }

    public function getCommissionAmountAttribute()
    {
        return $this->commission_type === 'percentage'
            ? ($this->amount * $this->commission_value / 100)
            : $this->commission_value;
    }

    public function getAmountAfterCommissionAttribute(): float
    {
        $amount = (float) $this->amount;
        $commission = (float) $this->commission_value;

        if ($this->commission_type === 'percentage') {
            return round($amount - ($amount * $commission / 100), 2);
        }

        if ($this->commission_type === 'fixed') {
            return round($amount - $commission, 2);
        }

        return round($amount, 2);
    }

    protected static function booted() : void
    {
        static::creating(function($invoice){
            $invoice->invoice_number = self::generateInvoiceNumber();

            if(empty($invoice->issue_date)){
                $invoice->issue_date = Carbon::now();
            }

            if(empty($invoice->due_date)){
                $invoice->due_date = Carbon::parse($invoice->issue_date)->addDays(7);
            }

            if ($invoice->commission_type === 'percentage') {
                $invoice->commission_value = (int) $invoice->commission_value;
            }
        });
    }

    public static function generateInvoiceNumber(): string
    {
        $date = Carbon::now()->format('Ymd');
        $count = self::whereDate('created_at', Carbon::today())->count() + 1;
        return 'INV-' . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

}
