<?php
namespace App\Models;

use App\Core\Model;

class ResourcePurchase extends Model
{
    protected string $table = 'resource_purchases';
    protected array $fillable = ['resource_id','buyer_id','order_id','price_paid','refunded'];
}
