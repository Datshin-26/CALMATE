<?php
/**
 * CalMate - User model
 */
class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, string $email, string $passwordHash): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password) VALUES (:name, :email, :password)'
        );
        $stmt->execute(['name' => $name, 'email' => $email, 'password' => $passwordHash]);
        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $id, array $fields): bool
    {
        $allowed = ['name', 'email', 'phone', 'profile_image', 'theme', 'timezone'];
        $sets = [];
        $params = ['id' => $id];
        foreach ($fields as $key => $value) {
            if (in_array($key, $allowed, true)) {
                $sets[] = "$key = :$key";
                $params[$key] = $value;
            }
        }
        if (empty($sets)) {
            return false;
        }
        $sql = 'UPDATE users SET ' . implode(', ', $sets) . ' WHERE user_id = :id';
        return $this->db->prepare($sql)->execute($params);
    }

    public function updatePassword(int $id, string $passwordHash): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET password = :p WHERE user_id = :id');
        return $stmt->execute(['p' => $passwordHash, 'id' => $id]);
    }

    public function setRememberToken(int $id, ?string $token): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET remember_token = :t WHERE user_id = :id');
        return $stmt->execute(['t' => $token, 'id' => $id]);
    }

    public function findByRememberToken(string $token): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE remember_token = :t LIMIT 1');
        $stmt->execute(['t' => $token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function all(): array
    {
        return $this->db->query('SELECT user_id, name, email, role, status, created_at FROM users ORDER BY created_at DESC')->fetchAll();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE user_id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function setStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET status = :s WHERE user_id = :id');
        return $stmt->execute(['s' => $status, 'id' => $id]);
    }

    public function count(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
