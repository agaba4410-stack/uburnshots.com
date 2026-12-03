
<?php
session_start();
require_once "../database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT 
            b.booking_id,
            b.booking_reference,
            b.event_date,
            b.booking_status,
            b.total_price,
            p.package_name,
            COALESCE(SUM(CASE 
                WHEN pay.verification_status = 'Verified' 
                THEN pay.amount ELSE 0 
            END), 0) AS amount_paid
        FROM bookings b
        JOIN packages p ON b.package_id = p.package_id
        LEFT JOIN payments pay ON b.booking_id = pay.booking_id
        WHERE b.customer_id = ?
        GROUP BY b.booking_id
        ORDER BY b.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payments | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container py-5">

    <h2 class="mb-2">My Payments</h2>
    <p class="text-muted mb-4">Manage booking fees and outstanding balances.</p>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Booking</th>
                    <th>Package</th>
                    <th>Event Date</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <?php
                    $balance = (float)$booking['total_price'] - (float)$booking['amount_paid'];
                    ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($booking['booking_reference']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($booking['package_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($booking['event_date']) ?>
                        </td>

                        <td>
                            UGX <?= number_format($booking['total_price']) ?>
                        </td>

                        <td>
                            UGX <?= number_format($booking['amount_paid']) ?>
                        </td>

                        <td>
                            UGX <?= number_format(max(0, $balance)) ?>
                        </td>

                        <td>
                            <?php if ($balance > 0 && !in_array($booking['booking_status'], ['rejected', 'cancelled'])): ?>
                                <a href="pay_booking.php?id=<?= (int)$booking['booking_id'] ?>"
                                   class="btn btn-sm btn-warning">
                                    Pay Now
                                </a>
                            <?php elseif ($balance <= 0): ?>
                                <span class="badge bg-success">Fully Paid</span>
                            <?php else: ?>
                                <span class="text-muted">Unavailable</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($bookings)): ?>
                    <tr>
                        <td colspan="7" class="text-center">
                            You have no bookings yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <a href="dashboard.php" class="btn btn-secondary mt-3">
        Back to Dashboard
    </a>

</div>

<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
