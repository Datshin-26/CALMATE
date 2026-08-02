<?php
require_once __DIR__ . '/../../middleware/admin_check.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Event.php';

$userModel = new User();
$eventModel = new Event();

$totalUsers = $userModel->count();
$totalEvents = $eventModel->totalCount();

$pageTitle = 'Admin Dashboard';
$assetBase = '../../';
$navBase = '../';
include __DIR__ . '/../partials/header.php';
?>
<div class="cm-app">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="cm-main">
        <?php include __DIR__ . '/../partials/navbar.php'; ?>
        <main class="cm-content">
            <div class="cm-page-header"><div><h2>Admin Dashboard</h2><p class="text-muted">System-wide analytics and management.</p></div></div>

            <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
            <?php if ($msg = flash('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>

            <div class="cm-stats-grid">
                <div class="cm-stat-card cm-stat-blue"><i class="fa-solid fa-users"></i><div><span><?= $totalUsers ?></span><small>Total Users</small></div></div>
                <div class="cm-stat-card cm-stat-purple"><i class="fa-solid fa-calendar-days"></i><div><span><?= $totalEvents ?></span><small>Total Events</small></div></div>
            </div>

            <div class="cm-grid-2">
                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-users"></i> Manage Users</h3></div>
                    <a href="users.php" class="btn btn-outline-primary w-100">View All Users <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-calendar-days"></i> Manage Events</h3></div>
                    <a href="events.php" class="btn btn-outline-primary w-100">View All Events <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="cm-grid-2">
                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-download"></i> Database Backup</h3></div>
                    <p class="text-muted small">Generate a complete .sql backup of all CalMate data (users, events, notifications, logs).</p>
                    <a href="../../api/admin_backup.php" class="btn btn-primary w-100"><i class="fa-solid fa-download"></i> Download Backup</a>
                </div>
                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-upload"></i> Database Restore</h3></div>
                    <p class="text-muted small">Restore data from a previously generated CalMate .sql backup file.</p>
                    <form action="../../api/admin_restore.php" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="file" name="sql_file" accept=".sql" class="form-control mb-2" required>
                        <button type="submit" class="btn btn-outline-danger w-100" onclick="return confirm('This will overwrite existing data. Continue?')">
                            <i class="fa-solid fa-upload"></i> Restore from Backup
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
