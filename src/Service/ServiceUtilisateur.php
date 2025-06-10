<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\EmailAPI;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Lib\MotDePasse;
use App\VeryBadSplit\Lib\TypeMessageFlash;
use App\VeryBadSplit\Modele\DataObject\DataObject;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ServiceUtilisateur implements ServiceUtilisateurInterface
{
    public function __construct(
        private EvenementRepositoryInterface $evenementRepository,
        private UtilisateurRepositoryInterface $utilisateurRepository,
        private DepenseRepositoryInterface $depenseRepository,
        #[Autowire('@url_generator')] private UrlGenerator $urlGenerator
    ){}

    public function recupererParLogin(string $login, bool $eleveException = false): ?DataObject
    {
        $u = $this->utilisateurRepository->recupererUnParAttribut('loginUtilisateur', $login);
        if (empty($u)) {
            if ($eleveException) {
                throw new ServiceException("Compte n'existe pas", 404, TypeMessageFlash::DANGER->value);
            }
            return null;
        }
        return $u;
    }

    public function recupererParEmail(string $email): Utilisateur
    {
        /** @var Utilisateur $utiliseur*/
        $utiliseur = $this->utilisateurRepository->recupererUnParAttribut('emailUtilisateur', $email);
        if (empty($utiliseur)) {
            throw new ServiceException("Email n'existe pas", 404, TypeMessageFlash::DANGER->value);
        }
        return $utiliseur;
    }

    public function verifierIdentifiantUtilisateur($login, $password) : array
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererUnParAttribut('loginUtilisateur', $login);

        if ($utilisateur === null) {
            throw new ServiceException("Login inconnu", 401, TypeMessageFlash::DANGER->value);
        }
        if($utilisateur->getCodeSecret() !== null) {
            throw new ServiceException("Compte non activé. Veuillez vérifier votre email pour le code de vérification.", 401, TypeMessageFlash::WARNING->value);
        }

        if (empty($utilisateur)) {
            throw new ServiceException("Login ou mot de passe incorrect.", 401, TypeMessageFlash::DANGER->value);
        }

        if (MotDePasse::verifier($password, $utilisateur->getMdpHache())) {
            return ['id' => $utilisateur->getId(), 'login' => $utilisateur->getLogin()];
        }
        else {
            throw new ServiceException("Mot de passe incorrect", 401, TypeMessageFlash::DANGER->value);
        }
    }

    public function hacherMotDePasse(string $mdp): string
    {
        return MotDePasse::hacher($mdp);
    }

    public function recupererTous(): array
    {
        return $this->utilisateurRepository->recupererTous();
    }

    public function recupererParId(int $id): ?DataObject
    {
        $utilisateur =  $this->utilisateurRepository->recupererParId($id);
        if (!$utilisateur) {
            throw new ServiceException("Utilisateur inexistant", 404, TypeMessageFlash::DANGER->value);
        }
        return $utilisateur;
    }

    public function supprimerParId($id): bool
    {
        $this->utilisateurRepository->effacer($id);
        return true;
    }

    public function creerInstanceDataObject($data): DataObject
    {
        return $this->utilisateurRepository->creerDataObject($data['login'] ?? 'fauxLogin', $data['email'] ?? null, $data['nom'] ?? null, $data['prenom'] ?? null, $data['id'] ?? null);
    }

    public function enregistrerDansBD(DataObject $dataObject): void
    {
        $this->utilisateurRepository->creer($dataObject);

    }

    public function mettreAJourDansBD(DataObject $dataObject, $id): void
    {
        $this->utilisateurRepository->miseAJour($dataObject, $id);
    }

    public function recupererParNomOuPrenomOuLogin(string $text) : array
    {
        $utilisateur = $this->utilisateurRepository->recupererUnParAttribut('loginUtilisateur', $text);
        $utilisateursNomsPrenoms = $this->utilisateurRepository->recupererParNomOuPrenomLike($text);

        $allUsers = array_filter(array_merge([$utilisateur], $utilisateursNomsPrenoms));

        $uniqueUsers = [];
        $seenIds = [];
        foreach ($allUsers as $user) {
            if ($user !== null && !in_array($user->getId(), $seenIds)) {
                $uniqueUsers[] = $user;
                $seenIds[] = $user->getId();
            }
        }
        return $uniqueUsers;
    }


    public function recupererUtilisateursOrdonnesPrenomNom(): array
    {
        return $this->utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
    }

    public function verifierTokenRenitialisationMDP(string $login, string $token)
    {
        /** @var Utilisateur $u*/
        $u = $this->recupererParLogin($login,true);
        if ($u->getTokenReinitialisationMdp() !== $token) {
            throw new ServiceException("Le token n'est pas valide", 401, TypeMessageFlash::DANGER->value);
        }
    }

    public function verificationDonneesNouveauUtilisateur(string $nom, string $prenom, string $login, string $email, ?string $mdp = null, ?string $mdp2 = null, ?int $idUtilisateurExistant = null)
    {
        if (!empty($mdp) && !empty($mdp2)) {
            if (rtrim($mdp) != rtrim($mdp2))
                throw new ServiceException("Les mots de passe ne correspondent pas.", 400, TypeMessageFlash::DANGER->value);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("L'adresse email n'est pas valide.", 400, TypeMessageFlash::DANGER->value);
        }

        $checkLogin = $this->recupererParLogin($login);
        if ($checkLogin && ($idUtilisateurExistant === null || $checkLogin->getId() !== $idUtilisateurExistant)) {
            throw new ServiceException("Ce nom d'utilisateur est déjà pris.", 400, TypeMessageFlash::DANGER->value);
        }

        // Ajoutez la validation de complexité ici aussi, si ce n'est pas déjà fait via MotDePasse::hacher
        if (!empty($mdp) && !$this->validerComplexiteMotDePasse($mdp)) {
            throw new ServiceException("Le mot de passe ne respecte pas les critères de complexité (min 6 caractères, 1 minuscule, 1 majuscule, 1 chiffre, 1 caractère spécial).", 400, TypeMessageFlash::DANGER->value);
        }

        $checkUtilisateur = $this->utilisateurRepository->recupererUnParAttribut('loginUtilisateur', $login);
        if ($checkUtilisateur) {
            throw new ServiceException("Le login est déjà pris.", 400, TypeMessageFlash::DANGER->value);
        }
    }

    public function verificationInscriptionUtilisateur(string $nom, string $prenom, string $login, string $mdp, string $mdp2, string $email): string
    {
        $this->verificationDonneesNouveauUtilisateur($nom, $prenom, $login, $email, $mdp, $mdp2);

        $codeSecret = str_pad(random_int(0,999999),6,"0",STR_PAD_LEFT);
        $utilisateur = new Utilisateur(
            login: $login,
            email: $email,
            mdpHache: MotDePasse::hacher($mdp),
            nom: $nom,
            prenom: $prenom,
            codeSecret: $codeSecret,
        );

        $this->enregistrerDansBD($utilisateur);

        //$lienVerification = $this->urlGenerator->generate('afficherFormulaireVerificationCode', ['login' => $login], UrlGenerator::ABSOLUTE_URL);

        EmailAPI::sendVerifCode($email,$nom,$prenom,$codeSecret);

        return $login;
    }

    public function mettreAJourProfilUtilisateur(int $idUtilisateur, string $mdpActuel, string $nouvelEmail, string $nouveauPrenom, string $nouveauNom, ?string $nouveauMdp = null, ?string $nouveauMdp2 = null): void
    {
        /** @var Utilisateur $utilisateur*/
        $utilisateur = $this->recupererParId($idUtilisateur);

        if (!MotDePasse::verifier($mdpActuel, $utilisateur->getMdpHache())) {
            throw new ServiceException("Le mot de passe actuel est incorrect.", 401, TypeMessageFlash::DANGER->value);
        }

        $this->verificationDonneesNouveauUtilisateur(
            nom: $nouveauNom,
            prenom: $nouveauPrenom,
            login: '',
            email: $nouvelEmail,
            mdp: $nouveauMdp,
            mdp2: $nouveauMdp2,
            idUtilisateurExistant: $idUtilisateur
        );

        $utilisateur->setPrenom($nouveauPrenom);
        $utilisateur->setNom($nouveauNom);
        $utilisateur->setEmail($nouvelEmail);
        if (!empty($nouveauMdp) && !empty($nouveauMdp2)) {
            $utilisateur->setMdpHache(MotDePasse::hacher($nouveauMdp));
        }
        $this->utilisateurRepository->miseAJour($utilisateur,$utilisateur->getId());
    }

    public function validerCodeSecret(string $login, string $codeSecret)
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->recupererParLogin($login,true);

        if ($utilisateur->getCodeSecret() === null) {
            throw new ServiceException("Votre compte est déjà activé.", 400, TypeMessageFlash::DANGER->value);
        }

        if ($utilisateur->getCodeSecret() === $codeSecret) {
            $utilisateur->setCodeSecret(null); // Marque le compte comme activé
            $this->utilisateurRepository->miseAJour($utilisateur, $utilisateur->getId());
        } else {
            throw new ServiceException("Code secret incorrect il vous reste 2 essaie.", 401, TypeMessageFlash::DANGER->value);
        }
    }


    public function genererEtEnvoyerCodeRéinitialisation(string $email, $context): void
    {
        $baseUrl = $context->getScheme() . '://' .
            $context->getHost() . ':' .
            $context->getHttpPort() .
            $context->getBaseUrl();
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->recupererParEmail($email);

        if ($utilisateur === null) {
            throw new ServiceException("Aucun compte n'est associé à cette adresse e-mail.", 404, TypeMessageFlash::DANGER->value);
        }

        $token = bin2hex(random_bytes(32)); // 64 caractères hexadécimaux

        $utilisateur->setTokenReinitialisationMdp($token);
        $this->utilisateurRepository->miseAJour($utilisateur, $utilisateur->getId());
        $link = $baseUrl.'/reinitialisation-mdp/'.$utilisateur->getLogin().'/'.$token;
        EmailAPI::sendResetLink(
            $utilisateur->getEmail(),
            $utilisateur->getPrenom(),
            $utilisateur->getNom(),
            $link
        );
    }

    public function reinitialiserMdp(string $login, string $token, string $nouveauMdp, string $nouveauMdp2): void
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->recupererParLogin($login,true);

        if ($utilisateur->getTokenReinitialisationMdp() !== $token) {
            $utilisateur->setTokenReinitialisationMdp(null);
            $this->utilisateurRepository->miseAJour($utilisateur, $utilisateur->getId());
            throw new ServiceException("Jeton de réinitialisation invalide.", 401, TypeMessageFlash::DANGER->value);
        }

        if (strcmp($nouveauMdp, $nouveauMdp2) !== 0) {
            throw new ServiceException("Les mots de passe ne correspondent pas.", 400, TypeMessageFlash::DANGER->value);
        }

        if (!$this->validerComplexiteMotDePasse($nouveauMdp)) {
            throw new ServiceException("Le mot de passe ne respecte pas les critères de complexité : min 6 caractères, au moins une minuscule, une majuscule, un chiffre et un caractère spécial.", 400, TypeMessageFlash::DANGER->value);
        }

        $utilisateur->setMdpHache(MotDePasse::hacher($nouveauMdp));
        $utilisateur->setTokenReinitialisationMdp(null);

        $this->utilisateurRepository->miseAJour($utilisateur, $utilisateur->getId());
    }

    /**
     * Valide la complexité d'un mot de passe.
     * @param string $mdp Le mot de passe à valider.
     * @return bool True si le mot de passe est valide, false sinon.
     */
    private function validerComplexiteMotDePasse(string $mdp): bool
    {
        // Au moins 6 caractères
        if (strlen($mdp) < 6) {
            return false;
        }
        // Au moins une majuscule
        if (!preg_match('/[A-Z]/', $mdp)) {
            return false;
        }
        // Au moins une minuscule
        if (!preg_match('/[a-z]/', $mdp)) {
            return false;
        }
        // Au moins un chiffre
        if (!preg_match('/[0-9]/', $mdp)) {
            return false;
        }
        // Au moins un caractère spécial (non alphanumérique)
        if (!preg_match('/[^a-zA-Z0-9]/', $mdp)) {
            return false;
        }
        return true;
    }


    public function recupererParIdSiEstParticipant(int $idDepense, int $idParticipant): Depense
    {
        $depense = $this->depenseRepository->recupererParId($idDepense);
        if (!$depense) {
            throw new ServiceException("Dépense non trouvée", 404, TypeMessageFlash::WARNING->value);
        }

        $evenement = $this->evenementRepository->recupererMembres($depense->getEvenement()->getId());
        if (!$evenement) {
            throw new ServiceException("Événement associé non trouvé", 404, TypeMessageFlash::WARNING->value);
        }

        $participants = $evenement->getMembres();
        $idsParticipants = array_map(fn($participant) => $participant->getId(), $participants);

        if (!in_array($idParticipant, $idsParticipants)) {
            throw new ServiceException("Vous n'avez pas les droits d'accès à cette dépense", 403, TypeMessageFlash::DANGER->value);
        }

        return $depense;
    }

}