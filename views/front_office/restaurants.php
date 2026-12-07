<?php
require_once __DIR__ . '/../partials/helpers.php';
require_once __DIR__ . '/../../controllers/RestaurantController.php';

// READ (avec jointure : nombre de plats)
$restaurants = (new RestaurantController())->getAllRestaurantsWithStats();

$titre = 'Restaurants';
$actif = 'restaurants';
require __DIR__ . '/../partials/front_header.php';
?>
<section class="section">
    <h2>Nos restaurants</h2>
    <?php if (empty($restaurants)): ?>
        <div class="empty-state">Aucun restaurant pour le moment.</div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($restaurants as $r): ?>
                <article class="card">
                    <h3><?= e($r['nom']) ?></h3>
                    <p class="meta"><?= e($r['adresse']) ?></p>
                    <p class="meta"><?= e($r['telephone']) ?></p>
                    <p><?= e($r['description'] ?? '') ?></p>
                    <a href="menu.php?id=<?= (int)$r['id'] ?>">Voir le menu →</a><br>
                    <a href="commander.php?restaurant=<?= (int)$r['id'] ?>">Commander →</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../partials/front_footer.php'; ?>
