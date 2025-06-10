import { ComposantReactif } from "./ComposantReactif.js";
import { ajax } from '../lib/ajax.js';
import { IPinfo } from '../lib/IPinfo.js';
import { calculerDettes } from '../lib/dettes.js';

/**
 * DepenseComposant
 *
 * Hérite de ComposantReactif pour gérer de manière réactive
 * les dépenses d’un événement donné :
 *  - Chargement des dépenses depuis l’API et mise à jour automatique de la liste (this.liste).
 *  - Calcul du total des dépenses (coutDepensesTotal).
 *  - Suppression d’une dépense avec rechargement automatique.
 *  - Génération du rendu HTML de la liste via afficherListeDepenses().
 *  - Géolocalisation et affichage sur carte Leaflet (localiserDepenses, afficherCarte, initialiserCarte).
 *  - Calcul et affichage des dettes entre participants (this.dettes, afficherDettes).
 *
 * Chaque mise à jour de la liste ou des propriétés réactives (eventID, localisationXY, dettes)
 * déclenche automatiquement la réactualisation des portions de DOM concernées.
 */
class DepenseComposant extends ComposantReactif {
    constructor() {
        super("depense");
        this.eventID = null;
        this.localisationXY = null;
        this.dettes = null;
    }

    /**
     * Charge les dépenses pour un événement donné.
     * Met à jour la liste réactive, l’ID de l’événement, la carte et le calcul des dettes.
     *
     * @param {number|string} eventID   Identifiant de l’événement à charger.
     */
    async chargerDepenses(eventID) {
        try {
            await this.chargerListe(`evenements/${eventID}/depenses`);
            this.eventID = eventID;
            console.log(super.liste)
            setTimeout(() => this.initialiserCarte(), 100);
            this.dettes = calculerDettes(this.liste || []);
        }
        catch (e) {
            this.liste = [];
            console.log(e);
        }

    }

    coutDepensesTotal() {
        if (!this.liste) return "0.00";
        if (this.liste.length === 0) return "0.00";
        return this.liste
            .reduce((total, item) => total + parseFloat(item.montant || 0), 0)
            .toFixed(2);
    }


    async supprimerDepense(depenseID) {
        try {
            await ajax('depenses/' + depenseID, { method: 'DELETE' }, { flashOnError: true, flashOnSuccess: false, successMessage: "Dépense supprimée avec succès" });
            await this.chargerDepenses(this.eventID);
        } catch (e) { }
    }

    /**
     * Génère le HTML de la liste des dépenses via la méthode héritée afficherListe().
     *
     * @returns {string}  Chaîne HTML représentant chaque dépense ou un message vide/chargement.
     */
    afficherListeDepenses() {
        return this.afficherListe(
            depense => `
        <div class="box media depensesbox">
            <div class="media-right">
            <a class="icon-container" href="${window.siteBase}depense/edition/${depense.id}">
                <span class="icon pb-3"><ion-icon name="pencil"></ion-icon></span>
            </a>
            <button class="delete" data-onclick="depense.supprimerDepense(${depense.id})"></button>
            </div>
            <div class="media-content">
            <div class="is-size-4">
                <form class="modifier-titre-depense-form field is-grouped is-grouped-tight" data-depense-id="${depense.id}" style="display:inline-flex; align-items:center; vertical-align:middle;">
                    <div class="control" style="margin-bottom:0;">
                        <input class="input is-small" type="text" name="titre_depense" value="${depense.titre || ''}">
                    </div>
                    <span class="loading-titre" id="loading-titre-${depense.id}" style="margin-left:6px; display:inline-block; vertical-align:middle;"></span>
                    <input type="hidden" name="depenseId" value="${depense.id}">
                </form>
            </div>
            <div class="has-text-left is-size-5">
                <span class="icon is-left"><ion-icon name="time"></ion-icon></span>
                <span>Le ${new Date(depense.date).toLocaleDateString('fr-FR')}</span>
            </div>
            <div class="has-text-left is-size-5">
                <form class="modifier-montant-depense-form field is-grouped is-grouped-tight" data-depense-id="${depense.id}" style="display:inline-flex; align-items:center; vertical-align:middle;">
                    <span class="icon is-left"><ion-icon name="card"></ion-icon></span>
                    <input class="input is-small montantdepense" type="number" step="0.1" min="0" name="montant" value="${parseFloat(depense.montant).toFixed(2)}">
                    <span style="margin-left:2px;">€</span>
                    <span class="loading-montant" id="loading-montant-${depense.id}" style="margin-left:6px; display:inline-block; vertical-align:middle;"></span>
                    <input type="hidden" name="depenseId" value="${depense.id}">
                </form>
            <div class="has-text-grey is-size-6" style="margin-left:2.2em; margin-top:0.1em;">payé par ${depense.payeur?.prenom || ''} ${depense.payeur?.nom || ''}</div>
            </div>
            <div class="has-text-left is-size-5 mt-2">
                <span class="icon is-left"><ion-icon name="person"></ion-icon></span>
                ${(depense.participants || []).map(p =>
                `<span class="liste-membre-item">${p.prenom?.charAt(0) || ''}${p.nom?.charAt(0) || ''}</span>`
            ).join(' ')}
            </div>
            </div>
        </div>
        `,
            'Aucune dépense trouvée.',
            'Chargement des dépenses...'
        );
    }

    /**
     * Bascule la localisation : si déjà présente, la réinitialise sinon tente de récupérer la géolocalisation.
     */
    async localiserDepenses() {
        if (this.localisationXY) {
            this.localisationXY = null;
        } else {
            try {
                this.localisationXY = await IPinfo.getLocation();
            } catch (error) {
                console.error('Erreur lors de la récupération de la localisation:', error);
                this.localisationXY = null;
            }
        }
    }

    /**
     * Renvoie le placeholder HTML pour l’affichage de la carte.
     *
     * @returns {string}  HTML d’un message d’attente ou du conteneur de la carte.
     */
    afficherCarte() {
        // Attendre que Leaflet soit chargé
        if (typeof L === 'undefined') {
            return '<div class="notification is-warning">Carte en cours de chargement...</div>';
        }

        // Retourner le HTML de la carte
        return `
            <div class="has-text-centered mb-4">
                <p class="is-size-4"><strong>Localisation des dépenses</strong></p>
            </div>
            <div id="depenses-map" style="height: 400px; width: 100%; border-radius: 8px;"></div>
        `;
    }

    /**
     * Initialise la carte Leaflet en ajoutant un marqueur par dépense géolocalisée.
     * Ajuste la vue pour englober tous les marqueurs.
    */
    initialiserCarte() {
        if (typeof L === 'undefined') {
            console.error('Leaflet n\'est pas encore chargé');
            return;
        }

        const mapContainer = document.getElementById('depenses-map');
        if (!mapContainer) {
            console.error('Container de la carte non trouvé');
            return;
        }

        // Supprimer la carte existante si elle existe
        if (this.map) {
            this.map.remove();
        }

        // Filtrer les dépenses qui ont une localisation
        const depensesAvecLocalisation = (this.liste || []).filter(depense =>
            depense.locationXY && depense.locationXY.includes(',')
        );

        if (depensesAvecLocalisation.length === 0) {
            mapContainer.innerHTML = '<div class="notification is-info">Aucune dépense géolocalisée pour le moment.</div>';
            return;
        }

        // Initialiser la carte
        this.map = L.map('depenses-map');

        // Ajouter les tuiles OpenStreetMap
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        }).addTo(this.map);

        // Tableau des bounds pour ajuster la vue
        const bounds = [];

        // Ajouter les marqueurs pour chaque dépense
        depensesAvecLocalisation.forEach(depense => {
            try {
                // Parser les coordonnées "latitude,longitude"
                const [latitude, longitude] = depense.locationXY.split(',').map(coord => parseFloat(coord.trim()));

                if (isNaN(latitude) || isNaN(longitude)) {
                    console.warn(`Coordonnées invalides pour la dépense ${depense.id}: ${depense.locationXY}`);
                    return;
                }

                const coords = [latitude, longitude];
                bounds.push(coords);

                // Créer le popup avec les informations de la dépense
                const popupContent = `
                    <div>
                        <h4><strong>${depense.titre || 'Dépense sans titre'}</strong></h4>
                        <p><strong>Montant:</strong> ${parseFloat(depense.montant || 0).toFixed(2)}€</p>
                        <p><strong>Payé par:</strong> ${depense.payeur?.prenom || ''} ${depense.payeur?.nom || ''}</p>
                        <p><strong>Date:</strong> ${new Date(depense.date).toLocaleDateString('fr-FR')}</p>
                        <p><strong>Participants:</strong> ${(depense.participants || []).length}</p>
                    </div>
                `;

                // Ajouter le marqueur
                L.marker(coords)
                    .addTo(this.map)
                    .bindPopup(popupContent);

            } catch (error) {
                console.error(`Erreur lors de l'ajout du marqueur pour la dépense ${depense.id}:`, error);
            }
        });

        // Ajuster la vue pour englober tous les points
        if (bounds.length > 0) {
            this.map.fitBounds(bounds, { padding: [20, 20] });
        }

        // Redimensionnement dynamique
        setTimeout(() => {
            if (this.map) {
                this.map.invalidateSize();
            }
        }, 100);
    }

    afficherDettes(login) {
        if (!this.dettes || !this.dettes[login]) {
            return '';
        }

        const dettes = this.dettes[login];

        if (dettes.length === 0) {
            return '';
        }

        return dettes.map(dette => `
        <div class="has-text-left is-size-5">
            <span class="icon is-left"><ion-icon name="card"></ion-icon></span>
            <span>Doit ${dette.montant.toFixed(2)}€ à ${dette.envers}</span>
        </div>
    `).join('');
    }
}

const depense = new DepenseComposant();
export default depense;