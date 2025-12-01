<?php
require "config.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    die("User not logged in");
}

$my_id = $_SESSION['user_id'];
$chat_user_id = isset($_POST['user']) ? intval($_POST['user']) : 0;
$message = isset($_POST['message']) ? trim($_POST['message']) : "";

// Validation
if ($chat_user_id <= 0) {
    die("Invalid user id");
}

if ($message === "") {
    die("Empty message");
}

// Insert message
$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message_text) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $my_id, $chat_user_id, $message);

if ($stmt->execute()) {
    echo "OK";
} else {
    echo "ERROR";
}
?>
