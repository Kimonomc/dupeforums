<?php
namespace App\Models;

use App\Core\Model;

class AuditLog extends Model
{
    protected string $table = 'audit_logs';
    protected array $fillable = ['admin_id','action','target_type','target_id','detail'];
}
