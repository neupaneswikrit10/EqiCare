<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="EqiCare connects people with disabilities who need medical equipment with generous donors.">

    <title>EqiCare | Give Hope, Share Care</title>

    <link rel="stylesheet"
          href="assets/css/style.css">
</head>

<body>

<!-- NAVIGATION BAR -->

<header class="navbar">
    <div class="container nav-content">

        <a href="index.php" class="logo">
            EqiCare
        </a>

        <nav class="nav-links" aria-label="Main navigation">

            <a href="index.php">Home</a>

            <a href="about.php">About</a>

            <a href="#products">Products</a>

            <a href="#how-it-works">How It Works</a>

            <a href="#contact">Contact</a>

            <a href="login.php" class="btn btn-outline">
                Login
            </a>

            <a href="register.php" class="btn">
                Register
            </a>

        </nav>

    </div>
</header>


<!-- HERO SECTION -->

<main>

<section class="hero">

    <div class="container hero-content">

        <div class="hero-text">

            <h1>
                Give Hope,<br>
                Share Care.
            </h1>

            <p>
                EqiCare connects people with disabilities
                who need medical equipment with generous
                donors who are ready to help.

                Together, we can make healthcare support
                accessible to everyone.
            </p>

            <a href="register.php" class="btn">
                Get Help
            </a>

            <a href="register.php" class="btn btn-outline">
                Become a Donor
            </a>

        </div>

        <div class="hero-image">

            <img
                src="https://placehold.co/600x400/e3f2fd/145b96?text=EqiCare+Healthcare+Support"
                alt="Illustration representing accessible healthcare support">

        </div>

    </div>

</section>


<!-- PRODUCTS SECTION -->

<section class="section" id="products">

    <div class="container">

        <div class="section-title">

            <h2>Medical Equipment</h2>

            <p>
                Essential products that people may request
                through EqiCare.
            </p>

        </div>

        <div class="card-grid">

            <div class="card">

                <img
                    src="https://placehold.co/300x190/e3f2fd/145b96?text=Wheelchair"
                    alt="Wheelchair">

                <h3>Wheelchair</h3>

                <p>
                    Mobility support for people who need
                    assistance moving around.
                </p>

            </div>


            <div class="card">

                <img
                    src="https://placehold.co/300x190/e3f2fd/145b96?text=Crutches"
                    alt="Crutches">

                <h3>Crutches</h3>

                <p>
                    Walking support equipment for people
                    with mobility difficulties.
                </p>

            </div>


            <div class="card">

                <img
                    src="https://placehold.co/300x190/e3f2fd/145b96?text=Medical+Bed"
                    alt="Medical bed">

                <h3>Medical Bed</h3>

                <p>
                    Medical beds for people who need
                    special care at home.
                </p>

            </div>


            <div class="card">

                <img
                    src="https://placehold.co/300x190/e3f2fd/145b96?text=Hearing+Aid"
                    alt="Hearing aid">

                <h3>Hearing Aid</h3>

                <p>
                    Hearing assistance devices for
                    people with hearing difficulties.
                </p>

            </div>


            <div class="card">

                <img
                    src="https://placehold.co/300x190/e3f2fd/145b96?text=Medical+Equipment"
                    alt="Medical equipment">

                <h3>Medical Equipment</h3>

                <p>
                    Essential healthcare equipment
                    for people in need.
                </p>

            </div>


            <div class="card">

                <img
                    src="https://placehold.co/300x190/e3f2fd/145b96?text=Medicines"
                    alt="Medicine packages">

                <h3>Medicines</h3>

                <p>
                    Eligible medicines provided through
                    verified donation channels.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- HOW IT WORKS -->

<section class="section steps" id="how-it-works">

    <div class="container">

        <div class="section-title">

            <h2>How EqiCare Works</h2>

            <p>
                Simple steps to give and receive support.
            </p>

        </div>

        <div class="card-grid">

            <div class="step-card">

                <div class="step-number">1</div>

                <h3>Create Account</h3>

                <p>
                    Register as a recipient or donor.
                </p>

            </div>


            <div class="step-card">

                <div class="step-number">2</div>

                <h3>Request or Donate</h3>

                <p>
                    Request medical products or
                    list items for donation.
                </p>

            </div>


            <div class="step-card">

                <div class="step-number">3</div>

                <h3>Get Connected</h3>

                <p>
                    Admin verifies and matches
                    donations with requests.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- DONATION SECTION -->

<section class="donation">

    <div class="container">

        <h2>Your Donation Can Change a Life</h2>

        <p>
            Share your unused medical equipment
            and help someone who needs it.
        </p>

        <a href="register.php" class="btn">
            Donate Now
        </a>

    </div>

</section>

</main>


<!-- FOOTER -->



    <!-- CONTACT SECTION -->
<section class="section" id="contact">
    <div class="container">

        <div class="section-title">
            <h2>Contact Us</h2>
            <p>Have a question or suggestion? Send us a message.</p>
        </div>

        <form action="contact.php" method="POST" class="contact-form">

            <input
                type="text"
                name="name"
                placeholder="Your Full Name"
                required
            >

            <input
                type="email"
                name="email"
                placeholder="Your Gmail Address"
                required
            >

            <textarea
                name="message"
                placeholder="Write your message here..."
                rows="6"
                required
            ></textarea>

            <button type="submit" class="btn">
                Send Message
            </button>

        </form>

    </div>
</section>

<footer class="footer" id="contact">

    <div class="container">

        <h2>EqiCare</h2>

        <p>Give Hope, Share Care.</p>

        <p>
            Supporting people with disabilities
            through medical assistance and donations.
        </p>

        <p>
            &copy; <?php echo date("Y"); ?>
            EqiCare. All rights reserved.
        </p>

    </div>

</footer>

</body>
</html>