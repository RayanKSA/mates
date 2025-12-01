<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) header('Location: login.php');
$uid = $_SESSION['user_id'];

// Fetch pending invitations
$sql = "
    SELECT i.id, u.name AS sender_name, u.department, i.created_at
    FROM invitations i
    JOIN student u ON u.id = i.sender_id
    WHERE i.receiver_id = ? AND i.status = 'pending'
    ORDER BY i.id DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $uid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$requests = mysqli_fetch_all($res, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Avatar initials (حروف البروفايل)
function initials($name) {
    $parts = preg_split('/\s+/', trim($name));
    return strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}

// Avatar color system
$colors = ["#dfe2ff","#ffefd6","#ffe2e2","#e2ffe9","#d6f3ff","#f5dcff","#fff7d6","#d8ffe8"];
function avatarColor($id, $colors) {
    return $colors[$id % count($colors)];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Invitations</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

<?php include 'header.php'; ?>

<div class="container" style="margin-top: 40px;">

    <h1 class="page-header">Pending Invitations</h1>

    <section class="card" style="padding: 25px;">
        <?php if (empty($requests)): ?>

            <div class="empty-state">
                <p>No new invitations.</p>
            </div>

        <?php else: ?>

            <div class="suggestion-grid">
                <?php foreach ($requests as $r): ?>
                <article class="suggestion-card" style="padding: 20px;">

                    <div class="card-top">
                        <div class="avatar-badge" 
                             style="background: <?= avatarColor($r['id'], $colors) ?>;">
                            <?= initials($r['sender_name']) ?>
                        </div>

                        <div class="candidate-meta">
                            <h3><?= htmlspecialchars($r['sender_name']) ?></h3>
                            <p class="muted-text">Department: <?= htmlspecialchars($r['department']) ?></p>
                            <p class="muted-text" style="font-size: 0.8rem;">
                                <i class="fa-regular fa-clock"></i>
                                Received: <?= $r['created_at'] ?>
                            </p>
                        </div>
                    </div>

                    <div class="card-actions" style="margin-top: 15px;">
                        <form method="post" action="invite_action.php" style="display:flex; gap:10px; width:100%;">
                            <input type="hidden" name="invite_id" value="<?= $r['id'] ?>">

                            <button class="btn primary full-width" name="action" value="accept">
                                <i class="fa-solid fa-check"></i> Accept
                            </button>

                            <button class="btn ghost full-width" name="action" value="reject">
                                <i class="fa-solid fa-xmark"></i> Decline
                            </button>
                        </form>
                    </div>

                </article>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </section>
</div>



</body>
</html>
