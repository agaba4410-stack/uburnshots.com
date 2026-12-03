
<?php
session_start();
require_once "database.php";


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $sql = "SELECT user_id, full_name, email, password, role
            FROM users
            WHERE email = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {

    echo "Login successful! Welcome " . $user["full_name"];

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["full_name"] = $user["full_name"];
        $_SESSION["email"] = $user["email"];
        $_SESSION["role"] = $user["role"];

        if ($user["role"] === "admin") {
            header("Location: admin/dashboard.php");
            exit;
        }elseif($user["role"] == "customer"){
            header("Location: clients/dashboard.php");
            exit;

        }

        $message = "Login successful! Welcome " . $user["full_name"];

    } else {

        $message = "Invalid email or password!";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | UBURNSHOTS</title>

    <link href="bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-dark bg-black">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            UBURN<span class="gold-text">SHOTS</span>
        </a>

        <a href="index.php" class="text-white text-decoration-none">
            Home
        </a>
    </div>
</nav>

<section class="register-section py-5">
    <div class="container">

        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">

                <div class="register-card shadow p-4 p-md-5">

                    <div class="text-center mb-4">
                        <h2 class="fw-bold">Welcome Back</h2>
                        <p class="text-muted">
                            Login to your UBURNSHOTS account.
                        </p>
                    </div>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-info">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>

                            <input type="email" name="email"
                                class="form-control"
                                placeholder="Enter your email"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>

                            <input type="password" name="password"
                                class="form-control"
                                placeholder="Enter your password"
                                required>
                        </div>

                        <button type="submit"
                            class="btn btn-gold w-100 mt-3">
                            Login
                        </button>

                    </form>

                    <div class="text-center mt-4">
                        <p>
                            Don't have an account?
                            <a href="register.php"
                                class="gold-text fw-bold">
                                Register
                            </a>
                        </p>
                    </div>

                </div>

            </div>
        </div>

    </div>
</section>

<footer class="text-center bg-black text-white py-4">
    <p class="mb-0">
        &copy; 2026 UBURNSHOTS Photography Studio.
    </p>
    <small class="gold-text">Ibanda, Uganda</small>
</footer>

</body>
</html>
