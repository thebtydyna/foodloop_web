<?php
require_once __DIR__ . '/../partials/helpers.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

if (!empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin') {
    redirect('dashboard.php');
}

const MAX_TENTATIVES = 5;   // essais ratés autorisés
const DUREE_BLOCAGE = 60;   // secondes de blocage ensuite

// Authentification (le contrôle de saisie est fait par js/script.js ET ici, côté serveur)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $email = post('email');
    $motDePasse = (string)($_POST['password'] ?? '');
    $attente = (int)($_SESSION['blocage_jusqua'] ?? 0) - time();

    if ($attente > 0) {
        flash('Trop de tentatives. Réessayez dans ' . $attente . ' seconde(s).', 'error');
    } elseif ($email === '' || $motDePasse === '') {
        flash('Veuillez saisir votre email et votre mot de passe.', 'error');
    } else {
        $ctrl = new UtilisateurController();
        $user = $ctrl->authentifier($email, $motDePasse);
        if ($user && $user['role'] === 'admin') {
            session_regenerate_id(true);
            unset($_SESSION['tentatives'], $_SESSION['blocage_jusqua']);
            $_SESSION['user'] = $user;
            $_SESSION['activite'] = time();
            redirect('dashboard.php');
        }
        if ($ctrl->erreur !== null) {
            // Problème technique (base, table...) : on ne le fait pas passer pour un mauvais mot de passe
            flash($ctrl->erreur, 'error');
        } else {
            $_SESSION['tentatives'] = (int)($_SESSION['tentatives'] ?? 0) + 1;
            if ($_SESSION['tentatives'] >= MAX_TENTATIVES) {
                $_SESSION['blocage_jusqua'] = time() + DUREE_BLOCAGE;
                $_SESSION['tentatives'] = 0;
                flash('Trop de tentatives. Réessayez dans ' . DUREE_BLOCAGE . ' secondes.', 'error');
            } else {
                flash($user ? 'Accès réservé aux administrateurs.' : 'Email ou mot de passe incorrect.', 'error');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion | FoodLoop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <script defer src="../js/script.js"></script>
</head>

<body class="page-login">
    <span class="bulle b1"></span><span class="bulle b2"></span><span class="bulle b3"></span><span class="bulle b4"></span>
    <main class="login-page">
        <section class="login-card">
            <div class="logo">🍽 FoodLoop</div>
            <h1>Espace administrateur</h1>
            <p>Connectez-vous pour gérer restaurants, commandes et livraisons.</p>
            <?php afficherFlash(); ?>
            <form id="formLogin" class="formulaire" method="post">
                <?= csrfField() ?>
                <div class="champ"><label for="email">Email</label>
                    <input type="text" id="email" name="email" value="<?= old('email') ?>" autocomplete="username"></div>
                <div class="champ"><label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" value="" autocomplete="current-password"></div>
                <button class="btn" type="submit">Se connecter</button>
                <a class="btn secondary" href="../front_office/index.php">Retour au site</a>
            </form>
        </section>
    </main>
</body>

</html>
