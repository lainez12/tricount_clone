<?php

namespace App\VeryBadSplit\Modele\DataObject;

use App\VeryBadSplit\Modele\Attributes\Column;
use App\VeryBadSplit\Modele\Attributes\Id;
use App\VeryBadSplit\Modele\Attributes\ManyToMany;
use App\VeryBadSplit\Modele\Attributes\ManyToOne;
use App\VeryBadSplit\Modele\Attributes\Table;
use App\VeryBadSplit\Modele\Mapper\MapperEvenement;
use App\VeryBadSplit\Modele\Mapper\MapperUtilisateur;
use DateTime;
use JsonSerializable;


#[Table(name: "Depenses")]
class Depense extends DataObject implements JsonSerializable
{
    #[Id]
    #[Column(name: "idDepense", required: true, nullable: false, id: true)]
    private ?int $id;

    #[Column(name: "titreDepense", required: true, nullable: false)]
    private ?string $titre;

    #[Column(name: "montantDepense", required: true, nullable: false)]
    private ?float $montant;

    #[Column(name: "dateDepense", required: true)]
    private DateTime $date;

    #[Column(name: "locationXY", required: true, nullable: true)]
    private ?string $locationXY = null;

    #[ManyToOne(
        targetEntity: Utilisateur::class,
        targetMapper: MapperUtilisateur::class,
        name: "idPayeur",
        joinColumns: 'Depenses.idPayeur = Utilisateurs.idUtilisateur',
        joinTable: 'Utilisateurs',
        nullable: false,
        required: true
    )]
    private ?Utilisateur $payeur;
    #[ManyToOne(
        targetEntity: Evenement::class,
        targetMapper: MapperEvenement::class,
        name: "idEvenement",
        joinColumns: 'Depenses.idEvenement = Evenements.idEvenement',
        joinTable: 'Evenements',
        nullable: false,
        required: true
    )]
    private ?Evenement $evenement;
    #[ManyToMany(
        targetEntity: Utilisateur::class,
        targetMapper: MapperUtilisateur::class,
        joinTable: 'ParticipantDepense',
        joinColumns: 'Depenses.idDepense = ParticipantDepense.idDepense',
        joinId: 'idUtilisateur',
        inversedTable: 'Utilisateurs',
        inverseJoinColumns: 'ParticipantDepense.idUtilisateur = Utilisateurs.idUtilisateur',
        inversedId: 'idUtilisateur'
    )]
    private ?array $participants;

    public function __construct(
        ?int $id = null,
        ?float $montant = 0.0,
        ?string $titre = '',
        ?DateTime $date = null,
        ?Utilisateur $payeur = null,
        ?Evenement $evenement = null,
        ?array $participants = null,
        ?string $locationXY = null
    ) {
        $this->id = $id;
        $this->montant = $montant;
        $this->titre = $titre;
        $this->date = $date ?? new DateTime();
        $this->payeur = $payeur;
        $this->evenement = $evenement;
        $this->participants = $participants ?? [];
        $this->locationXY = $locationXY;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string|null
     */
    public function getLocationXY(): ?string
    {
        return $this->locationXY;
    }

    /**
     * @param string|null $locationXY
     */
    public function setLocationXY(?string $locationXY): void
    {
        $this->locationXY = $locationXY;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): void
    {
        $this->titre = $titre;
    }

    public function getDate(): ?DateTime
    {
        return $this->date;
    }

    public function setDate(?DateTime $date): void
    {
        $this->date = $date;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): void
    {
        $this->montant = $montant;
    }

    public function getPayeur(): ?Utilisateur
    {
        return $this->payeur;
    }

    public function setPayeur(Utilisateur $payeur): void
    {
        $this->payeur = $payeur;
    }

    public function getEvenement(): ?Evenement
    {
        return $this->evenement;
    }

    public function setEvenement(Evenement $evenement): void
    {
        $this->evenement = $evenement;
    }

    /**
     * @return Utilisateur[]|null
     */
    public function getParticipants(): ?array
    {
        return $this->participants;
    }

    /**
     * @param Utilisateur[]|null $participants
     */
    public function setParticipants(?array $participants): void
    {
        $this->participants = $participants;
    }

    public function ajouterParticipant(Utilisateur $utilisateur): void
    {
        if (!in_array($utilisateur, $this->participants, true)) {
            $this->participants[] = $utilisateur;
        }
    }

    public function estPayeur($login): bool
    {
        return $this->payeur->getLogin() === $login;
    }

    public function estParticipant($login): bool {
        foreach ($this->participants as $participant) {
            if ($participant->getLogin() === $login) {
                return true;
            }
        }
        return false;
    }

    public function jsonSerialize(): array
    {
        $arrayJSONparticipats = [];
        if ($this->participants !== null) {
            foreach ($this->participants as $participant) {
                $arrayJSONparticipats[] = $participant->jsonSerialize();
            }
        }
        return [
            'id' => $this->id,
            'titre' => $this->titre,
            'date' => $this->date?->format('Y-m-d H:i:s'),
            'montant' => $this->montant,
            'locationXY' => $this->locationXY,
            'payeur' => $this->payeur?->jsonSerialize(),
            'evenement' => $this->evenement?->jsonSerialize(),
            'participants' => $arrayJSONparticipats,
        ];
    }

    function setId(int $id): void
    {
        $this->id = $id;
    }
}