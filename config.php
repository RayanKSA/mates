<?php
$conn = mysqli_connect("localhost", "root", "", "matesdatabase");

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

?>