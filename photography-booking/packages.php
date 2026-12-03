
<?php
require_once "database.php";

$sql = "SELECT packages.*, categories.category_name
        FROM packages
        INNER JOIN categories
        ON packages.category_id = categories.category_id
        WHERE packages.status = 'active'
        ORDER BY packages.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Photography Packages | UBURNSHOTS</title>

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
                    <a class="nav-link" href="services.php">Services</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="packages.php">Packages</a>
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

<!-- Packages Header -->
<section class="services-header text-center">
    <div class="container">
        <h1>Our Photography Packages</h1>
        <p>
            Choose a package that suits your special occasion
            and budget.
        </p>
    </div>
</section>

<!-- Packages -->
<section class="py-5 bg-light">
    <div class="container">

        <div class="row g-4">

            <?php if (count($packages) > 0): ?>

                <?php foreach ($packages as $package): ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="package-card h-100">
                            <?php
$package_images = [
    'Wedding Premium' => 'wedding.png',
    'Wedding Basic' =>'wedding.png',
    'Birthday Premium' => 'birthday.jpg',
    'Birthday Basic' => 'birthday.jpg',
    'Graduation Premium' => 'graduation.jpg',
    'Graduation Basic' => 'graduation.jpg',
    'Corporate Premium' => 'coperate.jpg',
    'Corporate Basic' => 'coperate.jpg',
    'Studio Portraits Basic' => 'studio.jpg',
    'Studio Portraits Premium' => 'studio.jpg',
    'Outdoor Premium' => 'outdoor.jpg',
    'Outdoor Basic' => 'outdoor.jpg'
];

$image_name = $package_images[$package["package_name"]] ?? 'studio.jpg';
?>

<img src="assets/images/packages/<?php echo htmlspecialchars($image_name); ?>"
     class="package-image image-fluid"
     alt="<?php echo htmlspecialchars($package["package_name"]); ?>">
                         

                            <div class="package-card-body">

                                <span class="package-category">
                                    <?php echo htmlspecialchars($package["category_name"]); ?>
                                </span>

                                <h3 class="mt-3">
                                    <?php echo htmlspecialchars($package["package_name"]); ?>
                                </h3>

                                <h4 class="package-price">
                                    UGX <?php echo number_format((float)$package["price"]); ?>
                                </h4>

                                <p>
                                    <?php echo htmlspecialchars($package["description"]); ?>
                                </p>

                                <p>
                                    <strong>Duration:</strong>
                                    <?php echo htmlspecialchars($package["duration"]); ?>
                                </p>

                                <h6>Package Features</h6>

                                <p>
                                    <?php echo nl2br(htmlspecialchars($package["package_features"])); ?>
                                </p>

                                <a href="login.php" class="btn btn-gold w-100">
                                    Book This Package
                                </a>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12 text-center">
                    <h4>No packages available yet.</h4>
                    <p>Check back soon for our photography packages.</p>
                </div>

            <?php endif; ?>

        </div>

    </div>
</section>

<section>
    <div class="container text-center py-5">
            <a href="book.php" class="btn btn-dark btn-lg">
                MAKE A BOOKING
            </a>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 text-center footer">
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
