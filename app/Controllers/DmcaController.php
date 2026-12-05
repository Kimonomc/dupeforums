<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Flash;
use App\Core\Response;
use function App\Core\__;
use App\Models\DmcaNotice;
use App\Models\Resource;
use App\Services\RateLimiter;
use App\Services\UploadService;

class DmcaController extends Controller
{
    /** DMCA 投诉表单 */
    public function create(int $id): Response
    {
        $resourceId = $id;
        $r = (new Resource())->find($resourceId);
        if (!$r) return $this->abort(404, __('dmca.resource_not_found'));

        $user = Auth::user();
        return $this->view('dmca/form', [
            'title' => __('dmca.create_title_with_resource', ['title' => $r['title']]),
            'r' => $r,
            'user' => $user,
        ]);
    }

    /** 提交 DMCA 投诉 */
    public function store(int $id): Response
    {
        $resourceId = $id;
        $r = (new Resource())->find($resourceId);
        if (!$r) return $this->abort(404, __('dmca.resource_not_found'));

        // 冷却：重复提交投诉防滥用（管理员无限制，其他用户统一 30 秒）
        if (Auth::check() && !RateLimiter::attempt(Auth::id(), 'dmca_report')) {
            $remain = RateLimiter::remaining(Auth::id(), 'dmca_report');
            Flash::error(__('error.rate_limit_seconds', ['seconds' => $remain]));
            return $this->redirect('/resources/' . $resourceId . '/dmca');
        }

        $reason = trim($this->request->input('reason', ''));
        $evidenceUrl = trim($this->request->input('evidence_url', ''));
        $email = trim($this->request->input('complainant_email', ''));

        if (mb_strlen($reason) < 10) {
            Flash::error(__('dmca.reason_too_short'));
            return $this->redirect('/resources/' . $resourceId . '/dmca');
        }

        $complainantId = Auth::id();
        if ($complainantId === null && $email === '') {
            Flash::error(__('dmca.email_required_msg'));
            return $this->redirect('/resources/' . $resourceId . '/dmca');
        }
        if ($complainantId !== null && $email === '') {
            $email = Auth::user()['email'] ?? '';
        }

        $model = new DmcaNotice();
        $id = $model->insert([
            'complainant_id' => $complainantId,
            'complainant_email' => $email ?: null,
            'resource_id' => $resourceId,
            'reason' => $reason,
            'evidence_url' => $evidenceUrl ?: null,
            'status' => 'submitted',
        ]);

        Flash::success(__('dmca.submitted_success'));
        return $this->redirect('/dmca/' . $id);
    }

    /** DMCA 投诉详情 */
    public function show(int $id): Response
    {
        $model = new DmcaNotice();
        $d = $model->findWithDetail($id);
        if (!$d) return $this->abort(404, __('dmca.not_found'));

        // 仅投诉人（已登录）或管理员可见
        if (!Auth::isAdmin()) {
            if (Auth::id() === null || (int)$d['complainant_id'] !== (int)Auth::id()) {
                return $this->abort(403, __('error.permission_denied'));
            }
        }

        // 详情页补充：资源作者用户名 + 我的其他投诉（模型查询未提供）
        $d['seller_name'] = DB::scalar(
            "SELECT u.username FROM resources r JOIN users u ON u.id = r.user_id WHERE r.id = ?",
            [(int)$d['resource_id']]
        ) ?: '';
        $others = [];
        if (Auth::check()) {
            $others = DB::query(
                "SELECT id, status, created_at FROM dmca_notices
                 WHERE complainant_id = ? AND id <> ?
                 ORDER BY created_at DESC LIMIT 6",
                [Auth::id(), $id]
            );
        }
        $supplements = DB::query(
            "SELECT s.*, u.username FROM dmca_supplements s
             LEFT JOIN users u ON u.id = s.user_id
             WHERE s.dmca_id = ? ORDER BY s.id ASC",
            [$id]
        );

        return $this->view('dmca/show', [
            'title' => __('dmca.dmca_id', ['id' => $id]),
            'd' => $d,
            'others' => $others,
            'supplements' => $supplements,
        ]);
    }

    /** 下载投诉材料包（投诉人本人或管理员） */
    public function materials(int $id): Response
    {
        $d = (new DmcaNotice())->findWithDetail($id);
        if (!$d) return $this->abort(404, __('dmca.not_found'));
        if (!Auth::isAdmin() && (Auth::id() === null || (int)$d['complainant_id'] !== (int)Auth::id())) {
            return $this->abort(403, __('error.permission_denied'));
        }

        $statusMap = [
            'submitted' => \App\Core\__('be.0133'), 'under_review' => \App\Core\__('be.0114'), 'content_removed' => \App\Core\__('be.0081'),
            'counter_notice' => \App\Core\__('be.0134'), 'restored' => \App\Core\__('be.0080'), 'rejected' => \App\Core\__('be.0138'),
        ];
        $lines = [
            \App\Core\__('be.0016'),
            '==========================',
            \App\Core\__('be.0152') . (int)$d['id'],
            \App\Core\__('be.0142') . ($statusMap[$d['status']] ?? $d['status']),
            \App\Core\__('be.0155') . (string)$d['created_at'],
            \App\Core\__('be.0150') . (string)($d['complainant_name'] ?? '—'),
            \App\Core\__('be.0214') . ((string)($d['complainant_email'] ?? '') !== '' ? $d['complainant_email'] : '—'),
            \App\Core\__('be.0196') . (string)($d['resource_title'] ?? ('#' . (int)$d['resource_id'])),
            '',
            \App\Core\__('be.0151'),
            (string)$d['reason'],
            '',
            \App\Core\__('be.0220'),
            ((string)($d['evidence_url'] ?? '') !== '' ? $d['evidence_url'] : \App\Core\__('be.0183')),
            '',
            '==========================',
            \App\Core\__('be.0122') . date('Y-m-d H:i:s'),
        ];

        $resp = new Response();
        $resp->setHeader('Content-Type', 'text/plain; charset=UTF-8');
        $resp->setHeader('Content-Disposition', 'attachment; filename="dmca-' . (int)$d['id'] . '-materials.txt"');
        $resp->setContent("\xEF\xBB\xBF" . implode("\r\n", $lines));
        return $resp;
    }

    /** 提交补充材料（投诉人本人或管理员） */
    public function storeSupplement(int $id): Response
    {
        if (!Auth::check()) return $this->redirect('/login');
        $d = DB::queryOne("SELECT * FROM dmca_notices WHERE id=?", [$id]);
        if (!$d) return $this->abort(404, __('dmca.not_found'));
        if (!Auth::isAdmin() && (int)$d['complainant_id'] !== (int)Auth::id()) {
            return $this->abort(403, __('error.permission_denied'));
        }

        $note = trim((string)$this->request->input('note', ''));
        $filePath = null;
        $origName = null;
        $file = $_FILES['file'] ?? null;
        if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = UploadService::uploadPostAttachment($file);
            if (!$up['ok']) {
                Flash::error($up['error']);
                return $this->redirect('/dmca/' . $id);
            }
            $filePath = $up['path'];
            $origName = $up['filename'];
        }

        if ($note === '' && $filePath === null) {
            Flash::error(__('dmca.supplement_empty'));
            return $this->redirect('/dmca/' . $id);
        }
        if (mb_strlen($note) > 5000) { $note = mb_substr($note, 0, 5000); }

        DB::insert(
            "INSERT INTO dmca_supplements (dmca_id, user_id, note, file_path, original_filename) VALUES (?, ?, ?, ?, ?)",
            [$id, Auth::id(), $note !== '' ? $note : null, $filePath, $origName]
        );
        Flash::success(__('dmca.supplement_added'));
        return $this->redirect('/dmca/' . $id);
    }

    /** DMCA 投诉列表 */
    public function list(): Response
    {
        $model = new DmcaNotice();
        if (Auth::isAdmin()) {
            $list = $model->listWithDetails('');
        } elseif (Auth::check()) {
            $list = DB::query(
                "SELECT d.*, r.title AS resource_title, u.username AS complainant_name
                 FROM dmca_notices d
                 JOIN resources r ON r.id = d.resource_id
                 LEFT JOIN users u ON u.id = d.complainant_id
                 WHERE d.complainant_id = ?
                 ORDER BY d.created_at DESC",
                [Auth::id()]
            );
        } else {
            $list = [];
        }

        return $this->view('dmca/list', [
            'title' => __('dmca.title'),
            'list' => $list,
        ]);
    }
}
