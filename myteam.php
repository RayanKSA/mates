<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) header('Location: login.php');

$uid = $_SESSION['user_id'];

// Fetch accepted teammates
$sql = "
    SELECT 
        CASE WHEN sender_id = $uid THEN receiver_id ELSE sender_id END AS teammate
    FROM invitations
    WHERE (sender_id = $uid OR receiver_id = $uid)
    AND status = 'accepted'
";
$res = mysqli_query($conn, $sql);

$team_ids = [];
while ($row = mysqli_fetch_assoc($res)) {
    $team_ids[] = $row['teammate'];
}

$teammates = [];
if (!empty($team_ids)) {
    $id_list = implode(",", array_map("intval", $team_ids));
    $q = mysqli_query($conn, "SELECT * FROM student WHERE id IN ($id_list)");
    while ($row = mysqli_fetch_assoc($q)) {
        $teammates[] = $row;
    }
}

// Avatar initials
function initials($name) {
    $p = preg_split('/\s+/', trim($name));
    return strtoupper(substr($p[0],0,1) . (isset($p[1]) ? substr($p[1],0,1) : ''));
}

// Avatar color palette
$colors = ["#dfe2ff","#ffe2e2","#e2ffe9","#fff4d6","#fcdfff","#d6f3ff"];
function avatarColor($id, $colors) {
    return $colors[$id % count($colors)];
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>My Team - Project Mates</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

<?php include 'header.php'; ?>

<div class="container" style="margin-top: 40px;">

    <h1 class="page-header">My Team Members</h1>

    <section class="card" style="padding: 25px;">

        <?php if (empty($teammates)): ?>

            <div class="empty-state">
                <p>You don’t have any teammates yet.</p>
            </div>

        <?php else: ?>

            <div class="suggestion-grid">
                <?php foreach ($teammates as $t): ?>
                    <div class="suggestion-card">

                        <div class="card-top">
                            <span class="avatar-badge"
                                style="background: <?= avatarColor($t['id'], $colors) ?>;">
                                <?= initials($t['name']) ?>
                            </span>

                            <div class="candidate-meta">
                                <h3><?= htmlspecialchars($t['name']) ?></h3>
                                <p class="muted-text"><?= htmlspecialchars($t['department']) ?> Department</p>
                                <p class="muted-text" style="font-size: 0.85rem;">
                                    <i class="fa-solid fa-envelope"></i>
                                    <?= htmlspecialchars($t['email']) ?>
                                </p>
                            </div>
                        </div>

                        <div class="card-actions">
                            <a class="btn secondary" href="viewprofile.php?id=<?= $t['id'] ?>">
                                <i class="fa-regular fa-id-badge"></i> View Profile
                            </a>

                            <a class="btn primary" href="chat.php?user=<?= $t['id'] ?>">
                                <i class="fa-regular fa-paper-plane"></i> Message
                            </a>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

    </section>

</div>

</body>
</html>
