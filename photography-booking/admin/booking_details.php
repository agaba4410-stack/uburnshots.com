<?php
session_start();
require_once "../database.php";

// Protect the admin page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Get booking ID
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: bookings.php");
    exit;
}

$booking_id = (int) $_GET["id"];
$message = "";

// Handle booking approval or rejection
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $new_status = $_POST["booking_status"];
    $admin_notes = trim($_POST["admin_notes"] ?? "");

    if (in_array($new_status, ["confirmed", "rejected"], true)) {

        $stmt = $conn->prepare(
            "UPDATE bookings
             SET booking_status = ?, admin_notes = ?
             WHERE booking_id = ?"
        );

        $stmt->execute([
            $new_status,
            $admin_notes,
            $booking_id
        ]);

        // Create customer notification
$stmt_user = $conn->prepare(
    "SELECT customer_id FROM bookings WHERE booking_id = ?"
);
$stmt_user->execute([$booking_id]);
$customer_id = $stmt_user->fetchColumn();

if ($customer_id) {

    $title = ($new_status === "confirmed")
        ? "Booking Confirmed"
        : "Booking Rejected";

    $message = ($new_status === "confirmed")
        ? "Your photography booking has been confirmed by UBURNSHOTS."
        : "Your photography booking has been rejected by UBURNSHOTS.";

    if (!empty($admin_notes)) {
        $message .= " Admin notes: " . $admin_notes;
    }

    $stmt_notification = $conn->prepare(
        "INSERT INTO notifications (
            user_id, booking_id, notification_type,
            channel, title, message
        ) VALUES (?, ?, ?, 'Website', ?, ?)"
    );

    $stmt_notification->execute([
        $customer_id,
        $booking_id,
        "Booking Update",
        $title,
        $message
    ]);
}

        header("Location: booking_details.php?id=" . $booking_id);
        exit;
    }
}

// Fetch booking details
$sql = "SELECT bookings.*,
               users.full_name,
               users.email,
               users.phone,
               packages.package_name
        FROM bookings
        INNER JOIN users
            ON bookings.customer_id = users.user_id
        INNER JOIN packages
            ON bookings.package_id = packages.package_id
        WHERE bookings.booking_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$booking_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Details | UBURNSHOTS</title>

    <link rel="stylesheet"
          href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand text-white" href="dashboard.php">
            UBURNSHOTS
        </a>

        <a href="bookings.php" class="btn btn-gold">
            Back to Bookings
        </a>
    </div>
</nav>

<section class="container py-5">

    <div class="card shadow p-4">

        <h2 class="mb-4">Booking Details</h2>

        <p>
            <strong>Reference:</strong>
            <?php echo htmlspecialchars($booking["booking_reference"]); ?>
        </p>

        <hr>

        <h4>Customer Information</h4>

        <p>
            <strong>Name:</strong>
            <?php echo htmlspecialchars($booking["full_name"]); ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?php echo htmlspecialchars($booking["email"]); ?>
        </p>

        <p>
            <strong>Phone:</strong>
            <?php echo htmlspecialchars($booking["phone"]); ?>
        </p>

        <hr>

        <h4>Event Information</h4>

        <p>
            <strong>Package:</strong>
            <?php echo htmlspecialchars($booking["package_name"]); ?>
        </p>

        <p>
            <strong>Event Date:</strong>
            <?php echo htmlspecialchars($booking["event_date"]); ?>
        </p>

        <p>
            <strong>Event Time:</strong>
            <?php echo htmlspecialchars($booking["event_time"]); ?>
        </p>

        <p>
            <strong>Location:</strong>
            <?php echo htmlspecialchars($booking["event_location"]); ?>
        </p>

        <p>
            <strong>Total Price:</strong>
            UGX <?php echo number_format($booking["total_price"]); ?>
        </p>

        <p>
            <strong>Special Requests:</strong>
            <?php echo htmlspecialchars($booking["special_requests"] ?? "None"); ?>
        </p>

        <hr>

        <h4>Booking Status</h4>

        <p>
            <strong>Current Status:</strong>

            <?php echo htmlspecialchars($booking["booking_status"]); ?>
        </p>

        <p>
            <strong>Admin Notes:</strong>

            <?php echo htmlspecialchars($booking["admin_notes"] ?? "None"); ?>
        </p>

        <?php if ($booking["booking_status"] === "pending"): ?>

            <hr>

            <form method="POST">

                <div class="mb-3">

                    <label class="form-label">
                        Admin Notes
                    </label>

                    <textarea name="admin_notes"
                              class="form-control"
                              rows="3"
                              placeholder="Enter notes for this booking..."></textarea>

                </div>

                <button type="submit"
                        name="booking_status"
                        value="confirmed"
                        class="btn btn-success me-2">

                    Confirm Booking

                </button>

                <button type="submit"
                        name="booking_status"
                        value="rejected"
                        class="btn btn-danger">

                    Reject Booking

                </button>



                <a href="whatsapp_booking.php?id=<?= (int)$booking_id ?>"
                     class="btn btn-success">
                      WhatsApp Customer
                 </a>


            </form>

        <?php else: ?>

            <div class="alert alert-info mt-3">
                This booking has already been processed.
            </div>

        <?php endif; ?>


        <a href="whatsapp_booking.php?id=<?= (int)$booking_id ?>"
        class="btn btn-success mt-3">
         WhatsApp
        WhatsApp Customer
        </a>


    </div>

</section>

<footer class="text-center py-4">
    <p class="mb-0">
        &copy; <?php echo date("Y"); ?> UBURNSHOTS Photography Studio
    </p>
</footer>

</body>
</html>