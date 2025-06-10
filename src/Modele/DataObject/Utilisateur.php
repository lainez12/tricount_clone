<?php

namespace App\VeryBadSplit\Modele\DataObject;
use App\VeryBadSplit\Modele\Attributes\ManyToMany;
use App\VeryBadSplit\Modele\Attributes\OneToMany;
use JsonSerializable;
use App\VeryBadSplit\Modele\Attributes\Table;
use App\VeryBadSplit\Modele\Attributes\Column;
use App\VeryBadSplit\Modele\Attributes\Id;
use App\VeryBadSplit\Modele\Mapper\MapperDepense;
use App\VeryBadSplit\Modele\Mapper\MapperEvenement;

#[Table(name: "Utilisateurs")]
class Utilisateur extends DataObject implements JsonSerializable
{
    #[Id]
    #[Column(name: "idUtilisateur", required: true, nullable: false, id: true)]
    private ?int $id = null;

    #[Column(name: "loginUtilisateur", required: true, nullable: false)]
    private ?string $login;

    #[Column(name: "emailUtilisateur", required: true, nullable: false)]
    private ?string $email;

    #[Column(name: "mdpHacheUtilisateur", required: true, nullable: false)]
    private ?string $mdpHache;

    #[Column(name: "nomUtilisateur", required: true, nullable: false)]
    private ?string $nom;

    #[Column(name: "prenomUtilisateur", required: true, nullable: false)]
    private ?string $prenom;

    #[Column(name: "codeSecret", required: true, nullable: true)]
    private ?string $codeSecret;

    #[Column(name: "tokenReinitialisationMdp", required: true, nullable: true)]
    private ?string $tokenReinitialisationMdp = null;

    #[OneToMany(
        targetEntity: Evenement::class,
        targetMapper: MapperEvenement::class,
        joinColumns: 'Utilisateurs.idUtilisateur = Evenements.idProprietaire',
        joinTable: 'Evenements',
        idJoin: 'idProprietaire',
    )]
    private ?array $evenementsProprietaire;

    #[ManyToMany(
        targetEntity: Evenement::class,
        targetMapper: MapperEvenement::class,
        joinTable: 'MembreEvenement',
        joinColumns: 'Utilisateurs.idUtilisateur = MembreEvenement.idUtilisateur',
        joinId: 'idEvenement',
        inversedTable: 'Evenements',
        inverseJoinColumns: 'MembreEvenement.idEvenement = Evenements.idEvenement',
        inversedId: 'idEvenement'
    )]
    private ?array $evenementsMembre;

    #[OneToMany(
        targetEntity: Depense::class,
        targetMapper: MapperDepense::class,
        joinColumns: 'Utilisateurs.idUtilisateur = Depenses.idPayeur',
        joinTable: 'Depenses',
        idJoin: 'idPayeur',
    )]
    private ?array $depensePayeur;

    #[ManyToMany(
        targetEntity: Depense::class,
        targetMapper: MapperDepense::class,
        joinTable: 'ParticipantDepense',
        joinColumns: 'Utilisateurs.idUtilisateur = ParticipantDepense.idUtilisateur',
        joinId: 'idDepense',
        inversedTable: 'Depenses',
        inverseJoinColumns: 'Depenses.idDepense = ParticipantDepense.idDepense',
        inversedId: 'idDepense'
    )]
    private ?array $depenseParticipant;

    public function __construct(
        ?string $login = null,
        ?string $email = null,
        ?string $mdpHache = null,
        ?string $nom = null,
        ?string $prenom = null,
        ?string $codeSecret = null,
        // --- Le type est maintenant ?\DateTime pour le constructeur ---
        ?string $tokenReinitialisationMdp = null,
        // ---------------------------------------------------
        ?array $evenementsProprietaire = null,
        ?array $evenementsMembre = null,
        ?array $depensePayeur = null,
        ?array $depenseParticipant = null
    ) {
        $this->login = $login;
        $this->email = $email;
        $this->mdpHache = $mdpHache;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->codeSecret = $codeSecret;
        // --- Initialisation des nouveaux champs ---
        $this->tokenReinitialisationMdp = $tokenReinitialisationMdp;
        // ----------------------------------------
        $this->evenementsProprietaire = $evenementsProprietaire;
        $this->evenementsMembre = $evenementsMembre;
        $this->depensePayeur = $depensePayeur;
        $this->depenseParticipant = $depenseParticipant;
    }


    public function getId() : ?int
    {
        return $this->id;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setLogin(?string $login) : void
    {
        $this->login = $login;
    }

    public function setNom(?string $nom): void
    {
        $this->nom = $nom;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): void
    {
        $this->prenom = $prenom;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getMdpHache(): ?string
    {
        return $this->mdpHache;
    }

    public function setMdpHache(?string $mdpHache): void
    {
        $this->mdpHache = $mdpHache;
    }

    public function getCodeSecret(): ?string
    {
        return $this->codeSecret;
    }

    public function setCodeSecret(?string $codeSecret): void
    {
        $this->codeSecret = $codeSecret;
    }

    // --- Nouveaux getters et setters pour la réinitialisation de mot de passe ---
    public function getTokenReinitialisationMdp(): ?string
    {
        return $this->tokenReinitialisationMdp;
    }

    public function setTokenReinitialisationMdp(?string $tokenReinitialisationMdp): void
    {
        $this->tokenReinitialisationMdp = $tokenReinitialisationMdp;
    }


    public function jsonSerialize(): array
    {
        return [
            'login' => $this->login,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'email' => $this->email,
        ];
    }

    function setId(?int $id): void
    {
        $this->id = $id;
    }
}