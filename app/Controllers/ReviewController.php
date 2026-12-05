<?php
namespace App\Controllers;

use App\Core\Controller;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\__;
use App\Models\Resource;
use App\Models\ResourceReview;
use App\Services\BadgeService;
use App\Services\CaptchaService;
use App\Services\IronService;
use App\Services\NotificationService;
use App\Services\RateLimiter;
use App\Services\XpService;

class ReviewController extends Controller
{
    public function store(int $id): Response
    {
        $resourceId = $id;
        $r = (new Resource())->find($resourceId);
        if (!$r) return $this->abort(404, __('resource.not_found'));

        // 必须已购买
        if (!(new Resource())->isPurchased($resourceId, Auth::id())) {
            Flash::error(__('resource.review_requires_purchase'));
            return $this->redirect('/resources/' . $resourceId);
        }
        // 不能重复评论
        $existing = DB::queryOne("SELECT id FROM resource_reviews WHERE resource_id=? AND user_id=?", [$resourceId, Auth::id()]);
        if ($existing) {
            Flash::error(__('resource.already_reviewed'));
            return $this->redirect('/resources/' . $resourceId);
        }

        // 冷却：30 秒内不能重复发表评论
        if (!RateLimiter::attempt(Auth::id(), 'post_review')) {
            $remain = RateLimiter::remaining(Auth::id(), 'post_review');
            Flash::error(__('common.rate_limit', ['n' => $remain]));
            return $this->redirect('/resources/' . $resourceId);
        }

        $input = $this->request->input();

        // 验证码校验（低等级用户）
        if (CaptchaService::shouldShow('post_review') && !CaptchaService::verify($input['captcha_token'] ?? null)) {
            Flash::error(__('common.captcha_required'));
            return $this->redirect('/resources/' . $resourceId);
        }
        $rating = (int)($input['rating'] ?? 5);
        $comment = trim($input['comment'] ?? '');
        if ($rating < 1 || $rating > 5) {
            Flash::error(__('resource.rating_range'));
            return $this->redirect('/resources/' . $resourceId);
        }

        DB::insert(
            "INSERT INTO resource_reviews (resource_id, user_id, rating, comment) VALUES (?, ?, ?, ?)",
            [$resourceId, Auth::id(), $rating, $comment]
        );

        // 重算资源评分
        (new Resource())->recalcRating($resourceId);

        // 评论奖励 15 铁锭（仅首次评论该资源时发放；删除后重新评论不重复发放）
        $alreadyRewarded = DB::scalar(
            "SELECT 1 FROM iron_transactions WHERE user_id=? AND reason='review' AND note=? LIMIT 1",
            [Auth::id(), __('review.remark_resource_review', ['id' => $resourceId])]
        );
        if (!$alreadyRewarded) {
            IronService::award(Auth::id(), 15, 'review', __('review.remark_resource_review', ['id' => $resourceId]));
        }

        // 经验奖励
        $up = XpService::award(Auth::id(), 5, 'review');

        BadgeService::check(Auth::id());

        // 通知资源作者
        if ((int)$r['user_id'] !== Auth::id()) {
            NotificationService::notify((int)$r['user_id'], 'new_review', [
                'resource_id' => $resourceId,
                'rating' => $rating,
                'reviewer_id' => Auth::id(),
            ]);
            XpService::awardWithDailyLimit((int)$r['user_id'], 2, 'resource_reviewed', 10, $resourceId);
        }

        $msg = __('resource.review_posted');
        if ($up['upgraded']) $msg .= ' ' . __('resource.level_up_congrats', ['name' => $up['level_name']]);
        Flash::success($msg);
        return $this->redirect('/resources/' . $resourceId);
    }


    /** 回复评论：资源作者 / 已购买用户 / 管理员可用 */
    public function reply(int $id): Response
    {
        $rv = (new ResourceReview())->find($id);
        if (!$rv) return $this->abort(404, __('resource.review_not_found'));
        $resourceId = (int)$rv['resource_id'];
        $r = (new Resource())->find($resourceId);
        if (!$r) return $this->abort(404, __('resource.not_found'));

        $isAuthor = ((int)$r['user_id'] === (int)Auth::id());
        $isPurchaser = (new Resource())->isPurchased($resourceId, Auth::id());
        if (!$isAuthor && !$isPurchaser && !Auth::isAdmin()) {
            Flash::error(\App\Core\__('be.0098'));
            return $this->redirect('/resources/' . $resourceId . '#review-' . $id);
        }

        if (!RateLimiter::attempt(Auth::id(), 'post_review_reply')) {
            $remain = RateLimiter::remaining(Auth::id(), 'post_review_reply');
            Flash::error(__('common.rate_limit', ['n' => $remain]));
            return $this->redirect('/resources/' . $resourceId . '#review-' . $id);
        }

        $input = $this->request->input();
        $content = trim((string)($input['content'] ?? ''));
        if ($content === '' || mb_strlen($content, 'UTF-8') > 500) {
            Flash::error(\App\Core\__('be.0101'));
            return $this->redirect('/resources/' . $resourceId . '#review-' . $id);
        }

        DB::insert(
            "INSERT INTO resource_review_replies (review_id, resource_id, user_id, content) VALUES (?,?,?,?)",
            [$id, $resourceId, Auth::id(), $content]
        );

        Flash::success(\App\Core\__('be.0102'));
        return $this->redirect('/resources/' . $resourceId . '#review-' . $id);
    }

    public function update(int $id): Response
    {
        $rv = (new ResourceReview())->find($id);
        if (!$rv) return $this->abort(404, __('resource.review_not_found'));
        if ($rv['user_id'] != Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('common.no_permission_edit'));
        }
        $input = $this->request->input();
        $comment = trim($input['comment'] ?? '');
        DB::execute("UPDATE resource_reviews SET comment=? WHERE id=?", [$comment, $id]);
        Flash::success(__('resource.review_updated'));
        return $this->redirect('/resources/' . $rv['resource_id']);
    }

    public function delete(int $id): Response
    {
        $rv = (new ResourceReview())->find($id);
        if (!$rv) return $this->abort(404, __('resource.review_not_found'));
        if ($rv['user_id'] != Auth::id() && !Auth::isAdmin()) {
            return $this->abort(403, __('common.no_permission_delete'));
        }
        DB::execute("DELETE FROM resource_reviews WHERE id=?", [$id]);
        (new Resource())->recalcRating((int)$rv['resource_id']);
        Flash::success(__('resource.review_deleted'));
        return $this->redirect('/resources/' . $rv['resource_id']);
    }
}
