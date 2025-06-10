/**
 * Classe de base pour gérer les formulaires
 */
export class FormHandler {
    constructor(formSelector) {
        this.formSelector = formSelector;
        this.debounceTimeout = null;
        this.debounceDelay = 1000;
        
        this.bindEvents();
    }

    /**
     * Lie les événements aux formulaires
     */
    bindEvents() {
        document.addEventListener('submit', (event) => {
            if (this.isTargetForm(event.target)) {
                this.handleSubmit(event);
            }
        });

        document.addEventListener('input', (event) => {
            if (this.isTargetInput(event.target)) {
                this.handleInput(event);
            }
        });
    }

    /**
     * Vérifie si un formulaire correspond au sélecteur configuré.
     *
     * Stratégie de matching :
     * 1. Sélecteur commençant par "#" → correspond à l'id exact du form
     * 2. Sélecteur commençant par "." → vérifie la présence de la classe
     * 3. Sélecteur de type [attr^="prefix"] → attribut démarrant par le préfixe
     * 4. Sinon → match CSS standard via form.matches()
     *
     * @param {HTMLFormElement} form le formulaire à tester
     * @returns {boolean} true si le form correspond, false sinon
     */
    isTargetForm(form) {
        // ID exact
        if (this.formSelector.startsWith('#')) {
            return form.id === this.formSelector.substring(1);
        }
        // Classe CSS
        if (this.formSelector.startsWith('.')) {
            return form.classList.contains(this.formSelector.substring(1));
        }
        // Attribut commençant par un préfixe (ex. [id^="prefix"])
        if (this.formSelector.startsWith('[') && this.formSelector.includes('^=')) {
            const match = this.formSelector.match(/\[(\w+)\^="([^"]+)"\]/);
            if (match) {
                const [, attr, prefix] = match;
                // vérifie si la valeur de l'attribut débute par le préfixe
                return form.getAttribute(attr)?.startsWith(prefix);
            }
        }
        return form.matches(this.formSelector);
    }

    /**
     * Vérifie si l'input appartient au formulaire ciblé
     */
    isTargetInput(input) {
        if (!input.form) return false;
        return this.isTargetForm(input.form);
    }

    /**
     * À surcharger : Gère la soumission du formulaire
     */
    handleSubmit(event) {
        event.preventDefault();
    }

    /**
     * À surcharger : Gère la saisie dans les champs
     */
    handleInput(event) {
        // À implémenter dans les classes filles
    }

    /**
     * Utilitaire : Gère la saisie avec debounce
     */
    handleInputWithDebounce(event, callback) {
        if (this.debounceTimeout) {
            clearTimeout(this.debounceTimeout);
        }
        this.debounceTimeout = setTimeout(() => callback(event), this.debounceDelay);
    }

    /**
     * Utilitaire : Récupère les données du formulaire
     */
    getFormData(form) {
        const formData = new FormData(form);
        const data = {};
        for (let [key, value] of formData.entries()) {
            data[key] = value;
        }
        return data;
    }
}
