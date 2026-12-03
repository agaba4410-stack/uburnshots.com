<?php
session_start();
require_once "../database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$sql = "SELECT bookings.*, 
               users.full_name, 
               users.email, 
               users.phone,
               packages.package_name
        FROM bookings
        INNER JOIN users 
            ON bookings.customer_id = users.user_id
        INNER JOIN packages 
            ON bookings.package_id = packages.package_id
        ORDER BY bookings.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Bookings | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand text-white" href="dashboard.php">
            UBURNSHOTS
        </a>

        <div>
            <a href="dashboard.php" class="btn btn-outline-light me-2">
                Dashboard
            </a>

            <a href="../logout.php" class="btn btn-gold">
                Logout
            </a>
        </div>
    </div>
</nav>

<section class="admin-dashboard">

    <div class="container">

        <div class="admin-welcome mb-4">
            <h2>Manage Bookings</h2>
            <p>View and manage photography booking requests.</p>
        </div>

        <div class="admin-table-card">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Package</th>
                            <th>Event Date</th>
                            <th>Event Time</th>
                            <th>Price (UGX)</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($bookings): ?>

                        <?php foreach ($bookings as $booking): ?>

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
                                    <?php echo htmlspecialchars($booking["event_time"]); ?>
                                </td>

                                <td>
                                    <?php echo number_format($booking["total_price"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($booking["booking_status"]); ?>
                                </td>

                                <td>
                                    <a href="booking_details.php?id=<?php echo $booking["booking_id"]; ?>"
                                       class="btn btn-gold btn-sm">
                                        View
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center">
                                No bookings found.
                            </td>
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