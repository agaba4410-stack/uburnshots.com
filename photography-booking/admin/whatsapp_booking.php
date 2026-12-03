
<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: bookings.php");
    exit;
}

$booking_id = (int) $_GET['id'];

$sql = "SELECT 
            b.booking_reference,
            b.event_date,
            b.event_time,
            b.event_location,
            b.total_price,
            b.booking_status,
            u.full_name,
            u.phone,
            pk.package_name
        FROM bookings b
        JOIN users u ON b.customer_id = u.user_id
        JOIN packages pk ON b.package_id = pk.package_id
        WHERE b.booking_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$booking_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    exit("Booking not found.");
}

// Normalize Ugandan phone number for WhatsApp
$phone = preg_replace('/[^0-9]/', '', $booking['phone']);

if (substr($phone, 0, 1) === '0') {
    $phone = '256' . substr($phone, 1);
} elseif (substr($phone, 0, 3) !== '256') {
    $phone = '256' . $phone;
}

// Prepare WhatsApp message
$message = "Hello " . $booking['full_name'] . ",\n\n"
    . "This is UBURNSHOTS Photography Studio regarding your booking.\n\n"
    . "Booking Reference: " . $booking['booking_reference'] . "\n"
    . "Package: " . $booking['package_name'] . "\n"
    . "Event Date: " . $booking['event_date'] . "\n"
    . "Event Time: " . $booking['event_time'] . "\n"
    . "Location: " . $booking['event_location'] . "\n"
    . "Booking Status: " . ucfirst($booking['booking_status']) . "\n"
    . "Total Price: UGX " . number_format((float)$booking['total_price']) . "\n\n"
    . "Thank you for choosing UBURNSHOTS!";

$whatsapp_url = "https://wa.me/" . $phone . "?text=" . urlencode($message);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Booking Notification</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
</head>
<body>

<div class="container py-5">

    <div class="card shadow-sm mx-auto" style="max-width: 650px;">
        <div class="card-body p-4">

            <h3 class="mb-3">WhatsApp Booking Notification</h3>

            <p><strong>Customer:</strong>
                <?= htmlspecialchars($booking['full_name']) ?>
            </p>

            <p><strong>Phone:</strong>
                <?= htmlspecialchars($booking['phone']) ?>
            </p>

            <p><strong>Booking Reference:</strong>
                <?= htmlspecialchars($booking['booking_reference']) ?>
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

            <a href="booking_details.php?id=<?= $booking_id ?>"
               class="btn btn-dark">
                Back to Booking
            </a>

        </div>
    </div>

</div>

</body>
</html>
