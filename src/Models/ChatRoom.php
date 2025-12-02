<?php

namespace Chatopia\Models;

use Chatopia\Database;

/**
 * ChatRoom Model
 * Handles all chat room-related database operations
 */
class ChatRoom
{
    private int $id;
    private string $name;
    private ?string $description = null;
    private bool $isPrivate = false;
    private ?int $createdByUserId = null;
    private int $maxParticipants = 2;
    private string $createdAt;
    private string $updatedAt;

    /**
     * Create a new chat room
     */
    public static function create(
        string $name,
        bool $isPrivate = false,
        ?int $createdByUserId = null,
        ?string $description = null
    ): ?self {
        try {
            $roomId = Database::insert('chat_rooms', [
                'name' => $name,
                'description' => $description,
                'is_private' => $isPrivate ? 1 : 0,
                'created_by_user_id' => $createdByUserId,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return self::getById((int)$roomId);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get chat room by ID
     */
    public static function getById(int $id): ?self
    {
        $row = Database::fetchOne('SELECT * FROM chat_rooms WHERE id = ?', [$id]);
        
        if (!$row) {
            return null;
        }

        $room = new self();
        $room->hydrate($row);
        return $room;
    }

    /**
     * Get all public chat rooms
     */
    public static function getPublicRooms(int $limit = 20, int $offset = 0): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM chat_rooms WHERE is_private = FALSE ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );

        $rooms = [];
        foreach ($rows as $row) {
            $room = new self();
            $room->hydrate($row);
            $rooms[] = $room;
        }

        return $rooms;
    }

    /**
     * Get or create direct message room
     */
    public static function getOrCreateDirectMessage(int $user1Id, int $user2Id): ?self
    {
        // Try to find existing room
        $existing = Database::fetchOne(
            'SELECT * FROM chat_rooms WHERE 
             is_private = TRUE AND 
             max_participants = 2 AND
             created_by_user_id IN (?, ?)',
            [$user1Id, $user2Id]
        );

        if ($existing) {
            $room = new self();
            $room->hydrate($existing);
            return $room;
        }

        // Create new room
        return self::create(
            sprintf('Direct Message: %d <-> %d', $user1Id, $user2Id),
            true,
            $user1Id
        );
    }

    /**
     * Get message count for this room
     */
    public function getMessageCount(): int
    {
        $result = Database::fetchOne(
            'SELECT COUNT(*) as count FROM messages WHERE room_id = ?',
            [$this->id]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Get participant count
     */
    public function getParticipantCount(): int
    {
        $result = Database::fetchOne(
            'SELECT COUNT(DISTINCT sender_user_id) as count FROM messages WHERE room_id = ?',
            [$this->id]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Delete chat room
     */
    public function delete(): bool
    {
        // Delete associated messages first
        Database::delete('messages', ['room_id' => $this->id]);
        
        // Delete room
        return Database::delete('chat_rooms', ['id' => $this->id]) > 0;
    }

    /**
     * Hydrate object from database row
     */
    private function hydrate(array $row): void
    {
        $this->id = (int)$row['id'];
        $this->name = $row['name'];
        $this->description = $row['description'] ?? null;
        $this->isPrivate = (bool)$row['is_private'];
        $this->createdByUserId = $row['created_by_user_id'] ? (int)$row['created_by_user_id'] : null;
        $this->maxParticipants = (int)$row['max_participants'];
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
            'name' => $this->name,
            'description' => $this->description,
            'is_private' => $this->isPrivate,
            'created_by_user_id' => $this->createdByUserId,
            'max_participants' => $this->maxParticipants,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function isPrivate(): bool { return $this->isPrivate; }
    public function getCreatedByUserId(): ?int { return $this->createdByUserId; }
    public function getMaxParticipants(): int { return $this->maxParticipants; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
}
