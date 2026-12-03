<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: payments.php");
    exit;
}

$booking_id = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);
$amount = filter_input(INPUT_POST, "amount", FILTER_VALIDATE_FLOAT);
$payment_method = $_POST["payment_method"] ?? "";
$transaction_reference = trim($_POST["transaction_reference"] ?? "");
$notes = trim($_POST["notes"] ?? "");

$allowed_methods = ["Cash", "MTN MoMo", "Airtel Money"];

if (!$booking_id || !$amount || $amount <= 0 ||
    !in_array($payment_method, $allowed_methods, true)) {
    die("Invalid payment information.");
}

try {
    $conn->beginTransaction();

    // Lock booking
    $stmt = $conn->prepare(
        "SELECT total_price FROM bookings
         WHERE booking_id = :id FOR UPDATE"
    );
    $stmt->execute(["id" => $booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new Exception("Booking not found.");
    }

    // Calculate verified payments
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(amount), 0)
         FROM payments
         WHERE booking_id = :id
         AND verification_status = 'Verified'"
    );
    $stmt->execute(["id" => $booking_id]);
    $total_paid = (float) $stmt->fetchColumn();

    $balance = (float) $booking["total_price"] - $total_paid;

    if ($balance <= 0 || $amount > $balance) {
        throw new Exception("Payment exceeds the outstanding balance.");
    }

    // Cash verified immediately
    $verification_status = ($payment_method === "Cash")
        ? "Verified"
        : "Pending";

    // Insert payment
    $stmt = $conn->prepare(
        "INSERT INTO payments (
            booking_id, amount, payment_method,
            transaction_reference, verification_status, notes
        ) VALUES (
            :booking_id, :amount, :method,
            :reference, :verification, :notes
        )"
    );

    $stmt->execute([
        "booking_id" => $booking_id,
        "amount" => $amount,
        "method" => $payment_method,
        "reference" => $transaction_reference,
        "verification" => $verification_status,
        "notes" => $notes
    ]);

    $payment_id = $conn->lastInsertId();

    // Automatically create receipt for verified Cash payments
    if ($verification_status === "Verified") {

        $receipt_number = "UBS-" . date("Ymd") . "-"
            . str_pad($payment_id, 5, "0", STR_PAD_LEFT);

        $stmt = $conn->prepare(
            "INSERT INTO receipts (payment_id, receipt_number)
             VALUES (:payment_id, :receipt_number)"
        );

        $stmt->execute([
            "payment_id" => $payment_id,
            "receipt_number" => $receipt_number
        ]);
    }

    $conn->commit();

    header("Location: payments.php");
    exit;

} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die("Payment could not be saved: "
        . htmlspecialchars($e->getMessage()));
}
?>