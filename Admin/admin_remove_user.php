<?php

include'../config.php';
$user_id = intval($_GET['id']);

// Delete from all tables
$conn->query("DELETE FROM messages WHERE sender_id=$user_id OR receiver_id=$user_id");
$conn->query("DELETE FROM invitations WHERE sender_id=$user_id OR receiver_id=$user_id");
$conn->query("DELETE FROM user_profile WHERE user_id=$user_id");
$conn->query("DELETE FROM student WHERE id=$user_id");

header("Location: index.php?page=users");
exit;
?>
