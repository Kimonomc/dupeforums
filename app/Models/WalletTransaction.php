<?php
namespace App\Models;

use App\Core\Model;

class WalletTransaction extends Model
{
    protected string $table = 'wallet_transactions';
    protected array $fillable = ['wallet_id','type','amount','balance_after','reason','related_type','related_id','note'];
}
