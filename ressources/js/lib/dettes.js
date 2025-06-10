export function calculerDettes(depenses) {
    // Étape 1: Calculer les soldes bruts pour chaque utilisateur
    const soldes = {};

    for (const depense of depenses) {
        const payeur = depense.payeur.login;
        const participants = depense.participants.map(p => p.login);
        const montant = depense.montant;
        const n = participants.length;

        if (n === 0) continue; // Éviter la division par zéro

        const part = montant / n;

        // Mise à jour du solde du payeur
        soldes[payeur] = (soldes[payeur] || 0) + montant;

        // Mise à jour des soldes des participants
        for (const participant of participants) {
            soldes[participant] = (soldes[participant] || 0) - part;
        }
    }

    // Étape 2: Simplification des dettes
    const transactions = [];
    const soldesCopie = {...soldes};

    while (true) {
        // Filtrer les soldes non nuls (avec une tolérance pour les erreurs d'arrondi)
        const nonZero = Object.entries(soldesCopie)
            .filter(([_, solde]) => Math.abs(solde) > 0.01);

        if (nonZero.length === 0) break;

        // Trouver le créancier et le débiteur
        const crediteur = nonZero.reduce((max, current) =>
            current[1] > max[1] ? current : max);
        const debiteur = nonZero.reduce((min, current) =>
            current[1] < min[1] ? current : min);

        const montant = Math.min(crediteur[1], -debiteur[1]);

        transactions.push({
            de: debiteur[0],
            a: crediteur[0],
            montant: parseFloat(montant.toFixed(2))
        });

        // Mettre à jour les soldes
        soldesCopie[crediteur[0]] -= montant;
        soldesCopie[debiteur[0]] += montant;
    }

    // Étape 3: Construction du résultat final
    const resultat = {};
    for (const user of Object.keys(soldes)) {
        resultat[user] = [];
    }

    for (const t of transactions) {
        const debiteur = t.de;
        const crediteur = t.a;
        const montant = t.montant;

        resultat[debiteur].push({
            envers: crediteur,
            montant: montant
        });
    }

    return resultat;
}

/*
function runAllTests() {
    const tests = [
        { name: "Cas 1 - Paiement par une seule personne", depenses: depenses1 },
        { name: "Cas 2 - Tout le monde paie à part égale", depenses: depenses2 },
        { name: "Cas 3 - Un utilisateur ne participe jamais", depenses: depenses3 },
        { name: "Cas 4 - 0 Participants", depenses: depenses4 },
        { name: "Cas 5 - Le payeur ne particpe pas", depenses: depenses5 },
        { name: "Cas 6 - Le payeur particpe ", depenses: depenses6 }
    ];

    for (const { name, depenses } of tests) {
        console.log("------", name, "------");
        const resultat = calculerDettes(depenses);
        console.log(JSON.stringify(resultat, null, 2));
        console.log("\n");
    }
}

// Données des tests
const depenses1 = [
    { payeur: { login: "alice" }, participants: [{ login: "alice" }, { login: "bob" }, { login: "carol" }], montant: 120 }
];

const depenses2 = [
    { payeur: { login: "alice" }, participants: [{ login: "alice" }, { login: "bob" }], montant: 50 },
    { payeur: { login: "bob" }, participants: [{ login: "alice" }, { login: "bob" }], montant: 50 }
];

const depenses3 = [
    { payeur: { login: "alice" }, participants: [{ login: "alice" }, { login: "bob" }], montant: 60 },
    { payeur: { login: "bob" }, participants: [{ login: "bob" }, { login: "carol" }], montant: 30 }
];

const depenses4 = [
    { payeur: { login: "alice" }, participants: [], montant: 100 }
];

const depenses5 = [
    { payeur: { login: "alice" }, participants: [{ login: "bob" }, { login: "carol" },], montant: 100 }
];

const depenses6 = [
    { payeur: { login: "alice" }, participants: [{ login: "bob" }, { login: "carol" }], montant: 100 }
];



// Lancement des tests
runAllTests();*/

