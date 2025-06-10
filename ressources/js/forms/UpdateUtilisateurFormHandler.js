import { FormHandler } from '../lib/FormHandler.js';

/**
 * Gestionnaire pour le formulaire de mise à jour d'utilisateur.
 * - Vérifie si l'email n'existe pas déjà
 * - Valide que les nouveaux mots de passe correspondent
 * - Valide la complexité du mot de passe
 * - Gère la soumission du formulaire
 */
export class UpdateUtilisateurFormHandler extends FormHandler {
    constructor() {
        // Sélecteur simple et fiable
        super('#form_update_utilisateur');
        this.currentEmail = null;
        this.validationStates = {
            email: true, // Commencer par true car l'email actuel est valide
            password: true,
            confirmPassword: true
        };
        // Préfixer le timeout pour éviter les conflits
        this.updateDebounceTimeout = null;
        this.debounceDelay = 300;
        
        // Récupérer l'email actuel pour éviter de le valider inutilement
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.initCurrentEmail());
        } else {
            this.initCurrentEmail();
        }
    }

    initCurrentEmail() {
        // Seulement dans le bon formulaire
        const form = document.getElementById('form_update_utilisateur');
        if (!form) return;
        
        const emailInput = form.querySelector('#email');
        if (emailInput) {
            this.currentEmail = emailInput.value;
            // Afficher immédiatement le message "Email actuel" 
            const errorContainer = this.getOrCreateErrorContainer(emailInput);
            this.showSuccess(errorContainer, 'Email actuel');
        }
    }

    handleInput(event) {
        const input = event.target;
        
        // Vérifier qu'on est bien dans le bon formulaire
        if (!this.isTargetInput(input)) return;
        
        switch (input.name) {
            case 'email':
                this.validateEmail(input);
                break;
            case 'mdp':
                this.validatePassword(input);
                this.validatePasswordConfirmation();
                break;
            case 'mdp2':
                this.validatePasswordConfirmation();
                break;
        }
        
        this.updateSubmitButton();
    }

    validateEmail(emailInput) {
        const email = emailInput.value.trim();
        const errorContainer = this.getOrCreateErrorContainer(emailInput);
        
        // Effacer les erreurs précédentes
        this.clearError(errorContainer);
        emailInput.classList.remove('is-danger');
        
        // Si c'est l'email actuel, pas besoin de vérifier
        if (email === this.currentEmail) {
            this.validationStates.email = true;
            this.showSuccess(errorContainer, 'Email actuel');
            return;
        }
        
        if (!email) {
            this.validationStates.email = false;
            this.showError(emailInput, errorContainer, 'L\'email est requis');
            return;
        }
        
        if (!this.isValidEmail(email)) {
            this.validationStates.email = false;
            this.showError(emailInput, errorContainer, 'Format d\'email invalide');
            return;
        }
        
        // Vérification avec debounce comme dans CreerUtilisateurFormHandler
        if (this.updateDebounceTimeout) {
            clearTimeout(this.updateDebounceTimeout);
        }

        this.updateDebounceTimeout = setTimeout(() => {
            fetch(window.apiBase + `/utilisateurs/email/${encodeURIComponent(email)}`)
                .then(response => {
                    // Vérifier le status de la réponse d'abord
                    if (!response.ok) {
                        // Si 404, l'email n'existe pas (disponible)
                        if (response.status === 404) {
                            this.validationStates.email = true;
                            this.showSuccess(errorContainer, 'Email disponible');
                            this.updateSubmitButton();
                            return Promise.reject('Email disponible'); // Sortir du then suivant
                        }
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log(data);
                    if (data.email) {
                        this.validationStates.email = false;
                        this.showError(emailInput, errorContainer, 'Cet email est déjà utilisé');
                    } else {
                        this.validationStates.email = true;
                        this.showSuccess(errorContainer, 'Email disponible');
                    }
                    this.updateSubmitButton();
                })
                .catch(error => {
                    if (error === 'Email disponible') {
                        // C'est normal, l'email est disponible
                        return;
                    }
                    console.error('Erreur lors de la vérification de l\'email:', error);
                    // En cas d'erreur, on considère l'email comme valide pour ne pas bloquer l'utilisateur
                    this.validationStates.email = true;
                    this.showSuccess(errorContainer, 'Email disponible');
                    this.updateSubmitButton();
                });
        }, this.debounceDelay);
    }

    validatePassword(passwordInput) {
        const password = passwordInput.value;
        const errorContainer = this.getOrCreateErrorContainer(passwordInput);
        
        // Effacer les erreurs précédentes
        this.clearError(errorContainer);
        passwordInput.classList.remove('is-danger');
        
        if (!password) {
            // Mot de passe optionnel pour la mise à jour
            this.validationStates.password = true;
            return;
        }
        
        const passwordRegex = /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{6,50}$/;
        
        if (password.length < 6) {
            this.validationStates.password = false;
            this.showError(passwordInput, errorContainer, 'Le mot de passe doit contenir au moins 6 caractères');
        } else if (password.length > 50) {
            this.validationStates.password = false;
            this.showError(passwordInput, errorContainer, 'Le mot de passe ne peut pas dépasser 50 caractères');
        } else if (!passwordRegex.test(password)) {
            this.validationStates.password = false;
            this.showError(passwordInput, errorContainer, 'Le mot de passe doit contenir au moins une minuscule, une majuscule, un chiffre et un caractère spécial');
        } else {
            this.validationStates.password = true;
            this.showSuccess(errorContainer, 'Mot de passe valide');
        }
    }

    validatePasswordConfirmation() {
        const form = document.getElementById('form_update_utilisateur');
        if (!form) return;
        
        const passwordInput = form.querySelector('#mdp');
        const confirmInput = form.querySelector('#mdp2');
        
        if (!passwordInput || !confirmInput) return;
        
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        const errorContainer = this.getOrCreateErrorContainer(confirmInput);
        
        // Effacer les erreurs précédentes
        this.clearError(errorContainer);
        confirmInput.classList.remove('is-danger');
        
        if (!password && !confirm) {
            // Les deux sont vides, c'est OK pour une mise à jour
            this.validationStates.confirmPassword = true;
            return;
        }
        
        if (!confirm && password) {
            this.validationStates.confirmPassword = false;
            this.showError(confirmInput, errorContainer, 'Veuillez confirmer le mot de passe');
            return;
        }
        
        if (password !== confirm) {
            this.validationStates.confirmPassword = false;
            this.showError(confirmInput, errorContainer, 'Les mots de passe ne correspondent pas');
        } else {
            this.validationStates.confirmPassword = true;
            this.showSuccess(errorContainer, 'Mots de passe identiques');
        }
    }

    updateSubmitButton() {
        const form = document.getElementById('form_update_utilisateur');
        if (!form) return;
        
        const submitButton = form.querySelector('button[type="submit"]');
        if (!submitButton) return;
        
        const isValid = Object.values(this.validationStates).every(state => state === true);
        submitButton.disabled = !isValid;
    }

    handleSubmit(event) {
        const form = event.target;
        
        // Vérifier qu'on traite bien le bon formulaire
        if (!this.isTargetForm(form)) return;
        
        // Validation finale avant soumission
        const emailInput = form.querySelector('#email');
        const passwordInput = form.querySelector('#mdp');
        const confirmInput = form.querySelector('#mdp2');
        
        if (emailInput) this.validateEmail(emailInput);
        if (passwordInput) this.validatePassword(passwordInput);
        this.validatePasswordConfirmation();
        
        const hasErrors = !Object.values(this.validationStates).every(state => state === true);
        
        if (hasErrors) {
            event.preventDefault();
            return;
        }
        
        // Si tout est valide, laisser le formulaire se soumettre normalement
        if (this.updateDebounceTimeout) {
            clearTimeout(this.updateDebounceTimeout);
            this.updateDebounceTimeout = null;
        }
    }

    // Utilitaires pour l'affichage des erreurs (même style que CreerUtilisateurFormHandler)
    getOrCreateErrorContainer(input) {
        const fieldDiv = input.closest('.field');
        let errorContainer = fieldDiv.querySelector('.help.update-validation');

        if (!errorContainer) {
            errorContainer = document.createElement('p');
            // Classe spécifique pour éviter les conflits
            errorContainer.className = 'help update-validation is-hidden';

            // Insérer après le div .control
            const controlDiv = fieldDiv.querySelector('.control');
            if (controlDiv) {
                controlDiv.insertAdjacentElement('afterend', errorContainer);
            } else {
                fieldDiv.appendChild(errorContainer);
            }
        }

        return errorContainer;
    }

    showError(input, errorContainer, message) {
        input.classList.add('is-danger');
        errorContainer.textContent = message;
        errorContainer.className = 'help update-validation is-danger';
        errorContainer.classList.remove('is-hidden');
    }

    showSuccess(errorContainer, message) {
        errorContainer.textContent = message;
        errorContainer.className = 'help update-validation is-success';
        errorContainer.classList.remove('is-hidden');
    }

    clearError(errorContainer) {
        errorContainer.classList.add('is-hidden');
        errorContainer.textContent = '';
    }

    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
}
