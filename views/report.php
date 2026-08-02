<?php
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../models/Event.php';

$eventModel = new Event();
$userId = current_user_id();
$type = $_GET['type'] ?? 'monthly'; // monthly | weekly | summary | completed | missed

switch ($type) {
    case 'weekly':
        $from = date('Y-m-d', strtotime('monday this week'));
        $to   = date('Y-m-d', strtotime('sunday this week'));
        $title = 'Weekly Report';
        break;
    case 'completed':
        $from = '2000-01-01'; $to = '2100-01-01';
        $title = 'Completed Events Report';
        break;
    case 'missed':
        $from = '2000-01-01'; $to = date('Y-m-d', strtotime('-1 day'));
        $title = 'Missed Events Report';
        break;
    case 'summary':
        $from = '2000-01-01'; $to = '2100-01-01';
        $title = 'Event Summary Report';
        break;
    default:
        $from = date('Y-m-01');
        $to   = date('Y-m-t');
        $title = 'Monthly Report';
}

$filters = ['date_from' => $from, 'date_to' => $to];
if ($type === 'completed') $filters['status'] = 'Completed';
if ($type === 'missed') { $filters['status'] = 'Upcoming'; }

$events = $eventModel->query($userId, $filters);
$stats = $eventModel->dashboardStats($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CalMate - <?= e($title) ?></title>
<style>
    body { font-family: 'Segoe UI', Arial, sans-serif; color: #222; margin: 40px; }
    h1 { color: #4361ee; margin-bottom: 0; }
    .subtitle { color: #777; margin-top: 4px; margin-bottom: 24px; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { border: 1px solid #ddd; padding: 8px 10px; font-size: 13px; text-align: left; }
    th { background: #4361ee; color: #fff; }
    tr:nth-child(even) { background: #f7f8fc; }
    .stats { display: flex; gap: 16px; margin: 20px 0; flex-wrap: wrap; }
    .stat-box { border: 1px solid #eee; border-radius: 8px; padding: 12px 18px; min-width: 120px; }
    .stat-box .num { font-size: 22px; font-weight: bold; color: #4361ee; }
    .print-btn { margin-bottom: 20px; }
    @media print { .print-btn { display: none; } }
    .badge { padding: 2px 8px; border-radius: 10px; font-size: 11px; color: #fff; }
    .High { background:#e63946 } .Medium { background:#f4a261 } .Low { background:#2a9d8f }
</style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">🖨️ Print / Save as PDF</button>
    <h1>CalMate</h1>
    <div class="subtitle"><?= e($title) ?> &middot; Generated <?= date('F j, Y g:i A') ?> &middot; <?= e($_SESSION['name']) ?></div>

    <div class="stats">
        <div class="stat-box"><div class="num"><?= $stats['total'] ?></div>Total Events</div>
        <div class="stat-box"><div class="num"><?= $stats['completed'] ?></div>Completed</div>
        <div class="stat-box"><div class="num"><?= $stats['missed'] ?></div>Missed</div>
        <div class="stat-box"><div class="num"><?= $stats['high_priority'] ?></div>High Priority</div>
    </div>

    <table>
        <thead>
            <tr><th>Title</th><th>Date</th><th>Time</th><th>Category</th><th>Priority</th><th>Status</th><th>Location</th></tr>
        </thead>
        <tbody>
        <?php if (empty($events)): ?>
            <tr><td colspan="7" style="text-align:center;color:#999;">No events found for this report.</td></tr>
        <?php endif; ?>
        <?php foreach ($events as $ev): ?>
            <tr>
                <td><?= e($ev['title']) ?></td>
                <td><?= e(date('M j, Y', strtotime($ev['event_date']))) ?></td>
                <td><?= $ev['start_time'] ? e(substr($ev['start_time'],0,5)) : 'All day' ?></td>
                <td><?= e($ev['category']) ?></td>
                <td><span class="badge <?= e($ev['priority']) ?>"><?= e($ev['priority']) ?></span></td>
                <td><?= e($ev['status']) ?></td>
                <td><?= e($ev['location'] ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p style="margin-top:30px;color:#999;font-size:12px;">
        Tip: Use your browser's "Print" dialog and choose "Save as PDF" as the destination to export this report as a PDF file.
    </p>
</body>
</html>
