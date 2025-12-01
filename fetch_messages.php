<?php
require "config.php";
session_start();

$my_id = $_SESSION['user_id'];
$chat_user_id = $_GET['user'];

// fetch messages
$stmt = $conn->prepare("
    SELECT * FROM messages
    WHERE (sender_id=? AND receiver_id=?)
    OR (sender_id=? AND receiver_id=?)
    ORDER BY created_at ASC
");

$stmt->bind_param("iiii", $my_id, $chat_user_id, $chat_user_id, $my_id);
$stmt->execute();
$result = $stmt->get_result();

while ($msg = $result->fetch_assoc()):
?>

<?php if ($msg['sender_id'] == $my_id): ?>

    <div>
        <div class="msg me"><?= htmlspecialchars($msg['message_text']) ?></div>
        <div class="msg-time" style="text-align:right;"><?= $msg['created_at'] ?></div>
    </div>

<?php else: ?>

    <div>
        <div class="msg you"><?= htmlspecialchars($msg['message_text']) ?></div>
        <div class="msg-time"><?= $msg['created_at'] ?></div>
    </div>

<?php endif; ?>

<?php endwhile; ?>
