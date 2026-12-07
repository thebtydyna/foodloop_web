<?php
require_once __DIR__ . '/../partials/helpers.php';
require_once __DIR__ . '/../../controllers/CommandeController.php';
require_once __DIR__ . '/../../controllers/LivraisonController.php';

$reference = trim((string)($_GET['reference'] ?? ''));
$commande = null;
$livraison = null;
$introuvable = false;

// READ (jointures commande + restaurant, livraison + livreur)
if ($reference !== '') {
    if (preg_match('/^CMD-(\d{1,9})$/i', $reference, $m)) {
        $idCommande = (int)$m[1];
        $commande = (new CommandeController())->getCommandeByIdWithRestaurant($idCommande);
        if ($commande) {
            $livraison = (new LivraisonController())->getLivraisonByCommande($idCommande);
        }
    }
    $introuvable = ($commande === null);
}

$titre = 'Suivre ma commande';
$actif = 'suivi';
require __DIR__ . '/../partials/front_header.php';
?>
<section class="card section">
    <h2>Suivre ma commande</h2>
    <form id="formSuivi" class="formulaire" method="get">
        <div class="champ"><label for="reference">Référence de la commande *</label>
            <input type="text" id="reference" name="reference" value="<?= e($reference) ?>"></div>
        <div class="form-actions">
            <button class="btn" type="submit">Rechercher</button>
        </div>
    </form>
</section>

<?php if ($introuvable): ?>
    <div class="alert error">Aucune commande ne correspond à cette référence.</div>
<?php elseif ($commande): ?>
    <div class="two-cols">
        <section class="card section detail-card">
            <h2><?= e(refCommande((int)$commande['id'])) ?></h2>
            <p><strong>Restaurant :</strong> <?= e($commande['restaurant_nom']) ?></p>
            <p><strong>Client :</strong> <?= e($commande['client']) ?></p>
            <p><strong>Montant :</strong> <?= e(prix($commande['montant'])) ?></p>
            <p><strong>État de la commande :</strong> <?= badge($commande['statut']) ?></p>
            <?= stepper(['En attente', 'Confirmée', 'En préparation', 'Prête'], $commande['statut']) ?>
        </section>
        <section class="card section detail-card">
            <h2>Livraison</h2>
            <?php if ($livraison): ?>
                <p><strong>Adresse :</strong> <?= e($livraison['adresse']) ?></p>
                <p><strong>Livreur :</strong> <?= e($livraison['livreur_nom'] ?? 'Pas encore assigné') ?></p>
                <p><strong>État de la livraison :</strong> <?= badge($livraison['statut']) ?></p>
                <?= stepper(['À assigner', 'En cours', 'Livrée'], $livraison['statut']) ?>
            <?php else: ?>
                <p>Aucune livraison associée à cette commande.</p>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../partials/front_footer.php'; ?>
