/**
 * Bibliothèque de réactivité minimale.
 *
 * But :
 *  - Permet de rendre un objet « réactif » via Proxy,
 *    de suivre les accès/lectures pour en déduire des dépendances,
 *    et de déclencher automatiquement des effets (fonctions) lorsque
 *    les propriétés de l’objet changent.
 *
 * Fonctionnement :
 *  1. reactive(obj, name) : 
 *       - Crée un Proxy qui intercepte get/set,
 *       - Stocke les dépendances entre propriétés et effets.
 *  2. applyAndRegister(effect) :
 *       - Exécute et enregistre les dépendances de l’effet.
 *  3. trigger(target, key) :
 *       - Relance tous les effets liés à target[key] après un set.
 *  4. startReactiveDom(root) : 
 *       - Parcourt le DOM à la recherche d’attributs data-*,
 *       - Lie événements, contenu, styles, etc. à l’état réactif.
 *
 * Utilisation :
 *  import { reactive, startReactiveDom } from './react.js';
 *  const state = reactive({ count: 0 }, 'state');
 *  // dans le DOM : <span data-textvar="state.count"></span>
 *  startReactiveDom();
 */

let objectByName = new Map();
let objetDependencies = new WeakMap(); // Stocke les dépendances pour chaque objet (WeakMap pour le garbage collector)
let registeringEffect = null; // Effet en cours d'enregistrement

/**
 * Applique un effet et enregistre ses dépendances réactives.
 * @param {Function} effect fonction d'effet à exécuter et enregistrer
 */
function applyAndRegister(effect){
    registeringEffect = effect; // mémorise l'effet en cours d'enregistrement
    effect(); // l'exécute
    registeringEffect = null; // réinitialise
}

/**
 * Enregistre la dépendance de l’effet courant sur la propriété ciblée.
 * @param {Object} target objet réactif
 * @param {string|symbol} key clé/propriété observée
 */
function registerEffect(target, key){
    // On vérifie si on a déjà des dépendances pour cet objet et cette clé
    if(!objetDependencies.get(target).has(key)){
        // Si non, on crée un nouveau Set pour stocker les effets
        objetDependencies.get(target).set(key, new Set());
    }
    // On ajoute l'effet en cours à la liste des effets dépendant de cette propriété
    objetDependencies.get(target).get(key).add(registeringEffect);
}

/**
 * Déclenche tous les effets liés à une propriété modifiée.
 * @param {Object} target objet réactif
 * @param {string|symbol} key clé/propriété modifiée
 */
function trigger(target, key){
    if(!objetDependencies.get(target) || !objetDependencies.get(target).has(key)){
        return; // Rien à faire si pas de dépendance
    }
    
    // exécute tous les effets qui dépendent de cette propriété
    for (let effect of objetDependencies.get(target).get(key)) {
        effect();
    }
}

/**
 * Rend un objet réactif en interceptant get/set via Proxy.
 * @param {Object} passiveObject objet source à rendre réactif
 * @param {string} name identifiant pour retrouver l’objet
 * @returns {Proxy<Object>} proxy réactif
 */
function reactive(passiveObject, name){
    // initialise la Map des dépendances pour cet objet
    objetDependencies.set(passiveObject, new Map());
    
    // crée un gestionnaire qui va surveiller les changements
    const handler = {
        get(target, key){
            // Si on est en train d'enregistrer un effet, on note la dépendance
            if(registeringEffect !== null)
                registerEffect(target, key);
            return target[key];  
        },
        set(target, key, value) {
            // met à jour la valeur dans l'objet original
            target[key] = value;
            // lance la mise à jour des effets qui dépendent de cette propriété
            trigger(target, key);
            // renvoie vrai pour dire que tout s'est bien passé
            return true;
        }
    };
    
    // enveloppe notre objet dans un proxy qui interceptera les modifications
    const reactiveObject = new Proxy(passiveObject, handler);
    
    // enregistre l'objet réactif (pas l'objet passif) dans notre registre
    objectByName.set(name, reactiveObject);
    
    return reactiveObject;
}

/**
 * Initialise la liaison DOM pour les attributs data-*, active les effets et handlers.
 * @param {Element|Document} [subDOM=document] racine pour la recherche des nœuds
 */
function startReactiveDom(subDOM = document){
    // Gestion des clics avec data-onclick
    for (let elementClickable of subDOM.querySelectorAll("[data-onclick]")){
        const [nomObjet, methode, argument] = elementClickable.dataset.onclick.split(/[.()]+/);
        elementClickable.addEventListener('click', (event) => {
            const objet = objectByName.get(nomObjet);
            objet[methode](argument);
        });
    }

    // Gestion des changements avec data-onchange (pour checkboxes, selects, etc.)
    for (let elementChangeable of subDOM.querySelectorAll("[data-onchange]")){
        if (!elementChangeable.dataset.onchange) {
            console.warn('Élément avec data-onchange mais dataset.onchange undefined:', elementChangeable);
            continue;
        }
        const [nomObjet, methode, argument] = elementChangeable.dataset.onchange.split(/[.()]+/);
        if (!objectByName.has(nomObjet)) {
            console.warn(`Objet "${nomObjet}" non trouvé pour data-onchange sur:`, elementChangeable);
            continue;
        }
        elementChangeable.addEventListener('change', (event) => {
            const objet = objectByName.get(nomObjet);
            if (argument && argument.trim() !== '') {
                objet[methode](argument);
            } else {
                objet[methode]();
            }
        });
    }

    // Gestion des textes dynamiques avec data-textfun (résultat d'une fonction)
    for (let el of subDOM.querySelectorAll("[data-textfun]")){
        const [obj, fun, arg] = el.dataset.textfun.split(/[.()]+/);
        applyAndRegister(()=>{
            el.textContent = objectByName.get(obj)[fun](arg);
        });
    }

    // Gestion des textes dynamiques avec data-textvar (valeur d'une propriété)
    for (let el of subDOM.querySelectorAll("[data-textvar]")){
        const [obj, prop] = el.dataset.textvar.split('.');
        applyAndRegister(()=>{
            el.textContent = objectByName.get(obj)[prop];
        });
    }

    // Gestion du HTML dynamique avec data-htmlfun (résultat d'une fonction)
    for (let el of subDOM.querySelectorAll("[data-htmlfun]")){
        const [obj, fun, arg] = el.dataset.htmlfun.split(/[.()]+/);
        applyAndRegister(()=>{
            const newContent = objectByName.get(obj)[fun](arg);
            el.innerHTML = newContent;
            // applique la réactivité aux nouveaux éléments insérés
            startReactiveDom(el);
        });
    }

    // Gestion du HTML dynamique avec data-htmlvar (valeur d'une propriété)
    for (let el of subDOM.querySelectorAll("[data-htmlvar]")){
        const [obj, prop] = el.dataset.htmlvar.split('.');
        applyAndRegister(()=>{
            const newContent = objectByName.get(obj)[prop];
            el.innerHTML = newContent;
            // applique la réactivité aux nouveaux éléments insérés
            startReactiveDom(el);
        });
    }

    // Gestion des styles dynamiques avec data-stylefun
    for (let el of subDOM.querySelectorAll("[data-stylefun]")){
        const [obj, fun, arg] = el.dataset.stylefun.split(/[.()]+/);
        applyAndRegister(()=>{
            // suppose que la fonction nous renvoie un objet avec les styles à appliquer
            const styleObj = objectByName.get(obj)[fun](arg);
            Object.assign(el.style, styleObj);
        });
    }

    // Gestion des sources dynamiques avec data-srcvar
    for (let el of subDOM.querySelectorAll("[data-srcvar]")){
        const [obj, prop] = el.dataset.srcvar.split('.');
        applyAndRegister(()=>{
            el.src = objectByName.get(obj)[prop];
        });
    }

    // Gestion des entrées réactives avec data-reactive-input
    for (let el of subDOM.querySelectorAll("[data-reactive-input]")){
        if (!el.dataset.reactiveInput) {
            console.warn('Élément avec data-reactive-input mais dataset.reactiveInput undefined:', el);
            continue;
        }
        const [obj, prop] = el.dataset.reactiveInput.split('.');
        // Vérifier que l'objet existe
        if (!objectByName.has(obj)) {
            console.warn(`Objet "${obj}" non trouvé pour data-reactive-input sur:`, el);
            continue;
        }
        // Initialiser l'input avec la valeur actuelle
        applyAndRegister(()=>{
            const objectValue = objectByName.get(obj)[prop];
            el.value = objectValue !== null && objectValue !== undefined ? objectValue : '';
        });
        // Mettre à jour la variable quand l'input change
        el.addEventListener('input', (event) => {
            objectByName.get(obj)[prop] = el.value;
        });
    }

    // Gestion des classes dynamiques avec data-classfun
    for (let el of subDOM.querySelectorAll("[data-classfun]")){
        const [obj, fun, arg] = el.dataset.classfun.split(/[.()]+/);
        applyAndRegister(()=>{
            // suppose que la fonction renvoie un objet avec les classes à ajouter/supprimer
            const classesObj = objectByName.get(obj)[fun](arg);
            for (let className in classesObj) {
                if (classesObj[className]) {
                    el.classList.add(className);
                } else {
                    el.classList.remove(className);
                }
            }
        });
    }

    // Gestion des actions à exécuter une seule fois au chargement avec data-onload
    for (let el of subDOM.querySelectorAll("[data-onload]")){
        // Vérifier si l'élément n'a pas déjà été traité
        if (!el.hasAttribute('data-onload-executed')) {
            const [obj, fun, arg] = el.dataset.onload.split(/[.()]+/);
            
            // Marquer l'élément comme traité AVANT d'exécuter la fonction
            el.setAttribute('data-onload-executed', 'true');
            
            // Fonction pour exécuter l'action (avec support async)
            const executerAction = async () => {
                try {
                    const objet = objectByName.get(obj);
                    if (objet && typeof objet[fun] === 'function') {
                        // Gérer les fonctions avec ou sans argument
                        let resultat;
                        if (arg && arg.trim() !== '') {
                            resultat = objet[fun](arg);
                        } else {
                            resultat = objet[fun]();
                        }
                        
                        // Attendre si c'est une Promise
                        if (resultat && typeof resultat.then === 'function') {
                            await resultat;
                        }
                    } else {
                        console.error(`Fonction non trouvée: ${obj}.${fun}`);
                        // Enlever le marqueur pour permettre une nouvelle tentative
                        el.removeAttribute('data-onload-executed');
                    }
                } catch (error) {
                    console.error(`Erreur lors de l'exécution de data-onload:`, error);
                    // Enlever le marqueur en cas d'erreur pour permettre une nouvelle tentative
                    el.removeAttribute('data-onload-executed');
                }
            };

            executerAction();
        }
    }

    // Gestion des attributs disabled dynamiques avec data-disabled (attribut de la classe)
    for (let el of subDOM.querySelectorAll('[data-disabled]')) {
        const [obj, prop] = el.dataset.disabled.split('.');
        applyAndRegister(() => {
            const shouldDisable = objectByName.get(obj)[prop];
            if (shouldDisable) {
                el.setAttribute('disabled', 'disabled');
                if (el.tagName === 'A') {
                    el.classList.add('is-disabled');
                    el.addEventListener('click', preventLink, true);
                }
            } else {
                el.removeAttribute('disabled');
                if (el.tagName === 'A') {
                    el.classList.remove('is-disabled');
                    el.removeEventListener('click', preventLink, true);
                }
            }
        });
    }
    function preventLink(e) {
        e.preventDefault();
        e.stopPropagation();
    }
}

export {applyAndRegister, reactive, startReactiveDom};