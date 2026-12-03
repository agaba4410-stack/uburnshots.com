<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Get booking ID
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Invalid booking ID.");
}

$booking_id = (int) $_GET["id"];

// Retrieve booking details
$sql = "SELECT 
            bookings.booking_id,
            bookings.booking_reference,
            bookings.total_price,
            bookings.booking_status,
            users.full_name,
            packages.package_name
        FROM bookings
        INNER JOIN users 
            ON bookings.customer_id = users.user_id
        INNER JOIN packages 
            ON bookings.package_id = packages.package_id
        WHERE bookings.booking_id = :booking_id";

$stmt = $conn->prepare($sql);
$stmt->execute(["booking_id" => $booking_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found.");
}

// Calculate verified payments
$sql_paid = "SELECT COALESCE(SUM(amount), 0)
              FROM payments
              WHERE booking_id = :booking_id
              AND verification_status = 'Verified'";

$stmt_paid = $conn->prepare($sql_paid);
$stmt_paid->execute(["booking_id" => $booking_id]);
$total_paid = $stmt_paid->fetchColumn();

$balance = $booking["total_price"] - $total_paid;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Payment | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container mt-5">

    <div class="card shadow p-4">

        <h2 class="mb-4">Record Payment</h2>

        <div class="mb-3">
            <strong>Booking Reference:</strong>
            <?php echo htmlspecialchars($booking["booking_reference"]); ?>
        </div>

        <div class="mb-3">
            <strong>Customer:</strong>
            <?php echo htmlspecialchars($booking["full_name"]); ?>
        </div>

        <div class="mb-3">
            <strong>Package:</strong>
            <?php echo htmlspecialchars($booking["package_name"]); ?>
        </div>

        <div class="mb-3">
            <strong>Total Price:</strong>
            UGX <?php echo number_format($booking["total_price"]); ?>
        </div>

        <div class="mb-3">
            <strong>Total Paid:</strong>
            UGX <?php echo number_format($total_paid); ?>
        </div>

        <div class="mb-3">
            <strong>Outstanding Balance:</strong>
            UGX <?php echo number_format($balance); ?>
        </div>

        <hr>

        <form action="save_payment.php" method="POST">

            <input type="hidden" name="booking_id"
                   value="<?php echo $booking["booking_id"]; ?>">

            <div class="mb-3">
                <label class="form-label">Amount Paid (UGX)</label>
                <input type="number" name="amount" class="form-control"
                       min="1" max="<?php echo $balance; ?>"
                       step="1" required>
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
                <label class="form-label">Transaction Reference</label>
                <input type="text" name="transaction_reference"
                       class="form-control"
                       placeholder="Mobile Money transaction ID (if applicable)">
            </div>

            <div class="mb-3">
                <label class="form-label">Payment Notes</label>
                <textarea name="notes" class="form-control" rows="3"
                          placeholder="Optional payment notes"></textarea>
            </div>

            <button type="submit" class="btn btn-warning">
                Save Payment
            </button>

            <a href="payments.php" class="btn btn-dark">
                Cancel
            </a>

        </form>

    </div>

</div>

</body>
</html>