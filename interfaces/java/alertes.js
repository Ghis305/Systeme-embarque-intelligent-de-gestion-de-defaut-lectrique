const activation = document.getElementById("activation");
    const source1 = document.getElementById("source1");
    const source2 = document.getElementById("source2");
    const arretUrgence = document.getElementById("arretUrgence");

    function envoyerEtat(nom, etat) {
        fetch('alertes.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ nom, etat })
        })
        .then(response => response.json())
        .then(data => console.log(`État de ${nom} envoyé:`, data))
        .catch(error => console.error('Erreur fetch:', error));
    }

    function reinitialiserBoutons() {
        activation.checked = false;
        source1.checked = false;
        source2.checked = false;
        envoyerEtat("activation", 0);
        envoyerEtat("source1", 0);
        envoyerEtat("source2", 0);
    }

    // Gestion arrêt d'urgence
    arretUrgence.addEventListener("change", () => {
        if (arretUrgence.checked) {
            // Arrêt total
            reinitialiserBoutons();

            // Désactiver tous les autres boutons
            activation.disabled = true;
            source1.disabled = true;
            source2.disabled = true;

            envoyerEtat("arretUrgence", 1);
        } else {
            // Réactivation possible
            activation.disabled = false;
            envoyerEtat("arretUrgence", 0);
        }
    });

    // Gestion Activation manuelle
    activation.addEventListener("change", () => {
        const active = activation.checked;

        if (active) {
            // Bloquer arrêt d'urgence
            arretUrgence.checked = false;
            arretUrgence.disabled = true;
            envoyerEtat("arretUrgence", 0);

            // Activer sources
            source1.disabled = false;
            source2.disabled = false;
        } else {
            // Réactiver arrêt d'urgence
            arretUrgence.disabled = false;

            // Réinitialiser sources
            source1.checked = false;
            source2.checked = false;
            envoyerEtat("source1", 0);
            envoyerEtat("source2", 0);

            source1.disabled = true;
            source2.disabled = true;
        }

        envoyerEtat("activation", active ? 1 : 0);
    });

    // Source 1
    source1.addEventListener("change", () => {
        if (source1.checked) {
            source2.checked = false;
            envoyerEtat("source2", 0);
        }
        envoyerEtat("source1", source1.checked ? 1 : 0);
    });

    // Source 2
    source2.addEventListener("change", () => {
        if (source2.checked) {
            source1.checked = false;
            envoyerEtat("source1", 0);
        }
        envoyerEtat("source2", source2.checked ? 1 : 0);
    });

    // Initialisation : désactiver les sources au démarrage
    window.addEventListener("DOMContentLoaded", () => {
        if (!activation.checked) {
            source1.disabled = true;
            source2.disabled = true;
        }

        if (arretUrgence.checked) {
            activation.disabled = true;
            source1.disabled = true;
            source2.disabled = true;
        }

        // Activation automatique arrêt d'urgence si classe 6
	const derniereClasse = <?= $derniereClasse ?>;
	if (derniereClasse === 6) {
		arretUrgence.checked = true;
		activation.checked = false;
		source1.checked = false;
		source2.checked = false;

		activation.disabled = true;
		source1.disabled = true;
		source2.disabled = true;

		envoyerEtat("activation", 0);
		envoyerEtat("source1", 0);
		envoyerEtat("source2", 0);
		envoyerEtat("arretUrgence", 1);
	}
	});