<?php
require_once __DIR__ . '/../../middleware/admin_check.php';
require_once __DIR__ . '/../../models/Event.php';

$eventModel = new Event();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $id = (int)($_POST['event_id'] ?? 0);
    if ($_POST['action'] === 'delete') {
        $eventModel->adminDelete($id);
        flash('success', 'Event deleted.');
    }
    redirect('/views/admin/events.php');
}

$events = $eventModel->allForAdmin();

$pageTitle = 'Manage Events';
$assetBase = '../../';
$navBase = '../';
include __DIR__ . '/../partials/header.php';
?>
<div class="cm-app">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="cm-main">
        <?php include __DIR__ . '/../partials/navbar.php'; ?>
        <main class="cm-content">
            <div class="cm-page-header"><div><h2>Manage Events</h2><p class="text-muted"><?= count($events) ?> events across all users.</p></div></div>
            <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

            <div class="cm-card">
                <div class="table-responsive">
                <table class="table cm-table">
                    <thead><tr><th>Title</th><th>Owner</th><th>Date</th><th>Category</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($events as $ev): ?>
                        <tr>
                            <td><?= e($ev['title']) ?></td>
                            <td><?= e($ev['owner_name']) ?></td>
                            <td><?= e(date('M j, Y', strtotime($ev['event_date']))) ?></td>
                            <td><?= e($ev['category']) ?></td>
                            <td><span class="badge bg-secondary"><?= e($ev['status']) ?></span></td>
                            <td class="text-end">
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this event?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="event_id" value="<?= $ev['event_id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
