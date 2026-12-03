<?php
session_start();

require_once "../database.php";

// Protect the admin reports page
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// Default date range: first day of this month to today
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Validate date inputs
$valid_start = DateTime::createFromFormat('Y-m-d', $start_date);
$valid_end = DateTime::createFromFormat('Y-m-d', $end_date);

if (
    !$valid_start ||
    $valid_start->format('Y-m-d') !== $start_date ||
    !$valid_end ||
    $valid_end->format('Y-m-d') !== $end_date ||
    $start_date > $end_date
) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-d');
}

// Date-time boundaries
$from = $start_date . " 00:00:00";
$to = date('Y-m-d', strtotime($end_date . ' +1 day')) . " 00:00:00";

// Total verified collections
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM payments
    WHERE verification_status = 'Verified'
    AND payment_date >= ?
    AND payment_date < ?
");
$stmt->execute([$from, $to]);
$total_collections = $stmt->fetchColumn();

// Number of verified payments
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM payments
    WHERE verification_status = 'Verified'
    AND payment_date >= ?
    AND payment_date < ?
");
$stmt->execute([$from, $to]);
$total_transactions = $stmt->fetchColumn();

// Collections by payment method
$stmt = $conn->prepare("
    SELECT payment_method, COALESCE(SUM(amount), 0) AS total
    FROM payments
    WHERE verification_status = 'Verified'
    AND payment_date >= ?
    AND payment_date < ?
    GROUP BY payment_method
");
$stmt->execute([$from, $to]);
$method_totals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Outstanding balances for bookings in the selected event-date range
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(
        GREATEST(
            b.total_price - COALESCE(
                (SELECT SUM(p.amount)
                 FROM payments p
                 WHERE p.booking_id = b.booking_id
                 AND p.verification_status = 'Verified'),
                0
            ),
            0
        )
    ), 0)
    FROM bookings b
    WHERE b.event_date >= ?
    AND b.event_date <= ?
    AND b.booking_status NOT IN ('rejected', 'cancelled')
");
$stmt->execute([$start_date, $end_date]);
$total_outstanding = $stmt->fetchColumn();

// Daily collections
$stmt = $conn->prepare("
    SELECT DATE(payment_date) AS collection_day,
           SUM(amount) AS daily_total
    FROM payments
    WHERE verification_status = 'Verified'
    AND payment_date >= ?
    AND payment_date < ?
    GROUP BY DATE(payment_date)
    ORDER BY collection_day DESC
");
$stmt->execute([$from, $to]);
$daily_collections = $stmt->fetchAll(PDO::FETCH_ASSOC);

function money($amount) {
    return 'UGX ' . number_format((float)$amount);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sales Reports | UBURNSHOTS</title>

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
            <h2>Sales and Revenue Reports</h2>
            <p>
                Monitor collections, transactions and outstanding
                booking balances.
            </p>
        </div>

        <!-- Date Filter -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h5 class="mb-3">Select Report Period</h5>

                <form method="GET" class="row g-3">

                    <form method="GET" action="reports.php" class="row g-3">
                        <div class="row">
                            <div class="col-md-4 d-flex align-items-end">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control ms-2
                                value="<?= htmlspecialchars($start_date) ?>" required class="form-control">
                            </div>    

                            <div class="col-md-4 d-flex align-items-end">
                                <label>End Date</label>
                                <input type="date" name="end_date" class="form-control ms-2
                                value="<?= htmlspecialchars($end_date) ?>" required class="form-control">

                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">
                                    Generate Report
                                </button>

                            </div>
                        


                        </div>

                    

                    

                    

                    <div class="col-md-4 d-flex align-items-end">
                        
                     <a href="export_reports.php?start_date=<?= htmlspecialchars($start_date) ?>&end_date=<?= htmlspecialchars($end_date) ?>"
                        class="btn btn-success mt-3">
                        Download Generated Report (CSV)
                      </a>

                    </div>


                </form>

            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row g-4 mb-4">

            <div class="col-md-4">
                <div class="admin-stat-card">
                    <h6>Total Collections</h6>
                    <h3><?= money($total_collections) ?></h3>
                    <p>Verified payments in selected period</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="admin-stat-card">
                    <h6>Verified Transactions</h6>
                    <h3><?= number_format($total_transactions) ?></h3>
                    <p>Successful recorded payments</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="admin-stat-card">
                    <h6>Outstanding Balances</h6>
                    <h3><?= money($total_outstanding) ?></h3>
                    <p>For bookings within the selected event dates</p>
                </div>
            </div>

        </div>

        <!-- Payment Method Report -->
        <div class="card shadow-sm mb-4">

            <div class="card-body">

                <h5 class="mb-3">Collections by Payment Method</h5>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">
                            <tr>
                                <th>Payment Method</th>
                                <th>Total Collected</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($method_totals) > 0): ?>

                            <?php foreach ($method_totals as $method): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($method['payment_method']) ?>
                                    </td>

                                    <td>
                                        <?= money($method['total']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="2" class="text-center">
                                    No verified payments in this period.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>
                </div>

            </div>
        </div>

        <!-- Daily Collections -->
        <div class="card shadow-sm mb-4">

            <div class="card-body">

                <h5 class="mb-3">Daily Collections</h5>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">
                            <tr>
                                <th>Date</th>
                                <th>Amount Collected</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($daily_collections) > 0): ?>

                            <?php foreach ($daily_collections as $day): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($day['collection_day']) ?>
                                    </td>

                                    <td>
                                        <?= money($day['daily_total']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="2" class="text-center">
                                    No collections recorded for these dates.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>
                </div>

            </div>
        </div>

    </div>
</section>

<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>