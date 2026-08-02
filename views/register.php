<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (is_logged_in()) {
    redirect('/views/dashboard.php');
}

$auth = new AuthController();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $result = $auth->register(
            clean($_POST['name'] ?? ''),
            clean($_POST['email'] ?? ''),
            $_POST['password'] ?? '',
            $_POST['confirm_password'] ?? ''
        );
        if ($result['ok']) {
            redirect('/views/login.php?registered=1');
        }
        $error = $result['error'];
        $_SESSION['old'] = ['name' => $_POST['name'] ?? '', 'email' => $_POST['email'] ?? ''];
    }
}

$pageTitle = 'Create Account';
$assetBase = '../';
include __DIR__ . '/partials/header.php';
?>
<div class="cm-auth-wrapper">
    <div class="cm-auth-card">
        <div class="cm-auth-brand">
            <i class="fa-solid fa-calendar-days"></i>
            <h1>CalMate</h1>
            <p>Create your account to get started.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Full name</label>
                <input type="text" class="form-control" name="name" required autofocus value="<?= old('name') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Email address</label>
                <input type="email" class="form-control" name="email" required value="<?= old('email') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="cm-password-field">
                    <input type="password" class="form-control" name="password" id="regPassword" required minlength="8">
                    <i class="fa-solid fa-eye cm-toggle-password" data-target="regPassword"></i>
                </div>
                <div class="form-text">Minimum 8 characters.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm password</label>
                <input type="password" class="form-control" name="confirm_password" required minlength="8">
            </div>
            <button type="submit" class="btn btn-primary w-100">Create Account</button>
        </form>

        <p class="text-center mt-4 mb-0">Already have an account? <a href="login.php" class="cm-link">Sign in</a></p>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
