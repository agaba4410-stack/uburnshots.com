
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit;
}

$message = "";

$stmt = $conn->query("SELECT package_id, package_name, price FROM packages WHERE status = 'active' ORDER BY package_name");
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $package_id = (int) $_POST["package_id"];
    $event_date = $_POST["event_date"];
    $event_time = $_POST["event_time"];
    $event_location = trim($_POST["event_location"]);
    $special_requests = trim($_POST["special_requests"]);

    // Find the selected package and its price
    $stmt = $conn->prepare("SELECT package_id, price FROM packages WHERE package_id = ? AND status = 'active'");
    $stmt->execute([$package_id]);
    $package = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$package) {
        $message = "Please select a valid package.";
    } elseif (empty($event_date) || $event_date < date("Y-m-d")) {
        $message = "Please select a valid future event date.";
    } elseif (empty($event_time) || empty($event_location)) {
        $message = "Please fill in all required fields.";
    } else {

        $total_price = $package["price"];
        $booking_reference = "UBS-" . strtoupper(bin2hex(random_bytes(4)));

        $sql = "INSERT INTO bookings
        (booking_reference, customer_id, package_id, event_date, event_time,
        event_location, special_requests, total_price, booking_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

        $stmt = $conn->prepare($sql);

        $success = $stmt->execute([
            $booking_reference,
            $_SESSION["user_id"],
            $package_id,
            $event_date,
            $event_time,
            $event_location,
            $special_requests,
            $total_price
        ]);

        if ($success) {
            $message = "Booking submitted successfully! Reference: " . $booking_reference;
        } else {
            $message = "Booking failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book a Session | UBURNSHOTS</title>

    <link rel="stylesheet" href="bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-dark bg-black">
    <div class="container">
        <a class="navbar-brand gold-text fw-bold" href="index.php">
            UBURNSHOTS
        </a>

        <nav>
            <a href="packages.php" class="btn btn-outline-light btn-sm">
                Packages
            </a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
            Logout
            </a>

        </nav>

        
    </div>
</nav>

<section class="register-section py-5">

    <div class="container">

        <div class="row justify-content-center">

            <div class="col-lg-7">

                <div class="register-card shadow p-4 p-md-5">

                    <h2 class="text-center fw-bold mb-2">
                        Book a Photography Session
                    </h2>

                    <p class="text-center text-muted mb-4">
                        Select your package and provide your event details.
                    </p>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-info">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label">Photography Package</label>

                            <select name="package_id" class="form-select" required>
                                <option value="">Select a package</option>

                                <?php foreach ($packages as $package): ?>
                                    <option value="<?php echo $package["package_id"]; ?>">
                                        <?php echo htmlspecialchars($package["package_name"]); ?>
                                        - UGX <?php echo number_format($package["price"]); ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Event Date</label>
                            <input type="date" name="event_date"
                                   min="<?php echo date('Y-m-d'); ?>"
                                   class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Event Time</label>
                            <input type="time" name="event_time"
                                   class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Event Location</label>
                            <input type="text" name="event_location"
                                   class="form-control"
                                   placeholder="Where will the event take place?"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Special Requests</label>
                            <textarea name="special_requests"
                                      class="form-control" rows="4"
                                      placeholder="Any additional information?"></textarea>
                        </div>

                        <button type="submit" class="btn btn-gold w-100">
                            Submit Booking
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</section>

<footer class="py-3 text-center">
    <p class="mb-0">
        &copy; 2026 UBURNSHOTS Photography Studio | Ibanda, Uganda
    </p>
</footer>

</body>
</html>
