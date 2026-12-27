<?php
session_start();

require_once dirname(__DIR__) . "/db.php";

if (
    !isset($_SESSION["user_logged_in"]) ||
    $_SESSION["user_role"] !== "recipient"
) {
    header("Location: ../Login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$check = $conn->prepare(
    "SELECT user_id FROM users
     WHERE user_id = ? AND role = 'recipient'
     AND account_status = 'active'"
);
$check->bind_param("i", $user_id);
$check->execute();

if ($check->get_result()->num_rows !== 1) {
    session_unset();
    session_destroy();
    header("Location: ../Login.php");
    exit;
}

if (empty($_SESSION["request_csrf"])) {
    $_SESSION["request_csrf"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

$products = $conn->query(
    "SELECT product_id, product_name, category,
            description, prescription_required
     FROM products
     WHERE product_status = 'active'
     ORDER BY product_name ASC"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["request_csrf"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please try again.";

    } else {

        $product_id = filter_var(
            $_POST["product_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $_POST["quantity"] ?? "",
            FILTER_VALIDATE_INT
        );

        $reason = trim($_POST["reason"] ?? "");
        $address = trim($_POST["delivery_address"] ?? "");

        if (!$product_id || !$quantity || $quantity < 1 || $quantity > 1000) {
            $error = "Please select a product and enter a valid quantity.";

        } elseif ($reason === "" || $address === "") {
            $error = "Please complete all required fields.";

        } else {

            $product_stmt = $conn->prepare(
                "SELECT product_id, prescription_required
                 FROM products
                 WHERE product_id = ? AND product_status = 'active'"
            );

            $product_stmt->bind_param("i", $product_id);
            $product_stmt->execute();

            $product_result = $product_stmt->get_result();

            if ($product_result->num_rows !== 1) {
                $error = "Selected product is not available.";

            } else {

                $product = $product_result->fetch_assoc();
                $prescription_required = (bool) $product["prescription_required"];

                $prescription_path = null;
                $uploaded_file = null;

                if (isset($_FILES["prescription"]) &&
                    $_FILES["prescription"]["error"] !== UPLOAD_ERR_NO_FILE) {

                    if ($_FILES["prescription"]["error"] !== UPLOAD_ERR_OK) {
                        $error = "Prescription upload failed.";

                    } elseif ($_FILES["prescription"]["size"] > 5 * 1024 * 1024) {
                        $error = "Prescription file must be under 5 MB.";

                    } else {

                        $tmp = $_FILES["prescription"]["tmp_name"];

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($tmp);

                        $allowed = [
                            "image/jpeg" => "jpg",
                            "image/png" => "png",
                            "image/webp" => "webp",
                            "application/pdf" => "pdf"
                        ];

                        if (!isset($allowed[$mime])) {
                            $error = "Only JPG, PNG, WEBP or PDF files are allowed.";

                        } else {

                            $upload_dir = dirname(__DIR__) . "/Private_uploads";

                            if (!is_dir($upload_dir)) {
                                $error = "Private upload folder was not found.";

                            } else {

                                $filename = bin2hex(random_bytes(16))
                                    . "." . $allowed[$mime];

                                $destination = $upload_dir . "/" . $filename;

                                if (move_uploaded_file($tmp, $destination)) {
                                    $prescription_path = "Private_uploads/" . $filename;
                                    $uploaded_file = $destination;
                                } else {
                                    $error = "Could not save prescription file.";
                                }
                            }
                        }
                    }
                }

                if ($error === "" && $prescription_required && $prescription_path === null) {
                    $error = "This product requires a prescription. Please upload it.";
                }

                if ($error === "") {

                    try {

                        $stmt = $conn->prepare(
                            "INSERT INTO requests
                            (recipient_user_id, product_id, quantity,
                            reason, delivery_address, prescription_path)
                            VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "iiisss",
                            $user_id,
                            $product_id,
                            $quantity,
                            $reason,
                            $address,
                            $prescription_path
                        );

                        $stmt->execute();

                        $success = "Your request has been submitted successfully!";

                        $_SESSION["request_csrf"] = bin2hex(random_bytes(32));

                    } catch (Throwable $e) {

                        if ($uploaded_file && file_exists($uploaded_file)) {
                            unlink($uploaded_file);
                        }

                        error_log($e->getMessage());
                        $error = "Something went wrong. Please try again.";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Request Medical Items | EqiCare</title>

<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f6fc;
}

header {
    background: #1769aa;
    color: white;
    padding: 20px;
}

.container {
    max-width: 650px;
    margin: 35px auto;
    padding: 25px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 3px 15px #ddd;
}

h2 {
    color: #1769aa;
}

label {
    display: block;
    margin-top: 16px;
    font-weight: bold;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #ccc;
    border-radius: 7px;
    box-sizing: border-box;
    font-size: 15px;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

button {
    width: 100%;
    padding: 14px;
    margin-top: 22px;
    background: #1769aa;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
}

.error {
    background: #ffe5e5;
    color: #b00020;
    padding: 12px;
    border-radius: 7px;
}

.success {
    background: #e4f7e9;
    color: #176b32;
    padding: 12px;
    border-radius: 7px;
}

.back {
    display: inline-block;
    margin-top: 15px;
    color: #1769aa;
    text-decoration: none;
}
</style>
</head>

<body>

<header>
    <h2 style="color:white;">EqiCare - Request Medical Items</h2>
</header>

<div class="container">

    <h2>Request Medical Items</h2>

    <p>Fill in the details to request the medical items you need.</p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($products->num_rows > 0): ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION["request_csrf"]) ?>">

        <label>Select Medical Item *</label>

        <select name="product_id" required>
            <option value="">-- Select Item --</option>

            <?php while ($p = $products->fetch_assoc()): ?>

                <option value="<?= (int)$p["product_id"] ?>">
                    <?= htmlspecialchars($p["product_name"]) ?>
                    (<?= htmlspecialchars($p["category"]) ?>)
                    <?= $p["prescription_required"] ? "- Prescription Required" : "" ?>
                </option>

            <?php endwhile; ?>

        </select>

        <label>Quantity *</label>
        <input type="number" name="quantity" min="1" max="1000" required>

        <label>Why do you need this item? *</label>
        <textarea name="reason" required
        placeholder="Explain your medical needs..."></textarea>

        <label>Delivery Address *</label>
        <textarea name="delivery_address" required
        placeholder="Enter your complete address..."></textarea>

        <label>Prescription (if required)</label>
        <input type="file" name="prescription"
        accept=".jpg,.jpeg,.png,.webp,.pdf">

        <small>Maximum file size: 5 MB. JPG, PNG, WEBP or PDF.</small>

        <button type="submit">Submit Request</button>

    </form>

    <?php else: ?>

        <p>No medical items are available right now. Please check again later.</p>

    <?php endif; ?>

    <a class="back" href="dashboard.php">← Back to Dashboard</a>

</div>

</body>
</html>