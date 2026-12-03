<?php
session_start();
require_once "../database.php";

// Customer access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: ../login.php");
    exit;
}

// Retrieve customer notifications
$sql = "SELECT 
            notification_id,
            title,
            message,
            notification_type,
            is_read,
            created_at
        FROM notifications
        WHERE user_id = :user_id
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute(["user_id" => $_SESSION["user_id"]]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark notifications as read
$sql_read = "UPDATE notifications
             SET is_read = 1
             WHERE user_id = :user_id";

$stmt_read = $conn->prepare($sql_read);
$stmt_read->execute(["user_id" => $_SESSION["user_id"]]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications | UBURNSHOTS</title>

    <link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container mt-5">

    <h2 class="mb-4">My Notifications</h2>

    <?php if (count($notifications) > 0): ?>

        <?php foreach ($notifications as $notification): ?>

            <div class="card shadow-sm mb-3">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center flex-wrap">

                        <h5 class="mb-2">
                            <?php echo htmlspecialchars($notification["title"]); ?>
                        </h5>

                        <small class="text-muted">
                            <?php echo htmlspecialchars($notification["created_at"]); ?>
                        </small>

                    </div>

                    <p class="mb-2">
                        <?php echo htmlspecialchars($notification["message"]); ?>
                    </p>

                    <span class="badge bg-dark">
                        <?php echo htmlspecialchars($notification["notification_type"]); ?>
                    </span>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="alert alert-info">
            You have no notifications yet.
        </div>

    <?php endif; ?>

    <a href="dashboard.php" class="btn btn-dark mt-3">
        Back to Dashboard
    </a>

</div>

</body>
</html>