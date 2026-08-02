<?php
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User();
$userId = current_user_id();
$successMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $theme = ($_POST['theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
    $userModel->updateProfile($userId, ['theme' => $theme]);
    $_SESSION['theme'] = $theme;
    $successMsg = 'Settings saved.';
}

$pageTitle = 'Settings';
$assetBase = '../';
include __DIR__ . '/partials/header.php';
?>
<div class="cm-app">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <div class="cm-main">
        <?php include __DIR__ . '/partials/navbar.php'; ?>
        <main class="cm-content">
            <div class="cm-page-header"><div><h2>Settings</h2><p class="text-muted">Personalize how CalMate looks and behaves.</p></div></div>

            <?php if ($successMsg): ?><div class="alert alert-success"><?= e($successMsg) ?></div><?php endif; ?>

            <div class="cm-card" style="max-width:600px;">
                <div class="cm-card-header"><h3><i class="fa-solid fa-palette"></i> Appearance</h3></div>
                <form method="POST">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label d-block">Theme</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="theme" id="themeLight" value="light" <?= ($_SESSION['theme'] ?? 'light') === 'light' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="themeLight"><i class="fa-solid fa-sun"></i> Light</label>

                            <input type="radio" class="btn-check" name="theme" id="themeDark" value="dark" <?= ($_SESSION['theme'] ?? 'light') === 'dark' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="themeDark"><i class="fa-solid fa-moon"></i> Dark</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Language</label>
                        <select class="form-select" disabled>
                            <option>English (default)</option>
                        </select>
                        <div class="form-text">Additional languages coming soon.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">Notification Settings</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="notifBrowser" checked disabled>
                            <label class="form-check-label" for="notifBrowser">In-app reminder notifications</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="notifEmail" disabled>
                            <label class="form-check-label" for="notifEmail">Email notifications (requires SMTP setup)</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Save Settings</button>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
