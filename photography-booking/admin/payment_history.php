
<?php
session_start();

require_once "../database.php";

// Admin security
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// Date filters
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

$sql = "
    SELECT
        p.payment_id,
        p.amount,
        p.payment_method,
        p.transaction_reference,
        p.payment_date,
        p.verification_status,
        u.full_name,
        b.booking_reference,
        pk.package_name,
        r.receipt_id,
        r.receipt_number
    FROM payments p
    JOIN bookings b ON p.booking_id = b.booking_id
    JOIN users u ON b.customer_id = u.user_id
    JOIN packages pk ON b.package_id = pk.package_id
    LEFT JOIN receipts r ON r.payment_id = p.payment_id
    WHERE 1=1
";

$params = [];

if ($start_date !== '') {
    $sql .= " AND p.payment_date >= ?";
    $params[] = $start_date . " 00:00:00";
}

if ($end_date !== '') {
    $sql .= " AND p.payment_date < ?";
    $params[] = date('Y-m-d', strtotime($end_date . ' +1 day')) . " 00:00:00";
}

$sql .= " ORDER BY p.payment_date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_amount = 0;

foreach ($payments as $payment) {
    if ($payment['verification_status'] === 'Verified') {
        $total_amount += (float)$payment['amount'];
    }
}

function money($amount) {
    return "UGX " . number_format((float)$amount);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Payment History | UBURNSHOTS</title>

    <link rel="stylesheet"
          href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand text-white" href="../index.php">
            UBURNSHOTS
        </a>

        <div>
            <a href="dashboard.php" class="btn btn-outline-light me-2">
                Dashboard
            </a>

            <a href="../logout.php" class="btn btn-gold">
                Logout
            </a>
        </div>
    </div>
</nav>

<section class="admin-dashboard">
    <div class="container">

        <div class="admin-welcome mb-4">
            <h2>Payment History</h2>
            <p>Review recorded payments and their verification status.</p>
        </div>

        <!-- Date Filter -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <form method="GET" class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Start Date</label>
                        <input type="date"
                               name="start_date"
                               class="form-control"
                               value="<?= htmlspecialchars($start_date) ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">End Date</label>
                        <input type="date"
                               name="end_date"
                               class="form-control"
                               value="<?= htmlspecialchars($end_date) ?>">
                    </div>

                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-dark w-100" type="submit">
                            Filter Payments
                        </button>
                    </div>

                </form>

            </div>
        </div>

        <!-- Summary -->
        <div class="row g-4 mb-4">

            <div class="col-md-6">
                <div class="admin-stat-card">
                    <h6>Verified Collections</h6>
                    <h3><?= money($total_amount) ?></h3>
                    <p>Verified payments in this list</p>
                </div>
            </div>

            <div class="col-md-6">
                <div class="admin-stat-card">
                    <h6>Payment Records</h6>
                    <h3><?= number_format(count($payments)) ?></h3>
                    <p>Payments matching your filter</p>
                </div>
            </div>

        </div>

        <!-- Payment Table -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h5 class="mb-3">All Payment Records</h5>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">
                            <tr>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Booking Reference</th>
                                <th>Package</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Transaction Reference</th>
                                <th>Status</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($payments) > 0): ?>

                            <?php foreach ($payments as $payment): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars($payment['payment_date']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($payment['full_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($payment['booking_reference']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($payment['package_name']) ?>
                                    </td>

                                    <td>
                                        <?= money($payment['amount']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($payment['payment_method']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $payment['transaction_reference'] ?? 'N/A'
                                        ) ?>
                                    </td>


                                    <td>
                                        
                                     <?php
                                      $status = trim($payment['verification_status'] ?? '');
                                     ?>

                                     <?php if ($status === 'Verified'): ?>
                                        <span class="badge bg-success">Verified</span>

                                     <?php elseif ($status === 'Pending'): ?>
                                       <span class="badge bg-warning text-dark">Pending</span>

                                     <?php elseif ($status === 'Rejected'): ?>
                                       <span class="badge bg-danger">Rejected</span>

                                     <?php else: ?>
                                        <span class="badge bg-secondary">
                                      <?= htmlspecialchars($status ?: 'Unknown') ?>
                                       </span>
                                     <?php endif; ?>


                                    </td>

                                    <td>
                                        <?php if (!empty($payment['receipt_id'])): ?>
                                            <a href="receipt.php?id=<?= (int)$payment['receipt_id'] ?>"
                                               class="btn btn-sm btn-dark">
                                                View Receipt
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">
                                                No receipt
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="text-center">
                                    No payment records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

        <a href="payments.php" class="btn btn-dark mb-4">
            Back to Payments
        </a>


        <a href="whatsapp_payment.php?id=<?= (int)$payment['payment_id'] ?>"
         class="btn btn-sm btn-success">
         WhatsApp
       </a>

        

    </div>
</section>

<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
