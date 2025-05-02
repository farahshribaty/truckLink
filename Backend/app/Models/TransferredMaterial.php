<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransferredMaterial extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     * 
     * @var string
     */
    protected $table = 'transferred_materials';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * Get all shipment items of this category.
     */
    public function shipmentItems()
    {
        return $this->hasMany(ShipmentRequestItem::class, 'category_id');
    }
    public function shippingCompanies()
    {
        return $this->belongsToMany(ShippingCompany::class, 'shipping_company_materials');
    }

}