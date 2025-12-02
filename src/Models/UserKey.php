<?php

namespace Chatopia\Models;

use Chatopia\Database;

/**
 * UserKey Model
 * Handles user encryption keys for E2EE
 */
class UserKey
{
    private int $id;
    private int $userId;
    private string $publicKey;
    private string $createdAt;
    private string $updatedAt;

    /**
     * Create or update user key
     */
    public static function createOrUpdate(int $userId, string $publicKey): ?self
    {
        try {
            // Check if key exists
            $existing = Database::fetchOne('SELECT id FROM user_keys WHERE user_id = ?', [$userId]);

            if ($existing) {
                Database::update('user_keys', 
                    ['public_key' => $publicKey, 'updated_at' => date('Y-m-d H:i:s')],
                    ['user_id' => $userId]
                );
            } else {
                Database::insert('user_keys', [
                    'user_id' => $userId,
                    'public_key' => $publicKey,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            return self::getByUserId($userId);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get key by user ID
     */
    public static function getByUserId(int $userId): ?self
    {
        $row = Database::fetchOne('SELECT * FROM user_keys WHERE user_id = ?', [$userId]);
        
        if (!$row) {
            return null;
        }

        $key = new self();
        $key->hydrate($row);
        return $key;
    }

    /**
     * Delete user keys
     */
    public static function deleteByUserId(int $userId): bool
    {
        return Database::delete('user_keys', ['user_id' => $userId]) > 0;
    }

    /**
     * Hydrate object from database row
     */
    private function hydrate(array $row): void
    {
        $this->id = (int)$row['id'];
        $this->userId = (int)$row['user_id'];
        $this->publicKey = $row['public_key'];
        $this->createdAt = $row['created_at'];
        $this->updatedAt = $row['updated_at'];
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'public_key' => $this->publicKey,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getPublicKey(): string { return $this->publicKey; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
}
