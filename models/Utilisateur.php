<?php
class Utilisateur {
    public const ROLES = ['admin', 'livreur'];

    private ?int $id = null;
    private string $nom;
    private string $email;
    private string $motDePasse; // mot de passe en clair : haché par le contrôleur avant l'enregistrement
    private string $role;

    public function __construct(string $nom, string $email, string $motDePasse, string $role = 'livreur') {
        $this->nom = $nom;
        $this->email = $email;
        $this->motDePasse = $motDePasse;
        $this->role = $role;
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getEmail(): string { return $this->email; }
    public function getMotDePasse(): string { return $this->motDePasse; }
    public function getRole(): string { return $this->role; }

    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setMotDePasse(string $motDePasse): void { $this->motDePasse = $motDePasse; }
    public function setRole(string $role): void { $this->role = $role; }
}
