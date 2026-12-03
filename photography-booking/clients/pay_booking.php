
<?php
session_start();
require_once "../database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$sql = "SELECT 
            b.booking_id,
            b.booking_reference,
            b.event_date,
            b.booking_status,
            b.total_price,
            p.package_name,
            COALESCE((
                SELECT SUM(pay.amount)
                FROM payments pay
                WHERE pay.booking_id = b.booking_id
                AND pay.verification_status = 'Verified'
            ), 0) AS amount_paid
        FROM bookings b
        JOIN packages p ON b.package_id = p.package_id
        WHERE b.booking_id = ?
        AND b.customer_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found or access denied.");
}

$balance = max(0, (float)$booking['total_price'] - (float)$booking['amount_paid']);

if (in_array($booking['booking_status'], ['rejected', 'cancelled'])) {
    die("Payments are unavailable for this booking.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Payment | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container py-5">

    <div class="card shadow-sm mx-auto" style="max-width:700px;">
        <div class="card-body p-4">

            <h2 class="mb-3">Make Payment</h2>

            <p class="text-muted">
                Booking: <?= htmlspecialchars($booking['booking_reference']) ?>
            </p>

            <hr>

            <div class="mb-3">
                <strong>Package:</strong>
                <?= htmlspecialchars($booking['package_name']) ?>
            </div>

            <div class="mb-3">
                <strong>Event Date:</strong>
                <?= htmlspecialchars($booking['event_date']) ?>
            </div>

            <div class="mb-3">
                <strong>Total Booking Cost:</strong>
                UGX <?= number_format($booking['total_price']) ?>
            </div>

            <div class="mb-3">
                <strong>Amount Already Paid:</strong>
                UGX <?= number_format($booking['amount_paid']) ?>
            </div>

            <div class="mb-3">
                <strong>Outstanding Balance:</strong>
                <span class="text-danger fw-bold">
                    UGX <?= number_format($balance) ?>
                </span>
            </div>

            <hr>

            <?php if ($balance <= 0): ?>

                <div class="alert alert-success">
                    This booking is fully paid.
                </div>

            <?php else: ?>

                <form action="submit_payment.php" method="POST">

                    <input type="hidden" name="booking_id"
                           value="<?= (int)$booking['booking_id'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Payment Amount (UGX)</label>

                        <input type="number"
                               name="amount"
                               class="form-control"
                               min="1"
                               max="<?= htmlspecialchars((string)$balance) ?>"
                               step="1"
                               required>

                        <small class="text-muted">
                            You can pay part of the balance or the full remaining amount.
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>

                        <select name="payment_method" class="form-select" required>
                            <option value="">Select Payment Method</option>
                            <option value="Cash">Cash</option>
                            <option value="MTN MoMo">MTN Mobile Money</option>
                            <option value="Airtel Money">Airtel Money</option>
                        </select>
                    </div>


                    <div class="mb-3">
                        <label class="form-label">Transaction Reference (Mobile Money only)</label>

                        <input type="text"
                         name="transaction_reference"
                         class="form-control"
                         placeholder="Enter Mobile Money transaction reference">
                    </div>

                    

                    <button type="submit" class="btn btn-warning w-100">
                        Submit Payment
                    </button>

                </form>

            <?php endif; ?>

            <a href="payments.php" class="btn btn-secondary mt-3 w-100">
                Back to My Payments
            </a>

        </div>
    </div>

</div>

<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
