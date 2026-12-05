<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\{safe_exception_msg, __};
use App\Services\BadgeService;
use App\Services\TaskService;
use App\Services\TaskSubmissionService;
use App\Services\RateLimiter;
use App\Services\SeoService;

class TaskController extends Controller
{
    /** 任务列表 */
    public function index(): Response
    {
        SeoService::forRoute('tasks_index', [
            'title' => __('task.seo_title'),
            'description' => __('task.seo_description'),
            'keywords' => __('task.seo_keywords'),
        ]);
        if (!Auth::check()) return $this->redirect('/login');
        $uid = Auth::id();

        $tasks = TaskService::userTasks($uid);
        $ironBalance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [$uid]);

        // 分组
        $oneTime    = array_filter($tasks, fn($t) => $t['type'] === 'one_time');
        $daily      = array_filter($tasks, fn($t) => $t['type'] === 'daily');
        $thirdParty = array_filter($tasks, fn($t) => $t['type'] === 'third_party');

        return $this->view('tasks/index', [
            'title'       => __('profile.task_center'),
            'oneTime'     => array_values($oneTime),
            'daily'       => array_values($daily),
            'thirdParty'  => array_values($thirdParty),
            'ironBalance' => $ironBalance,
        ]);
    }

    /** 第三方任务独立页 */
    public function thirdParty(): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = Auth::id();
        $tasks = array_values(array_filter(TaskService::userTasks($uid), fn($t) => $t['type'] === 'third_party'));
        $ironBalance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [$uid]);
        return $this->view('tasks/third_party', [
            'title'       => \App\Core\__('be.0202'),
            'thirdParty'  => $tasks,
            'ironBalance' => $ironBalance,
        ]);
    }

    /** 第三方任务：跳转到对方站点（记录后 302） */
    public function go(int $id): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $task = DB::queryOne("SELECT * FROM tasks WHERE id=? AND is_active=1", [$id]);
        if (!$task || ($task['type'] ?? '') !== 'third_party' || empty($task['external_url'])) {
            return $this->abort(404, \App\Core\__('be.0047'));
        }
        $url = trim((string)$task['external_url']);
        // 仅允许 http/https，避免配置成 javascript: 等危险协议
        if (!preg_match('#^https?://#i', $url)) return $this->abort(404, \App\Core\__('be.0050'));

        $r = new Response();
        $r->setStatus(302)->setHeader('Location', $url);
        return $r;
    }

    /** 提交第三方任务凭证（如 API Key） */
    public function submit(int $id): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        if (!RateLimiter::attempt(Auth::id(), 'task_submit')) {
            Flash::error(__('common.rate_limit', ['n' => RateLimiter::remaining(Auth::id(), 'task_submit')]));
            return $this->redirect('/tasks');
        }
        $input = $this->request->input();
        $payload = (string)($input['payload'] ?? '');
        $consent = !empty($input['consent']);
        [$ok, $msg] = TaskSubmissionService::submit(Auth::id(), $id, $payload, $consent);
        if ($ok) Flash::success($msg); else Flash::error($msg);
        return $this->redirect('/tasks');
    }

    /** 任务详情页（第三方任务：步骤 / 外部跳转 / 凭证提交） */
    public function detail(int $id): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = Auth::id();
        $task = null;
        foreach (TaskService::userTasks($uid) as $t) {
            if ((int)$t['id'] === $id) { $task = $t; break; }
        }
        if (!$task) return $this->abort(404, \App\Core\__('be.0047'));
        $ironBalance = (int)DB::scalar("SELECT iron_balance FROM users WHERE id=?", [$uid]);
        $goldBalance = (float)DB::scalar("SELECT COALESCE(balance,0) FROM wallets WHERE user_id=?", [$uid]);
        return $this->view('tasks/detail', [
            'title'      => $task['name'],
            'task'       => $task,
            'ironBalance'=> $ironBalance,
            'goldBalance'=> $goldBalance,
        ]);
    }

    /** 领取任务奖励 */
    public function claim(int $id): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $uid = Auth::id();
        $task = DB::queryOne("SELECT * FROM tasks WHERE id=? AND is_active=1", [$id]);
        if (!$task) return $this->abort(404, __('task.not_found'));

        // daily 任务当日只能领一次
        if ($task['type'] === 'daily' && TaskService::claimedToday($uid, $id)) {
            Flash::error(__('task.already_claimed_today'));
            return $this->redirect('/tasks');
        }

        try {
            $ok = TaskService::claim($uid, $id);
            if ($ok) {
                BadgeService::check($uid);
                // 奖励文案：铁锭与资源兑换券分别拼接
                $rewardParts = [];
                if ((int)$task['reward_iron'] > 0) {
                    $rewardParts[] = __('task.reward_claimed', ['n' => $task['reward_iron']]);
                }
                if ((int)($task['reward_voucher'] ?? 0) > 0) {
                    $rewardParts[] = __('task.reward_voucher_claimed', ['n' => (int)$task['reward_voucher']]);
                }
                Flash::success($rewardParts ? implode('，', $rewardParts) : __('task.reward_claimed', ['n' => 0]));
            } else {
                Flash::error(__('task.not_completed_or_claimed'));
            }
        } catch (\Throwable $e) {
            Flash::error(safe_exception_msg($e, __('task.claim_failed')));
        }
        return $this->redirect('/tasks');
    }
}
