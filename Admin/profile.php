<?php
// Fetch admin data
session_start();
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM admin WHERE adminID = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
?>

<h1 class="page-title">Admin Profile</h1>

<div class="card" style="max-width: 600px;">

<form action="update_admin.php" method="POST">

    <input type="hidden" name="adminID" value="<?= $admin['adminID'] ?>">

    <label>Name</label>
    <input type="text" name="name" value="<?= $admin['name'] ?>" required>

    <label>Email</label>
    <input type="email" name="email" value="<?= $admin['email'] ?>" required>

    <label>New Password (optional)</label>
    <input type="password" name="password" placeholder="Leave empty to keep current password">

    <br>

    <button class="btn primary" type="submit">Update Profile</button>
</form>

</div>
