<?php

include'../config.php';
$students = $conn->query("SELECT * FROM student ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Users</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="container">

<h2>All Students</h2>

<table border="1" cellpadding="10" width="100%">
<tr style="background:#f2f2f2;">
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Department</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php while($u = $students->fetch_assoc()): ?>
<tr>
    <td><?= $u['id'] ?></td>
    <td><?= $u['name'] ?></td>
    <td><?= $u['email'] ?></td>
    <td><?= $u['department'] ?></td>
    <td><?= $u['team_status'] ?></td>
    <td>
        <a class="btn danger"
           href="admin_remove_user.php?id=<?= $u['id'] ?>"
           onclick="return confirm('Deactivate this account?');">
           Remove Account
        </a>
    </td>
</tr>
<?php endwhile; ?>

</table>

</div>
</body>
</html>
