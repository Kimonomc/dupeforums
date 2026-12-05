<?php
namespace App\Models;

use App\Core\Model;

class Post extends Model
{
    protected string $table = 'posts';
    protected bool $softDelete = true;
    protected array $fillable = ['thread_id', 'user_id', 'parent_id', 'body', 'is_first', 'likes'];
}
