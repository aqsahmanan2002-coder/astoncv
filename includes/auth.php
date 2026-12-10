
<?php

/*
|--------------------------------------------------------------------------
| AstonCV - Authentication and Session Security
|--------------------------------------------------------------------------
| Security features:
| 1. Cookie-only sessions
| 2. Strict session mode
| 3. HTTP-only session cookies
| 4. Secure cookies when HTTPS is enabled
| 5. SameSite cookie protection
| 6. CSRF token generation and validation
| 7. Login authentication
|--------------------------------------------------------------------------
*/

// Configure session security before starting the session.
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_trans_sid', '0');

// Detect HTTPS.
$isSecure = (
    isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
);

// Configure session cookie settings.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $isSecure,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Start the session if it has not already started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create a CSRF token for the current session.
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    strlen($_SESSION['csrf_token']) !== 64
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


/*
|--------------------------------------------------------------------------
| CSRF Token Verification
|--------------------------------------------------------------------------
*/

if (!function_exists('verify_csrf_token')) {

    function verify_csrf_token(): bool
    {
        if (
            !isset($_POST['csrf_token']) ||
            !isset($_SESSION['csrf_token'])
        ) {
            return false;
        }

        if (
            !is_string($_POST['csrf_token']) ||
            !is_string($_SESSION['csrf_token'])
        ) {
            return false;
        }

        if (
            strlen($_POST['csrf_token']) !== 64 ||
            strlen($_SESSION['csrf_token']) !== 64
        ) {
            return false;
        }

        return hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        );
    }

}


/*
|--------------------------------------------------------------------------
| Login Authentication
|--------------------------------------------------------------------------
*/

if (!function_exists('require_login')) {

    function require_login(): void
    {
        $userId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1
                ]
            ]
        );

        if ($userId === false) {

            header('Location: login.php');
            exit;
        }

        // Store the validated integer in the session.
        $_SESSION['user_id'] = $userId;
    }

}

?>
