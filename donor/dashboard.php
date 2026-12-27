<?php
session_start();

require_once dirname(__DIR__) . "/db.php";

// Check donor login
if (
    !isset($_SESSION["user_logged_in"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "donor" ||
    !isset($_SESSION["user_id"])
) {
    header("Location: ../Login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Get donor information
$stmt = $conn->prepare(
    "SELECT full_name, email, account_status
     FROM users
     WHERE user_id = ? AND role = 'donor'
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || $user["account_status"] !== "active") {
    session_unset();
    session_destroy();
    header("Location: ../Login.php");
    exit;
}

$full_name = htmlspecialchars($user["full_name"]);
$email = htmlspecialchars($user["email"]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Donor Dashboard | EqiCare</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f6fc;
    color: #263445;
}

/* Header */
.header {
    background: #ffffff;
    padding: 18px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.logo {
    color: #1769aa;
    font-size: 25px;
    font-weight: bold;
}

.menu-btn {
    background: #1769aa;
    color: white;
    border: none;
    padding: 10px 15px;
    font-size: 23px;
    border-radius: 7px;
    cursor: pointer;
}

/* Sidebar */
.overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 10;
}

.sidebar {
    position: fixed;
    top: 0;
    right: -290px;
    width: 270px;
    height: 100%;
    background: white;
    z-index: 11;
    padding: 25px 20px;
    transition: 0.3s;
    box-shadow: -3px 0 12px rgba(0,0,0,0.12);
}

.sidebar.active {
    right: 0;
}

.overlay.active {
    display: block;
}

.close-btn {
    display: block;
    margin-left: auto;
    border: none;
    background: none;
    font-size: 28px;
    cursor: pointer;
}

.sidebar h2 {
    color: #1769aa;
    margin: 15px 0 25px;
}

.sidebar a,
.sidebar .coming-soon {
    display: block;
    padding: 13px 12px;
    margin-bottom: 7px;
    text-decoration: none;
    color: #263445;
    border-radius: 7px;
    font-size: 15px;
}

.sidebar a:hover {
    background: #e7f2fc;
    color: #1769aa;
}

.coming-soon {
    color: #999 !important;
    cursor: default;
}

.sidebar .logout-link {
    color: #dc3545;
}

/* Main */
.container {
    max-width: 1150px;
    margin: 35px auto;
    padding: 0 20px;
}

.welcome {
    margin-bottom: 30px;
}

.welcome h1 {
    color: #1769aa;
    margin-bottom: 10px;
}

.welcome p {
    color: #687789;
    line-height: 1.6;
}

/* Dashboard Cards */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
}

.dashboard-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
    border-top: 4px solid #1769aa;
    transition: 0.2s;
}

.dashboard-card:hover {
    transform: translateY(-4px);
}

.card-icon {
    font-size: 32px;
    margin-bottom: 15px;
}

.dashboard-card h3 {
    color: #1769aa;
    margin-bottom: 12px;
}

.dashboard-card p {
    color: #687789;
    line-height: 1.6;
    font-size: 14px;
}

.card-btn {
    display: inline-block;
    margin-top: 18px;
    padding: 10px 16px;
    background: #1769aa;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 14px;
}

.card-btn:hover {
    background: #105184;
}

/* Profile */
.profile-section {
    background: white;
    margin-top: 30px;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.profile-section h2 {
    color: #1769aa;
    margin-bottom: 20px;
}

.profile-info {
    padding: 13px 0;
    border-bottom: 1px solid #e5eaf0;
}

.profile-info:last-child {
    border-bottom: none;
}

.profile-info strong {
    display: inline-block;
    min-width: 110px;
}

/* Footer */
.footer {
    text-align: center;
    padding: 25px;
    color: #7b8794;
    margin-top: 30px;
}

/* Logout Modal */
.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 20;
    justify-content: center;
    align-items: center;
    padding: 15px;
}

.modal.show {
    display: flex;
}

.modal-content {
    background: white;
    padding: 30px;
    width: 100%;
    max-width: 380px;
    border-radius: 12px;
    text-align: center;
}

.modal-content h2 {
    color: #1769aa;
    margin-bottom: 12px;
}

.modal-content p {
    color: #687789;
    margin-bottom: 22px;
}

.modal-buttons {
    display: flex;
    justify-content: center;
    gap: 12px;
}

.modal-buttons button,
.modal-buttons a {
    border: none;
    padding: 11px 20px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

.cancel-btn {
    background: #e5eaf0;
    color: #263445;
}

.confirm-btn {
    background: #dc3545;
    color: white;
}

@media(max-width: 600px) {
    .header {
        padding: 15px;
    }

    .container {
        margin-top: 25px;
    }

    .logo {
        font-size: 22px;
    }

    .profile-info strong {
        display: block;
        margin-bottom: 5px;
    }
}
</style>
</head>

<body>

<!-- Header -->
<header class="header">
    <div class="logo">EqiCare</div>

    <button class="menu-btn" onclick="openMenu()">
        ☰
    </button>
</header>

<!-- Sidebar Overlay -->
<div class="overlay" id="overlay" onclick="closeMenu()"></div>

<!-- Sidebar Menu -->
<aside class="sidebar" id="sidebar">

    <button class="close-btn" onclick="closeMenu()">×</button>

    <h2>Donor Menu</h2>

    <a href="dashboard.php">Home</a>
    <a href="dashboard.php">Dashboard</a>

    <span class="coming-soon">Donate Items - Coming Soon</span>
    <span class="coming-soon">My Donations - Coming Soon</span>
    <span class="coming-soon">Donation History - Coming Soon</span>

    <a href="myprofile.php" onclick="closeMenu()">My Profile</a>

    <a href="#" class="logout-link" onclick="openLogout(event)">
        Logout
    </a>

</aside>

<!-- Main Dashboard -->
<main class="container">

    <section class="welcome">
        <h1>Welcome, <?php echo $full_name; ?>!</h1>

        <p>
            Welcome to your EqiCare Donor Dashboard.
            Thank you for supporting people in need.
        </p>
    </section>

    <!-- Dashboard Cards -->
    <section class="dashboard-grid">

        <!-- Add Donation -->
        <div class="dashboard-card">
            <div class="card-icon">🎁</div>
            <h3>Add Donation</h3>
            <p>
                Donate medical equipment and other useful
                items to people who need support.
            </p>
            <span class="card-btn">Coming Soon</span>
        </div>

        <!-- My Donations -->
        <div class="dashboard-card">
            <div class="card-icon">📦</div>
            <h3>My Donations</h3>
            <p>
                View the donations you have submitted
                through EqiCare.
            </p>
            <span class="card-btn">Coming Soon</span>
        </div>

        <!-- Donation Status -->
        <div class="dashboard-card">
            <div class="card-icon">📋</div>
            <h3>Donation Status</h3>
            <p>
                Check the status of your donated items
                and their progress.
            </p>
            <span class="card-btn">Coming Soon</span>
        </div>

        <!-- My Profile -->
        <div class="dashboard-card">
            <div class="card-icon">👤</div>
            <h3>My Profile</h3>
            <p>
                View your personal information,
                email address and account details.
            </p>
            <a href="myprofile.php" class="card-btn">View Profile</a>
        </div>

    </section>

    

</main>

<!-- Footer -->
<footer class="footer">
    © <?php echo date("Y"); ?> EqiCare. All Rights Reserved.
</footer>

<!-- Logout Confirmation Modal -->
<div class="modal" id="logoutModal">

    <div class="modal-content">

        <h2>Are You Sure?</h2>

        <p>Do you really want to logout from your account?</p>

        <div class="modal-buttons">

            <button class="cancel-btn" onclick="closeLogout()">
                Cancel
            </button>

            <a href="../Logout.php" class="confirm-btn">
                Confirm
            </a>

        </div>

    </div>

</div>

<script>
function openMenu() {
    document.getElementById("sidebar").classList.add("active");
    document.getElementById("overlay").classList.add("active");
}

function closeMenu() {
    document.getElementById("sidebar").classList.remove("active");
    document.getElementById("overlay").classList.remove("active");
}

function openLogout(event) {
    event.preventDefault();
    closeMenu();
    document.getElementById("logoutModal").classList.add("show");
}

function closeLogout() {
    document.getElementById("logoutModal").classList.remove("show");
}
</script>

</body>
</html>