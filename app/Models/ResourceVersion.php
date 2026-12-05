<?php
namespace App\Models;

use App\Core\Model;

class ResourceVersion extends Model
{
    protected string $table = 'resource_versions';
    protected array $fillable = ['resource_id','version','file_path','changelog'];
}
