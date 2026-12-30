<?php
$pageTitle = $pageTitle ?? "BiblioUniv";
$activePage = $activePage ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BiblioUniv — University library platform">
  <title><?= htmlspecialchars($pageTitle) ?> | BiblioUniv</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/BiblioUniv/assets/css/style.css">
  <script defer src="/BiblioUniv/assets/js/app.js"></script>
</head>
<body>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="/BiblioUniv/index.php" aria-label="BiblioUniv home"><span class="brand-mark">B<span>·</span>U</span><span class="brand-name">BiblioUniv<small>UNIVERSITY LIBRARY</small></span></a>
    <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">☰</button>
    <nav class="main-nav" aria-label="Main navigation">
      <a class="<?= $activePage === 'home' ? 'active' : '' ?>" href="/BiblioUniv/index.php">Home</a>
      <a class="<?= $activePage === 'catalogue' ? 'active' : '' ?>" href="/BiblioUniv/catalogue.php">Catalogue</a>
      <a class="<?= $activePage === 'contact' ? 'active' : '' ?>" href="/BiblioUniv/contact.php">Contact</a>
    </nav>
    <div class="nav-tools"><button class="theme-toggle" type="button" aria-label="Toggle dark mode" title="Toggle theme">☾</button><a class="nav-login" href="/BiblioUniv/auth/login.php">Log in</a><a class="btn btn-small btn-primary" href="/BiblioUniv/auth/register.php">Join us</a></div>
  </div>
</header>