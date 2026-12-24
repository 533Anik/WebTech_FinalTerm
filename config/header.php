<?php if (!isset($title)) exit; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> · Campus Lost &amp; Found</title>
    <link rel="stylesheet" href="Style.css">
    <?php if ($title === 'Dashboard'): ?>
        <link rel="stylesheet" href="Dashboard.css">
        <script defer src="Dashboard.js"></script>
    <?php else: ?>
        <script defer src="Account.js"></script>
    <?php endif; ?>
</head>
<body>
<header>
    <div class="wrap topbar">
        <a class="brand" href="index.php">
            <svg width="38" height="38" viewBox="0 0 36 36" aria-hidden="true">
                <rect width="36" height="36" rx="11" fill="#086653"/>
                <path d="M18 29Q8 18 9 14a9 9 0 1 1 18 0Q28 18 18 29" fill="#c9f592"/>
                <path d="m14 15 3 3 5-6" stroke="#085746" stroke-width="2.4" fill="none"/>
            </svg>
            Campus Lost &amp; Found
        </a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <nav aria-label="Main">
                <a href="Dashboard.php" <?= $title === 'Dashboard' && !$mine ? 'aria-current="page"' : '' ?>>Dashboard</a>
                <a href="Dashboard.php?mine=1" <?= !empty($mine) ? 'aria-current="page"' : '' ?>>My reports</a>
                <a href="Profile.php" <?= $title === 'Profile' ? 'aria-current="page"' : '' ?>>Profile</a>
            </nav>
            <form action="Logout.php" method="post">
                <?php csrfField(); ?>
                <button class="outline">Log out</button>
            </form>
        <?php else: ?>
            <span class="university">American International University-Bangladesh</span>
        <?php endif; ?>
    </div>
</header>
