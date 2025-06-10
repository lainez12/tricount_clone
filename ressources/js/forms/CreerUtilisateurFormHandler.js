import { FormHandler } from '../lib/FormHandler.js';

/**
 * Gestionnaire pour le formulaire de création d’utilisateur.
 * - Valide en temps réel les champs (login, email, nom, prénom, mot de passe)
 * - Affiche les erreurs sous chaque champ
 * - Active/désactive le bouton de soumission selon l’état du formulaire
 */
export class CreerUtilisateurFormHandler extends FormHandler {
    constructor() {
        super('#form_creer_utilisateur');
        this.errors = {};
        this.debounceTimeout = null;
        this.debounceDelay = 300;
    }

    handleInput(event) {
        const input = event.target;
        const form = input.form;

        // Valider le champ modifié
        this.validateField(input);

        // Valider l'ensemble du formulaire
        this.validateForm(form);
    }

    validateField(input) {
        const fieldName = input.name;
        const value = input.value.trim();
        const errorContainer = this.getOrCreateErrorContainer(input);

        // Effacer les erreurs précédentes pour ce champ
        delete this.errors[fieldName];
        errorContainer.textContent = '';
        errorContainer.classList.add('is-hidden');
        input.classList.remove('is-danger');

        switch (fieldName) {
            case 'login':
                this.validateLogin(input, value);
                break;
            case 'email':
                this.validateEmail(input, value);
                break;
            case 'prenom':
                this.validatePrenom(input, value);
                break;
            case 'nom':
                this.validateNom(input, value);
                break;
            case 'mdp':
                this.validatePassword(input, value);
                this.validatePasswordMatch(input.form);
                break;
            case 'mdp2':
                this.validatePasswordConfirm(input, value);
                this.validatePasswordMatch(input.form);
                break;
        }
    }

    validateLogin(input, value) {
        if (!value) {
            this.addError(input, 'Le nom d\'utilisateur est obligatoire');
        } else if (value.length < 3) {
            this.addError(input, 'Le nom d\'utilisateur doit contenir au moins 3 caractères');
        } else if (value.length > 30) {
            this.addError(input, 'Le nom d\'utilisateur ne peut pas dépasser 30 caractères');
        }
        else {

            if (this.debounceTimeout) {
                clearTimeout(this.debounceTimeout);
            }

            this.debounceTimeout = setTimeout(async () => {
                fetch(window.apiBase + `utilisateurs/${encodeURIComponent(value)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (Object.keys(data).length > 0) {
                            this.addError(input, 'Ce nom d\'utilisateur est déjà utilisé');
                        }
                    })
            }, this.debounceDelay);

        }
    }

    validateEmail(input, value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!value) {
            this.addError(input, 'L\'email est obligatoire');
        } else if (!emailRegex.test(value)) {
            this.addError(input, 'Format d\'email invalide');
        } else if (value.length > 255) {
            this.addError(input, 'L\'email ne peut pas dépasser 255 caractères');
        }
        else {

            if (this.debounceTimeout) {
                clearTimeout(this.debounceTimeout);
            }

            this.debounceTimeout = setTimeout(async () => {
                fetch(window.apiBase + `utilisateurs/email/${encodeURIComponent(value)}`)
                    .then(response => response.json())
                    .then(data => {
                        console.log(data);
                        if (data.email) {
                            this.addError(input, 'Ce mail est déjà utilisé');
                        }
                    })

            }, this.debounceDelay);
        }
    }

    validatePrenom(input, value) {
        if (!value) {
            this.addError(input, 'Le prénom est obligatoire');
        } else if (value.length < 1) {
            this.addError(input, 'Le prénom doit contenir au moins 1 caractère');
        } else if (value.length > 30) {
            this.addError(input, 'Le prénom ne peut pas dépasser 30 caractères');
        }
    }

    validateNom(input, value) {
        if (!value) {
            this.addError(input, 'Le nom est obligatoire');
        } else if (value.length < 1) {
            this.addError(input, 'Le nom doit contenir au moins 1 caractère');
        } else if (value.length > 30) {
            this.addError(input, 'Le nom ne peut pas dépasser 30 caractères');
        }
    }

    validatePassword(input, value) {
        const passwordRegex = /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{6,50}$/;
        if (!value) {
            this.addError(input, 'Le mot de passe est obligatoire');
        } else if (value.length < 6) {
            this.addError(input, 'Le mot de passe doit contenir au moins 6 caractères');
        } else if (value.length > 50) {
            this.addError(input, 'Le mot de passe ne peut pas dépasser 50 caractères');
        } else if (!passwordRegex.test(value)) {
            this.addError(input, 'Le mot de passe doit contenir au moins une minuscule, une majuscule, un chiffre et un caractère spécial');
        }
    }

    validatePasswordConfirm(input, value) {
        if (!value) {
            this.addError(input, 'La confirmation du mot de passe est obligatoire');
        }
    }

    validatePasswordMatch(form) {
        const mdp1 = form.elements.mdp.value;
        const mdp2 = form.elements.mdp2.value;
        const mdp2Input = form.elements.mdp2;

        if (mdp1 && mdp2 && mdp1 !== mdp2) {
            this.addError(mdp2Input, 'Les mots de passe ne correspondent pas');
        }
    }

    validateForm(form) {
        const submitButton = form.querySelector('button[type="submit"]');
        const hasErrors = Object.keys(this.errors).length > 0;

        const requiredFields = ['login', 'email', 'prenom', 'nom', 'mdp', 'mdp2'];
        const allFieldsFilled = requiredFields.every(fieldName => {
            const field = form.elements[fieldName];
            return field && field.value.trim() !== '';
        });

        submitButton.disabled = hasErrors || !allFieldsFilled;
    }

    addError(input, message) {
        this.errors[input.name] = message;
        input.classList.add('is-danger');

        const errorContainer = this.getOrCreateErrorContainer(input);
        errorContainer.textContent = message;
        errorContainer.classList.remove('is-hidden');
    }

    getOrCreateErrorContainer(input) {
        const fieldDiv = input.closest('.field');
        let errorContainer = fieldDiv.querySelector('.help.is-danger');

        if (!errorContainer) {
            errorContainer = document.createElement('p');
            errorContainer.className = 'help is-danger is-hidden';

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

    handleSubmit(event) {
        event.preventDefault();
        const form = event.target;

        // Valider tous les champs avant soumission
        const inputs = form.querySelectorAll('input[required]');
        inputs.forEach(input => this.validateField(input));

        this.validateForm(form);

        if (Object.keys(this.errors).length === 0) {
            form.submit();
        }

        if (this.debounceTimeout) {
            clearTimeout(this.debounceTimeout);
            this.debounceTimeout = null;
        }
    }
}
