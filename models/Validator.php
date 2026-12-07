<?php
// Contrôle de saisie CÔTÉ SERVEUR : le JavaScript peut être contourné, ces règles protègent la base.
class Validator {
    private array $erreurs = [];

    public function erreurs(): array { return $this->erreurs; }
    public function valide(): bool { return count($this->erreurs) === 0; }
    public function premiere(): string { return $this->erreurs ? (string)reset($this->erreurs) : ''; }

    public function ajouter(string $champ, string $message): void {
        if (!isset($this->erreurs[$champ])) {
            $this->erreurs[$champ] = $message;
        }
    }

    public function texte(string $champ, string $label, string $valeur, int $min, int $max, bool $requis = true): void {
        if ($valeur === '') {
            if ($requis) $this->ajouter($champ, $label . ' est obligatoire.');
            return;
        }
        $longueur = mb_strlen($valeur, 'UTF-8');
        if ($longueur < $min) $this->ajouter($champ, $label . ' doit contenir au moins ' . $min . ' caractères.');
        if ($longueur > $max) $this->ajouter($champ, $label . ' ne doit pas dépasser ' . $max . ' caractères.');
    }

    public function nom(string $champ, string $label, string $valeur, int $min, int $max, bool $requis = true): void {
        $this->texte($champ, $label, $valeur, $min, $max, $requis);
        if ($valeur !== '' && !isset($this->erreurs[$champ]) && !preg_match('/^\p{L}[\p{L}\' .-]*$/u', $valeur)) {
            $this->ajouter($champ, $label . ' ne doit contenir que des lettres, espaces, apostrophes, points et tirets.');
        }
    }

    public function email(string $champ, string $label, string $valeur, bool $requis = true): void {
        $this->texte($champ, $label, $valeur, 5, 120, $requis);
        if ($valeur !== '' && !isset($this->erreurs[$champ]) && !filter_var($valeur, FILTER_VALIDATE_EMAIL)) {
            $this->ajouter($champ, 'Veuillez saisir une adresse email valide.');
        }
    }

    public function telephone(string $champ, string $label, string $valeur, bool $requis = true): void {
        $this->texte($champ, $label, $valeur, 8, 20, $requis);
        if ($valeur !== '' && !isset($this->erreurs[$champ])
            && (!preg_match('/^\+?[0-9 ()-]{8,20}$/', $valeur) || strlen(preg_replace('/\D/', '', $valeur)) < 8)) {
            $this->ajouter($champ, $label . ' invalide (8 chiffres minimum ; chiffres, +, espaces, ( ) et - autorisés).');
        }
    }

    // Nombre décimal positif (2 décimales max) ; retourne le float ou null
    public function decimal(string $champ, string $label, string $valeur, float $min, float $max): ?float {
        if ($valeur === '') {
            $this->ajouter($champ, $label . ' est obligatoire.');
            return null;
        }
        $valeur = str_replace(',', '.', $valeur);
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $valeur)) {
            $this->ajouter($champ, $label . ' doit être un nombre positif (2 décimales maximum).');
            return null;
        }
        $nombre = (float)$valeur;
        if ($nombre < $min) $this->ajouter($champ, $label . ' doit être supérieur ou égal à ' . number_format($min, 2, '.', '') . '.');
        if ($nombre > $max) $this->ajouter($champ, $label . ' ne doit pas dépasser ' . number_format($max, 2, '.', '') . '.');
        return $nombre;
    }

    // La valeur doit appartenir à la liste autorisée
    public function choix(string $champ, string $label, string $valeur, array $autorises, bool $requis = true): void {
        if ($valeur === '') {
            if ($requis) $this->ajouter($champ, $label . ' est obligatoire.');
            return;
        }
        if (!in_array($valeur, $autorises, true)) {
            $this->ajouter($champ, $label . ' : choix invalide.');
        }
    }

    // Identifiant (clé étrangère) : entier strictement positif ; retourne l'entier ou 0
    public function identifiant(string $champ, string $label, string $valeur, bool $requis = true): int {
        if ($valeur === '') {
            if ($requis) $this->ajouter($champ, $label . ' est obligatoire.');
            return 0;
        }
        if (!ctype_digit($valeur) || (int)$valeur < 1) {
            $this->ajouter($champ, $label . ' : choix invalide.');
            return 0;
        }
        return (int)$valeur;
    }

    public function motDePasse(string $champ, string $valeur, bool $requis = true): void {
        if ($valeur === '') {
            if ($requis) $this->ajouter($champ, 'Le mot de passe est obligatoire.');
            return;
        }
        if (strlen($valeur) < 8) {
            $this->ajouter($champ, 'Le mot de passe doit contenir au moins 8 caractères.');
        } elseif (strlen($valeur) > 60) {
            $this->ajouter($champ, 'Le mot de passe ne doit pas dépasser 60 caractères.');
        } elseif (!preg_match('/[A-Z]/', $valeur) || !preg_match('/[a-z]/', $valeur) || !preg_match('/[0-9]/', $valeur)) {
            $this->ajouter($champ, 'Le mot de passe doit contenir une majuscule, une minuscule et un chiffre.');
        }
    }

    public function confirmation(string $champ, string $valeur, string $original): void {
        if ($original !== '' && $valeur !== $original) {
            $this->ajouter($champ, 'La confirmation ne correspond pas au mot de passe.');
        }
    }
}
