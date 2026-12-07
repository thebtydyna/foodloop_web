<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/CommandeController.php';
require_once __DIR__ . '/../../controllers/LivraisonController.php';

$id = (int)($_GET['id'] ?? 0);
// JOINTURE : commande + restaurant
$commande = (new CommandeController())->getCommandeByIdWithRestaurant($id);
if (!$commande) {
    flash('Commande introuvable.', 'error');
    redirect('commande_liste.php');
}
// JOINTURE : livraison + livreur de cette commande
$livraison = (new LivraisonController())->getLivraisonByCommande($id);

$titre = 'Détails de la commande';
$actif = 'commandes';
require __DIR__ . '/../partials/back_header.php';
?>
<div class="two-cols">
    <section class="card section detail-card">
        <h2><?= e(refCommande((int)$commande['id'])) ?></h2>
        <p><strong>Restaurant :</strong> <?= e($commande['restaurant_nom']) ?></p>
        <p><strong>Téléphone restaurant :</strong> <?= e($commande['restaurant_telephone']) ?></p>
        <p><strong>Client :</strong> <?= e($commande['client']) ?></p>
        <p><strong>Montant :</strong> <?= e(prix($commande['montant'])) ?></p>
        <p><strong>Statut :</strong> <?= badge($commande['statut']) ?></p>
        <p><strong>Date :</strong> <?= e(dateFr($commande['date_commande'])) ?></p>
        <div class="form-actions">
            <a class="btn" href="commande_form.php?id=<?= (int)$commande['id'] ?>">Modifier</a>
            <a class="btn secondary" href="commande_liste.php">Retour à la liste</a>
        </div>
    </section>
    <section class="card section detail-card">
        <h2>Livraison</h2>
        <?php if ($livraison): ?>
            <p><strong>Livreur :</strong> <?= e($livraison['livreur_nom'] ?? 'Non assigné') ?></p>
            <p><strong>Adresse :</strong> <?= e($livraison['adresse']) ?></p>
            <p><strong>Statut :</strong> <?= badge($livraison['statut']) ?></p>
        <?php else: ?>
            <p>Aucune livraison associée.</p>
            <a class="btn small" href="livraison_form.php?commande=<?= (int)$commande['id'] ?>">Créer une livraison</a>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
