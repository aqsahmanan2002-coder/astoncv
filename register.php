
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

// Redirect users who are already logged in.
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$currentPage = basename($_SERVER['PHP_SELF']);

$errors = [];
$full_name = '';
$email = '';

// Safely calculate character length.
function registerLength(string $value): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
}

// Safely escape output.
function escapeRegister($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Process registration form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !isset($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $errors[] = 'Your form session has expired. Please refresh the page and try again.';
    }

    // Retrieve and validate submitted values.
    $submittedName = $_POST['full_name'] ?? '';
    $submittedEmail = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Check that text fields contain strings.
    if (!is_string($submittedName)) {
        $errors[] = 'Please enter a valid full name.';
        $submittedName = '';
    }

    if (!is_string($submittedEmail)) {
        $errors[] = 'Please enter a valid email address.';
        $submittedEmail = '';
    }

    if (!is_string($password)) {
        $errors[] = 'Please enter a valid password.';
        $password = '';
    }

    if (!is_string($confirmPassword)) {
        $errors[] = 'Please confirm your password.';
        $confirmPassword = '';
    }

    $full_name = trim($submittedName);
    $email = trim($submittedEmail);

    // Validate full name.
    if ($full_name === '') {
        $errors[] = 'Please enter your full name.';
    } elseif (registerLength($full_name) > 100) {
        $errors[] = 'Your full name must not exceed 100 characters.';
    }

    // Validate email address.
    if ($email === '') {
        $errors[] = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (registerLength($email) > 150) {
        $errors[] = 'Your email address must not exceed 150 characters.';
    }

    // Validate password.
    // The 72-byte limit supports bcrypt, which is used by PASSWORD_DEFAULT
    // in the current PHP environment.
    if (strlen($password) < 12) {
        $errors[] = 'Your password must contain at least 12 characters.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Your password is too long. Please use a password of no more than 72 bytes.';
    }

    // Validate password confirmation.
    if ($password !== $confirmPassword) {
        $errors[] = 'Your passwords do not match.';
    }

    // Check for an existing email and create the account.
    if (empty($errors)) {

        try {

            // Check whether the email address is already registered.
            $checkStmt = $pdo->prepare(
                'SELECT id FROM users WHERE email = :email LIMIT 1'
            );

            $checkStmt->execute([
                'email' => $email
            ]);

            if ($checkStmt->fetch()) {

                $errors[] = 'An account with this email address already exists.';

            } else {

                // Hash the password before storing it.
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($hashedPassword === false) {
                    throw new RuntimeException('Password hashing failed.');
                }

                // Insert the new user using a prepared statement.
                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, password)
                     VALUES (:full_name, :email, :password)'
                );

                $insertStmt->execute([
                    'full_name' => $full_name,
                    'email' => $email,
                    'password' => $hashedPassword
                ]);

                // Rotate the CSRF token after successful registration.
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Redirect to login after successful registration.
                header('Location: login.php?registered=1');
                exit;
            }

        } catch (PDOException $e) {

            // Log technical details without exposing them to visitors.
            error_log('Registration database error: ' . $e->getMessage());

            // Handle a duplicate email caused by a simultaneous registration.
            if (
                isset($e->errorInfo[1]) &&
                (int) $e->errorInfo[1] === 1062
            ) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                $errors[] = 'We could not complete your registration. Please try again.';
            }

        } catch (Throwable $e) {

            error_log('Registration error: ' . $e->getMessage());

            $errors[] = 'We could not complete your registration. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create an Account | AstonCV</title>

    <meta
        name="description"
        content="Register for AstonCV and create your CV profile."
    >

    <link rel="stylesheet" href="css/style.css">

    <style>
        .site-header .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
        }

        .main-nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 8px;
        }

        .main-nav a {
            display: inline-block;
            padding: 10px 16px;
            border: 2px solid transparent;
            border-radius: 8px;
            background: transparent;
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .main-nav a:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .main-nav a.active {
            background: #ffffff;
            border-color: #ffffff;
            color: #172554;
            font-weight: 700;
        }

        .registration-section {
            padding: 65px 20px 80px;
        }

        .registration-container {
            width: 100%;
            max-width: 540px;
            margin: 0 auto;
        }

        .registration-heading {
            margin-bottom: 28px;
        }

        .registration-heading .eyebrow {
            margin-bottom: 12px;
        }

        .registration-heading h1 {
            margin-bottom: 12px;
        }

        .registration-heading p {
            color: var(--muted);
            line-height: 1.7;
        }

        .registration-card {
            padding: 35px;
            background: #ffffff;
            border: 1px solid #e5eaf2;
            border-radius: 16px;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.07);
        }

        .registration-card .form-group {
            margin-bottom: 21px;
        }

        .registration-card label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .registration-card input {
            width: 100%;
        }

        .registration-help {
            display: block;
            margin-top: 8px;
            color: var(--muted);
            font-size: 0.88rem;
        }

        .registration-submit {
            width: 100%;
            margin-top: 5px;
        }

        .registration-login {
            margin-top: 24px;
            text-align: center;
            color: var(--muted);
        }

        .registration-login a {
            color: var(--blue);
            font-weight: 700;
            text-decoration: none;
        }

        .registration-login a:hover {
            text-decoration: underline;
        }

        .registration-errors {
            margin-bottom: 24px;
            padding: 16px 18px;
            border: 1px solid #f5b5b5;
            border-radius: 9px;
            background: #fff0f0;
            color: #a32121;
        }

        .registration-errors ul {
            padding-left: 20px;
            margin-top: 9px;
        }

        .registration-errors li {
            margin-bottom: 5px;
        }

        .main-nav .nav-logout {
            padding: 10px 16px;
            border: 2px solid transparent;
            border-radius: 8px;
            background: transparent;
            color: #ffffff;
            font: inherit;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .main-nav .nav-logout:hover {
            background: #ffffff;
            color: #172554;
        }

        @media (max-width: 760px) {
            .site-header .nav-container {
                flex-direction: column;
                align-items: flex-start;
            }

            .main-nav {
                justify-content: flex-start;
                width: 100%;
            }

            .registration-section {
                padding-top: 45px;
            }

            .registration-card {
                padding: 24px;
            }
        }
    </style>
</head>

<body>

<header class="site-header">
    <div class="container nav-container">

        <a href="index.php" class="logo">
            Aston<span>CV</span>
        </a>

        <nav class="main-nav" aria-label="Main navigation">

            <a href="index.php">Home</a>

            <a href="browse.php">Browse CVs</a>

            <a
                href="register.php"
                class="active"
                aria-current="page"
            >
                Register
            </a>

            <a href="login.php">Login</a>

        </nav>
    </div>
</header>

<main>
    <section class="registration-section">

        <div class="registration-container">

            <div class="registration-heading">

                <p class="eyebrow">JOIN ASTONCV</p>

                <h1>Create your account</h1>

                <p>
                    Register to create and manage your professional
                    CV profile.
                </p>

            </div>

            <div class="registration-card">

                <?php if (!empty($errors)): ?>

                    <div class="registration-errors" role="alert">

                        <strong>Please correct the following:</strong>

                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= escapeRegister($error) ?></li>
                            <?php endforeach; ?>
                        </ul>

                    </div>

                <?php endif; ?>

                <form action="register.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escapeRegister($_SESSION['csrf_token']) ?>"
                    >

                    <div class="form-group">

                        <label for="full_name">Full name</label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            value="<?= escapeRegister($full_name) ?>"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="email">Email address</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= escapeRegister($email) ?>"
                            maxlength="150"
                            autocomplete="email"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="password">Create password</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="12"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >

                        <small class="registration-help">
                            Your password must contain at least 12 characters.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="confirm_password">Confirm password</label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            minlength="12"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >

                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary registration-submit"
                    >
                        Create Account
                    </button>

                </form>

                <p class="registration-login">
                    Already registered?
                    <a href="login.php">Log in here</a>
                </p>

            </div>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="container">

        <p>
            &copy; <?= date('Y') ?> AstonCV. All rights reserved.
        </p>

        <p>A CV database platform.</p>

    </div>
</footer>

</body>
</html>
