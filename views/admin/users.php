<?php
require_once __DIR__ . '/../../middleware/admin_check.php';
require_once __DIR__ . '/../../models/User.php';

$userModel = new User();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $id = (int)($_POST['user_id'] ?? 0);
    if ($_POST['action'] === 'delete' && $id !== current_user_id()) {
        $userModel->delete($id);
        flash('success', 'User deleted.');
    } elseif ($_POST['action'] === 'toggle_status') {
        $target = $userModel->findById($id);
        if ($target && $id !== current_user_id()) {
            $newStatus = $target['status'] === 'active' ? 'blocked' : 'active';
            $userModel->setStatus($id, $newStatus);
            flash('success', 'User status updated.');
        }
    }
    redirect('/views/admin/users.php');
}

$users = $userModel->all();

$pageTitle = 'Manage Users';
$assetBase = '../../';
$navBase = '../';
include __DIR__ . '/../partials/header.php';
?>
<div class="cm-app">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="cm-main">
        <?php include __DIR__ . '/../partials/navbar.php'; ?>
        <main class="cm-content">
            <div class="cm-page-header"><div><h2>Manage Users</h2><p class="text-muted"><?= count($users) ?> registered accounts.</p></div></div>
            <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

            <div class="cm-card">
                <div class="table-responsive">
                <table class="table cm-table">
                    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= e($u['name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><span class="badge bg-secondary"><?= e($u['role']) ?></span></td>
                            <td><span class="badge <?= $u['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>"><?= e($u['status']) ?></span></td>
                            <td><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
                            <td class="text-end">
                                <?php if ((int)$u['user_id'] !== current_user_id()): ?>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <button class="btn btn-sm btn-outline-warning" title="Toggle block"><i class="fa-solid fa-ban"></i></button>
                                </form>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this user and all their events?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                <?php else: ?>
                                    <span class="text-muted small">You</span>
                                <?php endif; ?>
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
