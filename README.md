
## Gérez vos dépenses de voyage entre amis sans stress !
### Notre outil simplifie le partage des coûts et le remboursement des dettes, pour que vous profitiez à 100% de vos aventures sans les soucis d'argent.
🚀✈️ #VoyagezLibre

<img src="https://webinfo.iutmontp.univ-montp2.fr/~lainezw/images/sae4/evenements.png" alt="evenements" width="1100"/>

## Amélioration de l'application

| Amélioration                                  | Détails techniques                                                                                 | Impact                                                       |
| --------------------------------------------- |----------------------------------------------------------------------------------------------------| ------------------------------------------------------------ |
| **Gestion des identifiants et mots de passe** | - Suppression du stockage en clair dans les cookies<br>                                            | Élimination du risque de vol de mots de passe via les cookies |
| **Protection contre l'injection SQL**         | - QueryBuilder avec requêtes préparées<br>- Exemple : `$stmt->execute([$email])` au lieu de concaténation | Prévention des attaques SQL (exfiltration/suppression de données) |
| **Protection XSS**                            | - Migration vers Twig (`{{ var }}`)<br>- Échappement automatique des variables                     | Blocage des scripts malveillants injectés                    |
| **Sécurisation des cookies**                  | - Remplacement de `serialize()` par `json_encode()`<br>- Attributs : secure, httponly, samesite=Strict | Protection contre CSRF et vol de session                     |
| **Régénération des IDs de session**           | - `session_regenerate_id(true)` après connexion/déconnexion                                        | Prévention de la fixation de session                         |
| **Vérification des autorisations**            | - Contrôle systématique des droits avant modification                                              | Empêche les accès non autorisés aux données                  |
| **Génération des codes secrets**              | - `bin2hex(random_bytes(16))` (32 caractères aléatoires)                                           | Tokens imprévisibles résistant aux attaques                  |
| **Configuration externalisée BDD**            | - Variables d'environnement au lieu de credentials en dur                                          | Suppression des données sensibles du code                    |
| **Hachage des mots de passe**                 | - `password_hash()` avec bcrypt + `password_verify()`                                              | Protection contre les rainbow tables                         |
| **Récupération de compte sécurisée**          | - Token aléatoire avec expiration envoyé par email                                                 | Limite la validité temporelle des liens                      |
| **Optimisation du schéma BDD**                | - Restructuration des tables : passage en 3e forme normal, création de trigger                     | suppression de redondances, amélioration de l'intégrité des données, modèle plus clair et maintenable, automatisation des contraintes et règles métier,  temps de réponse plus rapides |
| **Algorithme de calcul des dettes**           | - Complexité réduite de O( n²) à O( n log n) en JS                                                 | Calcul plus rapide pour nombreux participants, annulation des dettes réciproques |

## Application des TP
| Amélioration                                     | Détails techniques                                           | Impact                                                       |
| ------------------------------------------------ | ------------------------------------------------------------ | ------------------------------------------------------------ |
| **Refonte du routage**                           | - Système déclaratif de routes (`$router->add()`)            | Code plus organisé et maintenable                            |
| **Intégration de Twig**                          | - Templates avec héritage + échappement auto                 | Vues plus sûres et moins redondantes                         |
| **API REST sécurisée**                           | - Endpoints JWT + documentation Swagger                      | Intégration frontend facilitée                               |
| **Tests unitaires**                              | - Couverture 100% des services avec PHPUnit, utilisation de Mock | Détection précoce des régressions                            |
| **QueryBuilder**                                 | - Classe centralisée pour requêtes SQL                       | Réduction des erreurs et meilleure sécurité                  |
| **Architecture MVCS**                            | - Services découplés + interfaces                            | Meilleure testabilité et modularité                          |
| **Injection de dépendances**                     | - Conteneur DI pour la gestion des services                  | Découplage des composants                                    |
| **UI dynamique**                                 | - Validation AJAX + updates sans rechargement, Composant reactif | Expérience utilisateur fluide                                |
| **Intégration Brevo**                            | - API d'emailing automatisé (cURL/JSON)                      | Communication professionnelle                                |
| **Géolocalisation des dépenses (OpenStreetMap)** | - Intégration de Leaflet.js avec couche OSM<br>- Stockage des coordonnées (lat/lng) en BDD<br>- Affichage des marqueurs avec popup (montant/participants) | Visualisation spatiale des dépenses<br>Meilleure analyse des coûts par zone |
| **Docker multi-conteneurs**                      | - Apache/PHP 8.2 + MySQL 8.0 isolés                          | Environnement reproductible                                  |
| **CI/CD Docker**                                 | - Build auto + déploiement via compose                       | Livraison simplifiée                                         |
| **Injection des dépenses automatiques**          | fichier conteneur.yml                                        | centralisation de la configuration, facilite la maintenance & les tests |

## Schèma BD
<img src="https://webinfo.iutmontp.univ-montp2.fr/~lainezw/images/sae4/image.png" alt="schemabd" width="1100">

### Repartion du travaille :

- Antonin : Frontend JS, APIs.
- Corentin : PHP, Services, Exceptions.
- Sacha : Tests, Routes.
- Will : Repositories, Modele-BD, Organisation.

## Lien vers l'application
- [Lien site web](https://webinfo.iutmontp.univ-montp2.fr/~lainezw/sae4a-base/web/)

<img src="https://webinfo.iutmontp.univ-montp2.fr/~lainezw/images/sae4/details.png" alt="evenements" width="1100" />
