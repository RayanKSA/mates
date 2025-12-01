<?php
require 'config.php';
session_start();
$error = '';

if (isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin) {
        if (password_verify($password, $admin['password'])) {

            $_SESSION['admin_id'] = $admin['adminID'];
            $_SESSION['admin_name'] = $admin['name'];

            header("Location: admin/index.php?page=home");
            exit;
        } else {
            $error = "Invalid admin password.";
        }
    }

   
    $stmt2 = $conn->prepare("SELECT * FROM student WHERE email = ?");
    $stmt2->bind_param("s", $email);
    $stmt2->execute();
    $student = $stmt2->get_result()->fetch_assoc();

    if ($student) {
        if (password_verify($password, $student['password'])) {

            $_SESSION['user_id'] = $student['id'];
            $_SESSION['name'] = $student['name'];

            header("Location: profile.php");
            exit;
        } else {
            $error = "Invalid student password.";
        }
    }

    if (!$admin && !$student) {
        $error = "No account found with this email.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Login</title>

  <link rel="stylesheet" href="style.css">

  <style>
    .login-box {
      max-width: 420px;
      margin: 120px auto;
      background: white;
      padding: 28px;
      border-radius: 12px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    h1 {
      text-align: center;
      margin-bottom: 20px;
      color: var(--primary-dark);
    }
    .alert {
      background: #ffe1e1;
      color: #a10000;
      padding: 10px;
      border-radius: 8px;
      margin-bottom: 15px;
      font-weight: 600;
    }
    button {
      width: 100%;
      margin-top: 10px;
    }
    .footer-link {
      text-align: center;
      margin-top: 15px;
    }
  </style>
</head>

<body>

<div class="login-box">

  <h1>Login</h1>

  <?php if ($error): ?>
      <div class="alert"><?= $error ?></div>
  <?php endif; ?>

  <form method="POST" action="#">

    <label>Email</label>
    <input type="email" name="email" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <button type="submit" name="login">Login</button>

  </form>

  <p class="footer-link">
    Don’t have an account? <a href="signup.php">Register</a>
  </p>

</div>

</body>
</html>
