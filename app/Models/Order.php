<?php
namespace App\Models;

use App\Core\Model;

class Order extends Model
{
    protected string $table = 'orders';
    protected array $fillable = ['buyer_id','resource_id','amount','platform_fee','seller_amount','status','paid_at','refunded_at'];
}
