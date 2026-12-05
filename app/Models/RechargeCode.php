<?php
namespace App\Models;

use App\Core\Model;

class RechargeCode extends Model
{
    protected string $table = 'recharge_codes';
    protected array $fillable = ['code','amount','used_by','used_at'];
}
