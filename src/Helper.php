<?php

namespace Chatopia;

/**
 * Utility class for common operations
 */
class Helper
{
    /**
     * Hash a password using bcrypt
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, [
            'cost' => 12
        ]);
    }

    /**
     * Verify password against hash
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Generate a secure random token
     */
    public static function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Validate email address
     */
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Sanitize string input
     */
    public static function sanitize(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate password strength
     */
    public static function validatePasswordStrength(string $password, array $rules = []): array
    {
        $errors = [];
        
        $minLength = $rules['min_length'] ?? 8;
        $requireUppercase = $rules['require_uppercase'] ?? true;
        $requireNumbers = $rules['require_numbers'] ?? true;
        $requireSpecial = $rules['require_special'] ?? true;

        if (strlen($password) < $minLength) {
            $errors[] = "Password must be at least $minLength characters";
        }

        if ($requireUppercase && !preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }

        if ($requireNumbers && !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number';
        }

        if ($requireSpecial && !preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\/\\|`~]/', $password)) {
            $errors[] = 'Password must contain at least one special character';
        }

        return $errors;
    }

    /**
     * Validate age
     */
    public static function validateAge(int $age): bool
    {
        return $age >= 13 && $age <= 120;
    }

    /**
     * Generate slug from string
     */
    public static function generateSlug(string $string): string
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string), '-'));
    }

    /**
     * Format timestamp
     */
    public static function formatTimestamp(string $timestamp): string
    {
        return (new \DateTime($timestamp))->format('Y-m-d H:i:s');
    }

    /**
     * Time ago format
     */
    public static function timeAgo(string $timestamp): string
    {
        $now = new \DateTime();
        $date = new \DateTime($timestamp);
        $interval = $now->diff($date);

        if ($interval->y > 0) return $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
        if ($interval->m > 0) return $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
        if ($interval->d > 0) return $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
        if ($interval->h > 0) return $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
        if ($interval->i > 0) return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
        return 'just now';
    }

    /**
     * Log message to file
     */
    public static function log(string $message, string $level = 'INFO', ?string $file = null): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $logFile = $file ?? __DIR__ . '/../storage/logs/application.log';
        $formattedMessage = "[$timestamp] [$level] $message\n";

        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }

        file_put_contents($logFile, $formattedMessage, FILE_APPEND | LOCK_EX);
    }

    /**
     * Get client IP address
     */
    public static function getClientIp(): string
    {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                return trim($ips[0]);
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Check if request is AJAX
     */
    public static function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * JSON response
     */
    public static function jsonResponse(array $data, int $statusCode = 200): void
    {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }
}
