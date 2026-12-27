<?php
session_start();

require_once __DIR__ . "/db.php";

$error = "";

if (empty($_SESSION["login_csrf"])) {
    $_SESSION["login_csrf"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["login_csrf"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($email === "" || $password === "") {
            $error = "Please enter email and password.";
        } else {

            $stmt = $conn->prepare(
                "SELECT user_id, full_name, email, password_hash, role, account_status
                 FROM users
                 WHERE email = ?
                 AND role IN ('recipient', 'donor')
                 LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $user = $result->fetch_assoc();

                if (!password_verify($password, $user["password_hash"])) {
                    $error = "Incorrect email or password.";

                } elseif ($user["account_status"] === "pending") {
                    $error = "Your account is waiting for Admin verification.";

                } elseif ($user["account_status"] === "inactive") {
                    $error = "Your account has been rejected or is inactive.";

                } elseif ($user["account_status"] === "blocked") {
                    $error = "Your account has been blocked.";

                } elseif ($user["account_status"] !== "active") {
                    $error = "Your account cannot login.";
                    
                } else {

                    session_regenerate_id(true);

                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["user_name"] = $user["full_name"];
                    $_SESSION["user_email"] = $user["email"];
                    $_SESSION["user_role"] = $user["role"];
                    $_SESSION["user_logged_in"] = true;

                    unset($_SESSION["login_csrf"]);

                    if ($user["role"] === "recipient") {
                        header("Location: Recipient/dashboard.php");
                        exit;
                    }

                    if ($user["role"] === "donor") {
                        header("Location: Donor/dashboard.php");
                        exit;
                    }
                }

            } else {
                $error = "Incorrect email or password.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - EqiCare</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f6fc;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
}

.login-box {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 30px;
    border-radius: 14px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
}

h2 {
    text-align: center;
    color: #1769aa;
}

.subtitle {
    text-align: center;
    color: #666;
    margin-bottom: 25px;
}

label {
    display: block;
    margin: 14px 0 7px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 7px;
    font-size: 15px;
}

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 55px;
}

.toggle {
    position: absolute;
    right: 12px;
    top: 12px;
    border: none;
    background: none;
    color: #1769aa;
    cursor: pointer;
}

button.login-btn {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
    background: #1769aa;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
}

button.login-btn:hover {
    background: #10558d;
}

.error {
    background: #ffe5e5;
    color: #b00020;
    padding: 11px;
    border-radius: 6px;
    margin-bottom: 15px;
}

.links {
    text-align: center;
    margin-top: 20px;
}

.links a {
    color: #1769aa;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="login-box">

    <h2>Welcome to EqiCare</h2>
    <p class="subtitle">Login to your account</p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["login_csrf"]) ?>"
        >

        <label>Email Address</label>
        <input
            type="email"
            name="email"
            placeholder="Enter your email"
            required
        >

        <label>Password</label>

        <div class="password-box">
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button
                type="button"
                class="toggle"
                onclick="togglePassword()"
            >Show</button>
        </div>

        <button type="submit" class="login-btn">
            Login
        </button>

    </form>

    <div class="links">
        Don't have an account?
        <a href="Register.php">Register</a>
        <br><br>
        <a href="Index.php">Back to Home</a>
    </div>

</div>

<script>
function togglePassword() {
    const password = document.getElementById("password");
    const button = document.querySelector(".toggle");

    if (password.type === "password") {
        password.type = "text";
        button.textContent = "Hide";
    } else {
        password.type = "password";
        button.textContent = "Show";
    }
}
</script>

</body>
</html>