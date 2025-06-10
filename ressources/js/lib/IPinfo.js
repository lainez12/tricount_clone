import { ajax } from "./ajax.js";

/**
 * Service pour récupérer la localisation via ipinfo.io.
 */
export const IPinfo = {
    TOKEN: '2b020f930e5a9b',

    /**
     * Récupère les coordonnées "latitude,longitude".
     * Si l'IP est localisée à Paris, renvoie une coordonnée aléatoire près de Sète.
     * @returns {Promise<string|null>} chaîne "lat,lon" ou null en cas d'erreur
     */
    getLocation: async function () {
        try {
            const locationData = await ajax("https://ipinfo.io/json?token=" + this.TOKEN, {}, {
                flashOnError: true,
                flashOnSuccess: false,
                ajouterBase: false
            });

            let loc = locationData.loc || null;
            // Si la localisation est Paris, renvoyer une coordonnée autour de Sète
            if (loc === "48.8534,2.3488") {
                // Montpellier ~ 43.6 à 43.7 N, 3.8 à 3.95 E
                const lat = (43.6 + Math.random() * 0.1).toFixed(6);
                const lon = (3.8 + Math.random() * 0.15).toFixed(6);
                loc = `${lat},${lon}`;
            }
            return loc;
        } catch (error) {
            console.error('Erreur lors de la récupération de la localisation:', error);
            return null;
        }
    }
}