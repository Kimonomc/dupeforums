<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\DB;
use App\Core\Response;
use App\Services\EmailVerificationService;
use App\Services\VoucherService;
use function App\Core\__;

/**
 * 邮箱验证：发送验证邮件 / 处理邮件中的验证链接。
 */
class EmailVerificationController extends Controller
{
    /** 发送（或重发）验证邮件 —— POST /email/verify/send */
    public function send(): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $userId = (int)Auth::id();
        $user = Auth::user();

        if (($user['email_verified_at'] ?? null) !== null) {
            Flash::info(__('email_verify.already_verified'));
            return $this->back();
        }

        $result = EmailVerificationService::send($userId);
        if ($result['ok']) {
            Flash::success(__('email_verify.sent', [
                'email' => (string)($user['email'] ?? ''),
                'hours' => EmailVerificationService::TOKEN_TTL_HOURS,
            ]));
        } elseif ($result['error'] === 'cooldown') {
            Flash::info(__('email_verify.cooldown', ['n' => (int)$result['retry_after']]));
        } else {
            Flash::error(__('email_verify.send_failed'));
        }
        return $this->back();
    }

    /**
     * 换绑邮箱 —— POST /email/change
     * step=send：向新邮箱发送验证码；step=confirm：校验验证码并立即换绑。
     */
    public function change(): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }
        $userId = (int)Auth::id();
        $backTo = '/profile/' . $userId . '/edit';
        $input = $this->request->input();
        $newEmail = (string)($input['new_email'] ?? '');

        if ((string)($input['step'] ?? 'send') === 'confirm') {
            $result = EmailVerificationService::confirmChange($userId, $newEmail, (string)($input['code'] ?? ''));
            if ($result['ok']) {
                Flash::success(__('email_verify.change_success', ['email' => $result['email']]));
                return $this->redirect($backTo);
            }
            Flash::error($this->changeErrorText($result['error'], $result['email']));
            return $this->redirect($backTo);
        }

        $result = EmailVerificationService::sendChangeCode($userId, $newEmail);
        if ($result['ok']) {
            // 回填新邮箱，便于用户直接输入验证码完成换绑
            Flash::set('bind_email_pending', $result['email']);
            Flash::success(__('email_verify.code_sent', [
                'email' => $result['email'],
                'minutes' => EmailVerificationService::CODE_TTL_MINUTES,
            ]));
        } elseif ($result['error'] === 'cooldown') {
            Flash::info(__('email_verify.cooldown', ['n' => (int)$result['retry_after']]));
        } else {
            Flash::error($this->changeErrorText($result['error']));
        }
        return $this->redirect($backTo);
    }

    /** 换绑邮箱的错误文案 */
    private function changeErrorText(string $error, string $email = ''): string
    {
        return match ($error) {
            'invalid_email'  => __('email_verify.err_invalid_email'),
            'disposable_email' => __('email_verify.err_disposable_email'),
            'same_email'     => __('email_verify.err_same_email'),
            'email_taken'    => __('email_verify.err_email_taken'),
            'email_mismatch' => __('email_verify.err_email_mismatch', ['email' => $email]),
            'no_code'        => __('email_verify.err_no_code'),
            'expired'        => __('email_verify.err_code_expired'),
            'too_many'       => __('email_verify.err_code_too_many'),
            'invalid_code'   => __('email_verify.err_code_invalid'),
            'send_failed'    => __('email_verify.send_failed'),
            default          => __('common.operation_failed'),
        };
    }

    /** 处理邮件中的验证链接 —— GET /email/verify/{token} */
    public function verify(string $token): Response
    {
        $result = EmailVerificationService::verify((string)$token);

        if (!$result['ok']) {
            $reasonKey = match ($result['reason']) {
                'expired' => 'email_verify.expired',
                'used'    => 'email_verify.used',
                default   => 'email_verify.invalid',
            };
            Flash::error(__($reasonKey));
            return $this->redirect(Auth::check() ? '/notifications' : '/login');
        }

        // 验证成功：存量账号补验邮箱后发放 2 张资源兑换券（verify 一次性，天然防重复发放）
        try {
            VoucherService::grant($result['user_id'], VoucherService::SIGNUP_COUNT, 'register');
        } catch (\Throwable $e) {
            // 奖励发放失败不阻断邮箱验证
        }

        $msg = __('email_verify.success');
        if (Auth::check() && (int)Auth::id() === $result['user_id']) {
            Flash::success($msg);
            return $this->redirect('/notifications');
        }

        Flash::success(__('email_verify.success_need_login'));
        return $this->redirect('/login');
    }
}