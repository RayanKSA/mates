<?php
require "config.php";
session_start();

// TEMP: assume logged in student = 1
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
}

$my_id = $_SESSION['user_id'];
$chat_user_id = isset($_GET['user']) ? intval($_GET['user']) : 0;
$chatUserId = isset($_GET['user']) ? (int)$_GET['user'] : null;
if ($chatUserId) {
    mysqli_query(
        $conn,
        "UPDATE messages 
         SET seen = 1 
         WHERE receiver_id = $my_id 
           AND sender_id = $chatUserId 
           AND seen = 0"
    );
    // continue rendering the conversation with $chatUserId
}


// Define avatar colors
$colors = [
    "#dfe2ff", "#ffefd6", "#ffe2e2", "#e2ffe9",
    "#d6f3ff", "#f5dcff", "#fff7d6", "#d8ffe8",
];

function getAvatarColor($userId, $colors) {
    return $colors[$userId % count($colors)];
}

// Load selected chat user
$chat_user = null;
if ($chat_user_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM student WHERE id = ?");
    $stmt->bind_param("i", $chat_user_id);
    $stmt->execute();
    $chat_user = $stmt->get_result()->fetch_assoc();
}

// Fetch all students except me
$chat_list = $conn->query("
    SELECT id, name 
    FROM student 
    WHERE id != $my_id
    ORDER BY name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Messages</title>
<link rel="stylesheet" href="style.css">

<style>
body { background: #f5f6fb; }

.messages-layout {
    display: grid;
    grid-template-columns: 280px 1fr;
    height: calc(100vh - 80px);
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid #e1e4f2;
}

/* SIDEBAR */
.chat-sidebar {
    background: #fff;
    border-right: 1px solid #e1e4f2;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.chat-search input {
    padding: 10px;
    border-radius: 10px;
    border: 1px solid #d6d9e6;
}

.chat-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    overflow-y: auto;
}

.chat-item {
    display: flex;
    padding: 10px;
    border-radius: 10px;
    cursor: pointer;
    gap: 10px;
    align-items: center;
    border: 1px solid #e6e8f0;
    background: #f9fafb;
}

.chat-item:hover {
    background: #eef2ff;
}

.avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    text-transform: uppercase;
}

/* CHAT AREA */
.chat-area {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.chat-header {
    padding: 20px;
    border-bottom: 1px solid #e1e4f2;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chat-body {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.msg {
    max-width: 60%;
    padding: 12px 16px;
    border-radius: 12px;
    line-height: 1.5;
}

.msg.you { background: #eef0ff; align-self: flex-start; }
.msg.me { background: var(--primary); color: #fff; align-self: flex-end; }

.msg-time {
    font-size: 0.8rem;
    color: #777;
    margin-top: -6px;
}

.chat-input-box {
    padding: 18px;
    border-top: 1px solid #e1e4f2;
    display: flex;
    gap: 10px;
    background: #fff;
}

.chat-input-box input {
    flex: 1;
    padding: 12px;
    border-radius: 25px;
    border: 1px solid #d8dbe8;
    outline: none;
    font-size: 1rem;
}

.send-btn {
    width: 48px;
    height: 48px;
    background: var(--primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: none;
}

.send-btn svg {
    width: 22px;
    height: 22px;
    fill: #fff;
}
</style>

</head>
<body>
<?php  
include'header.php';
?>
<div class="container">
<div class="messages-layout">

<!-- SIDEBAR -->
<aside class="chat-sidebar">

    <!-- Search -->
    <div class="chat-search">
        <input type="text" id="searchInput" placeholder="Search...">
    </div>

    <!-- List -->
    <div class="chat-list" id="chatList">
        <?php while ($row = $chat_list->fetch_assoc()): ?>
            <a href="chat.php?user=<?= $row['id'] ?>">
                <div class="chat-item"
                style="<?= ($chat_user_id == $row['id']) ? 'background:#eef2ff;' : '' ?>">

                    <div class="avatar"
                         style="background: <?= getAvatarColor($row['id'], $colors) ?>;">
                        <?= substr(strtoupper($row['name']), 0, 2) ?>
                    </div>

                    <div><strong><?= $row['name'] ?></strong></div>
                </div>
            </a>
        <?php endwhile; ?>
    </div>

</aside>

<!-- CHAT AREA -->
<section class="chat-area">

    <?php if ($chat_user): ?>
    <div class="chat-header">
        <div>
            <h3><?= $chat_user['name'] ?></h3>
            <span style="color: green;">Online</span>
        </div>
    </div>
    <?php else: ?>
        <div style="padding:20px;">Select a user from the sidebar.</div>
    <?php endif; ?>


    <div class="chat-body" id="chatBody"></div>

    <!-- SEND BOX -->
    <?php if ($chat_user): ?>
    <form class="chat-input-box" id="sendForm">
        <input type="text" id="messageInput" placeholder="Type a message..." autocomplete="off">
        <button class="send-btn" type="submit">
            <svg viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>
        </button>
    </form>
    <?php endif; ?>

</section>

</div>
</div>



<script>
// Load messages realtime
function loadMessages() {
    let chatUser = "<?= $chat_user_id ?>";
    if (!chatUser) return;

    fetch("fetch_messages.php?user=" + chatUser)
    .then(res => res.text())
    .then(html => {
        document.getElementById("chatBody").innerHTML = html;
        document.getElementById("chatBody").scrollTop =
            document.getElementById("chatBody").scrollHeight;
    });
}

// Send message AJAX
document.getElementById("sendForm")?.addEventListener("submit", function(e) {
    e.preventDefault();

    let msg = document.getElementById("messageInput").value.trim();
    if (msg === "") return;

    let formData = new FormData();
    formData.append("message", msg);
    formData.append("user", "<?= $chat_user_id ?>");

    fetch("send_message.php", {
        method: "POST",
        body: formData
    })
    .then(() => {
        document.getElementById("messageInput").value = "";
        loadMessages();
    });
});

// Auto-refresh messages every 1 second
setInterval(loadMessages, 1000);
loadMessages();

// SEARCH FILTER
document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let items = document.querySelectorAll(".chat-item");

    items.forEach(item => {
        let name = item.innerText.toLowerCase();
        item.style.display = name.includes(filter) ? "flex" : "none";
    });
});
</script>

</body>
</html>
