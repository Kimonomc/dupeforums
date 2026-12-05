<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Services\BadgeService;
use App\Services\SeoService;
use function App\Core\__;

class BadgesController extends Controller
{
    /** 徽章图鉴：展示全部徽章（已解锁 / 未解锁）+ 实时进度 */
    public function index(): Response
    {
        // SEO：徽章图鉴
        SeoService::forRoute('badges_index', [
            'title' => __('badges.title'),
            'description' => __('badges.seo_description'),
            'keywords' => __('badges.seo_keywords'),
        ]);
        SeoService::canonical('/badges');

        $all = DB::query("SELECT * FROM badges ORDER BY id ASC");

        $unlocked = [];
        if (Auth::check()) {
            $rows = DB::query("SELECT badge_id, awarded_at FROM user_badges WHERE user_id=?", [Auth::id()]);
            foreach ($rows as $r) {
                $unlocked[(int)$r['badge_id']] = $r['awarded_at'];
            }
        }
        $unlockedCount = count($unlocked);
        $totalCount = count($all);

        // 为登录用户计算每个未解锁徽章的实时进度
        $progress = [];
        if (Auth::check()) {
            $uid = Auth::id();
            foreach ($all as $b) {
                $bid = (int)$b['id'];
                if (isset($unlocked[$bid])) continue; // 已解锁的不需要进度
                $info = BadgeService::getProgress($uid, $b['auto_rule'] ?? '');
                if ($info !== null) $progress[$bid] = $info;
            }
        }

        return $this->view('badges/index', [
            'title' => __('badges.title'),
            'badges' => $all,
            'unlocked' => $unlocked,
            'unlockedCount' => $unlockedCount,
            'totalCount' => $totalCount,
            'progress' => $progress,
        ]);
    }
}
