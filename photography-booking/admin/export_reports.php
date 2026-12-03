
<?php
session_start();
require_once "../database.php";

// Admin access protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Date filters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');


// Validate dates
$date1 = DateTime::createFromFormat('Y-m-d', $start_date);
$date2 = DateTime::createFromFormat('Y-m-d', $end_date);

if (!$date1 || !$date2 || $start_date > $end_date) {
    exit("Invalid date range.");
}

// Export verified payments
$sql = "SELECT
            p.payment_id,
            r.receipt_number,
            b.booking_reference,
            u.full_name,
            u.phone,
            pk.package_name,
            p.amount,
            p.payment_method,
            p.transaction_reference,
            p.payment_date,
            p.verification_status
        FROM payments p
        JOIN bookings b ON p.booking_id = b.booking_id
        JOIN users u ON b.customer_id = u.user_id
        JOIN packages pk ON b.package_id = pk.package_id
        LEFT JOIN receipts r ON r.payment_id = p.payment_id
        WHERE p.verification_status = 'Verified'
        AND DATE(p.payment_date) BETWEEN ? AND ?
        ORDER BY p.payment_date ASC";

$stmt = $conn->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CSV download headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="UBURNSHOTS_Reports_' . $start_date . '_to_' . $end_date . '.csv"');

$output = fopen('php://output', 'w');

// Excel-friendly BOM
fwrite($output, "\xEF\xBB\xBF");

// Column headings
fputcsv($output, [
    'Payment ID',
    'Receipt Number',
    'Booking Reference',
    'Customer Name',
    'Phone',
    'Package',
    'Amount (UGX)',
    'Payment Method',
    'Transaction Reference',
    'Payment Date',
    'Verification Status'
]);

// Data rows
foreach ($payments as $payment) {
    fputcsv($output, [
        $payment['payment_id'],
        $payment['receipt_number'],
        $payment['booking_reference'],
        $payment['full_name'],
        $payment['phone'],
        $payment['package_name'],
        $payment['amount'],
        $payment['payment_method'],
        $payment['transaction_reference'],
        $payment['payment_date'],
        $payment['verification_status']
    ]);
}

fclose($output);
exit;
