<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) header('Location: login.php');
$uid = $_SESSION['user_id'];

// Fetch user profile
$stmt = mysqli_prepare($conn, "
    SELECT u.*, p.*
    FROM student u 
    LEFT JOIN user_profile p ON u.id = p.user_id
    WHERE u.id = ?
");
mysqli_stmt_bind_param($stmt, "i", $uid);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Save Profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $interest_ai = isset($_POST["interest_ai"]) ? 1 : 0;
    $interest_web = isset($_POST["interest_web"]) ? 1 : 0;
    $interest_cyber = isset($_POST["interest_cyber"]) ? 1 : 0;

    $skill_python = isset($_POST["skill_python"]) ? 1 : 0;
    $skill_react = isset($_POST["skill_react"]) ? 1 : 0;
    $skill_java = isset($_POST["skill_java"]) ? 1 : 0;

    $work_pace = $_POST["work_pace"] ?? "normal";
    $work_time = $_POST["work_time"] ?? "flexible";
    $bio = trim($_POST["bio"] ?? "");

    $stmt2 = mysqli_prepare($conn, "
        REPLACE INTO user_profile 
        (user_id, interest_ai, interest_web, interest_cyber, skill_python, skill_react, skill_java, work_pace, work_time, bio)
        VALUES (?,?,?,?,?,?,?,?,?,?)
    ");
    mysqli_stmt_bind_param($stmt2, "iiiiiiiiss",
        $uid, $interest_ai, $interest_web, $interest_cyber,
        $skill_python, $skill_react, $skill_java,
        $work_pace, $work_time, $bio
    );
    mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);

    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php include 'header.php'; ?>

<div class="container" style="max-width: 900px; margin-top: 30px;">

    <h1 style="margin-bottom: 20px;">Edit Your Profile</h1>

    <form method="POST" class="card" style="padding: 25px;">

        <!-- INTERESTS -->
        <section class="card soft-card">
            <h2>Academic Interests</h2>
            <label><input type="checkbox" name="interest_ai"     <?= !empty($data['interest_ai']) ? 'checked' : '' ?>> Artificial Intelligence</label><br>
            <label><input type="checkbox" name="interest_web"    <?= !empty($data['interest_web']) ? 'checked' : '' ?>> Web Development</label><br>
            <label><input type="checkbox" name="interest_cyber"  <?= !empty($data['interest_cyber']) ? 'checked' : '' ?>> Cybersecurity</label>
        </section>

        <br>

        <!-- SKILLS -->
        <section class="card soft-card">
            <h2>Skills & Tools</h2>
            <label><input type="checkbox" name="skill_python" <?= !empty($data['skill_python']) ? 'checked' : '' ?>> Python</label><br>
            <label><input type="checkbox" name="skill_react"  <?= !empty($data['skill_react']) ? 'checked' : '' ?>> React</label><br>
            <label><input type="checkbox" name="skill_java"   <?= !empty($data['skill_java']) ? 'checked' : '' ?>> Java</label>
        </section>

        <br>

        <!-- WORK HABITS -->
        <section class="card soft-card">
            <h2>Working Habits</h2>

            <label>Work Pace</label>
            <select name="work_pace">
                <option value="slow"     <?= ($data['work_pace'] ?? '') === 'slow' ? 'selected' : '' ?>>Slow</option>
                <option value="normal"   <?= ($data['work_pace'] ?? '') === 'normal' ? 'selected' : '' ?>>Normal</option>
                <option value="fast"     <?= ($data['work_pace'] ?? '') === 'fast' ? 'selected' : '' ?>>Fast</option>
            </select>

            <br><br>

            <label>Preferred Time</label>
            <select name="work_time">
                <option value="morning"   <?= ($data['work_time'] ?? '') === 'morning' ? 'selected' : '' ?>>Morning</option>
                <option value="night"     <?= ($data['work_time'] ?? '') === 'night' ? 'selected' : '' ?>>Night</option>
                <option value="flexible"  <?= ($data['work_time'] ?? '') === 'flexible' ? 'selected' : '' ?>>Flexible</option>
            </select>
        </section>

        <br>

        <!-- BIO -->
        <section class="card soft-card">
            <h2>About You</h2>
            <textarea name="bio" rows="4" placeholder="Tell others about yourself..."><?= htmlspecialchars($data['bio'] ?? '') ?></textarea>
        </section>

        <br>

        <button class="btn primary" style="width: 100%; padding: 12px;">Save Profile</button>
    </form>

    <br><br>

</div>

</body>
</html>
