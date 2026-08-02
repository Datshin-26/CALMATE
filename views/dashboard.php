<?php
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../models/Event.php';

$eventModel = new Event();
$userId = current_user_id();
$stats = $eventModel->dashboardStats($userId);
$today = $eventModel->todaysEvents($userId);
$upcoming = $eventModel->upcomingEvents($userId, 6);

$db = getDB();
$activityStmt = $db->prepare('SELECT action, created_at FROM activity_log WHERE user_id = :uid ORDER BY created_at DESC LIMIT 8');
$activityStmt->execute(['uid' => $userId]);
$activities = $activityStmt->fetchAll();

$pageTitle = 'Dashboard';
$assetBase = '../';
$extraScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/partials/header.php';
?>
<div class="cm-app">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="cm-main">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main class="cm-content">
            <div class="cm-page-header">
                <div>
                    <h2>Welcome back, <?= e(explode(' ', $_SESSION['name'])[0]) ?> 👋</h2>
                    <p class="text-muted">Here's what's happening with your schedule.</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickAddModal">
                    <i class="fa-solid fa-plus"></i> Quick Add Event
                </button>
            </div>

            <!-- Stat Cards -->
            <div class="cm-stats-grid" id="cmStatsGrid">
                <div class="cm-stat-card cm-stat-blue"><i class="fa-solid fa-calendar-day"></i><div><span data-stat="today"><?= $stats['today'] ?></span><small>Today's Events</small></div></div>
                <div class="cm-stat-card cm-stat-purple"><i class="fa-solid fa-hourglass-half"></i><div><span data-stat="upcoming"><?= $stats['upcoming'] ?></span><small>Upcoming</small></div></div>
                <div class="cm-stat-card cm-stat-green"><i class="fa-solid fa-circle-check"></i><div><span data-stat="completed"><?= $stats['completed'] ?></span><small>Completed</small></div></div>
                <div class="cm-stat-card cm-stat-red"><i class="fa-solid fa-circle-xmark"></i><div><span data-stat="missed"><?= $stats['missed'] ?></span><small>Missed</small></div></div>
                <div class="cm-stat-card cm-stat-orange"><i class="fa-solid fa-layer-group"></i><div><span data-stat="total"><?= $stats['total'] ?></span><small>Total Events</small></div></div>
                <div class="cm-stat-card cm-stat-teal"><i class="fa-solid fa-calendar-week"></i><div><span data-stat="this_week"><?= $stats['this_week'] ?></span><small>This Week</small></div></div>
                <div class="cm-stat-card cm-stat-indigo"><i class="fa-solid fa-calendar"></i><div><span data-stat="this_month"><?= $stats['this_month'] ?></span><small>This Month</small></div></div>
                <div class="cm-stat-card cm-stat-pink"><i class="fa-solid fa-flag"></i><div><span data-stat="high_priority"><?= $stats['high_priority'] ?></span><small>High Priority</small></div></div>
            </div>

            <div class="cm-grid-2">
                <!-- Mini calendar + today/upcoming -->
                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-calendar"></i> Mini Calendar</h3></div>
                    <div id="cmMiniCalendar"></div>
                </div>

                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-list-check"></i> Today's Events</h3></div>
                    <?php if (empty($today)): ?>
                        <div class="cm-empty-state">
                            <i class="fa-regular fa-calendar-check"></i>
                            <p>No events scheduled for today. Enjoy the calm!</p>
                        </div>
                    <?php else: ?>
                        <ul class="cm-event-list">
                        <?php foreach ($today as $ev): ?>
                            <li>
                                <span class="cm-dot" style="background:<?= e($ev['color']) ?>"></span>
                                <div>
                                    <strong><?= e($ev['title']) ?></strong>
                                    <small><?= $ev['start_time'] ? e(substr($ev['start_time'],0,5)) : 'All day' ?> &middot; <?= e($ev['category']) ?></small>
                                </div>
                                <span class="badge cm-badge-<?= strtolower($ev['priority']) ?>"><?= e($ev['priority']) ?></span>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cm-grid-2">
                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-hourglass-half"></i> Upcoming Events</h3></div>
                    <?php if (empty($upcoming)): ?>
                        <div class="cm-empty-state">
                            <i class="fa-regular fa-calendar"></i>
                            <p>Nothing coming up yet. Add your first event!</p>
                        </div>
                    <?php else: ?>
                        <ul class="cm-event-list">
                        <?php foreach ($upcoming as $ev): ?>
                            <li>
                                <span class="cm-dot" style="background:<?= e($ev['color']) ?>"></span>
                                <div>
                                    <strong><?= e($ev['title']) ?></strong>
                                    <small><?= e(date('M j', strtotime($ev['event_date']))) ?> &middot; <?= $ev['start_time'] ? e(substr($ev['start_time'],0,5)) : 'All day' ?></small>
                                </div>
                                <span class="badge cm-badge-<?= strtolower($ev['priority']) ?>"><?= e($ev['priority']) ?></span>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-clock-rotate-left"></i> Recent Activity</h3></div>
                    <?php if (empty($activities)): ?>
                        <div class="cm-empty-state">
                            <i class="fa-regular fa-clock"></i>
                            <p>No recent activity yet.</p>
                        </div>
                    <?php else: ?>
                        <ul class="cm-activity-list">
                        <?php foreach ($activities as $a): ?>
                            <li><i class="fa-solid fa-circle-dot"></i> <?= e($a['action']) ?> <small><?= e(date('M j, g:i A', strtotime($a['created_at']))) ?></small></li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Quick Add Modal -->
<div class="modal fade" id="quickAddModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Quick Add Event</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="quickAddForm">
        <div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="create">
            <div class="mb-2">
                <label class="form-label">Title</label>
                <input type="text" class="form-control" name="title" required>
            </div>
            <div class="row">
                <div class="col-6 mb-2">
                    <label class="form-label">Date</label>
                    <input type="date" class="form-control" name="event_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-6 mb-2">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category">
                        <option>Study</option><option>Personal</option><option>Meeting</option>
                        <option>Birthday</option><option>Holiday</option><option>Office</option>
                        <option>Travel</option><option selected>Others</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-6 mb-2">
                    <label class="form-label">Start Time</label>
                    <input type="time" class="form-control" name="start_time">
                </div>
                <div class="col-6 mb-2">
                    <label class="form-label">Priority</label>
                    <select class="form-select" name="priority">
                        <option>Low</option><option selected>Medium</option><option>High</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Add Event</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
