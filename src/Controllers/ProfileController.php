<?php

namespace Chatopia\Controllers;

use Chatopia\Models\User;
use Chatopia\Helper;

/**
 * Profile Controller
 * Handles user profile management
 */
class ProfileController
{
    /**
     * Get user profile
     */
    public static function getProfile(int $userId): array
    {
        $user = User::getById($userId);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        return [
            'success' => true,
            'profile' => $user->toArray(),
        ];
    }

    /**
     * Update profile
     */
    public static function updateProfile(int $userId, array $data): array
    {
        $user = User::getById($userId);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        // Only registered users can edit profile
        if (!$user->isRegistered()) {
            return ['success' => false, 'message' => 'Only registered users can edit their profile'];
        }

        // Prepare update data
        $updateData = [];

        if (isset($data['username'])) {
            $username = trim($data['username']);
            if (strlen($username) < 3 || strlen($username) > 50) {
                return ['success' => false, 'message' => 'Username must be between 3 and 50 characters'];
            }
            $updateData['username'] = $username;
        }

        if (isset($data['bio'])) {
            $bio = trim($data['bio']);
            if (strlen($bio) > 500) {
                return ['success' => false, 'message' => 'Bio must be 500 characters or less'];
            }
            $updateData['bio'] = $bio;
        }

        // Update profile
        if ($user->updateProfile($updateData)) {
            Helper::log("User profile updated: {$user->getUsername()}");
            return ['success' => true, 'message' => 'Profile updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update profile'];
    }

    /**
     * Upload profile picture
     */
    public static function uploadProfilePicture(int $userId, array $file): array
    {
        $user = User::getById($userId);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        if (!$user->isRegistered()) {
            return ['success' => false, 'message' => 'Only registered users can upload profile picture'];
        }

        // Validate file
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'message' => 'No file uploaded'];
        }

        $fileSize = filesize($file['tmp_name']);
        $maxSize = 2 * 1024 * 1024; // 2MB

        if ($fileSize > $maxSize) {
            return ['success' => false, 'message' => 'File size exceeds 2MB limit'];
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mimeType, $allowedMimes)) {
            return ['success' => false, 'message' => 'Only JPG, PNG, and WebP images allowed'];
        }

        // Generate filename
        $extension = match($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $filename = sprintf('profile_%d_%d.%s', $userId, time(), $extension);
        $uploadDir = __DIR__ . '/../../storage/uploads/profiles/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filePath = $uploadDir . $filename;

        // Move file
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            return ['success' => false, 'message' => 'Failed to save file'];
        }

        // Delete old picture if exists
        if ($user->getProfilePicturePath()) {
            @unlink(__DIR__ . '/../../storage/' . $user->getProfilePicturePath());
        }

        // Update user record
        $relativePath = 'uploads/profiles/' . $filename;
        if ($user->updateProfile(['profile_picture_path' => $relativePath])) {
            Helper::log("Profile picture uploaded for user: {$user->getUsername()}");
            return ['success' => true, 'message' => 'Profile picture uploaded successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update profile picture'];
    }

    /**
     * Search users
     */
    public static function searchUsers(string $query, int $limit = 10): array
    {
        $query = trim(Helper::sanitize($query));

        if (strlen($query) < 2) {
            return ['success' => false, 'message' => 'Search query must be at least 2 characters'];
        }

        $users = User::search($query, $limit);

        return [
            'success' => true,
            'users' => array_map(fn($u) => [
                'id' => $u->getId(),
                'username' => $u->getUsername(),
                'profile_picture_path' => $u->getProfilePicturePath(),
            ], $users),
        ];
    }
}
