<?php
// Variables attendues : $titre (string), $actif (string)
$liens = [
    'dashboard'   => ['dashboard.php',        '📊', 'Dashboard',        'c1'],
    'restaurants' => ['restaurant_liste.php', '🍴', 'Restaurants',      'c2'],
    'plats'       => ['plat_liste.php',       '🥘', 'Menu',             'c3'],
    'commandes'   => ['commande_liste.php',   '🧾', 'Commandes',        'c4'],
    'livraisons'  => ['livraison_liste.php',  '🛵', 'Livraisons',       'c5'],
    'suivi'       => ['livraison_suivi.php',  '📍', 'Suivi livraison',  'c6'],
    'utilisateurs'=> ['utilisateur_liste.php','👥', 'Utilisateurs',     'c7'],
];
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

<body class="page-admin">
    <div class="app">
        <aside class="sidebar" id="menu">
            <div class="logo">🍽 FoodLoop</div>
            <?php foreach ($liens as $cle => $lien): ?>
                <a class="nav-lien <?= e($lien[3]) ?><?= $cle === $actif ? ' active' : '' ?>" href="<?= e($lien[0]) ?>">
                    <span class="nav-icone"><?= $lien[1] ?></span><?= e($lien[2]) ?>
                </a>
            <?php endforeach; ?>
            <div class="nav-bas">
                <a class="nav-lien c8" href="../front_office/index.php"><span class="nav-icone">🏠</span>Site public</a>
                <a class="nav-lien c9" href="logout.php"><span class="nav-icone">🚪</span>Déconnexion</a>
            </div>
        </aside>
        <div class="menu-fond" data-menu-fermer></div>
        <main class="main">
            <div class="topbar">
                <button class="menu-toggle" type="button" aria-label="Ouvrir le menu" aria-controls="menu">☰</button>
                <h1><?= e($titre) ?></h1>
                <input class="search" type="text" aria-label="Rechercher">
                <span class="avatar" title="<?= e($_SESSION['user']['nom'] ?? '') ?>"><?= e(mb_strtoupper(mb_substr($_SESSION['user']['nom'] ?? 'A', 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
            </div>
            <?php afficherFlash(); ?>
