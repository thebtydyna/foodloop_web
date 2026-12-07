<?php
require_once __DIR__ . '/../partials/helpers.php';
require_once __DIR__ . '/../../controllers/RestaurantController.php';
require_once __DIR__ . '/../../controllers/PlatController.php';

$id = (int)($_GET['id'] ?? 0);
$restaurant = (new RestaurantController())->getRestaurantById($id);
if (!$restaurant) {
    flash('Restaurant introuvable.', 'error');
    redirect('restaurants.php');
}

// READ (jointure plat + restaurant)
$plats = (new PlatController())->getPlatsByRestaurant($id);

$titre = 'Menu - ' . $restaurant['nom'];
$actif = 'restaurants';
require __DIR__ . '/../partials/front_header.php';
?>
<section class="section">
    <h2>Menu de <?= e($restaurant['nom']) ?></h2>
    <p class="section-intro"><?= e($restaurant['adresse']) ?> · <?= e($restaurant['telephone']) ?></p>
    <?php if (empty($plats)): ?>
        <div class="empty-state">Aucun plat enregistré.</div>
    <?php else: ?>
        <div class="menu-cards">
            <?php foreach ($plats as $p): ?>
                <article class="plat">
                    <span class="categorie"><?= e($p['categorie']) ?></span>
                    <h3><?= e($p['nom']) ?></h3>
                    <p><?= e($p['description'] ?? '') ?></p>
                    <div class="plat-meta">
                        <span class="prix"><?= e(prix($p['prix'])) ?></span>
                        <?= badge($p['disponibilite']) ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="form-actions">
        <a class="btn" href="commander.php?restaurant=<?= (int)$restaurant['id'] ?>">Commander chez ce restaurant</a>
        <a class="btn secondary" href="restaurants.php">Retour aux restaurants</a>
    </div>
</section>
<?php require __DIR__ . '/../partials/front_footer.php'; ?>
