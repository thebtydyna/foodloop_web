<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/RestaurantController.php';
require_once __DIR__ . '/../../controllers/PlatController.php';
require_once __DIR__ . '/../../controllers/CommandeController.php';

$id = (int)($_GET['id'] ?? 0);
$restaurant = (new RestaurantController())->getRestaurantById($id);
if (!$restaurant) {
    flash('Restaurant introuvable.', 'error');
    redirect('restaurant_liste.php');
}

// JOINTURES : menu et commandes de ce restaurant
$plats = (new PlatController())->getPlatsByRestaurant($id);
$commandes = (new CommandeController())->getCommandesByRestaurant($id);

$titre = 'Détails du restaurant';
$actif = 'restaurants';
require __DIR__ . '/../partials/back_header.php';
?>
<section class="card section detail-card">
    <h2><?= e($restaurant['nom']) ?></h2>
    <p><strong>Email :</strong> <?= e($restaurant['email'] ?? '—') ?></p>
    <p><strong>Téléphone :</strong> <?= e($restaurant['telephone']) ?></p>
    <p><strong>Adresse :</strong> <?= e($restaurant['adresse']) ?></p>
    <p><strong>Description :</strong> <?= e($restaurant['description'] ?? '—') ?></p>
    <div class="form-actions">
        <a class="btn" href="restaurant_form.php?id=<?= (int)$restaurant['id'] ?>">Modifier</a>
        <a class="btn secondary" href="restaurant_liste.php">Retour à la liste</a>
    </div>
</section>

<div class="two-cols">
    <section class="section">
        <h2>Menu (<?= count($plats) ?>)</h2>
        <?php if (empty($plats)): ?>
            <div class="empty-state">Aucun plat.</div>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Plat</th><th>Catégorie</th><th>Prix</th><th>Disponibilité</th></tr></thead>
                <tbody>
                    <?php foreach ($plats as $p): ?>
                        <tr><td><?= e($p['nom']) ?></td><td><?= e($p['categorie']) ?></td><td><?= e(prix($p['prix'])) ?></td><td><?= badge($p['disponibilite']) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
    <section class="section">
        <h2>Commandes (<?= count($commandes) ?>)</h2>
        <?php if (empty($commandes)): ?>
            <div class="empty-state">Aucune commande.</div>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Référence</th><th>Client</th><th>Montant</th><th>Statut</th></tr></thead>
                <tbody>
                    <?php foreach ($commandes as $c): ?>
                        <tr>
                            <td><a href="commande_detail.php?id=<?= (int)$c['id'] ?>"><?= e(refCommande((int)$c['id'])) ?></a></td>
                            <td><?= e($c['client']) ?></td><td><?= e(prix($c['montant'])) ?></td><td><?= badge($c['statut']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
