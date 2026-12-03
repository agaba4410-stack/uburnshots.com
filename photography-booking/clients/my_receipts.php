
<?php
session_start();
require_once "../database.php";

// Ensure customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT 
            r.receipt_number,
            r.receipt_id,
            r.issue_date,
            p.amount,
            p.payment_method,
            b.booking_reference,
            pk.package_name
        FROM receipts r
        JOIN payments p ON r.payment_id = p.payment_id
        JOIN bookings b ON p.booking_id = b.booking_id
        JOIN packages pk ON b.package_id = pk.package_id
        WHERE b.customer_id = ?
        AND p.verification_status = 'Verified'
        ORDER BY r.issue_date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$receipts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Receipts | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2>My Receipts</h2>
            <p class="text-muted">Receipts for your verified payments.</p>
        </div>

        <a href="dashboard.php" class="btn btn-dark">
            Back to Dashboard
        </a>
    </div>

    <?php if (count($receipts) > 0): ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Receipt Number</th>
                        <th>Booking Reference</th>
                        <th>Package</th>
                        <th>Amount (UGX)</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($receipts as $receipt): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($receipt['receipt_number']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($receipt['booking_reference']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($receipt['package_name']) ?>
                            </td>

                            <td>
                                <?= number_format((float)$receipt['amount']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($receipt['payment_method']) ?>
                            </td>

                            <td>
                                <?= date('d M Y', strtotime($receipt['issue_date'])) ?>
                            </td>

                            <td>
                                <a href="receipt.php?id=<?= (int)$receipt['receipt_id'] ?>"
                                   class="btn btn-sm btn-warning">
                                    View / Print
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>

        <div class="alert alert-info">
            You don't have any receipts yet. Receipts will appear here
            after your payments have been verified.
        </div>

    <?php endif; ?>

</div>

</body>
</html>
