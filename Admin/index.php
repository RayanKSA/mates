<?php 
include '../config.php';
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Dashboard</title>
<link rel="stylesheet" href="admin_style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
</head>

<body>

<!-- SIDEBAR -->
<div class="admin-sidebar">
    <h2>Admin</h2>

    <a href="index.php?page=home" class="<?php if(!isset($_GET['page']) || $_GET['page']=='home') echo 'active'; ?>">
        <i class="ti ti-home"></i> Dashboard
    </a>

    <a href="index.php?page=users" class="<?php if(isset($_GET['page']) && $_GET['page']=='users') echo 'active'; ?>">
        <i class="ti ti-users"></i> Users
    </a>

    <a href="index.php?page=teams" class="<?php if(isset($_GET['page']) && $_GET['page']=='teams') echo 'active'; ?>">
        <i class="ti ti-network"></i> Teams
    </a>
    <a href="index.php?page=profile" 
   class="<?php if(isset($_GET['page']) && $_GET['page']=='profile') echo 'active'; ?>">
    <i class="ti ti-user"></i> Profile
</a>


    <a href="../logout.php">
        <i class="ti ti-logout"></i> Logout
    </a>
</div>

<!-- MAIN CONTENT -->
<div class="admin-content">

<?php
$page = $_GET['page'] ?? 'home';

switch ($page) {

    case 'home':
        include "home.php";
        break;

    case 'users':
        include "users.php";
        break;

    case 'teams':
        include "teams.php";
        break;
    case 'profile':
        include "profile.php";
        break;
        

    default:
        echo "<h2>Page Not Found!</h2>";
}
?>

</div>

</body>
</html>
