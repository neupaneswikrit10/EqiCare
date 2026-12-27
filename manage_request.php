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

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "success";

// Handle Admin actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please try again.");
    }

    $request_id = filter_input(
        INPUT_POST,
        "request_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (!$request_id) {

        $message = "Invalid request ID.";
        $message_type = "error";

    } else {

        if ($action === "accept") {
            $new_status = "on_process";
            $allowed_status = "pending";

        } elseif ($action === "reject") {
            $new_status = "rejected";
            $allowed_status = "pending";

        } elseif ($action === "delivered") {
            $new_status = "delivered";
            $allowed_status = "on_process";

        } else {
            $new_status = "";
            $allowed_status = "";
        }

        if ($new_status === "") {

            $message = "Invalid action.";
            $message_type = "error";

        } else {

            $stmt = $conn->prepare(
                "UPDATE requests
                 SET request_status = ?
                 WHERE request_id = ?
                 AND request_status = ?"
            );

            $stmt->bind_param(
                "sis",
                $new_status,
                $request_id,
                $allowed_status
            );

            $stmt->execute();

            if ($stmt->affected_rows === 1) {

                if ($action === "accept") {
                    $message = "Request accepted successfully. Delivery is now On Process.";

                } elseif ($action === "reject") {
                    $message = "Request rejected successfully.";

                } else {
                    $message = "Item marked as Delivered successfully.";
                }

                $message_type = "success";

            } else {

                $message = "Request was not updated. Please refresh and check its current status.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }
}

// Load all requests
$sql = "
    SELECT
        r.request_id,
        r.quantity,
        r.reason,
        r.delivery_address,
        r.request_status,
        r.created_at,
        u.full_name,
        u.email,
        p.product_name,
        p.category
    FROM requests r
    INNER JOIN users u
        ON r.recipient_user_id = u.user_id
    INNER JOIN products p
        ON r.product_id = p.product_id
    ORDER BY r.created_at DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Requests | EqiCare</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f6fc;
    color: #333;
}

header {
    background: linear-gradient(135deg, #1769aa, #168bd2);
    color: white;
    padding: 22px 6%;
}

header h2 {
    margin: 0 0 12px;
    color: white;
}

.back {
    color: white;
    text-decoration: none;
    font-weight: bold;
}

.back:hover {
    text-decoration: underline;
}

.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 15px;
}

.page-title {
    color: #1769aa;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 25px;
    margin-bottom: 22px;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.07);
}

.card h3 {
    color: #1769aa;
    font-size: 23px;
    margin-top: 0;
}

.card p {
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.message {
    padding: 14px 18px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: bold;
}

.success-message {
    background: #e2f5e9;
    color: #176b3a;
}

.error-message {
    background: #fde8e8;
    color: #b42323;
}

.status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 13px;
}

.status-pending {
    background: #fff2cc;
    color: #946200;
}

.status-on_process {
    background: #dceeff;
    color: #1769aa;
}

.status-delivered {
    background: #d9f5e5;
    color: #16834a;
}

.status-rejected {
    background: #fde2e2;
    color: #c62828;
}

button {
    border: none;
    padding: 11px 17px;
    border-radius: 7px;
    color: white;
    cursor: pointer;
    margin: 6px 6px 6px 0;
    font-size: 14px;
    font-weight: bold;
    transition: 0.2s;
}

button:hover {
    opacity: 0.85;
    transform: translateY(-1px);
}

.accept {
    background: #16834a;
}

.reject {
    background: #d93636;
}

.delivered {
    background: #1769aa;
}

/* Confirmation Modal */

.modal {
    display: none;
    position: fixed;
    z-index: 9999;
    inset: 0;
    background: rgba(0,0,0,0.58);
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.modal-box {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 30px;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 12px 40px rgba(0,0,0,0.25);
    animation: popup 0.2s ease;
}

@keyframes popup {
    from {
        opacity: 0;
        transform: scale(0.9);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.modal-icon {
    font-size: 42px;
    margin-bottom: 10px;
}

.modal-box h2 {
    color: #1769aa;
    margin: 5px 0 12px;
}

.modal-box p {
    color: #555;
    line-height: 1.6;
}

.modal-actions {
    display: flex;
    justify-content: center;
    gap: 12px;
    margin-top: 22px;
}

.cancel-btn {
    background: #777;
}

.confirm-btn {
    background: #16834a;
}

.no-data {
    text-align: center;
    color: #666;
    padding: 30px;
}

@media (max-width: 600px) {

    header {
        padding: 20px;
    }

    .container {
        padding: 12px;
    }

    .card {
        padding: 18px;
    }

    .modal-actions {
        flex-direction: column;
    }

    .modal-actions button {
        width: 100%;
    }
}

</style>
</head>

<body>

<header>

    <h2>EqiCare - Manage Recipient Requests</h2>

    <a class="back" href="dashboard.php">
        ← Back to Admin Dashboard
    </a>

</header>

<div class="container">

    <h2 class="page-title">All Medical Requests</h2>

    <?php if ($message !== ""): ?>

        <div class="message <?= $message_type === "success" ? "success-message" : "error-message" ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>


    <?php if ($result->num_rows > 0): ?>

        <?php while ($request = $result->fetch_assoc()): ?>

            <?php
            $status_class = "status-" . $request["request_status"];
            ?>

            <div class="card">

                <h3>
                    <?= htmlspecialchars($request["product_name"]) ?>
                </h3>

                <p>
                    <strong>Request ID:</strong>
                    <?= (int)$request["request_id"] ?>
                </p>

                <p>
                    <strong>Recipient:</strong>
                    <?= htmlspecialchars($request["full_name"]) ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?= htmlspecialchars($request["email"]) ?>
                </p>

                <p>
                    <strong>Category:</strong>
                    <?= htmlspecialchars($request["category"]) ?>
                </p>

                <p>
                    <strong>Quantity:</strong>
                    <?= (int)$request["quantity"] ?>
                </p>

                <p>
                    <strong>Reason:</strong>
                    <?= nl2br(htmlspecialchars($request["reason"])) ?>
                </p>

                <p>
                    <strong>Delivery Address:</strong>
                    <?= nl2br(htmlspecialchars($request["delivery_address"])) ?>
                </p>

                <p>
                    <strong>Request Date:</strong>
                    <?= htmlspecialchars($request["created_at"]) ?>
                </p>

                <p>
                    <strong>Status:</strong>

                    <span class="status <?= htmlspecialchars($status_class) ?>">
                        <?= htmlspecialchars(
                            ucwords(str_replace("_", " ", $request["request_status"]))
                        ) ?>
                    </span>
                </p>


                <?php if ($request["request_status"] === "pending"): ?>

                    <!-- ACCEPT FORM -->

                    <form method="POST"
                          class="confirm-form"
                          style="display:inline;"
                          data-title="Accept Request"
                          data-message="Are you sure you want to accept this medical request?">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                        <input type="hidden"
                               name="request_id"
                               value="<?= (int)$request["request_id"] ?>">

                        <input type="hidden"
                               name="action"
                               value="accept">

                        <button type="submit" class="accept">
                            Accept Request
                        </button>

                    </form>


                    <!-- REJECT FORM -->

                    <form method="POST"
                          class="confirm-form"
                          style="display:inline;"
                          data-title="Reject Request"
                          data-message="Are you sure you want to reject this medical request?">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                        <input type="hidden"
                               name="request_id"
                               value="<?= (int)$request["request_id"] ?>">

                        <input type="hidden"
                               name="action"
                               value="reject">

                        <button type="submit" class="reject">
                            Reject Request
                        </button>

                    </form>


                <?php elseif ($request["request_status"] === "on_process"): ?>

                    <!-- DELIVERED FORM -->

                    <form method="POST"
                          class="confirm-form"
                          data-title="Confirm Delivery"
                          data-message="Has the medical item been delivered successfully?">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                        <input type="hidden"
                               name="request_id"
                               value="<?= (int)$request["request_id"] ?>">

                        <input type="hidden"
                               name="action"
                               value="delivered">

                        <button type="submit" class="delivered">
                            Mark as Delivered
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="card no-data">
            No medical requests found.
        </div>

    <?php endif; ?>

</div>


<!-- EqiCare Confirmation Modal -->

<div class="modal" id="confirmModal">

    <div class="modal-box">

        <div class="modal-icon">❔</div>

        <h2 id="modalTitle">Confirm Action</h2>

        <p id="modalMessage">
            Are you sure?
        </p>

        <div class="modal-actions">

            <button type="button"
                    class="cancel-btn"
                    id="cancelModal">
                Cancel
            </button>

            <button type="button"
                    class="confirm-btn"
                    id="confirmModalBtn">
                Yes, Confirm
            </button>

        </div>

    </div>

</div>


<script>

let selectedForm = null;

const modal = document.getElementById("confirmModal");

const modalTitle = document.getElementById("modalTitle");

const modalMessage = document.getElementById("modalMessage");

const confirmButton = document.getElementById("confirmModalBtn");


// Open website confirmation modal
document.querySelectorAll(".confirm-form").forEach(form => {

    form.addEventListener("submit", function(event) {

        event.preventDefault();

        selectedForm = this;

        modalTitle.textContent = this.dataset.title;

        modalMessage.textContent = this.dataset.message;

        if (this.dataset.title === "Reject Request") {
            confirmButton.style.background = "#d93636";
            confirmButton.textContent = "Yes, Reject";

        } else if (this.dataset.title === "Confirm Delivery") {
            confirmButton.style.background = "#1769aa";
            confirmButton.textContent = "Yes, Delivered";

        } else {
            confirmButton.style.background = "#16834a";
            confirmButton.textContent = "Yes, Accept";
        }

        modal.style.display = "flex";

    });

});


// Cancel action
document.getElementById("cancelModal").addEventListener("click", function() {

    modal.style.display = "none";

    selectedForm = null;

});


// Confirm action
confirmButton.addEventListener("click", function() {

    if (selectedForm) {

        const form = selectedForm;

        selectedForm = null;

        modal.style.display = "none";

        form.submit();

    }

});


// Close modal when clicking outside
modal.addEventListener("click", function(event) {

    if (event.target === modal) {

        modal.style.display = "none";

        selectedForm = null;

    }

});


// Close modal with Escape key
document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {

        modal.style.display = "none";

        selectedForm = null;

    }

});

</script>

</body>
</html>