<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Model;

class MessageThread extends Model
{
    protected string $table = 'message_threads';
    protected array $fillable = ['subject','updated_at'];

    /** 用户的消息会话列表（含最后一条消息和未读数） */
    public function forUser(int $userId): array
    {
        return DB::query(
            "SELECT mt.*,
                   (SELECT body FROM messages m WHERE m.thread_id = mt.id ORDER BY m.created_at DESC LIMIT 1) AS last_message,
                   (SELECT sender_id FROM messages m WHERE m.thread_id = mt.id ORDER BY m.created_at DESC LIMIT 1) AS last_sender_id,
                   (SELECT created_at FROM messages m WHERE m.thread_id = mt.id ORDER BY m.created_at DESC LIMIT 1) AS last_message_at,
                   (SELECT COUNT(*) FROM messages m WHERE m.thread_id = mt.id AND m.created_at > COALESCE(mtp.last_read_at, '1970-01-01') AND m.sender_id != ?) AS unread_count
            FROM message_threads mt
            JOIN message_thread_participants mtp ON mtp.thread_id = mt.id
            WHERE mtp.user_id = ?
            ORDER BY mt.updated_at DESC",
            [$userId, $userId]
        );
    }

    /** 获取会话（仅当用户为参与者时） */
    public function findWithParticipants(int $threadId, int $userId): ?array
    {
        return DB::queryOne(
            "SELECT mt.*, mtp.last_read_at
             FROM message_threads mt
             JOIN message_thread_participants mtp ON mtp.thread_id = mt.id
             WHERE mt.id = ? AND mtp.user_id = ?",
            [$threadId, $userId]
        );
    }

    /** 会话参与者列表 */
    public function participants(int $threadId): array
    {
        return DB::query(
            "SELECT u.id, u.username, u.avatar, mtp.last_read_at
             FROM message_thread_participants mtp
             JOIN users u ON u.id = mtp.user_id
             WHERE mtp.thread_id = ?",
            [$threadId]
        );
    }

    /** 会话消息列表（含发送者信息） */
    public function messages(int $threadId, int $limit = 100): array
    {
        return DB::query(
            "SELECT m.*, u.username AS sender_name, u.avatar AS sender_avatar
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE m.thread_id = ?
             ORDER BY m.created_at ASC LIMIT ?",
            [$threadId, $limit]
        );
    }

    /** 标记会话为已读 */
    public function markRead(int $threadId, int $userId): void
    {
        DB::execute(
            "UPDATE message_thread_participants SET last_read_at = NOW() WHERE thread_id = ? AND user_id = ?",
            [$threadId, $userId]
        );
    }
}
