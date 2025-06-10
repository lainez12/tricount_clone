/**
 * Crée et retourne le code HTML pour un indicateur de chargement.
 * @param {string} altText - Le texte alternatif pour l'image.
 * @param {number} size - La taille de l'image en pixels (largeur et hauteur).
 * @returns {string} Le code HTML de l'image de chargement.
 */
export function createLoadingIndicator(altText = "Chargement...", size = 20) {
    const imagePath = window.siteBase+ "../ressources/image/loading.gif";
    return `<img src="${imagePath}" alt="${altText}" style="width: ${size}px; height: auto;">`;
}