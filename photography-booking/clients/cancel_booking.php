
<?php
session_start();

require_once "../database.php";

// Customer security
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'customer'
) {
    header("Location: ../login.php");
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$customer_id = $_SESSION['user_id'];

if (!$booking_id) {
    header("Location: dashboard.php");
    exit;
}

try {
    $conn->beginTransaction();

    // Lock and retrieve the customer's pending booking
    $stmt = $conn->prepare("
        SELECT booking_id, booking_status
        FROM bookings
        WHERE booking_id = ?
        AND customer_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$booking_id, $customer_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking || $booking['booking_status'] !== 'pending') {
        $conn->rollBack();
        header("Location: dashboard.php?cancel_error=1");
        exit;
    }

    // Cancel the booking
    $stmt = $conn->prepare("
        UPDATE bookings
        SET booking_status = 'cancelled',
            updated_at = CURRENT_TIMESTAMP
        WHERE booking_id = ?
        AND customer_id = ?
        AND booking_status = 'pending'
    ");

    $stmt->execute([$booking_id, $customer_id]);

    if ($stmt->rowCount() !== 1) {
        $conn->rollBack();
        header("Location: dashboard.php?cancel_error=1");
        exit;
    }

    // Notify admin users
    $stmt = $conn->prepare("
        SELECT user_id FROM users WHERE role = 'admin'
    ");
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $notification_stmt = $conn->prepare("
        INSERT INTO notifications
        (user_id, booking_id, notification_type, channel,
         title, message, delivery_status)
        VALUES (?, ?, 'Booking Cancellation', 'Website',
                'Booking Cancelled', ?, 'Sent')
    ");

    foreach ($admins as $admin) {
        $notification_stmt->execute([
            $admin['user_id'],
            $booking_id,
            'A customer has cancelled a pending booking.'
        ]);
    }

    $conn->commit();

    header("Location: dashboard.php?cancel_success=1");
    exit;

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    header("Location: dashboard.php?cancel_error=1");
    exit;
}
?>
