<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/PlatController.php';

$ctrl = new PlatController();

// DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'supprimer') {
    verifierCsrf();
    if ($ctrl->deletePlat((int)post('id'))) {
        flash('Plat supprimé.');
    } else {
        flash($ctrl->erreur ?? 'Suppression impossible.', 'error');
    }
    redirect('plat_liste.php');
}

// READ (avec jointure : nom du restaurant)
$plats = $ctrl->getAllPlatsWithRestaurant();

$titre = 'Gestion du menu';
$actif = 'plats';
require __DIR__ . '/../partials/back_header.php';
?>
<div class="toolbar">
    <p class="section-intro">Tous les plats proposés par les restaurants.</p>
    <a class="btn" href="plat_form.php">+ Ajouter un plat</a>
</div>
<section class="section">
    <h2>Plats</h2>
    <?php if (empty($plats)): ?>
        <div class="empty-state">Aucun plat enregistré.</div>
    <?php else: ?>
        <div class="menu-cards">
            <?php foreach ($plats as $p): ?>
                <article class="plat filtrable">
                    <span class="categorie"><?= e($p['categorie']) ?> · <?= e($p['restaurant_nom']) ?></span>
                    <h3><?= e($p['nom']) ?></h3>
                    <p><?= e($p['description'] ?? '') ?></p>
                    <div class="plat-meta">
                        <span class="prix"><?= e(prix($p['prix'])) ?></span>
                        <?= badge($p['disponibilite']) ?>
                    </div>
                    <div class="plat-actions">
                        <a class="btn small" href="plat_form.php?id=<?= (int)$p['id'] ?>">Modifier</a>
                        <form class="form-inline" method="post" data-confirm="Supprimer ce plat ?">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn danger small" type="submit">Supprimer</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
