<?php
session_start();
require_once "../database.php";

// Protect the admin dashboard
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Count all bookings
$stmt = $conn->query("SELECT COUNT(*) FROM bookings");
$total_bookings = $stmt->fetchColumn();

// Count pending bookings
$stmt = $conn->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'pending'");
$pending_bookings = $stmt->fetchColumn();

// Count confirmed bookings
$stmt = $conn->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'confirmed'");
$confirmed_bookings = $stmt->fetchColumn();

// Count customers
$stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'customer'");
$total_customers = $stmt->fetchColumn();

// Get recent bookings
$sql = "SELECT bookings.booking_reference,
               users.full_name,
               packages.package_name,
               bookings.event_date,
               bookings.booking_status
        FROM bookings
        INNER JOIN users ON bookings.customer_id = users.user_id
        INNER JOIN packages ON bookings.package_id = packages.package_id
        ORDER BY bookings.created_at DESC
        LIMIT 5";

$stmt = $conn->prepare($sql);
$stmt->execute();
$recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$admin_name = $_SESSION["full_name"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<!--navigation bar-->

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand text-white" href="../index.php">
            UBURNSHOTS
        </a>

        <div class="d-flex flex-wrap gap-2">
            <a href="reports.php" class="btn btn-outline-light">
                Reports
            </a>
            <a href="verify_payments.php" class="btn btn-outline-light">
                Verify Payments
            </a>
            <a href="receipts.php" class="btn btn-outline-light">
                Receipts
            </a>
            <a href="bookings.php" class="btn btn-outline-light">
                Manage Bookings
            </a>
            <a href="payment_history.php" class="btn btn-outline-light">
                Payment History
            </a>

            <a href="../logout.php" class="btn btn-danger">
                Logout
            </a>
        </div>
    </div>
</nav>


<section class="admin-dashboard">
    <div class="container">

        <div class="admin-welcome mb-4">
            <h2>Admin Dashboard</h2>
            <p>Welcome back, <?php echo htmlspecialchars($admin_name); ?>!</p>
            <p>Manage your photography studio from here.</p>
        </div>

        <div class="row g-4 mb-4">

            <div class="col-md-3">
                <div class="admin-stat-card">
                    <h6>Total Bookings</h6>
                    <h2><?php echo $total_bookings; ?></h2>
                </div>
            </div>

            <div class="col-md-3">
                <div class="admin-stat-card">
                    <h6>Pending Bookings</h6>
                    <h2><?php echo $pending_bookings; ?></h2>
                </div>
            </div>

            <div class="col-md-3">
                <div class="admin-stat-card">
                    <h6>Confirmed Bookings</h6>
                    <h2><?php echo $confirmed_bookings; ?></h2>
                </div>
            </div>

            <div class="col-md-3">
                <div class="admin-stat-card">
                    <h6>Total Customers</h6>
                    <h2><?php echo $total_customers; ?></h2>
                </div>
            </div>

        </div>

        <div class="admin-table-card">

            <h4 class="mb-4">Recent Bookings</h4>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Package</th>
                            <th>Event Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($recent_bookings): ?>

                        <?php foreach ($recent_bookings as $booking): ?>

                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($booking["booking_reference"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($booking["full_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($booking["package_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($booking["event_date"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($booking["booking_status"]); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">No bookings available.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>
</section>

<footer class="text-center py-4">
    <p class="mb-0">
        &copy; <?php echo date("Y"); ?> UBURNSHOTS Photography Studio
    </p>
</footer>

</body>
</html>