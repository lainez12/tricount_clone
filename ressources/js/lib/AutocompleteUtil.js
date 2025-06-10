/**
 * Classe utilitaire pour gérer l'autocomplétion
 */
export class AutocompleteUtil {
    constructor(options = {}) {
        this.suggestionsContainerId = options.suggestionsContainerId || 'suggestions-list';
        this.minChars = options.minChars || 1;
        this.debounceDelay = options.debounceDelay || 300;
        this.debounceTimeout = null;
    }

    /**
     * Initialise l'autocomplétion sur un champ
     */
    init(input, searchCallback, onSelectCallback) {
        input.addEventListener('input', (event) => {
            this.handleInput(event, searchCallback, onSelectCallback);
        });

        // Ferme les suggestions si on clique ailleurs
        document.addEventListener('click', (event) => {
            if (!input.contains(event.target) && !this.getSuggestionsContainer()?.contains(event.target)) {
                this.hideSuggestions();
            }
        });
    }

    /**
     * Gère la saisie avec debounce
     */
    handleInput(event, searchCallback, onSelectCallback) {
        const value = event.target.value.trim();

        if (this.debounceTimeout) {
            clearTimeout(this.debounceTimeout);
        }

        if (value.length < this.minChars) {
            this.hideSuggestions();
            return;
        }

        this.debounceTimeout = setTimeout(async () => {
            try {
                const suggestions = await searchCallback(value);
                this.displaySuggestions(suggestions, event.target, onSelectCallback);
            } catch (error) {
                console.error('Erreur lors de la recherche:', error);
                this.hideSuggestions();
            }
        }, this.debounceDelay);
    }

    /**
     * Affiche les suggestions
     */
    displaySuggestions(suggestions, input, onSelectCallback) {
        const container = this.getSuggestionsContainer();
        if (!container) {
            console.warn(`Container de suggestions '${this.suggestionsContainerId}' non trouvé`);
            return;
        }

        container.innerHTML = '';

        if (!suggestions || suggestions.length === 0) {
            this.hideSuggestions();
            return;
        }

        if (suggestions.error || !suggestions || suggestions.length === 0) {
            container.innerHTML = `<p class="suggestion-item">Aucune suggestion trouvée</p>`;
            return;
        }

        container.style.display = 'block';

        suggestions.forEach(suggestion => {
            if (!suggestion) return;

            const suggestionElement = this.createSuggestionElement(suggestion, input, onSelectCallback);
            container.appendChild(suggestionElement);
        });
    }

    /**
     * Crée un élément de suggestion
     */
    createSuggestionElement(suggestion, input, onSelectCallback) {
        const element = document.createElement('p');
        element.className = 'suggestion-item';
        element.style.cursor = 'pointer';
        element.style.padding = '8px';
        element.style.borderBottom = '1px solid #eee';
        
        // Si la suggestion est un objet, on utilise une méthode pour l'afficher
        const displayText = this.formatSuggestion(suggestion);
        element.textContent = displayText;

        element.addEventListener('click', () => {
            if (onSelectCallback) {
                onSelectCallback(suggestion, input);
            } else {
                // Comportement par défaut
                input.value = displayText;
            }
            this.hideSuggestions();
        });

        element.addEventListener('mouseenter', () => {
            element.style.backgroundColor = '#f5f5f5';
        });

        element.addEventListener('mouseleave', () => {
            element.style.backgroundColor = 'transparent';
        });

        return element;
    }

    /**
     * Formate l'affichage d'une suggestion
     * À surcharger si nécessaire
     */
    formatSuggestion(suggestion) {
        if (typeof suggestion === 'string') {
            return suggestion;
        }
        
        // Pour les utilisateurs avec nom et prénom
        if (suggestion.nom && suggestion.prenom) {
            return `${suggestion.prenom} ${suggestion.nom}`;
        }
        
        // Pour les objets avec une propriété 'name' ou 'title'
        if (suggestion.name) return suggestion.name;
        if (suggestion.title) return suggestion.title;
        if (suggestion.titre) return suggestion.titre;
        
        return suggestion.toString();
    }

    /**
     * Cache les suggestions
     */
    hideSuggestions() {
        const container = this.getSuggestionsContainer();
        if (container) {
            container.style.display = 'none';
            container.innerHTML = '';
        }
    }

    /**
     * Récupère le container des suggestions
     */
    getSuggestionsContainer() {
        return document.getElementById(this.suggestionsContainerId);
    }

    /**
     * Méthode statique pour créer rapidement une autocomplétion
     */
    static create(input, searchCallback, options = {}) {
        const autocomplete = new AutocompleteUtil(options);
        autocomplete.init(input, searchCallback, options.onSelect);
        return autocomplete;
    }
}
