<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Retrieve bookings and payment totals
$sql = "SELECT 
            bookings.booking_id,
            bookings.booking_reference,
            bookings.event_date,
            bookings.total_price,
            bookings.booking_status,
            users.full_name,
            packages.package_name,
            COALESCE(SUM(payments.amount), 0) AS total_paid
        FROM bookings
        INNER JOIN users 
            ON bookings.customer_id = users.user_id
        INNER JOIN packages 
            ON bookings.package_id = packages.package_id
        LEFT JOIN payments 
            ON bookings.booking_id = payments.booking_id
            AND payments.verification_status = 'Verified'
        GROUP BY 
            bookings.booking_id,
            bookings.booking_reference,
            bookings.event_date,
            bookings.total_price,
            bookings.booking_status,
            users.full_name,
            packages.package_name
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
    <title>Payment Management | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container mt-5">

    <h2 class="mb-4">Payment Management</h2>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">

            <thead class="table-dark">
                <tr>
                    <th>Booking Reference</th>
                    <th>Customer</th>
                    <th>Package</th>
                    <th>Event Date</th>
                    <th>Total Price (UGX)</th>
                    <th>Total Paid (UGX)</th>
                    <th>Balance (UGX)</th>
                    <th>Booking Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($bookings as $booking): ?>

                    <?php
                    $balance = $booking["total_price"] - $booking["total_paid"];
                    ?>

                    <tr>
                        <td><?php echo htmlspecialchars($booking["booking_reference"]); ?></td>

                        <td><?php echo htmlspecialchars($booking["full_name"]); ?></td>

                        <td><?php echo htmlspecialchars($booking["package_name"]); ?></td>

                        <td><?php echo htmlspecialchars($booking["event_date"]); ?></td>

                        <td><?php echo number_format($booking["total_price"]); ?></td>

                        <td><?php echo number_format($booking["total_paid"]); ?></td>

                        <td>
                            <?php echo number_format($balance); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($booking["booking_status"]); ?>
                        </td>

                        <td>
                            <a href="record_payment.php?id=<?php echo $booking["booking_id"]; ?>"
                               class="btn btn-sm btn-warning">
                                Record Payment
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>
    </div>

    <a href="dashboard.php" class="btn btn-dark mt-3">Back to Dashboard</a>

</div>

</body>
</html>