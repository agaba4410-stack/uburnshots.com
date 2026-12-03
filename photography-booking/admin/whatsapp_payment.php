
<?php
session_start();
require_once "../database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: payments.php");
    exit;
}

$payment_id = (int) $_GET['id'];

// Retrieve verified payment, receipt and customer details
$sql = "SELECT
            p.payment_id,
            p.booking_id,
            p.amount,
            p.payment_method,
            p.transaction_reference,
            p.payment_date,
            b.booking_reference,
            b.total_price,
            u.full_name,
            u.phone,
            pk.package_name,
            r.receipt_number
        FROM payments p
        JOIN bookings b ON p.booking_id = b.booking_id
        JOIN users u ON b.customer_id = u.user_id
        JOIN packages pk ON b.package_id = pk.package_id
        LEFT JOIN receipts r ON r.payment_id = p.payment_id
        WHERE p.payment_id = ?
        AND p.verification_status = 'Verified'";

$stmt = $conn->prepare($sql);
$stmt->execute([$payment_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment || !$payment['receipt_number']) {
    exit("Verified payment or receipt not found.");
}

// Calculate total verified payments for this booking
$sum_sql = "SELECT COALESCE(SUM(amount), 0)
            FROM payments
            WHERE booking_id = ?
            AND verification_status = 'Verified'";

$sum_stmt = $conn->prepare($sum_sql);
$sum_stmt->execute([$payment['booking_id']]);
$total_paid = (float) $sum_stmt->fetchColumn();

$balance = max(0, (float)$payment['total_price'] - $total_paid);

// Format Ugandan phone number
$phone = preg_replace('/[^0-9]/', '', $payment['phone']);

if (substr($phone, 0, 1) === '0') {
    $phone = '256' . substr($phone, 1);
} elseif (substr($phone, 0, 3) !== '256') {
    $phone = '256' . $phone;
}

// Prepare WhatsApp message
$message = "Hello " . $payment['full_name'] . ",\n\n"
    . "UBURNSHOTS Photography Studio confirms that we have received your payment.\n\n"
    . "Booking Reference: " . $payment['booking_reference'] . "\n"
    . "Package: " . $payment['package_name'] . "\n"
    . "Amount Received: UGX " . number_format((float)$payment['amount']) . "\n"
    . "Payment Method: " . $payment['payment_method'] . "\n"
    . "Receipt Number: " . $payment['receipt_number'] . "\n"
    . "Total Paid: UGX " . number_format($total_paid) . "\n"
    . "Remaining Balance: UGX " . number_format($balance) . "\n\n"
    . "Thank you for choosing UBURNSHOTS!";

$whatsapp_url = "https://wa.me/" . $phone . "?text=" . urlencode($message);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Payment Notification</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
</head>
<body>

<div class="container py-5">

    <div class="card shadow-sm mx-auto" style="max-width: 650px;">
        <div class="card-body p-4">

            <h3 class="mb-3">WhatsApp Payment Notification</h3>

            <p><strong>Customer:</strong>
                <?= htmlspecialchars($payment['full_name']) ?>
            </p>

            <p><strong>Phone:</strong>
                <?= htmlspecialchars($payment['phone']) ?>
            </p>

            <p><strong>Booking Reference:</strong>
                <?= htmlspecialchars($payment['booking_reference']) ?>
            </p>

            <p><strong>Receipt Number:</strong>
                <?= htmlspecialchars($payment['receipt_number']) ?>
            </p>

            <hr>

            <h5>Prepared Message</h5>

            <div class="border rounded p-3 bg-light mb-4"
                 style="white-space: pre-line;">
                <?= htmlspecialchars($message) ?>
            </div>

            <a href="<?= htmlspecialchars($whatsapp_url) ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-success">
                Open WhatsApp
            </a>

            <a href="payment_history.php"
               class="btn btn-dark">
                Back to Payment History
            </a>

        </div>
    </div>

</div>

</body>
</html>
