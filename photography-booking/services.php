
<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services | UBURNSHOTS</title>

    <link href="bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-black">
    <div class="container">
        <a class="navbar-brand fw-bold gold-text" href="index.php">
            UBURNSHOTS
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="services.php">Services</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="register.php">Register</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="login.php">Login</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Services Header -->
<section class="services-header text-center">
    <div class="container">
        <h1>Our Photography Services</h1>
        <p>
            Capturing your special moments with creativity,
            passion and professionalism.
        </p>
    </div>
</section>

<!-- Services -->
<section class="py-5">
    <div class="container">
        <div class="row g-4">

            <div class="col-md-6 col-lg-4">
                <div class="service-card">
                    <h4>Wedding Photography</h4>
                    <p>
                        Beautifully capture your wedding ceremony,
                        celebrations and unforgettable memories.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="service-card">
                    <h4>Birthday Photography</h4>
                    <p>
                        Preserve the joy, excitement and special moments
                        of your birthday celebrations.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="service-card">
                    <h4>Graduation Photography</h4>
                    <p>
                        Celebrate your academic achievements with
                        professional graduation photographs.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="service-card">
                    <h4>Corporate Photography</h4>
                    <p>
                        Professional photography for businesses,
                        staff portraits and corporate events.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="service-card">
                    <h4>Studio Portraits</h4>
                    <p>
                        Enjoy personalized studio portraits for individuals,
                        couples, families and friends.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="service-card">
                    <h4>Outdoor Photography</h4>
                    <p>
                        Capture stunning photographs in beautiful
                        outdoor locations.
                    </p>
                </div>
            </div>

        </div>

        <div class="text-center mt-5">
            <a href="book.php" class="btn btn-gold">
                Book a Session
            </a>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 text-center">
    <div class="container">
        <p class="mb-0">
            &copy; 2026 UBURNSHOTS Photography Studio.
            Ibanda, Uganda.
        </p>
    </div>
</footer>

<script src="bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
