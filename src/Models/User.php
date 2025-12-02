<?php

namespace Chatopia\Models;

use Chatopia\Database;
use Chatopia\Helper;

/**
 * User Model
 * Handles all user-related database operations
 */
class User
{
    private int $id;
    private string $username;
    private ?string $email = null;
    private ?string $passwordHash = null;
    private ?int $age = null;
    private bool $isRegistered = false;
    private bool $isAdmin = false;
    private bool $isBanned = false;
    private ?string $profilePicturePath = null;
    private ?string $bio = null;
    private ?string $createdAt = null;

    /**
     * Create a new anonymous user
     */
    public static function createAnonymous(string $username, int $age): self
    {
        $user = new self();
        $user->username = $username;
        $user->age = $age;
        $user->isRegistered = false;

        // Generate temporary user ID (in session)
        $user->id = time() + random_int(1000, 9999);

        return $user;
    }

    /**
     * Register a new user
     */
    public static function register(string $email, string $username, string $password, int $age): ?self
    {
        // Validate input
        if (!Helper::validateEmail($email)) {
            return null;
        }

        $passwordErrors = Helper::validatePasswordStrength($password);
        if (!empty($passwordErrors)) {
            return null;
        }

        // Check if email already exists
        $existing = Database::fetchOne('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existing) {
            return null;
        }

        // Create user
        $userId = Database::insert('users', [
            'email' => $email,
            'username' => $username,
            'password_hash' => Helper::hashPassword($password),
            'age' => $age,
            'is_registered' => true,
        ]);

        return self::getById((int)$userId);
    }

    /**
     * Get user by ID
     */
    public static function getById(int $id): ?self
    {
        $row = Database::fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
        
        if (!$row) {
            return null;
        }

        $user = new self();
        $user->hydrate($row);
        return $user;
    }

    /**
     * Get user by email
     */
    public static function getByEmail(string $email): ?self
    {
        $row = Database::fetchOne('SELECT * FROM users WHERE email = ?', [$email]);
        
        if (!$row) {
            return null;
        }

        $user = new self();
        $user->hydrate($row);
        return $user;
    }

    /**
     * Get user by username
     */
    public static function getByUsername(string $username): ?self
    {
        $row = Database::fetchOne('SELECT * FROM users WHERE username = ?', [$username]);
        
        if (!$row) {
            return null;
        }

        $user = new self();
        $user->hydrate($row);
        return $user;
    }

    /**
     * Authenticate user with email and password
     */
    public static function authenticate(string $email, string $password): ?self
    {
        $user = self::getByEmail($email);
        
        if (!$user) {
            return null;
        }

        if (!Helper::verifyPassword($password, $user->passwordHash)) {
            return null;
        }

        if ($user->isBanned) {
            return null;
        }

        return $user;
    }

    /**
     * Update last active time
     */
    public function updateLastActive(): void
    {
        Database::update('users', ['last_active' => date('Y-m-d H:i:s')], ['id' => $this->id]);
    }

    /**
     * Update profile
     */
    public function updateProfile(array $data): bool
    {
        $allowedFields = ['username', 'bio', 'profile_picture_path'];
        $updateData = [];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return false;
        }

        Database::update('users', $updateData, ['id' => $this->id]);
        
        // Refresh user data
        $refreshed = self::getById($this->id);
        if ($refreshed) {
            $this->hydrate($refreshed->toArray());
        }

        return true;
    }

    /**
     * Ban user
     */
    public function ban(string $reason, ?string $expiresAt = null): bool
    {
        $data = [
            'is_banned' => true,
            'ban_reason' => $reason,
            'banned_at' => date('Y-m-d H:i:s'),
        ];

        if ($expiresAt) {
            $data['ban_expires_at'] = $expiresAt;
        }

        return Database::update('users', $data, ['id' => $this->id]) > 0;
    }

    /**
     * Unban user
     */
    public function unban(): bool
    {
        return Database::update('users', [
            'is_banned' => false,
            'ban_reason' => null,
            'banned_at' => null,
            'ban_expires_at' => null,
        ], ['id' => $this->id]) > 0;
    }

    /**
     * Get all users (with pagination)
     */
    public static function getAll(int $limit = 20, int $offset = 0): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );

        $users = [];
        foreach ($rows as $row) {
            $user = new self();
            $user->hydrate($row);
            $users[] = $user;
        }

        return $users;
    }

    /**
     * Search users by username or email
     */
    public static function search(string $query, int $limit = 10): array
    {
        $searchTerm = '%' . $query . '%';
        $rows = Database::fetchAll(
            'SELECT * FROM users WHERE username LIKE ? OR email LIKE ? LIMIT ?',
            [$searchTerm, $searchTerm, $limit]
        );

        $users = [];
        foreach ($rows as $row) {
            $user = new self();
            $user->hydrate($row);
            $users[] = $user;
        }

        return $users;
    }

    /**
     * Get user count
     */
    public static function count(): int
    {
        $result = Database::fetchOne('SELECT COUNT(*) as count FROM users');
        return $result['count'] ?? 0;
    }

    /**
     * Get online users count
     */
    public static function countOnline(): int
    {
        $result = Database::fetchOne(
            'SELECT COUNT(*) as count FROM users WHERE last_active > DATE_SUB(NOW(), INTERVAL 5 MINUTE)'
        );
        return $result['count'] ?? 0;
    }

    /**
     * Hydrate object from database row
     */
    private function hydrate(array $row): void
    {
        $this->id = (int)$row['id'];
        $this->username = $row['username'];
        $this->email = $row['email'] ?? null;
        $this->passwordHash = $row['password_hash'] ?? null;
        $this->age = $row['age'] ?? null;
        $this->isRegistered = (bool)$row['is_registered'];
        $this->isAdmin = (bool)$row['is_admin'];
        $this->isBanned = (bool)$row['is_banned'];
        $this->profilePicturePath = $row['profile_picture_path'] ?? null;
        $this->bio = $row['bio'] ?? null;
        $this->createdAt = $row['created_at'] ?? null;
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'age' => $this->age,
            'is_registered' => $this->isRegistered,
            'is_admin' => $this->isAdmin,
            'is_banned' => $this->isBanned,
            'profile_picture_path' => $this->profilePicturePath,
            'bio' => $this->bio,
            'created_at' => $this->createdAt,
        ];
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): ?string { return $this->email; }
    public function getAge(): ?int { return $this->age; }
    public function isRegistered(): bool { return $this->isRegistered; }
    public function isAdmin(): bool { return $this->isAdmin; }
    public function isBanned(): bool { return $this->isBanned; }
    public function getProfilePicturePath(): ?string { return $this->profilePicturePath; }
    public function getBio(): ?string { return $this->bio; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
}
