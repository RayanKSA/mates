<?php
$total_students = $conn->query("SELECT COUNT(*) AS c FROM student")->fetch_assoc()['c'];
$total_teams = $conn->query("SELECT COUNT(*) AS c FROM invitations WHERE status='accepted'")->fetch_assoc()['c'];
$total_messages = $conn->query("SELECT COUNT(*) AS c FROM messages")->fetch_assoc()['c'];
?>

<h1 class="page-title">Dashboard</h1>

<div class="dashboard-grid">

    <div class="dashboard-card">
        <h3>Total Students</h3>
        <p><?= $total_students ?></p>
    </div>

    <div class="dashboard-card">
        <h3>Total Teams</h3>
        <p><?= $total_teams ?></p>
    </div>

    <!-- <div class="dashboard-card">
        <h3>Total Messages</h3>
        <p><?= $total_messages ?></p>
    </div> -->

</div>
