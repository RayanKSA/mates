<?php
include'../config.php';
$teams = $conn->query("
    SELECT i.id, s1.name AS sender, s2.name AS receiver
    FROM invitations i
    JOIN student s1 ON s1.id = i.sender_id
    JOIN student s2 ON s2.id = i.receiver_id
    WHERE i.status='accepted'
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Teams</title>
<link rel="stylesheet" href="style.css">
</head>

<body>
<div class="container">

<h2>Teams List</h2>

<table border="1" cellpadding="10" width="100%">

<tr style="background:#f2f2f2;">
    <th>ID</th>
    <th>Member 1</th>
    <th>Member 2</th>
</tr>

<?php while($t = $teams->fetch_assoc()): ?>
<tr>
    <td><?= $t['id'] ?></td>
    <td><?= $t['sender'] ?></td>
    <td><?= $t['receiver'] ?></td>
</tr>
<?php endwhile; ?>

</table>

</div>
</body>
</html>
