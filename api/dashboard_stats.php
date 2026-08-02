<?php
/**
 * CalMate - Dashboard stats API (used to refresh cards via AJAX)
 */
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../models/Event.php';

$userId = current_user_id();
$eventModel = new Event();

json_response([
    'ok'    => true,
    'stats' => $eventModel->dashboardStats($userId),
]);
