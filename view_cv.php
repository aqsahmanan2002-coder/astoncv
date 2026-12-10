
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// --------------------------------------------------
// SAFE OUTPUT FUNCTION
// --------------------------------------------------

function astoncv_escape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// --------------------------------------------------
// VALIDATE CV ID
// --------------------------------------------------

$cv_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$cv_id || $cv_id < 1) {
    http_response_code(400);
    exit('Invalid CV profile requested.');
}

// --------------------------------------------------
// CHECK LOGIN STATUS AND OWNERSHIP
// --------------------------------------------------

$isLoggedIn = !empty($_SESSION['user_id']);

// --------------------------------------------------
// RETRIEVE CV AND OWNER INFORMATION
// ALL CVS ARE AVAILABLE FOR PUBLIC VIEWING
// --------------------------------------------------

$sql = "
    SELECT
        cvs.id,
        cvs.user_id,
        users.full_name,
        cvs.education,
        cvs.programming_language,
        cvs.profile,
        cvs.created_at,
        cvs.updated_at
    FROM cvs
    INNER JOIN users ON cvs.user_id = users.id
    WHERE cvs.id = :cv_id
    LIMIT 1
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':cv_id' => $cv_id
]);

$cv = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cv) {
    http_response_code(404);
    exit('The requested CV profile could not be found.');
}

// --------------------------------------------------
// CHECK CV OWNERSHIP
// ONLY THE OWNER CAN EDIT THE CV
// --------------------------------------------------

$isOwner = $isLoggedIn
    && isset($_SESSION['user_id'])
    && (int) $_SESSION['user_id'] === (int) $cv['user_id'];

// --------------------------------------------------
// RETRIEVE PROFESSIONAL LINKS
// --------------------------------------------------

$link_stmt = $pdo->prepare("
    SELECT
        link_title,
        link_url
    FROM cv_links
    WHERE cv_id = :cv_id
    ORDER BY id ASC
");

$link_stmt->execute([
    ':cv_id' => $cv_id
]);

$links = $link_stmt->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------
// PREPARE DISPLAY INFORMATION
// --------------------------------------------------

$fullName = trim((string) ($cv['full_name'] ?? ''));

if ($fullName === '') {
    $fullName = 'Candidate';
}

$nameInitial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($fullName, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($fullName, 0, 1));

$profileText = trim((string) ($cv['profile'] ?? ''));
$educationText = trim((string) ($cv['education'] ?? ''));
$languageText = trim((string) ($cv['programming_language'] ?? ''));

// --------------------------------------------------
// VALIDATE PROFESSIONAL LINKS
// --------------------------------------------------

$validLinks = [];

foreach ($links as $link) {

    $url = trim((string) ($link['link_url'] ?? ''));

    $safeUrl = filter_var($url, FILTER_VALIDATE_URL);

    $scheme = strtolower(
        (string) parse_url($url, PHP_URL_SCHEME)
    );

    if (
        $safeUrl &&
        in_array($scheme, ['http', 'https'], true)
    ) {
        $validLinks[] = $link;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="View <?= astoncv_escape($fullName) ?>'s professional CV profile on AstonCV."
    >

    <title><?= astoncv_escape($fullName) ?> | AstonCV</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        body {
            background: #f6f8fb;
            color: #202b3c;
        }

        .site-header {
            background: #ffffff;
            border-bottom: 1px solid #e8edf3;
            position: relative;
            z-index: 5;
        }

        .site-header .nav-container {
            min-height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .logo {
            color: #172b49;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
            text-decoration: none;
        }

        .logo span {
            color: #315fa7;
        }

        .main-nav {
            display: flex;
            align-items: center;
            gap: 27px;
        }

        .main-nav > a {
            color: #52647b;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s;
        }

        .main-nav > a:hover {
            color: #2458a6;
        }

        .main-nav form {
            margin: 0;
        }

        .nav-logout {
            border: 1px solid #dce3ed;
            border-radius: 6px;
            background: #ffffff;
            color: #334963;
            padding: 9px 14px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 650;
            cursor: pointer;
        }

        .nav-logout:hover {
            background: #f5f7fa;
        }

        .profile-page {
            min-height: calc(100vh - 150px);
            padding: 36px 0 75px;
        }

        .profile-container {
            width: min(1040px, calc(100% - 40px));
            margin: 0 auto;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 25px;
            color: #8792a1;
            font-size: 12px;
        }

        .breadcrumb a {
            color: #52647b;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            color: #2458a6;
        }

        .profile-heading {
            margin-bottom: 27px;
        }

        .profile-eyebrow {
            color: #315fa7;
            font-size: 11px;
            font-weight: 750;
            letter-spacing: 1.5px;
            margin-bottom: 10px;
        }

        .profile-heading h1 {
            color: #172b49;
            font-size: clamp(30px, 4vw, 38px);
            font-weight: 750;
            letter-spacing: -1.1px;
            line-height: 1.2;
            margin: 0 0 11px;
            overflow-wrap: anywhere;
        }

        .profile-heading p {
            color: #69778a;
            font-size: 14px;
            line-height: 1.7;
            margin: 0;
        }

        .profile-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 21px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #52647b;
            font-size: 13px;
            font-weight: 650;
            text-decoration: none;
        }

        .back-link:hover {
            color: #2458a6;
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .action-buttons a,
        .action-buttons button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 39px;
            padding: 0 15px;
            border: 1px solid #dce3ed;
            border-radius: 7px;
            background: #ffffff;
            color: #45566c;
            font-family: inherit;
            font-size: 12px;
            font-weight: 650;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .action-buttons a:hover,
        .action-buttons button:hover {
            background: #f3f6fb;
            border-color: #b9c8dc;
        }

        .action-buttons .primary-action {
            background: #244f91;
            border-color: #244f91;
            color: #ffffff;
        }

        .action-buttons .primary-action:hover {
            background: #193e77;
        }

        .cv-document {
            background: #ffffff;
            border: 1px solid #e3e8ef;
            border-radius: 11px;
            overflow: hidden;
            box-shadow: 0 3px 14px rgba(25, 42, 70, 0.035);
        }

        .cv-document-header {
            padding: 34px 39px;
            border-bottom: 1px solid #edf0f4;
            background: #ffffff;
        }

        .cv-document-brand {
            color: #315fa7;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.6px;
            margin-bottom: 23px;
        }

        .cv-identity {
            display: flex;
            align-items: center;
            gap: 19px;
        }

        .cv-avatar {
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border-radius: 12px;
            background: #edf3fc;
            color: #315fa7;
            font-size: 27px;
            font-weight: 750;
        }

        .cv-identity h2 {
            color: #172b49;
            font-size: 25px;
            font-weight: 750;
            letter-spacing: -0.5px;
            line-height: 1.3;
            margin: 0 0 6px;
            overflow-wrap: anywhere;
        }

        .cv-identity p {
            color: #8792a1;
            font-size: 12px;
            margin: 0;
        }

        .visibility-row {
            margin-top: 23px;
        }

        .visibility-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 11px;
            border-radius: 5px;
            background: #edf6f0;
            color: #39734c;
            font-size: 10px;
            font-weight: 750;
            letter-spacing: 0.4px;
        }

        .visibility-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }

        .cv-document-body {
            padding: 32px 39px 37px;
        }

        .cv-section {
            margin-bottom: 29px;
        }

        .cv-section:last-child {
            margin-bottom: 0;
        }

        .cv-section-heading {
            display: flex;
            align-items: center;
            gap: 11px;
            margin-bottom: 15px;
        }

        .cv-section-marker {
            width: 4px;
            height: 20px;
            flex-shrink: 0;
            border-radius: 3px;
            background: #315fa7;
        }

        .cv-section-heading h2 {
            color: #20334e;
            font-size: 16px;
            font-weight: 750;
            margin: 0;
        }

        .cv-section-content {
            padding-left: 15px;
        }

        .cv-section-content p {
            color: #58677b;
            font-size: 13px;
            line-height: 1.9;
            margin: 0;
            overflow-wrap: anywhere;
            white-space: pre-line;
        }

        .cv-empty {
            color: #8792a1;
            font-size: 12px;
            font-style: italic;
        }

        .cv-divider {
            border: 0;
            border-top: 1px solid #edf0f4;
            margin: 26px 0;
        }

        .skill-list {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
        }

        .skill-tag {
            display: inline-flex;
            align-items: center;
            padding: 9px 13px;
            border: 1px solid #dbe5f3;
            border-radius: 6px;
            background: #f2f6fc;
            color: #31568d;
            font-size: 12px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .professional-links {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 11px;
        }

        .professional-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            min-width: 0;
            padding: 13px 14px;
            border: 1px solid #e5eaf1;
            border-radius: 7px;
            background: #ffffff;
            color: #315fa7;
            font-size: 12px;
            font-weight: 650;
            text-decoration: none;
            transition: 0.2s ease;
        }

        .professional-link:hover {
            border-color: #a9bdd9;
            background: #f8fafd;
        }

        .professional-link span:first-child {
            overflow-wrap: anywhere;
        }

        .external-icon {
            flex-shrink: 0;
            color: #8493a8;
            font-size: 13px;
        }

        .owner-panel {
            margin-top: 23px;
            padding: 23px;
            border: 1px solid #dce6f3;
            border-radius: 9px;
            background: #f7f9fd;
        }

        .owner-panel h2 {
            color: #20334e;
            font-size: 15px;
            font-weight: 750;
            margin: 0 0 8px;
        }

        .owner-panel p {
            color: #758398;
            font-size: 12px;
            line-height: 1.7;
            margin: 0 0 16px;
        }

        .owner-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .owner-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s ease;
        }

        .owner-edit {
            background: #244f91;
            color: #ffffff;
        }

        .owner-edit:hover {
            background: #193e77;
        }

        .owner-dashboard {
            border: 1px solid #dce3ed;
            background: #ffffff;
            color: #45566c;
        }

        .owner-dashboard:hover {
            background: #f0f4fa;
        }

        .site-footer {
            background: #ffffff;
            border-top: 1px solid #e8edf3;
            padding: 23px 0;
        }

        .site-footer p {
            color: #8994a3;
            font-size: 11px;
            margin: 0;
            text-align: center;
        }

        @media print {

            @page {
                size: A4;
                margin: 16mm;
            }

            body {
                background: #ffffff !important;
            }

            .site-header,
            .site-footer,
            .breadcrumb,
            .profile-heading,
            .profile-actions,
            .owner-panel {
                display: none !important;
            }

            .profile-page {
                padding: 0;
            }

            .profile-container {
                width: 100%;
                max-width: none;
            }

            .cv-document {
                border: none;
                border-radius: 0;
                box-shadow: none;
            }

            .cv-document-header {
                padding: 15px 0 25px;
            }

            .cv-document-body {
                padding: 25px 0;
            }

            .cv-section {
                break-inside: avoid;
            }

            .professional-link {
                color: #315fa7;
            }
        }

        @media (max-width: 760px) {

            .site-header .nav-container {
                min-height: auto;
                padding-top: 17px;
                padding-bottom: 15px;
                align-items: flex-start;
                flex-direction: column;
            }

            .main-nav {
                width: 100%;
                flex-wrap: wrap;
                gap: 14px 19px;
            }

            .main-nav > a {
                font-size: 12px;
            }

            .profile-page {
                padding-top: 27px;
            }

            .cv-document-header {
                padding: 25px 22px;
            }

            .cv-document-body {
                padding: 25px 22px;
            }

            .profile-actions {
                align-items: flex-start;
                flex-direction: column;
            }

            .professional-links {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        @media (max-width: 480px) {

            .profile-container {
                width: calc(100% - 28px);
            }

            .cv-identity {
                align-items: flex-start;
                gap: 13px;
            }

            .cv-avatar {
                width: 51px;
                height: 51px;
                font-size: 22px;
            }

            .cv-identity h2 {
                font-size: 20px;
            }

            .cv-document-header {
                padding: 22px 17px;
            }

            .cv-document-body {
                padding: 23px 17px;
            }

            .owner-actions {
                flex-direction: column;
            }

            .owner-actions a {
                width: 100%;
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

            <?php if ($isLoggedIn): ?>

                <a href="dashboard.php">Dashboard</a>

                <form
                    action="logout.php"
                    method="POST"
                    onsubmit="return confirm('Are you sure you want to log out?');"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= astoncv_escape($_SESSION['csrf_token'] ?? '') ?>"
                    >

                    <button type="submit" class="nav-logout">
                        Log Out
                    </button>

                </form>

            <?php else: ?>

                <a href="register.php">Register</a>

                <a href="login.php">Log In</a>

            <?php endif; ?>

        </nav>

    </div>

</header>

<main class="profile-page">

    <div class="profile-container">

        <div class="breadcrumb">

            <a href="index.php">Home</a>

            <span aria-hidden="true">/</span>

            <a href="browse.php">Browse CVs</a>

            <span aria-hidden="true">/</span>

            <span>View CV</span>

        </div>

        <div class="profile-heading">

            <div class="profile-eyebrow">
                PROFESSIONAL PROFILE
            </div>

            <h1><?= astoncv_escape($fullName) ?></h1>

            <p>
                Explore this candidate's educational background,
                technical skills and professional profile.
            </p>

        </div>

        <div class="profile-actions">

            <a href="browse.php" class="back-link">
                <span aria-hidden="true">&larr;</span>
                Back to Browse CVs
            </a>

            <div class="action-buttons">

                <button
                    type="button"
                    onclick="window.print()"
                >
                    Print CV
                </button>

                <?php if ($isOwner): ?>

                    <a
                        href="edit_cv.php"
                        class="primary-action"
                    >
                        Edit My CV
                    </a>

                <?php endif; ?>

            </div>

        </div>

        <article class="cv-document">

            <header class="cv-document-header">

                <div class="cv-document-brand">
                    ASTONCV
                </div>

                <div class="cv-identity">

                    <div class="cv-avatar" aria-hidden="true">
                        <?= astoncv_escape($nameInitial) ?>
                    </div>

                    <div>

                        <h2><?= astoncv_escape($fullName) ?></h2>

                        <p>Professional CV Profile</p>

                    </div>

                </div>

                <div class="visibility-row">

                    <span class="visibility-label">
                        <span class="visibility-dot"></span>
                        PUBLICLY VIEWABLE PROFILE
                    </span>

                </div>

            </header>

            <div class="cv-document-body">

                <!-- PROFESSIONAL PROFILE -->

                <section class="cv-section">

                    <div class="cv-section-heading">

                        <span class="cv-section-marker"></span>

                        <h2>Professional Profile</h2>

                    </div>

                    <div class="cv-section-content">

                        <?php if ($profileText !== ''): ?>

                            <p><?= nl2br(astoncv_escape($profileText)) ?></p>

                        <?php else: ?>

                            <span class="cv-empty">
                                No professional profile has been provided.
                            </span>

                        <?php endif; ?>

                    </div>

                </section>

                <hr class="cv-divider">

                <!-- TECHNICAL SKILLS -->

                <section class="cv-section">

                    <div class="cv-section-heading">

                        <span class="cv-section-marker"></span>

                        <h2>Technical Skills</h2>

                    </div>

                    <div class="cv-section-content">

                        <?php if ($languageText !== ''): ?>

                            <div class="skill-list">

                                <span class="skill-tag">
                                    <?= astoncv_escape($languageText) ?>
                                </span>

                            </div>

                        <?php else: ?>

                            <span class="cv-empty">
                                No technical skills have been provided.
                            </span>

                        <?php endif; ?>

                    </div>

                </section>

                <hr class="cv-divider">

                <!-- EDUCATION -->

                <section class="cv-section">

                    <div class="cv-section-heading">

                        <span class="cv-section-marker"></span>

                        <h2>Education and Qualifications</h2>

                    </div>

                    <div class="cv-section-content">

                        <?php if ($educationText !== ''): ?>

                            <p><?= nl2br(astoncv_escape($educationText)) ?></p>

                        <?php else: ?>

                            <span class="cv-empty">
                                No education information has been provided.
                            </span>

                        <?php endif; ?>

                    </div>

                </section>

                <hr class="cv-divider">

                <!-- PROFESSIONAL LINKS -->

                <section class="cv-section">

                    <div class="cv-section-heading">

                        <span class="cv-section-marker"></span>

                        <h2>Professional Links</h2>

                    </div>

                    <div class="cv-section-content">

                        <?php if (!empty($validLinks)): ?>

                            <div class="professional-links">

                                <?php foreach ($validLinks as $link): ?>

                                    <a
                                        class="professional-link"
                                        href="<?= astoncv_escape($link['link_url']) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        <span>
                                            <?= astoncv_escape($link['link_title']) ?>
                                        </span>

                                        <span class="external-icon" aria-hidden="true">
                                            &#8599;
                                        </span>

                                    </a>

                                <?php endforeach; ?>

                            </div>

                        <?php else: ?>

                            <span class="cv-empty">
                                No professional links have been added to this profile.
                            </span>

                        <?php endif; ?>

                    </div>

                </section>

            </div>

        </article>

        <!-- OWNER-ONLY MANAGEMENT -->

        <?php if ($isOwner): ?>

            <section class="owner-panel">

                <h2>Manage your CV</h2>

                <p>
                    You can update your education, technical skills,
                    professional profile and portfolio links at any time.
                </p>

                <div class="owner-actions">

                    <a
                        href="edit_cv.php"
                        class="owner-edit"
                    >
                        Edit My CV
                    </a>

                    <a
                        href="dashboard.php"
                        class="owner-dashboard"
                    >
                        Return to Dashboard
                    </a>

                </div>

            </section>

        <?php endif; ?>

    </div>

</main>

<footer class="site-footer">

    <div class="container">

        <p>
            &copy; <?= date('Y') ?> AstonCV. All rights reserved.
        </p>

    </div>

</footer>

</body>
</html>
