import { reactive } from "../lib/react.js";
import { ajax } from '../lib/ajax.js';
import { createLoadingIndicator } from '../lib/ui.js';

/**
 * Classe dont l'instance est enveloppée par un Proxy via reactive(obj, nom).
 * Le Proxy intercepte les lectures/écritures des props pour gérer auto les effets (callbacks de MAJ).
 * 
 * - Props de l'instance (ex: this.liste, this.eventID, this.localisationXY, this.dettes).
 * - Fcts de rendu du composant (ex: nombre(), afficherListe()) :
 *   Quand invoquées dans un contexte réactif, chaque accès aux props est tracé.
 *
 * 1. Au chargement du DOM, startReactiveDom() parcourt les élms avec attr data-* (ex: data-textfun).
 * 2. Pour chaque élm, création d'un effet qui :
 *    a) Exécute la fct/méthode du composant pour générer du texte/HTML.
 *    b) Pendant l'exéc, les getters sur l'obj réactif enregistrent l'effet comme dépendant de la prop lue.
 * 3. MAJ d'une prop (setter du proxy) déclenche les effets dépendants,
 *    ce qui rafraîchit auto les portions de DOM concernées.
 */
export class ComposantReactif {
    constructor(nom, options = {}) {
        this.nom = nom;
        this.liste = null;
        this.options = options;
        return reactive(this, nom);
    }

    /**
     * Charge les données depuis une API et met à jour la propriété réactive `liste`.
     *
     * @param {string} apiUrl           URL de l'API à appeler.
     * @param {string} [method='GET']   Méthode HTTP de la requête.
     * @returns {Promise<Array>}        Tableau des données récupérées, ou vide en cas d'erreur.
     */
    async chargerListe(apiUrl, method = 'GET') {
        try {
            const donnees = await ajax(apiUrl, { method });
            this.liste = donnees;
            return donnees;
        } catch (e) {
            this.liste = [];
            return [];
        }
    }

    /**
    * Renvoie soit un gif de chargement, soit le nombre d'éléments de la liste.
    *
    * @returns {number|string}  Nombre d'items ou HTML de chargement.
    */
    nombre() {
        if (this.liste === null) {
            return createLoadingIndicator('Chargement...', 35);
        }
        return this.liste.length;
    }

    /**
     * Génère le HTML d'une liste selon trois états :
     * - chargement (liste === null)
     * - vide (liste.length === 0)
     * - peuplée (map + renderItem)
     *
     * @param {Function} renderItem       Fonction qui génère le HTML d'un item.
     * @param {string}   [emptyMsg]       Message si la liste est vide.
     * @param {string}   [loadingMsg]     Message affiché pendant le chargement.
     * @returns {string}                  Chaîne HTML résultante.
     */
    afficherListe(renderItem, emptyMsg = 'Aucun élément trouvé.', loadingMsg = 'Chargement...') {
        if (this.liste === null) {
            return `<div class="is-flex is-justify-content-center is-align-items-center">
                ${createLoadingIndicator(loadingMsg, 150)}
                </div>`;
        }
        if (this.liste.length === 0) {
            return `<div class="notification is-warning">${emptyMsg}</div>`;
        }
        return this.liste.map(renderItem).join('');
    }
}
