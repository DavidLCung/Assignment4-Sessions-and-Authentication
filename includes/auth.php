<?php

/*
 * This file is included by pages that need session/authentication behavior.
 *
 * IMPORTANT:
 * session_start() must happen BEFORE any HTML is sent to the browser.
 * PHP uses the session cookie to reconnect this request with server-side
 * session data from an earlier request.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/*
 * Return the currently authenticated user stored in the session.
 *
 * We store only the information the application needs. We DO NOT store
 * the user's password or password hash in the session.
 */
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ];
}
    // Example structure AFTER you implement it:
    // $_SESSION['user'] = [
    //     'id' => ...,
    //     'name' => ...,
    //     'email' => ...,
    //     'role' => ...
    // ];

function requireLogin(): void
{
    if (!isLoggedIn()) {
        if (isset($_SERVER['REQUEST_URI'])) {
            $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
        } else {
            $_SESSION['intended_url'] = 'index.php';
        }
        header('Location: login.php');
        exit;
    }
}

function requireRole(string $requiredRole): void
{
    requireLogin();
    $u = currentUser();
    if ($u == null || $u['role'] != $requiredRole) {
        http_response_code(403);
        exit('You dont have permission to access this page.');
    }
}

function setFlash(string $message): void
{
    $_SESSION['flash_msg'] = $message;
}
function getFlash(): ?string
{
   if (isset($_SESSION['flash_msg'])) {
        $temp = $_SESSION['flash_msg'];
        unset($_SESSION['flash_msg']);
        return $temp;
    } else {
    return null;
    }
}
function logoutUser(): void
{
  $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookieInfo = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 3600,
            $cookieInfo['path'],
            $cookieInfo['domain'],
            $cookieInfo['secure'],
            $cookieInfo['httponly']
        );
    }
    session_destroy();
}
