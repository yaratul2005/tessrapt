<?php

namespace Chatopia\Controllers;

use Chatopia\Models\User;
use Chatopia\Models\Report;
use Chatopia\Database;
use Chatopia\Helper;

/**
 * Admin Controller
 * Handles admin panel operations
 */
class AdminController
{
    /**
     * Get dashboard statistics
     */
    public static function getDashboardStats(): array
    {
        AuthController::requireAdmin();

        $userCount = User::count();
        $onlineCount = User::countOnline();
        $pendingReports = count(Report::getAll('pending', 100));

        return [
            'success' => true,
            'stats' => [
                'total_users' => $userCount,
                'online_users' => $onlineCount,
                'pending_reports' => $pendingReports,
            ],
        ];
    }

    /**
     * Get all users
     */
    public static function getAllUsers(int $limit = 20, int $offset = 0): array
    {
        AuthController::requireAdmin();

        $users = User::getAll($limit, $offset);

        return [
            'success' => true,
            'users' => array_map(fn($u) => $u->toArray(), $users),
        ];
    }

    /**
     * Ban user
     */
    public static function banUser(int $userId, array $data): array
    {
        AuthController::requireAdmin();

        $user = User::getById($userId);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $reason = $data['reason'] ?? 'No reason provided';
        $expiresAt = isset($data['expires_at']) ? $data['expires_at'] : null;

        if ($user->ban($reason, $expiresAt)) {
            Helper::log("User banned: {$user->getUsername()} - Reason: $reason");
            return ['success' => true, 'message' => 'User banned successfully'];
        }

        return ['success' => false, 'message' => 'Failed to ban user'];
    }

    /**
     * Unban user
     */
    public static function unbanUser(int $userId): array
    {
        AuthController::requireAdmin();

        $user = User::getById($userId);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        if ($user->unban()) {
            Helper::log("User unbanned: {$user->getUsername()}");
            return ['success' => true, 'message' => 'User unbanned successfully'];
        }

        return ['success' => false, 'message' => 'Failed to unban user'];
    }

    /**
     * Get pending reports
     */
    public static function getPendingReports(int $limit = 20, int $offset = 0): array
    {
        AuthController::requireAdmin();

        $reports = Report::getAll('pending', $limit, $offset);

        return [
            'success' => true,
            'reports' => array_map(fn($r) => $r->toArray(), $reports),
        ];
    }

    /**
     * Update report status
     */
    public static function updateReportStatus(int $reportId, string $status, array $data): array
    {
        AuthController::requireAdmin();

        $report = Report::getById($reportId);

        if (!$report) {
            return ['success' => false, 'message' => 'Report not found'];
        }

        $adminId = AuthController::getCurrentUser()['user_id'] ?? null;
        $adminNotes = $data['admin_notes'] ?? null;

        if ($report->updateStatus($status, $adminId, $adminNotes)) {
            Helper::log("Report status updated: Report $reportId -> $status");
            return ['success' => true, 'message' => 'Report status updated'];
        }

        return ['success' => false, 'message' => 'Failed to update report'];
    }

    /**
     * Add filtered word
     */
    public static function addFilteredWord(string $word, string $severity = 'medium'): array
    {
        AuthController::requireAdmin();

        $word = strtolower(trim($word));

        if (strlen($word) < 2) {
            return ['success' => false, 'message' => 'Word must be at least 2 characters'];
        }

        try {
            Database::insert('filtered_words', [
                'word' => $word,
                'severity' => $severity,
            ]);

            Helper::log("Filtered word added: $word");
            return ['success' => true, 'message' => 'Filtered word added'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Word already exists or failed to add'];
        }
    }

    /**
     * Remove filtered word
     */
    public static function removeFilteredWord(int $wordId): array
    {
        AuthController::requireAdmin();

        if (Database::delete('filtered_words', ['id' => $wordId]) > 0) {
            Helper::log("Filtered word removed: $wordId");
            return ['success' => true, 'message' => 'Filtered word removed'];
        }

        return ['success' => false, 'message' => 'Failed to remove word'];
    }

    /**
     * Get site settings
     */
    public static function getSettings(): array
    {
        AuthController::requireAdmin();

        $settings = Database::fetchAll('SELECT setting_key, setting_value FROM site_settings');

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting['setting_key']] = $setting['setting_value'];
        }

        return ['success' => true, 'settings' => $result];
    }

    /**
     * Update site settings
     */
    public static function updateSettings(array $settings): array
    {
        AuthController::requireAdmin();

        foreach ($settings as $key => $value) {
            $existing = Database::fetchOne('SELECT id FROM site_settings WHERE setting_key = ?', [$key]);

            if ($existing) {
                Database::update('site_settings', ['setting_value' => $value], ['setting_key' => $key]);
            } else {
                Database::insert('site_settings', ['setting_key' => $key, 'setting_value' => $value]);
            }
        }

        Helper::log("Site settings updated");
        return ['success' => true, 'message' => 'Settings updated successfully'];
    }

    /**
     * Get active themes
     */
    public static function getThemes(): array
    {
        AuthController::requireAdmin();

        $themes = Database::fetchAll('SELECT * FROM themes');

        return ['success' => true, 'themes' => $themes];
    }

    /**
     * Set active theme
     */
    public static function setActiveTheme(int $themeId): array
    {
        AuthController::requireAdmin();

        // Deactivate all themes
        Database::update('themes', ['is_active' => false], ['is_active' => true]);

        // Activate selected theme
        if (Database::update('themes', ['is_active' => true], ['id' => $themeId]) > 0) {
            Helper::log("Theme activated: $themeId");
            return ['success' => true, 'message' => 'Theme activated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to activate theme'];
    }

    /**
     * Get audit logs
     */
    public static function getAuditLogs(int $limit = 50, int $offset = 0): array
    {
        AuthController::requireAdmin();

        $logs = Database::fetchAll(
            'SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );

        return ['success' => true, 'logs' => $logs];
    }

    /**
     * Log admin action
     */
    public static function logAction(string $action, ?int $targetUserId = null, ?array $details = null): void
    {
        $adminId = AuthController::getCurrentUser()['user_id'] ?? null;
        $ipAddress = Helper::getClientIp();

        Database::insert('audit_logs', [
            'admin_user_id' => $adminId,
            'action' => $action,
            'target_user_id' => $targetUserId,
            'details' => $details ? json_encode($details) : null,
            'ip_address' => $ipAddress,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
