<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) header('Location: login.php');

$uid = $_SESSION['user_id'];

// Avatar colors
$colors = [
    "#dfe2ff", "#ffefd6", "#ffe2e2", "#e2ffe9",
    "#d6f3ff", "#f5dcff", "#fff7d6", "#d8ffe8",
];

function getAvatarColor($userId, $colors) {
    return $colors[$userId % count($colors)];
}

// Encode functions
function encodeWorkTime($value) {
    if ($value === 'morning') return 1;
    if ($value === 'night') return 2;
    return 3;
}

function encodeWorkPace($value) {
    if ($value === 'slow') return 1;
    if ($value === 'normal') return 2;
    return 3;
}

function getUserVector($row) {
    return [
        intval($row['interest_ai'] ?? 0),
        intval($row['interest_web'] ?? 0),
        intval($row['interest_cyber'] ?? 0),
        intval($row['skill_python'] ?? 0),
        intval($row['skill_react'] ?? 0),
        intval($row['skill_java'] ?? 0),
        encodeWorkTime($row['work_time'] ?? 'flexible'),
        encodeWorkPace($row['work_pace'] ?? 'normal'),
    ];
}

// Similarity Functions
function cosineSimilarity($a, $b) {
    $dot = 0; $m1 = 0; $m2 = 0;
    foreach ($a as $i => $v) {
        $dot += $v * $b[$i];
        $m1  += $v * $v;
        $m2  += $b[$i] * $b[$i];
    }
    if ($m1 == 0 || $m2 == 0) return 0;
    return $dot / (sqrt($m1) * sqrt($m2));
}

function euclideanDistance($a, $b) {
    $sum = 0;
    foreach ($a as $i => $v) {
        $sum += pow($v - $b[$i], 2);
    }
    return sqrt($sum);
}

function hybridScore($a, $b) {
    return (cosineSimilarity($a, $b) * 0.6) + ((1 / (1 + euclideanDistance($a, $b))) * 0.4);
}

function collectLabels($row, $map) {
    $arr = [];
    foreach ($map as $k => $label) {
        if (!empty($row[$k])) $arr[] = $label;
    }
    return $arr;
}

function initials($name) {
    $parts = preg_split('/\s+/', trim($name));
    $letters = "";

    // إذا الاسم له أكثر من كلمة → أول حرف من أول كلمتين
    if (count($parts) >= 2) {
        $letters .= strtoupper($parts[0][0]); // أول كلمة
        $letters .= strtoupper($parts[1][0]); // ثاني كلمة
    }
    // إذا الاسم كلمة واحدة فقط → أول حرفين منها
    else {
        $letters .= strtoupper(substr($parts[0], 0, 2));
    }

    return $letters;
}


$interestMap = [
    'interest_ai'    => 'AI',
    'interest_web'   => 'Web Development',
    'interest_cyber' => 'Cybersecurity',
];

$skillMap = [
    'skill_python' => 'Python',
    'skill_react'  => 'React',
    'skill_java'   => 'Java',
];

// ------------------ LOAD PROFILE ------------------
$stmt = $conn->prepare("
    SELECT s.*, p.*
    FROM student s
    LEFT JOIN user_profile p ON s.id = p.user_id
    WHERE s.id = ?
");
$stmt->bind_param("i", $uid);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();

// ---------- FIX UNDEFINED VALUES ----------
$me['name']        = $me['name']        ?? "Student";
$me['team_status'] = $me['team_status'] ?? "available";
$me['work_time']   = $me['work_time']   ?? "flexible";
$me['work_pace']   = $me['work_pace']   ?? "normal";

foreach (['interest_ai','interest_web','interest_cyber','skill_python','skill_react','skill_java'] as $field) {
    $me[$field] = $me[$field] ?? 0;
}

// Status text
$statusMessages = [
    'available' => "You haven't joined or created a team yet.",
    'looking'   => "You are currently searching for teammates.",
    'in_team'   => "You are already part of a team.",
];

$teamStatus        = $me['team_status'];
$teamStatusMessage = $statusMessages[$teamStatus] ?? "Update your status so others know your availability.";

$myName = $me['name'];

// Profile Highlights
$myInterests = collectLabels($me, $interestMap);
$mySkills    = collectLabels($me, $skillMap);

$workTimeLabel = (
    $me['work_time'] === 'morning' ? "Morning person" :
    ($me['work_time'] === 'night' ? "Night owl" : "Flexible schedule")
);

$profileHighlights = array_filter([
    implode(", ", $myInterests),
    implode(", ", $mySkills),
    $workTimeLabel
]);

$profileHighlightText = $profileHighlights
    ? implode(", ", $profileHighlights)
    : "Complete your profile";

// ------------------ SUGGESTED TEAMMATES ------------------
$stmt = $conn->prepare("
    SELECT s.*, p.*
    FROM student s
    LEFT JOIN user_profile p ON s.id = p.user_id
    WHERE s.id != ? AND s.team_status = 'available'
");
$stmt->bind_param("i", $uid);
$stmt->execute();
$candidates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$myVector = getUserVector($me);
$recommendations = [];

foreach ($candidates as $c) {
    $recommendations[] = [
        "user"      => $c,
        "score"     => hybridScore($myVector, getUserVector($c)),
        "interests" => collectLabels($c, $interestMap),
        "skills"    => collectLabels($c, $skillMap),
    ];
}

usort($recommendations, fn($a, $b) => $b['score'] <=> $a['score']);
$suggested = array_slice($recommendations, 0, 4);

// ------------------ PENDING INVITATIONS ------------------
$stmt = $conn->prepare("
    SELECT i.id, s.name, s.department
    FROM invitations i
    JOIN student s ON s.id = i.sender_id
    WHERE receiver_id = ? AND status='pending'
    ORDER BY i.id DESC
");
$stmt->bind_param("i", $uid);
$stmt->execute();
$pendingInvites = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pendingCount = count($pendingInvites);
$latest = $pendingInvites[0] ?? null;

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Project Mates</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php include "header.php"; ?>

<main class="container dashboard-shell">

    <!-- LEFT -->
    <section class="dashboard-left">

        <!-- Welcome -->
        <section class="card welcome-card">
            <p class="eyebrow">Dashboard</p>
            <h1>Welcome back, <?= htmlspecialchars($myName) ?>!</h1>
            <p class="muted-text">Find your perfect teammates here.</p>
            <p class="muted-text">(<?= htmlspecialchars($profileHighlightText) ?>)</p>

            <div class="welcome-actions">
                <a href="recommend.php" class="btn primary">Find Teammates</a>
                <a class="btn ghost" href="profile.php">Update Profile</a>
            </div>
        </section>

        <!-- Suggested -->
        <section class="card suggestions-card">
            <div class="section-header">
                <div>
                    <h2>Suggested Teammates</h2>
                    <p class="muted-text">Based on compatibility matching</p>
                </div>
                <a class="link-arrow" href="recommend.php">See more →</a>
            </div>

            <div class="suggestion-grid">
                <?php foreach ($suggested as $rec): 
                    $u = $rec['user'];
                    $color = getAvatarColor($u['id'], $colors);
                ?>
                    <article class="suggestion-card">

                        <div class="card-top">
                            <span class="avatar-badge" style="background: <?= $color ?>;">
                                <?= initials($u['name']) ?>
                            </span>

                            <div class="candidate-meta">
                                <h3><?= htmlspecialchars($u['name']) ?></h3>

                                <p class="muted-text">Interests:
                                    <?= $rec['interests'] ? implode(", ", $rec['interests']) : "None" ?>
                                </p>

                                <p class="muted-text">Skills:
                                    <?= $rec['skills'] ? implode(", ", $rec['skills']) : "None" ?>
                                </p>
                            </div>
                        </div>

                        <a class="link-arrow" href="viewprofile.php?id=<?= $u['id'] ?>">View Profile</a>
                    </article>
                <?php endforeach; ?>
            </div>

        </section>

    </section>

    <!-- RIGHT -->
    <aside class="dashboard-right">

        <section class="card tip-card">
            <p class="eyebrow">Profile Status</p>
            <p class="muted-text"><?= htmlspecialchars($profileHighlightText) ?></p>
            <a class="btn ghost full-width" href="profile.php">Update Profile</a>
        </section>

        <section class="card status-card">
            <p class="eyebrow">My Team Status</p>
            <h3><?= htmlspecialchars($teamStatus) ?></h3>
            <p class="muted-text"><?= htmlspecialchars($teamStatusMessage) ?></p>
        </section>

        <section class="card invitations-card">

            <p class="eyebrow">Pending Invitations (<?= $pendingCount ?>)</p>

            <?php if ($latest): ?>
                <p class="muted-text">
                    <?= htmlspecialchars($latest['name']) ?>  
                    (<?= htmlspecialchars($latest['department']) ?>)
                </p>

                <form method="POST" action="invite_action.php" class="invite-actions">
                    <input type="hidden" name="invite_id" value="<?= $latest['id'] ?>">
                    <button class="btn accept" name="action" value="accept">Accept</button>
                    <button class="btn ghost" name="action" value="reject">Decline</button>
                </form>

                <a class="link-arrow" href="invitations.php">View all →</a>

            <?php else: ?>
                <p class="muted-text">No pending invitations</p>
                <a class="link-arrow" href="invitations.php">History →</a>
            <?php endif; ?>

        </section>

    </aside>

</main>


</body>
</html>
