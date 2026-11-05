<?php if (!isset($page_title)) $page_title = 'DMF Secure Viewer'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo h($page_title); ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
  <div class="container nav">
    <div class="brand">Anmol Chemicals DMF Access Portal</div>
    <nav>
      <?php if (!empty($_SESSION['admin_id'])): ?>
        <a href="dashboard.php">Dashboard</a>
        <a href="folders.php">Folders</a>
        <a href="logout.php">Logout</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container main">
