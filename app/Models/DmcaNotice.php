<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class DmcaNotice extends Model
{
    protected string $table = 'dmca_notices';
    protected array $fillable = ['complainant_id','complainant_email','resource_id','reason','evidence_url','status','assigned_admin_id','resolved_at'];

    /** DMCA 列表（含资源标题与投诉人） */
    public function listWithDetails(string $status = ''): array
    {
        $sql = "SELECT d.*, r.title AS resource_title, r.user_id AS seller_id,
                       u.username AS complainant_name
                FROM dmca_notices d
                JOIN resources r ON r.id = d.resource_id
                LEFT JOIN users u ON u.id = d.complainant_id";
        $params = [];
        if ($status !== '') {
            $sql .= " WHERE d.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY d.created_at DESC LIMIT 100";
        return DB::query($sql, $params);
    }

    /** 单条 DMCA 详情（含资源、投诉人、处理管理员） */
    public function findWithDetail(int $id): ?array
    {
        return DB::queryOne(
            "SELECT d.*, r.title AS resource_title, r.user_id AS seller_id,
                    u.username AS complainant_name, a.username AS admin_name
             FROM dmca_notices d
             JOIN resources r ON r.id = d.resource_id
             LEFT JOIN users u ON u.id = d.complainant_id
             LEFT JOIN users a ON a.id = d.assigned_admin_id
             WHERE d.id = ?",
            [$id]
        );
    }
}
