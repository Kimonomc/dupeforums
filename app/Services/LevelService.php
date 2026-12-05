<?php
namespace App\Services;

use App\Core\DB;

/**
 * 会员等级服务：基于 users.xp 重算用户等级（取 min_xp <= xp 的最高 level_number 等级）。
 */
class LevelService
{
    /**
     * 基于用户 XP 重算等级。
     * 返回 ['upgraded' => bool, 'level_name' => string|null]。
     * 不再直接调用 Flash，由调用方决定是否提示（避免给其他用户加经验时
     * 把升级提示显示到当前登录用户的会话中）。
     */
    public static function recalc(int $userId): array
    {
        $result = ['upgraded' => false, 'level_name' => null];

        $user = DB::queryOne(
            "SELECT id, level_id, xp FROM users WHERE id = ? AND deleted_at IS NULL",
            [$userId]
        );
        if (!$user) return $result;

        $xp = (int)$user['xp'];

        // 取 min_xp <= xp 的最高 level_number 等级
        $level = DB::queryOne(
            "SELECT id, name, level_number FROM user_levels
             WHERE min_xp <= ? ORDER BY level_number DESC LIMIT 1",
            [$xp]
        );

        // 兜底：取最低等级
        if (!$level) {
            $level = DB::queryOne(
                "SELECT id, name, level_number FROM user_levels
                 ORDER BY level_number ASC LIMIT 1"
            );
        }
        if (!$level) return $result;

        // 等级未变化
        if ((int)$user['level_id'] === (int)$level['id']) return $result;

        // 比较新旧 level_number 判断是否升级
        $oldRow = DB::queryOne(
            "SELECT level_number FROM user_levels WHERE id = ?",
            [$user['level_id']]
        );
        $oldNumber = $oldRow ? (int)$oldRow['level_number'] : 0;
        $newNumber = (int)$level['level_number'];
        $isUpgrade = $newNumber > $oldNumber;

        DB::execute("UPDATE users SET level_id = ? WHERE id = ?", [$level['id'], $userId]);

        if ($isUpgrade) {
            $result['upgraded'] = true;
            $result['level_name'] = ($level['name'] !== '' && $level['name'] !== null)
                ? $level['name']
                : ('Lv.' . $newNumber);
        }
        return $result;
    }
}
