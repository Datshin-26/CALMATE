<?php
/**
 * CalMate - Notification model
 */
class Notification
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function create(int $userId, ?int $eventId, string $message): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO notifications (user_id, event_id, message) VALUES (:uid, :eid, :msg)'
        );
        $stmt->execute(['uid' => $userId, 'eid' => $eventId, 'msg' => $message]);
        return (int)$this->db->lastInsertId();
    }

    public function forUser(int $userId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT :lim'
        );
        $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND status = 'unread'");
        $stmt->execute(['uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function markAllRead(int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE notifications SET status = 'read' WHERE user_id = :uid");
        return $stmt->execute(['uid' => $userId]);
    }
}
