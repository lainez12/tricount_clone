import { FormHandler } from '../lib/FormHandler.js';
import evenement from '../components/evenement.js';

/**
 * Gestionnaire pour le formulaire de création d’événement.
 * - Surveille la soumission
 * - Récupère le nom de l’événement et invoque la méthode de création
 */
export class CreerEvenementFormHandler extends FormHandler {
    constructor() {
        super('#form_creer_evenement');
    }

    handleSubmit(event) {
        event.preventDefault();
        const form = event.target;
        const formData = this.getFormData(form);
        
        if (formData.nom_evenement?.trim()) {
            evenement.creerEvenement(formData.nom_evenement.trim());
            form.reset();
        }
    }
}
