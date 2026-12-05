<?php
namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

require_once __DIR__ . '/RecipeLoader.php';

class CaptchaService
{
    private const SESSION_KEY = 'mc_captcha';
    private const SESSION_VERIFIED = 'mc_captcha_verified';
    private const SESSION_FAILS = '_captcha_login_fails';
    private const LOGIN_FAIL_THRESHOLD = 2;
    private const MAX_ATTEMPTS = 40;
    private const WRONG_RESET = 12;
    private const EXPIRE_SECONDS = 300;

    private static ?RecipeLoader $loader = null;

    private static function getLoader(): RecipeLoader
    {
        if (self::$loader === null) {
            $baseDir = dirname(__DIR__, 2) . '/public/captcha';
            self::$loader = new RecipeLoader($baseDir . '/recipe', $baseDir . '/textures', '/captcha/textures');
        }
        return self::$loader;
    }

    public static function generatePuzzle(): array
    {
        $loader = self::getLoader();
        $puzzle = $loader->generateCaptchaPuzzle();
        if (!$puzzle) {
            return ['success' => false, 'error' => 'No valid recipes available'];
        }

        $_SESSION[self::SESSION_KEY] = [
            'puzzle_id' => $puzzle['puzzle_id'],
            'answer' => $puzzle['answer'],
            'result_item' => $puzzle['result']['item'],
            'created_at' => time(),
            'attempts' => 0,
            'wrong' => 0,
        ];

        $_SESSION[self::SESSION_VERIFIED] = false;
        unset($puzzle['answer']);

        return ['success' => true, 'puzzle' => $puzzle];
    }

    /**
     * 只认结果：把玩家摆好的整张 3x3 拿去比对
     *  - 有序合成：归一化后与配方图案逐格一致（忽略整体平移）
     *  - 无序合成：物品多重集一致（位置无关）
     * @param array $grid 长度为 9 的一维数组，元素为物品 id 或 null
     */
    public static function verifyPuzzle(string $puzzleId, array $grid): array
    {
        if (!isset($_SESSION[self::SESSION_KEY])) {
            return ['success' => false, 'error' => 'No active captcha', 'code' => 'expired'];
        }

        $captcha = $_SESSION[self::SESSION_KEY];
        $_SESSION[self::SESSION_KEY]['attempts']++;

        if ($_SESSION[self::SESSION_KEY]['attempts'] > self::MAX_ATTEMPTS) {
            unset($_SESSION[self::SESSION_KEY]);
            return ['success' => false, 'error' => 'Too many attempts', 'code' => 'max_attempts'];
        }

        if ($captcha['puzzle_id'] !== $puzzleId) {
            return ['success' => false, 'error' => 'Invalid puzzle id', 'code' => 'invalid'];
        }

        if (time() - $captcha['created_at'] > self::EXPIRE_SECONDS) {
            unset($_SESSION[self::SESSION_KEY]);
            return ['success' => false, 'error' => 'Captcha expired', 'code' => 'expired'];
        }

        // 一维 9 格 → 3x3，元素统一为字符串或 null
        $m = [];
        for ($r = 0; $r < 3; $r++) {
            for ($c = 0; $c < 3; $c++) {
                $v = $grid[$r * 3 + $c] ?? null;
                $m[$r][$c] = (is_string($v) && $v !== '') ? $v : null;
            }
        }

        $answer = $captcha['answer'] ?? [];
        $correct = false;
        if (($answer['kind'] ?? '') === 'shapeless') {
            $have = [];
            for ($r = 0; $r < 3; $r++) {
                for ($c = 0; $c < 3; $c++) {
                    if ($m[$r][$c] !== null) { $have[] = $m[$r][$c]; }
                }
            }
            sort($have);
            $need = $answer['items'] ?? [];
            sort($need);
            $correct = ($have === $need);
        } else {
            $correct = (self::getLoader()->normalizeGrid($m) === ($answer['pattern'] ?? []));
        }

        if ($correct) {
            $_SESSION[self::SESSION_VERIFIED] = true;
            return ['success' => true];
        }

        $_SESSION[self::SESSION_KEY]['wrong']++;
        $wrongCount = $_SESSION[self::SESSION_KEY]['wrong'];
        $code = $wrongCount >= self::WRONG_RESET ? 'wrong_reset' : 'wrong';
        if ($code === 'wrong_reset') {
            unset($_SESSION[self::SESSION_KEY]);
            $_SESSION[self::SESSION_VERIFIED] = false;
        }

        return ['success' => false, 'error' => 'Incorrect recipe', 'code' => $code, 'wrong_count' => $wrongCount];
    }

    public static function checkVerified(): bool
    {
        return !empty($_SESSION[self::SESSION_VERIFIED]);
    }

    public static function reset(): void
    {
        unset($_SESSION[self::SESSION_KEY], $_SESSION[self::SESSION_VERIFIED]);
    }

    public static function verify(?string $token = null): bool
    {
        // 验证码判定已迁移到 authserver：主站只消费一次性 HMAC token。
        $token = trim((string)$token);
        if ($token === '') return false;
        $res = AuthServerClient::post('/api/captcha/consume', ['token' => $token], 8);
        return (bool)($res['ok'] ?? false);
    }

    public static function shouldShow(string $action): bool
    {
        switch ($action) {
            case 'register':
                return true;
            case 'login':
                $fails = (int)($_SESSION[self::SESSION_FAILS] ?? 0);
                return $fails >= self::LOGIN_FAIL_THRESHOLD;
            case 'publish_resource':
            case 'post_review':
            case 'new_thread':
            case 'forum_reply':
            case 'send_message':
            case 'reply_message':
            case 'dmca_report':
            case 'moderation_report':
                return self::isLowLevelUser();
            default:
                return false;
        }
    }

    public static function recordLoginFailure(): void
    {
        $fails = (int)($_SESSION[self::SESSION_FAILS] ?? 0);
        $_SESSION[self::SESSION_FAILS] = $fails + 1;
    }

    public static function clearLoginFailures(): void
    {
        unset($_SESSION[self::SESSION_FAILS]);
    }

    private static function isLowLevelUser(): bool
    {
        if (!Auth::check()) return true;
        $levelNumber = (int)DB::scalar(
            "SELECT l.level_number FROM users u JOIN user_levels l ON l.id = u.level_id WHERE u.id = ?",
            [Auth::id()]
        );
        return $levelNumber <= 2;
    }
}
