<?php
require "../config.php";  

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name    = trim($_POST["name"]);
    $email   = trim($_POST["email"]);
    $pass    = $_POST["password"];
    $confirm = $_POST["confirm_password"];

    // Validate
    if (empty($name) || empty($email) || empty($pass) || empty($confirm)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;

        if ($exists) {
            $error = "This email is already registered.";
        } else {
            // Hash password
            $hashed = password_hash($pass, PASSWORD_DEFAULT);

            // Insert admin
            $stmt2 = $conn->prepare("INSERT INTO admin (name, email, password) VALUES (?, ?, ?)");
            $stmt2->bind_param("sss", $name, $email, $hashed);

            if ($stmt2->execute()) {
                $success = "Admin created successfully!";
                header("Refresh: 1; url=../login.php");
            } else {
                $error = "Something went wrong while creating the admin.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Signup</title>

<link rel="stylesheet" href="../style.css">

<style>
    .signup-box {
        max-width: 450px;
        margin: 80px auto;
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    h1 {
        text-align: center;
        color: var(--primary-dark);
        margin-bottom: 20px;
    }
    .alert {
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 15px;
        font-weight: 600;
    }
    .alert.error { background: #ffe1e1; color: #b30000; }
    .alert.success { background: #d4fbe9; color: #129f62; }

    button {
        width: 100%;
        margin-top: 10px;
    }
</style>

</head>
<body>

<div class="signup-box">

<h1>Create Admin</h1>

<?php if ($error): ?>
    <div class="alert error"><?= $error ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert success"><?= $success ?></div>
<?php endif; ?>

<form method="POST">

    <label>Name</label>
    <input type="text" name="name" required>

    <label>Email</label>
    <input type="email" name="email" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <label>Confirm Password</label>
    <input type="password" name="confirm_password" required>

    <button class="btn primary" type="submit">Create Admin</button>

</form>

</div>

</body>
</html>
