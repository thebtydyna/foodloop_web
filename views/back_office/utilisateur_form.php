<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$ctrl = new UtilisateurController();
$id = (int)($_GET['id'] ?? 0);
$utilisateur = $id > 0 ? $ctrl->getUtilisateurById($id) : null;

if ($id > 0 && !$utilisateur) {
    flash('Utilisateur introuvable.', 'error');
    redirect('utilisateur_liste.php');
}

// CREATE / UPDATE : le contrôle serveur passe AVANT l'écriture en base
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $mdp = (string)($_POST['mot_de_passe'] ?? '');          // pas de trim sur un mot de passe
    $confirmation = (string)($_POST['confirmation'] ?? '');

    $v = new Validator();
    $v->nom('nom', 'Nom', post('nom'), 2, 80);
    $v->email('email', 'Email', post('email'));
    $v->motDePasse('mot_de_passe', $mdp, $id === 0);        // obligatoire à la création, facultatif à la modification
    if ($mdp !== '' && $confirmation === '') {
        $v->ajouter('confirmation', 'Confirmation est obligatoire.');
    }
    $v->confirmation('confirmation', $confirmation, $mdp);
    $v->choix('role', 'Rôle', post('role'), Utilisateur::ROLES);

    if ($v->valide()) {
        $u = new Utilisateur(post('nom'), post('email'), $mdp, post('role'));
        if ($id > 0) {
            $ok = $ctrl->updateUtilisateur($u, $id);
            $texte = 'Utilisateur modifié !';
        } else {
            $ok = $ctrl->addUtilisateur($u) !== false;
            $texte = 'Utilisateur ajouté !';
        }
        if ($ok) {
            flash($texte);
            redirect('utilisateur_liste.php');
        }
        flash($ctrl->erreur ?? 'Enregistrement impossible.', 'error');
    } else {
        $erreurs = $v->erreurs();
        flash($v->premiere(), 'error');
    }
}

$titre = $id > 0 ? 'Modifier un utilisateur' : 'Ajouter un utilisateur';
$actif = 'utilisateurs';
require __DIR__ . '/../partials/back_header.php';
?>
<section class="card section">
    <h2><?= e($titre) ?></h2>
    <form id="formUtilisateur" class="formulaire" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="mode" value="<?= $id > 0 ? 'modification' : 'ajout' ?>">
        <div class="champ<?= classeChamp($erreurs, 'nom') ?>"><label for="nom">Nom *</label>
            <input type="text" id="nom" name="nom" value="<?= old('nom', $utilisateur['nom'] ?? '') ?>"><?= erreurChamp($erreurs, 'nom') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'email') ?>"><label for="email">Email *</label>
            <input type="text" id="email" name="email" value="<?= old('email', $utilisateur['email'] ?? '') ?>" autocomplete="off"><?= erreurChamp($erreurs, 'email') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'mot_de_passe') ?>"><label for="mot_de_passe">Mot de passe<?= $id > 0 ? ' (laisser vide pour ne pas le changer)' : ' *' ?></label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" value="" autocomplete="new-password"><?= erreurChamp($erreurs, 'mot_de_passe') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'confirmation') ?>"><label for="confirmation">Confirmation du mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" value="" autocomplete="new-password"><?= erreurChamp($erreurs, 'confirmation') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'role') ?>"><label for="role">Rôle *</label>
            <select id="role" name="role">
                <?= options(Utilisateur::ROLES, $_POST['role'] ?? ($utilisateur['role'] ?? 'livreur')) ?>
            </select><?= erreurChamp($erreurs, 'role') ?></div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $id > 0 ? 'Enregistrer' : 'Ajouter' ?></button>
            <a class="btn secondary" href="utilisateur_liste.php">Annuler</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
