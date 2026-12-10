
<?php
require_once __DIR__ . '/includes/auth.php';

$isLoggedIn = !empty($_SESSION['user_id']);
$currentPage = basename($_SERVER['PHP_SELF']);

function escapeOutput($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Discover student and graduate CVs, explore skills and create your professional profile with AstonCV.">

    <title>AstonCV | Discover Talent. Showcase Potential.</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        :root {
            --navy: #172b52;
            --navy-dark: #10213f;
            --blue: #2864d8;
            --blue-dark: #1d4fb3;
            --teal: #32b8aa;
            --text: #29384e;
            --muted: #68768a;
            --light: #f5f8fc;
            --border: #e5eaf1;
            --white: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            background: var(--white);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.6;
        }

        img {
            display: block;
            max-width: 100%;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button,
        input {
            font: inherit;
        }

        .container {
            width: min(1160px, 90%);
            margin: 0 auto;
        }

        /* HEADER */

        .site-header {
            position: relative;
            z-index: 5;
            background: #ffffff;
            border-bottom: 1px solid var(--border);
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
            min-height: 78px;
        }

        .logo {
            flex-shrink: 0;
            color: var(--navy);
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -1.2px;
        }

        .logo span {
            color: var(--blue);
        }

        .main-nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }

        .main-nav a,
        .logout-button {
            padding: 10px 13px;
            border: 0;
            border-radius: 5px;
            background: transparent;
            color: #42516a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .main-nav a:hover,
        .logout-button:hover {
            background: #f0f4fb;
            color: var(--blue);
        }

        .main-nav a.active {
            color: var(--blue);
        }

        .main-nav .nav-register {
            padding: 11px 18px;
            background: var(--blue);
            color: #ffffff;
        }

        .main-nav .nav-register:hover {
            background: var(--blue-dark);
            color: #ffffff;
        }

        .logout-form {
            display: inline;
            margin: 0;
        }

        /* STATUS MESSAGE */

        .status-message {
            margin: 18px auto;
            padding: 13px 17px;
            border: 1px solid #b9d9f4;
            border-radius: 6px;
            background: #f0f7ff;
            color: #174b80;
            font-size: 14px;
        }

        /* HERO */

        .hero {
            position: relative;
            display: flex;
            align-items: center;
            min-height: 510px;
            overflow: hidden;
            background:
                linear-gradient(
                    90deg,
                    rgba(13, 29, 55, 0.88) 0%,
                    rgba(13, 29, 55, 0.69) 48%,
                    rgba(13, 29, 55, 0.12) 100%
                ),
                url("https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=2000&q=85")
                center 42% / cover no-repeat;
        }

        .hero-inner {
            position: relative;
            z-index: 1;
            width: min(1160px, 90%);
            margin: 0 auto;
            padding: 90px 0;
        }

        .hero-content {
            max-width: 650px;
        }

        .hero-eyebrow {
            margin: 0 0 17px;
            color: #9ce8df;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .hero h1 {
            margin: 0 0 22px;
            color: #ffffff;
            font-size: clamp(42px, 5.5vw, 66px);
            font-weight: 800;
            line-height: 1.08;
            letter-spacing: -2px;
        }

        .hero h1 span {
            color: #79d9ce;
        }

        .hero-description {
            max-width: 560px;
            margin: 0;
            color: #e6edf7;
            font-size: 16px;
            line-height: 1.85;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 13px;
            margin-top: 32px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 47px;
            padding: 12px 23px;
            border: 1px solid transparent;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 700;
            transition: 0.2s ease;
        }

        .button-primary {
            background: var(--blue);
            color: #ffffff;
        }

        .button-primary:hover {
            background: var(--blue-dark);
            transform: translateY(-2px);
        }

        .button-light {
            background: #ffffff;
            color: var(--navy);
        }

        .button-light:hover {
            background: #eaf0fa;
            transform: translateY(-2px);
        }

        .button-outline {
            border-color: rgba(255,255,255,0.75);
            color: #ffffff;
        }

        .button-outline:hover {
            background: rgba(255,255,255,0.13);
        }

        /* INTRODUCTION */

        .intro-section {
            padding: 85px 0 65px;
            text-align: center;
        }

        .section-label {
            margin: 0 0 12px;
            color: #168b83;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .section-title {
            margin: 0 0 17px;
            color: var(--navy);
            font-size: clamp(28px, 3.2vw, 37px);
            font-weight: 750;
            line-height: 1.2;
            letter-spacing: -0.8px;
        }

        .section-description {
            max-width: 690px;
            margin: 0 auto;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.85;
        }

        /* SEARCH */

        .search-section {
            padding: 0 0 75px;
        }

        .search-panel {
            display: flex;
            align-items: flex-end;
            gap: 15px;
            max-width: 900px;
            margin: 0 auto;
            padding: 22px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: #ffffff;
            box-shadow: 0 8px 28px rgba(24, 44, 79, 0.07);
        }

        .search-field {
            flex: 1;
            min-width: 0;
        }

        .search-field label {
            display: block;
            margin-bottom: 8px;
            color: var(--navy);
            font-size: 13px;
            font-weight: 700;
        }

        .search-field input {
            width: 100%;
            min-height: 46px;
            padding: 11px 14px;
            border: 1px solid #d8e0eb;
            border-radius: 5px;
            background: #ffffff;
            color: var(--text);
            font-size: 14px;
        }

        .search-field input:focus {
            border-color: var(--blue);
            outline: 2px solid rgba(40, 100, 216, 0.14);
        }

        .search-field input::placeholder {
            color: #929dad;
        }

        .search-submit {
            min-height: 46px;
            padding: 11px 25px;
            border: 0;
            border-radius: 5px;
            background: var(--blue);
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .search-submit:hover {
            background: var(--blue-dark);
        }

        /* FEATURE SECTIONS */

        .feature-section {
            padding: 78px 0;
        }

        .feature-section.alternate {
            background: var(--light);
        }

        .feature-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 75px;
        }

        .feature-layout.reverse .feature-image {
            order: 2;
        }

        .feature-layout.reverse .feature-content {
            order: 1;
        }

        .feature-image {
            min-width: 0;
        }

        .feature-image img {
            width: 100%;
            height: 390px;
            border-radius: 5px;
            object-fit: cover;
            object-position: center;
        }

        .feature-content {
            min-width: 0;
        }

        .feature-content .section-title {
            margin-bottom: 17px;
        }

        .feature-description {
            margin: 0;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.9;
        }

        .feature-list {
            display: grid;
            gap: 16px;
            margin: 25px 0 28px;
            padding: 0;
            list-style: none;
        }

        .feature-list li {
            position: relative;
            padding-left: 25px;
            color: #46566e;
            font-size: 14px;
            line-height: 1.7;
        }

        .feature-list li::before {
            position: absolute;
            top: 1px;
            left: 0;
            color: var(--teal);
            font-size: 17px;
            font-weight: 800;
            content: "✓";
        }

        /* FINAL CALL TO ACTION */

        .cta-section {
            padding: 75px 0;
            background: #ffffff;
        }

        .cta-panel {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 35px;
            padding: 43px 48px;
            border: 1px solid #e1eaf8;
            border-radius: 6px;
            background: #f3f7fd;
        }

        .cta-content {
            max-width: 680px;
        }

        .cta-panel h2 {
            margin: 0 0 12px;
            color: var(--navy);
            font-size: 29px;
            line-height: 1.3;
        }

        .cta-panel p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .cta-panel .button {
            flex-shrink: 0;
        }

        /* FOOTER */

        .site-footer {
            padding: 28px 0;
            border-top: 1px solid rgba(255,255,255,0.08);
            background: var(--navy-dark);
            color: #dce5f2;
        }

        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .footer-logo {
            color: #ffffff;
            font-size: 21px;
            font-weight: 800;
        }

        .footer-logo span {
            color: #75d8ce;
        }

        .footer-copy {
            margin: 0;
            color: #c4d0e1;
            font-size: 12px;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            .feature-layout {
                gap: 38px;
            }

            .feature-image img {
                height: 330px;
            }

            .cta-panel {
                padding: 35px;
            }
        }

        @media (max-width: 700px) {
            .header-inner {
                flex-direction: column;
                align-items: flex-start;
                justify-content: center;
                gap: 10px;
                padding: 15px 0;
            }

            .main-nav {
                width: 100%;
                justify-content: flex-start;
                flex-wrap: wrap;
                gap: 3px;
            }

            .main-nav a,
            .logout-button {
                padding: 9px 10px;
                font-size: 12px;
            }

            .hero {
                min-height: 470px;
                background-position: center;
            }

            .hero-inner {
                padding: 75px 0;
            }

            .hero h1 {
                font-size: 45px;
            }

            .intro-section {
                padding: 65px 0 45px;
            }

            .search-section {
                padding-bottom: 55px;
            }

            .search-panel {
                flex-direction: column;
                align-items: stretch;
            }

            .search-submit {
                width: 100%;
            }

            .feature-section {
                padding: 60px 0;
            }

            .feature-layout {
                grid-template-columns: 1fr;
                gap: 28px;
            }

            .feature-layout.reverse .feature-image,
            .feature-layout.reverse .feature-content {
                order: initial;
            }

            .feature-image img {
                height: 320px;
            }

            .cta-panel {
                flex-direction: column;
                align-items: flex-start;
                padding: 30px 25px;
            }
        }

        @media (max-width: 450px) {
            .container,
            .hero-inner {
                width: 88%;
            }

            .hero {
                min-height: 450px;
            }

            .hero h1 {
                font-size: 37px;
                letter-spacing: -1px;
            }

            .hero-description {
                font-size: 14px;
            }

            .hero-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .hero-actions .button {
                width: 100%;
            }

            .section-title {
                font-size: 28px;
            }

            .feature-image img {
                height: 255px;
            }

            .cta-panel h2 {
                font-size: 25px;
            }

            .footer-inner {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        /* ACCESSIBILITY */

        a:focus-visible,
        button:focus-visible,
        input:focus-visible {
            outline: 3px solid var(--teal);
            outline-offset: 3px;
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            *,
            *::before,
            *::after {
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>

<header class="site-header">
    <div class="container header-inner">

        <a href="index.php" class="logo" aria-label="AstonCV homepage">
            Aston<span>CV</span>
        </a>

        <nav class="main-nav" aria-label="Main navigation">

            <a href="index.php"
               class="<?= $currentPage === 'index.php' ? 'active' : '' ?>"
               <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>
                Home
            </a>

            <a href="browse.php"
               class="<?= $currentPage === 'browse.php' ? 'active' : '' ?>">
                Browse CVs
            </a>

            <?php if ($isLoggedIn): ?>

                <a href="dashboard.php"
                   class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    Dashboard
                </a>

                <form action="logout.php" method="POST" class="logout-form">
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= escapeOutput($_SESSION['csrf_token'] ?? '') ?>">

                    <button type="submit" class="logout-button">
                        Logout
                    </button>
                </form>

            <?php else: ?>

                <a href="register.php">Register</a>

                <a href="login.php" class="nav-register">
                    Login
                </a>

            <?php endif; ?>

        </nav>
    </div>
</header>


<main>

    <?php if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1'): ?>
        <div class="container">
            <div class="status-message" role="status">
                You have successfully logged out. Thank you for visiting AstonCV.
            </div>
        </div>
    <?php endif; ?>


    <!-- HERO -->

    <section class="hero">
        <div class="hero-inner">

            <div class="hero-content">

                <p class="hero-eyebrow">
                    The AstonCV CV Directory
                </p>

                <h1>
                    Discover Talent.
                    <span>Showcase Potential.</span>
                </h1>

                <p class="hero-description">
                    Explore student and graduate CVs, discover
                    educational backgrounds and learn more about
                    individual skills and experience. AstonCV brings
                    professional profiles together in one accessible
                    directory.
                </p>

                <div class="hero-actions">

                    <a href="browse.php" class="button button-primary">
                        Explore CVs
                    </a>

                    <?php if ($isLoggedIn): ?>

                        <a href="dashboard.php" class="button button-outline">
                            Manage My CV
                        </a>

                    <?php else: ?>

                        <a href="register.php" class="button button-light">
                            Create Your Profile
                        </a>

                    <?php endif; ?>

                </div>
            </div>

        </div>
    </section>


    <!-- INTRODUCTION -->

    <section class="intro-section">
        <div class="container">

            <p class="section-label">
                Welcome to AstonCV
            </p>

            <h2 class="section-title">
                A Place to Discover Skills and Potential
            </h2>

            <p class="section-description">
                AstonCV connects candidate profiles with people
                looking to discover talent. Browse CVs, explore
                educational backgrounds and showcase your own
                professional experience.
            </p>

        </div>
    </section>


    <!-- SEARCH -->

    <section class="search-section">
        <div class="container">

            <form action="browse.php" method="GET" class="search-panel">

                <div class="search-field">

                    <label for="candidate-search">
                        Search candidate CVs
                    </label>

                    <input
                        type="search"
                        id="candidate-search"
                        name="search"
                        maxlength="100"
                        placeholder="Enter a candidate name or programming language..."
                    >

                </div>

                <button type="submit" class="search-submit">
                    Search CVs
                </button>

            </form>

        </div>
    </section>


    <!-- FEATURE 1: BROWSE CVs -->

    <section class="feature-section">
        <div class="container">

            <div class="feature-layout">

                <div class="feature-image">
                    <img
                        src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1100&q=85"
                        alt="Students collaborating around a table"
                        loading="lazy"
                    >
                </div>

                <div class="feature-content">

                    <p class="section-label">
                        Explore the directory
                    </p>

                    <h2 class="section-title">
                        Discover Candidate CVs
                    </h2>

                    <p class="feature-description">
                        Explore a directory of student and graduate
                        profiles. Learn about candidates' education,
                        skills and professional backgrounds through
                        their individual CVs.
                    </p>

                    <ul class="feature-list">
                        <li>Browse available candidate profiles.</li>
                        <li>Explore educational backgrounds and skills.</li>
                        <li>View full CV information and portfolio links.</li>
                    </ul>

                    <a href="browse.php" class="button button-primary">
                        Browse Candidate CVs
                    </a>

                </div>

            </div>

        </div>
    </section>


    <!-- FEATURE 2: SEARCH -->

    <section class="feature-section alternate">
        <div class="container">

            <div class="feature-layout reverse">

                <div class="feature-image">
                    <img
                        src="https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1100&q=85"
                        alt="Professionals discussing information during a meeting"
                        loading="lazy"
                    >
                </div>

                <div class="feature-content">

                    <p class="section-label">
                        Find relevant profiles
                    </p>

                    <h2 class="section-title">
                        Search for Skills and Experience
                    </h2>

                    <p class="feature-description">
                        Find candidate profiles using the search
                        functionality. Search by name or programming
                        language to help identify relevant CVs
                        within the directory.
                    </p>

                    <ul class="feature-list">
                        <li>Search using a candidate's name.</li>
                        <li>Search by key programming language.</li>
                        <li>Open individual profiles to view more information.</li>
                    </ul>

                    <a href="browse.php" class="button button-primary">
                        Search the Directory
                    </a>

                </div>

            </div>

        </div>
    </section>


    <!-- FEATURE 3: CREATE A PROFILE -->

    <section class="feature-section">
        <div class="container">

            <div class="feature-layout">

                <div class="feature-image">
                    <img
                        src="https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=1100&q=85"
                        alt="Colleagues working together in a professional office"
                        loading="lazy"
                    >
                </div>

                <div class="feature-content">

                    <p class="section-label">
                        For students and graduates
                    </p>

                    <h2 class="section-title">
                        Build and Manage Your CV Profile
                    </h2>

                    <p class="feature-description">
                        Create your AstonCV account and build a
                        professional profile. Present your education,
                        programming skills, personal profile and
                        relevant website links in one place.
                    </p>

                    <ul class="feature-list">
                        <li>Register for your own AstonCV account.</li>
                        <li>Add your education and professional information.</li>
                        <li>Access your dashboard to manage your CV.</li>
                    </ul>

                    <a
                        href="<?= $isLoggedIn ? 'dashboard.php' : 'register.php' ?>"
                        class="button button-primary"
                    >
                        <?= $isLoggedIn ? 'Go to My Dashboard' : 'Create Your Profile' ?>
                    </a>

                </div>

            </div>

        </div>
    </section>


    <!-- FINAL CALL TO ACTION -->

    <section class="cta-section">
        <div class="container">

            <div class="cta-panel">

                <div class="cta-content">

                    <h2>
                        Start Exploring AstonCV
                    </h2>

                    <p>
                        Discover candidate profiles, explore
                        educational backgrounds and showcase
                        your own skills and experience.
                    </p>

                </div>

                <a href="browse.php" class="button button-primary">
                    Explore CVs
                </a>

            </div>

        </div>
    </section>

</main>


<!-- FOOTER -->

<footer class="site-footer">
    <div class="container footer-inner">

        <a href="index.php" class="footer-logo">
            Aston<span>CV</span>
        </a>

        <p class="footer-copy">
            &copy; <?= date('Y') ?> AstonCV. All rights reserved.
        </p>

    </div>
</footer>

</body>
</html>
