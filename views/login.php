<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (is_logged_in()) {
    redirect('/views/dashboard.php');
}

$auth = new AuthController();
$error = null;

// Auto-login via remember-me cookie
if (!empty($_COOKIE['calmate_remember']) && $auth->loginViaRememberToken($_COOKIE['calmate_remember'])) {
    redirect('/views/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $result = $auth->login(clean($_POST['email'] ?? ''), $_POST['password'] ?? '', !empty($_POST['remember']));
        if ($result['ok']) {
            redirect('/views/dashboard.php');
        }
        $error = $result['error'];
    }
}

$pageTitle = 'Login';
$assetBase = '../';
include __DIR__ . '/partials/header.php';
?>
<div class="cm-auth-wrapper">
    <div class="cm-auth-card">
        <div class="cm-auth-brand">
            <i class="fa-solid fa-calendar-days"></i>
            <h1>CalMate</h1>
            <p>Your personal calendar, beautifully organized.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-warning">Your session timed out. Please log in again.</div>
        <?php endif; ?>
        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">Account created successfully! Please log in.</div>
        <?php endif; ?>
        <?php if (isset($_GET['reset'])): ?>
            <div class="alert alert-success">Password reset successfully. Please log in.</div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Email address</label>
                <input type="email" class="form-control" name="email" required autofocus value="<?= old('email') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="cm-password-field">
                    <input type="password" class="form-control" name="password" id="loginPassword" required>
                    <i class="fa-solid fa-eye cm-toggle-password" data-target="loginPassword"></i>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">Remember me</label>
                </div>
                <a href="forgot_password.php" class="cm-link">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-primary w-100">Sign In</button>
        </form>

        <p class="text-center mt-4 mb-0">Don't have an account? <a href="register.php" class="cm-link">Create one</a></p>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
