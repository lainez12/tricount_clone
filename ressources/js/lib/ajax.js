/**
 * Requêtes AJAX avec gestion des messages flash.
 * @param {string} url URL de la requête
 * @param {object} [options] options pour fetch
 * @param {object} [flashCfg] configuration des flashs : flashOnError, flashOnSuccess, successMessage, errorMessage
 * @returns {Promise<any>} données JSON
 * @throws {Error} Erreur réseau ou si la réponse n'est pas OK
 */
export async function ajax(url, options = {}, { flashOnError = true, flashOnSuccess = false, successMessage = '', errorMessage = '', ajouterBase = true } = {}) {
    const container = document.getElementById('flashes-container');
    
    // Utiliser apiBase défini dans base.html.twig, avec fallback
    const baseUrl = window.apiBase
    
    let response;
    try {
        if (ajouterBase)
            response = await fetch(baseUrl + url, options);
        else
            response = await fetch(url, options);
    } catch (networkError) {
        console.error('Network error:', networkError);
        if (flashOnError && container) {
            showFlash('Erreur réseau', 'danger', container);
        }
        throw networkError;
    }

    let data;
    try {
        data = await response.json();
    } catch (e) {
        data = null;
    }

    if (!response.ok) {
        let msg = errorMessage;
        if (data && (data.error || data.message)) {
            msg = data.error || data.message;
        } else if (!msg) {
            msg = response.statusText || `Erreur ${response.status}`;
        }
        console.log('Error response:', response.status, msg);
        if (flashOnError && container) {
            console.log('Showing error flash message:', msg);
            showFlash(msg, 'danger', container);
        }
        throw new Error(msg);
    }

    if (flashOnSuccess && container && successMessage) {
        showFlash(successMessage, 'success', container);
    }
    return data;
}

/**
 * Affiche un message flash, évite les doublons et supprime automatiquement après un délai.
 * @param {string} message texte du message
 * @param {string} [type='danger'] type de message (danger | success)
 * @param {Element} container conteneur des messages flash
 */
function showFlash(message, type = 'danger', container) {

    // Vérifie si un message identique est déjà affiché
    const existingMessages = container.querySelectorAll('.flash, .flashes');
    for (const existingMessage of existingMessages) {
        // Récupère le texte (ignore le bouton de suppression)
        const existingText = existingMessage.childNodes[0].nodeValue.trim();
        // Vérifie la classe de type
        const existingType = existingMessage.classList.contains(`flashes-${type}`);
        
        if (existingText === message && existingType) {
            console.log('Message flash déjà affiché :', message, type);
            return;
        }
    }
    
    const flashElement = document.createElement('span');
    // Utilise les deux classes pour compatibilité
    flashElement.className = `flash flashes flashes-${type}`;
    flashElement.innerHTML = `
        ${message}
        <button class="delete"></button>
    `;
    
    // les plus récents en premier
    if (container.firstChild) {
        container.insertBefore(flashElement, container.firstChild);
    } else {
        container.appendChild(flashElement);
    }
    
    console.log('Flash ajouté au conteneur');
    
    // Force le recalcul du layout pour que l’animation se déclenche
    void flashElement.offsetWidth;
    
    // Ajoute la suppression au clic du bouton
    const deleteButton = flashElement.querySelector('.delete');
    deleteButton.addEventListener('click', () => {
        if (flashElement.parentNode) {
            flashElement.parentNode.removeChild(flashElement);
        }
    });
    
    // Suppression automatique après 5s
    setTimeout(() => {
        if (flashElement.parentNode) {
            flashElement.parentNode.removeChild(flashElement);
        }
    }, 5000);
}

export function baseUrl() {
    return window.siteBase || '';
}
