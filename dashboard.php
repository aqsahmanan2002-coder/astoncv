
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

require_login();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function dashboardEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function dashboardDate($value): string
{
    if (empty($value)) {
        return 'Not available';
    }

    try {
        return (new DateTime($value))->format('d M Y');
    } catch (Exception $e) {
        return 'Not available';
    }
}

$user = null;
$cv = null;
$links = [];
$pageError = '';

try {
    $userStatement = $pdo->prepare(
        'SELECT id, full_name, email, created_at
         FROM users
         WHERE id = :user_id
         LIMIT 1'
    );

    $userStatement->execute(['user_id' => $userId]);
    $user = $userStatement->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION = [];
        session_destroy();

        header('Location: login.php');
        exit;
    }

    $cvStatement = $pdo->prepare(
        'SELECT id, education, programming_language, profile,
                created_at, updated_at
         FROM cvs
         WHERE user_id = :user_id
         LIMIT 1'
    );

    $cvStatement->execute(['user_id' => $userId]);
    $cv = $cvStatement->fetch(PDO::FETCH_ASSOC);

    if ($cv) {
        $linksStatement = $pdo->prepare(
            'SELECT link_title, link_url
             FROM cv_links
             WHERE cv_id = :cv_id'
        );

        $linksStatement->execute(['cv_id' => $cv['id']]);
        $links = $linksStatement->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log('Dashboard database error: ' . $e->getMessage());
    $pageError = 'We could not load all your dashboard information. Please try again.';
}

$fullName = $user['full_name'] ?? 'Student';
$firstName = explode(' ', trim($fullName))[0];
$hasCV = !empty($cv);

$initials = '';

foreach (preg_split('/\s+/', trim($fullName)) as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}

$initials = substr($initials ?: 'U', 0, 2);

$joinedDate = dashboardDate($user['created_at'] ?? null);
$updatedDate = dashboardDate($cv['updated_at'] ?? null);
$cvCreatedDate = dashboardDate($cv['created_at'] ?? null);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | AstonCV</title>

    <meta
        name="description"
        content="Manage your AstonCV account and CV profile."
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>
        :root {
            --navy: #14243d;
            --navy-light: #203858;
            --blue: #2864dc;
            --blue-dark: #1e4fb3;
            --teal: #159b91;

            --background: #f4f6fa;
            --white: #ffffff;

            --text: #26364b;
            --muted: #7b8798;
            --border: #e6eaf0;

            --success: #16845d;
            --success-bg: #eaf7f0;

            --shadow: 0 3px 14px rgba(20, 36, 61, 0.045);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', Arial, sans-serif;
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button {
            font: inherit;
        }

        /* =====================================
           HORIZONTAL WEBSITE NAVIGATION
        ===================================== */

        .site-header {
            width: 100%;
            background: var(--white);
            border-bottom: 1px solid var(--border);
            position: relative;
            z-index: 20;
        }

        .header-container {
            max-width: 1450px;
            min-height: 76px;
            margin: 0 auto;
            padding: 0 42px;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .brand-icon {
            width: 39px;
            height: 39px;
            border-radius: 10px;
            background: var(--blue);

            display: grid;
            place-items: center;

            color: white;
            font-size: 20px;
            font-weight: 800;
        }

        .brand-name {
            color: var(--navy);
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.8px;
        }

        .brand-name span {
            color: var(--blue);
        }

        .main-navigation {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 32px;
        }

        .main-navigation a {
            position: relative;
            display: inline-flex;
            align-items: center;

            min-height: 76px;

            color: #566479;
            font-size: 13px;
            font-weight: 600;

            transition: color 0.2s ease;
        }

        .main-navigation a:hover {
            color: var(--blue);
        }

        .main-navigation a.active {
            color: var(--blue);
        }

        .main-navigation a.active::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;

            height: 3px;
            border-radius: 3px 3px 0 0;
            background: var(--blue);
        }

        .logout-form {
            display: inline-flex;
            align-items: center;
        }

        .logout-button {
            border: none;
            background: none;
            cursor: pointer;

            color: #566479;
            font-size: 13px;
            font-weight: 600;

            transition: color 0.2s ease;
        }

        .logout-button:hover {
            color: #d14b4b;
        }

        /* =====================================
           MAIN PAGE
        ===================================== */

        .page-content {
            max-width: 1450px;
            margin: 0 auto;
            padding: 36px 42px 55px;
        }

        /* Welcome banner */

        .welcome-banner {
            position: relative;
            overflow: hidden;

            min-height: 205px;
            border-radius: 13px;

            background: linear-gradient(
                110deg,
                #172d4b 0%,
                #214b78 65%,
                #2864a0 100%
            );

            color: white;

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 35px 40px;
            margin-bottom: 29px;
        }

        .welcome-copy {
            position: relative;
            z-index: 2;
            max-width: 560px;
        }

        .welcome-eyebrow {
            color: #b9d3f6;
            font-size: 10px;
            letter-spacing: 1.8px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 13px;
        }

        .welcome-copy h1 {
            font-size: clamp(25px, 3vw, 34px);
            letter-spacing: -1.1px;
            margin-bottom: 10px;
            line-height: 1.2;
        }

        .welcome-copy p {
            color: #d0ddef;
            font-size: 13px;
            line-height: 1.7;
        }

        .welcome-image {
            width: 250px;
            height: 155px;
            object-fit: cover;
            border-radius: 10px;

            opacity: 0.88;

            border: 3px solid rgba(255,255,255,0.17);

            position: relative;
            z-index: 2;
        }

        .welcome-decoration {
            position: absolute;
            width: 290px;
            height: 290px;

            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 50%;

            right: 190px;
            top: -130px;
        }

        /* =====================================
           SECTION HEADINGS
        ===================================== */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;

            margin: 31px 0 17px;
            gap: 15px;
        }

        .section-heading h2 {
            font-size: 16px;
            letter-spacing: -0.3px;
            color: var(--navy);
        }

        .section-heading p {
            font-size: 11px;
            color: var(--muted);
            margin-top: 5px;
        }

        .section-link {
            color: var(--blue);
            font-size: 11px;
            font-weight: 700;
        }

        /* =====================================
           OVERVIEW CARDS
        ===================================== */

        .overview-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
        }

        .overview-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;

            padding: 21px;
            box-shadow: var(--shadow);
        }

        .overview-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 19px;
        }

        .overview-icon {
            width: 39px;
            height: 39px;
            border-radius: 9px;

            display: grid;
            place-items: center;

            font-size: 18px;
        }

        .icon-blue {
            background: #edf3ff;
            color: #2864dc;
        }

        .icon-teal {
            background: #e9f8f5;
            color: #159b91;
        }

        .icon-purple {
            background: #f3edff;
            color: #7855c9;
        }

        .status-pill {
            background: var(--success-bg);
            color: var(--success);

            border-radius: 20px;
            padding: 5px 9px;

            font-size: 9px;
            font-weight: 700;
        }

        .overview-card h3 {
            font-size: 12px;
            color: var(--muted);
            font-weight: 500;
            margin-bottom: 8px;
        }

        .overview-value {
            color: var(--navy);
            font-size: 17px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .overview-subtext {
            color: var(--muted);
            font-size: 10px;
            margin-top: 8px;
        }

        /* =====================================
           CONTENT PANELS
        ===================================== */

        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(260px, 0.85fr);
            gap: 19px;
            align-items: stretch;
        }

        .panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;

            padding: 23px;
            box-shadow: var(--shadow);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;

            gap: 12px;
            margin-bottom: 21px;
        }

        .panel-header h3 {
            font-size: 14px;
            color: var(--navy);
            margin-bottom: 5px;
        }

        .panel-header p {
            font-size: 10px;
            color: var(--muted);
        }

        .cv-status {
            background: #eaf7f0;
            color: var(--success);

            font-size: 9px;
            font-weight: 700;

            padding: 6px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .cv-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 23px;
        }

        .detail-item label {
            display: block;
            font-size: 10px;
            color: var(--muted);
            margin-bottom: 7px;
        }

        .detail-item strong {
            font-size: 12px;
            color: var(--text);
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .profile-description {
            border-top: 1px solid var(--border);
            padding-top: 17px;
            margin-bottom: 19px;
        }

        .profile-description label {
            display: block;
            color: var(--muted);
            font-size: 10px;
            margin-bottom: 8px;
        }

        .profile-description p {
            color: #58677b;
            font-size: 11px;
            line-height: 1.8;
            overflow-wrap: anywhere;
        }

        .panel-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;

            min-height: 37px;
            padding: 0 15px;

            border-radius: 6px;

            font-size: 10px;
            font-weight: 700;

            transition: 0.2s ease;
        }

        .button-primary {
            background: var(--blue);
            color: white;
        }

        .button-primary:hover {
            background: var(--blue-dark);
        }

        .button-secondary {
            border: 1px solid var(--border);
            color: var(--text);
            background: white;
        }

        .button-secondary:hover {
            background: #f7f9fc;
        }

        /* =====================================
           ACCOUNT INFORMATION
        ===================================== */

        .account-row {
            display: flex;
            align-items: center;
            gap: 12px;

            padding: 13px 0;
            border-bottom: 1px solid #f0f2f6;
        }

        .account-row:last-child {
            border-bottom: none;
        }

        .account-row-icon {
            width: 34px;
            height: 34px;

            background: #f1f5fb;
            color: #50647f;

            border-radius: 8px;

            display: grid;
            place-items: center;

            font-size: 14px;
            flex-shrink: 0;
        }

        .account-row small {
            display: block;
            color: var(--muted);
            font-size: 9px;
            margin-bottom: 4px;
        }

        .account-row strong {
            display: block;
            color: var(--text);
            font-size: 11px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /* =====================================
           CAREER PANEL
        ===================================== */

        .career-panel {
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;

            margin-top: 21px;
            overflow: hidden;

            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;

            box-shadow: var(--shadow);
            min-height: 160px;
        }

        .career-copy {
            padding: 24px;

            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .career-copy h3 {
            font-size: 15px;
            color: var(--navy);
            margin-bottom: 8px;
        }

        .career-copy p {
            font-size: 11px;
            line-height: 1.7;
            color: var(--muted);
            margin-bottom: 15px;
        }

        .career-image {
            width: 100%;
            height: 100%;
            min-height: 160px;
            object-fit: cover;
        }

        /* =====================================
           ERROR AND EMPTY STATES
        ===================================== */

        .error-message {
            background: #fff0f0;
            color: #a32c2c;

            border: 1px solid #f4cccc;
            border-radius: 8px;

            padding: 13px 16px;
            font-size: 12px;

            margin-bottom: 20px;
        }

        .empty-cv {
            padding: 13px 0 4px;
        }

        .empty-cv p {
            font-size: 11px;
            line-height: 1.8;
            color: var(--muted);
            margin-bottom: 17px;
        }

        /* =====================================
           FOOTER
        ===================================== */

        .footer {
            text-align: center;
            color: #929cab;
            font-size: 10px;
            padding: 30px 0 0;
        }

        /* =====================================
           RESPONSIVE DESIGN
        ===================================== */

        @media (max-width: 1050px) {

            .header-container {
                padding: 0 25px;
                gap: 20px;
            }

            .main-navigation {
                gap: 22px;
            }

            .page-content {
                padding: 30px 25px 45px;
            }

            .overview-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 760px) {

            .header-container {
                min-height: auto;
                padding: 17px 20px;

                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .main-navigation {
                width: 100%;
                justify-content: flex-start;
                flex-wrap: wrap;
                gap: 0 23px;
            }

            .main-navigation a {
                min-height: 38px;
                font-size: 12px;
            }

            .main-navigation a.active::after {
                height: 2px;
            }

            .page-content {
                padding: 22px 17px 35px;
            }

            .welcome-banner {
                padding: 27px;
                min-height: 180px;
            }

            .welcome-image {
                width: 135px;
                height: 115px;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .career-panel {
                grid-template-columns: 1fr;
            }

            .career-image {
                height: 170px;
            }
        }

        @media (max-width: 480px) {

            .overview-grid {
                grid-template-columns: 1fr;
            }

            .welcome-image {
                display: none;
            }

            .welcome-banner {
                padding: 25px 22px;
            }

            .welcome-copy h1 {
                font-size: 25px;
            }

            .cv-details {
                grid-template-columns: 1fr;
            }

            .section-heading {
                align-items: flex-start;
            }

            .panel {
                padding: 18px;
            }

            .main-navigation {
                column-gap: 17px;
            }

            .main-navigation a,
            .logout-button {
                font-size: 11px;
            }
        }

    </style>
</head>

<body>

    <!-- =====================================
         HORIZONTAL HEADER
    ====================================== -->

    <header class="site-header">

        <div class="header-container">

            <a href="index.php" class="brand">

                <div class="brand-icon">A</div>

                <div class="brand-name">
                    Aston<span>CV</span>
                </div>

            </a>

            <nav class="main-navigation" aria-label="Main navigation">

                <a href="index.php">
                    Home
                </a>

                <a href="browse.php">
                    Browse CVs
                </a>

                <a href="dashboard.php" class="active" aria-current="page">
                    Dashboard
                </a>

                <form
                    action="logout.php"
                    method="POST"
                    class="logout-form"
                    onsubmit="return confirm('Are you sure you want to log out of AstonCV?');"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo dashboardEscape($_SESSION['csrf_token']); ?>"
                    >

                    <button type="submit" class="logout-button">
                        Log out
                    </button>

                </form>

            </nav>

        </div>

    </header>


    <!-- =====================================
         DASHBOARD CONTENT
    ====================================== -->

    <main class="page-content">

        <?php if ($pageError !== ''): ?>

            <div class="error-message">
                <?php echo dashboardEscape($pageError); ?>
            </div>

        <?php endif; ?>


        <!-- Welcome banner -->

        <section class="welcome-banner">

            <div class="welcome-copy">

                <div class="welcome-eyebrow">
                    Your personal workspace
                </div>

                <h1>
                    Welcome back, <?php echo dashboardEscape($firstName); ?>.
                </h1>

                <p>
                    Manage your professional profile, keep your CV up to date
                    and explore opportunities through AstonCV.
                </p>

            </div>

            <img
                class="welcome-image"
                src="https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=650&q=85"
                alt="Professionals collaborating in a modern workplace"
            >

            <div class="welcome-decoration"></div>

        </section>


        <!-- Account overview -->

        <div class="section-heading">

            <div>
                <h2>Account overview</h2>
                <p>A summary of your AstonCV account.</p>
            </div>

        </div>


        <section class="overview-grid">

            <article class="overview-card">

                <div class="overview-top">

                    <div class="overview-icon icon-blue">
                        ♙
                    </div>

                    <span class="status-pill">
                        Active account
                    </span>

                </div>

                <h3>Account holder</h3>

                <div class="overview-value">
                    <?php echo dashboardEscape($fullName); ?>
                </div>

                <div class="overview-subtext">
                    Your registered name
                </div>

            </article>


            <article class="overview-card">

                <div class="overview-top">

                    <div class="overview-icon icon-teal">
                        ▤
                    </div>

                    <span class="status-pill">
                        <?php echo $hasCV ? 'Available' : 'Not created'; ?>
                    </span>

                </div>

                <h3>CV profile</h3>

                <div class="overview-value">
                    <?php echo $hasCV ? 'Created' : 'Not yet created'; ?>
                </div>

                <div class="overview-subtext">
                    <?php
                    echo $hasCV
                        ? 'Your CV is saved to your account.'
                        : 'Create your profile to get started.';
                    ?>
                </div>

            </article>


            <article class="overview-card">

                <div class="overview-top">

                    <div class="overview-icon icon-purple">
                        ◷
                    </div>

                </div>

                <h3>Member since</h3>

                <div class="overview-value">
                    <?php echo dashboardEscape($joinedDate); ?>
                </div>

                <div class="overview-subtext">
                    Your AstonCV registration date
                </div>

            </article>

        </section>


        <!-- CV and account information -->

        <div class="section-heading">

            <div>
                <h2>Your dashboard</h2>
                <p>Manage your personal information and CV profile.</p>
            </div>

        </div>


        <section class="content-grid">


            <!-- My CV panel -->

            <article class="panel">

                <div class="panel-header">

                    <div>
                        <h3>My CV profile</h3>
                        <p>Your professional information and qualifications.</p>
                    </div>

                    <?php if ($hasCV): ?>

                        <span class="cv-status">
                            Profile created
                        </span>

                    <?php endif; ?>

                </div>


                <?php if ($hasCV): ?>

                    <div class="cv-details">

                        <div class="detail-item">

                            <label>Education</label>

                            <strong>
                                <?php echo dashboardEscape($cv['education']); ?>
                            </strong>

                        </div>


                        <div class="detail-item">

                            <label>Key skill / programming language</label>

                            <strong>
                                <?php echo dashboardEscape($cv['programming_language']); ?>
                            </strong>

                        </div>


                        <div class="detail-item">

                            <label>Date created</label>

                            <strong>
                                <?php echo dashboardEscape($cvCreatedDate); ?>
                            </strong>

                        </div>


                        <div class="detail-item">

                            <label>Last updated</label>

                            <strong>
                                <?php echo dashboardEscape($updatedDate); ?>
                            </strong>

                        </div>

                    </div>


                    <div class="profile-description">

                        <label>Personal profile</label>

                        <p>
                            <?php

                            $profileText = $cv['profile'] ?? '';

                            echo dashboardEscape(
                                mb_strlen($profileText) > 240
                                    ? mb_substr($profileText, 0, 240) . '...'
                                    : $profileText
                            );

                            ?>
                        </p>

                    </div>


                    <div class="panel-actions">

                        <a
                            href="view_cv.php?id=<?php echo (int) $cv['id']; ?>"
                            class="button button-primary"
                        >
                            View my CV
                        </a>

                        <a
                            href="edit_cv.php"
                            class="button button-secondary"
                        >
                            Edit CV
                        </a>

                    </div>


                <?php else: ?>


                    <div class="empty-cv">

                        <p>
                            You haven't created a CV profile yet. Add your
                            education, skills and professional summary to
                            build your profile on AstonCV.
                        </p>

                        <div class="panel-actions">

                            <a
                                href="add_cv.php"
                                class="button button-primary"
                            >
                                Create my CV
                            </a>

                        </div>

                    </div>


                <?php endif; ?>

            </article>


            <!-- Account information panel -->

            <article class="panel">

                <div class="panel-header">

                    <div>
                        <h3>Account information</h3>
                        <p>Your registered account details.</p>
                    </div>

                </div>


                <div class="account-row">

                    <div class="account-row-icon">
                        ♙
                    </div>

                    <div>
                        <small>Full name</small>

                        <strong>
                            <?php echo dashboardEscape($fullName); ?>
                        </strong>
                    </div>

                </div>


                <div class="account-row">

                    <div class="account-row-icon">
                        ✉
                    </div>

                    <div>
                        <small>Email address</small>

                        <strong>
                            <?php echo dashboardEscape($user['email'] ?? ''); ?>
                        </strong>
                    </div>

                </div>


                <div class="account-row">

                    <div class="account-row-icon">
                        ▦
                    </div>

                    <div>
                        <small>Account type</small>

                        <strong>
                            Registered member
                        </strong>
                    </div>

                </div>


                <div class="account-row">

                    <div class="account-row-icon">
                        ◷
                    </div>

                    <div>
                        <small>Registration date</small>

                        <strong>
                            <?php echo dashboardEscape($joinedDate); ?>
                        </strong>
                    </div>

                </div>

            </article>

        </section>


        <!-- Browse CVs promotional panel -->

        <section class="career-panel">

            <div class="career-copy">

                <h3>Discover professional profiles</h3>

                <p>
                    Explore CV profiles, review different career backgrounds
                    and discover the range of skills represented on AstonCV.
                </p>

                <div>

                    <a
                        href="browse.php"
                        class="button button-primary"
                    >
                        Browse CV profiles
                    </a>

                </div>

            </div>


            <img
                class="career-image"
                src="https://images.unsplash.com/photo-1524758631624-e2822e304c36?auto=format&fit=crop&w=1000&q=85"
                alt="Bright contemporary professional workspace"
            >

        </section>


        <!-- Footer -->

        <footer class="footer">

            © <?php echo date('Y'); ?> AstonCV. All rights reserved.

        </footer>

    </main>

</body>
</html>
