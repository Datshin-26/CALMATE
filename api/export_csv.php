<?php
/**
 * CalMate - Export events to CSV (also openable directly in Excel/Sheets)
 */
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../models/Event.php';

$userId = current_user_id();
$eventModel = new Event();
$events = $eventModel->query($userId);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=calmate_events_' . date('Y-m-d') . '.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['Title', 'Description', 'Date', 'Start Time', 'End Time', 'Category', 'Priority', 'Location', 'Status', 'Repeat', 'Notes']);

foreach ($events as $ev) {
    fputcsv($out, [
        $ev['title'], $ev['description'], $ev['event_date'], $ev['start_time'], $ev['end_time'],
        $ev['category'], $ev['priority'], $ev['location'], $ev['status'], $ev['repeat_type'], $ev['notes'],
    ]);
}
fclose($out);
exit;
