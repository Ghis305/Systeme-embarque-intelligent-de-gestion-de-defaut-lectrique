<?php
// Connexion à la base de données
$host = "localhost";
$user = "root"; 
$pass = "";
$dbname = "interface_inverseur"; 

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connexion échouée: " . $conn->connect_error);
}

// Récupération des dernières mesures
$sql = "SELECT * FROM mesures ORDER BY date_enregistrement DESC LIMIT 1";
$result = $conn->query($sql);
$mesure = $result->fetch_assoc() ?? [];

// Récupération des seuils
$sql_seuil = "SELECT * FROM seuils LIMIT 1";
$result_seuil = $conn->query($sql_seuil);
$seuil = $result_seuil->fetch_assoc() ?? [];

// Récupération des statistiques (max, min, moyenne) des dernières 24 heures
$sql_stats = "SELECT 
    MAX(tension) as tension_max, MIN(tension) as tension_min, AVG(tension) as tension_avg,
    MAX(courant) as courant_max, MIN(courant) as courant_min, AVG(courant) as courant_avg,
    MAX(puissance) as puissance_max, MIN(puissance) as puissance_min, AVG(puissance) as puissance_avg,
    MAX(puissance_reactive) as pr_max, MIN(puissance_reactive) as pr_min, AVG(puissance_reactive) as pr_avg,
    MAX(facteur_puissance) as fp_max, MIN(facteur_puissance) as fp_min, AVG(facteur_puissance) as fp_avg,
    MAX(frequence) as freq_max, MIN(frequence) as freq_min, AVG(frequence) as freq_avg
FROM mesures 
WHERE date_enregistrement >= NOW() - INTERVAL 1 DAY";
$result_stats = $conn->query($sql_stats);
$stats = $result_stats->fetch_assoc() ?? [];

// Récupération de la date de la dernière inversion et de l'état des sources
// Étape 1 : Récupérer l'état actuel (dernier enregistrement)
$last_source = $mesure['current_source'] ?? '0'; // Source active dans le dernier enregistrement
$source_active = ($last_source == '1' || $last_source == '2') ? $last_source : '0';

// Étape 2 : Récupérer la date de la dernière inversion
$last_inversion_date = "Aucune inversion enregistrée";
$sql_all_measures = "SELECT current_source, date_enregistrement 
                     FROM mesures 
                     ORDER BY date_enregistrement DESC 
                     LIMIT 1000"; // Limite à 1000 pour éviter une requête trop lourde
$result_all_measures = $conn->query($sql_all_measures);

if ($result_all_measures && $result_all_measures->num_rows > 1) {
    $previous_source = null;
    while ($row = $result_all_measures->fetch_assoc()) {
        $current_source = $row['current_source'];
        $current_date = $row['date_enregistrement'];
        
        if ($previous_source !== null && $previous_source != $current_source && ($current_source == '1' || $current_source == '2') && ($previous_source == '1' || $previous_source == '2')) {
            $last_inversion_date = $current_date;
            break;
        }
        $previous_source = $current_source;
    }
}

// Déterminer l'état des switches
$source1_status = ($source_active == '1');
$source2_status = ($source_active == '2');

// Préparation des grandeurs et leur unité
$grandeurs = [
    "Tension" => ["colonne" => "tension", "unite" => "V"],
    "Courant" => ["colonne" => "courant", "unite" => "A"],
    "Puissance Active" => ["colonne" => "puissance", "unite" => "W"],
    "Facteur de Puissance" => ["colonne" => "facteur_puissance", "unite" => "..."],
    "Puissance Apparente" => ["colonne" => "puissance", "unite" => "VA"],
    "Puissance Réactive" => ["colonne" => "puissance_reactive", "unite" => "VAR"],
    "Fréquence" => ["colonne" => "frequence", "unite" => "Hz"]
];

// Calculs des progressions par rapport aux seuils
$tension = $mesure['tension'] ?? 0;
$courant = $mesure['courant'] ?? 0;
$puissance = $mesure['puissance'] ?? 0;
$puissance_reactive = $mesure['puissance_reactive'] ?? 0;
$facteur_puissance = $mesure['facteur_puissance'] ?? 0;
$frequence = $mesure['frequence'] ?? 0;

// Progressions
$progress_tension = ($seuil['tension'] ?? 0) > 0 ? min(100, round(($tension / $seuil['tension']) * 100)) : 0;
$progress_courant = ($seuil['courant'] ?? 0) > 0 ? min(100, round(($courant / $seuil['courant']) * 100)) : 0;
$progress_puissance = ($seuil['puissance'] ?? 0) > 0 ? min(100, round(($puissance / $seuil['puissance']) * 100)) : 0;
$progress_puissance_reactive = ($seuil['puissance_reactive'] ?? 0) > 0 ? min(100, round(($puissance_reactive / $seuil['puissance_reactive']) * 100)) : 0;
$progress_facteur_puissance = ($seuil['facteur_puissance'] ?? 0) > 0 ? min(100, round(($facteur_puissance / $seuil['facteur_puissance']) * 100)) : 0;
$progress_frequence = ($seuil['frequence'] ?? 0) > 0 ? min(100, round(($frequence / $seuil['frequence']) * 100)) : 0;

function getCouleurClasse($pourcentage) {
    if ($pourcentage <= 40) return 'couleur-orange';
    elseif ($pourcentage <= 90) return 'couleur-verte';
    else return 'couleur-rouge';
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
    <link rel="stylesheet" href="styles/grandeurs_mesurées.css">
    <title>Grandeurs Mesurées || Power Suite</title>

    <style>
        /* Styles existants */
        .stats-table th, .stats-table td {
            text-align: center;
            padding: 12px;
            font-size: 14px;
        }
        .stats-table th {
            background-color: #1775F1;
            color: #fff;
        }
        .stats-table td {
            color: #000;
        }
        .data {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        .content-data {
            flex: 1;
            min-width: 300px;
        }
        .graph-and-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: stretch;
        }
        .graph-and-stats .content-data:first-child {
            flex: 2;
            min-width: 500px;
        }
        .graph-and-stats .content-data:last-child {
            flex: 1;
            min-width: 300px;
        }
        /* Style pour le grand conteneur en haut */
        .header-container {
            width: 100%;
            max-width: 1200px; /* Limite la largeur maximale */
            height: 70px;
            background: white;
            border-radius: 12px;
            box-shadow: 4px 4px 16px rgba(0, 0, 0, .1);
            padding: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }
        .inversion-date {
            font-size: 14px;
            color: #333;
            flex: 1; /* Prend l'espace disponible au centre */
            text-align: center;
        }
        .button-group {
            display: flex;
            gap: 10px;
        }
        .switch-container {
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        /* Style pour les switches personnalisés */
        .custom-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        .custom-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: not-allowed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider {
            background-color: #81D43A; /* Vert pour ON */
        }
        input:not(:checked) + .slider {
            background-color: #FC3B56; /* Rouge pour OFF */
        }
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        /* Désactiver l'interaction */
        .custom-switch input:disabled + .slider {
            cursor: not-allowed;
        }
        /* Style pour le label des switches */
        .switch-label {
            display: flex;
            align-items: center;
            gap: 10px; /* Espace entre le texte et le switch */
        }
        @media (max-width: 400px) {
            
            .graph-and-stats {
                flex-direction: column;
            }
            .graph-and-stats .content-data {
                width: 100%;
            }
            .graph-and-stats .contente-data {
                max-width: 100%;
            }
            .graph-and-stats .contente-data .graphe {
                max-width: 100%;
            }
            .data {
                flex-direction: column;
                align-items: center;
            }
            .header-container {
                flex-direction: column;
                height: auto;
                padding: 9px;
                gap: 5px;
            }
            .inversion-date {
                width: 100%;
                text-align: center;
            }

            .switch-container {
                gap: 10px;
            }

            .switch-container .switch-label span{
                font-size:14px;
            }

            .switch-label {
                display: flex;
                align-items: center;
                gap: 1px; /* Espace entre le texte et le switch */
            }
            .button-group span {
                justify-content: center;
                font-size:16px;
            }

            .content-data{
                width: 2px;
                tranform:transalteX(-10px);
            }

             .table-dynamique{
                width: 10px;
            }

            .table {
                width: 290px;
                transform:translateX(-15px);
            }

        }

        .barre-remplie.bg-green {
            background-color: #81D43A; /* Vert */
            border-radius:12px;
        }
        .barre-remplie.bg-orange {
            background-color: #ffc107; /* Orange */
            border-radius:12px;
            
        }
        .barre-remplie.bg-red {
            background-color: #FC3B56; /* Rouge */
            border-radius:12px;
        }
        .progress-bar-container {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <section id="sidebar">
        <a href="#" class="brand" style="transform: translateX(10px);"><i class="fa-solid fa-bolt icon"></i>Power Suite</a>
        <ul class="side-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-table-columns icon"></i>Dashboard</a></li>
            <li><a href="grandeurs_mesurées.php" class="active"><i class="fa-solid fa-bolt icon"></i>Grandeur mesurées</a></li>
            <li><a href="graphiques.php"><i class="fa-solid fa-chart-line icon"></i> Graphiques</a></li>
            <li><a href="decision_ia.php"><i class="fa-solid fa-brain icon"></i>Décision IA</a></li>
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
            <a href="#" class="nav-link">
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

        <main>
            <h1 class="title">Grandeurs Mesurées</h1>
            <ul class="breadcrumbs">
                <li><a href="#">Accueil</a></li>
				<li class="divider">/</li>
                <li><a href="#" class="active">Mesures</a></li>
            </ul>

            <div class="data">
                <!-- Grand conteneur qui remplace les deux petits conteneurs -->
                <div class="header-container">
                    <!-- Boutons Graphiques et Télécharger -->
                    <div class="button-group">
                        <a href="graphiques.php">
                            <button class="btn btn-primary" style="margin-top:4px;">
                                <i class="fa-solid fa-chart-line"></i><span> Graphiques</span> 
                            </button>
                        </a>

                        <form action="export_pdf.php" method="post">
                            <button type="submit" class="btn btn-success" style="margin-top:-2px;">
                                <i class="fa fa-download"></i> <span> Télécharger</span>
                            </button>
                        </form>
                    </div>

                    <!-- Date de la dernière inversion -->
                    <span class="inversion-date" id="inversion-date">
                        <h6 style="margin-top:12px;"><span style="font-weight: 700; margin-top:12px;">Dernière inversion :</span> <?= htmlspecialchars($last_inversion_date) ?></h6>
                    </span>

                    <!-- Switches -->
                    <div class="switch-container">
                        <label class="switch-label">
                            <span style="font-weight: 700;">Source 1</span>
                            <span class="custom-switch">
                                <input type="checkbox" id="source1-switch" <?= $source1_status ? 'checked' : '' ?> disabled>
                                <span class="slider"></span>
                            </span>
                        </label>
                        <label class="switch-label">
                            <span style="font-weight: 700;">Source 2</span>
                            <span class="custom-switch">
                                <input type="checkbox" id="source2-switch" <?= $source2_status ? 'checked' : '' ?> disabled>
                                <span class="slider"></span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="data">
                <div class="content-data">
                    <div class="chart">
                        <table class="table table-white table-hover" style="width: 100%;">
                            <div id="table-dynamique">
                                <!-- Le tableau sera chargé ici dynamiquement -->
                            </div>
                        </table>  
                    </div>
                </div>

                <div class="content-data" style="width: 10px;">
                    <div id="barres-progressives">
                        <h5 style="text-align:center;">État par rapport aux seuils</h5>
                        <div class="progress-bar-container">
                            <h6>Tension <span id="tension-value" style="float:right; margin-top:25px">(0)</span></h6>
                            <div class="barre-conteneur">
                                <div class="barre-remplie bg-green" id="tension-bar" style="width: 0%;"></div>
                            </div>
                        </div>
                        <div class="progress-bar-container">
                            <h6>Courant <span id="courant-value" style="float:right; margin-top:25px">(0)</span></h6>
                            <div class="barre-conteneur">
                                <div class="barre-remplie bg-green" id="courant-bar" style="width: 0%;"></div>
                            </div>
                        </div>
                        <div class="progress-bar-container">
                            <h6>Puissance <span id="puissance-value" style="float:right; margin-top:25px">(0)</span></h6>
                            <div class="barre-conteneur">
                                <div class="barre-remplie bg-green" id="puissance-bar" style="width: 0%;"></div>
                            </div>
                        </div>
                        <div class="progress-bar-container">
                            <h6>Facteur de Puissance <span id="fp-value" style="float:right; margin-top:25px">(0)</span></h6>
                            <div class="barre-conteneur">
                                <div class="barre-remplie bg-green" id="fp-bar" style="width: 0%;"></div>
                            </div>
                        </div>
                        <div class="progress-bar-container">
                            <h6>Puissance Apparente <span id="pa-value" style="float:right; margin-top:25px">(0)</span></h6>
                            <div class="barre-conteneur">
                                <div class="barre-remplie bg-green" id="pa-bar" style="width: 0%;"></div>
                            </div>
                        </div>
                        <div class="progress-bar-container">
                            <h6>Puissance Réactive <span id="pr-value" style="float:right; margin-top:25px">(0)</span></h6>
                            <div class="barre-conteneur">
                                <div class="barre-remplie bg-green" id="pr-bar" style="width: 0%;"></div>
                            </div>
                        </div>
                        <div class="progress-bar-container">
                            <h6>Fréquence <span id="freq-value" style="float:right; margin-top:25px">(0)</span></h6>
                            <div class="barre-conteneur">
                                <div class="barre-remplie bg-green" id="freq-bar" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>    
                </div>
            </div>

            <div class="data graph-and-stats">
                <div class="contente-data" style="width: 770px; background-color:#fff; border-radius: 12px; padding:10px; margin: auto;">
                    <div class="graphe">
                        <!-- Graphique barres -->
                        <div id="graphe" style="max-width: 100%; margin: auto;"></div>
                    </div>
                </div>

                <!-- Statistiques sous forme de tableau dans un seul conteneur -->
                <div class="content-data">
                    <div class="stats-container">
                        <h5 class="text-center mb-4">Statistiques (Dernières 24h)</h5>
                        <div class="table" style="border:none; padding:3px; justify-content:center;">
                        <table class="table stats-table">
                            <thead>
                                <tr>
                                    <th>Grandeur</th>
                                    <th>Max</th>
                                    <th>Min</th>
                                    <th>Moyenne</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Tension (V)</td>
                                    <td><?= number_format($stats['tension_max'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['tension_min'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['tension_avg'] ?? 0, 2) ?></td>
                                </tr>
                                <tr>
                                    <td>Courant (A)</td>
                                    <td><?= number_format($stats['courant_max'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['courant_min'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['courant_avg'] ?? 0, 2) ?></td>
                                </tr>
                                <tr>
                                    <td>Puissance Active (W)</td>
                                    <td><?= number_format($stats['puissance_max'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['puissance_min'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['puissance_avg'] ?? 0, 2) ?></td>
                                </tr>
                                <tr>
                                    <td>Puissance Réactive (VAR)</td>
                                    <td><?= number_format($stats['pr_max'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['pr_min'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['pr_avg'] ?? 0, 2) ?></td>
                                </tr>
                                <tr>
                                    <td>Facteur de Puissance</td>
                                    <td><?= number_format($stats['fp_max'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['fp_min'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['fp_avg'] ?? 0, 2) ?></td>
                                </tr>
                                <tr>
                                    <td>Fréquence (Hz)</td>
                                    <td><?= number_format($stats['freq_max'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['freq_min'] ?? 0, 2) ?></td>
                                    <td><?= number_format($stats['freq_avg'] ?? 0, 2) ?></td>
                                </tr>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </section>

    <script src="java/apexcharts.min.js"></script>
    <script src="java/dashboard.js"></script>
    <script src="java/grandeurs_mesurées.js"></script>

    <script>
        function fetchAndUpdateData() {
            fetch('get_table.php')
                .then(response => response.text())
                .then(html => {
                    document.getElementById('table-dynamique').innerHTML = html;
                })
                .catch(error => console.error("Erreur de chargement :", error));
        }

        // Chargement initial
        window.addEventListener("DOMContentLoaded", () => {
            fetchAndUpdateData();
            setInterval(fetchAndUpdateData, 100);
        });
    </script>

    <script>
        function updateProgressBars() {
            fetch('get_progress.php')
                .then(response => response.json())
                .then(data => {
                    // Mettre à jour chaque barre avec animation
                    const bars = {
                        'tension': { bar: 'tension-bar', value: 'tension-value' },
                        'courant': { bar: 'courant-bar', value: 'courant-value' },
                        'puissance': { bar: 'puissance-bar', value: 'puissance-value' },
                        'facteur_puissance': { bar: 'fp-bar', value: 'fp-value' },
                        'puissance_apparente': { bar: 'pa-bar', value: 'pa-value' },
                        'puissance_reactive': { bar: 'pr-bar', value: 'pr-value' },
                        'frequence': { bar: 'freq-bar', value: 'freq-value' }
                    };

                    for (let key in bars) {
                        const bar = document.getElementById(bars[key].bar);
                        const valueSpan = document.getElementById(bars[key].value);
                        const newWidth = Math.min(100, Math.max(0, data[key] ?? 0)) + '%'; // Limiter entre 0 et 100%
                        const currentWidth = bar.style.width || '0%';

                        // Appliquer la couleur en fonction du pourcentage
                        if ((data[key] ?? 0) > 90) bar.className = 'barre-remplie bg-red';
                        else if ((data[key] ?? 0) < 40) bar.className = 'barre-remplie bg-orange';
                        else bar.className = 'barre-remplie bg-green';

                        // Animer uniquement si la largeur change
                        if (currentWidth !== newWidth) {
                            bar.style.width = newWidth;
                        }
                        valueSpan.textContent = `(${Math.round(data[key] ?? 0)}%)`; // Afficher le pourcentage
                    }
                })
                .catch(error => console.error("Erreur lors du chargement des progressions :", error));
        }

        // Mettre à jour toutes les 2 secondes
        window.addEventListener("DOMContentLoaded", () => {
            updateProgressBars(); // Mise à jour initiale
            setInterval(updateProgressBars, 2000); // Mise à jour toutes les 2 secondes
        });
        
    </script>

    <script>
        fetch('get_bar_data.php')
            .then(response => response.json())
            .then(data => {
                const options = {
                    chart: {
                        type: 'bar',
                        height: 450
                    },
                    title: {
                        text: 'Comparaison des Mesures vs Seuils',
                        align: 'center'
                    },
                    colors: ['#81D43A', '#7345C9FF'],
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '50%',
                            borderRadius: 8,
                            borderRadiusApplication: 'end',
                            borderRadiusWhenStacked: 'last'
                        }
                    },
                    dataLabels: {
                        enabled: false
                    },
                    series: [
                        {
                            name: 'Mesures',
                            data: data.mesures
                        },
                        {
                            name: 'Seuils',
                            data: data.seuils
                        }
                    ],
                    xaxis: {
                        categories: data.categories
                    },
                    fill: {
                        opacity: 1
                    },
                    tooltip: {
                        y: {
                            formatter: val => val.toFixed(2)
                        }
                    }
                };
                const chart = new ApexCharts(document.querySelector("#graphe"), options);
                chart.render();
            });
    </script>

    <script>
        // Fonction pour mettre à jour les switches et la date dynamiquement
        function updateStatus() {
            fetch('get_latest_status.php')
                .then(response => response.json())
                .then(data => {
                    // Débogage : afficher les données reçues dans la console
                    console.log("Données reçues de l'API:", data);

                    // Mettre à jour les switches
                    const source1Switch = document.getElementById('source1-switch');
                    const source2Switch = document.getElementById('source2-switch');
                    source1Switch.checked = data.current_source === '1';
                    source2Switch.checked = data.current_source === '2';

                    // Mettre à jour la date d'inversion
                    const inversionDateElement = document.getElementById('inversion-date');
                    inversionDateElement.innerHTML = `<h6 style="margin-top:12px;"><span style="font-weight: 700; margin-top:12px;">Dernière inversion :</span> ${data.last_inversion_date}</h6>`;
                })
                .catch(error => console.error("Erreur lors de la mise à jour du statut :", error));
        }

        // Mettre à jour toutes les 1 secondes
        window.addEventListener("DOMContentLoaded", () => {
            updateStatus(); // Mise à jour initiale
            setInterval(updateStatus, 500); // Mise à jour toutes les 0.5 secondes
        });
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