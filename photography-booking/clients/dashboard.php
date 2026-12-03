
<?php
session_start();
require_once "../database.php";

// Protect the dashboard
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$full_name = $_SESSION["full_name"];

// Count customer bookings
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM bookings WHERE customer_id = ?"
);
$stmt->execute([$user_id]);
$total_bookings = $stmt->fetchColumn();

// Count pending bookings
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM bookings
     WHERE customer_id = ? AND booking_status = 'pending'"
);
$stmt->execute([$user_id]);
$pending_bookings = $stmt->fetchColumn();

// Get customer bookings
$stmt = $conn->prepare(
    "SELECT booking_reference, event_date, booking_status, total_price
     FROM bookings
     WHERE customer_id = ?
     ORDER BY created_at DESC"
);
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard | UBURNSHOTS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
</head>

<body>

<nav class="navbar navbar-dark bg-black">
    <div class="container">
        <a class="navbar-brand fw-bold" href="../index.php">
            UBURN<span class="gold-text">SHOTS</span>
        </a>
        <nav>
           <a href="../logout.php" class="btn btn-outline-light btn-sm">
             Logout
           </a>
          <a href="notifications.php" class="btn btn-outline-light btn-sm">
             Notifications
          </a>

          <a href="my_receipts.php" class="btn btn-outline-light btn-sm">
             My Receipts
          </a>

          <a href="payments.php" class="btn btn-outline-light btn-sm">
             Payments
          </a>

        </nav>

       
    </div>
</nav>

<div class="container py-5">

    <h2 class="fw-bold">
        Welcome, <?php echo htmlspecialchars($full_name); ?>
    </h2>

    <p class="text-muted">
        Welcome to your UBURNSHOTS customer dashboard.
    </p>

    <div class="row g-4 mt-3">

        <div class="col-md-6">
            <div class="dashboard-card p-4 shadow-sm">
                <h6>Total Bookings</h6>
                <h2><?php echo $total_bookings; ?></h2>
            </div>
        </div>

        <div class="col-md-6">
            <div class="dashboard-card p-4 shadow-sm">
                <h6>Pending Bookings</h6>
                <h2><?php echo $pending_bookings; ?></h2>
            </div>
        </div>

    </div>

    <div class="mt-5">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Your Bookings</h3>

            <a href="../services.php" class="btn btn-success">
                Book a Session
            </a>
        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-striped">

                <thead class="table-dark">
                    <tr>
                        <th>Booking Reference</th>
                        <th>Event Date</th>
                        <th>Status</th>
                        <th>Total Price (UGX)</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($bookings) > 0): ?>

                        <?php foreach ($bookings as $booking): ?>

                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($booking["booking_reference"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($booking["event_date"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($booking["booking_status"]); ?>
                                </td>

                                <td>
                                    <?php echo number_format($booking["total_price"]); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="text-center">
                                You haven't made any bookings yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<footer class="text-center bg-black text-white py-4">
    <p class="mb-0">&copy; 2026 UBURNSHOTS Photography Studio.</p>
    <small class="gold-text">Ibanda, Uganda</small>
</footer>

</body>
</html>
