
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Safely escape output before displaying it in HTML.
 */
function escape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Check whether a user is logged in.
$isLoggedIn = !empty($_SESSION['user_id']);

// Get and validate the search input.
$search = trim((string) ($_GET['search'] ?? ''));

// Prevent excessively long search queries.
if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

$cvs = [];
$pageError = false;

try {
    /*
     * Retrieve CVs.
     *
     * IMPORTANT:
     * There is deliberately no is_public condition.
     * The assignment requires visitors to be able to browse
     * all CVs stored in the database.
     */

    if ($search !== '') {

        $sql = "
            SELECT
                cvs.id,
                cvs.education,
                cvs.programming_language,
                cvs.profile,
                cvs.created_at,
                users.full_name
            FROM cvs
            INNER JOIN users ON cvs.user_id = users.id
            WHERE
                users.full_name LIKE :search_name
                OR cvs.programming_language LIKE :search_language
            ORDER BY cvs.created_at DESC
        ";

        $stmt = $pdo->prepare($sql);

        $searchTerm = '%' . $search . '%';

        $stmt->execute([
            ':search_name' => $searchTerm,
            ':search_language' => $searchTerm
        ]);

    } else {

        $sql = "
            SELECT
                cvs.id,
                cvs.education,
                cvs.programming_language,
                cvs.profile,
                cvs.created_at,
                users.full_name
            FROM cvs
            INNER JOIN users ON cvs.user_id = users.id
            ORDER BY cvs.created_at DESC
        ";

        $stmt = $pdo->query($sql);
    }

    $cvs = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    // Log the technical error rather than exposing database details.
    error_log('Browse CVs database error: ' . $e->getMessage());

    $pageError = true;
}

// Count the CVs returned.
$totalCVs = count($cvs);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Browse CVs | AstonCV</title>

    <meta
        name="description"
        content="Browse student and graduate CV profiles on AstonCV."
    >

    <link rel="stylesheet" href="css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f6f8fb;
            color: #172033;
            font-family: Arial, Helvetica, sans-serif;
        }

        a {
            text-decoration: none;
        }

        .site-header {
            background: #ffffff;
            border-bottom: 1px solid #e7ebf1;
        }

        .header-container {
            max-width: 1200px;
            min-height: 76px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
        }

        .brand {
            color: #173b70;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -0.8px;
        }

        .brand span {
            color: #3979d5;
        }

        .main-navigation {
            display: flex;
            align-items: center;
            gap: 28px;
        }

        .main-navigation a {
            color: #536176;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .main-navigation a:hover,
        .main-navigation a.active {
            color: #2463b5;
        }

        .navigation-button {
            display: inline-block;
            background: #245fae;
            color: #ffffff !important;
            padding: 11px 19px;
            border-radius: 7px;
        }

        .navigation-button:hover {
            background: #194b91;
        }

        .logout-form {
            margin: 0;
        }

        .logout-button {
            border: none;
            background: none;
            color: #536176;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }

        .logout-button:hover {
            color: #c0392b;
        }

        .page-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 48px 24px 70px;
        }

        .page-heading {
            margin-bottom: 32px;
        }

        .eyebrow {
            color: #3979d5;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .page-heading h1 {
            color: #172b4d;
            font-size: 36px;
            letter-spacing: -1px;
            margin: 0 0 12px;
        }

        .page-heading p {
            max-width: 680px;
            color: #68758a;
            font-size: 15px;
            line-height: 1.7;
            margin: 0;
        }

        .search-panel {
            background: #ffffff;
            border: 1px solid #e6eaf0;
            border-radius: 12px;
            padding: 23px;
            margin-bottom: 30px;
            box-shadow: 0 3px 12px rgba(20, 40, 70, 0.035);
        }

        .search-panel label {
            display: block;
            color: #263b59;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .search-row {
            display: flex;
            gap: 12px;
        }

        .search-input {
            flex: 1;
            min-width: 0;
            height: 48px;
            padding: 0 15px;
            border: 1px solid #dce3ed;
            border-radius: 7px;
            font-size: 14px;
            font-family: inherit;
            outline: none;
        }

        .search-input:focus {
            border-color: #3979d5;
            box-shadow: 0 0 0 3px rgba(57, 121, 213, 0.12);
        }

        .search-button {
            height: 48px;
            padding: 0 24px;
            background: #245fae;
            color: #ffffff;
            border: none;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .search-button:hover {
            background: #194b91;
        }

        .clear-search {
            display: inline-block;
            margin-top: 13px;
            color: #3979d5;
            font-size: 13px;
            font-weight: 600;
        }

        .results-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 18px;
        }

        .results-heading h2 {
            color: #172b4d;
            font-size: 20px;
            margin: 0;
        }

        .results-count {
            color: #68758a;
            font-size: 13px;
        }

        .cv-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .cv-card {
            background: #ffffff;
            border: 1px solid #e6eaf0;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 3px 12px rgba(20, 40, 70, 0.035);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            min-width: 0;
        }

        .cv-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 24px rgba(20, 40, 70, 0.08);
        }

        .cv-card-top {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 20px;
        }

        .cv-avatar {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            border-radius: 50%;
            background: #eaf1fc;
            color: #245fae;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            font-weight: 800;
        }

        .candidate-information {
            min-width: 0;
        }

        .candidate-information h3 {
            color: #172b4d;
            font-size: 17px;
            margin: 0 0 5px;
            overflow-wrap: anywhere;
        }

        .candidate-information span {
            color: #778399;
            font-size: 12px;
        }

        .cv-detail {
            padding: 13px 0;
            border-top: 1px solid #edf0f5;
        }

        .cv-detail-label {
            display: block;
            color: #8994a6;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            margin-bottom: 7px;
        }

        .cv-detail-value {
            color: #35445c;
            font-size: 14px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .profile-preview {
            color: #68758a;
            font-size: 13px;
            line-height: 1.7;
            margin: 0;
            overflow-wrap: anywhere;
        }

        .view-profile {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 17px;
            background: #edf3fc;
            color: #245fae;
            padding: 11px 16px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 700;
            transition: background 0.2s ease;
        }

        .view-profile:hover {
            background: #dce9fa;
        }

        .empty-state,
        .error-state {
            background: #ffffff;
            border: 1px solid #e6eaf0;
            border-radius: 12px;
            padding: 55px 25px;
            text-align: center;
        }

        .empty-state h3,
        .error-state h3 {
            color: #263b59;
            font-size: 20px;
            margin: 0 0 10px;
        }

        .empty-state p,
        .error-state p {
            color: #778399;
            font-size: 14px;
            line-height: 1.7;
            margin: 0 0 20px;
        }

        .empty-state a {
            color: #245fae;
            font-weight: 700;
            font-size: 14px;
        }

        .site-footer {
            background: #ffffff;
            border-top: 1px solid #e7ebf1;
            padding: 24px;
            text-align: center;
            color: #8490a2;
            font-size: 12px;
        }

        @media (max-width: 760px) {
            .header-container {
                padding: 18px 20px;
                flex-direction: column;
                align-items: flex-start;
            }

            .main-navigation {
                flex-wrap: wrap;
                gap: 15px 20px;
            }

            .page-container {
                padding: 35px 18px 50px;
            }

            .page-heading h1 {
                font-size: 29px;
            }

            .cv-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .search-row {
                flex-direction: column;
            }

            .search-button {
                width: 100%;
            }

            .results-heading {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<header class="site-header">

    <div class="header-container">

        <a href="index.php" class="brand">
            Aston<span>CV</span>
        </a>

        <nav class="main-navigation" aria-label="Main navigation">

            <a href="index.php">Home</a>

            <a href="browse.php" class="active" aria-current="page">
                Browse CVs
            </a>

            <?php if ($isLoggedIn): ?>

                <a href="dashboard.php">Dashboard</a>

                <form
                    action="logout.php"
                    method="POST"
                    class="logout-form"
                    onsubmit="return confirm('Are you sure you want to log out?');"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo escape($_SESSION['csrf_token'] ?? ''); ?>"
                    >

                    <button type="submit" class="logout-button">
                        Log out
                    </button>

                </form>

            <?php else: ?>

                <a href="register.php">Register</a>

                <a href="login.php" class="navigation-button">
                    Log in
                </a>

            <?php endif; ?>

        </nav>

    </div>

</header>

<main class="page-container">

    <section class="page-heading">

        <div class="eyebrow">
            Discover talent
        </div>

        <h1>Browse CVs</h1>

        <p>
            Explore student and graduate profiles, discover their
            educational backgrounds and find candidates with the
            skills and experience you are looking for.
        </p>

    </section>

    <section class="search-panel">

        <form action="browse.php" method="GET">

            <label for="search">
                Search candidates
            </label>

            <div class="search-row">

                <input
                    type="search"
                    id="search"
                    name="search"
                    class="search-input"
                    placeholder="Search by candidate name or programming language..."
                    value="<?php echo escape($search); ?>"
                    maxlength="100"
                >

                <button type="submit" class="search-button">
                    Search CVs
                </button>

            </div>

            <?php if ($search !== ''): ?>

                <a href="browse.php" class="clear-search">
                    Clear search and view all CVs
                </a>

            <?php endif; ?>

        </form>

    </section>

    <section aria-labelledby="results-title">

        <div class="results-heading">

            <h2 id="results-title">

                <?php if ($search !== ''): ?>
                    Search results
                <?php else: ?>
                    Candidate profiles
                <?php endif; ?>

            </h2>

            <?php if (!$pageError): ?>

                <span class="results-count">

                    <?php echo $totalCVs; ?>

                    <?php echo $totalCVs === 1 ? 'CV found' : 'CVs found'; ?>

                </span>

            <?php endif; ?>

        </div>

        <?php if ($pageError): ?>

            <div class="error-state">

                <h3>Unable to load CVs</h3>

                <p>
                    We are currently unable to retrieve candidate
                    profiles. Please try again later.
                </p>

            </div>

        <?php elseif (empty($cvs)): ?>

            <div class="empty-state">

                <?php if ($search !== ''): ?>

                    <h3>No matching CVs found</h3>

                    <p>
                        We could not find any candidates matching
                        "<?php echo escape($search); ?>".
                        Try another name or programming language.
                    </p>

                    <a href="browse.php">
                        View all CVs
                    </a>

                <?php else: ?>

                    <h3>No CVs available yet</h3>

                    <p>
                        There are currently no candidate profiles
                        in the database. Please check again later.
                    </p>

                    <?php if ($isLoggedIn): ?>

                        <a href="add_cv.php">
                            Create your CV
                        </a>

                    <?php else: ?>

                        <a href="register.php">
                            Register to create a CV
                        </a>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        <?php else: ?>

            <div class="cv-grid">

                <?php foreach ($cvs as $cv): ?>

                    <?php

                    $fullName = trim((string) ($cv['full_name'] ?? ''));

                    $initial = 'A';

                    if ($fullName !== '') {
                        $initial = function_exists('mb_substr')
                            ? mb_strtoupper(mb_substr($fullName, 0, 1, 'UTF-8'), 'UTF-8')
                            : strtoupper(substr($fullName, 0, 1));
                    }

                    $education = trim((string) ($cv['education'] ?? ''));

                    $language = trim((string) ($cv['programming_language'] ?? ''));

                    $profile = trim((string) ($cv['profile'] ?? ''));

                    $profilePreview = $profile !== ''
                        ? $profile
                        : 'No professional profile has been added yet.';

                    $profilePreview = function_exists('mb_strlen')
                        ? (
                            mb_strlen($profilePreview, 'UTF-8') > 150
                                ? mb_substr($profilePreview, 0, 150, 'UTF-8') . '...'
                                : $profilePreview
                        )
                        : (
                            strlen($profilePreview) > 150
                                ? substr($profilePreview, 0, 150) . '...'
                                : $profilePreview
                        );

                    ?>

                    <article class="cv-card">

                        <div class="cv-card-top">

                            <div class="cv-avatar" aria-hidden="true">
                                <?php echo escape($initial); ?>
                            </div>

                            <div class="candidate-information">

                                <h3>
                                    <?php echo escape($fullName !== '' ? $fullName : 'Unnamed candidate'); ?>
                                </h3>

                                <span>
                                    Student / Graduate Profile
                                </span>

                            </div>

                        </div>

                        <div class="cv-detail">

                            <span class="cv-detail-label">
                                Education
                            </span>

                            <div class="cv-detail-value">

                                <?php echo escape($education !== '' ? $education : 'Not provided'); ?>

                            </div>

                        </div>

                        <div class="cv-detail">

                            <span class="cv-detail-label">
                                Key programming language
                            </span>

                            <div class="cv-detail-value">

                                <?php echo escape($language !== '' ? $language : 'Not provided'); ?>

                            </div>

                        </div>

                        <div class="cv-detail">

                            <span class="cv-detail-label">
                                Professional profile
                            </span>

                            <p class="profile-preview">
                                <?php echo escape($profilePreview); ?>
                            </p>

                        </div>

                        <a
                            href="view_cv.php?id=<?php echo (int) $cv['id']; ?>"
                            class="view-profile"
                        >
                            View full CV &rarr;
                        </a>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<footer class="site-footer">

    &copy; <?php echo date('Y'); ?> AstonCV.
    All rights reserved.

</footer>

</body>
</html>
