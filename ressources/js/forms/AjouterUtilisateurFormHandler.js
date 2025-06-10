import { FormHandler } from '../lib/FormHandler.js';
import { AutocompleteUtil } from '../lib/AutocompleteUtil.js';
import { ajax } from '../lib/ajax.js';
import utilisateur from '../components/utilisateur.js';

/**
 * Gestionnaire pour le formulaire d’ajout d’utilisateur à un événement.
 * - Fournit l’autocomplétion des utilisateurs
 * - Gère la sélection et l’envoi de la demande d’ajout via AJAX
 * - Recharge la liste des membres de l’événement
 */
export class AjouterUtilisateurFormHandler extends FormHandler {
    constructor() {
        super('[id^="form_ajouter_utilisateur_evenement_"]');
        this.autocomplete = new AutocompleteUtil();
        this.selectedUser = null;
        
        // Initialiser après que le DOM soit chargé
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.initAutocomplete());
        } else {
            this.initAutocomplete();
        }
    }

    initAutocomplete() {
        // Chercher les inputs d'autocomplétion
        let inputs = document.querySelectorAll('[id^="form_ajouter_utilisateur_evenement_"] input[name="rechercheUtilisateur"]');
        
        if (inputs.length === 0) {
            inputs = document.querySelectorAll('input[name="rechercheUtilisateur"]');
        }
        
        if (inputs.length === 0) {
            const input = document.getElementById('rechercheUtilisateur');
            if (input) {
                inputs = [input];
            }
        }
        
        if (inputs.length === 0) {
            console.warn('Aucun input de recherche trouvé pour l\'autocomplétion');
            return;
        }
        
        inputs.forEach(input => {
            this.autocomplete.init(input, this.searchUsers.bind(this), this.onUserSelect.bind(this));
        });
    }

    async searchUsers(query) {

        try {
            // Récupérer l'input actuel qui est utilisé pour la recherche
            const input = document.getElementById("evenementId");

            const idEvenement = input.value;

            const users = await ajax(`evenements/${idEvenement}/no/membre/chercher/${encodeURIComponent(query)}`, {},
                { flashOnError: true, flashOnSuccess: false });
            return users || [];
        } catch (error) {
            return [];
        }
    }

    onUserSelect(user, input) {
        input.value = `${user.prenom} ${user.nom}`;
        this.selectedUser = user;
        const form = input.form;
        const loginInput = form.querySelector('#membreLogin');
        if (loginInput) {
            loginInput.value = user.login || user.id || '';
        }
    }

    async handleSubmit(event) {
        event.preventDefault();
        const form = event.target;
        const formData = this.getFormData(form);
        
        if (!this.selectedUser || !formData.membreLogin) {
            return;
        }
        
        const evenementId = formData.evenementId;
        const membreLogin = formData.membreLogin;
        
        try {
            const result = ajax(`evenements/${encodeURIComponent(evenementId)}/membre/${encodeURIComponent(membreLogin)}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({})
            }, { flashOnError: true, flashOnSuccess: false, successMessage: 'Utilisateur ajouté avec succès' });
            form.reset();
            this.selectedUser = null;
            await utilisateur.chargerUtilisateurs(evenementId);
        } catch (error) {
            console.log(error);
        }
    }
}
