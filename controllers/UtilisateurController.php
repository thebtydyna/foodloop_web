<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Utilisateur.php';

class UtilisateurController extends Controller {

    // CREATE : le mot de passe est haché avant l'enregistrement
    public function addUtilisateur(Utilisateur $u) {
        $sql = "INSERT INTO utilisateur (nom, email, mot_de_passe, role)
                VALUES (:nom, :email, :mot_de_passe, :role)";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'nom' => $u->getNom(),
                'email' => strtolower($u->getEmail()),
                'mot_de_passe' => password_hash($u->getMotDePasse(), PASSWORD_DEFAULT),
                'role' => $u->getRole()
            ]);
            return (int)$this->db()->lastInsertId();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // READ : tous les utilisateurs (sans les mots de passe)
    public function getAllUtilisateurs(): array {
        try {
            return $this->db()->query("SELECT id, nom, email, role, created_at FROM utilisateur ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // READ : un utilisateur par son identifiant
    public function getUtilisateurById(int $id) {
        try {
            $query = $this->db()->prepare("SELECT id, nom, email, role, created_at FROM utilisateur WHERE id = :id");
            $query->execute(['id' => $id]);
            $ligne = $query->fetch(PDO::FETCH_ASSOC);
            return $ligne ?: null;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return null;
        }
    }

    // UPDATE : si le mot de passe est vide, l'ancien est conservé
    public function updateUtilisateur(Utilisateur $u, int $id): bool {
        if ($u->getRole() !== 'admin' && $this->estDernierAdmin($id)) {
            $this->erreur = "Impossible de retirer le rôle administrateur au dernier administrateur.";
            return false;
        }
        try {
            if ($u->getMotDePasse() !== '') {
                $sql = "UPDATE utilisateur SET nom = :nom, email = :email, role = :role,
                        mot_de_passe = :mot_de_passe WHERE id = :id";
                $params = [
                    'nom' => $u->getNom(),
                    'email' => strtolower($u->getEmail()),
                    'role' => $u->getRole(),
                    'mot_de_passe' => password_hash($u->getMotDePasse(), PASSWORD_DEFAULT),
                    'id' => $id
                ];
            } else {
                $sql = "UPDATE utilisateur SET nom = :nom, email = :email, role = :role WHERE id = :id";
                $params = [
                    'nom' => $u->getNom(),
                    'email' => strtolower($u->getEmail()),
                    'role' => $u->getRole(),
                    'id' => $id
                ];
            }
            $query = $this->db()->prepare($sql);
            $query->execute($params);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // Vrai si cet utilisateur est le seul administrateur restant
    public function estDernierAdmin(int $id): bool {
        try {
            $q = $this->db()->prepare("SELECT COUNT(*) FROM utilisateur WHERE role = 'admin' AND id <> :id");
            $q->execute(['id' => $id]);
            $autres = (int)$q->fetchColumn();
            $q = $this->db()->prepare("SELECT role FROM utilisateur WHERE id = :id");
            $q->execute(['id' => $id]);
            return $q->fetchColumn() === 'admin' && $autres === 0;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // DELETE (les livraisons du livreur passent à "non assigné")
    public function deleteUtilisateur(int $id): bool {
        if ($this->estDernierAdmin($id)) {
            $this->erreur = "Impossible de supprimer le dernier administrateur.";
            return false;
        }
        try {
            $query = $this->db()->prepare("DELETE FROM utilisateur WHERE id = :id");
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // Authentification : retourne l'utilisateur si email + mot de passe sont corrects.
    // Retourne null si les identifiants sont faux ; en cas de problème technique, $this->erreur est renseigné.
    public function authentifier(string $email, string $motDePasse) {
        $this->erreur = null;
        $email = strtolower(trim($email));
        try {
            $query = $this->db()->prepare("SELECT * FROM utilisateur WHERE LOWER(email) = :email LIMIT 1");
            $query->execute(['email' => $email]);
            $ligne = $query->fetch(PDO::FETCH_ASSOC);
            if (!$ligne || !$this->verifierMotDePasse($motDePasse, (string)$ligne['mot_de_passe'], (int)$ligne['id'])) {
                return null;
            }
            unset($ligne['mot_de_passe']);
            return $ligne;
        } catch (Throwable $e) {
            $this->gererErreur($e);
            return null;
        }
    }

    // Vérifie le mot de passe. Accepte aussi les anciens formats (texte clair, MD5, SHA1) saisis à la main
    // dans phpMyAdmin : en cas de succès, le mot de passe est immédiatement re-haché de façon sécurisée.
    private function verifierMotDePasse(string $saisi, string $stocke, int $id): bool {
        $stocke = trim($stocke); // espaces parasites collés lors d'un copier-coller dans phpMyAdmin
        if ($stocke === '' || $saisi === '') {
            return false;
        }
        $info = password_get_info($stocke);
        if (!empty($info['algo'])) {
            if (!password_verify($saisi, $stocke)) {
                return false;
            }
            if (password_needs_rehash($stocke, PASSWORD_DEFAULT)) {
                $this->enregistrerHash($id, $saisi);
            }
            return true;
        }
        $minuscule = strtolower($stocke);
        $ancien = hash_equals($stocke, $saisi)
            || hash_equals($minuscule, md5($saisi))
            || hash_equals($minuscule, sha1($saisi));
        if ($ancien) {
            $this->enregistrerHash($id, $saisi);
        }
        return $ancien;
    }

    private function enregistrerHash(int $id, string $motDePasse): void {
        try {
            $query = $this->db()->prepare("UPDATE utilisateur SET mot_de_passe = :mdp WHERE id = :id");
            $query->execute(['mdp' => password_hash($motDePasse, PASSWORD_DEFAULT), 'id' => $id]);
        } catch (Exception $e) {
            error_log('[FoodLoop] Mise à jour du hash impossible : ' . $e->getMessage());
        }
    }

    // Crée ou répare un compte administrateur (utilisé par diagnostic.php)
    public function reinitialiserAdmin(string $email, string $motDePasse, string $nom = 'Administrateur'): bool {
        $email = strtolower(trim($email));
        try {
            $query = $this->db()->prepare("SELECT id FROM utilisateur WHERE LOWER(email) = :email LIMIT 1");
            $query->execute(['email' => $email]);
            $id = $query->fetchColumn();
            $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
            if ($id) {
                $q = $this->db()->prepare("UPDATE utilisateur SET mot_de_passe = :mdp, role = 'admin' WHERE id = :id");
                $q->execute(['mdp' => $hash, 'id' => $id]);
            } else {
                $q = $this->db()->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES (:nom, :email, :mdp, 'admin')");
                $q->execute(['nom' => $nom, 'email' => $email, 'mdp' => $hash]);
            }
            return true;
        } catch (Throwable $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // Liste des livreurs (pour les listes déroulantes)
    public function getLivreurs(): array {
        try {
            return $this->db()->query("SELECT id, nom FROM utilisateur WHERE role = 'livreur' ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // JOINTURE : utilisateurs avec leur nombre de livraisons
    public function getAllUtilisateursWithNbLivraisons(): array {
        $sql = "SELECT u.id, u.nom, u.email, u.role, u.created_at, COUNT(l.id) AS nb_livraisons
                FROM utilisateur u
                LEFT JOIN livraison l ON l.livreur_id = u.id
                GROUP BY u.id
                ORDER BY u.nom";
        try {
            return $this->db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }
}
