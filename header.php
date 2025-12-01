<?php
// Count pending invitations
include'config.php';
$uid = $_SESSION['user_id'];
$inv_count = 0;
$inv_q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM invitations WHERE receiver_id = $uid AND status = 'pending'");
if ($inv_q) $inv_count = mysqli_fetch_assoc($inv_q)['c'];

// Count unread messages
$msg_count = 0;
$msg_q = mysqli_query($conn, "
    SELECT COUNT(*) AS c 
    FROM messages 
    WHERE receiver_id = $uid AND seen = 0
");
if ($msg_q) $msg_count = mysqli_fetch_assoc($msg_q)['c'];
?>
<style>
  .nav-badge {
  background: #ff4757;
  color: white;
  padding: 2px 7px;
  border-radius: 50%;
  font-size: 12px;
  margin-left: 6px;
}

.nav-icon {
  position: relative;
}

.nav-icon .nav-badge {
  position: absolute;
  top: -8px;
  right: -12px;
}

</style><header class="topbar">
  <div class="container">
    <h2>Project Mates</h2>
    <nav>

      <a href="index.php">Dashboard</a>
      <a href="profile.php">Profile</a>
      <a href="recommend.php">Find Teammates</a>
      <a href="myteam.php">My Teammates</a>

      <!-- Invitations icon -->
      <a href="invitations.php" class="nav-icon">
        <i class="fa-regular fa-bell"></i>
        <?php if ($inv_count > 0): ?>
        <span class="nav-badge">
          <?= $inv_count ?>
        </span>
        <?php endif; ?>
      </a>

      <!-- Messages icon -->
      <?php
$latest_sender_id = null;
$latest_sender_q = mysqli_query(
    $conn,
    "SELECT sender_id 
     FROM messages 
     WHERE receiver_id = $uid AND seen = 0 
     ORDER BY created_at DESC 
     LIMIT 1"
);
if ($latest_sender_q && mysqli_num_rows($latest_sender_q)) {
    $latest_sender_id = mysqli_fetch_assoc($latest_sender_q)['sender_id'];
}
?>
<a href="chat.php<?= $latest_sender_id ? '?user=' . (int)$latest_sender_id : '' ?>" class="nav-icon">
    <i class="fa-regular fa-message"></i>
    <?php if ($msg_count > 0): ?>
        <span class="nav-badge"><?= $msg_count ?></span>
    <?php endif; ?>
</a>

      <a href="logout.php">Logout</a>

    </nav>
  </div>
</header>