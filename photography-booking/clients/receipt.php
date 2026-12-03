
<?php
session_start();
require_once "../database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my_receipts.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$receipt_id = (int) $_GET['id'];

$sql = "SELECT
            r.receipt_number,
            r.issue_date,
            p.amount,
            p.payment_method,
            p.transaction_reference,
            b.booking_reference,
            b.event_date,
            b.event_location,
            u.full_name,
            u.phone,
            pk.package_name
        FROM receipts r
        JOIN payments p ON r.payment_id = p.payment_id
        JOIN bookings b ON p.booking_id = b.booking_id
        JOIN users u ON b.customer_id = u.user_id
        JOIN packages pk ON b.package_id = pk.package_id
        WHERE r.receipt_id = ?
        AND b.customer_id = ?
        AND p.verification_status = 'Verified'";

$stmt = $conn->prepare($sql);
$stmt->execute([$receipt_id, $user_id]);
$receipt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receipt) {
    header("Location: my_receipts.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">

    <style>
        body {
            background: #f4f4f4;
        }

        .receipt-box {
            max-width: 750px;
            margin: 40px auto;
            background: white;
            padding: 40px;
            border: 1px solid #ddd;
        }

        .gold {
            color: #D6B56D;
        }

        @media print {
            body {
                background: white;
            }

            .receipt-box {
                border: none;
                margin: 0;
                max-width: 100%;
                padding: 10px;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>

<div class="receipt-box">

    <div class="text-center mb-4">
        <h1 class="fw-bold">UBURNSHOTS</h1>
        <p class="gold fw-bold">PHOTOGRAPHY STUDIO</p>
        <h3 class="mt-4">PAYMENT RECEIPT</h3>
    </div>

    <hr>

    <div class="mb-4">
        <strong>Receipt Number:</strong>
        <?= htmlspecialchars($receipt['receipt_number']) ?><br>

        <strong>Issue Date:</strong>
        <?= date('d M Y, h:i A', strtotime($receipt['issue_date'])) ?><br>

        <strong>Booking Reference:</strong>
        <?= htmlspecialchars($receipt['booking_reference']) ?>
    </div>

    <h5 class="mb-3">Customer Details</h5>

    <p>
        <strong>Name:</strong>
        <?= htmlspecialchars($receipt['full_name']) ?><br>

        <strong>Phone:</strong>
        <?= htmlspecialchars($receipt['phone'] ?? 'N/A') ?>
    </p>

    <h5 class="mb-3">Payment Details</h5>

    <div class="table-responsive">
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Description</th>
                    <th>Payment Method</th>
                    <th>Transaction Reference</th>
                    <th>Amount (UGX)</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td><?= htmlspecialchars($receipt['package_name']) ?></td>

                    <td><?= htmlspecialchars($receipt['payment_method']) ?></td>

                    <td>
                        <?= htmlspecialchars($receipt['transaction_reference'] ?: 'N/A') ?>
                    </td>

                    <td>
                        <?= number_format((float)$receipt['amount']) ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="text-end mt-4">
        <h4>
            Amount Paid:
            UGX <?= number_format((float)$receipt['amount']) ?>
        </h4>
    </div>

    <hr>

    <div class="text-center mt-4">
        <p class="fw-bold">Thank you for choosing UBURNSHOTS!</p>
        <p>We appreciate your business.</p>
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-dark">
            Print Receipt
        </button>

        <a href="my_receipts.php" class="btn btn-outline-dark">
            Back to My Receipts
        </a>
    </div>


</div>

</body>
</html>
