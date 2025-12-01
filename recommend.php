<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) header('Location: login.php');
$uid = $_SESSION['user_id'];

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

function cosineSimilarity($a, $b) {
    $dot = 0;
    $m1 = 0;
    $m2 = 0;
    foreach ($a as $i => $value) {
        $dot += $value * $b[$i];
        $m1 += $value * $value;
        $m2 += $b[$i] * $b[$i];
    }
    if ($m1 === 0 || $m2 === 0) return 0;
    return $dot / (sqrt($m1) * sqrt($m2));
}

function euclideanDistance($a, $b) {
    $sum = 0;
    foreach ($a as $i => $value) {
        $sum += pow($value - $b[$i], 2);
    }
    return sqrt($sum);
}

function hybridScore($a, $b) {
    $cos = cosineSimilarity($a, $b);
    $euc = euclideanDistance($a, $b);
    $normE = 1 / (1 + $euc);
    return ($cos * 0.6) + ($normE * 0.4);
}

function collectLabels($row, $map) {
    $labels = [];
    foreach ($map as $field => $label) {
        if (!empty($row[$field])) {
            $labels[] = $label;
        }
    }
    return $labels;
}

function initials($name) {
    $parts = preg_split('/\s+/', trim($name ?? ''));
    $letters = '';
    foreach ($parts as $index => $part) {
        if ($index >= 2) break;
        if ($part !== '') $letters .= strtoupper($part[0]);
    }
    return $letters ?: 'PM';
}

function prettyStatus($value) {
    if (!$value) return 'Unknown';
    return ucwords(str_replace('_', ' ', $value));
}

$interestLabels = [
    'interest_ai' => 'AI',
    'interest_web' => 'Web Development',
    'interest_cyber' => 'Cybersecurity',
];

$skillLabels = [
    'skill_python' => 'Python',
    'skill_react' => 'React',
    'skill_java' => 'Java',
];

$skillOptions = [
    'any' => ['label' => 'Any Skill', 'column' => null],
    'python' => ['label' => 'Python', 'column' => 'skill_python'],
    'react' => ['label' => 'React', 'column' => 'skill_react'],
    'java' => ['label' => 'Java', 'column' => 'skill_java'],
];

$interestOptions = [
    'any' => ['label' => 'Any Interest', 'column' => null],
    'ai' => ['label' => 'AI', 'column' => 'interest_ai'],
    'web' => ['label' => 'Web Development', 'column' => 'interest_web'],
    'cyber' => ['label' => 'Cybersecurity', 'column' => 'interest_cyber'],
];

$availabilityOptions = [
    'any' => ['label' => 'Any', 'value' => null],
    'available' => ['label' => 'Available', 'value' => 'available'],
    'looking' => ['label' => 'Looking', 'value' => 'looking'],
    'in_team' => ['label' => 'In Team', 'value' => 'in_team'],
];

$skillFilter = $_POST['skill'] ?? 'any';
$interestFilter = $_POST['interest'] ?? 'any';
$availabilityFilter = $_POST['availability'] ?? 'any';
$nameFilter = trim($_POST['name'] ?? '');

if (!array_key_exists($skillFilter, $skillOptions)) $skillFilter = 'any';
if (!array_key_exists($interestFilter, $interestOptions)) $interestFilter = 'any';
if (!array_key_exists($availabilityFilter, $availabilityOptions)) $availabilityFilter = 'any';

$profileSql = 'SELECT s.id, s.name, s.department, s.team_status,
                      p.user_id AS profile_owner,
                      p.interest_ai, p.interest_web, p.interest_cyber,
                      p.skill_python, p.skill_react, p.skill_java,
                      p.work_pace, p.work_time, p.bio
               FROM student s
               LEFT JOIN user_profile p ON s.id = p.user_id
               WHERE s.id = ?';
$stmt = mysqli_prepare($conn, $profileSql);
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$me = mysqli_fetch_assoc($res) ?: [];
mysqli_stmt_close($stmt);

$myVector = getUserVector($me);
$needsProfile = empty($me['profile_owner']);

$sql = 'SELECT s.id, s.name, s.department, s.team_status,
               p.user_id AS profile_owner,
               p.interest_ai, p.interest_web, p.interest_cyber,
               p.skill_python, p.skill_react, p.skill_java,
               p.work_pace, p.work_time, p.bio
        FROM student s
        LEFT JOIN user_profile p ON s.id = p.user_id
        WHERE s.id != ' . intval($uid);

if ($skillOptions[$skillFilter]['column']) {
    $sql .= ' AND p.' . $skillOptions[$skillFilter]['column'] . ' = 1';
}

if ($interestOptions[$interestFilter]['column']) {
    $sql .= ' AND p.' . $interestOptions[$interestFilter]['column'] . ' = 1';
}

if ($availabilityOptions[$availabilityFilter]['value']) {
    $sql .= " AND s.team_status = '" . $availabilityOptions[$availabilityFilter]['value'] . "'";
}

if ($nameFilter !== '') {
    $safeName = mysqli_real_escape_string($conn, $nameFilter);
    $sql .= " AND s.name LIKE '%$safeName%'";
}

$sql .= ' ORDER BY s.name ASC';
$candidateResult = mysqli_query($conn, $sql);
$candidates = $candidateResult ? mysqli_fetch_all($candidateResult, MYSQLI_ASSOC) : [];

$recommendations = [];
foreach ($candidates as $candidate) {
    $vector = getUserVector($candidate);
    $recommendations[] = [
        'user' => $candidate,
        'score' => hybridScore($myVector, $vector),
        'interests' => collectLabels($candidate, $interestLabels),
        'skills' => collectLabels($candidate, $skillLabels),
    ];
}

if ($needsProfile) {
    usort($recommendations, fn($a, $b) => strcmp($a['user']['name'], $b['user']['name']));
} else {
    usort($recommendations, fn($a, $b) => $b['score'] <=> $a['score']);
}

$resultCount = count($recommendations);
$statusClasses = [
    'available' => 'status-available',
    'looking' => 'status-looking',
    'in_team' => 'status-in-team',
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Find Teammates - Project Mates</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'header.php'; ?>
<main class="container">
  <header class="page-header">
    <div>
      <p class="eyebrow">Find Teammates</p>
      <h1>Search and connect with the right teammates</h1>
      <p class="muted-text">Search and filter students based on skills, interests, and preferred availability.</p>
    </div>
  </header>

  <section class="card filter-card">
    <form method="post" action="recommend.php">
      <div class="filter-grid">
        <div class="filter-field">
          <label for="name">Search by Name</label>
          <input type="text" name="name" id="name" placeholder="Enter name..." value="<?php echo htmlspecialchars($nameFilter); ?>">
        </div>
        <div class="filter-field">
          <label for="skill">Filter by Skill</label>
          <select name="skill" id="skill">
            <?php foreach ($skillOptions as $value => $meta): ?>
              <option value="<?php echo $value; ?>" <?php if ($skillFilter === $value) echo 'selected'; ?>>
                <?php echo $meta['label']; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-field">
          <label for="interest">Filter by Interest</label>
          <select name="interest" id="interest">
            <?php foreach ($interestOptions as $value => $meta): ?>
              <option value="<?php echo $value; ?>" <?php if ($interestFilter === $value) echo 'selected'; ?>>
                <?php echo $meta['label']; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-field">
          <label for="availability">Availability</label>
          <select name="availability" id="availability">
            <?php foreach ($availabilityOptions as $value => $meta): ?>
              <option value="<?php echo $value; ?>" <?php if ($availabilityFilter === $value) echo 'selected'; ?>>
                <?php echo $meta['label']; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-field align-bottom">
          <button type="submit" class="btn primary full-width search-button">Search</button>
        </div>
      </div>
    </form>
  </section>

  <section class="results-section">
    <div class="section-header">
      <div>
        <h2>Search Results</h2>
        <p class="muted-text">
          <?php if ($resultCount === 0): ?>
            No matches found. Try changing your filters.
          <?php elseif ($resultCount === 1): ?>
            Showing 1 match
          <?php else: ?>
            Showing <?php echo $resultCount; ?> matches
          <?php endif; ?>
        </p>
      </div>
    </div>

    <?php if (empty($recommendations)): ?>
      <div class="empty-state">
        <p>We couldn't find any teammates with those filters. Adjust your search and try again.</p>
      </div>
    <?php else: ?>
      <div class="result-grid">
        <?php foreach ($recommendations as $rec): $user = $rec['user']; ?>
          <article class="result-card">
            <div class="card-top">
              <span class="avatar-badge"><?php echo htmlspecialchars(initials($user['name'])); ?></span>
              <div class="candidate-meta">
                <h3><?php echo htmlspecialchars($user['name']); ?></h3>
                <p class="muted-text"><?php echo htmlspecialchars($user['department']); ?></p>
              </div>
              <span class="status-pill <?php echo $statusClasses[$user['team_status']] ?? ''; ?>">
                <?php echo htmlspecialchars(prettyStatus($user['team_status'])); ?>
              </span>
            </div>
            <?php if (!$needsProfile): ?>
              <p class="compatibility muted-text">Compatibility score: <?php echo round($rec['score'] * 100); ?>%</p>
            <?php endif; ?>

            <?php if (!empty($rec['interests'])): ?>
              <div class="badge-row">
                <?php foreach ($rec['interests'] as $tag): ?>
                  <span class="tag soft-green"><?php echo htmlspecialchars($tag); ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($rec['skills'])): ?>
              <div class="badge-row">
                <?php foreach ($rec['skills'] as $tag): ?>
                  <span class="tag soft-purple"><?php echo htmlspecialchars($tag); ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (empty($rec['interests']) && empty($rec['skills'])): ?>
              <p class="muted-text">This student has not added interests or skills yet.</p>
            <?php endif; ?>

            <div class="card-footer">
              <a class="btn primary" href="viewprofile.php?id=<?php echo intval($user['id']); ?>">View Profile</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>
</body>
</html>
