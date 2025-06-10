import { ComposantReactif } from "./ComposantReactif.js";
import DepenseComposant from "./depense.js";
import { ajax } from '../lib/ajax.js';

/**
 * UtilisateurComposant
 *
 * Hérite de ComposantReactif pour gérer de manière réactive
 * la liste des membres d’un événement donné :
 *  - Chargement du statut propriétaire et des membres (chargerUtilisateurs).
 *  - Mise à jour de l’état (this.liste, this.estVide, this.estProprietaire, this.eventID).
 *  - Suppression d’un membre et rafraîchissement des dépenses (supprimerUtilisateurEvenement).
 *  - Rendu du HTML des utilisateurs (afficherListeUtilisateurs).
 *
 * Toute modification des propriétés réactives déclenche la réactualisation
 * des portions de DOM concernées.
 */
class UtilisateurComposant extends ComposantReactif {
    constructor() {
        super("utilisateur");
        this.estVide = true; // si la liste est vide ou non, pour bloquer le bouton de création de dépense
        this.eventID = null;
        this.estProprietaire = false;
    }

    async chargerUtilisateurs(eventID) {
        try {
            const propriData = await ajax(`evenements/${eventID}/proprietaire`, { method: 'GET' }, { flashOnError: true });
            this.estProprietaire = propriData || false;
            await this.chargerListe(`evenements/${eventID}/membres`);
            this.estVide = (this.liste && this.liste.length === 0) || !this.liste;
            this.eventID = eventID;
        } catch (error) {
            this.estProprietaire = false;
            this.estVide = true;
        }
    }

    async supprimerUtilisateurEvenement(login) {
        try {
            await ajax(`evenements/${this.eventID}/membre/${login}`, { method: 'DELETE' }, { flashOnError: true, flashOnSuccess: false, successMessage: "Utilisateur retiré de l'événement" });
            this.chargerUtilisateurs(this.eventID);
            await DepenseComposant.chargerDepenses(this.eventID);
        } catch (e) { }
    }

    /**
     * Génère le HTML de la liste des utilisateurs via la méthode héritée afficherListe().
     *
     * @returns {string}                Chaîne HTML des boîtes utilisateur
     *                                  ou messages de chargement / vide.
     */
    afficherListeUtilisateurs() {
        return this.afficherListe(
            utilisateurObj => {
                return `
            <div class="box media">
                <div class="media-content">
                    <div class="is-size-4 is-wrapped">
                        <span><strong>${utilisateurObj.prenom} ${utilisateurObj.nom}</strong></span>
                    </div>
                    <div data-htmlfun="depense.afficherDettes(${utilisateurObj.login})"></div>
                </div>
                <div class="media-right">
                    ${this.estProprietaire ? `<button class="delete" data-onclick="utilisateur.supprimerUtilisateurEvenement(${utilisateurObj.login})"></button>` : ''}
                </div>
            </div>
        `;
            },
            'Aucun utilisateur trouvé.',
            'Chargement des utilisateur...'
        );
    }
}

const utilisateur = new UtilisateurComposant();
export default utilisateur;