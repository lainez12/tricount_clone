import { FormHandler } from '../lib/FormHandler.js';
import depense from '../components/depense.js';
import { ajax } from '../lib/ajax.js';
import { createLoadingIndicator } from '../lib/ui.js';

/**
 * Gestionnaire pour le formulaire de modification du montant d’une dépense.
 * - Surveille le champ montant
 * - Envoie une requête AJAX PUT avec le nouveau montant
 * - Affiche un indicateur de chargement et recharge la liste des dépenses
 */
export class ModifierMontantDepenseFormHandler extends FormHandler {
    constructor() {
        super('.modifier-montant-depense-form');
    }

    handleInput(event) {
        const input = event.target;
        if (input.name !== 'montant') return;

        const form = input.form;
        const depenseId = form.elements.depenseId?.value;
        const loadingEl = document.getElementById(`loading-montant-${depenseId}`);
        if (loadingEl) {
            loadingEl.innerHTML = createLoadingIndicator("Chargement du montant...");
        }

        this.handleInputWithDebounce(event, async () => {
            try {
                await ajax(`depenses/${depenseId}/montant/${input.value}`, {
                    method: 'PUT',
                }, { flashOnError: true, flashOnSuccess: false, successMessage: 'Montant modifié avec succès' });
                await depense.chargerDepenses(depense.eventID);
            } catch (e) {
            } finally {
                if (loadingEl) {
                    loadingEl.innerHTML = '';
                }
            }
        });
    }
}
