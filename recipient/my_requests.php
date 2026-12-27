<?php
session_start();

require_once dirname(__DIR__) . "/db.php";

// Check recipient login
if (
    !isset($_SESSION["user_logged_in"]) ||
    ($_SESSION["user_role"] ?? "") !== "recipient"
) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Fetch only this recipient's requests
$stmt = $conn->prepare("
    SELECT
        r.request_id,
        p.product_name,
        p.category,
        r.quantity,
        r.reason,
        r.delivery_address,
        r.request_status,
        r.admin_remarks,
        r.created_at
    FROM requests r
    INNER JOIN products p
        ON r.product_id = p.product_id
    WHERE r.recipient_user_id = ?
    ORDER BY r.created_at DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Requests | EqiCare</title>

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

header {
    background: #1769aa;
    color: white;
    padding: 22px;
}

.container {
    max-width: 1100px;
    margin: 35px auto;
    padding: 20px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 15px #ddd;
    margin-bottom: 20px;
}

h2 {
    color: #1769aa;
}

.request {
    border: 1px solid #dce5ee;
    padding: 20px;
    border-radius: 10px;
    margin-top: 18px;
}

.status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 20px;
    background: #e8f2ff;
    color: #1769aa;
    font-weight: bold;
}

.back {
    display: inline-block;
    margin-top: 15px;
    color: #1769aa;
    text-decoration: none;
    font-weight: bold;
}

p {
    line-height: 1.6;
}

@media(max-width: 600px) {
    .container {
        padding: 12px;
    }

    .card {
        padding: 17px;
    }
}
</style>
</head>

<body>

<header>
    <h2 style="color:white; margin:0;">
        EqiCare - My Requests
    </h2>
</header>

<div class="container">

    <div class="card">

        <h2>My Medical Requests</h2>

        <p>View and track all your submitted medical item requests.</p>

        <?php if ($result->num_rows > 0): ?>

            <?php while ($request = $result->fetch_assoc()): ?>

                <div class="request">

                    <h3>
                        <?= htmlspecialchars($request["product_name"]) ?>
                    </h3>

                    <p>
                        <strong>Request ID:</strong>
                        <?= (int)$request["request_id"] ?>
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
                        <?= htmlspecialchars($request["reason"]) ?>
                    </p>

                    <p>
                        <strong>Delivery Address:</strong>
                        <?= htmlspecialchars($request["delivery_address"]) ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        <span class="status">
                            <?= htmlspecialchars(
                                ucwords(str_replace(
                                    "_",
                                    " ",
                                    $request["request_status"]
                                ))
                            ) ?>
                        </span>
                    </p>

                    <?php if (!empty($request["admin_remarks"])): ?>
                        <p>
                            <strong>Admin Remarks:</strong>
                            <?= htmlspecialchars($request["admin_remarks"]) ?>
                        </p>
                    <?php endif; ?>

                    <p>
                        <strong>Submitted On:</strong>
                        <?= htmlspecialchars($request["created_at"]) ?>
                    </p>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>You have not submitted any requests yet.</p>

        <?php endif; ?>

        <a href="dashboard.php" class="back">
            &larr; Back to Dashboard
        </a>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
?>