import { FormHandler } from '../lib/FormHandler.js';
import depense from '../components/depense.js';
import { ajax } from '../lib/ajax.js';
import { createLoadingIndicator } from '../lib/ui.js';

/**
 * Gestionnaire pour le formulaire de modification du titre d’une dépense.
 * - Surveille le champ titre_depense
 * - Envoie une requête AJAX PUT avec le nouveau titre
 * - Affiche un indicateur de chargement et recharge la liste des dépenses
 */
export class ModifierTitreDepenseFormHandler extends FormHandler {
    constructor() {
        super('.modifier-titre-depense-form');
    }

    handleInput(event) {
        const input = event.target;
        if (input.name !== 'titre_depense') return;

        const form = input.form;
        const depenseId = form.elements.depenseId?.value;
        const loadingEl = document.getElementById(`loading-montant-${depenseId}`);
        if (loadingEl) {
            loadingEl.innerHTML = createLoadingIndicator("Chargement du montant...");
        }

        this.handleInputWithDebounce(event, async () => {
            try {
                await ajax(`depenses/${depenseId}/titre/${input.value}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ montant: input.value })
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
