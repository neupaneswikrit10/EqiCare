<?php
session_start();
require_once dirname(__DIR__) . "/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$error = "";

if (empty($_SESSION["admin_login_token"])) {
    $_SESSION["admin_login_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (
        !hash_equals($_SESSION["admin_login_token"], $token)
    ) {
        $error = "Invalid request. Please refresh the page.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
        $error = "Invalid email or password.";

    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT user_id, full_name, email, password_hash
                 FROM users
                 WHERE email = ?
                 AND role = 'admin'
                 AND account_status = 'active'
                 LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();

            $stmt->close();

            if ($admin && password_verify($password, $admin["password_hash"])) {

                session_regenerate_id(true);

                $_SESSION["admin_id"] = (int) $admin["user_id"];
                $_SESSION["admin_name"] = $admin["full_name"];
                $_SESSION["admin_email"] = $admin["email"];
                $_SESSION["admin_logged_in"] = true;

                unset($_SESSION["admin_login_token"]);

                header("Location: dashboard.php");
                exit;

            } else {
                $error = "Invalid email or password.";
            }

        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = "Login failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | EqiCare</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px 15px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
            background: #f1f6fc;
            color: #263449;
        }

        .login-box {
            width: 100%;
            max-width: 430px;
            padding: 32px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        h1 {
            text-align: center;
            color: #1769aa;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #667085;
            margin-bottom: 28px;
        }

        label {
            display: block;
            font-weight: bold;
            margin: 16px 0 7px;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ccd5e0;
            border-radius: 7px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #1769aa;
        }

        .password-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-box input {
            padding-right: 48px;
        }

        .eye-btn {
            position: absolute;
            right: 5px;
            width: 40px;
            padding: 8px;
            margin: 0;
            background: transparent;
            color: #1769aa;
            border: none;
            cursor: pointer;
            font-size: 18px;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            margin-top: 24px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-btn:hover {
            background: #105487;
        }

        .error {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 7px;
            background: #fff0f0;
            color: #a32323;
        }

        .home-link {
            text-align: center;
            margin-top: 22px;
        }

        .home-link a {
            color: #1769aa;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="login-box">

    <h1>EqiCare Admin</h1>
    <p class="subtitle">Sign in to your administrator account</p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="token"
            value="<?php echo htmlspecialchars($_SESSION["admin_login_token"]); ?>">

        <label>Email Address</label>
        <input
            type="email"
            name="email"
            placeholder="Enter admin email"
            autocomplete="username"
            required
        >

        <label>Password</label>

        <div class="password-box">
            <input
                type="password"
                id="adminPassword"
                name="password"
                placeholder="Enter admin password"
                autocomplete="current-password"
                required
            >

            <button
                type="button"
                class="eye-btn"
                onclick="togglePassword()"
            >👁️</button>
        </div>

        <button type="submit" class="login-btn">
            Login to Dashboard
        </button>

    </form>

    <div class="home-link">
        <a href="../index.php">Back to EqiCare Homepage</a>
    </div>

</div>

<script>
function togglePassword() {
    const password = document.getElementById("adminPassword");
    const button = document.querySelector(".eye-btn");

    if (password.type === "password") {
        password.type = "text";
        button.textContent = "🙈";
    } else {
        password.type = "password";
        button.textContent = "👁️";
    }
}
</script>

</body>
</html>