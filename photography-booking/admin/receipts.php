<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Retrieve all generated receipts
$sql = "SELECT
            receipts.receipt_id,
            receipts.receipt_number,
            receipts.issue_date,
            payments.amount,
            payments.payment_method,
            bookings.booking_reference,
            users.full_name
        FROM receipts
        INNER JOIN payments
            ON receipts.payment_id = payments.payment_id
        INNER JOIN bookings
            ON payments.booking_id = bookings.booking_id
        INNER JOIN users
            ON bookings.customer_id = users.user_id
        WHERE payments.verification_status = 'Verified'
        ORDER BY receipts.issue_date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$receipts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt History | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container mt-5">

    <h2 class="mb-4">Receipt History</h2>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">

            <thead class="table-dark">
                <tr>
                    <th>Receipt Number</th>
                    <th>Customer</th>
                    <th>Booking Reference</th>
                    <th>Payment Method</th>
                    <th>Amount (UGX)</th>
                    <th>Issue Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($receipts) > 0): ?>

                    <?php foreach ($receipts as $receipt): ?>

                        <tr>
                            <td><?php echo htmlspecialchars($receipt["receipt_number"]); ?></td>

                            <td><?php echo htmlspecialchars($receipt["full_name"]); ?></td>

                            <td><?php echo htmlspecialchars($receipt["booking_reference"]); ?></td>

                            <td><?php echo htmlspecialchars($receipt["payment_method"]); ?></td>

                            <td><?php echo number_format($receipt["amount"]); ?></td>

                            <td><?php echo htmlspecialchars($receipt["issue_date"]); ?></td>

                            <td>
                                <a href="receipt.php?id=<?php echo $receipt["receipt_id"]; ?>"
                                   class="btn btn-warning btn-sm">
                                    View / Print
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center">
                            No receipts have been generated yet.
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