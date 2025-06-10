import { FormHandler } from '../lib/FormHandler.js';
import { ajax } from '../lib/ajax.js';
import evenement from '../components/evenement.js';
import { createLoadingIndicator } from '../lib/ui.js';

/**
 * Gestionnaire pour le formulaire de modification du titre d’un événement.
 * - Surveille le champ titre
 * - Envoie une requête AJAX PUT avec le nouveau titre
 * - Affiche un indicateur de chargement puis remet à jour le bouton média
 */
export class ModifierTitreFormHandler extends FormHandler {
    constructor() {
        super('[id^="form_modifier_titre_"]');
    }

    handleInput(event) {
        const input = event.target;
        if (input.name !== 'titre') return;

        const form = input.form;
        const evenementId = form.elements.evenementId?.value;
        const codeSecret = form.elements.codeSecret?.value;
        const mediaButtonDisabled = form.elements.mediaButtonDisabled?.value;

        // Affichage du loading
        const loadingId = !mediaButtonDisabled ? `media-right-button-${evenementId}` : 'loadingIconForm';
        const loadingEl = document.getElementById(loadingId);
        if (loadingEl) {
            loadingEl.innerHTML = createLoadingIndicator('Modification...', 45);
        }

        this.handleInputWithDebounce(event, async () => {
            try {
                await ajax('evenements/titre/' + evenementId, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ titre: input.value })
                }, { flashOnError: true, flashOnSuccess: false, successMessage: 'Titre modifié avec succès' });
            } catch (e) {
            } finally {
                if (loadingEl) {
                    loadingEl.innerHTML = !mediaButtonDisabled ? evenement.mediaButtons(evenementId, codeSecret) : '';
                }
            }
        });
    }
}
