<?php
// Fonctions utilitaires partagées par toutes les vues
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../models/Validator.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Les erreurs PHP ne sont affichées brutes qu'en mode DEBUG ; sinon elles vont dans le journal
error_reporting(E_ALL);
ini_set('display_errors', config::DEBUG ? '1' : '0');

// Tampon de sortie : permet de remplacer une page à moitié affichée par une page d'erreur propre
if (ob_get_level() === 0) {
    ob_start();
}

/* ---------- Gestion globale des erreurs ---------- */

// URL du dossier views/ (calculée depuis la page en cours, quel que soit le dossier d'installation)
function baseVues(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $pos = strpos($script, '/views/');
    return $pos !== false ? substr($script, 0, $pos) . '/views' : rtrim(dirname($script), '/') . '/views';
}

// Affiche une page d'erreur stylée puis arrête le script
function pageErreur(int $code, string $titre, string $message, ?string $detail = null): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($code);
    }
    $vues = e(baseVues());
    $diag = e(dirname(baseVues())) . '/diagnostic.php';
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($titre) . ' | FoodLoop</title>'
        . '<link rel="stylesheet" href="' . $vues . '/css/style.css"></head>'
        . '<body class="page-erreur"><main class="erreur-page"><div class="erreur-carte">'
        . '<div class="erreur-code">' . (int)$code . '</div>'
        . '<h1>' . e($titre) . '</h1><p>' . e($message) . '</p>';
    if ($detail !== null && config::DEBUG) {
        echo '<pre class="erreur-detail">' . e($detail) . '</pre>';
    }
    echo '<div class="form-actions"><a class="btn" href="' . $vues . '/front_office/index.php">Retour à l\'accueil</a>';
    if (config::DEBUG) {
        echo '<a class="btn secondary" href="' . $diag . '">Diagnostic</a>';
    }
    echo '</div></div></main></body></html>';
    exit;
}

set_exception_handler(function ($e) {
    error_log('[FoodLoop] ' . get_class($e) . ' : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
    if ($e instanceof ConnexionException) {
        pageErreur(503, 'Base de données inaccessible', $e->getMessage(), 'Ouvrez diagnostic.php pour identifier le problème.');
    }
    pageErreur(500, 'Oups, une erreur est survenue',
        "Veuillez réessayer. Si le problème continue, contactez l'administrateur.",
        $e->getMessage() . ' — ' . basename($e->getFile()) . ':' . $e->getLine());
});

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log('[FoodLoop] Erreur fatale : ' . $err['message']);
        pageErreur(500, 'Oups, une erreur est survenue',
            "Veuillez réessayer. Si le problème continue, contactez l'administrateur.",
            $err['message'] . ' — ' . basename($err['file']) . ':' . $err['line']);
    }
});

/* ---------- Utilitaires de base ---------- */

// Échappe une valeur avant de l'afficher (protection XSS)
function e($valeur): string {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

// Valeur POST nettoyée
function post(string $cle): string {
    $valeur = $_POST[$cle] ?? '';
    return is_array($valeur) ? '' : trim((string)$valeur);
}

// Valeur à remettre dans un champ : valeur postée sinon valeur par défaut
function old(string $cle, $defaut = ''): string {
    $valeur = $_POST[$cle] ?? $defaut;
    return e(is_array($valeur) ? '' : $valeur);
}

// Chaîne vide -> null (colonnes facultatives)
function ouNull(string $valeur): ?string {
    return $valeur !== '' ? $valeur : null;
}

/* ---------- Erreurs de champ (validation serveur) ---------- */
function classeChamp(array $erreurs, string $nom): string {
    return isset($erreurs[$nom]) ? ' invalide' : '';
}

function erreurChamp(array $erreurs, string $nom): string {
    return isset($erreurs[$nom]) ? '<span class="erreur">' . e($erreurs[$nom]) . '</span>' : '';
}

/* ---------- Messages flash ---------- */
function flash(string $texte, string $type = 'success'): void {
    $_SESSION['flash'] = ['texte' => $texte, 'type' => $type];
}

function afficherFlash(): void {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if ($f) {
        $icone = $f['type'] === 'success' ? '✔' : '⚠';
        echo '<div id="message" class="alert ' . e($f['type']) . '" role="alert"><span class="alert-icone">' . $icone . '</span>' . e($f['texte']) . '</div>';
    } else {
        echo '<div id="message" class="alert hidden" role="alert"></div>';
    }
}

/* ---------- Protection CSRF ---------- */
function csrfField(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

// Jeton invalide (session expirée, onglet ancien...) : on revient sur la page avec un message clair
function verifierCsrf(): void {
    $envoye = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !is_string($envoye) || !hash_equals($_SESSION['csrf'], $envoye)) {
        flash('Votre session a expiré ou le formulaire est invalide. Veuillez réessayer.', 'error');
        $page = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $requete = $_SERVER['QUERY_STRING'] ?? '';
        redirect($page . ($requete !== '' ? '?' . $requete : ''));
    }
}

/* ---------- Authentification ---------- */
const DUREE_SESSION = 7200; // inactivité maximale : 2 heures

function exigerAdmin(): void {
    if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
        redirect('login.php');
    }
    if (time() - (int)($_SESSION['activite'] ?? time()) > DUREE_SESSION) {
        unset($_SESSION['user'], $_SESSION['activite']);
        flash('Session expirée : reconnectez-vous.', 'error');
        redirect('login.php');
    }
    $_SESSION['activite'] = time();
}

/* ---------- Affichage ---------- */
function refCommande(int $id): string {
    return 'CMD-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

function refLivraison(int $id): string {
    return 'LIV-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

function prix($montant): string {
    return number_format((float)$montant, 2, '.', ' ') . ' DT';
}

// Date lisible (retourne un tiret si la date est absente ou invalide)
function dateFr($date): string {
    $t = $date ? strtotime((string)$date) : false;
    return $t ? date('d/m/Y H:i', $t) : '—';
}

// Pastille colorée selon le statut
function badge(string $statut): string {
    $couleurs = [
        'En attente' => 'orange', 'Confirmée' => 'blue', 'En préparation' => 'purple', 'Prête' => 'green', 'Refusée' => 'red',
        'À assigner' => 'orange', 'En cours' => 'blue', 'Livrée' => 'green', 'Annulée' => 'red',
        'Disponible' => 'green', 'Indisponible' => 'gray',
        'admin' => 'purple', 'livreur' => 'blue',
    ];
    return '<span class="badge ' . ($couleurs[$statut] ?? '') . '">' . e($statut) . '</span>';
}

// Frise d'avancement (suivi de commande / livraison)
function stepper(array $etapes, string $courant): string {
    $position = array_search($courant, $etapes, true);
    if ($position === false) {
        return '<div class="alert error"><span class="alert-icone">⚠</span>' . e($courant) . '</div>';
    }
    $html = '<ol class="suivi-etapes">';
    foreach ($etapes as $i => $etape) {
        $classe = $i < $position ? 'fait' : ($i === $position ? 'actuel' : '');
        $html .= '<li class="' . $classe . '"><span class="point">' . ($i < $position ? '✔' : ($i + 1)) . '</span><span>' . e($etape) . '</span></li>';
    }
    return $html . '</ol>';
}

// <option> à partir d'une liste de valeurs simples
function options(array $valeurs, $courant = ''): string {
    $html = '';
    foreach ($valeurs as $v) {
        $selected = ((string)$v === (string)$courant) ? ' selected' : '';
        $html .= '<option value="' . e($v) . '"' . $selected . '>' . e($v) . '</option>';
    }
    return $html;
}

// <option> à partir de lignes SQL (valeur = id, libellé calculé par $libelle)
function optionsLignes(array $lignes, callable $libelle, $courant = ''): string {
    $html = '';
    foreach ($lignes as $l) {
        $selected = ((string)$l['id'] === (string)$courant) ? ' selected' : '';
        $html .= '<option value="' . e($l['id']) . '"' . $selected . '>' . e($libelle($l)) . '</option>';
    }
    return $html;
}
