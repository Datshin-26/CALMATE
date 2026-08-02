<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (is_logged_in()) {
    redirect('/views/dashboard.php');
}

$auth = new AuthController();
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $result = $auth->resetPassword($token, $_POST['password'] ?? '', $_POST['confirm_password'] ?? '');
        if ($result['ok']) {
            redirect('/views/login.php?reset=1');
        }
        $error = $result['error'];
    }
}

$pageTitle = 'Reset Password';
$assetBase = '../';
include __DIR__ . '/partials/header.php';
?>
<div class="cm-auth-wrapper">
    <div class="cm-auth-card">
        <div class="cm-auth-brand">
            <i class="fa-solid fa-lock-open"></i>
            <h1>Reset Password</h1>
            <p>Choose a new password for your account.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if (empty($token)): ?>
            <div class="alert alert-warning">Missing or invalid reset token.</div>
        <?php else: ?>
        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="mb-3">
                <label class="form-label">New password</label>
                <input type="password" class="form-control" name="password" required minlength="8">
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm new password</label>
                <input type="password" class="form-control" name="confirm_password" required minlength="8">
            </div>
            <button type="submit" class="btn btn-primary w-100">Reset Password</button>
        </form>
        <?php endif; ?>

        <p class="text-center mt-4 mb-0"><a href="login.php" class="cm-link">&larr; Back to login</a></p>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
