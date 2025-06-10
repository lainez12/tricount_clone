<?php

namespace App\VeryBadSplit\Modele\DataObject;


use App\VeryBadSplit\Modele\Attributes\Column;
use App\VeryBadSplit\Modele\Attributes\Id;
use App\VeryBadSplit\Modele\Attributes\ManyToMany;
use App\VeryBadSplit\Modele\Attributes\ManyToOne;
use App\VeryBadSplit\Modele\Attributes\OneToMany;
use App\VeryBadSplit\Modele\Attributes\Table;
use App\VeryBadSplit\Modele\Mapper\MapperDepense;
use App\VeryBadSplit\Modele\Mapper\MapperUtilisateur;
use DateTime;
use JsonSerializable;

#[Table(name: "Evenements")]
class Evenement extends DataObject implements JsonSerializable
{
    #[Id]
    #[Column(name: "idEvenement", required: false, nullable: false, id: true)]
    private ?int $id;

    #[Column(name: "codeSecretEvenement", required: true, nullable: false)]
    private ?string $codeSecret;
    #[Column(name: "titreEvenement",required: true)]
    private ?string $titre;

    #[Column(name: "dateEvenement", required: true, nullable: false)]
    private DateTime $date;

    #[ManyToOne(
        targetEntity: Utilisateur::class,
        targetMapper: MapperUtilisateur::class,
        name: "idProprietaire",
        joinColumns: 'Evenements.idProprietaire = Utilisateurs.idUtilisateur',
        joinTable: 'Utilisateurs',
        nullable: false,
        required: true,
    )]
    private ?Utilisateur $proprietaire;

    #[ManyToMany(
        targetEntity: Utilisateur::class,
        targetMapper: MapperUtilisateur::class,
        joinTable: 'MembreEvenement',
        joinColumns: 'Evenements.idEvenement = MembreEvenement.idEvenement',
        joinId: 'idUtilisateur',
        inversedTable: 'Utilisateurs',
        inverseJoinColumns: 'MembreEvenement.idUtilisateur = Utilisateurs.idUtilisateur',
        inversedId: 'idUtilisateur'
    )]
    private ?array $membres = [];

    #[OneToMany(
        targetEntity: Depense::class,
        targetMapper: MapperDepense::class,
        joinColumns: "Evenements.idEvenement = Depenses.idEvenement",
        joinTable: 'Depenses',
        idJoin: 'idEvenement'
    )]
    private array $depenses = [];

    public function __construct(
        ?string $codeSecret = null,
        ?string $titre = null,
        ?DateTime $date = null,
        ?Utilisateur $proprietaire = null
    ) {
        $this->id = null;
        $this->codeSecret = $codeSecret;
        $this->titre = $titre;
        $this->date = $date ?? new DateTime();
        $this->proprietaire = $proprietaire;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodeSecret(): ?string
    {
        return $this->codeSecret;
    }

    public function setCodeSecret(?string $codeSecret): void
    {
        $this->codeSecret = $codeSecret;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): void
    {
        $this->titre = $titre;
    }

    public function getDate(): DateTime  // Au lieu de DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(DateTime $date): void
    {
        $this->date = $date;
    }

    public function getProprietaire(): Utilisateur
    {
        return $this->proprietaire;
    }

    public function setProprietaire(Utilisateur $proprietaire): void
    {
        $this->proprietaire = $proprietaire;
    }

    /**
     * @return Utilisateur[]|null
     */
    public function getMembres(): ?array
    {
        return $this->membres;
    }

    /**
     * @param Utilisateur[]|null $membres
     */
    public function setMembres(?array $membres): void
    {
        $this->membres = $membres;
    }

    /**
     * @return Depense[]|null
     */
    public function getDepenses(): ?array
    {
        return $this->depenses;
    }

    public function estProprietaire($login): bool {
        return $this->proprietaire->getLogin() === $login;
    }

    public function estMembre($login): bool {
        foreach ($this->membres as $membre) {
            if ($membre->getLogin() === $login) {
                return true;
            }
        }
        return false;
    }

    public function getNombreDeMembres() {
        return count($this->membres);
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'codeSecret' => $this->codeSecret,
            'titre' => $this->titre,
            'date' => $this->date->format('Y-m-d H:i:s'),
            'proprietaire' => $this->proprietaire,
            'membres' => array_map(fn($membre) => $membre->jsonSerialize(), $this->membres),
            'depenses' => array_map(fn($depense) => $depense->jsonSerialize(), $this->depenses),
        ];
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function ajouterMembre(Utilisateur $utilisateur): void
    {
        if (!in_array($utilisateur, $this->membres, true)) {
            $this->membres[] = $utilisateur;
        }
    }

    public function ajouterDepense(Depense $depense): void
    {
        if (!in_array($depense, $this->depenses, true)) {
            $this->depenses[] = $depense;
        }
    }


}