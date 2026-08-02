<?php
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../controllers/AuthController.php';

$userModel = new User();
$auth = new AuthController();
$userId = current_user_id();
$user = $userModel->findById($userId);

$successMsg = null;
$errorMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'profile') {
        $fields = [
            'name'     => clean($_POST['name'] ?? ''),
            'email'    => clean($_POST['email'] ?? ''),
            'phone'    => clean($_POST['phone'] ?? ''),
            'timezone' => clean($_POST['timezone'] ?? 'UTC'),
        ];

        // Handle profile photo upload
        if (!empty($_FILES['profile_image']['tmp_name']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed, true) && $_FILES['profile_image']['size'] <= 2 * 1024 * 1024) {
                $newName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                $dest = BASE_PATH . '/uploads/' . $newName;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $dest)) {
                    $fields['profile_image'] = 'uploads/' . $newName;
                }
            } else {
                $errorMsg = 'Profile photo must be JPG/PNG/GIF/WEBP and under 2MB.';
            }
        }

        if (!$errorMsg) {
            $userModel->updateProfile($userId, $fields);
            $_SESSION['name'] = $fields['name'];
            $_SESSION['email'] = $fields['email'];
            log_activity($userId, 'Updated profile information');
            $successMsg = 'Profile updated successfully.';
            $user = $userModel->findById($userId);
        }
    }

    if ($formType === 'password') {
        $result = $auth->changePassword(
            $userId,
            $_POST['current_password'] ?? '',
            $_POST['new_password'] ?? '',
            $_POST['confirm_password'] ?? ''
        );
        if ($result['ok']) {
            $successMsg = 'Password changed successfully.';
            log_activity($userId, 'Changed account password');
        } else {
            $errorMsg = $result['error'];
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errorMsg = 'Your session expired. Please try again.';
}

$pageTitle = 'Profile';
$assetBase = '../';
include __DIR__ . '/partials/header.php';
?>
<div class="cm-app">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <div class="cm-main">
        <?php include __DIR__ . '/partials/navbar.php'; ?>
        <main class="cm-content">
            <div class="cm-page-header"><div><h2>My Profile</h2><p class="text-muted">Manage your personal information and security.</p></div></div>

            <?php if ($successMsg): ?><div class="alert alert-success"><?= e($successMsg) ?></div><?php endif; ?>
            <?php if ($errorMsg): ?><div class="alert alert-danger"><?= e($errorMsg) ?></div><?php endif; ?>

            <div class="cm-grid-2">
                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-id-card"></i> Profile Information</h3></div>
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_type" value="profile">
                        <div class="text-center mb-3">
                            <img src="../<?= e($user['profile_image']) ?>" class="cm-avatar-lg" alt="avatar"
                                 onerror="this.src='https://ui-avatars.com/api/?background=4361ee&color=fff&size=128&name=<?= urlencode($user['name']) ?>'">
                            <div class="mt-2">
                                <input type="file" name="profile_image" class="form-control form-control-sm" accept="image/*">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="name" value="<?= e($user['name']) ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="<?= e($user['email']) ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" value="<?= e($user['phone'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Timezone</label>
                            <select name="timezone" class="form-select">
                                <?php foreach (['UTC','Asia/Kolkata','America/New_York','America/Los_Angeles','Europe/London','Asia/Dubai','Asia/Singapore','Australia/Sydney'] as $tz): ?>
                                    <option value="<?= $tz ?>" <?= $user['timezone'] === $tz ? 'selected' : '' ?>><?= $tz ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Save Changes</button>
                    </form>
                </div>

                <div class="cm-card">
                    <div class="cm-card-header"><h3><i class="fa-solid fa-shield-halved"></i> Change Password</h3></div>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_type" value="password">
                        <div class="mb-2">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password" required minlength="8">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" required minlength="8">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Update Password</button>
                    </form>

                    <hr>
                    <p class="text-muted small mb-0">Account created: <?= e(date('F j, Y', strtotime($user['created_at']))) ?></p>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
