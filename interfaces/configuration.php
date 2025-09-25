<?php
// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "interface_inverseur");
if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
}


// Liste des conditions
$conditions = ["Normal", "Surtension", "Sous-tension", "Surcharge", "Mauvais FP", "Anomalie fréquence", "Court-circuit"];

// Couleurs Bootstrap associées (avec deux couleurs hexadécimales : [0] pour plage_inferieure, [1] pour plage_superieure, [2] pour la classe Bootstrap du tableau)
$colors = [
    "Normal" => ["#2ecc71", "#28a745", "table-success"], // Vert clair et vert
    "Surtension" => ["#f1c40f", "#ffc107", "table-warning"], // Jaune clair et jaune
    "Sous-tension" => ["#3498db", "#007bff", "table-primary"], // Bleu clair et bleu
    "Surcharge" => ["#e74c3c", "#dc3545", "table-danger"], // Rouge clair et rouge
    "Mauvais FP" => ["#95a5a6", "#6c757d", "table-secondary"], // Gris clair et gris
    "Anomalie fréquence" => ["#1abc9c", "#17a2b8", "table-info"], // Cyan clair et cyan
    "Court-circuit" => ["#7f8c8d", "#F3F4F5FF", "table-dark"] // Gris clair et gris foncé
];

// Récupérer les données de la table configuration
$data = [];
foreach ($conditions as $condition) {
    $stmt = $conn->prepare("SELECT grandeur, plage_inferieure, plage_superieure FROM configuration WHERE condition_nom = ?");
    $stmt->bind_param("s", $condition);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $data[$condition][] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href='boxicons/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="font-awesome/css/all.min.css">
    <link rel="stylesheet" href="styles/configuration.css">
	<script src="java/apexcharts.min.js"></script>
    <title>Configuration des données || Power Suite</title>
</head>
<body>
    <!-- SIDEBAR -->
    <section id="sidebar" class="sidebar">
        <a href="#" class="brand" style="transform: translateX(10px);"><i class="fa-solid fa-bolt icon"></i>Power Suite</a>
        <ul class="side-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-table-columns icon"></i>Dashboard</a></li>
            <li><a href="grandeurs_mesurées.php"><i class="fa-solid fa-bolt icon"></i>Grandeur mesurées</a></li>
            <li><a href="graphiques.php"><i class="fa-solid fa-chart-line icon"></i> Graphiques</a></li>
            <li><a href="decision_ia.php"><i class="fa-solid fa-brain icon"></i>Décision IA</a></li>
            <li><a href="alertes.php"><i class="fa-solid fa-bell icon"></i>Alertes</a></li>
            <li><a href="configuration.php" class="active"><i class="fa-solid fa-gear icon"></i>Configuration</a></li>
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
        <!-- NAVBAR -->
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
            <h1 class="title">Configurations</h1>
            <ul class="breadcrumbs">
                <li><a href="#">Accueil</a></li>
				<li class="divider">/</li>
                <li><a href="#" class="active">Voir les configurations de chaque prise de décision de l'IA</a></li>
            </ul>
            <div class="container-fluid">
                
                <!-- Nouvelle rangée pour le graphique et le conteneur explicatif -->
                <div class="row mt-3">
                    <!-- Colonne pour le graphique -->
                    <div class="col-12 col-md-6 mb-3">
                        <div class="chart-container" style="background:#fff; border-radius:12px; height:400px; width:100%; padding: 10px; box-shadow: 4px 4px 16px rgba(0, 0, 0, .1);">
                            <div id="config-chart" style="height:100%; width:100%;"></div>
                        </div>
                    </div>
                    <!-- Colonne pour le conteneur explicatif -->
                    <div class="col-12 col-md-6 mb-3">
                        <div class="card" style="border:none; border-radius:15px; height:400px; box-shadow: 4px 4px 16px rgba(0, 0, 0, .1);">
                            <div class="card-header" id="explanation-header">
                                <h4>Explications, Causes et Conseils</h4>
                            </div>
                            <div class="card-body" style="overflow-y: auto; max-height: calc(100vh - 200px);">
                                <div id="explanation-content">
                                    <p>Sélectionnez une condition pour voir les explications, causes et conseils associés.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="row">
                    <!-- Colonne de gauche : Tableau -->
                    <div class="col-12 col-md-6 mb-3">
                        <div class="card" style="border:none; border-radius:15px;">
                            <div class="card-header">
                                <h4 id="table-title">Sélectionnez une condition</h4>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-secondary mb-3" id="reset-btn">Réinitialiser</button>
                                <table id="config-table" class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Grandeur</th>
                                            <th>Plage Inférieure</th>
                                            <th>Plage Supérieure</th>
                                        </tr>
                                    </thead>
                                    <tbody id="table-body">
                                        <tr>
                                            <td colspan="3" class="text-center">Veuillez sélectionner une condition pour afficher les données.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- Colonne de droite : Boutons -->
                    <div class="col-12 col-md-6 mb-3">
                        <div class="row">
                            <!-- Colonne 1 des boutons -->
                            <div class="col-6 col-md-6">
                                <button class="btn btn-primary btn-sm w-100 mb-3 condition-btn" data-condition="Normal">État Normal</button>
                                <button class="btn btn-primary btn-sm w-100 mb-3 condition-btn" data-condition="Surtension">Surtension</button>
                                <button class="btn btn-primary btn-sm w-100 mb-3 condition-btn" data-condition="Sous-tension">Sous-tension</button>
                                <button class="btn btn-primary btn-sm w-100 mb-3 condition-btn" data-condition="Surcharge">Surcharge</button>
                            </div>
                            <!-- Colonne 2 des boutons -->
                            <div class="col-6 col-md-6">
                                <button class="btn btn-primary btn-sm w-100 mb-3 condition-btn" data-condition="Mauvais FP">Mauvais FP</button>
                                <button class="btn btn-primary btn-sm w-100 mb-3 condition-btn" data-condition="Anomalie fréquence">Anomalie fréquence</button>
                                <button class="btn btn-primary btn-sm w-100 mb-3 condition-btn" data-condition="Court-circuit">Court-circuit</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <!-- MAIN -->
    </section>
    <!-- NAVBAR -->

    <script>
        // Données PHP passées au JavaScript
        const configData = <?php echo json_encode($data); ?>;
        const colors = <?php echo json_encode($colors); ?>;

        // Explications, causes et conseils détaillés pour chaque condition
        const explanations = {
            "Normal": {
                explanation: "L'état normal signifie que le système électrique fonctionne dans des conditions optimales, avec toutes les grandeurs (tension, courant, fréquence, facteur de puissance, etc.) situées dans les plages prédéfinies. Cet état garantit une performance stable, une efficacité énergétique maximale et une sécurité pour les équipements connectés. Le tableau affiche les plages acceptables pour chaque grandeur, permettant à l'IA de confirmer que le système est en bon état de fonctionnement.",
                causes: [
                    "Alimentation électrique stable et bien régulée.",
                    "Équipements électriques fonctionnant dans leurs spécifications nominales.",
                    "Absence de perturbations externes (surtensions, pannes de réseau, etc.).",
                    "Maintenance régulière et calibration correcte des capteurs."
                ],
                advice: [
                    "Surveillez continuellement les grandeurs électriques via le tableau de bord pour détecter toute déviation précoce.",
                    "Effectuez des inspections périodiques des équipements pour prévenir les pannes potentielles.",
                    "Maintenez un journal des données pour analyser les tendances à long terme et anticiper les besoins de maintenance.",
                    "Assurez-vous que les dispositifs de protection (disjoncteurs, parafoudres) sont opérationnels.",
                    "Formez le personnel à reconnaître les signes de fonctionnement normal pour une intervention rapide si nécessaire."
                ]
            },
            "Surtension": {
                explanation: "La surtension se produit lorsque la tension électrique dépasse la plage supérieure définie dans le tableau de configuration. Cela peut entraîner des dommages aux équipements, des dysfonctionnements, ou même des pannes complètes. Les surtensions peuvent être temporaires (pics) ou prolongées, et elles affectent particulièrement les appareils électroniques sensibles. Le tableau indique les seuils critiques pour la tension, permettant à l'IA de déclencher des alertes.",
                causes: [
                    "Pics de tension dus à la foudre ou à des commutations sur le réseau électrique.",
                    "Défaut dans les régulateurs de tension ou les transformateurs.",
                    "Connexion accidentelle à une source de tension plus élevée.",
                    "Perturbations causées par des équipements à forte consommation à proximité.",
                    "Mauvaise configuration des systèmes de distribution électrique."
                ],
                advice: [
                    "Installez des parafoudres ou des dispositifs de protection contre les surtensions pour limiter les pics.",
                    "Vérifiez régulièrement les régulateurs de tension pour s'assurer qu'ils fonctionnent correctement.",
                    "Inspectez le réseau électrique pour identifier les sources de perturbations externes.",
                    "Utilisez des équipements conçus pour tolérer des variations de tension dans les limites définies.",
                    "En cas de surtension fréquente, contactez le fournisseur d'énergie pour une analyse du réseau.",
                    "Mettez en place un système de surveillance en temps réel pour détecter les surtensions immédiatement."
                ]
            },
            "Sous-tension": {
                explanation: "La sous-tension désigne une tension électrique inférieure à la plage définie dans le tableau. Cela peut provoquer des arrêts imprévus, des performances réduites, ou des dommages aux équipements qui nécessitent une tension stable. Une sous-tension prolongée peut surchauffer certains appareils, comme les moteurs, en raison d'un courant accru. Le tableau montre les seuils minimums pour éviter ces problèmes.",
                causes: [
                    "Chute de tension due à une surcharge sur le réseau électrique.",
                    "Câbles électriques endommagés ou sous-dimensionnés provoquant des pertes.",
                    "Défaillance de l'alimentation principale ou du générateur.",
                    "Demande excessive d'énergie par d'autres équipements connectés.",
                    "Problèmes de connexion ou de contact dans le circuit."
                ],
                advice: [
                    "Vérifiez l'état des câbles et des connexions pour éliminer les pertes de tension.",
                    "Installez un onduleur (UPS) pour fournir une alimentation stable en cas de sous-tension.",
                    "Réduisez la charge sur le circuit en répartissant les appareils sur plusieurs circuits.",
                    "Surveillez la demande énergétique pour éviter les surcharges du réseau.",
                    "Contactez un électricien pour évaluer la capacité de l'alimentation électrique.",
                    "Planifiez des tests réguliers pour détecter les faiblesses du réseau."
                ]
            },
            "Surcharge": {
                explanation: "La surcharge se produit lorsque le courant ou la puissance dépasse les limites définies, comme indiqué dans le tableau. Cela peut entraîner une surchauffe des câbles, des disjoncteurs, ou des équipements, augmentant le risque de panne ou d'incendie. Une surcharge peut être causée par une demande excessive ou un défaut dans le système. Le tableau aide l'IA à identifier quand la charge dépasse les seuils de sécurité.",
                causes: [
                    "Connexion de trop d'appareils sur un même circuit.",
                    "Défaut d'un équipement provoquant une consommation excessive de courant.",
                    "Dimensionnement insuffisant des câbles ou des disjoncteurs.",
                    "Utilisation d'équipements à forte puissance sans planification adéquate.",
                    "Fluctuations soudaines de la demande électrique."
                ],
                advice: [
                    "Répartissez les charges électriques sur plusieurs circuits pour éviter la surcharge.",
                    "Vérifiez que les disjoncteurs et fusibles sont adaptés à la capacité du circuit.",
                    "Éteignez les appareils non essentiels pour réduire la demande énergétique.",
                    "Effectuez une analyse de la consommation pour identifier les équipements problématiques.",
                    "Installez des capteurs de courant pour surveiller les charges en temps réel.",
                    "Planifiez des mises à niveau du système électrique si les surcharges sont fréquentes."
                ]
            },
            "Mauvais FP": {
                explanation: "Un mauvais facteur de puissance (FP) indique une inefficacité dans l'utilisation de l'énergie électrique, souvent due à des charges réactives (moteurs, transformateurs, etc.). Un FP faible augmente les pertes d'énergie et peut surcharger le réseau. Le tableau montre les plages acceptables pour le facteur de puissance, permettant à l'IA de détecter les écarts.",
                causes: [
                    "Présence de charges inductives importantes (moteurs, éclairages fluorescents).",
                    "Absence ou défaillance des dispositifs de correction du facteur de puissance.",
                    "Mauvaise conception du réseau électrique pour les charges réactives.",
                    "Vieillissement des équipements augmentant la puissance réactive.",
                    "Utilisation intensive d'équipements électroniques non linéaires."
                ],
                advice: [
                    "Installez des bancs de condensateurs pour corriger le facteur de puissance.",
                    "Identifiez et optimisez les équipements à forte puissance réactive.",
                    "Effectuez des audits réguliers du facteur de puissance pour détecter les problèmes.",
                    "Consultez un ingénieur électricien pour redesigner le réseau si nécessaire.",
                    "Utilisez des variateurs de vitesse pour réduire la puissance réactive des moteurs.",
                    "Surveillez le FP en temps réel pour ajuster les corrections dynamiquement."
                ]
            },
            "Anomalie fréquence": {
                explanation: "Une anomalie de fréquence signifie que la fréquence du réseau (ex. 50 Hz en Europe) est hors des plages définies dans le tableau. Cela peut affecter les équipements sensibles, comme les moteurs ou les systèmes électroniques, et indique souvent un problème dans la génération ou la distribution d'énergie. Le tableau aide à identifier les écarts critiques.",
                causes: [
                    "Instabilité du réseau électrique due à une surcharge ou une panne.",
                    "Défaillance du générateur ou du système de synchronisation.",
                    "Perturbations causées par des équipements à forte charge connectés au réseau.",
                    "Problèmes dans la régulation de la fréquence par le fournisseur d'énergie.",
                    "Conditions environnementales affectant la production d'énergie (ex. tempêtes)."
                ],
                advice: [
                    "Contactez immédiatement le fournisseur d'énergie pour signaler l'anomalie.",
                    "Utilisez des équipements tolérants aux variations de fréquence pour les applications critiques.",
                    "Installez un système de secours (générateur, UPS) pour maintenir une fréquence stable.",
                    "Vérifiez la synchronisation des générateurs si vous utilisez une alimentation autonome.",
                    "Surveillez les journaux de fréquence pour identifier les tendances récurrentes.",
                    "Effectuez des tests de stabilité du réseau pour anticiper les problèmes."
                ]
            },
            "Court-circuit": {
                explanation: "Un court-circuit est une connexion anormale à faible résistance entre deux points du circuit, provoquant un courant extrêmement élevé. Cela peut endommager les équipements, déclencher des disjoncteurs, ou causer des incendies. Le tableau montre les seuils critiques pour détecter les conditions menant à un court-circuit, permettant à l'IA d'agir rapidement.",
                causes: [
                    "Isolation défectueuse des câbles ou des composants électriques.",
                    "Connexion accidentelle entre les conducteurs (ex. câbles dénudés).",
                    "Défaillance interne d'un équipement créant un chemin de faible résistance.",
                    "Dommages physiques aux câbles dus à l'usure ou à des impacts.",
                    "Mauvaise installation ou maintenance du système électrique."
                ],
                advice: [
                    "Coupez immédiatement l'alimentation pour éviter les dommages ou les incendies.",
                    "Inspectez minutieusement le câblage pour localiser et réparer le court-circuit.",
                    "Installez des disjoncteurs différentiels pour une détection rapide des courts-circuits.",
                    "Effectuez des tests d'isolation réguliers pour prévenir les défaillances.",
                    "Formez le personnel à reconnaître les signes de court-circuit (étincelles, odeurs de brûlé).",
                    "Remplacez les câbles ou équipements endommagés dès leur détection."
                ]
            }
        };

        // Initialiser le graphique ApexCharts
        let chart = null;
        const chartOptions = {
            chart: {
                type: 'bar',
                height: '100%',
                toolbar: {
                    show: true
                }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '45%',
                    endingShape: 'rounded',
                    borderRadius: 8,
                    borderRadiusApplication: 'end'
                }
            },
            dataLabels: {
                enabled: false
            },
            xaxis: {
                categories: [],
                title: {
                    text: 'Grandeur'
                },
                labels: {
                    style: {
                        fontSize: '12px'
                    }
                }
            },
            yaxis: {
                title: {
                    text: 'Valeurs'
                }
            },
            fill: {
                opacity: 1
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val;
                    }
                }
            },
            legend: {
                position: 'top'
            },
            responsive: [{
                breakpoint: 576,
                options: {
                    chart: {
                        height: '300px'
                    },
                    plotOptions: {
                        bar: {
                            columnWidth: '60%',
                            borderRadius: 4
                        }
                    },
                    xaxis: {
                        labels: {
                            style: {
                                fontSize: '10px'
                            }
                        }
                    }
                }
            }]
        };

        // Fonction pour mettre à jour le tableau
        function updateTable(condition) {
            const tableTitle = document.getElementById('table-title');
            const tableBody = document.getElementById('table-body');
            const table = document.getElementById('config-table');

            tableTitle.textContent = `Configuration : ${condition}`;
            table.className = `table table-bordered ${colors[condition][2]}`;
            tableBody.innerHTML = '';
            if (configData[condition]) {
                configData[condition].forEach(row => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${row.grandeur}</td>
                        <td>${row.plage_inferieure}</td>
                        <td>${row.plage_superieure}</td>
                    `;
                    tableBody.appendChild(tr);
                });
            } else {
                tableBody.innerHTML = '<tr><td colspan="3" class="text-center">Aucune donnée disponible.</td></tr>';
            }
        }

        // Fonction pour mettre à jour le graphique
        function updateChart(condition) {
            const categories = configData[condition] ? configData[condition].map(row => row.grandeur) : [];
            const plageInferieure = configData[condition] ? configData[condition].map(row => row.plage_inferieure) : [];
            const plageSuperieure = configData[condition] ? configData[condition].map(row => row.plage_superieure) : [];

            const updatedOptions = {
                ...chartOptions,
                xaxis: {
                    categories: categories,
                    title: {
                        text: 'Grandeur'
                    }
                },
                series: [
                    {
                        name: 'Plage Inférieure',
                        data: plageInferieure
                    },
                    {
                        name: 'Plage Supérieure',
                        data: plageSuperieure
                    }
                ],
                colors: [colors[condition][0], colors[condition][1]]
            };

            if (chart) {
                chart.destroy();
            }

            chart = new ApexCharts(document.querySelector('#config-chart'), updatedOptions);
            chart.render();
        }

        // Fonction pour mettre à jour le conteneur explicatif
        function updateExplanation(condition) {
            const explanationContent = document.getElementById('explanation-content');
            const explanationHeader = document.getElementById('explanation-header');
            if (explanations[condition]) {
                const { explanation, causes, advice } = explanations[condition];
                explanationContent.innerHTML = `
                    <h5>Explication</h5>
                    <p>${explanation}</p>
                    <h5>Causes possibles</h5>
                    <ul>
                        ${causes.map(item => `<li>${item}</li>`).join('')}
                    </ul>
                    <h5>Conseils</h5>
                    <ul>
                        ${advice.map(item => `<li>${item}</li>`).join('')}
                    </ul>
                `;
                explanationHeader.style.backgroundColor = colors[condition][1];
                explanationHeader.style.color = '#fff';
            } else {
                explanationContent.innerHTML = '<p>Aucune information disponible pour cette condition.</p>';
                explanationHeader.style.backgroundColor = '#f8f9fa';
                explanationHeader.style.color = '#000';
            }
        }

        // Gestion des clics sur les boutons
        document.querySelectorAll('.condition-btn').forEach(button => {
            button.addEventListener('click', function() {
                document.querySelectorAll('.condition-btn').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');

                const condition = this.getAttribute('data-condition');
                updateTable(condition);
                updateChart(condition);
                updateExplanation(condition);
            });
        });

        // Gestion du bouton Réinitialiser
        document.getElementById('reset-btn').addEventListener('click', function() {
            const tableTitle = document.getElementById('table-title');
            const tableBody = document.getElementById('table-body');
            const table = document.getElementById('config-table');
            const explanationContent = document.getElementById('explanation-content');
            const explanationHeader = document.getElementById('explanation-header');

            tableTitle.textContent = 'Sélectionnez une condition';
            table.className = 'table table-bordered';
            tableBody.innerHTML = '<tr><td colspan="3" class="text-center">Veuillez sélectionner une condition pour afficher les données.</td></tr>';

            if (chart) {
                chart.destroy();
                chart = null;
            }

            explanationContent.innerHTML = '<p>Sélectionnez une condition pour voir les explications, causes et conseils associés.</p>';
            explanationHeader.style.backgroundColor = '#f8f9fa';
            explanationHeader.style.color = '#000';

            document.querySelectorAll('.condition-btn').forEach(btn => btn.classList.remove('active'));
        });

        // Gestion de la sidebar réactive
        document.querySelector('.toggle-sidebar').addEventListener('click', function() {
            document.querySelector('#sidebar').classList.toggle('active');
        });

        // Redimensionner le graphique lors du changement de taille d'écran
        window.addEventListener('resize', function() {
            if (chart) {
                chart.updateOptions({
                    chart: {
                        height: window.innerWidth < 576 ? '300px' : '100%'
                    }
                });
            }
        });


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

    <style>
        /* Styles pour la responsivité */
        .condition-btn.active {
            background-color: #28a745 !important;
            color: #fff !important;
        }

        @media (max-width: 768px) {
            .sidebar {
                left: -250px;
            }
            .sidebar.active {
                left: 0;
            }
            #content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            #content {
                margin-left: 0;
            }
        }

        /* Ajustements pour les petits écrans */
        @media (max-width: 576px) {
            .condition-btn {
                font-size: 14px;
            }
            .card-header h4 {
                font-size: 1.2rem;
            }
            #explanation-content h5 {
                font-size: 1rem;
            }
            #explanation-content p, #explanation-content li {
                font-size: 0.9rem;
            }
            .chart-container {
                height: 330px !important;
            }
            .card {
                height: 450px !important;
            }
            .card-body {
                max-height: calc(100vh - 250px);
            }
        }
    </style>

    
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