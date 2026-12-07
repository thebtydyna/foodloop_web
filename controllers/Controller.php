<?php
require_once __DIR__ . '/../config.php';

// Classe de base : connexion PDO + gestion propre des erreurs SQL
abstract class Controller {
    public ?string $erreur = null;

    protected function db(): PDO {
        return config::getConnexion();
    }

    // Convertit une exception en message clair pour l'utilisateur (le détail technique va dans le journal PHP)
    protected function gererErreur(Throwable $e): void {
        // Base injoignable : on laisse la page d'erreur globale s'en charger (au lieu d'afficher des listes vides)
        if ($e instanceof ConnexionException) {
            throw $e;
        }
        error_log('[FoodLoop] ' . get_class($e) . ' : ' . $e->getMessage());

        $codeSql = ($e instanceof PDOException) ? (int)($e->errorInfo[1] ?? 0) : 0;
        switch ($codeSql) {
            case 1062:
                $this->erreur = (stripos($e->getMessage(), 'email') !== false)
                    ? "Cette adresse email est déjà utilisée."
                    : "Cette valeur existe déjà.";
                break;
            case 1451:
                $this->erreur = "Suppression impossible : cet élément est utilisé par d'autres données.";
                break;
            case 1452:
                $this->erreur = "L'élément lié (restaurant, commande, livreur...) n'existe pas ou n'existe plus.";
                break;
            case 1406:
                $this->erreur = "Une des valeurs saisies est trop longue.";
                break;
            case 1265:
            case 1292:
            case 1366:
                $this->erreur = "Une des valeurs saisies n'est pas valide.";
                break;
            case 1146:
                $this->erreur = "Table introuvable : importez à nouveau database.sql.";
                break;
            case 1054:
                $this->erreur = "Colonne introuvable : la base ne correspond pas à database.sql.";
                break;
            default:
                $this->erreur = "Une erreur est survenue avec la base de données.";
        }
        if (config::DEBUG) {
            $this->erreur .= ' [' . $e->getMessage() . ']';
        }
        // Le message apparaît aussi sur les pages de liste (lecture), pas seulement sur les formulaires
        if (function_exists('flash')) {
            flash($this->erreur, 'error');
        }
    }

    // Statut suivant dans une liste ordonnée (retourne le premier si le statut actuel est inconnu)
    protected function statutSuivant(array $statuts, string $courant): string {
        $position = array_search($courant, $statuts, true);
        if ($position === false) {
            return $statuts[0];
        }
        return $statuts[($position + 1) % count($statuts)];
    }
}
