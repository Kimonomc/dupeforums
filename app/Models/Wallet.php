<?php
namespace App\Models;

use App\Core\Model;

class Wallet extends Model
{
    protected string $table = 'wallets';
    protected array $fillable = ['user_id','balance','frozen'];
}
