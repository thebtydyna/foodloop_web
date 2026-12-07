<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/RestaurantController.php';
require_once __DIR__ . '/../../controllers/PlatController.php';
require_once __DIR__ . '/../../controllers/CommandeController.php';
require_once __DIR__ . '/../../controllers/LivraisonController.php';

$nbRestaurants = (new RestaurantController())->countRestaurants();
$nbPlats = (new PlatController())->countPlats();
$commandeCtrl = new CommandeController();
$nbCommandes = $commandeCtrl->countCommandes();
$nbLivraisons = (new LivraisonController())->countLivraisons();
$dernieres = $commandeCtrl->getRecentCommandes(5);
$parStatut = $commandeCtrl->countByStatut();
$maxStatut = max(1, ...array_map('intval', array_values($parStatut ?: [0])));
$couleursStatut = ['En attente' => 'orange', 'Confirmée' => 'blue', 'En préparation' => 'purple', 'Prête' => 'green', 'Refusée' => 'red'];

$titre = 'Dashboard';
$actif = 'dashboard';
require __DIR__ . '/../partials/back_header.php';
?>
<div class="banner">
    <h2>Bienvenue sur FoodLoop, <?= e($_SESSION['user']['nom']) ?> ! 👋</h2>
    <p>Votre espace de gestion des restaurants et des livraisons.</p>
</div>
<section class="grid">
    <article class="card">
        <h3>Restaurants</h3>
        <div class="stat" data-compteur="<?= (int)$nbRestaurants ?>"><?= (int)$nbRestaurants ?></div>
        <a href="restaurant_liste.php">Gérer les restaurants →</a>
    </article>
    <article class="card">
        <h3>Plats</h3>
        <div class="stat" data-compteur="<?= (int)$nbPlats ?>"><?= (int)$nbPlats ?></div>
        <a href="plat_liste.php">Gérer le menu →</a>
    </article>
    <article class="card">
        <h3>Commandes</h3>
        <div class="stat" data-compteur="<?= (int)$nbCommandes ?>"><?= (int)$nbCommandes ?></div>
        <a href="commande_liste.php">Voir les commandes →</a>
    </article>
    <article class="card">
        <h3>Livraisons</h3>
        <div class="stat" data-compteur="<?= (int)$nbLivraisons ?>"><?= (int)$nbLivraisons ?></div>
        <a href="livraison_liste.php">Gérer les livraisons →</a>
    </article>
</section>

<section class="section">
    <h2>Dernières commandes</h2>
    <?php if (empty($dernieres)): ?>
        <div class="empty-state">Aucune commande pour le moment.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Référence</th><th>Restaurant</th><th>Client</th><th>Montant</th><th>Statut</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dernieres as $c): ?>
                        <tr>
                            <td><a href="commande_detail.php?id=<?= (int)$c['id'] ?>"><?= e(refCommande((int)$c['id'])) ?></a></td>
                            <td><?= e($c['restaurant_nom']) ?></td>
                            <td><?= e($c['client']) ?></td>
                            <td><?= e(prix($c['montant'])) ?></td>
                            <td><?= badge($c['statut']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="section">
    <h2>Commandes par statut</h2>
    <div class="card barres">
        <?php foreach ($couleursStatut as $statut => $couleur): $nb = (int)($parStatut[$statut] ?? 0); ?>
            <div class="barre-ligne">
                <span class="barre-label"><?= e($statut) ?></span>
                <div class="barre-piste"><div class="barre-remplie <?= e($couleur) ?>" style="width: <?= (int)round($nb / $maxStatut * 100) ?>%"></div></div>
                <span class="barre-nb"><?= $nb ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
