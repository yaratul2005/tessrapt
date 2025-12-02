<?php

namespace Chatopia\Controllers;

use Chatopia\Models\Message;
use Chatopia\Models\ChatRoom;
use Chatopia\Models\User;
use Chatopia\Models\Report;
use Chatopia\Helper;

/**
 * Chat Controller
 * Handles chat functionality
 */
class ChatController
{
    /**
     * Get chat rooms
     */
    public static function getChatRooms(int $limit = 20, int $offset = 0): array
    {
        $rooms = ChatRoom::getPublicRooms($limit, $offset);

        return [
            'success' => true,
            'rooms' => array_map(fn($r) => $r->toArray(), $rooms),
        ];
    }

    /**
     * Create chat room
     */
    public static function createRoom(array $data, int $userId): array
    {
        $name = trim($data['name'] ?? '');

        if (strlen($name) < 3 || strlen($name) > 100) {
            return ['success' => false, 'message' => 'Room name must be between 3 and 100 characters'];
        }

        $description = isset($data['description']) ? trim($data['description']) : null;
        $isPrivate = isset($data['is_private']) && $data['is_private'];

        $room = ChatRoom::create($name, $isPrivate, $userId, $description);

        if (!$room) {
            return ['success' => false, 'message' => 'Failed to create chat room'];
        }

        Helper::log("Chat room created: {$room->getName()} by user: $userId");

        return ['success' => true, 'message' => 'Room created successfully', 'room_id' => $room->getId()];
    }

    /**
     * Get room messages
     */
    public static function getRoomMessages(int $roomId, int $limit = 50, int $offset = 0): array
    {
        $room = ChatRoom::getById($roomId);

        if (!$room) {
            return ['success' => false, 'message' => 'Chat room not found'];
        }

        $messages = Message::getByRoom($roomId, $limit, $offset);

        return [
            'success' => true,
            'messages' => array_map(fn($m) => $m->toArray(), $messages),
        ];
    }

    /**
     * Send message to room
     */
    public static function sendRoomMessage(int $roomId, int $userId, string $encryptedContent): array
    {
        $room = ChatRoom::getById($roomId);

        if (!$room) {
            return ['success' => false, 'message' => 'Chat room not found'];
        }

        // Create message
        $message = Message::create($roomId, $userId, $encryptedContent);

        if (!$message) {
            return ['success' => false, 'message' => 'Failed to send message'];
        }

        Helper::log("Message sent to room $roomId by user $userId");

        return [
            'success' => true,
            'message' => 'Message sent successfully',
            'message_id' => $message->getId(),
        ];
    }

    /**
     * Send private message
     */
    public static function sendPrivateMessage(int $senderId, int $recipientId, string $encryptedContent): array
    {
        $recipient = User::getById($recipientId);

        if (!$recipient) {
            return ['success' => false, 'message' => 'Recipient not found'];
        }

        // Get or create DM room
        $room = ChatRoom::getOrCreateDirectMessage($senderId, $recipientId);

        if (!$room) {
            return ['success' => false, 'message' => 'Failed to create message thread'];
        }

        // Create message
        $message = Message::create($room->getId(), $senderId, $encryptedContent, $recipientId);

        if (!$message) {
            return ['success' => false, 'message' => 'Failed to send message'];
        }

        Helper::log("Private message sent from $senderId to $recipientId");

        return [
            'success' => true,
            'message' => 'Message sent successfully',
            'message_id' => $message->getId(),
            'room_id' => $room->getId(),
        ];
    }

    /**
     * Get private conversation
     */
    public static function getPrivateConversation(int $user1Id, int $user2Id, int $limit = 50): array
    {
        $messages = Message::getPrivateConversation($user1Id, $user2Id, $limit);

        return [
            'success' => true,
            'messages' => array_map(fn($m) => $m->toArray(), $messages),
        ];
    }

    /**
     * Report user
     */
    public static function reportUser(int $reporterId, int $reportedUserId, array $data): array
    {
        $category = $data['category'] ?? '';
        $description = trim($data['description'] ?? '');

        if (empty($category)) {
            return ['success' => false, 'message' => 'Report category required'];
        }

        if (strlen($description) < 10) {
            return ['success' => false, 'message' => 'Description must be at least 10 characters'];
        }

        $messageId = isset($data['message_id']) ? (int)$data['message_id'] : null;

        $report = Report::create($reporterId, $reportedUserId, $category, $description, $messageId);

        if (!$report) {
            return ['success' => false, 'message' => 'Failed to submit report'];
        }

        Helper::log("User reported: User $reportedUserId reported by $reporterId");

        return ['success' => true, 'message' => 'Report submitted successfully'];
    }

    /**
     * Mark message as read
     */
    public static function markMessageAsRead(int $messageId): array
    {
        $message = Message::getById($messageId);

        if (!$message) {
            return ['success' => false, 'message' => 'Message not found'];
        }

        $message->markAsRead();

        return ['success' => true, 'message' => 'Message marked as read'];
    }

    /**
     * Get unread message count
     */
    public static function getUnreadCount(int $userId): array
    {
        $count = Message::getUnreadCount($userId);

        return [
            'success' => true,
            'unread_count' => $count,
        ];
    }
}
