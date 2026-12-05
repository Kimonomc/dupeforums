<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\{__, safe_exception_msg};
use App\Services\BadgeService;
use App\Services\IronService;
use App\Services\TaskService;
use App\Services\SeoService;

class CheckinController extends Controller
{
    /** 签到页面 */
    public function index(): Response
    {
        SeoService::forRoute('checkin_index', [
            'title' => __('checkin.seo_title'),
            'description' => __('checkin.seo_description'),
            'keywords' => __('checkin.seo_keywords'),
        ]);
        if (!Auth::check()) return $this->redirect('/login');
        $uid = Auth::id();
        $today = date('Y-m-d');

        $todayCheckin = DB::queryOne("SELECT * FROM user_checkins WHERE user_id=? AND checkin_date=?", [$uid, $today]);
        $recent = DB::query("SELECT * FROM user_checkins WHERE user_id=? ORDER BY checkin_date DESC LIMIT 40", [$uid]);
        $totalDays = (int)DB::scalar("SELECT COUNT(*) FROM user_checkins WHERE user_id=?", [$uid]);
        $streak = $todayCheckin ? (int)$todayCheckin['streak'] : (int)(DB::scalar("SELECT MAX(streak) AS m FROM user_checkins WHERE user_id=?", [$uid]) ?? 0);
        $ironBalance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [$uid]);

        return $this->view('checkin/index', [
            'title'       => __('checkin.title'),
            'todayCheckin'=> $todayCheckin,
            'recent'      => $recent,
            'totalDays'   => $totalDays,
            'streak'      => $streak,
            'ironBalance' => $ironBalance,
        ]);
    }

    /** 执行签到 */
    public function checkin(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = Auth::id();
        $today = date('Y-m-d');

        // 今日已签到
        $exists = DB::scalar("SELECT 1 FROM user_checkins WHERE user_id=? AND checkin_date=?", [$uid, $today]);
        if ($exists) {
            Flash::error(__('checkin.already_checked'));
            return $this->redirect('/checkin');
        }

        // 计算连签：昨天是否签过
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $y = DB::queryOne("SELECT streak FROM user_checkins WHERE user_id=? AND checkin_date=?", [$uid, $yesterday]);
        $streak = $y ? (int)$y['streak'] + 1 : 1;

        // 铁锭奖励：基础 20，连签加 5（即连签 25）
        $reward = 20 + ($streak >= 2 ? 5 : 0);

        DB::begin();
        try {
            DB::insert(
                "INSERT INTO user_checkins (user_id, checkin_date, streak, iron_earned) VALUES (?, ?, ?, ?)",
                [$uid, $today, $streak, $reward]
            );
            IronService::award($uid, $reward, 'checkin', __('checkin.iron_remark_streak', ['n' => $streak]), false);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error(safe_exception_msg($e, __('checkin.failed')));
            return $this->redirect('/checkin');
        }

        BadgeService::check($uid);
        $up = \App\Services\XpService::award($uid, 5, 'checkin');
        $msg = __('checkin.success', ['reward' => $reward, 'streak' => $streak]);
        if ($up['upgraded']) $msg .= __('checkin.level_up', ['name' => $up['level_name']]);

        // E 档弱打扰通知：签到成功进通知中心留痕
        \App\Services\NotificationService::notify($uid, 'checkin', [
            'date'   => $today,
            'streak' => $streak,
            'reward' => $reward,
            'message'=> $msg,
        ]);

        Flash::success($msg);
        return $this->redirect('/checkin');
    }
}
