<?php
namespace App\Services;

use App\Core\DB;

class XpService
{
    private static bool $tableChecked = false;

    public static function ensureTableExists(): void
    {
        if (self::$tableChecked) return;
        self::$tableChecked = true;
        $pdo = DB::pdo();
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS xp_awards_log (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                xp INT NOT NULL,
                reason VARCHAR(64) NOT NULL,
                target_id INT UNSIGNED DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_user_reason_day (user_id, reason, created_at),
                KEY idx_user_day (user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public static function award(int $userId, int $amount, string $reason, ?int $targetId = null): array
    {
        self::ensureTableExists();
        if ($amount !== 0) {
            DB::execute("UPDATE users SET xp = xp + ? WHERE id = ?", [$amount, $userId]);
            try {
                DB::execute(
                    "INSERT INTO xp_awards_log (user_id, xp, reason, target_id) VALUES (?, ?, ?, ?)",
                    [$userId, $amount, $reason, $targetId]
                );
            } catch (\Throwable $e) {
            }
        }
        return LevelService::recalc($userId);
    }

    public static function awardWithDailyLimit(int $userId, int $amount, string $reason, int $dailyMax, ?int $targetId = null): array
    {
        self::ensureTableExists();
        if ($amount <= 0 || $dailyMax <= 0) {
            return ['awarded' => false, 'upgraded' => false, 'level_name' => null];
        }
        $today = date('Y-m-d');
        $todayGained = (int)DB::scalar(
            "SELECT COALESCE(SUM(xp), 0) FROM xp_awards_log WHERE user_id = ? AND reason = ? AND DATE(created_at) = ?",
            [$userId, $reason, $today]
        );
        if ($todayGained >= $dailyMax) {
            return ['awarded' => false, 'upgraded' => false, 'level_name' => null, 'reason' => 'daily_limit_reached'];
        }
        $remaining = $dailyMax - $todayGained;
        $actual = min($amount, $remaining);
        if ($actual <= 0) {
            return ['awarded' => false, 'upgraded' => false, 'level_name' => null, 'reason' => 'daily_limit_reached'];
        }
        $up = self::award($userId, $actual, $reason, $targetId);
        $up['awarded'] = true;
        $up['actual_xp'] = $actual;
        $up['today_gained'] = $todayGained + $actual;
        $up['daily_max'] = $dailyMax;
        return $up;
    }

    public static function hasReceivedForTarget(int $userId, string $reason, int $targetId): bool
    {
        self::ensureTableExists();
        $cnt = (int)DB::scalar(
            "SELECT COUNT(*) FROM xp_awards_log WHERE user_id = ? AND reason = ? AND target_id = ?",
            [$userId, $reason, $targetId]
        );
        return $cnt > 0;
    }

    public static function awardOnceForTarget(int $userId, int $amount, string $reason, int $targetId): array
    {
        self::ensureTableExists();
        if (self::hasReceivedForTarget($userId, $reason, $targetId)) {
            return ['awarded' => false, 'upgraded' => false, 'level_name' => null, 'reason' => 'already_received'];
        }
        $up = self::award($userId, $amount, $reason, $targetId);
        $up['awarded'] = true;
        $up['actual_xp'] = $amount;
        return $up;
    }

    public static function getProgress(int $userId): array
    {
        $user = DB::queryOne("SELECT xp FROM users WHERE id = ?", [$userId]);
        $xp = $user ? (int)$user['xp'] : 0;

        $current = DB::queryOne(
            "SELECT level_number, name, color, min_xp FROM user_levels
             WHERE min_xp <= ? ORDER BY level_number DESC LIMIT 1",
            [$xp]
        );

        if (!$current) {
            $current = DB::queryOne(
                "SELECT level_number, name, color, min_xp FROM user_levels
                 ORDER BY level_number ASC LIMIT 1"
            );
        }

        if (!$current) {
            return [
                'level_number' => 1,
                'level_name' => 'Lv.1',
                'level_color' => '#9e9e9e',
                'xp' => $xp,
                'next_min_xp' => 0,
                'prev_min_xp' => 0,
                'progress' => 0,
                'next_level_name' => null,
            ];
        }

        $levelNumber = (int)$current['level_number'];
        $levelName = ($current['name'] !== '' && $current['name'] !== null)
            ? $current['name']
            : ('Lv.' . $levelNumber);
        $levelColor = $current['color'] ?: '#9e9e9e';
        $prevMinXp = (int)$current['min_xp'];

        $next = DB::queryOne(
            "SELECT level_number, name, min_xp FROM user_levels
             WHERE level_number > ? ORDER BY level_number ASC LIMIT 1",
            [$levelNumber]
        );

        if ($next) {
            $nextMinXp = (int)$next['min_xp'];
            $nextLevelName = ($next['name'] !== '' && $next['name'] !== null)
                ? $next['name']
                : ('Lv.' . (int)$next['level_number']);
            $range = $nextMinXp - $prevMinXp;
            if ($range > 0) {
                $progress = (int)round(($xp - $prevMinXp) / $range * 100);
            } else {
                $progress = 100;
            }
            if ($progress < 0) $progress = 0;
            if ($progress > 100) $progress = 100;
        } else {
            $nextMinXp = $xp;
            $nextLevelName = null;
            $progress = 100;
        }

        return [
            'level_number' => $levelNumber,
            'level_name' => $levelName,
            'level_color' => $levelColor,
            'xp' => $xp,
            'next_min_xp' => $nextMinXp,
            'prev_min_xp' => $prevMinXp,
            'progress' => $progress,
            'next_level_name' => $nextLevelName,
        ];
    }
}
