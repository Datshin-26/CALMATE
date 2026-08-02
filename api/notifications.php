<?php
/**
 * CalMate - Notifications & Reminder polling API
 * GET ?action=due        -> returns reminders whose time has arrived (and marks them sent)
 * GET ?action=list        -> returns recent notifications
 * POST action=mark_read
 */
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/Notification.php';

$userId = current_user_id();
$eventModel = new Event();
$notifModel = new Notification();
$action = $_REQUEST['action'] ?? 'due';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify($_POST['csrf_token'] ?? null)) {
    json_response(['ok' => false, 'error' => 'Invalid security token.'], 419);
}

switch ($action) {
    case 'due':
        $due = $eventModel->dueReminders($userId);
        $created = [];
        foreach ($due as $ev) {
            $msg = 'Reminder: "' . $ev['title'] . '" starts at ' . substr($ev['start_time'], 0, 5) . '.';
            $notifModel->create($userId, (int)$ev['event_id'], $msg);
            $eventModel->markReminderSent((int)$ev['event_id']);
            $created[] = ['title' => $ev['title'], 'message' => $msg];
        }
        json_response(['ok' => true, 'reminders' => $created]);
        break;

    case 'list':
        json_response([
            'ok' => true,
            'notifications' => $notifModel->forUser($userId),
            'unread' => $notifModel->unreadCount($userId),
        ]);
        break;

    case 'mark_read':
        $notifModel->markAllRead($userId);
        json_response(['ok' => true]);
        break;

    default:
        json_response(['ok' => false, 'error' => 'Unknown action.'], 400);
}
