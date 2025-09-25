<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="boxicons/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="font-awesome/css/all.min.css">
    <link rel="stylesheet" href="styles/decision_ia.css">
    <title>Prise de décision de l'IA || Power Suite</title>
    <style>
        .logs-container {
            max-height: 600px;
            overflow-y: auto;
            margin-bottom: 20px;
            border-radius: 13px;
            background-color: #fff;
        }
        .logs-table {
            width: 100%;
            border-collapse: collapse;
        }
        .logs-table th, .logs-table td {
            padding: 12px 15px;
            text-align: left;
            font-size: 14px;
        }
        .logs-table th {
            background-color: #DFECFDFF;
            color: #333;
            font-weight: 600;
            text-transform: uppercase;
            position: sticky;
            top: 0;
            z-index: 1;
            border-bottom: 2px solid #e0e0e0;
        }
        .logs-table td {
            border-bottom: 1px solid #e0e0e0;
            color: #555;
        }
        .action-normal { color: #28a745; font-weight: 500; }
        .action-warning { color: #ffca2c; font-weight: 500; }
        .action-danger { color: #dc3545; font-weight: 500; }
        .action-info { color: #17a2b8; font-weight: 500; }
        .confidence-high { 
            color: #28a745; 
            font-weight: bold; 
        }
        .confidence-medium { 
            color: #007bff; 
            font-weight: bold; 
        }
        .details-link { 
            color: #007bff; 
            text-decoration: none; 
            font-size: 14px; 
        }
        .details-link:hover {
            text-decoration: underline;
        }
        .filter-container {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        .filter-container .btn {
            background-color: #fff;
            color: #333;
            font-size: 14px;
            padding: 5px 10px;
        }
        .filter-container .btn:hover {
            background-color: #00478DFF;
        }
        .filter-container .btn-primary {
            background-color: #007bff;
            border: none;
            color: #fff;
        }
        .stats-section {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-top: 20px;
        }
        .stats-card {
            flex: 1;
            padding: 15px;
            background-color: #fff;
            border-radius: 10px;
            text-align: center;
        }
        .stats-card h5 {
            font-size: 16px;
            color: #333;
            margin-bottom: 10px;
        }
        .progress-bar {
            height: 8px;
            background-color: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin: 13px 0;
        }
        .progress-fill {
            height: 100%;
            background-color: #28a745;
            transition: width 0.3s;
        }
        .stats-card p {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin: 5px 0;
        }
        h3 {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }
        .modal-content {
            border-radius: 10px;
        }
        .modal-header {
            background-color: #007bff;
            color: white;
        }
        .modal-body {
            padding: 20px;
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <section id="sidebar">
        <a href="#" class="brand" style="transform: translateX(10px);"><i class="fa-solid fa-bolt icon"></i>Power Suite</a>
        <ul class="side-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-table-columns icon"></i>Dashboard</a></li>
            <li><a href="grandeurs_mesurées.php"><i class="fa-solid fa-bolt icon"></i>Grandeur mesurées</a></li>
            <li><a href="graphiques.php"><i class="fa-solid fa-chart-line icon"></i> Graphiques</a></li>
            <li><a href="decision_ia.php" class="active"><i class="fa-solid fa-brain icon"></i>Décision IA</a></li>
            <li><a href="alertes.php"><i class="fa-solid fa-bell icon"></i>Alertes</a></li>
            <li><a href="configuration.php"><i class="fa-solid fa-gear icon"></i>Configuration</a></li>
            <li><a href="assistance.php"><i class="fa-solid fa-comment-nodes icon"></i>Assistance</a></li>
        </ul>
        <div class="ads">
			<div class="wrapper">
				<a href="inscription.php" class="btn-upgrade">
                    <i class="fa-solid fa-right-to-bracket"></i> <span>Déconnexion</span>
                </a>
				<p>Appuiez <span>ici</span> pour vous deconnecter<span>a chaque fois</span></p>
			</div>
		</div>
    </section>
    <!-- SIDEBAR -->

    <!-- NAVBAR -->
    <section id="content">
        <nav>
            <i class='bx bx-menu toggle-sidebar'></i>
            <form action="#">
                <div class="form-group">
                    <input type="text" placeholder="Search...">
                    <i class='bx bx-search icon'></i>
                </div>
            </form>
            <a href="alertes.php" class="nav-link" id="alertBell">
                <i class='bx bxs-bell icon'></i>
                <span class="badge" id="alertBadge"><?php echo $alertCount; ?></span>
            </a>
            <a href="decision_ia.php" class="nav-link">
                <i class='bx bxs-message-square-dots icon'></i>
                <span class="badge">8</span>
            </a>
            <span class="divider"></span>
            <div class="profile">
                <img src="images/img-12.jpg" alt="">
                <ul class="profile-link">
                    <li><a href="#"><i class='bx bxs-user-circle icon'></i> Profile</a></li>
                    <li><a href="inscription.php"><i class='bx bxs-log-out-circle'></i>Déconnexion</a></li>
                </ul>
            </div>
        </nav>
        <!-- NAVBAR -->

        <!-- MAIN -->
        <main>
            <h1 class="title">Décision de l'IA</h1>
            <ul class="breadcrumbs">
                <li><a href="#">Accueil</a></li>
				<li class="divider">/</li>
                <li><a href="#" class="active">Voir les différentes décision prise par l'IA et les inversions de source qui ont été fait</a></li>
            </ul>

            <div class="filter-container">
                <div class="dropdown">
                    <button class="btn dropdown-toggle" type="button" id="periodeFilter" data-bs-toggle="dropdown" aria-expanded="false">
                        Aujourd'hui
                    </button>
                    <ul class="dropdown-menu" aria-labelledby="periodeFilter">
                        <li><a class="dropdown-item" href="#" onclick="filterLogs('today')">Aujourd'hui</a></li>
                        <li><a class="dropdown-item" href="#" onclick="filterLogs('week')">Cette Semaine</a></li>
                        <li><a class="dropdown-item" href="#" onclick="filterLogs('month')">Mois passé</a></li>
                    </ul>
                </div>
                <div class="dropdown">
                    <button class="btn dropdown-toggle" type="button" id="timeFilter" data-bs-toggle="dropdown" aria-expanded="false">
                        Filtrer
                    </button>
                    <ul class="dropdown-menu" aria-labelledby="timeFilter">
                        <li><a class="dropdown-item" href="#" onclick="filterByTime('hour')">Par heure</a></li>
                        <li><a class="dropdown-item" href="#" onclick="filterByTime('minute')">Par minute</a></li>
                        <li><a class="dropdown-item" href="#" onclick="filterByTime('second')">Par seconde</a></li>
                        <li><a class="dropdown-item" href="#" onclick="filterByTime('30min')">Chaque 30 min</a></li>
                    </ul>
                </div>
                <button class="btn btn-primary" onclick="exportToPDF()">Exporter</button>
            </div>

            <div class="logs-container">
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>DATE ET HEURE</th>
                            <th>ACTION</th>
                            <th>DESCRIPTION</th>
                            <th>CONFIANCE</th>
                            <th>DÉTAILS</th>
                        </tr>
                    </thead>
                    <tbody id="logsTableBody">
                        <!-- Les logs seront insérés ici via PHP/JS -->
                    </tbody>
                </table>
            </div>

            <h3>Analyse des Performances de l'IA</h3>
            <div class="stats-section">
                <div class="stats-card">
                    <h5>Taux de Réussite</h5>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 96%;"></div>
                    </div>
                    <p>96%</p>
                    <a href="#" class="details-link">Voir les détails</a>
                </div>
                <div class="stats-card">
                    <h5>Temps de Réponse Moyen</h5>
                    <p>245 ms</p>
                    <a href="#" class="details-link">Voir les détails</a>
                </div>
                <div class="stats-card">
                    <h5>Performance du Système</h5>
                    <p>97 %</p>
                    <a href="#" class="details-link">Voir les détails</a>
                </div>
            </div>
        </main>
        <!-- MAIN -->
    </section>
    <!-- NAVBAR -->

    <!-- Modal pour les détails -->
    <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailsModalLabel">Détails du Log</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalBodyContent">
                    <!-- Contenu dynamique ici -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let lastClass = null;

        // Fonction pour charger les logs depuis la base de données
        async function loadLogs(period = 'today', timeFilter = null) {
            console.log(`Fetching logs with period=${period}, timeFilter=${timeFilter}`);
            try {
                const response = await fetch(`fetch_logs.php?period=${period}${timeFilter ? `&timeFilter=${timeFilter}` : ''}`);
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                const logs = await response.json();
                console.log('Logs received:', logs);

                const tbody = document.getElementById('logsTableBody');
                tbody.innerHTML = '';

                if (logs.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">Aucun log disponible.</td></tr>';
                    return;
                }

                logs.forEach(log => {
                    if (lastClass === log.classe && logs.indexOf(log) !== 0) return;
                    lastClass = log.classe;

                    const { action, level } = getAction(log.classe);
                    const description = getDescription(log.classe);

                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${log.date_enregistrement}</td>
                        <td class="action-${level}">${action}</td>
                        <td>${description}</td>
                        <td class="${log.confidence >= 95 ? 'confidence-high' : 'confidence-medium'}">${log.confidence}%</td>
                        <td><a href="#" class="details-link" onclick="showDetails('${log.date_enregistrement}', ${log.classe}, ${log.confidence})">Voir les détails</a></td>
                    `;
                    tbody.appendChild(row);
                });
            } catch (error) {
                console.error('Error fetching logs:', error);
                const tbody = document.getElementById('logsTableBody');
                tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">Erreur lors du chargement des logs.</td></tr>';
            }
        }

        // Fonction pour afficher les détails dans une pop-up
        function showDetails(date, classe, confidence) {
            const modalBody = document.getElementById('modalBodyContent');
            let content = '';

            switch (parseInt(classe)) {
                case 0:
                    content = `
                        <p><strong>Date :</strong> ${date}</p>
                        <p><strong>État :</strong> Système stable</p>
                        <p><strong>Confiance :</strong> ${confidence}%</p>
                        <p>Tous les paramètres sont dans les limites normales. Aucune intervention n'est requise.</p>
                    `;
                    break;
                case 1:
                    content = `
                        <p><strong>Date :</strong> ${date}</p>
                        <p><strong>État :</strong> Sous-tension détectée</p>
                        <p><strong>Confiance :</strong> ${confidence}%</p>
                        <p>Une sous-tension a été détectée. Le système a basculé vers une source de secours. Vérifiez la source principale et contactez le support si nécessaire.</p>
                    `;
                    break;
                case 2:
                    content = `
                        <p><strong>Date :</strong> ${date}</p>
                        <p><strong>État :</strong> Surtension détectée</p>
                        <p><strong>Confiance :</strong> ${confidence}%</p>
                        <p>Une surtension a été détectée. Le système a basculé vers une source de secours. Inspectez les équipements connectés pour éviter des dommages.</p>
                    `;
                    break;
                case 3:
                    content = `
                        <p><strong>Date :</strong> ${date}</p>
                        <p><strong>État :</strong> Surcharge détectée</p>
                        <p><strong>Confiance :</strong> ${confidence}%</p>
                        <p>Une surcharge a été détectée. Réduisez la charge connectée ou contactez un technicien pour une inspection.</p>
                    `;
                    break;
                case 4:
                    content = `
                        <p><strong>Date :</strong> ${date}</p>
                        <p><strong>État :</strong> Mauvais facteur de puissance</p>
                        <p><strong>Confiance :</strong> ${confidence}%</p>
                        <p>Un mauvais facteur de puissance a été détecté. Cela peut endommager le système. Ajoutez des correcteurs de facteur de puissance ou consultez un expert.</p>
                    `;
                    break;
                case 5:
                    content = `
                        <p><strong>Date :</strong> ${date}</p>
                        <p><strong>État :</strong> Anomalie de fréquence</p>
                        <p><strong>Confiance :</strong> ${confidence}%</p>
                        <p>Une anomalie de fréquence a été détectée. Le système a basculé vers une autre source. Vérifiez la stabilité du réseau.</p>
                    `;
                    break;
                case 6:
                    content = `
                        <p><strong>Date :</strong> ${date}</p>
                        <p><strong>État :</strong> Court-circuit détecté</p>
                        <p><strong>Confiance :</strong> ${confidence}%</p>
                        <p>Un court-circuit a été détecté. L'arrêt d’urgence a été activé. Éteignez le système et contactez immédiatement un électricien.</p>
                    `;
                    break;
                default:
                    content = `
                        <p><strong>Date :</strong> ${date}</p>
                        <p><strong>État :</strong> Inconnu</p>
                        <p><strong>Confiance :</strong> ${confidence}%</p>
                        <p>Aucun détail supplémentaire disponible.</p>
                    `;
            }

            modalBody.innerHTML = content;
            const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
            modal.show();
        }

        // Fonction pour définir les actions et niveaux selon la classe
        function getAction(classe) {
            switch (parseInt(classe)) {
                case 0: return { action: 'Aucune action', level: 'normal' };
                case 1: return { action: 'Inversion de source', level: 'warning' };
                case 2: return { action: 'Inversion de source', level: 'warning' };
                case 3: return { action: 'Alerte générée', level: 'danger' };
                case 4: return { action: 'Alerte générée', level: 'info' };
                case 5: return { action: 'Inversion de source', level: 'danger' };
                case 6: return { action: 'Arrêt d’urgence', level: 'danger' };
                default: return { action: 'Action inconnue', level: 'normal' };
            }
        }

        // Fonction pour définir les descriptions selon la classe
        function getDescription(classe) {
            switch (parseInt(classe)) {
                case 0: return 'Système normal. Aucune anomalie détectée.';
                case 1: return 'Sous-tension détectée ! Basculement vers la source disponible.';
                case 2: return 'Surtension détectée ! Basculement vers la source disponible.';
                case 3: return 'Surcharge détectée.';
                case 4: return 'Mauvais facteur de puissance ! Cela pourrait endommager le système.';
                case 5: return 'Anomalie de fréquence ! Basculement vers une autre source.';
                case 6: return 'Court-circuit détecté. Arrêt d’urgence automatique activé !';
                default: return 'Description inconnue.';
            }
        }

        // Fonction pour exporter le tableau en PDF avec TCPDF
        function exportToPDF() {
            const tbody = document.getElementById('logsTableBody');

            // Vérifier si le tableau contient des données
            if (tbody.innerHTML.includes('Aucun décision disponible')) {
                alert('Aucun tableau de décision à exporter !');
                return;
            }

            // Récupérer les données du tableau
            const rows = Array.from(tbody.children).map(row => {
                const level = row.cells[1].className.split('action-')[1] || 'normal';
                let actionColor;
                switch (level) {
                    case 'normal': actionColor = '#28a745'; break; // Vert
                    case 'warning': actionColor = '#ffca2c'; break; // Jaune
                    case 'danger': actionColor = '#dc3545'; break; // Rouge
                    case 'info': actionColor = '#17a2b8'; break; // Cyan
                    default: actionColor = '#CFCDCDFF';
                }

                const confidenceLevel = row.cells[3].className.includes('confidence-high') ? 'high' : 'medium';
                let confidenceColor = confidenceLevel === 'high' ? '#28a745' : '#007bff'; // Vert ou Bleu

                return {
                    date: row.cells[0].innerText,
                    action: row.cells[1].innerText,
                    actionColor: actionColor,
                    description: row.cells[2].innerText,
                    confidence: row.cells[3].innerText,
                    confidenceColor: confidenceColor
                };
            });

            // Envoyer les données au script PHP via AJAX
            fetch('generate_pdf.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ rows: rows })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur lors de la génération du PDF');
                }
                return response.blob();
            })
            .then(blob => {
                // Créer un lien pour télécharger le PDF
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'logs-ia.pdf';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
            })
            .catch(error => {
                console.error('Erreur lors de l\'exportation en PDF :', error);
                alert('Une erreur s\'est produite lors de l\'exportation en PDF. Vérifiez la console pour plus de détails.');
            });
        }

        // Filtrer les logs par période (Aujourd'hui, Semaine, Mois)
        function filterLogs(period) {
            document.getElementById('periodeFilter').innerText = {
                'today': 'Aujourd\'hui',
                'week': 'Cette Semaine',
                'month': 'Mois passé'
            }[period];
            loadLogs(period);
        }

        // Filtrer les logs par intervalle de temps
        function filterByTime(timeFilter) {
            document.getElementById('timeFilter').innerText = {
                'hour': 'Par heure',
                'minute': 'Par minute',
                'second': 'Par seconde',
                '30min': 'Chaque 30 min'
            }[timeFilter];
            loadLogs(document.getElementById('periodeFilter').innerText.toLowerCase().replace(' ', '_'), timeFilter);
        }

        // Charger les logs par défaut au démarrage
        window.onload = () => loadLogs();










				// SIDEBAR DROPDOWN
		const allDropdown = document.querySelectorAll('#sidebar .side-dropdown');
		const sidebar = document.getElementById('sidebar');

		allDropdown.forEach(item=> {
			const a = item.parentElement.querySelector('a:first-child');
			a.addEventListener('click', function (e) {
				e.preventDefault();

				if(!this.classList.contains('active')) {
					allDropdown.forEach(i=> {
						const aLink = i.parentElement.querySelector('a:first-child');

						aLink.classList.remove('active');
						i.classList.remove('show');
					})
				}

				this.classList.toggle('active');
				item.classList.toggle('show');
			})
		})





		// SIDEBAR COLLAPSE
		const toggleSidebar = document.querySelector('nav .toggle-sidebar');
		const allSideDivider = document.querySelectorAll('#sidebar .divider');

		if(sidebar.classList.contains('hide')) {
			allSideDivider.forEach(item=> {
				item.textContent = '-'
			})
			allDropdown.forEach(item=> {
				const a = item.parentElement.querySelector('a:first-child');
				a.classList.remove('active');
				item.classList.remove('show');
			})
		} else {
			allSideDivider.forEach(item=> {
				item.textContent = item.dataset.text;
			})
		}

		toggleSidebar.addEventListener('click', function () {
			sidebar.classList.toggle('hide');

			if(sidebar.classList.contains('hide')) {
				allSideDivider.forEach(item=> {
					item.textContent = '-'
				})

				allDropdown.forEach(item=> {
					const a = item.parentElement.querySelector('a:first-child');
					a.classList.remove('active');
					item.classList.remove('show');
				})
			} else {
				allSideDivider.forEach(item=> {
					item.textContent = item.dataset.text;
				})
			}
		})




		sidebar.addEventListener('mouseleave', function () {
			if(this.classList.contains('hide')) {
				allDropdown.forEach(item=> {
					const a = item.parentElement.querySelector('a:first-child');
					a.classList.remove('active');
					item.classList.remove('show');
				})
				allSideDivider.forEach(item=> {
					item.textContent = '-'
				})
			}
		})



		sidebar.addEventListener('mouseenter', function () {
			if(this.classList.contains('hide')) {
				allDropdown.forEach(item=> {
					const a = item.parentElement.querySelector('a:first-child');
					a.classList.remove('active');
					item.classList.remove('show');
				})
				allSideDivider.forEach(item=> {
					item.textContent = item.dataset.text;
				})
			}
		})




		// PROFILE DROPDOWN
		const profile = document.querySelector('nav .profile');
		const imgProfile = profile.querySelector('img');
		const dropdownProfile = profile.querySelector('.profile-link');

		imgProfile.addEventListener('click', function () {
			dropdownProfile.classList.toggle('show');
		})




		// MENU
		const allMenu = document.querySelectorAll('main .content-data .head .menu');

		allMenu.forEach(item=> {
			const icon = item.querySelector('.icon');
			const menuLink = item.querySelector('.menu-link');

			icon.addEventListener('click', function () {
				menuLink.classList.toggle('show');
			})
		})



		window.addEventListener('click', function (e) {
			if(e.target !== imgProfile) {
				if(e.target !== dropdownProfile) {
					if(dropdownProfile.classList.contains('show')) {
						dropdownProfile.classList.remove('show');
					}
				}
			}

			allMenu.forEach(item=> {
				const icon = item.querySelector('.icon');
				const menuLink = item.querySelector('.menu-link');

				if(e.target !== icon) {
					if(e.target !== menuLink) {
						if (menuLink.classList.contains('show')) {
							menuLink.classList.remove('show')
						}
					}
				}
			})
		})

    </script>

    <script>
         // Fonction pour mettre à jour le badge des alertes
        function updateAlertBadge() {
            fetch('get_alert_count.php')
                .then(response => response.json())
                .then(data => {
                    const badge = document.getElementById('alertBadge');
                    if (badge) {
                        badge.textContent = data.count > 0 ? '1' : '0'; // Afficher "1" s'il y a au moins un nouveau message
                        badge.style.display = data.count > 0 ? 'inline' : 'none';
                    }
                })
                .catch(error => console.error('Erreur lors de la récupération des alertes:', error));
        }

        // Mettre à jour toutes les 5 secondes (ajustable)
        setInterval(updateAlertBadge, 15000);

        // Mettre à jour au chargement initial
        window.addEventListener('load', updateAlertBadge);

        // Réinitialiser le badge après clic sur l'icône de la cloche
        document.getElementById('alertBell').addEventListener('click', function(event) {
            event.preventDefault(); // Empêche la redirection immédiate
            fetch('reset_alert_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const badge = document.getElementById('alertBadge');
                        if (badge) {
                            badge.textContent = '0';
                            badge.style.display = 'none';
                        }
                        // Rediriger vers alertes.php après réinitialisation
                        window.location.href = 'alertes.php';
                    }
                })
                .catch(error => console.error('Erreur lors de la réinitialisation:', error));
        });
    </script>
</body>
</html>