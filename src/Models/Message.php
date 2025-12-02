<?php

namespace Chatopia\Models;

use Chatopia\Database;

/**
 * Message Model
 * Handles all message-related database operations
 */
class Message
{
    private int $id;
    private int $roomId;
    private int $senderUserId;
    private ?int $receiverUserId = null;
    private string $encryptedContent;
    private bool $isRead = false;
    private ?string $readAt = null;
    private string $createdAt;

    /**
     * Create a new message
     */
    public static function create(
        int $roomId,
        int $senderUserId,
        string $encryptedContent,
        ?int $receiverUserId = null
    ): ?self {
        try {
            $messageId = Database::insert('messages', [
                'room_id' => $roomId,
                'sender_user_id' => $senderUserId,
                'receiver_user_id' => $receiverUserId,
                'encrypted_content' => $encryptedContent,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return self::getById((int)$messageId);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get message by ID
     */
    public static function getById(int $id): ?self
    {
        $row = Database::fetchOne('SELECT * FROM messages WHERE id = ?', [$id]);
        
        if (!$row) {
            return null;
        }

        $message = new self();
        $message->hydrate($row);
        return $message;
    }

    /**
     * Get messages for a room
     */
    public static function getByRoom(int $roomId, int $limit = 50, int $offset = 0): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM messages WHERE room_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$roomId, $limit, $offset]
        );

        $messages = [];
        foreach (array_reverse($rows) as $row) {
            $message = new self();
            $message->hydrate($row);
            $messages[] = $message;
        }

        return $messages;
    }

    /**
     * Get private conversation between two users
     */
    public static function getPrivateConversation(int $user1Id, int $user2Id, int $limit = 50): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM messages WHERE 
             (sender_user_id = ? AND receiver_user_id = ?) OR 
             (sender_user_id = ? AND receiver_user_id = ?)
             ORDER BY created_at DESC LIMIT ?',
            [$user1Id, $user2Id, $user2Id, $user1Id, $limit]
        );

        $messages = [];
        foreach (array_reverse($rows) as $row) {
            $message = new self();
            $message->hydrate($row);
            $messages[] = $message;
        }

        return $messages;
    }

    /**
     * Mark message as read
     */
    public function markAsRead(): bool
    {
        return Database::update('messages', [
            'is_read' => true,
            'read_at' => date('Y-m-d H:i:s'),
        ], ['id' => $this->id]) > 0;
    }

    /**
     * Delete message
     */
    public function delete(): bool
    {
        return Database::delete('messages', ['id' => $this->id]) > 0;
    }

    /**
     * Get unread count for user
     */
    public static function getUnreadCount(int $userId): int
    {
        $result = Database::fetchOne(
            'SELECT COUNT(*) as count FROM messages WHERE receiver_user_id = ? AND is_read = FALSE',
            [$userId]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Filter message for prohibited content
     */
    public static function filterContent(string $content): array
    {
        $issues = [];
        
        $filteredWords = Database::fetchAll('SELECT word, severity FROM filtered_words');
        
        foreach ($filteredWords as $filter) {
            if (stripos($content, $filter['word']) !== false) {
                $issues[] = [
                    'word' => $filter['word'],
                    'severity' => $filter['severity'],
                ];
            }
        }

        return $issues;
    }

    /**
     * Hydrate object from database row
     */
    private function hydrate(array $row): void
    {
        $this->id = (int)$row['id'];
        $this->roomId = (int)$row['room_id'];
        $this->senderUserId = (int)$row['sender_user_id'];
        $this->receiverUserId = $row['receiver_user_id'] ? (int)$row['receiver_user_id'] : null;
        $this->encryptedContent = $row['encrypted_content'];
        $this->isRead = (bool)$row['is_read'];
        $this->readAt = $row['read_at'];
        $this->createdAt = $row['created_at'];
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'room_id' => $this->roomId,
            'sender_user_id' => $this->senderUserId,
            'receiver_user_id' => $this->receiverUserId,
            'encrypted_content' => $this->encryptedContent,
            'is_read' => $this->isRead,
            'read_at' => $this->readAt,
            'created_at' => $this->createdAt,
        ];
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getRoomId(): int { return $this->roomId; }
    public function getSenderUserId(): int { return $this->senderUserId; }
    public function getReceiverUserId(): ?int { return $this->receiverUserId; }
    public function getEncryptedContent(): string { return $this->encryptedContent; }
    public function isRead(): bool { return $this->isRead; }
    public function getReadAt(): ?string { return $this->readAt; }
    public function getCreatedAt(): string { return $this->createdAt; }
}
