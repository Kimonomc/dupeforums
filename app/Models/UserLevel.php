<?php
namespace App\Models;

use App\Core\Model;

class UserLevel extends Model
{
    protected string $table = 'user_levels';
    protected array $fillable = ['name','min_purchases','min_resources','min_days','color','sort_order'];
}
