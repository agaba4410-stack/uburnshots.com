<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Get receipt ID
$receipt_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$receipt_id) {
    die("Invalid receipt ID.");
}

// Retrieve receipt and payment details
$sql = "SELECT 
            receipts.receipt_number,
            receipts.issue_date,
            payments.payment_id,
            payments.amount,
            payments.payment_method,
            payments.transaction_reference,
            bookings.booking_reference,
            bookings.total_price,
            bookings.event_date,
            users.full_name,
            users.email,
            users.phone,
            packages.package_name
        FROM receipts
        INNER JOIN payments 
            ON receipts.payment_id = payments.payment_id
        INNER JOIN bookings 
            ON payments.booking_id = bookings.booking_id
        INNER JOIN users 
            ON bookings.customer_id = users.user_id
        INNER JOIN packages 
            ON bookings.package_id = packages.package_id
        WHERE receipts.receipt_id = :receipt_id
        AND payments.verification_status = 'Verified'";

$stmt = $conn->prepare($sql);
$stmt->execute(["receipt_id" => $receipt_id]);
$receipt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receipt) {
    die("Receipt not found or payment is not verified.");
}

// Calculate total verified payments for this booking
$sql_paid = "SELECT COALESCE(SUM(amount), 0)
             FROM payments
             WHERE booking_id = (
                 SELECT booking_id FROM payments 
                 WHERE payment_id = :payment_id
             )
             AND verification_status = 'Verified'";

$stmt_paid = $conn->prepare($sql_paid);
$stmt_paid->execute(["payment_id" => $receipt["payment_id"]]);
$total_paid = $stmt_paid->fetchColumn();

$balance = $receipt["total_price"] - $total_paid;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Electronic Receipt | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #f4f4f4;
        }

        .receipt-box {
            max-width: 800px;
            margin: 40px auto;
            background: #fff;
            padding: 40px;
            border: 1px solid #ddd;
        }

        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #D6B56D;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .receipt-header h1 {
            font-weight: bold;
            letter-spacing: 3px;
        }

        .gold-text {
            color: #D6B56D;
        }

        .receipt-footer {
            border-top: 1px solid #ddd;
            margin-top: 30px;
            padding-top: 20px;
            text-align: center;
        }

        @media print {
            body {
                background: white !important;
            }

            .receipt-box {
                border: none;
                box-shadow: none;
                margin: 0;
                max-width: 100%;
                padding: 15px;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>

<div class="receipt-box">

    <div class="receipt-header">
        <h1>UBURNSHOTS</h1>
        <p class="gold-text fw-bold">PHOTOGRAPHY STUDIO</p>
        <p class="mb-0">contacts; 0763385222</p>
        <p>Ibanda, Uganda</p>
        <h3 class="mt-4">PAYMENT RECEIPT</h3>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <strong>Receipt Number:</strong><br>
            <?php echo htmlspecialchars($receipt["receipt_number"]); ?>
        </div>

        <div class="col-md-6 text-md-end">
            <strong>Issue Date:</strong><br>
            <?php echo htmlspecialchars($receipt["issue_date"]); ?>
        </div>
    </div>

    <hr>

    <h5 class="mb-3">Customer Details</h5>

    <p>
        <strong>Name:</strong>
        <?php echo htmlspecialchars($receipt["full_name"]); ?><br>

        <strong>Email:</strong>
        <?php echo htmlspecialchars($receipt["email"]); ?><br>

        <strong>Phone:</strong>
        <?php echo htmlspecialchars($receipt["phone"]); ?>
    </p>

    <hr>

    <h5 class="mb-3">Booking Details</h5>

    <p>
        <strong>Booking Reference:</strong>
        <?php echo htmlspecialchars($receipt["booking_reference"]); ?><br>

        <strong>Package:</strong>
        <?php echo htmlspecialchars($receipt["package_name"]); ?><br>

        <strong>Event Date:</strong>
        <?php echo htmlspecialchars($receipt["event_date"]); ?>
    </p>

    <hr>

    <h5 class="mb-3">Payment Details</h5>

    <div class="table-responsive">
        <table class="table table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Description</th>
                    <th>Payment Method</th>
                    <th>Transaction Reference</th>
                    <th>Amount (UGX)</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td><?php echo htmlspecialchars($receipt["package_name"]); ?></td>

                    <td><?php echo htmlspecialchars($receipt["payment_method"]); ?></td>

                    <td>
                        <?php echo htmlspecialchars($receipt["transaction_reference"] ?? "N/A"); ?>
                    </td>

                    <td class="fw-bold">
                        <?php echo number_format($receipt["amount"]); ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="row justify-content-end mt-4">
        <div class="col-md-6">

            <div class="d-flex justify-content-between mb-2">
                <strong>Booking Total:</strong>
                <span>UGX <?php echo number_format($receipt["total_price"]); ?></span>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <strong>Total Paid:</strong>
                <span>UGX <?php echo number_format($total_paid); ?></span>
            </div>

            <div class="d-flex justify-content-between border-top pt-2">
                <strong>Outstanding Balance:</strong>
                <span class="fw-bold">
                    UGX <?php echo number_format($balance); ?>
                </span>
            </div>

        </div>
    </div>

    <div class="receipt-footer">
        <h5 class="gold-text">Thank you for choosing UBURNSHOTS!</h5>
        <p>We appreciate your business.</p>
        <small>Generated electronically by UBURNSHOTS Photography Studio.</small>
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-warning">
            Print Receipt
        </button>

        <a href="dashboard.php" class="btn btn-dark">
            Back to Dashboard
        </a>
    </div>

</div>

</body>
</html>