<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) header('Location: login.php');

$uid = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$profile_id = intval($_GET['id']);

// Avatar colors
$colors = [
    "#dfe2ff", "#ffefd6", "#ffe2e2", "#e2ffe9",
    "#d6f3ff", "#f5dcff", "#fff7d6", "#d8ffe8",
];

function getAvatarColor($id, $colors) {
    return $colors[$id % count($colors)];
}

function initials($name) {
    $parts = preg_split('/\s+/', trim($name));
    if (count($parts) >= 2)
        return strtoupper($parts[0][0] . $parts[1][0]);
    return strtoupper(substr($parts[0], 0, 2));
}

// Fetch profile
$stmt = mysqli_prepare($conn, "
    SELECT u.*, p.*
    FROM student u 
    LEFT JOIN user_profile p ON u.id = p.user_id
    WHERE u.id = ?
");
mysqli_stmt_bind_param($stmt, "i", $profile_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    header('Location: index.php');
    exit;
}

// Send invitation
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $stmt2 = mysqli_prepare($conn, "
        INSERT INTO invitations (sender_id, receiver_id, status, created_at)
        VALUES (?, ?, 'pending', NOW())
    ");
    mysqli_stmt_bind_param($stmt2, "ii", $uid, $profile_id);
    mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);

    echo "<script>alert('Invitation Sent Successfully!');</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Profile</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php include 'header.php'; ?>

<div class="container" style="max-width: 900px; margin-top: 40px;">

    <!-- PROFILE CARD -->
    <section class="card" style="padding: 30px; text-align: center;">
        <?php 
        $avatarColor = getAvatarColor($profile_id, $colors);
        ?>

        <div style="
            width: 90px;
            height: 90px;
            margin: 0 auto 15px;
            border-radius: 50%;
            background: <?= $avatarColor ?>;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 32px;
            font-weight: bold;
            color: #333;
        ">
            <?= initials($data['name']) ?>
        </div>

        <h2><?= htmlspecialchars($data['name']) ?></h2>
        <p class="muted-text"><?= htmlspecialchars($data['department']) ?> Department</p>

        <span class="status-pill 
            <?= $data['team_status'] == 'available' ? 'status-available' : 
            ($data['team_status'] == 'in_team' ? 'status-in-team' : 'status-looking') ?>">
            <?= ucfirst($data['team_status']) ?>
        </span>

        <div style="margin-top: 20px;">
            <form method="POST" style="display: inline-block;">
                <button class="btn primary">Send Invitation</button>
            </form>

            <a href="chat.php?user=<?= $profile_id ?>" class="btn ghost" style="margin-left: 10px;">
                Message
            </a>
        </div>
    </section>

    <br>

    <!-- ABOUT ME -->
    <section class="card">
        <h2>About Me</h2>
        <p class="muted-text">
            <?= $data['bio'] ? nl2br(htmlspecialchars($data['bio'])) : "No bio provided." ?>
        </p>
    </section>

    <br>

    <!-- INTERESTS -->
    <section class="card">
        <h2>Academic Interests</h2>
        <div class="badge-row">
            <?php if ($data['interest_ai']) echo '<span class="tag soft-purple">AI</span>'; ?>
            <?php if ($data['interest_web']) echo '<span class="tag soft-purple">Web Development</span>'; ?>
            <?php if ($data['interest_cyber']) echo '<span class="tag soft-purple">Cybersecurity</span>'; ?>
        </div>
    </section>

    <br>

    <!-- SKILLS -->
    <section class="card">
        <h2>Skills & Tools</h2>
        <div class="badge-row">
            <?php if ($data['skill_python']) echo '<span class="tag soft-green">Python</span>'; ?>
            <?php if ($data['skill_react']) echo '<span class="tag soft-green">React</span>'; ?>
            <?php if ($data['skill_java']) echo '<span class="tag soft-green">Java</span>'; ?>
        </div>
    </section>

    <br>

    <!-- WORK HABITS -->
    <section class="card">
        <h2>Working Habits</h2>
        <p><strong>Work Pace:</strong> <?= ucfirst($data['work_pace']) ?></p>
        <p><strong>Preferred Time:</strong> <?= ucfirst($data['work_time']) ?></p>
    </section>

    <br><br>

</div>


</body>
</html>
