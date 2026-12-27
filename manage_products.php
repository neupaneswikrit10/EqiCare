<?php
session_start();

require_once dirname(__DIR__) . "/db.php";

// Admin security
if (
    !isset($_SESSION["admin_logged_in"]) ||
    !isset($_SESSION["admin_id"])
) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// CSRF protection
if (empty($_SESSION["product_csrf"])) {
    $_SESSION["product_csrf"] = bin2hex(random_bytes(32));
}

// Available saved product images
$images = [
    "wheelchair.png",
    "crutches.png",
    "hospital_bed.png",
    "oxygen_concentrator.png",
    "walking_walker.png"
];

$categories = [
    "Mobility Aid",
    "Medical Equipment",
    "Other"
];

// Add or update product
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["product_csrf"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $action = $_POST["action"] ?? "";

        if ($action === "save") {

            $product_id = (int)($_POST["product_id"] ?? 0);
            $product_name = trim($_POST["product_name"] ?? "");
            $category = trim($_POST["category"] ?? "");
            $description = trim($_POST["description"] ?? "");
            $image = $_POST["image"] ?? "";
            $prescription = isset($_POST["prescription_required"]) ? 1 : 0;

            if (
                $product_name === "" ||
                !in_array($category, $categories, true) ||
                !in_array($image, $images, true)
            ) {
                $error = "Please enter valid product details.";
            } else {

                $image_path = "assets/images/products/" . $image;

                if ($product_id > 0) {

                    $stmt = $conn->prepare(
                        "UPDATE products
                         SET product_name=?, category=?, description=?,
                             image_path=?, prescription_required=?
                         WHERE product_id=?"
                    );

                    $stmt->bind_param(
                        "ssssii",
                        $product_name,
                        $category,
                        $description,
                        $image_path,
                        $prescription,
                        $product_id
                    );

                    $stmt->execute();
                    $stmt->close();

                    $message = "Product updated successfully.";

                } else {

                    $stmt = $conn->prepare(
                        "INSERT INTO products
                        (product_name, category, description, image_path,
                         prescription_required, product_status)
                        VALUES (?, ?, ?, ?, ?, 'active')"
                    );

                    $stmt->bind_param(
                        "ssssi",
                        $product_name,
                        $category,
                        $description,
                        $image_path,
                        $prescription
                    );

                    $stmt->execute();
                    $stmt->close();

                    $message = "Product added successfully.";
                }
            }
        }

        // Activate / Deactivate product
        if ($action === "status") {

            $product_id = (int)($_POST["product_id"] ?? 0);
            $new_status = $_POST["new_status"] ?? "";

            if (
                $product_id > 0 &&
                in_array($new_status, ["active", "inactive"], true)
            ) {
                $stmt = $conn->prepare(
                    "UPDATE products SET product_status=?
                     WHERE product_id=?"
                );

                $stmt->bind_param("si", $new_status, $product_id);
                $stmt->execute();
                $stmt->close();

                $message = "Product status updated.";
            }
        }

        // Prevent form resubmission
        if ($message !== "") {
            header("Location: manage_products.php?success=" . urlencode($message));
            exit;
        }
    }
}

// Edit product data
$edit_product = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM products WHERE product_id=?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $edit_product = $result->fetch_assoc();

    $stmt->close();
}

// Get all products
$result = $conn->query(
    "SELECT * FROM products ORDER BY product_id ASC"
);

if (isset($_GET["success"])) {
    $message = htmlspecialchars($_GET["success"]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Products | EqiCare</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f6fc;
    color: #243247;
}

.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 20px;
}

h1 {
    color: #174b87;
}

.form-box, .table-box {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-top: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    margin: 8px 0 16px;
    border: 1px solid #ccd6e2;
    border-radius: 7px;
    font-size: 15px;
}

textarea {
    min-height: 90px;
    resize: vertical;
}

button, .btn {
    display: inline-block;
    border: none;
    padding: 10px 16px;
    border-radius: 7px;
    background: #1765b1;
    color: white;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

button:hover, .btn:hover {
    background: #10477f;
}

.secondary {
    background: #667788;
}

.status-btn {
    background: #198754;
}

.inactive-btn {
    background: #dc3545;
}

.success {
    background: #d8f5e4;
    color: #146c43;
    padding: 12px;
    border-radius: 7px;
}

.error {
    background: #ffe0e0;
    color: #a40000;
    padding: 12px;
    border-radius: 7px;
}

.product-image {
    width: 75px;
    height: 65px;
    object-fit: contain;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e4eaf0;
    text-align: left;
}

th {
    background: #eaf2fb;
}

.table-scroll {
    overflow-x: auto;
}

small {
    color: #667788;
}

@media(max-width:600px) {
    .container {
        padding: 12px;
        margin: 10px auto;
    }

    .form-box, .table-box {
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="container">

    <a href="dashboard.php" class="btn secondary">
        ← Back to Dashboard
    </a>

    <h1>Manage Medical Products</h1>
    <p>Add, edit and manage EqiCare medical items.</p>

    <?php if ($message !== ""): ?>
        <div class="success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="form-box">

        <h2>
            <?= $edit_product ? "Edit Product" : "Add New Product" ?>
        </h2>

        <form method="POST" action="manage_products.php">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION["product_csrf"]) ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="product_id"
                   value="<?= (int)($edit_product["product_id"] ?? 0) ?>">

            <label>Product Name</label>
            <input type="text" name="product_name" required
                   value="<?= htmlspecialchars($edit_product["product_name"] ?? "") ?>"
                   placeholder="Enter product name">

            <label>Category</label>
            <select name="category" required>
                <option value="">Select Category</option>

                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"
                        <?= (($edit_product["category"] ?? "") === $cat) ? "selected" : "" ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Description</label>
            <textarea name="description"
                      placeholder="Enter product description"><?= htmlspecialchars($edit_product["description"] ?? "") ?></textarea>

            <label>Select Product Image</label>
            <select name="image" required>
                <?php foreach ($images as $img): ?>
                    <option value="<?= htmlspecialchars($img) ?>"
                        <?= (($edit_product["image_path"] ?? "") === "assets/images/products/" . $img) ? "selected" : "" ?>>
                        <?= htmlspecialchars($img) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>
                <input type="checkbox"
                       name="prescription_required"
                       value="1"
                       style="width:auto"
                       <?= !empty($edit_product["prescription_required"]) ? "checked" : "" ?>>
                Prescription Required
            </label>

            <br><br>

            <button type="submit">
                <?= $edit_product ? "Update Product" : "Add Product" ?>
            </button>

            <?php if ($edit_product): ?>
                <a href="manage_products.php" class="btn secondary">
                    Cancel Edit
                </a>
            <?php endif; ?>

        </form>

        <small>
            Images are selected from assets/images/products/.
        </small>

    </div>

    <div class="table-box">

        <h2>All Medical Products</h2>

        <div class="table-scroll">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Prescription</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php while ($product = $result->fetch_assoc()): ?>

                <tr>

                    <td><?= (int)$product["product_id"] ?></td>

                    <td>
                        <img class="product-image"
                             src="../<?= htmlspecialchars($product["image_path"]) ?>"
                             alt="Product">
                    </td>

                    <td><?= htmlspecialchars($product["product_name"]) ?></td>

                    <td><?= htmlspecialchars($product["category"]) ?></td>

                    <td>
                        <?= $product["prescription_required"] ? "Yes" : "No" ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($product["product_status"] ?? "") ?>
                    </td>

                    <td>

                        <a class="btn"
                           href="manage_products.php?edit=<?= (int)$product["product_id"] ?>">
                            Edit
                        </a>

                        <form method="POST" action="manage_products.php"
                              style="display:inline-block">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION["product_csrf"]) ?>">

                            <input type="hidden" name="action" value="status">

                            <input type="hidden" name="product_id"
                                   value="<?= (int)$product["product_id"] ?>">

                            <?php if ($product["product_status"] === "active"): ?>

                                <input type="hidden" name="new_status" value="inactive">

                                <button type="submit" class="inactive-btn">
                                    Deactivate
                                </button>

                            <?php else: ?>

                                <input type="hidden" name="new_status" value="active">

                                <button type="submit" class="status-btn">
                                    Activate
                                </button>

                            <?php endif; ?>

                        </form>

                    </td>

                </tr>

                <?php endwhile; ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>