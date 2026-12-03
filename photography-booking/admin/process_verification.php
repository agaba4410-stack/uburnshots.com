<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$payment_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$action = $_GET["action"] ?? "";

if (!$payment_id || !in_array($action, ["verify", "reject"], true)) {
    die("Invalid request.");
}

try {
    $conn->beginTransaction();

    // Retrieve the pending payment
    $stmt = $conn->prepare(
        "SELECT payment_id, booking_id
         FROM payments
         WHERE payment_id = :id
         AND verification_status = 'Pending'
         FOR UPDATE"
    );

    $stmt->execute(["id" => $payment_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception("Payment not found or already processed.");
    }

    if ($action === "verify") {

        // Verify the payment
        $stmt = $conn->prepare(
            "UPDATE payments
             SET verification_status = 'Verified'
             WHERE payment_id = :id"
        );

        $stmt->execute(["id" => $payment_id]);

        // Generate unique receipt number
        $receipt_number = "UBS-" . date("Ymd") . "-" . str_pad($payment_id, 5, "0", STR_PAD_LEFT);

        // Create receipt record
        $stmt = $conn->prepare(
            "INSERT INTO receipts (payment_id, receipt_number)
             VALUES (:payment_id, :receipt_number)"
        );

        $stmt->execute([
            "payment_id" => $payment_id,
            "receipt_number" => $receipt_number
        ]);

    } else {

        // Reject the payment
        $stmt = $conn->prepare(
            "UPDATE payments
             SET verification_status = 'Rejected'
             WHERE payment_id = :id"
        );

        $stmt->execute(["id" => $payment_id]);
    }

    // Create customer payment notification
$stmt_user = $conn->prepare(
    "SELECT bookings.customer_id
     FROM payments
     INNER JOIN bookings
        ON payments.booking_id = bookings.booking_id
     WHERE payments.payment_id = ?"
);

$stmt_user->execute([$payment_id]);
$customer_id = $stmt_user->fetchColumn();

if ($customer_id) {

    $title = ($action === "verify")
        ? "Payment Verified"
        : "Payment Rejected";

    $message = ($action === "verify")
        ? "Your payment has been verified by UBURNSHOTS. Your electronic receipt is now available."
        : "Your payment was rejected by UBURNSHOTS. Please contact the studio for assistance.";

    $stmt_notification = $conn->prepare(
        "INSERT INTO notifications (
            user_id, booking_id, notification_type,
            channel, title, message
        ) VALUES (?, ?, ?, 'Website', ?, ?)"
    );

    $stmt_notification->execute([
        $customer_id,
        $payment["booking_id"],
        "Payment Update",
        $title,
        $message
    ]);
}

    $conn->commit();

    header("Location: verify_payments.php");
    exit;

} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die("Unable to process payment: " . htmlspecialchars($e->getMessage()));
}
?>