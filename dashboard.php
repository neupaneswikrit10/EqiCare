<?php
session_start();
require_once dirname(__DIR__) . "/db.php";

if (
    empty($_SESSION["admin_logged_in"]) ||
    empty($_SESSION["admin_id"])
) {
    header("Location: login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Create CSRF token
if (empty($_SESSION["dashboard_token"])) {
    $_SESSION["dashboard_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Handle Approve / Reject
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $userId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);
    $action = $_POST["action"] ?? "";

    $sessionToken = $_SESSION["dashboard_token"] ?? "";

    if (
        !is_string($token) ||
        !is_string($sessionToken) ||
        !hash_equals($sessionToken, $token) ||
        !$userId ||
        !in_array($action, ["approve", "reject"], true)
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $transactionStarted = false;

        try {
            $conn->begin_transaction();
            $transactionStarted = true;

            // Check pending user
            $stmt = $conn->prepare(
                "SELECT role FROM users
                 WHERE user_id = ? AND account_status = 'pending'
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $userId);
            $stmt->execute();

            $user = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if (
                !$user ||
                !in_array($user["role"], ["recipient", "donor"], true)
            ) {
                throw new Exception("Pending user not found.");
            }

            // Set account status
            if ($action === "approve") {
                $newAccountStatus = "active";
                $newVerificationStatus = "verified";
            } else {
                $newAccountStatus = "inactive";
                $newVerificationStatus = "rejected";
            }

            // Update users table
            $stmt = $conn->prepare(
                "UPDATE users
                 SET account_status = ?
                 WHERE user_id = ?"
            );

            $stmt->bind_param(
                "si",
                $newAccountStatus,
                $userId
            );

            $stmt->execute();
            $stmt->close();

            // Update verification status
            if ($user["role"] === "recipient") {

                $stmt = $conn->prepare(
                    "UPDATE recipient_details
                     SET verification_status = ?
                     WHERE user_id = ?"
                );

            } else {

                $stmt = $conn->prepare(
                    "UPDATE donor_details
                     SET verification_status = ?
                     WHERE user_id = ?"
                );
            }

            $stmt->bind_param(
                "si",
                $newVerificationStatus,
                $userId
            );

            $stmt->execute();
            $stmt->close();

            // Commit transaction
            $conn->commit();
            $transactionStarted = false;

            // Generate new token
            $_SESSION["dashboard_token"] = bin2hex(random_bytes(32));

            $message = ($action === "approve")
                ? "User approved successfully. Account is now active."
                : "User rejected successfully.";

        } catch (Throwable $e) {

            if ($transactionStarted) {
                $conn->rollback();
            }

            error_log($e->getMessage());

            $error = "Action could not be completed. Please try again.";
        }
    }
}

// Get pending users
$sql = "
    SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.phone,
        u.role,
        u.created_at,

        r.applicant_type,
        r.disability_type,
        r.address AS recipient_address,
        r.document_path,
        r.child_full_name,
        r.child_date_of_birth,
        r.guardian_relationship,
        r.guardian_citizenship_document_path,

        d.address AS donor_address,
        d.citizenship_document_path

    FROM users u

    LEFT JOIN recipient_details r
        ON u.user_id = r.user_id

    LEFT JOIN donor_details d
        ON u.user_id = d.user_id

    WHERE u.account_status = 'pending'

    ORDER BY u.created_at ASC
";

$result = $conn->query($sql);

$pendingUsers = $result->fetch_all(MYSQLI_ASSOC);

$totalPending = count($pendingUsers);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | EqiCare</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f6fc;
    color: #263449;
}

/* Header */

.header {
    background: #1769aa;
    color: white;
    padding: 16px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 3px 12px rgba(0,0,0,.12);
}

.header h2 {
    margin: 0;
    font-size: 22px;
}

.menu-button {
    background: white;
    color: #1769aa;
    border: none;
    border-radius: 7px;
    padding: 8px 14px;
    font-size: 25px;
    cursor: pointer;
}

/* Side Menu */

.menu-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.45);
    z-index: 1000;
}

.side-menu {
    position: fixed;
    top: 0;
    right: -310px;
    width: 290px;
    max-width: 85%;
    height: 100%;
    overflow-y: auto;
    background: white;
    z-index: 1001;
    padding: 22px;
    box-shadow: -4px 0 15px rgba(0,0,0,.15);
    transition: right .3s ease;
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
.menu-disabled,
.logout-menu-button {
    display: block;
    width: 100%;
    text-align: left;
    text-decoration: none;
    color: #263445;
    background: white;
    border: none;
    padding: 13px 12px;
    margin-bottom: 7px;
    border-radius: 7px;
    font-size: 15px;
}

.side-menu a {
    cursor: pointer;
}

.side-menu a:hover {
    background: #eaf3fc;
    color: #1769aa;
}

.menu-disabled {
    color: #999;
    cursor: not-allowed;
}

.menu-disabled small {
    display: block;
    font-size: 11px;
    margin-top: 4px;
}

.logout-menu-button {
    cursor: pointer;
    color: #c0392b;
}

.logout-menu-button:hover {
    background: #fff0f0;
}

/* Main Content */

.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 0 18px;
}

.welcome {
    margin-bottom: 22px;
}

.stat {
    display: inline-block;
    background: white;
    padding: 20px 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    margin-bottom: 22px;
}

.stat strong {
    display: block;
    color: #1769aa;
    font-size: 28px;
    margin-top: 8px;
}

/* User Cards */

.user-card {
    background: white;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 20px;
    box-shadow: 0 3px 14px rgba(0,0,0,.06);
}

.user-card h3 {
    color: #1769aa;
    margin-top: 0;
}

.details {
    line-height: 1.8;
    overflow-wrap: anywhere;
}

.document-link {
    display: inline-block;
    margin: 6px 8px 6px 0;
    color: #1769aa;
    font-weight: bold;
    text-decoration: none;
}

/* Approve / Reject Buttons */

.actions {
    display: flex;
    gap: 10px;
    margin-top: 18px;
}

.actions button {
    border: none;
    padding: 11px 20px;
    border-radius: 6px;
    color: white;
    cursor: pointer;
    font-weight: bold;
}

.approve {
    background: #18864b;
}

.reject {
    background: #c0392b;
}

/* Messages */

.message,
.error {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.message {
    background: #eaf8ef;
    color: #176b36;
}

.error {
    background: #fff0f0;
    color: #a32323;
}

.empty {
    background: white;
    padding: 30px;
    text-align: center;
    border-radius: 10px;
}

/* Confirmation Modal */

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.55);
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
    max-width: 370px;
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
    margin: 5px;
}

.cancel-button {
    background: #ddd;
    color: #222;
}

.confirm-button {
    background: #1769aa;
    color: white;
}

/* Mobile Responsive */

@media(max-width: 550px) {

    .header {
        padding: 14px;
    }

    .header h2 {
        font-size: 18px;
    }

    .actions {
        flex-direction: column;
    }

    .actions button {
        width: 100%;
    }

    .container {
        margin: 18px auto;
    }
}

</style>

</head>

<body>

<!-- Header -->

<header class="header">

    <h2>EqiCare Admin Panel</h2>

    <button
        type="button"
        class="menu-button"
        onclick="openMenu()"
        aria-label="Open menu"
    >☰</button>

</header>

<!-- Menu Background -->

<div
    class="menu-overlay"
    id="menuOverlay"
    onclick="closeMenu()"
></div>

<!-- Admin Side Menu -->

<nav class="side-menu" id="sideMenu">

    <div class="menu-heading">

        <h3>Admin Menu</h3>

        <button
            type="button"
            class="close-menu"
            onclick="closeMenu()"
        >×</button>

    </div>

    <a href="dashboard.php">Home</a>

    <div class="menu-disabled">
        Manage Users
        <small>Coming Soon</small>
    </div>

    <div class="menu-disabled">
        Manage Recipients
        <small>Coming Soon</small>
    </div>

    <div class="menu-disabled">
        Manage Donors
        <small>Coming Soon</small>
    </div>

    <a href="manage_request.php">Manage Requests</a>

    <a href="my_profile.php">My Profile</a>

    <div class="menu-disabled">
        Manage Donations
        <small>Coming Soon</small>
    </div>

    <div class="menu-disabled">
        Manage Deliveries
        <small>Coming Soon</small>
    </div>

    <a href="manage_products.php">Manage Products</a>

    <div class="menu-disabled">
        Feedback
        <small>Coming Soon</small>
    </div>

    <button
        type="button"
        class="logout-menu-button"
        onclick="closeMenu(); showLogoutModal();"
    >
        Logout
    </button>

</nav>

<!-- Main Content -->

<main class="container">

    <div class="welcome">

        <h2>
            Welcome,
            <?php
            echo htmlspecialchars(
                $_SESSION["admin_name"] ?? "Admin"
            );
            ?>!
        </h2>

        <p>Manage and verify EqiCare registrations.</p>

    </div>

    <?php if ($message !== ""): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ""): ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <!-- Pending Registration Count -->

    <div class="stat">

        Pending Registrations

        <strong>
            <?php echo $totalPending; ?>
        </strong>

    </div>

    <h2>Pending User Verification</h2>

    <?php if ($totalPending === 0): ?>

        <div class="empty">

            <h3>No pending registrations</h3>

            <p>New pending users will appear here.</p>

        </div>

    <?php else: ?>

        <?php foreach ($pendingUsers as $user): ?>

            <div class="user-card">

                <h3>

                    <?php
                    echo htmlspecialchars($user["full_name"]);
                    ?>

                    (<?php
                    echo htmlspecialchars(ucfirst($user["role"]));
                    ?>)

                </h3>

                <div class="details">

                    <strong>Email:</strong>

                    <?php
                    echo htmlspecialchars($user["email"]);
                    ?>

                    <br>

                    <strong>Phone:</strong>

                    <?php
                    echo htmlspecialchars($user["phone"] ?? "");
                    ?>

                    <br>

                    <strong>Registered:</strong>

                    <?php
                    echo htmlspecialchars($user["created_at"]);
                    ?>

                    <br>

                    <?php if ($user["role"] === "recipient"): ?>

                        <strong>Applicant Type:</strong>

                        <?php
                        echo htmlspecialchars(
                            $user["applicant_type"] ?? "Self"
                        );
                        ?>

                        <br>

                        <strong>Disability Type:</strong>

                        <?php
                        echo htmlspecialchars(
                            $user["disability_type"] ?? "Not provided"
                        );
                        ?>

                        <br>

                        <strong>Address:</strong>

                        <?php
                        echo htmlspecialchars(
                            $user["recipient_address"] ?? ""
                        );
                        ?>

                        <br>

                        <?php if ($user["applicant_type"] === "guardian"): ?>

                            <strong>Child / Person's Name:</strong>

                            <?php
                            echo htmlspecialchars(
                                $user["child_full_name"] ?? ""
                            );
                            ?>

                            <br>

                            <strong>Date of Birth:</strong>

                            <?php
                            echo htmlspecialchars(
                                $user["child_date_of_birth"] ?? ""
                            );
                            ?>

                            <br>

                            <strong>Relationship:</strong>

                            <?php
                            echo htmlspecialchars(
                                $user["guardian_relationship"] ?? ""
                            );
                            ?>

                            <br>

                            <?php if (!empty($user["guardian_citizenship_document_path"])): ?>

                                <a
                                    class="document-link"
                                    href="view_document.php?user_id=<?php echo (int)$user["user_id"]; ?>&type=guardian_citizenship"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    View Guardian Citizenship
                                </a>

                            <?php endif; ?>

                        <?php endif; ?>

                        <?php if (!empty($user["document_path"])): ?>

                            <a
                                class="document-link"
                                href="view_document.php?user_id=<?php echo (int)$user["user_id"]; ?>&type=disability"
                                target="_blank"
                                rel="noopener"
                            >
                                View Disability Card / Birth Certificate
                            </a>

                        <?php endif; ?>

                    <?php elseif ($user["role"] === "donor"): ?>

                        <strong>Address:</strong>

                        <?php
                        echo htmlspecialchars(
                            $user["donor_address"] ?? ""
                        );
                        ?>

                        <br>

                        <?php if (!empty($user["citizenship_document_path"])): ?>

                            <a
                                class="document-link"
                                href="view_document.php?user_id=<?php echo (int)$user["user_id"]; ?>&type=donor_citizenship"
                                target="_blank"
                                rel="noopener"
                            >
                                View Donor Citizenship
                            </a>

                        <?php endif; ?>

                    <?php endif; ?>

                </div>

                <!-- Approve / Reject Form -->

                <form
                    method="POST"
                    class="actions confirm-action-form"
                >

                    <input
                        type="hidden"
                        name="token"
                        value="<?php
                        echo htmlspecialchars($_SESSION["dashboard_token"]);
                        ?>"
                    >

                    <input
                        type="hidden"
                        name="user_id"
                        value="<?php echo (int)$user["user_id"]; ?>"
                    >

                    <button
                        class="approve"
                        type="submit"
                        name="action"
                        value="approve"
                    >
                        Approve
                    </button>

                    <button
                        class="reject"
                        type="submit"
                        name="action"
                        value="reject"
                    >
                        Reject
                    </button>

                </form>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

<!-- Approve / Reject Confirmation Modal -->

<div class="modal" id="actionModal">

    <div class="modal-box">

        <h3 id="actionModalTitle">
            Confirm Action
        </h3>

        <p id="actionModalMessage">
            Are you sure you want to continue?
        </p>

        <button
            type="button"
            class="modal-button cancel-button"
            onclick="closeActionModal()"
        >
            Cancel
        </button>

        <button
            type="button"
            class="modal-button confirm-button"
            onclick="confirmAction()"
        >
            Yes, Confirm
        </button>

    </div>

</div>

<!-- Logout Confirmation Modal -->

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
            href="logout.php"
            class="modal-button confirm-button"
            style="display:inline-block;text-decoration:none;"
        >
            Confirm
        </a>

    </div>

</div>

<script>

let selectedForm = null;
let selectedAction = "";

// Open Menu

function openMenu() {

    document.getElementById("sideMenu")
        .classList.add("open");

    document.getElementById("menuOverlay")
        .style.display = "block";
}

// Close Menu

function closeMenu() {

    document.getElementById("sideMenu")
        .classList.remove("open");

    document.getElementById("menuOverlay")
        .style.display = "none";
}

// Logout Modal

function showLogoutModal() {

    document.getElementById("logoutModal")
        .style.display = "flex";
}

function closeLogoutModal() {

    document.getElementById("logoutModal")
        .style.display = "none";
}

// Action Modal

function closeActionModal() {

    document.getElementById("actionModal")
        .style.display = "none";

    selectedForm = null;
    selectedAction = "";
}

// Confirm Approve / Reject

function confirmAction() {

    if (selectedForm && selectedAction) {

        // Remove any previous hidden action field
        const oldAction = selectedForm.querySelector(
            'input[name="action"][type="hidden"]'
        );

        if (oldAction) {
            oldAction.remove();
        }

        // Create hidden action field
        const actionInput = document.createElement("input");

        actionInput.type = "hidden";
        actionInput.name = "action";
        actionInput.value = selectedAction;

        selectedForm.appendChild(actionInput);

        // Submit form with action value
        selectedForm.submit();
    }
}

// Handle Approve / Reject Button Click

document.querySelectorAll(".confirm-action-form").forEach(function(form) {

    form.addEventListener("submit", function(event) {

        event.preventDefault();

        selectedForm = form;

        const clickedButton = event.submitter;

        selectedAction = clickedButton
            ? clickedButton.value
            : "";

        if (selectedAction === "approve") {

            document.getElementById("actionModalTitle")
                .textContent = "Approve User?";

            document.getElementById("actionModalMessage")
                .textContent =
                "Are you sure you want to approve this user?";

        } else if (selectedAction === "reject") {

            document.getElementById("actionModalTitle")
                .textContent = "Reject User?";

            document.getElementById("actionModalMessage")
                .textContent =
                "Are you sure you want to reject this user?";

        } else {

            selectedForm = null;
            selectedAction = "";

            return;
        }

        document.getElementById("actionModal")
            .style.display = "flex";

    });

});

// Escape Key

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {

        closeMenu();
        closeLogoutModal();
        closeActionModal();

    }

});

</script>

</body>
</html>