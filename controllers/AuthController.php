<?php
/**
 * CalMate - AuthController
 * Handles registration, login, logout, forgot/reset password, change password.
 */
require_once __DIR__ . '/../models/User.php';

class AuthController
{
    private User $userModel;
    private PDO $db;

    public function __construct()
    {
        $this->userModel = new User();
        $this->db = getDB();
    }

    public function register(string $name, string $email, string $password, string $confirm): array
    {
        if ($name === '' || $email === '' || $password === '') {
            return ['ok' => false, 'error' => 'All fields are required.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }
        if (strlen($password) < 8) {
            return ['ok' => false, 'error' => 'Password must be at least 8 characters long.'];
        }
        if ($password !== $confirm) {
            return ['ok' => false, 'error' => 'Passwords do not match.'];
        }
        if ($this->userModel->findByEmail($email)) {
            return ['ok' => false, 'error' => 'An account with this email already exists.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id = $this->userModel->create($name, $email, $hash);
        log_activity($id, 'Account created');

        return ['ok' => true, 'user_id' => $id];
    }

    /**
     * Basic login rate limiting: max 5 failed attempts per email per 15 minutes.
     */
    private function isRateLimited(string $email): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE email = :email AND success = 0 AND attempted_at > (NOW() - INTERVAL 15 MINUTE)"
        );
        $stmt->execute(['email' => $email]);
        return (int)$stmt->fetchColumn() >= 5;
    }

    private function recordAttempt(string $email, bool $success): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO login_attempts (email, ip_address, success) VALUES (:e, :ip, :s)'
        );
        $stmt->execute([
            'e'  => $email,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            's'  => $success ? 1 : 0,
        ]);
    }

    public function login(string $email, string $password, bool $remember = false): array
    {
        if ($this->isRateLimited($email)) {
            return ['ok' => false, 'error' => 'Too many failed attempts. Please try again in 15 minutes.'];
        }

        $user = $this->userModel->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            $this->recordAttempt($email, false);
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }
        if ($user['status'] === 'blocked') {
            return ['ok' => false, 'error' => 'This account has been blocked. Contact the administrator.'];
        }

        $this->recordAttempt($email, true);
        $this->establishSession($user);

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $this->userModel->setRememberToken((int)$user['user_id'], $token);
            setcookie('calmate_remember', $token, [
                'expires'  => time() + (86400 * 30),
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        log_activity((int)$user['user_id'], 'Logged in');
        return ['ok' => true, 'user' => $user];
    }

    public function establishSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['theme'] = $user['theme'];
        $_SESSION['last_activity'] = time();
    }

    public function loginViaRememberToken(string $token): bool
    {
        $user = $this->userModel->findByRememberToken($token);
        if (!$user || $user['status'] === 'blocked') {
            return false;
        }
        $this->establishSession($user);
        return true;
    }

    public function logout(): void
    {
        if (!empty($_SESSION['user_id'])) {
            log_activity((int)$_SESSION['user_id'], 'Logged out');
            $this->userModel->setRememberToken((int)$_SESSION['user_id'], null);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path']);
        }
        setcookie('calmate_remember', '', time() - 42000, '/');
        session_destroy();
    }

    /**
     * Generates a password reset token. In production, email this link to the
     * user. For this offline/local build, the link is written to
     * storage/reset_links.log so you can test the flow without an SMTP server.
     */
    public function forgotPassword(string $email): array
    {
        $user = $this->userModel->findByEmail($email);
        // Always respond generically to avoid leaking which emails are registered.
        if (!$user) {
            return ['ok' => true];
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $stmt = $this->db->prepare(
            'INSERT INTO password_resets (user_id, token, expires_at) VALUES (:uid, :token, :exp)'
        );
        $stmt->execute(['uid' => $user['user_id'], 'token' => $token, 'exp' => $expires]);

        $resetLink = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']
            . dirname($_SERVER['SCRIPT_NAME'] ?? '') . '/reset_password.php?token=' . $token;

        $logDir = BASE_PATH . '/uploads';
        @file_put_contents($logDir . '/reset_links.log', date('c') . " | {$email} | {$resetLink}\n", FILE_APPEND);

        return ['ok' => true, 'reset_link' => $resetLink]; // returned for local dev convenience
    }

    public function resetPassword(string $token, string $password, string $confirm): array
    {
        if (strlen($password) < 8) {
            return ['ok' => false, 'error' => 'Password must be at least 8 characters long.'];
        }
        if ($password !== $confirm) {
            return ['ok' => false, 'error' => 'Passwords do not match.'];
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM password_resets WHERE token = :t AND expires_at > NOW() ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['t' => $token]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'error' => 'This reset link is invalid or has expired.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->userModel->updatePassword((int)$row['user_id'], $hash);

        $del = $this->db->prepare('DELETE FROM password_resets WHERE user_id = :uid');
        $del->execute(['uid' => $row['user_id']]);

        return ['ok' => true];
    }

    public function changePassword(int $userId, string $current, string $new, string $confirm): array
    {
        $user = $this->userModel->findById($userId);
        if (!$user || !password_verify($current, $user['password'])) {
            return ['ok' => false, 'error' => 'Current password is incorrect.'];
        }
        if (strlen($new) < 8) {
            return ['ok' => false, 'error' => 'New password must be at least 8 characters long.'];
        }
        if ($new !== $confirm) {
            return ['ok' => false, 'error' => 'New passwords do not match.'];
        }
        $this->userModel->updatePassword($userId, password_hash($new, PASSWORD_DEFAULT));
        return ['ok' => true];
    }
}
