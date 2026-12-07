<?php
require_once __DIR__ . '/../partials/helpers.php';
require_once __DIR__ . '/../../controllers/RestaurantController.php';

// READ (avec jointure : nombre de plats) - les 3 premiers restaurants
$restaurants = array_slice((new RestaurantController())->getAllRestaurantsWithStats(), 0, 3);

$titre = 'Accueil';
$actif = 'accueil';
require __DIR__ . '/../partials/front_header.php';
?>
<section class="hero">
    <h1>Bienvenue sur FoodLoop</h1>
    <p>Commandez dans vos restaurants préférés et suivez votre livraison en temps réel.</p>
    <a class="btn" href="commander.php">Commander maintenant</a>
</section>

<section class="section">
    <h2>Restaurants à la une</h2>
    <?php if (empty($restaurants)): ?>
        <div class="empty-state">Aucun restaurant pour le moment.</div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($restaurants as $r): ?>
                <article class="card">
                    <h3><?= e($r['nom']) ?></h3>
                    <p class="meta"><?= e($r['adresse']) ?></p>
                    <p><?= e($r['description'] ?? '') ?></p>
                    <span class="badge green"><?= (int)$r['nb_plats'] ?> plat(s)</span><br><br>
                    <a href="menu.php?id=<?= (int)$r['id'] ?>">Voir le menu →</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section">
    <h2>Comment ça marche ?</h2>
    <div class="steps">
        <article class="card"><h3>1. Choisissez</h3><p>Parcourez les restaurants et consultez leur menu.</p></article>
        <article class="card"><h3>2. Commandez</h3><p>Indiquez votre adresse, nous nous occupons du reste.</p></article>
        <article class="card"><h3>3. Suivez</h3><p>Suivez l'état de votre commande avec sa référence.</p></article>
    </div>
</section>
<?php require __DIR__ . '/../partials/front_footer.php'; ?>
