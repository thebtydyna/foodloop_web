<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/LivraisonController.php';

// READ (jointure commande + restaurant + livreur)
$livraisons = (new LivraisonController())->getAllLivraisonsWithDetails();

$titre = 'Suivi des livraisons';
$actif = 'suivi';
require __DIR__ . '/../partials/back_header.php';
?>
<section class="banner">
    <h2>Suivi des livraisons</h2>
    <p>Consultez les livraisons et leur état actuel.</p>
</section>
<div class="grid">
    <?php if (empty($livraisons)): ?>
        <div class="card">Aucune livraison à suivre.</div>
    <?php else: ?>
        <?php foreach ($livraisons as $l): ?>
            <div class="card filtrable">
                <h3><?= e(refLivraison((int)$l['id'])) ?> · <?= e(refCommande((int)$l['commande_id'])) ?></h3>
                <p><b>Restaurant :</b> <?= e($l['restaurant_nom']) ?></p>
                <p><b>Client :</b> <?= e($l['client']) ?></p>
                <p><b>Livreur :</b> <?= e($l['livreur_nom'] ?? 'Non assigné') ?></p>
                <p><b>Adresse :</b> <?= e($l['adresse']) ?></p>
                <?= stepper(['À assigner', 'En cours', 'Livrée'], $l['statut']) ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
