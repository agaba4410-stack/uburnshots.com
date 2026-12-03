
<?php
session_start();
require_once "../database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: payments.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$booking_id = (int)($_POST['booking_id'] ?? 0);
$amount = $_POST['amount'] ?? '';
$payment_method = $_POST['payment_method'] ?? '';
$transaction_reference = trim($_POST['transaction_reference'] ?? '');

$allowed_methods = ['Cash', 'MTN MoMo', 'Airtel Money'];

if (!is_numeric($amount) || $amount <= 0 || !in_array($payment_method, $allowed_methods, true)) {
    die("Invalid payment details.");
}

if ($payment_method !== 'Cash' && $transaction_reference === '') {
    die("Please enter the transaction reference.");
}

try {
    $conn->beginTransaction();

    // Confirm the booking belongs to this client
    $stmt = $conn->prepare("
        SELECT booking_id, total_price, booking_status
        FROM bookings
        WHERE booking_id = ? AND customer_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new Exception("Booking not found.");
    }

    if (in_array($booking['booking_status'], ['rejected', 'cancelled'])) {
        throw new Exception("This booking cannot receive payments.");
    }

    // Calculate verified and pending payments
    $stmt = $conn->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN verification_status = 'Verified'
                THEN amount ELSE 0 END), 0) AS verified_amount,
            COALESCE(SUM(CASE WHEN verification_status = 'Pending'
                THEN amount ELSE 0 END), 0) AS pending_amount
        FROM payments
        WHERE booking_id = ?
    ");
    $stmt->execute([$booking_id]);
    $payment_totals = $stmt->fetch(PDO::FETCH_ASSOC);

    $verified_amount = (float)$payment_totals['verified_amount'];
    $pending_amount = (float)$payment_totals['pending_amount'];

    $available_balance = (float)$booking['total_price']
        - $verified_amount
        - $pending_amount;

    if ((float)$amount > $available_balance || $available_balance <= 0) {
        throw new Exception("The amount exceeds the available balance.");
    }

    // All client-submitted payments await admin verification
    $stmt = $conn->prepare("
        INSERT INTO payments (
            booking_id,
            amount,
            payment_method,
            transaction_reference,
            verification_status,
            notes
        )
        VALUES (?, ?, ?, ?, 'Pending', ?)
    ");

    $notes = "Client-submitted payment awaiting admin verification.";

    $stmt->execute([
        $booking_id,
        $amount,
        $payment_method,
        $transaction_reference !== '' ? $transaction_reference : null,
        $notes
    ]);

    $conn->commit();

    header("Location: payments.php?payment_submitted=1");
    exit;

} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die("Payment submission failed: " . htmlspecialchars($e->getMessage()));
}
?>
