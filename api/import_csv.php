<?php
/**
 * CalMate - Import events from CSV
 * Expected header row: Title,Description,Date,Start Time,End Time,Category,Priority,Location,Status,Repeat,Notes
 */
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../models/Event.php';

$userId = current_user_id();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    flash('error', 'Invalid request or expired security token.');
    redirect('/views/calendar.php');
}

if (empty($_FILES['csv_file']['tmp_name']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    flash('error', 'Please choose a valid CSV file to import.');
    redirect('/views/calendar.php');
}

$path = $_FILES['csv_file']['tmp_name'];
$ext = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
if ($ext !== 'csv') {
    flash('error', 'Only .csv files are supported.');
    redirect('/views/calendar.php');
}

$eventModel = new Event();
$handle = fopen($path, 'r');
$header = fgetcsv($handle);
$imported = 0;
$skipped = 0;

$validCategories = ['Study','Personal','Meeting','Birthday','Holiday','Office','Travel','Others'];
$validPriorities = ['High','Medium','Low'];

while (($row = fgetcsv($handle)) !== false) {
    if (count($row) < 3 || empty($row[0]) || empty($row[2]) || !strtotime($row[2])) {
        $skipped++;
        continue;
    }
    $eventModel->create($userId, [
        'title'       => substr($row[0], 0, 150),
        'description' => $row[1] ?? null,
        'event_date'  => date('Y-m-d', strtotime($row[2])),
        'start_time'  => $row[3] ?: null,
        'end_time'    => $row[4] ?: null,
        'category'    => in_array($row[5] ?? '', $validCategories, true) ? $row[5] : 'Others',
        'priority'    => in_array($row[6] ?? '', $validPriorities, true) ? $row[6] : 'Medium',
        'location'    => $row[7] ?? null,
        'status'      => $row[8] ?? 'Upcoming',
        'repeat_type' => $row[9] ?? 'None',
        'notes'       => $row[10] ?? null,
    ]);
    $imported++;
}
fclose($handle);

log_activity($userId, "Imported $imported events from CSV");
flash('success', "Import complete: $imported event(s) added" . ($skipped ? ", $skipped row(s) skipped." : "."));
redirect('/views/calendar.php');
