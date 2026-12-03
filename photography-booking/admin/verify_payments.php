<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Retrieve pending Mobile Money payments
$sql = "SELECT 
            payments.payment_id,
            payments.booking_id,
            payments.amount,
            payments.payment_method,
            payments.transaction_reference,
            payments.payment_date,
            payments.notes,
            bookings.booking_reference,
            users.full_name
        FROM payments
        INNER JOIN bookings 
            ON payments.booking_id = bookings.booking_id
        INNER JOIN users 
            ON bookings.customer_id = users.user_id
        WHERE payments.verification_status = 'Pending'
        ORDER BY payments.payment_date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Payments | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container mt-5">

    <h2 class="mb-4">Pending Payment Verification</h2>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">

            <thead class="table-dark">
                <tr>
                    <th>Customer</th>
                    <th>Booking Reference</th>
                    <th>Payment Method</th>
                    <th>Amount (UGX)</th>
                    <th>Transaction Reference</th>
                    <th>Date</th>
                    <th>Notes</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($payments) > 0): ?>

                    <?php foreach ($payments as $payment): ?>

                        <tr>
                            <td><?php echo htmlspecialchars($payment["full_name"]); ?></td>

                            <td><?php echo htmlspecialchars($payment["booking_reference"]); ?></td>

                            <td><?php echo htmlspecialchars($payment["payment_method"]); ?></td>

                            <td><?php echo number_format($payment["amount"]); ?></td>

                            <td>
                                <?php echo htmlspecialchars($payment["transaction_reference"] ?? ""); ?>
                            </td>

                            <td><?php echo htmlspecialchars($payment["payment_date"]); ?></td>

                            <td><?php echo htmlspecialchars($payment["notes"] ?? ""); ?></td>

                            <td>
                                <a href="process_verification.php?id=<?php echo $payment["payment_id"]; ?>&action=verify"
                                   class="btn btn-success btn-sm mb-1">
                                   Verify
                                </a>

                                <a href="process_verification.php?id=<?php echo $payment["payment_id"]; ?>&action=reject"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to reject this payment?');">
                                   Reject
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center">
                            No pending payments awaiting verification.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>
    </div>

    <a href="dashboard.php" class="btn btn-dark mt-3">Back to Dashboard</a>

</div>

</body>
</html>