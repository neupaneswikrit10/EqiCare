<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - EqiCare</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .about-content {
            max-width: 900px;
            margin: auto;
            text-align: center;
        }

        .about-content p {
            font-size: 17px;
            color: #536477;
            margin-bottom: 20px;
        }

        .about-card {
            background: #edf6ff;
            padding: 25px;
            border-radius: 12px;
            margin-top: 25px;
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="container nav-content">
        <a href="index.php" class="logo">EqiCare</a>

        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="about.php">About Us</a>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        </div>
    </div>
</nav>

<section class="section">
    <div class="container">

        <div class="section-title">
            <h2>About EqiCare</h2>
            <p>Equal Care, Better Life</p>
        </div>

        <div class="about-content">

            <p>
                EqiCare is a donation-based medical assistance
                platform designed to support person with disabilities
                who cannot afford essential medical equipment and
                healthcare-related items.
            </p>

            <div class="about-card">
                <h2>Our Mission</h2>
                <p>
                    Our mission is to connect people who need medical
                    assistance with generous donors who are willing
                    to help. We aim to make essential medical items
                    more accessible to everyone.
                </p>
            </div>

            <div class="about-card">
                <h2>Our Vision</h2>
                <p>
                    We envision a society where every person,
                    regardless of financial condition or physical
                    disability, has an equal opportunity to access
                    essential medical support.
                </p>
            </div>

            <div class="about-card">
                <h2>Our Goal</h2>
                <p>
                    Our goal is to build a transparent and reliable
                    platform that encourages kindness, sharing and
                    equal access to medical assistance.
                </p>
            </div>

            <div class="about-card">
                <h2>How EqiCare Works</h2>
                <p>
                    Recipients can register and request the medical
                    items they need. Donors can register and list
                    items they wish to donate. Administrators review
                    requests and donations and help connect donors
                    with recipients.
                </p>
            </div>

        </div>
    </div>
</section>

<footer class="footer">
    <div class="container">
        <p>© <?php echo date("Y"); ?> EqiCare. All Rights Reserved.</p>
        <p>Equal Care, Better Life.</p>
    </div>
</footer>

</body>
</html>