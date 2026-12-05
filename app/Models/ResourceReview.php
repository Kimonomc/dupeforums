<?php
namespace App\Models;

use App\Core\Model;

class ResourceReview extends Model
{
    protected string $table = 'resource_reviews';
    protected array $fillable = ['resource_id','user_id','rating','comment'];
}
