<?php

declare(strict_types=1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Get current authenticated user from session
 * 
 * @return array{id: int, name: string, email: string, role: string, banned: int}|null
 */
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Check if user is authenticated
 */
function isAuthenticated(): bool
{
    $user = currentUser();
    return $user !== null && (!isset($user['banned']) || !(bool)$user['banned']);
}

/**
 * Check if user has specific role
 */
function hasRole(string $role): bool
{
    $user = currentUser();
    return $user !== null && isset($user['role']) && $user['role'] === $role;
}

/**
 * Check if user is admin
 */
function isAdmin(): bool
{
    return hasRole('admin');
}

/**
 * Require authentication for API endpoint
 * Returns JSON error if not authenticated
 */
function requireAuth(): void
{
    if (!isAuthenticated()) {
        // Ensure sendJson function is available
        if (!function_exists('sendJson')) {
            require_once __DIR__ . '/helpers.php';
        }
        sendJson([
            'error' => 'Unauthorized',
            'message' => 'Authentication required',
        ], 401);
    }
}

/**
 * Require admin role for API endpoint
 * Returns JSON error if not admin
 */
function requireAdmin(): void
{
    requireAuth();
    
    if (!isAdmin()) {
        // Ensure sendJson function is available
        if (!function_exists('sendJson')) {
            require_once __DIR__ . '/helpers.php';
        }
        sendJson([
            'error' => 'Forbidden',
            'message' => 'Admin access required',
        ], 403);
    }
}

