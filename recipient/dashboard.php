<?php
session_start();

require_once dirname(__DIR__) . "/db.php";

if (
    !isset($_SESSION["user_logged_in"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "recipient" ||
    !isset($_SESSION["user_id"])
) {
    header("Location: ../Login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// Get recipient information
$stmt = $conn->prepare(
    "SELECT full_name, email FROM users
     WHERE user_id = ? AND account_status = 'active'
     AND role = 'recipient'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    session_unset();
    session_destroy();
    header("Location: ../Login.php");
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Count requests by status
$countStmt = $conn->prepare(
    "SELECT
        SUM(CASE WHEN request_status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN request_status = 'on_process' THEN 1 ELSE 0 END) AS on_process_count,
        SUM(CASE WHEN request_status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
        SUM(CASE WHEN request_status = 'delivered' THEN 1 ELSE 0 END) AS delivered_count
     FROM requests
     WHERE recipient_user_id = ?"
);

$countStmt->bind_param("i", $user_id);
$countStmt->execute();

$counts = $countStmt->get_result()->fetch_assoc();
$countStmt->close();

$pending = (int) ($counts["pending_count"] ?? 0);
$on_process = (int) ($counts["on_process_count"] ?? 0);
$rejected = (int) ($counts["rejected_count"] ?? 0);
$delivered = (int) ($counts["delivered_count"] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Recipient Dashboard | EqiCare</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f6fc;
    color: #263445;
}

/* Top header */
header {
    background: #1769aa;
    color: white;
    padding: 16px 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 3px 12px rgba(0,0,0,0.12);
}

.logo {
    margin: 0;
    color: white;
    font-size: 22px;
}

/* Hamburger button */
.menu-button {
    background: white;
    color: #1769aa;
    border: none;
    border-radius: 7px;
    padding: 9px 14px;
    font-size: 25px;
    cursor: pointer;
}

/* Side menu background */
.menu-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 1000;
}

/* Side menu */
.side-menu {
    position: fixed;
    top: 0;
    right: -300px;
    width: 280px;
    max-width: 85%;
    height: 100%;
    background: white;
    z-index: 1001;
    padding: 22px;
    box-shadow: -4px 0 15px rgba(0,0,0,0.15);
    transition: right 0.3s ease;
}

.side-menu.open {
    right: 0;
}

.menu-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #ddd;
    padding-bottom: 15px;
    margin-bottom: 18px;
}

.menu-heading h3 {
    color: #1769aa;
    margin: 0;
}

.close-menu {
    border: none;
    background: #eef4fa;
    color: #1769aa;
    font-size: 22px;
    border-radius: 6px;
    padding: 5px 11px;
    cursor: pointer;
}

.side-menu a,
.logout-menu-button {
    display: block;
    width: 100%;
    text-align: left;
    text-decoration: none;
    color: #263445;
    background: white;
    border: none;
    padding: 14px 12px;
    margin-bottom: 7px;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
}

.side-menu a:hover,
.logout-menu-button:hover {
    background: #eaf3fc;
    color: #1769aa;
}

/* Main content */
.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 20px;
}

.welcome {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 15px #ddd;
}

.welcome h2 {
    color: #1769aa;
    margin-top: 0;
}

/* Request status cards */
.section-title {
    color: #1769aa;
    margin-top: 30px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
    margin-top: 18px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 15px #ddd;
    border-left: 5px solid #1769aa;
}

.stat-card h3 {
    margin: 0 0 12px;
    color: #526477;
    font-size: 16px;
}

.stat-number {
    font-size: 30px;
    font-weight: bold;
    color: #1769aa;
}

/* Dashboard action cards */
.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 15px #ddd;
}

.card h3 {
    color: #1769aa;
}

.action-link {
    display: inline-block;
    padding: 11px 18px;
    background: #1769aa;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    margin-top: 8px;
}

.action-link:hover {
    background: #0d4f85;
}

/* Logout confirmation modal */
.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.55);
    z-index: 2000;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.modal-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    width: 100%;
    max-width: 360px;
    text-align: center;
}

.modal-box h3 {
    color: #1769aa;
}

.modal-button {
    padding: 10px 18px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}

.cancel-button {
    background: #ddd;
    color: #222;
}

.confirm-button {
    display: inline-block;
    background: #1769aa;
    color: white;
    text-decoration: none;
    margin-left: 8px;
}

@media (max-width: 600px) {
    header {
        padding: 14px;
    }

    .logo {
        font-size: 18px;
    }

    .container {
        margin: 15px auto;
        padding: 14px;
    }

    .welcome {
        padding: 20px;
    }
}
</style>
</head>

<body id="top">

<header>
    <h2 class="logo">EqiCare</h2>

    <button
        type="button"
        class="menu-button"
        onclick="openMenu()"
        aria-label="Open menu"
    >
        ☰
    </button>
</header>

<!-- Side menu overlay -->
<div
    class="menu-overlay"
    id="menuOverlay"
    onclick="closeMenu()"
></div>

<!-- Side menu -->
<nav class="side-menu" id="sideMenu">

    <div class="menu-heading">
        <h3>EqiCare Menu</h3>

        <button
            type="button"
            class="close-menu"
            onclick="closeMenu()"
            aria-label="Close menu"
        >
            ×
        </button>
    </div>

    <a href="dashboard.php">Home</a>
    <a href="my_requests.php">My Requests</a>
    <a href="my_profile.php" onclick="closeMenu()">My Profile</a>

    <button
        type="button"
        class="logout-menu-button"
        onclick="closeMenu(); showLogoutModal();"
    >
        Logout
    </button>

</nav>

<main class="container">

    <!-- Welcome and profile section -->
    <section class="welcome" id="profile">

        <h2>
            Welcome, <?= htmlspecialchars($user["full_name"]) ?>!
        </h2>

        <p>Welcome to your EqiCare Recipient Account.</p>

        <p>
            <strong>Account Status:</strong> Active
        </p>

    </section>

    <!-- Request status summary -->
    <h2 class="section-title">My Request Summary</h2>

    <section class="stats">

        <div class="stat-card">
            <h3>Pending</h3>
            <div class="stat-number"><?= $pending ?></div>
        </div>

        <div class="stat-card">
            <h3>On Process</h3>
            <div class="stat-number"><?= $on_process ?></div>
        </div>

        <div class="stat-card">
            <h3>Rejected</h3>
            <div class="stat-number"><?= $rejected ?></div>
        </div>

        <div class="stat-card">
            <h3>Delivered</h3>
            <div class="stat-number"><?= $delivered ?></div>
        </div>

    </section>

    <!-- Dashboard options -->
    <h2 class="section-title">Dashboard Options</h2>

    <section class="cards">

        <div class="card">
            <h3>Request Medical Items</h3>
            <p>Request medical equipment and essential items.</p>

            <a href="request_item.php" class="action-link">
                Request Now
            </a>
        </div>

        <div class="card">
            <h3>My Requests</h3>
            <p>View and track your submitted requests.</p>

            <a href="my_requests.php" class="action-link">
                View My Requests
            </a>
        </div>

        <div class="card">
            <h3>My Profile</h3>
            <p>View your recipient account information above.</p>

            <a href="my_profile.php" class="action-link">
                View Profile
            </a>
        </div>

    </section>

</main>

<!-- Logout confirmation modal -->
<div class="modal" id="logoutModal">

    <div class="modal-box">

        <h3>Are You Sure?</h3>

        <p>Are you sure you want to logout?</p>

        <button
            type="button"
            class="modal-button cancel-button"
            onclick="closeLogoutModal()"
        >
            Cancel
        </button>

        <a
            href="../Logout.php"
            class="modal-button confirm-button"
        >
            Confirm
        </a>

    </div>

</div>

<script>
function openMenu() {
    document.getElementById("sideMenu").classList.add("open");
    document.getElementById("menuOverlay").style.display = "block";
}

function closeMenu() {
    document.getElementById("sideMenu").classList.remove("open");
    document.getElementById("menuOverlay").style.display = "none";
}

function showLogoutModal() {
    document.getElementById("logoutModal").style.display = "flex";
}

function closeLogoutModal() {
    document.getElementById("logoutModal").style.display = "none";
}

// Close side menu or modal with Escape key
document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        closeMenu();
        closeLogoutModal();
    }
});
</script>

</body>
</html>