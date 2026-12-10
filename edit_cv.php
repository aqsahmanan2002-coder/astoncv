
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_login();

// ==================================================
// HELPER FUNCTIONS
// ==================================================

$escapeOutput = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$getLength = static function (string $value): int {
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
};

// ==================================================
// INITIALISE VARIABLES
// ==================================================

$errors = [];
$pageError = '';

$education = '';
$programming_language = '';
$profile = '';

$link_titles = array_fill(0, 5, '');
$link_urls = array_fill(0, 5, '');

$cv = null;

// Validate the logged-in user's ID.

$userId = filter_var(
    $_SESSION['user_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($userId === false || $userId === null) {
    header('Location: login.php');
    exit;
}

// ==================================================
// LOAD THE USER'S CV
// ==================================================

try {

    $stmt = $pdo->prepare("
        SELECT
            id,
            user_id,
            education,
            programming_language,
            profile
        FROM cvs
        WHERE user_id = :user_id
        LIMIT 1
    ");

    $stmt->execute([
        ':user_id' => $userId
    ]);

    $cv = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cv) {
        header('Location: add_cv.php');
        exit;
    }

    $education = (string) ($cv['education'] ?? '');
    $programming_language = (string) ($cv['programming_language'] ?? '');
    $profile = (string) ($cv['profile'] ?? '');

    // Retrieve existing portfolio links.

    $linkStmt = $pdo->prepare("
        SELECT
            link_title,
            link_url
        FROM cv_links
        WHERE cv_id = :cv_id
        ORDER BY id ASC
        LIMIT 5
    ");

    $linkStmt->execute([
        ':cv_id' => $cv['id']
    ]);

    $existingLinks = $linkStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($existingLinks as $i => $link) {

        if ($i >= 5) {
            break;
        }

        $link_titles[$i] = (string) ($link['link_title'] ?? '');
        $link_urls[$i] = (string) ($link['link_url'] ?? '');
    }

} catch (PDOException $e) {

    error_log('AstonCV edit retrieval error: ' . $e->getMessage());

    $pageError = 'We could not load your CV. Please try again later.';
}

// ==================================================
// PROCESS FORM SUBMISSION
// ==================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pageError === '') {

    // Verify the CSRF token.

    if (!verify_csrf_token()) {

        $errors[] = 'Your security token is invalid. Please refresh the page and try again.';

    } else {

        // Validate ordinary text fields.

        $submittedFields = [
            'education' => $_POST['education'] ?? null,
            'programming_language' => $_POST['programming_language'] ?? null,
            'profile' => $_POST['profile'] ?? null
        ];

        foreach ($submittedFields as $fieldName => $fieldValue) {

            if (!is_string($fieldValue)) {

                $errors[] = 'Invalid form information submitted.';
                $submittedFields[$fieldName] = '';
            }
        }

        $education = trim($submittedFields['education']);
        $programming_language = trim($submittedFields['programming_language']);
        $profile = trim($submittedFields['profile']);

        // Retrieve submitted portfolio links.

        $submittedTitles = $_POST['link_title'] ?? [];
        $submittedUrls = $_POST['link_url'] ?? [];

        if (
            !is_array($submittedTitles) ||
            !is_array($submittedUrls) ||
            !array_is_list($submittedTitles) ||
            !array_is_list($submittedUrls) ||
            count($submittedTitles) > 5 ||
            count($submittedUrls) > 5
        ) {

            $errors[] = 'Invalid portfolio information submitted. Please use the five available link fields.';

            $submittedTitles = [];
            $submittedUrls = [];
        }

        // Process all five link fields.

        for ($i = 0; $i < 5; $i++) {

            $titleValue = $submittedTitles[$i] ?? '';
            $urlValue = $submittedUrls[$i] ?? '';

            if (!is_string($titleValue) || !is_string($urlValue)) {

                $errors[] = 'Invalid website link information submitted.';

                $link_titles[$i] = '';
                $link_urls[$i] = '';

                continue;
            }

            $link_titles[$i] = trim($titleValue);
            $link_urls[$i] = trim($urlValue);
        }

        // Validate education.

        if (
            $education === '' ||
            $getLength($education) > 10000
        ) {

            $errors[] = 'Education is required and must not exceed 10,000 characters.';
        }

        // Validate programming language.

        if (
            $programming_language === '' ||
            $getLength($programming_language) > 100
        ) {

            $errors[] = 'Please enter a programming language of no more than 100 characters.';
        }

        // Validate professional profile.

        if (
            $profile === '' ||
            $getLength($profile) > 5000
        ) {

            $errors[] = 'Your professional profile is required and must not exceed 5,000 characters.';
        }

        // Validate portfolio links.

        for ($i = 0; $i < 5; $i++) {

            $title = $link_titles[$i];
            $url = $link_urls[$i];

            // Both fields may be left empty.

            if ($title === '' && $url === '') {
                continue;
            }

            // Both fields must be completed together.

            if ($title === '' || $url === '') {

                $errors[] = 'Please enter both a title and URL for each portfolio link.';
                break;
            }

            if ($getLength($title) > 100) {

                $errors[] = 'Portfolio link titles must not exceed 100 characters.';
                break;
            }

            if (
                $getLength($url) > 255 ||
                filter_var($url, FILTER_VALIDATE_URL) === false
            ) {

                $errors[] = 'Please enter a valid website URL of no more than 255 characters.';
                break;
            }

            $scheme = strtolower(
                (string) parse_url($url, PHP_URL_SCHEME)
            );

            if (!in_array($scheme, ['http', 'https'], true)) {

                $errors[] = 'Portfolio links must use HTTP or HTTPS.';
                break;
            }
        }

        // ==================================================
        // SAVE CHANGES
        // ==================================================

        if (empty($errors)) {

            try {

                $pdo->beginTransaction();

                // Update only the CV belonging to this user.

                $updateStmt = $pdo->prepare("
                    UPDATE cvs
                    SET
                        education = :education,
                        programming_language = :language,
                        profile = :profile,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = :cv_id
                    AND user_id = :user_id
                ");

                $updateStmt->execute([
                    ':education' => $education,
                    ':language' => $programming_language,
                    ':profile' => $profile,
                    ':cv_id' => $cv['id'],
                    ':user_id' => $userId
                ]);

                // Confirm that the CV still belongs to this user.

                if ($updateStmt->rowCount() === 0) {

                    $checkStmt = $pdo->prepare("
                        SELECT id
                        FROM cvs
                        WHERE id = :cv_id
                        AND user_id = :user_id
                        LIMIT 1
                    ");

                    $checkStmt->execute([
                        ':cv_id' => $cv['id'],
                        ':user_id' => $userId
                    ]);

                    if (!$checkStmt->fetch()) {
                        throw new RuntimeException('CV ownership verification failed.');
                    }
                }

                // Replace the existing portfolio links.

                $deleteStmt = $pdo->prepare("
                    DELETE FROM cv_links
                    WHERE cv_id = :cv_id
                ");

                $deleteStmt->execute([
                    ':cv_id' => $cv['id']
                ]);

                // Insert the newly submitted links.

                $insertStmt = $pdo->prepare("
                    INSERT INTO cv_links (
                        cv_id,
                        link_title,
                        link_url
                    )
                    VALUES (
                        :cv_id,
                        :title,
                        :url
                    )
                ");

                for ($i = 0; $i < 5; $i++) {

                    if (
                        $link_titles[$i] !== '' &&
                        $link_urls[$i] !== ''
                    ) {

                        $insertStmt->execute([
                            ':cv_id' => $cv['id'],
                            ':title' => $link_titles[$i],
                            ':url' => $link_urls[$i]
                        ]);
                    }
                }

                // Commit all database changes.

                $pdo->commit();

                // Redirect after successful submission.

                header('Location: dashboard.php?cv_updated=1');
                exit;

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('AstonCV CV update error: ' . $e->getMessage());

                $errors[] = 'We could not update your CV. Please try again later.';
            }
        }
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
        content="Edit your AstonCV professional profile, education, technical skills and portfolio links."
    >

    <title>Edit Your CV | AstonCV</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        .edit-page {
            background: #f6f8fb;
            min-height: calc(100vh - 75px);
            padding: 42px 0 75px;
            color: #202b3c;
        }

        .edit-container {
            width: min(1160px, calc(100% - 40px));
            margin: 0 auto;
        }

        /* HEADER */

        .site-header {
            background: #ffffff;
            border-bottom: 1px solid #e8edf3;
            position: relative;
            z-index: 5;
        }

        .nav-container {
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

        .main-nav > a:hover,
        .main-nav > a[aria-current="page"] {
            color: #2458a6;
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

        /* PAGE HEADING */

        .edit-breadcrumb {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 25px;
            color: #788496;
            font-size: 13px;
        }

        .edit-breadcrumb a {
            color: #52647b;
            text-decoration: none;
        }

        .edit-breadcrumb a:hover {
            color: #2458a6;
        }

        .edit-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 25px;
            margin-bottom: 32px;
        }

        .edit-heading-copy {
            max-width: 690px;
        }

        .edit-eyebrow {
            color: #315fa7;
            font-size: 11px;
            font-weight: 750;
            letter-spacing: 1.5px;
            margin-bottom: 10px;
        }

        .edit-heading h1 {
            color: #172b49;
            font-size: clamp(30px, 4vw, 39px);
            font-weight: 750;
            letter-spacing: -1.3px;
            line-height: 1.15;
            margin: 0 0 12px;
        }

        .edit-heading p {
            color: #69778a;
            font-size: 15px;
            line-height: 1.7;
            margin: 0;
        }

        .back-dashboard {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex-shrink: 0;
            background: #ffffff;
            border: 1px solid #dce3ed;
            border-radius: 7px;
            color: #334963;
            font-size: 13px;
            font-weight: 650;
            padding: 11px 16px;
            text-decoration: none;
            transition: 0.2s ease;
        }

        .back-dashboard:hover {
            border-color: #9db4d5;
            background: #f9fbff;
            color: #2458a6;
        }

        /* LAYOUT */

        .edit-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(280px, 0.85fr);
            align-items: start;
            gap: 25px;
        }

        .edit-main {
            min-width: 0;
        }

        /* ALERTS */

        .edit-alert {
            padding: 16px 19px;
            border-radius: 8px;
            margin-bottom: 22px;
            font-size: 14px;
            line-height: 1.6;
        }

        .edit-alert-error {
            background: #fff5f4;
            border: 1px solid #f0c8c4;
            color: #a52f2a;
        }

        .edit-alert strong {
            display: block;
            margin-bottom: 7px;
        }

        .edit-alert ul {
            margin: 0;
            padding-left: 20px;
        }

        .edit-alert li + li {
            margin-top: 5px;
        }

        /* FORM CARDS */

        .editor-card {
            background: #ffffff;
            border: 1px solid #e3e8ef;
            border-radius: 11px;
            margin-bottom: 19px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(25, 42, 70, 0.025);
        }

        .editor-card-header {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            padding: 23px 25px 19px;
            border-bottom: 1px solid #edf0f4;
        }

        .editor-number {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 31px;
            height: 31px;
            flex-shrink: 0;
            border-radius: 8px;
            background: #edf3fc;
            color: #315fa7;
            font-size: 13px;
            font-weight: 750;
        }

        .editor-card-header h2 {
            color: #20334e;
            font-size: 16px;
            font-weight: 700;
            margin: 1px 0 5px;
        }

        .editor-card-header p {
            color: #7b8796;
            font-size: 12px;
            line-height: 1.6;
            margin: 0;
        }

        .editor-card-body {
            padding: 23px 25px 25px;
        }

        /* FORM FIELDS */

        .field-group {
            margin-bottom: 23px;
        }

        .field-group:last-child {
            margin-bottom: 0;
        }

        .field-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 9px;
        }

        .field-group label {
            display: block;
            color: #293b53;
            font-size: 13px;
            font-weight: 700;
        }

        .required-mark {
            color: #d04b4b;
        }

        .character-count {
            color: #8994a3;
            font-size: 11px;
            white-space: nowrap;
        }

        .field-group input,
        .field-group textarea {
            display: block;
            width: 100%;
            border: 1px solid #d9e0e9;
            border-radius: 7px;
            background: #ffffff;
            color: #26364b;
            font-family: inherit;
            font-size: 13px;
            line-height: 1.6;
            padding: 12px 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .field-group input {
            min-height: 45px;
        }

        .field-group textarea {
            min-height: 125px;
            resize: vertical;
        }

        .field-group textarea.profile-field {
            min-height: 155px;
        }

        .field-group input::placeholder,
        .field-group textarea::placeholder {
            color: #a5afbd;
        }

        .field-group input:focus,
        .field-group textarea:focus {
            border-color: #5682c2;
            box-shadow: 0 0 0 3px rgba(65, 112, 181, 0.11);
        }

        .field-help {
            display: block;
            color: #8792a1;
            font-size: 11px;
            line-height: 1.6;
            margin-top: 7px;
        }

        /* PORTFOLIO LINKS */

        .link-entry {
            padding: 17px;
            border: 1px solid #e6eaf0;
            border-radius: 8px;
            background: #fbfcfe;
            margin-bottom: 13px;
        }

        .link-entry:last-child {
            margin-bottom: 0;
        }

        .link-entry-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .link-entry-heading strong {
            color: #34465f;
            font-size: 12px;
            font-weight: 700;
        }

        .link-optional {
            color: #8994a3;
            font-size: 10px;
        }

        .link-entry .field-group {
            margin-bottom: 13px;
        }

        .link-entry .field-group:last-child {
            margin-bottom: 0;
        }

        .link-entry .field-group input {
            background: #ffffff;
        }

        /* FORM BUTTONS */

        .form-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-top: 7px;
        }

        .save-button,
        .cancel-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            border-radius: 7px;
            padding: 0 22px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .save-button {
            border: 1px solid #244f91;
            background: #244f91;
            color: #ffffff;
        }

        .save-button:hover {
            background: #193e77;
            border-color: #193e77;
        }

        .cancel-button {
            border: 1px solid #dce2eb;
            background: #ffffff;
            color: #45566c;
        }

        .cancel-button:hover {
            background: #f4f6f9;
            border-color: #c5cfdd;
        }

        /* SIDEBAR */

        .edit-sidebar {
            position: sticky;
            top: 25px;
        }

        .sidebar-card {
            background: #ffffff;
            border: 1px solid #e3e8ef;
            border-radius: 11px;
            margin-bottom: 17px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(25, 42, 70, 0.025);
        }

        .sidebar-card-header {
            padding: 19px 20px;
            border-bottom: 1px solid #edf0f4;
        }

        .sidebar-card-header h2 {
            color: #20334e;
            font-size: 14px;
            font-weight: 750;
            margin: 0 0 5px;
        }

        .sidebar-card-header p {
            color: #8792a1;
            font-size: 11px;
            line-height: 1.5;
            margin: 0;
        }

        .sidebar-card-body {
            padding: 19px 20px;
        }

        /* PREVIEW */

        .preview-sheet {
            background: #ffffff;
            border: 1px solid #e4e8ef;
            border-radius: 5px;
            padding: 19px 16px;
            box-shadow: 0 3px 12px rgba(25, 42, 70, 0.045);
        }

        .preview-top {
            border-bottom: 2px solid #315fa7;
            padding-bottom: 13px;
            margin-bottom: 15px;
        }

        .preview-brand {
            color: #315fa7;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.2px;
            margin-bottom: 7px;
        }

        .preview-name {
            color: #20334e;
            font-size: 17px;
            font-weight: 750;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }

        .preview-subtitle {
            color: #788597;
            font-size: 10px;
            margin-top: 4px;
        }

        .preview-section {
            margin-bottom: 16px;
        }

        .preview-section h3 {
            color: #315fa7;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin: 0 0 7px;
        }

        .preview-section p {
            color: #68768a;
            font-size: 10px;
            line-height: 1.65;
            margin: 0;
            overflow-wrap: anywhere;
            white-space: pre-line;
        }

        .preview-links {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .preview-link {
            color: #456caa;
            font-size: 10px;
            overflow-wrap: anywhere;
        }

        .preview-empty {
            color: #a0a9b6;
            font-style: italic;
        }

        /* GUIDANCE */

        .guidance-list {
            display: flex;
            flex-direction: column;
            gap: 17px;
        }

        .guidance-item {
            display: flex;
            align-items: flex-start;
            gap: 11px;
        }

        .guidance-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 25px;
            height: 25px;
            flex-shrink: 0;
            border-radius: 50%;
            background: #edf3fc;
            color: #315fa7;
            font-size: 11px;
            font-weight: 800;
        }

        .guidance-item strong {
            display: block;
            color: #34465f;
            font-size: 11px;
            margin-bottom: 4px;
        }

        .guidance-item p {
            color: #8792a1;
            font-size: 10px;
            line-height: 1.6;
            margin: 0;
        }

        .privacy-note {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 15px;
            border: 1px solid #e4eaf2;
            border-radius: 8px;
            background: #f8fafd;
            color: #758398;
            font-size: 11px;
            line-height: 1.6;
        }

        .privacy-note strong {
            display: block;
            color: #34465f;
            margin-bottom: 3px;
        }

        .privacy-icon {
            color: #315fa7;
            font-size: 15px;
            flex-shrink: 0;
        }

        /* FOOTER */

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

        /* RESPONSIVE */

        @media (max-width: 900px) {

            .edit-layout {
                grid-template-columns: minmax(0, 1fr);
            }

            .edit-sidebar {
                position: static;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                align-items: start;
                gap: 17px;
            }

            .edit-sidebar .privacy-note {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 650px) {

            .nav-container {
                min-height: auto;
                padding-top: 17px;
                padding-bottom: 15px;
                align-items: flex-start;
                flex-direction: column;
            }

            .main-nav {
                width: 100%;
                flex-wrap: wrap;
                gap: 14px 20px;
            }

            .main-nav > a {
                font-size: 12px;
            }

            .edit-page {
                padding-top: 27px;
            }

            .edit-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .back-dashboard {
                width: 100%;
            }

            .editor-card-header {
                padding: 19px 17px 16px;
            }

            .editor-card-body {
                padding: 19px 17px;
            }

            .edit-sidebar {
                grid-template-columns: minmax(0, 1fr);
            }

            .edit-sidebar .privacy-note {
                grid-column: auto;
            }

            .form-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .save-button,
            .cancel-button {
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

            <a href="dashboard.php" aria-current="page">Dashboard</a>

            <form
                action="logout.php"
                method="POST"
                onsubmit="return confirm('Are you sure you want to log out?');"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escapeOutput($_SESSION['csrf_token'] ?? '') ?>"
                >

                <button type="submit" class="nav-logout">
                    Log Out
                </button>

            </form>

        </nav>

    </div>

</header>

<main class="edit-page">

    <div class="edit-container">

        <div class="edit-breadcrumb">

            <a href="dashboard.php">Dashboard</a>

            <span aria-hidden="true">/</span>

            <span>Edit CV</span>

        </div>

        <div class="edit-heading">

            <div class="edit-heading-copy">

                <div class="edit-eyebrow">
                    YOUR PROFESSIONAL PROFILE
                </div>

                <h1>Edit your CV</h1>

                <p>
                    Keep your professional information up to date.
                    Make changes to your education, technical skills,
                    profile and portfolio links below.
                </p>

            </div>

            <a href="dashboard.php" class="back-dashboard">
                <span aria-hidden="true">&larr;</span>
                Back to Dashboard
            </a>

        </div>

        <?php if ($pageError !== ''): ?>

            <div class="edit-alert edit-alert-error" role="alert">
                <?= $escapeOutput($pageError) ?>
            </div>

        <?php endif; ?>

        <?php if (!empty($errors)): ?>

            <div
                class="edit-alert edit-alert-error"
                role="alert"
                aria-labelledby="error-heading"
            >

                <strong id="error-heading">
                    Please review the following information:
                </strong>

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li><?= $escapeOutput($error) ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <?php if ($pageError === '' && $cv): ?>

            <div class="edit-layout">

                <div class="edit-main">

                    <form
                        method="POST"
                        action="edit_cv.php"
                        id="editCvForm"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= $escapeOutput($_SESSION['csrf_token'] ?? '') ?>"
                        >

                        <!-- EDUCATION -->

                        <section class="editor-card">

                            <div class="editor-card-header">

                                <div class="editor-number">01</div>

                                <div>
                                    <h2>Education</h2>
                                    <p>
                                        Add your academic background and qualifications.
                                    </p>
                                </div>

                            </div>

                            <div class="editor-card-body">

                                <div class="field-group">

                                    <div class="field-label-row">

                                        <label for="education">
                                            Education and qualifications
                                            <span class="required-mark">*</span>
                                        </label>

                                        <span class="character-count">
                                            <span id="educationCount">0</span> / 10,000
                                        </span>

                                    </div>

                                    <textarea
                                        id="education"
                                        name="education"
                                        maxlength="10000"
                                        required
                                        aria-describedby="education-help"
                                        placeholder="Enter your qualifications, institutions, subjects and educational achievements..."
                                    ><?= $escapeOutput($education) ?></textarea>

                                    <small class="field-help" id="education-help">
                                        Include qualification names, institution names,
                                        subjects, grades and relevant achievements.
                                    </small>

                                </div>

                            </div>

                        </section>

                        <!-- TECHNICAL SKILLS -->

                        <section class="editor-card">

                            <div class="editor-card-header">

                                <div class="editor-number">02</div>

                                <div>
                                    <h2>Technical Skills</h2>
                                    <p>
                                        Highlight your main programming language.
                                    </p>
                                </div>

                            </div>

                            <div class="editor-card-body">

                                <div class="field-group">

                                    <div class="field-label-row">

                                        <label for="programming_language">
                                            Key programming language
                                            <span class="required-mark">*</span>
                                        </label>

                                        <span class="character-count">
                                            <span id="languageCount">0</span> / 100
                                        </span>

                                    </div>

                                    <input
                                        type="text"
                                        id="programming_language"
                                        name="programming_language"
                                        maxlength="100"
                                        required
                                        value="<?= $escapeOutput($programming_language) ?>"
                                        placeholder="e.g. PHP, JavaScript, Python"
                                    >

                                    <small class="field-help">
                                        Enter your main programming language or
                                        relevant technical language.
                                    </small>

                                </div>

                            </div>

                        </section>

                        <!-- PROFESSIONAL PROFILE -->

                        <section class="editor-card">

                            <div class="editor-card-header">

                                <div class="editor-number">03</div>

                                <div>
                                    <h2>Professional Profile</h2>
                                    <p>
                                        Introduce yourself and communicate your strengths.
                                    </p>
                                </div>

                            </div>

                            <div class="editor-card-body">

                                <div class="field-group">

                                    <div class="field-label-row">

                                        <label for="profile">
                                            About your professional background
                                            <span class="required-mark">*</span>
                                        </label>

                                        <span class="character-count">
                                            <span id="profileCount">0</span> / 5,000
                                        </span>

                                    </div>

                                    <textarea
                                        class="profile-field"
                                        id="profile"
                                        name="profile"
                                        maxlength="5000"
                                        required
                                        aria-describedby="profile-help"
                                        placeholder="Introduce yourself, your skills, experience, strengths and professional interests..."
                                    ><?= $escapeOutput($profile) ?></textarea>

                                    <small class="field-help" id="profile-help">
                                        Write a clear introduction describing your
                                        background, strengths and career interests.
                                    </small>

                                </div>

                            </div>

                        </section>

                        <!-- PORTFOLIO LINKS -->

                        <section class="editor-card">

                            <div class="editor-card-header">

                                <div class="editor-number">04</div>

                                <div>
                                    <h2>Portfolio and Website Links</h2>
                                    <p>
                                        Give employers access to your work and professional profiles.
                                    </p>
                                </div>

                            </div>

                            <div class="editor-card-body">

                                <p class="field-help" style="margin: 0 0 19px;">
                                    Add up to five links, such as GitHub,
                                    LinkedIn or a personal portfolio.
                                    Both fields can be left empty if you do not
                                    need a particular link.
                                </p>

                                <?php for ($i = 0; $i < 5; $i++): ?>

                                    <div class="link-entry">

                                        <div class="link-entry-heading">

                                            <strong>
                                                Website link <?= $i + 1 ?>
                                            </strong>

                                            <span class="link-optional">
                                                OPTIONAL
                                            </span>

                                        </div>

                                        <div class="field-group">

                                            <label for="link_title_<?= $i ?>">
                                                Link title
                                            </label>

                                            <input
                                                type="text"
                                                id="link_title_<?= $i ?>"
                                                name="link_title[]"
                                                maxlength="100"
                                                value="<?= $escapeOutput($link_titles[$i]) ?>"
                                                placeholder="e.g. GitHub Portfolio"
                                            >

                                        </div>

                                        <div class="field-group">

                                            <label for="link_url_<?= $i ?>">
                                                Website URL
                                            </label>

                                            <input
                                                type="url"
                                                id="link_url_<?= $i ?>"
                                                name="link_url[]"
                                                maxlength="255"
                                                value="<?= $escapeOutput($link_urls[$i]) ?>"
                                                placeholder="https://example.com"
                                            >

                                        </div>

                                    </div>

                                <?php endfor; ?>

                            </div>

                        </section>

                        <!-- FORM ACTIONS -->

                        <div class="form-actions">

                            <button
                                type="submit"
                                class="save-button"
                            >
                                Save Changes
                            </button>

                            <a
                                href="dashboard.php"
                                class="cancel-button"
                            >
                                Cancel
                            </a>

                        </div>

                    </form>

                </div>

                <!-- SIDEBAR -->

                <aside class="edit-sidebar">

                    <!-- LIVE PREVIEW -->

                    <section class="sidebar-card">

                        <div class="sidebar-card-header">

                            <h2>CV content preview</h2>

                            <p>
                                See how your information is shaping up as you edit.
                            </p>

                        </div>

                        <div class="sidebar-card-body">

                            <div class="preview-sheet" aria-live="polite">

                                <div class="preview-top">

                                    <div class="preview-brand">
                                        ASTONCV
                                    </div>

                                    <div class="preview-name">
                                        Professional Profile
                                    </div>

                                    <div class="preview-subtitle" id="previewLanguage">
                                        Your technical skills
                                    </div>

                                </div>

                                <div class="preview-section">

                                    <h3>Professional Profile</h3>

                                    <p id="previewProfile" class="preview-empty">
                                        Your professional introduction will appear here.
                                    </p>

                                </div>

                                <div class="preview-section">

                                    <h3>Education</h3>

                                    <p id="previewEducation" class="preview-empty">
                                        Your qualifications will appear here.
                                    </p>

                                </div>

                                <div class="preview-section">

                                    <h3>Technical Skills</h3>

                                    <p id="previewSkills" class="preview-empty">
                                        Your programming language will appear here.
                                    </p>

                                </div>

                                <div class="preview-section">

                                    <h3>Portfolio Links</h3>

                                    <div class="preview-links" id="previewLinks">

                                        <span class="preview-empty" style="font-size: 10px;">
                                            Your website links will appear here.
                                        </span>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </section>

                    <!-- WRITING GUIDANCE -->

                    <section class="sidebar-card">

                        <div class="sidebar-card-header">

                            <h2>Tips for a strong CV</h2>

                            <p>
                                A few things to consider when updating your information.
                            </p>

                        </div>

                        <div class="sidebar-card-body">

                            <div class="guidance-list">

                                <div class="guidance-item">

                                    <div class="guidance-icon">1</div>

                                    <div>
                                        <strong>Keep education clear</strong>
                                        <p>
                                            Include qualification titles, institutions
                                            and relevant achievements.
                                        </p>
                                    </div>

                                </div>

                                <div class="guidance-item">

                                    <div class="guidance-icon">2</div>

                                    <div>
                                        <strong>Highlight relevant skills</strong>
                                        <p>
                                            Focus on technical abilities that
                                            demonstrate your knowledge.
                                        </p>
                                    </div>

                                </div>

                                <div class="guidance-item">

                                    <div class="guidance-icon">3</div>

                                    <div>
                                        <strong>Write a focused profile</strong>
                                        <p>
                                            Explain your strengths, experience
                                            and professional interests.
                                        </p>
                                    </div>

                                </div>

                                <div class="guidance-item">

                                    <div class="guidance-icon">4</div>

                                    <div>
                                        <strong>Check your website links</strong>
                                        <p>
                                            Make sure your portfolio and
                                            professional profile links are correct.
                                        </p>
                                    </div>

                                </div>

                            </div>

                        </div>

                    </section>

                    <!-- PRIVACY NOTE -->

                    <div class="privacy-note">

                        <div class="privacy-icon" aria-hidden="true">
                            &#128274;
                        </div>

                        <div>
                            <strong>Your information</strong>
                            Your CV is associated with your account.
                            Only you can edit your CV.
                        </div>

                    </div>

                </aside>

            </div>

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

<script>

// ==================================================
// CHARACTER COUNTERS
// ==================================================

function updateCounter(fieldId, counterId) {

    const field = document.getElementById(fieldId);
    const counter = document.getElementById(counterId);

    if (!field || !counter) {
        return;
    }

    function update() {
        counter.textContent = field.value.length.toLocaleString();
    }

    field.addEventListener('input', update);

    update();
}

updateCounter('education', 'educationCount');
updateCounter('programming_language', 'languageCount');
updateCounter('profile', 'profileCount');


// ==================================================
// LIVE CV PREVIEW
// ==================================================

const educationInput = document.getElementById('education');
const languageInput = document.getElementById('programming_language');
const profileInput = document.getElementById('profile');

const previewEducation = document.getElementById('previewEducation');
const previewLanguage = document.getElementById('previewLanguage');
const previewSkills = document.getElementById('previewSkills');
const previewProfile = document.getElementById('previewProfile');
const previewLinks = document.getElementById('previewLinks');

function updatePreviewText(element, value, placeholder) {

    const cleanedValue = value.trim();

    element.textContent = cleanedValue || placeholder;

    element.classList.toggle(
        'preview-empty',
        cleanedValue === ''
    );
}

function updatePreview() {

    updatePreviewText(
        previewEducation,
        educationInput.value,
        'Your qualifications will appear here.'
    );

    updatePreviewText(
        previewSkills,
        languageInput.value,
        'Your programming language will appear here.'
    );

    updatePreviewText(
        previewProfile,
        profileInput.value,
        'Your professional introduction will appear here.'
    );

    updatePreviewText(
        previewLanguage,
        languageInput.value,
        'Your technical skills'
    );

    // Rebuild portfolio preview safely.

    previewLinks.replaceChildren();

    let hasLinks = false;

    for (let i = 0; i < 5; i++) {

        const titleField = document.getElementById('link_title_' + i);
        const urlField = document.getElementById('link_url_' + i);

        const title = titleField.value.trim();
        const url = urlField.value.trim();

        if (title === '' && url === '') {
            continue;
        }

        hasLinks = true;

        const linkText = document.createElement('span');

        linkText.className = 'preview-link';
        linkText.textContent = title || url;

        previewLinks.appendChild(linkText);
    }

    if (!hasLinks) {

        const emptyMessage = document.createElement('span');

        emptyMessage.className = 'preview-empty';
        emptyMessage.style.fontSize = '10px';
        emptyMessage.textContent = 'Your website links will appear here.';

        previewLinks.appendChild(emptyMessage);
    }
}

// Attach preview listeners.

[
    educationInput,
    languageInput,
    profileInput
].forEach(function (field) {

    field.addEventListener('input', updatePreview);

});

for (let i = 0; i < 5; i++) {

    document.getElementById('link_title_' + i)
        .addEventListener('input', updatePreview);

    document.getElementById('link_url_' + i)
        .addEventListener('input', updatePreview);

}

// Display existing saved information.

updatePreview();

</script>

</body>
</html>
