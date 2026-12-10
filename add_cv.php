
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

require_login();

/*
|--------------------------------------------------------------------------
| AstonCV - Create CV
|--------------------------------------------------------------------------
| Security measures:
| 1. Login authentication
| 2. Session user ID validation
| 3. CSRF protection
| 4. Server-side input validation
| 5. Prepared SQL statements
| 6. HTML output escaping
| 7. Database transactions
|--------------------------------------------------------------------------
*/

// Confirm that the session contains a valid user ID.
$userId = filter_var(
    $_SESSION['user_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($userId === false) {
    header('Location: login.php');
    exit;
}

// Escape output before displaying user-submitted information.
function add_cv_escape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Initialise form values.
$errors = [];

$education = '';
$programming_language = '';
$profile = '';

$link_titles = ['', '', '', '', ''];
$link_urls = ['', '', '', '', ''];

// Process form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    |--------------------------------------------------------------------------
    | CSRF validation
    |--------------------------------------------------------------------------
    */

    $submittedToken = $_POST['csrf_token'] ?? null;

    if (
        !is_string($submittedToken) ||
        !verify_csrf_token()
    ) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {

        /*
        |--------------------------------------------------------------------------
        | Validate core form fields
        |--------------------------------------------------------------------------
        */

        $educationInput = $_POST['education'] ?? '';
        $languageInput = $_POST['programming_language'] ?? '';
        $profileInput = $_POST['profile'] ?? '';

        if (
            !is_string($educationInput) ||
            !is_string($languageInput) ||
            !is_string($profileInput)
        ) {
            $errors[] = 'Invalid information submitted. Please check your entries.';
        } else {
            $education = trim($educationInput);
            $programming_language = trim($languageInput);
            $profile = trim($profileInput);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate portfolio link arrays
        |--------------------------------------------------------------------------
        */

        $submittedTitles = $_POST['link_title'] ?? [];
        $submittedUrls = $_POST['link_url'] ?? [];

        $validLinkArrays =
            is_array($submittedTitles) &&
            is_array($submittedUrls) &&
            array_is_list($submittedTitles) &&
            array_is_list($submittedUrls) &&
            count($submittedTitles) <= 5 &&
            count($submittedUrls) <= 5 &&
            count($submittedTitles) === count($submittedUrls);

        if (!$validLinkArrays) {
            $errors[] = 'Invalid link information. Please submit no more than five links.';
        } else {

            for ($i = 0; $i < count($submittedTitles); $i++) {

                if (
                    !is_string($submittedTitles[$i]) ||
                    !is_string($submittedUrls[$i])
                ) {
                    $errors[] = 'Invalid link information submitted.';
                    break;
                }
            }

            // Only process link values if their types are valid.
            if (empty($errors)) {
                for ($i = 0; $i < count($submittedTitles); $i++) {
                    $link_titles[$i] = trim($submittedTitles[$i]);
                    $link_urls[$i] = trim($submittedUrls[$i]);
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Education validation
        |--------------------------------------------------------------------------
        */

        if (
            $education === '' ||
            strlen($education) > 10000
        ) {
            $errors[] = 'Please enter your education details (maximum 10,000 characters).';
        }

        /*
        |--------------------------------------------------------------------------
        | Programming language validation
        |--------------------------------------------------------------------------
        */

        if (
            $programming_language === '' ||
            strlen($programming_language) > 100
        ) {
            $errors[] = 'Please enter a key programming language (maximum 100 characters).';
        }

        /*
        |--------------------------------------------------------------------------
        | Professional profile validation
        |--------------------------------------------------------------------------
        */

        if (
            $profile === '' ||
            strlen($profile) > 5000
        ) {
            $errors[] = 'Please enter your professional profile (maximum 5,000 characters).';
        }

        /*
        |--------------------------------------------------------------------------
        | Portfolio link validation
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            for ($i = 0; $i < 5; $i++) {

                $title = $link_titles[$i];
                $url = $link_urls[$i];

                // Both fields may be left empty.
                if ($title === '' && $url === '') {
                    continue;
                }

                // Both fields must be completed together.
                if ($title === '' || $url === '') {
                    $errors[] = 'Please complete both the title and URL for each portfolio link.';
                    break;
                }

                if (strlen($title) > 100) {
                    $errors[] = 'Each link title must be no longer than 100 characters.';
                    break;
                }

                if (strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL)) {
                    $errors[] = 'Please enter a valid website URL for each link.';
                    break;
                }

                $scheme = strtolower(
                    parse_url($url, PHP_URL_SCHEME) ?? ''
                );

                if (!in_array($scheme, ['http', 'https'], true)) {
                    $errors[] = 'Portfolio links must use HTTP or HTTPS.';
                    break;
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Check whether the user already has a CV
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            try {

                $checkStmt = $pdo->prepare(
                    'SELECT id FROM cvs WHERE user_id = :user_id LIMIT 1'
                );

                $checkStmt->execute([
                    ':user_id' => $userId
                ]);

                if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
                    $errors[] = 'You already have a CV. Please use the edit option on your dashboard to update it.';
                }

            } catch (PDOException $e) {

                error_log('AstonCV existing CV check error: ' . $e->getMessage());

                $errors[] = 'Unable to check your CV details. Please try again.';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Save CV and portfolio links
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            try {

                $pdo->beginTransaction();

                // Insert the main CV information.
                $cvStmt = $pdo->prepare("
                    INSERT INTO cvs
                    (
                        user_id,
                        education,
                        programming_language,
                        profile
                    )
                    VALUES
                    (
                        :user_id,
                        :education,
                        :programming_language,
                        :profile
                    )
                ");

                $cvStmt->execute([
                    ':user_id' => $userId,
                    ':education' => $education,
                    ':programming_language' => $programming_language,
                    ':profile' => $profile
                ]);

                $cvId = $pdo->lastInsertId();

                // Prepare the portfolio link insert statement.
                $linkStmt = $pdo->prepare("
                    INSERT INTO cv_links
                    (
                        cv_id,
                        link_title,
                        link_url
                    )
                    VALUES
                    (
                        :cv_id,
                        :link_title,
                        :link_url
                    )
                ");

                // Insert completed portfolio links.
                for ($i = 0; $i < 5; $i++) {

                    if (
                        $link_titles[$i] !== '' &&
                        $link_urls[$i] !== ''
                    ) {

                        $linkStmt->execute([
                            ':cv_id' => $cvId,
                            ':link_title' => $link_titles[$i],
                            ':link_url' => $link_urls[$i]
                        ]);
                    }
                }

                // Commit only after all database operations succeed.
                $pdo->commit();

                // Generate a new CSRF token after successful submission.
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: dashboard.php?cv_created=1');
                exit;

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('AstonCV CV creation error: ' . $e->getMessage());

                $errors[] = 'Unable to save your CV. Please try again.';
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

    <title>Create Your CV | AstonCV</title>

    <meta
        name="description"
        content="Create your professional AstonCV profile and share your education, skills and portfolio."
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

            <a href="index.php">Home</a>

            <a href="browse.php">Browse CVs</a>

            <a href="dashboard.php">Dashboard</a>

            <form
                action="logout.php"
                method="POST"
                style="display: inline;"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo add_cv_escape($_SESSION['csrf_token'] ?? ''); ?>"
                >

                <button type="submit" class="btn btn-outline">
                    Log Out
                </button>

            </form>

        </nav>

    </div>

</header>


<main class="section">

    <div class="container">

        <div class="section-heading">

            <span class="eyebrow">Professional profile</span>

            <h1>Create Your CV</h1>

            <p>
                Build your professional profile by adding your education,
                key programming language, skills and portfolio links.
            </p>

        </div>


        <?php if (!empty($errors)): ?>

            <div class="alert alert-error" role="alert">

                <strong>Please correct the following:</strong>

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li><?php echo add_cv_escape($error); ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            action="add_cv.php"
            class="form-card"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo add_cv_escape($_SESSION['csrf_token'] ?? ''); ?>"
            >


            <div class="form-group">

                <label for="education">
                    Education
                </label>

                <textarea
                    id="education"
                    name="education"
                    rows="5"
                    maxlength="10000"
                    required
                    placeholder="Describe your qualifications, courses and education..."
                ><?php echo add_cv_escape($education); ?></textarea>

            </div>


            <div class="form-group">

                <label for="programming_language">
                    Key Programming Language
                </label>

                <input
                    type="text"
                    id="programming_language"
                    name="programming_language"
                    maxlength="100"
                    required
                    value="<?php echo add_cv_escape($programming_language); ?>"
                    placeholder="e.g. PHP, JavaScript, Python"
                >

            </div>


            <div class="form-group">

                <label for="profile">
                    Professional Profile
                </label>

                <textarea
                    id="profile"
                    name="profile"
                    rows="6"
                    maxlength="5000"
                    required
                    placeholder="Introduce yourself, your skills, experience and professional interests..."
                ><?php echo add_cv_escape($profile); ?></textarea>

            </div>


            <div class="form-section">

                <h2>Portfolio and Website Links</h2>

                <p>
                    Add up to five links to your work, such as GitHub,
                    LinkedIn or a personal portfolio. These links are optional.
                </p>


                <?php for ($i = 0; $i < 5; $i++): ?>

                    <div class="form-group">

                        <label for="link_title_<?php echo $i; ?>">
                            Link <?php echo $i + 1; ?> Title
                        </label>

                        <input
                            type="text"
                            id="link_title_<?php echo $i; ?>"
                            name="link_title[]"
                            maxlength="100"
                            value="<?php echo add_cv_escape($link_titles[$i]); ?>"
                            placeholder="e.g. GitHub Portfolio"
                        >


                        <label for="link_url_<?php echo $i; ?>">
                            Link <?php echo $i + 1; ?> URL
                        </label>

                        <input
                            type="url"
                            id="link_url_<?php echo $i; ?>"
                            name="link_url[]"
                            maxlength="255"
                            value="<?php echo add_cv_escape($link_urls[$i]); ?>"
                            placeholder="https://example.com"
                        >

                    </div>

                <?php endfor; ?>

            </div>


            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    Save My CV
                </button>

                <a href="dashboard.php" class="btn btn-outline">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</main>


<footer class="site-footer">

    <div class="container">

        <p>&copy; 2026 AstonCV. All rights reserved.</p>

    </div>

</footer>

</body>

</html>
