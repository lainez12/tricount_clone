import { ComposantReactif } from "./ComposantReactif.js";
import { ajax } from '../lib/ajax.js';
import { createLoadingIndicator } from '../lib/ui.js';

/**
 * EvenementComposant
 *
 * Hérite de ComposantReactif pour gérer de manière réactive
 * les événements de l’utilisateur connecté :
 *  - Création d’un événement (creerEvenement) via l’API et rafraîchissement de la liste.
 *  - Suppression d’un événement (supprimerEvenement) et mise à jour automatique.
 *  - Modification du titre d’un événement (modifierNomEvenement).
 *  - Chargement des événements (chargerEvenements) et récupération du login courant.
 *  - Quitter un événement (quitterEvenement) avec repositionnement dans la liste.
 *  - Rendu du nombre d’événements (nombreEvenements) avec indicateur de chargement.
 *  - Génération du HTML de chaque événement (afficherCarteEvenement) et de la liste complète (afficherListeEvenements).
 *
 * Toute modification des propriétés réactives (this.liste, this.loginUtilisateur, etc.)
 * déclenche instantanément la réactualisation des portions de DOM concernées.
 */
class EvenementComposant extends ComposantReactif {
    constructor() {
        super("evenement");
        this.loginUtilisateur = null;
    }
    async creerEvenement(nom) {
        try {
            const jsonResult = await ajax('evenements/creer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ titre: nom })
            }, { flashOnError: true, flashOnSuccess: false, successMessage: "Événement créé avec succès" });
            await this.chargerEvenements();
            return jsonResult;
        } catch (e) { }
    }
    async supprimerEvenement(id) {
        try {
            await ajax('evenements/' + id, { method: 'DELETE' }, { flashOnError: false, flashOnSuccess: false, successMessage: "Événement supprimé avec succès" })
            await this.chargerEvenements();
        } catch (e) { }
    }
    async modifierNomEvenement(id, nom) {
        try {
            await ajax('evenements/titre/' + id, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ titre: nom })
            }, { flashOnError: true, flashOnSuccess: false, successMessage: "Titre modifié avec succès" });
        } catch (e) { }
    }
    async chargerEvenements() {
        this.loginUtilisateur = await ajax('utilisateur/login', { method: 'GET' }, { flashOnError: true });
        await this.chargerListe('evenements');
    }
    async quitterEvenement(eventID) {
        try {
            await ajax(`evenements/${eventID}/quitter/`, { method: 'DELETE' }, { flashOnError: true, flashOnSuccess: false, successMessage: "Vous avez quitté l'événement" });
            await this.chargerEvenements();
        } catch (e) { }
    }
    async recupererEvenemnt(id) {
        return await ajax('evenements/' + id, { method: 'GET' }, { flashOnError: true });
    }
    nombreEvenements() {
        if (this.liste === null) {
            return createLoadingIndicator('Chargement des événements...', 35);
        }
        return this.liste.length;
    }
        /**
     * Construit la partie boutons (visionnage, quitter, supprimer) pour un événement.
     *
     * @param {number|string} evenementId   ID de l’événement.
     * @param {string} codeSecret           Code secret de l’événement (URL).
     * @param {string} proprietaireLogin    Login du propriétaire pour ajuster les droits d’affichage.
     * @returns {string}                    HTML des boutons.
     */
    mediaButtons(evenementId, codeSecret, proprietaireLogin) {

        console.log(proprietaireLogin, this.loginUtilisateur.login);

        return `
            <div class="media-right" id="media-right-button-${evenementId}">
            <div class="buttons">
                <a class="icon-container" href="${window.siteBase}evenement/${codeSecret}">
                <span class="icon"><ion-icon name="eye"></ion-icon></span>
                </a>
                ${this.loginUtilisateur.login === proprietaireLogin
                ? `<span class="icon-container" title="Propriétaire"><span style="font-size:1.5em;">👑</span></span>`
                : `<button class="icon-container" data-onclick="evenement.quitterEvenement(${evenementId})">
                    <span class="icon"><ion-icon name="person-remove"></ion-icon></span>
                    </button>`
            }
                ${this.loginUtilisateur.login === proprietaireLogin ?
                `<button class="delete" data-onclick="evenement.supprimerEvenement(${evenementId})"></button>`
                : ''
            }
            </div>
            </div>
        `;
    }
    /**
     * Génère la carte de présentation d’un événement (titre éditable, date, membres, contrôles).
     *
     * @param {Object} evenementObj        Objet événement de l'api
     * @returns {string}                   Chaîne HTML de la carte.
     */
    afficherCarteEvenement(evenementObj) {
        console.log(evenementObj)
        const membres = evenementObj.membres
            .map(membre => `<span class="liste-membre-item">${membre.prenom.charAt(0)}${membre.nom.charAt(0)}</span>`)
            .join(' ');
        return `
        <div class="box media has-background-black has-text-white-ter">
             ${this.mediaButtons(evenementObj.id, evenementObj.codeSecret, evenementObj.proprietaire.login)}
             <div class="media-content">                
                <form id="form_modifier_titre_${evenementObj.id}" style="margin-bottom: 0;">
                  <div class="field">
                    <div class="control">
                      <input class="input is-size-3 has-background-black has-text-white-ter" 
                             type="text" 
                             name="titre" 
                             value="${evenementObj.titre}" 
                             required
                             style="padding-top: 0; padding-bottom: 0; height: auto;" >
                      <input type="hidden" name="evenementId" value="${evenementObj.id}">
                      <input type="hidden" name="codeSecret" value="${evenementObj.codeSecret}">
                    </div>
                  </div>
                </form>
                 
                <div>
                    <div class="has-text-left is-size-5">
                        <span class="icon"><ion-icon name="time"></ion-icon></span>
                        <span>Créé le ${new Date(evenementObj.date).toLocaleDateString('fr-FR')}</span>
                    </div>
                    <div class="has-text-left is-size-5 mt-2">
                        <span class="icon"><ion-icon name="person"></ion-icon></span>
                        ${membres}
                    </div>
                </div>
            </div>
        </div>
    `;
    }
    afficherListeEvenements() {
        return this.afficherListe(
            e => this.afficherCarteEvenement(e),
            'Aucun événement disponible',
            'Chargement des événements...'
        );
    }
}

const evenement = new EvenementComposant();
export default evenement;