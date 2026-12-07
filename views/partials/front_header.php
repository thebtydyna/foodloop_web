<?php
// Variables attendues : $titre (string), $actif (string)
$liens = [
    'accueil'     => ['index.php',       'Accueil'],
    'restaurants' => ['restaurants.php', 'Restaurants'],
    'commander'   => ['commander.php',   'Commander'],
    'suivi'       => ['suivi.php',       'Suivre ma commande'],
];
$connecte = !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> | FoodLoop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <script defer src="../js/script.js"></script>
</head>

<body class="page-front">
    <header class="site-header">
        <div class="inner">
            <a class="logo" href="index.php">🍽 FoodLoop</a>
            <button class="menu-toggle" type="button" aria-label="Ouvrir le menu" aria-controls="nav-site">☰</button>
            <nav class="site-nav" id="nav-site">
                <?php foreach ($liens as $cle => $lien): ?>
                    <a<?= $cle === $actif ? ' class="active"' : '' ?> href="<?= e($lien[0]) ?>"><?= e($lien[1]) ?></a>
                <?php endforeach; ?>
                <?php if ($connecte): ?>
                    <a class="nav-admin" href="../back_office/dashboard.php">Administration</a>
                <?php else: ?>
                    <a class="nav-admin" href="../back_office/login.php">Connexion</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="site-main">
        <?php afficherFlash(); ?>
