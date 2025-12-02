<?php

namespace Chatopia\Controllers;

use Chatopia\Models\User;
use Chatopia\Helper;

/**
 * Authentication Controller
 * Handles user authentication and registration
 */
class AuthController
{
    /**
     * Handle anonymous login
     */
    public static function anonymousLogin(array $data): array
    {
        $username = trim($data['username'] ?? '');
        $age = (int)($data['age'] ?? 0);

        // Validate input
        if (empty($username) || strlen($username) < 3 || strlen($username) > 50) {
            return ['success' => false, 'message' => 'Username must be between 3 and 50 characters'];
        }

        if (!Helper::validateAge($age)) {
            return ['success' => false, 'message' => 'Please enter a valid age (13-120)'];
        }

        // Create session
        session_start();
        session_regenerate_id(true);

        $_SESSION['username'] = Helper::sanitize($username);
        $_SESSION['age'] = $age;
        $_SESSION['is_registered'] = false;
        $_SESSION['login_time'] = time();

        Helper::log("Anonymous user logged in: $username");

        return ['success' => true, 'message' => 'Logged in successfully'];
    }

    /**
     * Handle user registration
     */
    public static function register(array $data): array
    {
        $email = trim($data['email'] ?? '');
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';
        $passwordConfirm = $data['password_confirm'] ?? '';
        $age = (int)($data['age'] ?? 0);

        // Validate email
        if (!Helper::validateEmail($email)) {
            return ['success' => false, 'message' => 'Please enter a valid email address'];
        }

        // Validate username
        if (empty($username) || strlen($username) < 3 || strlen($username) > 50) {
            return ['success' => false, 'message' => 'Username must be between 3 and 50 characters'];
        }

        // Check password match
        if ($password !== $passwordConfirm) {
            return ['success' => false, 'message' => 'Passwords do not match'];
        }

        // Validate password strength
        $passwordErrors = Helper::validatePasswordStrength($password);
        if (!empty($passwordErrors)) {
            return ['success' => false, 'message' => implode(', ', $passwordErrors)];
        }

        // Validate age
        if (!Helper::validateAge($age)) {
            return ['success' => false, 'message' => 'Please enter a valid age (13-120)'];
        }

        // Register user
        $user = User::register($email, $username, $password, $age);

        if (!$user) {
            return ['success' => false, 'message' => 'Email already registered or registration failed'];
        }

        Helper::log("New user registered: {$user->getUsername()} ({$email})");

        return ['success' => true, 'message' => 'Registration successful, please log in'];
    }

    /**
     * Handle user login
     */
    public static function login(array $data): array
    {
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        // Validate input
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password required'];
        }

        // Authenticate user
        $user = User::authenticate($email, $password);

        if (!$user) {
            Helper::log("Failed login attempt for: $email");
            return ['success' => false, 'message' => 'Invalid credentials or account banned'];
        }

        // Create session
        session_start();
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['email'] = $user->getEmail();
        $_SESSION['is_registered'] = true;
        $_SESSION['is_admin'] = $user->isAdmin();
        $_SESSION['login_time'] = time();

        $user->updateLastActive();
        Helper::log("User logged in: {$user->getUsername()}");

        return ['success' => true, 'message' => 'Logged in successfully'];
    }

    /**
     * Handle logout
     */
    public static function logout(): array
    {
        session_start();
        
        $username = $_SESSION['username'] ?? 'Unknown';
        
        session_destroy();
        
        Helper::log("User logged out: $username");

        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    /**
     * Check if user is logged in
     */
    public static function isLoggedIn(): bool
    {
        session_start();
        return isset($_SESSION['username']);
    }

    /**
     * Check if user is admin
     */
    public static function isAdmin(): bool
    {
        session_start();
        return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
    }

    /**
     * Require login
     */
    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: /login');
            exit;
        }
    }

    /**
     * Require admin
     */
    public static function requireAdmin(): void
    {
        if (!self::isAdmin()) {
            header('HTTP/1.1 403 Forbidden');
            exit('Access denied');
        }
    }

    /**
     * Get current user session data
     */
    public static function getCurrentUser(): ?array
    {
        session_start();
        
        if (!self::isLoggedIn()) {
            return null;
        }

        return [
            'user_id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email'] ?? null,
            'is_registered' => $_SESSION['is_registered'] ?? false,
            'is_admin' => $_SESSION['is_admin'] ?? false,
        ];
    }
}
