<?php
session_start();
require "../config.php";

$adminID = $_POST['adminID'];
$name = $_POST['name'];
$email = $_POST['email'];
$password = $_POST['password'];

// If password is empty don't update it
if (empty($password)) {
    $stmt = $conn->prepare("UPDATE admin SET name=?, email=? WHERE adminID=?");
    $stmt->bind_param("ssi", $name, $email, $adminID);
} 
// If password provided hash + update
else {
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE admin SET name=?, email=?, password=? WHERE adminID=?");
    $stmt->bind_param("sssi", $name, $email, $hashed, $adminID);
}

if ($stmt->execute()) {
    header("Location: ../logout.php");
    exit;
} else {
    header("Location: admin_dashboard.php?page=profile&error=1");
    exit;
}
?>
