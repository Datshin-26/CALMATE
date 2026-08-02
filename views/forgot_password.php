<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (is_logged_in()) {
    redirect('/views/dashboard.php');
}

$auth = new AuthController();
$sent = false;
$devLink = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $result = $auth->forgotPassword(clean($_POST['email'] ?? ''));
        $sent = true;
        $devLink = $result['reset_link'] ?? null; // only present in this local/dev build
    }
}

$pageTitle = 'Forgot Password';
$assetBase = '../';
include __DIR__ . '/partials/header.php';
?>
<div class="cm-auth-wrapper">
    <div class="cm-auth-card">
        <div class="cm-auth-brand">
            <i class="fa-solid fa-key"></i>
            <h1>Forgot Password</h1>
            <p>Enter your email and we'll send you a reset link.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($sent): ?>
            <div class="alert alert-success">
                If an account exists for that email, a password reset link has been generated.
            </div>
            <?php if ($devLink): ?>
                <div class="alert alert-info">
                    <strong>Local dev mode:</strong> No SMTP server is configured, so here's your reset link directly
                    (in production this would be emailed instead):<br>
                    <a href="<?= e($devLink) ?>" class="cm-link"><?= e($devLink) ?></a>
                </div>
            <?php endif; ?>
        <?php else: ?>
        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Email address</label>
                <input type="email" class="form-control" name="email" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
        </form>
        <?php endif; ?>

        <p class="text-center mt-4 mb-0"><a href="login.php" class="cm-link">&larr; Back to login</a></p>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
