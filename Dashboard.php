
<?php

// ==========================================
// SESSION AND DATABASE
// ==========================================

require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/config/db.php";


// ==========================================
// CHECK LOGIN
// ==========================================

if (empty($_SESSION["user_id"])) {
    header("Location: Login.php");
    exit();
}


// ==========================================
// GET LOGGED-IN USER
// ==========================================

$userId = (int) $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT fullname FROM users WHERE id = ?"
);

if (!$stmt) {
    die("Database error.");
}

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {

    $_SESSION = [];
    session_destroy();

    header("Location: Login.php");
    exit();
}

$userName = htmlspecialchars(
    $user["fullname"],
    ENT_QUOTES,
    "UTF-8"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Campus Lost & Found Hub</title>

    <link rel="stylesheet"
          href="Dashboard.css?v=4">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>

<body>


<!-- ==========================================
     NAVIGATION BAR
=========================================== -->

<header class="navbar">

    <div class="logo">

        <i class="fa-solid fa-building-columns logo-icon"></i>

        <div class="logo-text">

            <span class="brand">CAMPUS</span>

            <span class="subbrand">
                LOST & FOUND HUB
            </span>

        </div>

    </div>


    <nav class="nav-links">

        <a href="Dashboard.php" class="active">
            Home
        </a>

        

        <a href="Found.html?type=found">
            Found Items
        </a>

        <a href="Report.html">
            Report Item
        </a>

        <a href="Dashboard.php">
            My Reports
        </a>

        <a href="Profile.php">
            Profile
        </a>

    </nav>


    <div class="user-profile">

        <i class="fa-solid fa-user"></i>

        <span>
            <?php echo $userName; ?>
        </span>

        <a href="Logout.php" class="logout-link">
            Logout
        </a>

    </div>

</header>


<!-- ==========================================
     HERO SECTION
=========================================== -->

<section class="hero-section">

    <div class="hero-overlay"></div>

    <div class="hero-content">

        <h1>
            Lost Something? Find It Here.
        </h1>

        <p>
            Report lost or found items and help return belongings to their owners.
        </p>


        <!-- REPORT BUTTONS -->

        <div class="action-buttons">


            <a
                href="Report.html?type=lost"
                class="btn btn-red">

                <span class="dot"></span>

                Report Lost Item

            </a>


            <a
                href="Found.html"
                class="btn btn-green">

                <span class="dot"></span>

                Report Found Item

            </a>


        </div>


        <!-- ==================================
             SEARCH FORM
        =================================== -->

        <form id="searchForm" class="search-bar">


            <div class="search-input-wrapper">

                <i class="fa-solid fa-magnifying-glass search-icon"></i>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search for lost or found items..."
                    maxlength="100">

            </div>


            <select
                id="categorySelect"
                class="select-box">

                <option value="">
                    All Categories
                </option>

            </select>


            <select
                id="locationSelect"
                class="select-box">

                <option value="">
                    All Locations
                </option>

            </select>


            <input
                type="date"
                id="dateInput"
                class="select-box date-box"
                aria-label="Date">


            <button
                type="submit"
                class="btn-search">

                Search

            </button>


            <button
                type="reset"
                class="btn-reset">

                Reset

            </button>


        </form>


        <span
            class="error"
            id="searchError">
        </span>

    </div>

</section>


<!-- ==========================================
     RECENT ITEMS
=========================================== -->

<section class="recent-items-container">

    <h2>Recent Items</h2>


    <p id="loadingMessage">
        Loading items...
    </p>


    <p
        id="dashboardMessage"
        aria-live="polite">
    </p>


    <!-- AJAX DATABASE RESULTS -->

    <div
        class="cards-grid"
        id="cardsGrid">
    </div>


    <!-- NO ITEMS MESSAGE -->

    <p
        id="emptyMessage"
        class="empty-message"
        hidden>
    </p>


</section>


<!-- ==========================================
     ITEM DETAILS MODAL
=========================================== -->

<div
    id="detailsModal"
    class="modal"
    hidden>


    <div class="modal-content">


        <button
            type="button"
            id="closeModal"
            class="close-modal">

            &times;

        </button>


        <h2 id="modalTitle">
            Item Details
        </h2>


        <div id="modalBody">

        </div>


    </div>

</div>


<!-- ==========================================
     FOOTER
=========================================== -->

<footer class="footer">

    <p>
        &copy; <?php echo date("Y"); ?>
        Campus Lost & Found Platform.
        All Rights Reserved.
    </p>

</footer>


<!-- DASHBOARD JAVASCRIPT -->

<script src="Dashboard.js?v=4" defer></script>


</body>

</html>
