
<?php
require_once "database.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"]);
    $phone = trim($_POST["phone"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if ($password !== $confirm_password) {

        $message = "Passwords do not match!";
        $message_type = "danger";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters!";
        $message_type = "danger";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {

            $message = "This email is already registered!";
            $message_type = "danger";

        } else {

            // Securely hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Register customer
            $sql = "INSERT INTO users
                    (full_name, email, phone, password, role)
                    VALUES (?, ?, ?, ?, 'customer')";

            $stmt = $conn->prepare($sql);

            if ($stmt->execute([
                $full_name,
                $email,
                $phone,
                $hashed_password
            ])) {

                $message = "Account created successfully!";
                $message_type = "success";

            } else {

                $message = "Registration failed. Please try again.";
                $message_type = "danger";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | UBURNSHOTS</title>

    <link href="bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-dark bg-black">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            UBURN<span class="gold-text">SHOTS</span>
        </a>
        <a href="index.php" class="text-white text-decoration-none">Home</a>
    </div>
</nav>

<section class="register-section py-5">
    <div class="container">

        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">

                <div class="register-card shadow p-4 p-md-5">

                    <div class="text-center mb-4">
                        <h2 class="fw-bold">Create Your Account</h2>
                        <p class="text-muted">
                            Join UBURNSHOTS and book your special moments.
                        </p>
                    </div>
                    <?php if (!empty($message)): ?>
                        <div class="alert-<?php echo $message_type; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">

                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name"
                                class="form-control" placeholder="Enter your full name"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone"
                                class="form-control" placeholder="Enter your whatsapp number"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email"
                                class="form-control" placeholder="example@gmail.com"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password"
                                class="form-control" placeholder="Create a password"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password"
                                class="form-control" placeholder="Confirm your password"
                                required>
                        </div>

                        <button type="submit" name="register"
                            class="btn btn-gold w-100 mt-3">
                            Create Account
                        </button>

                    </form>

                    <div class="text-center mt-4">
                        <p class="mb-0">
                            Already have an account?
                            <a href="login.php" class="gold-text fw-bold">
                                Login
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
