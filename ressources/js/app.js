import { startReactiveDom } from './lib/react.js';
import evenement from './components/evenement.js'

import { CreerEvenementFormHandler } from './forms/CreerEvenementFormHandler.js';
import { AjouterUtilisateurFormHandler } from './forms/AjouterUtilisateurFormHandler.js';
import { ModifierTitreFormHandler } from './forms/ModifierTitreFormHandler.js';
import { CreerUtilisateurFormHandler } from './forms/CreerUtilisateurFormHandler.js';
import { ModifierMontantDepenseFormHandler } from './forms/ModifierMontantDepenseFormHandler.js';
import { ModifierTitreDepenseFormHandler } from './forms/ModifierTitreDepenseFormHandler.js';
import { UpdateUtilisateurFormHandler } from './forms/UpdateUtilisateurFormHandler.js';

document.addEventListener('DOMContentLoaded', async () => {

  startReactiveDom(); 
  new CreerEvenementFormHandler();
  new AjouterUtilisateurFormHandler();
  new ModifierTitreFormHandler();
  new CreerUtilisateurFormHandler();
  new ModifierMontantDepenseFormHandler();
  new ModifierTitreDepenseFormHandler();
  new UpdateUtilisateurFormHandler();
  
  console.log('Application chargée !');
});