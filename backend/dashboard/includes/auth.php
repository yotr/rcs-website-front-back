<?php

declare(strict_types=1);

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isAuthenticated(): bool
{
    return currentUser() !== null;
}

function requireLogin(): void
{
    if (isAuthenticated()) {
        return;
    }

    setFlash('warning', 'Please sign in to continue.');
    header('Location: /backend/dashboard/login.php');
    exit;
}

function requireGuest(): void
{
    if (!isAuthenticated()) {
        return;
    }

    header('Location: /backend/dashboard/index.php');
    exit;
}

function attemptLogin(string $email, string $password): bool
{
    $db = Database::connection();

    $statement = $db->prepare('SELECT id, name, email, password, role, banned, is_staff, teacher_id, title FROM users WHERE email = :email LIMIT 1');
    $statement->bindValue(':email', $email);
    $statement->execute();

    /** @var array{password:string, banned:int, role:string, id:int, name:string, email:string, is_staff?:int, teacher_id?:int|null, title?:string|null}|false $user */
    $user = $statement->fetch();

    if (!$user) {
        return false;
    }

    if ((bool)$user['banned']) {
        setFlash('danger', 'Your account has been banned. Please contact an administrator.');
        return false;
    }

    if (!password_verify($password, $user['password'])) {
        return false;
    }

    unset($user['password']);
    $_SESSION['user'] = $user;

    return true;
}

function logout(): void
{
    unset($_SESSION['user']);
    session_destroy();
}

/**
 * Check if current user has the required role
 */
function hasRole(string $role): bool
{
    $user = currentUser();
    return $user && $user['role'] === $role;
}

/**
 * Check if current user has any of the required roles
 */
function hasAnyRole(array $roles): bool
{
    $user = currentUser();
    return $user && in_array($user['role'], $roles, true);
}

/**
 * Require specific role to access a page
 */
function requireRole(string $role): void
{
    requireLogin();
    
    if (!hasRole($role)) {
        setFlash('error', 'Access denied. Insufficient permissions.');
        header('Location: /backend/dashboard/index.php');
        exit;
    }
}

/**
 * Require any of the specified roles to access a page
 */
function requireAnyRole(array $roles): void
{
    requireLogin();
    
    if (!hasAnyRole($roles)) {
        setFlash('error', 'Access denied. Insufficient permissions.');
        header('Location: /backend/dashboard/index.php');
        exit;
    }
}

/**
 * Check if user is admin
 */
function isAdmin(): bool
{
    return hasRole('admin');
}

/**
 * Check if user is editor or admin
 */
function isEditor(): bool
{
    return hasAnyRole(['admin', 'editor']);
}

/**
 * Check if user can manage users
 */
function canManageUsers(): bool
{
    return hasRole('admin');
}

/**
 * Check if user can manage gallery
 */
function canManageGallery(): bool
{
    return hasAnyRole(['admin', 'editor']);
}
