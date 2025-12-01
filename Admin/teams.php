<?php
$teams = $conn->query("
    SELECT i.id, s1.name sender, s2.name receiver
    FROM invitations i
    JOIN student s1 ON s1.id=i.sender_id
    JOIN student s2 ON s2.id=i.receiver_id
    WHERE i.status='accepted'
");
?>

<h1 class="page-title">Teams</h1>

<div class="table-box">
<table>
<tr>
    <th>Team ID</th>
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
