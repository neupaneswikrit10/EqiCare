<?php
session_start();

require_once dirname(__DIR__) . "/db.php";

// Check recipient login
if (
    !isset($_SESSION["user_logged_in"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "recipient" ||
    !isset($_SESSION["user_id"])
) {
    header("Location: ../Login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Fetch recipient profile
$stmt = $conn->prepare("
    SELECT
        u.full_name,
        u.email,
        u.phone,
        u.account_status,
        r.disability_type,
        r.address,
        r.document_path,
        r.verification_status,
        r.applicant_type,
        r.child_full_name,
        r.child_date_of_birth,
        r.guardian_relationship,
        r.guardian_citizenship_document_path
    FROM users u
    LEFT JOIN recipient_details r ON u.user_id = r.user_id
    WHERE u.user_id = ? AND u.role = 'recipient'
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$recipient = $result->fetch_assoc();
$stmt->close();

if (!$recipient) {
    die("Recipient profile not found.");
}

function safe($value) {
    return htmlspecialchars(
        $value ?? "Not provided",
        ENT_QUOTES,
        "UTF-8"
    );
}

$isGuardian = ($recipient["applicant_type"] ?? "self") === "guardian";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Profile | EqiCare</title>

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
    margin: 25px 0 12px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5eaf0;
}

.profile-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 14px 5px;
    border-bottom: 1px solid #edf0f4;
}

.profile-row strong {
    color: #526174;
}

.profile-row span {
    text-align: right;
    overflow-wrap: anywhere;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    background: #e5f5eb;
    color: #218348;
    border-radius: 20px;
    font-size: 13px;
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

    .profile-row {
        flex-direction: column;
        gap: 6px;
    }

    .profile-row span {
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
        <p>Your personal and recipient account information</p>
    </div>

    <h3 class="section-title">Personal Information</h3>

    <div class="profile-row">
        <strong>Full Name</strong>
        <span><?php echo safe($recipient["full_name"]); ?></span>
    </div>

    <div class="profile-row">
        <strong>Email Address</strong>
        <span><?php echo safe($recipient["email"]); ?></span>
    </div>

    <div class="profile-row">
        <strong>Phone Number</strong>
        <span><?php echo safe($recipient["phone"]); ?></span>
    </div>

    <h3 class="section-title">Recipient Information</h3>

    <div class="profile-row">
        <strong>Applicant Type</strong>
        <span>
            <?php echo $isGuardian ? "Guardian" : "Self"; ?>
        </span>
    </div>

    <?php if ($isGuardian): ?>

        <div class="profile-row">
            <strong>Child's Full Name</strong>
            <span><?php echo safe($recipient["child_full_name"]); ?></span>
        </div>

        <div class="profile-row">
            <strong>Child's Date of Birth</strong>
            <span><?php echo safe($recipient["child_date_of_birth"]); ?></span>
        </div>

        <div class="profile-row">
            <strong>Guardian Relationship</strong>
            <span><?php echo safe($recipient["guardian_relationship"]); ?></span>
        </div>

    <?php endif; ?>

    <div class="profile-row">
        <strong>Disability Type</strong>
        <span><?php echo safe($recipient["disability_type"]); ?></span>
    </div>

    <div class="profile-row">
        <strong>Address</strong>
        <span><?php echo safe($recipient["address"]); ?></span>
    </div>

    <h3 class="section-title">Document Verification</h3>

    <div class="profile-row">
        <strong>Disability Card</strong>
        <span>
            <?php
            echo !empty($recipient["document_path"])
                ? "Document submitted"
                : "Not submitted";
            ?>
        </span>
    </div>

    <?php if ($isGuardian): ?>

        <div class="profile-row">
            <strong>Guardian Citizenship</strong>
            <span>
                <?php
                echo !empty($recipient["guardian_citizenship_document_path"])
                    ? "Document submitted"
                    : "Not submitted";
                ?>
            </span>
        </div>

    <?php endif; ?>

    <div class="profile-row">
        <strong>Verification Status</strong>
        <span><?php echo safe($recipient["verification_status"]); ?></span>
    </div>

    <h3 class="section-title">Account Information</h3>

    <div class="profile-row">
        <strong>Account Status</strong>
        <span>
            <span class="status">
                <?php echo safe($recipient["account_status"]); ?>
            </span>
        </span>
    </div>

    <div class="profile-row">
        <strong>Account Role</strong>
        <span>Recipient</span>
    </div>

</div>

</main>

<footer class="footer">
    © <?php echo date("Y"); ?> EqiCare. All Rights Reserved.
</footer>

</body>
</html>