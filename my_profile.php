<?php
session_start();

require_once dirname(__DIR__) . "/db.php";

// Admin login check
if (
    !isset($_SESSION["admin_logged_in"]) ||
    !isset($_SESSION["admin_id"])
) {
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION["admin_id"];
$message = "";
$message_type = "";

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($full_name === "" || $email === "" || $phone === "") {
        $message = "All fields are required.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";

    } else {

        // Check duplicate email
        $check = $conn->prepare("
            SELECT user_id FROM users
            WHERE email = ? AND user_id != ?
            LIMIT 1
        ");

        $check->bind_param("si", $email, $admin_id);
        $check->execute();
        $duplicate = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicate) {
            $message = "This email address is already in use.";
            $message_type = "error";

        } else {

            $stmt = $conn->prepare("
                UPDATE users
                SET full_name = ?, email = ?, phone = ?
                WHERE user_id = ? AND role = 'admin'
            ");

            $stmt->bind_param(
                "sssi",
                $full_name,
                $email,
                $phone,
                $admin_id
            );

            $stmt->execute();
            $stmt->close();

            $message = "Profile updated successfully!";
            $message_type = "success";
        }
    }
}

// Fetch updated admin information
$stmt = $conn->prepare("
    SELECT full_name, email, phone, role,
           account_status, created_at
    FROM users
    WHERE user_id = ? AND role = 'admin'
    LIMIT 1
");

$stmt->bind_param("i", $admin_id);
$stmt->execute();

$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

if (!$admin) {
    die("Admin profile not found.");
}

function safe($value) {
    return htmlspecialchars(
        $value ?? "",
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Profile | EqiCare</title>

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

.header {
    background: white;
    padding: 18px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.logo {
    font-size: 25px;
    font-weight: bold;
    color: #1769aa;
}

.back-btn {
    background: #1769aa;
    color: white;
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 6px;
}

.container {
    max-width: 750px;
    margin: 40px auto;
    padding: 0 18px;
}

.profile-card {
    background: white;
    border-radius: 14px;
    padding: 30px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.07);
}

.profile-heading {
    text-align: center;
    margin-bottom: 28px;
}

.profile-icon {
    font-size: 55px;
    margin-bottom: 12px;
}

.profile-heading h1 {
    color: #1769aa;
    margin-bottom: 8px;
}

.profile-heading p {
    color: #778391;
}

.section-title {
    color: #1769aa;
    margin: 25px 0 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5eaf0;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #526174;
}

.form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd6e0;
    border-radius: 7px;
    font-size: 15px;
}

.form-group input:focus {
    outline: none;
    border-color: #1769aa;
}

.save-btn {
    background: #1769aa;
    color: white;
    border: none;
    padding: 12px 22px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 15px;
}

.save-btn:hover {
    background: #105184;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 14px 5px;
    border-bottom: 1px solid #edf0f4;
}

.info-row strong {
    color: #526174;
}

.info-row span {
    text-align: right;
    overflow-wrap: anywhere;
}

.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.success {
    background: #e5f5eb;
    color: #218348;
}

.error {
    background: #fde8e8;
    color: #c62828;
}

.footer {
    text-align: center;
    padding: 25px;
    color: #7b8794;
}

@media(max-width: 550px) {
    .profile-card {
        padding: 20px 15px;
    }

    .info-row {
        flex-direction: column;
        gap: 6px;
    }

    .info-row span {
        text-align: left;
    }

    .header {
        padding: 15px;
    }
}
</style>

</head>

<body>

<header class="header">
    <div class="logo">EqiCare</div>
    <a href="dashboard.php" class="back-btn">← Dashboard</a>
</header>

<main class="container">

<div class="profile-card">

    <div class="profile-heading">
        <div class="profile-icon">👤</div>
        <h1>My Profile</h1>
        <p>Manage your Admin Account Information</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo safe($message); ?>
        </div>
    <?php endif; ?>

    <h3 class="section-title">Edit Personal Information</h3>

    <form method="POST">

        <div class="form-group">
            <label>Full Name</label>
            <input
                type="text"
                name="full_name"
                value="<?php echo safe($admin["full_name"]); ?>"
                maxlength="100"
                required
            >
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <input
                type="email"
                name="email"
                value="<?php echo safe($admin["email"]); ?>"
                maxlength="255"
                required
            >
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input
                type="text"
                name="phone"
                value="<?php echo safe($admin["phone"]); ?>"
                maxlength="20"
                required
            >
        </div>

        <button type="submit" class="save-btn">
            Save Changes
        </button>

    </form>

    <h3 class="section-title">Account Information</h3>

    <div class="info-row">
        <strong>Role</strong>
        <span>Administrator</span>
    </div>

    <div class="info-row">
        <strong>Account Status</strong>
        <span><?php echo safe($admin["account_status"]); ?></span>
    </div>

    <div class="info-row">
        <strong>Registration Date</strong>
        <span>
            <?php
            echo !empty($admin["created_at"])
                ? date("d M Y", strtotime($admin["created_at"]))
                : "Not available";
            ?>
        </span>
    </div>

</div>

</main>

<footer class="footer">
    © <?php echo date("Y"); ?> EqiCare. All Rights Reserved.
</footer>

</body>
</html>