<?php
$students = $conn->query("SELECT * FROM student ORDER BY id DESC");
?>

<h1 class="page-title">Manage Users</h1>

<div class="table-box">
<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Department</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php while ($s = $students->fetch_assoc()): ?>
<tr>
    <td><?= $s['id'] ?></td>
    <td><?= $s['name'] ?></td>
    <td><?= $s['email'] ?></td>
    <td><?= $s['department'] ?></td>
    <td>
        <?php if($s['team_status']=='in_team'): ?>
            <span class="badge blue">In Team</span>
        <?php else: ?>
            <span class="badge green">Available</span>
        <?php endif; ?>
    </td>
    <td>
        <a class="btn danger" href="admin_remove_user.php?id=<?= $s['id'] ?>">Remove</a>
    </td>
</tr>
<?php endwhile; ?>

</table>
</div>
