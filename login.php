
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

// Redirect users who are already logged in.
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Initialise page variables.
$errors = [];
$email = '';

// Safely escape output.
function escapeLogin($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Process the login form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify the CSRF token.
    if (!verify_csrf_token()) {
        $errors[] = 'Your form session has expired. Please refresh the page and try again.';
    }

    // Retrieve and validate the email address.
    $submittedEmail = $_POST['email'] ?? '';

    if (!is_string($submittedEmail)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $email = trim($submittedEmail);

        if (
            $email === '' ||
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $errors[] = 'Please enter a valid email address.';
        }
    }

    // Retrieve and validate the password.
    $password = $_POST['password'] ?? '';

    if (!is_string($password) || $password === '') {
        $errors[] = 'Please enter your password.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'The email address or password is incorrect.';
    }

    // Authenticate the user if validation succeeds.
    if (empty($errors)) {

        try {

            // Retrieve the account using a prepared statement.
            $stmt = $pdo->prepare("
                SELECT id, full_name, email, password
                FROM users
                WHERE email = :email
                LIMIT 1
            ");

            $stmt->execute([
                'email' => $email
            ]);

            $user = $stmt->fetch();

            // Verify the password against the stored password hash.
            if (
                $user &&
                password_verify($password, $user['password'])
            ) {

                // Generate a new session ID after successful login.
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException(
                        'Unable to regenerate the session ID.'
                    );
                }

                // Store authenticated user information.
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['full_name'];

                // Generate a new CSRF token.
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Redirect to the user's dashboard.
                header('Location: dashboard.php');
                exit;

            } else {

                // Use a generic message to avoid revealing account details.
                $errors[] = 'The email address or password is incorrect.';

            }

        } catch (PDOException $e) {

            // Record technical details privately.
            error_log('Login database error: ' . $e->getMessage());

            // Display a safe message to the visitor.
            $errors[] = 'We could not process your login. Please try again later.';

        } catch (RuntimeException $e) {

            error_log('Login session error: ' . $e->getMessage());

            $errors[] = 'We could not complete your login. Please try again.';

        } catch (Throwable $e) {

            error_log('Unexpected login error: ' . $e->getMessage());

            $errors[] = 'An unexpected error occurred. Please try again later.';

        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | AstonCV</title>

    <meta
        name="description"
        content="Log in to your AstonCV account to manage your CV profile."
    >

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<header class="site-header">

    <div class="container nav-container">

        <a href="index.php" class="logo">
            Aston<span>CV</span>
        </a>

        <nav class="main-nav" aria-label="Main navigation">

            <a href="index.php">
                Home
            </a>

            <a href="browse.php">
                Browse CVs
            </a>

            <a href="register.php">
                Register
            </a>

            <a
                href="login.php"
                class="active"
                aria-current="page"
            >
                Login
            </a>

        </nav>

    </div>

</header>

<main>

    <section class="form-container">

        <h1>Welcome back</h1>

        <p style="color: var(--muted); margin-top: 8px;">
            Log in to manage your professional AstonCV profile.
        </p>

        <?php if (
            isset($_GET['registered']) &&
            $_GET['registered'] === '1'
        ): ?>

            <div
                role="status"
                style="
                    background: #e0faf5;
                    color: #087e70;
                    padding: 14px;
                    border-radius: 8px;
                    margin-top: 20px;
                "
            >
                Your account has been created successfully.
                You can now log in.
            </div>

        <?php endif; ?>

        <?php if (!empty($errors)): ?>

            <div
                role="alert"
                style="
                    background: #fff0f0;
                    border: 1px solid #f5b5b5;
                    color: #a32121;
                    padding: 15px;
                    border-radius: 8px;
                    margin-top: 20px;
                "
            >

                <strong>Unable to log in:</strong>

                <ul style="padding-left: 20px; margin-top: 8px;">

                    <?php foreach ($errors as $error): ?>

                        <li>
                            <?= escapeLogin($error) ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <form action="login.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeLogin($_SESSION['csrf_token']) ?>"
            >

            <div class="form-group">

                <label for="email">
                    Email address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= escapeLogin($email) ?>"
                    maxlength="150"
                    autocomplete="email"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <div class="form-group">

                <button
                    type="submit"
                    class="btn btn-primary"
                    style="width: 100%;"
                >
                    Log In
                </button>

            </div>

        </form>

        <p style="
            text-align: center;
            margin-top: 22px;
            color: var(--muted);
        ">

            Don't have an account?

            <a
                href="register.php"
                style="color: var(--blue); font-weight: 700;"
            >
                Register here
            </a>

        </p>

    </section>

</main>

<footer class="site-footer">

    <div class="container">

        <p>
            &copy; <?= date('Y') ?> AstonCV. All rights reserved.
        </p>

        <p>
            A programmer CV database platform.
        </p>

    </div>

</footer>

</body>

</html>
