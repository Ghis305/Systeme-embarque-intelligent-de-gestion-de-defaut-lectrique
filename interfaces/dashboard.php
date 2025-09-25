<?php 
// Connexion à la base de données
$host = "localhost";
$dbname = "interface_inverseur";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Dernière mesure
    $stmtMesures = $pdo->query("SELECT * FROM mesures ORDER BY date_enregistrement DESC LIMIT 1");

    $tension = $courant = $puissance = $frequence = $facteur_puissance = $puissance_reactive = $date_enregistrement = "Inconnu";
    $currentSource = "Inconnu";
    $lastSwitchDate = "Non disponible";

    if ($stmtMesures->rowCount() > 0) {
        $data = $stmtMesures->fetch(PDO::FETCH_ASSOC);
        $tension = $data['tension'];
        $courant = $data['courant'];
        $puissance = $data['puissance'];
        $frequence = $data['frequence'];
        $facteur_puissance = $data['facteur_puissance'];
        $puissance_reactive = $data['puissance_reactive'];
        $date_enregistrement = $data['date_enregistrement'];
        $currentSource = $data['current_source'] == 1 ? "Source 1 active" : ($data['current_source'] == 2 ? "Source 2 active" : "Inconnu");

        // Récupérer la dernière date d'inversion
        $stmtSwitch = $pdo->query("SELECT date_enregistrement FROM mesures WHERE current_source IN (1, 2) AND id != (SELECT MAX(id) FROM mesures WHERE current_source NOT IN (1, 2)) ORDER BY date_enregistrement DESC LIMIT 1");
        $lastSwitchDate = $stmtSwitch->rowCount() > 0 ? $stmtSwitch->fetchColumn() : "Non disponible";
    }

    // Seuils
    $sql_seuil = "SELECT * FROM seuils LIMIT 1";
    $result_seuil = $pdo->query($sql_seuil);
    $seuil = $result_seuil->fetch(PDO::FETCH_ASSOC) ?? [];

    $progress_tension = isset($seuil['tension']) ? min(($tension / $seuil['tension']) * 100, 100) : 0;
    $progress_courant = isset($seuil['courant']) ? min(($courant / $seuil['courant']) * 100, 100) : 0;
    $progress_puissance = isset($seuil['puissance']) ? min(($puissance / $seuil['puissance']) * 100, 100) : 0;
    $progress_frequence = isset($seuil['frequence']) ? min(($frequence / $seuil['frequence']) * 100, 100) : 0;
    $progress_facteur_puissance = isset($seuil['facteur_puissance']) ? min(($facteur_puissance / $seuil['facteur_puissance']) * 100, 100) : 0;
    $progress_puissance_reactive = isset($seuil['puissance_reactive']) ? min(($puissance_reactive / $seuil['puissance_reactive']) * 100, 100) : 0;

    // 30 dernières mesures pour le graphe combiné
    $stmtGraph = $pdo->query("SELECT date_enregistrement, tension, puissance FROM mesures ORDER BY date_enregistrement DESC LIMIT 30");

    $graph_dates = [];
    $graph_tensions = [];
    $graph_puissances = [];

    while ($row = $stmtGraph->fetch(PDO::FETCH_ASSOC)) {
        $graph_dates[] = "'" . date('H:i:s', strtotime($row['date_enregistrement'])) . "'";
        $graph_tensions[] = $row['tension'];
        $graph_puissances[] = $row['puissance'];
    }

    // Inverser pour ordre chronologique
    $graph_dates = array_reverse($graph_dates);
    $graph_tensions = array_reverse($graph_tensions);
    $graph_puissances = array_reverse($graph_puissances);

    // État du système
    $stmtBouton = $pdo->query("SELECT etat FROM etats_boutons WHERE nom_bouton = 'arretUrgence' ORDER BY date_enregistrement DESC LIMIT 1");
    $systemStatus = $stmtBouton && $stmtBouton->rowCount() > 0 ? ($stmtBouton->fetchColumn() == 0 ? "✓ Actif" : "✗ Inactif") : "✗ Inactif";

    // Informations système
    $uptime = "24h 15m"; // Durée de fonctionnement simulée

    // Compter le nombre d'alertes nouvelles
    $stmtAlerts = $pdo->query("SELECT COUNT(*) FROM messages_recents WHERE is_new = 1");
    $alertCount = $stmtAlerts->fetchColumn();

} catch (PDOException $e) {
    $tension = $courant = $puissance = $frequence = $facteur_puissance = $puissance_reactive = "Erreur";
    $progress_tension = $progress_courant = $progress_puissance = $progress_frequence = $progress_facteur_puissance = $progress_puissance_reactive = 0;
    $graph_dates = $graph_tensions = $graph_puissances = [];
    $systemStatus = "✗ Inactif";
    $currentSource = "Inconnu";
    $lastSwitchDate = "Non disponible";
    $alertCount = 0;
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
    <link rel="stylesheet" href="styles/dashboard.css">
    <title>Dashboard || Power Suite</title>
    <style>
        .radial-charts {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .radial-row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
        }
        .radial-chart-container {
            text-align: center;
        }
        .radial-chart-label {
            font-size: 14px;
            margin-top: 5px;
            color: #333;
        }
        .system-info .info-container {
            display: flex;
            align-items: center;
            margin: 5px 0;
            padding: 5px;
            border: 1px solid #eee;
            border-radius: 5px;
        }
        .system-info .info-container span {
            margin-right: 10px;
            font-size: 18px;
        }
        .system-info .info-container .active { color: green; }
        .system-info .info-container .inactive { color: red; }
        .content-data.system-info {
            width: 450px;
        }
        .badge {
            display: inline;
        }
        .badge:empty {
            display: none;
        }

        @media screen and (max-width: 768px) {
            .content-data.system-info {
                width: 100%;
            }
        }

        @media screen and (max-width: 400px) {
            main .data .content-data .chart {
                width: 250px;
                padding: -3px;
            }
            main .data .content-data {
                width: 290px;
            }
            main .data .content-data .chart .radial-charts .radial-row {
                width: 150px;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <section id="sidebar">
        <a href="#" class="brand" style="transform: translateX(10px);"><i class="fa-solid fa-bolt icon"></i>Power Suite</a>
        <ul class="side-menu">
            <li><a href="dashboard.php" class="active"><i class="fa-solid fa-table-columns icon"></i>Dashboard</a></li>
            <li><a href="grandeurs_mesurées.php"><i class="fa-solid fa-bolt icon"></i>Grandeur mesurées</a></li>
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
        <nav>
            <i class='bx bx-menu toggle-sidebar'></i>
            <form action="#">
                <div class="form-group">
                    <input type="text" placeholder="Recherche...">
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
        <!-- MAIN -->
        <main>
            <h1 class="title">Dashboard</h1>
            <ul class="breadcrumbs">
                <li><a href="#">Accueil</a></li>
                <li class="divider">/</li>
                <li><a href="#" class="active">Dashboard</a></li>
            </ul>
            <div class="info-data">
                <div class="card">
                    <div class="head">
                        <div>
                            <h2 id="tension-value"><?php echo $tension; ?> V</h2>
                            <p>Tension Nominale</p>
                        </div>
                        <i class="fa-solid fa-bolt icon"></i>
                    </div>
                    <div class="progress-bar-container" style="background:#eee; height:10px; width:100%; border-radius:5px; margin-top:10px;">
                        <div id="tension-progress" style="width:<?php echo $progress_tension; ?>%; background:#007bff; height:10px; border-radius:5px;" title="Tension: <?php echo $tension; ?> V / Seuil: <?php echo $seuil['tension']; ?>"></div>
                    </div>
                </div>
                <div class="card">
                    <div class="head">
                        <div>
                            <h2 id="courant-value"><?php echo $courant; ?> A</h2>
                            <p>Courant Nominal</p>
                        </div>
                        <i class="fa-solid fa-bolt icon down"></i>
                    </div>
                    <div class="progress-bar-container" style="background:#eee; height:10px; width:100%; border-radius:5px; margin-top:10px;">
                        <div id="courant-progress" style="width:<?php echo $progress_courant; ?>%; background:#007bff; height:10px; border-radius:5px;" title="Courant: <?php echo $courant; ?> A / Seuil: <?php echo $seuil['courant']; ?>"></div>
                    </div>
                </div>
                <div class="card">
                    <div class="head">
                        <div>
                            <h2 id="puissance-value"><?php echo $puissance; ?> W</h2>
                            <p>Puissance Active</p>
                        </div>
                        <i class="fa-solid fa-bolt icon"></i>
                    </div>
                    <div class="progress-bar-container" style="background:#eee; height:10px; width:100%; border-radius:5px; margin-top:10px;">
                        <div id="puissance-progress" style="width:<?php echo $progress_puissance; ?>%; background:#007bff; height:10px; border-radius:5px;" title="Puissance: <?php echo $puissance; ?> W / Seuil: <?php echo $seuil['puissance']; ?>"></div>
                    </div>
                </div>
                <div class="card">
                    <div class="head">
                        <div>
                            <h2 id="frequence-value"><?php echo $frequence; ?> Hz</h2>
                            <p>Fréquence</p>
                        </div>
                        <i class="fa-solid fa-bolt icon"></i>
                    </div>
                    <div class="progress-bar-container" style="background:#eee; height:10px; width:100%; border-radius:5px; margin-top:10px;">
                        <div id="frequence-progress" style="width:<?php echo $progress_frequence; ?>%; background:#007bff; height:10px; border-radius:5px;" title="Fréquence: <?php echo $frequence; ?> Hz / Seuil: <?php echo $seuil['frequence']; ?>"></div>
                    </div>
                </div>
            </div>
            <div class="data">
                <div class="content-data">
                    <div class="head">
                        <h3>Tension & Puissance Active</h3>
                        <div class="menu">
                            <i class='bx bx-dots-horizontal-rounded icon'></i>
                            <ul class="menu-link">
                                <li><a href="#">Edit</a></li>
                                <li><a href="#">Save</a></li>
                                <li><a href="#">Remove</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="chart">
                        <div id="graph_combine" style="height: 350px;"></div>
                    </div>
                </div>
                <div>
                    <div class="content-data">
                        <div class="head">
                            <h3>Diagrammes des grandeurs</h3>
                            <div class="menu">
                                <i class='bx bx-dots-horizontal-rounded icon'></i>
                                <ul class="menu-link">
                                    <li><a href="#">Edit</a></li>
                                    <li><a href="#">Save</a></li>
                                    <li><a href="#">Remove</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="chart" style="width: 400px;">
                            <div class="radial-charts">
                                <div class="radial-row" style="width: 390px;">
                                    <div class="radial-chart-container">
                                        <div id="graph_frequence" style="height: 150px; width: 150px;"></div>
                                        <div class="radial-chart-label" style="font-weight: 700;">Fréquence</div>
                                    </div>
                                    <div class="radial-chart-container">
                                        <div id="graph_courant" style="height: 150px; width: 150px;"></div>
                                        <div class="radial-chart-label" style="font-weight: 700;">Courant</div>
                                    </div>
                                </div>
                                <div class="radial-row" style="width: 390px;">
                                    <div class="radial-chart-container">
                                        <div id="graph_facteur_puissance" style="height: 150px; width: 150px;"></div>
                                        <div class="radial-chart-label" style="font-weight: 700;">Facteur de Puissance</div>
                                    </div>
                                    <div class="radial-chart-container">
                                        <div id="graph_puissance_reactive" style="height: 150px; width: 150px;"></div>
                                        <div class="radial-chart-label" style="font-weight: 700;">Puissance Réactive</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="data">
                <div class="content-data">
                    <div class="head">
                        <h3>Derniers messages d’alerte</h3>
                    </div>
                    <h7>Cliquez sur <a href="alertes.php">voir touts</a> pour avoir les dernières alertes envoyer par le système</h7>
                    <div class="chat-box">
                        <div class="card" style="border:none;">
                            <div class="card-body" id="alerts-container">
                                <?php
                                $conn = new mysqli('localhost', 'root', '', 'interface_inverseur');
                                $sql = "SELECT message, niveau, date_enregistrement FROM messages_recents ORDER BY date_enregistrement DESC LIMIT 2";
                                $result = $conn->query($sql);

                                $alerts = [];
                                if ($result) {
                                    while ($row = $result->fetch_assoc()) {
                                        $message = htmlspecialchars($row['message']);
                                        $niveau = $row['niveau'];
                                        $heure = date('H:i:s', strtotime($row['date_enregistrement']));
                                        $bootstrapClass = match ($niveau) {
                                            'normal' => 'alert-success',
                                            'info' => 'alert-info',
                                            'warning' => 'alert-warning',
                                            'danger' => 'alert-danger',
                                            default => 'alert-secondary',
                                        };
                                        $alerts[] = [
                                            'message' => $message,
                                            'niveau' => $niveau,
                                            'heure' => $heure,
                                            'bootstrapClass' => $bootstrapClass
                                        ];
                                    }
                                }

                                foreach ($alerts as $alert) {
                                    echo "<div class='alert {$alert['bootstrapClass']} mb-2'>
                                            <strong>{$alert['heure']}</strong> {$alert['message']}
                                        </div>";
                                }
                                ?>
                                <a href="alertes.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Voir touts</a>
                                <script>
                                    // Stocker les alertes initiales dans une variable JavaScript
                                    window.initialAlerts = <?php echo json_encode($alerts); ?>;
                                </script>
                                <?php $conn->close(); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="content-data system-info">
                    <div class="head">
                        <h3>Informations Système</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-container">
                            <span>Durée de fonctionnement :</span> <span id="uptime"><?php echo $uptime; ?></span>
                        </div>
                        <div class="info-container">
                            <span id="system-status-icon" class="<?php echo strpos($systemStatus, 'Actif') !== false ? 'active' : 'inactive'; ?>"><?php echo strpos($systemStatus, 'Actif') !== false ? '✓' : '✗'; ?></span>
                            <span>État du système :</span> <span id="system-status"><?php echo $systemStatus; ?></span>
                        </div>
                        <div class="info-container">
                            <span>Source active :</span> <span id="current-source"><?php echo $currentSource; ?></span>
                        </div>
                        <div class="info-container">
                            <span>Dernière inversion de source :</span> <span id="last-switch"><?php echo $lastSwitchDate; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </section>

<script src="java/apexcharts.min.js"></script>
    <script src="java/dashboard.js"></script>
<script>
    // Initialisation du graphique combiné
    var tensions = [<?= implode(',', $graph_tensions) ?>];
    var puissances = [<?= implode(',', $graph_puissances) ?>];
    var dates = [<?= implode(',', $graph_dates) ?>];

    var options_combine = {
        chart: {
            type: 'area',
            height: 350,
            toolbar: { show: true }
        },
        series: [
            { name: 'Tension (V)', data: tensions },
            { name: 'Puissance (W)', data: puissances }
        ],
        colors: ['#007bff', '#81D43A'],
        xaxis: {
            categories: dates,
            title: { text: 'Heure' },
            labels: { rotate: -45 }
        },
        stroke: { curve: 'smooth', width: 2 },
        fill: {
            type: 'gradient',
            gradient: {
                shade: 'light',
                type: 'vertical',
                shadeIntensity: 0.5,
                opacityFrom: 0.6,
                opacityTo: 0.05,
                stops: [0, 90, 100],
                colorStops: [
                    [{ offset: 30, color: "#FFFFFF", opacity: 0.05 }, { offset: 100, color: "#007bff", opacity: 0.5 }],
                    [{ offset: 30, color: "#FFFFFF", opacity: 0.05 }, { offset: 100, color: "#81D43A", opacity: 0.5 }]
                ]
            }
        },
        dataLabels: { enabled: false },
        tooltip: { enabled: true },
        legend: { show: true }
    };

    var chart_combine = new ApexCharts(document.querySelector("#graph_combine"), options_combine);
    chart_combine.render();

    // Initialisation des graphiques radiaux (inchangée)
    var options_frequence = {
        chart: { type: 'radialBar', height: 150, width: 150 },
        series: [<?php echo $progress_frequence; ?>],
        colors: ['#FC3B56'],
        plotOptions: {
            radialBar: {
                hollow: { size: '60%' },
                dataLabels: {
                    name: { show: false },
                    value: { fontSize: '16px', show: true, formatter: function (val) { return val + '%'; } }
                }
            }
        },
        labels: ['Fréquence']
    };

    var chart_frequence = new ApexCharts(document.querySelector("#graph_frequence"), options_frequence);
    chart_frequence.render();

    var options_courant = {
        chart: { type: 'radialBar', height: 150, width: 150 },
        series: [<?php echo $progress_courant; ?>],
        colors: ['#007bff'],
        plotOptions: {
            radialBar: {
                hollow: { size: '60%' },
                dataLabels: {
                    name: { show: false },
                    value: { fontSize: '16px', show: true, formatter: function (val) { return val + '%'; } }
                }
            }
        },
        labels: ['Courant']
    };

    var chart_courant = new ApexCharts(document.querySelector("#graph_courant"), options_courant);
    chart_courant.render();

    var options_facteur_puissance = {
        chart: { type: 'radialBar', height: 150, width: 150 },
        series: [<?php echo $progress_facteur_puissance; ?>],
        colors: ['#81D43A'],
        plotOptions: {
            radialBar: {
                hollow: { size: '60%' },
                dataLabels: {
                    name: { show: false },
                    value: { fontSize: '16px', show: true, formatter: function (val) { return val + '%'; } }
                }
            }
        },
        labels: ['Facteur de Puissance']
    };

    var chart_facteur_puissance = new ApexCharts(document.querySelector("#graph_facteur_puissance"), options_facteur_puissance);
    chart_facteur_puissance.render();

    var options_puissance_reactive = {
        chart: { type: 'radialBar', height: 150, width: 150 },
        series: [<?php echo $progress_puissance_reactive; ?>],
        colors: ['#007bff'],
        plotOptions: {
            radialBar: {
                hollow: { size: '60%' },
                dataLabels: {
                    name: { show: false },
                    value: { fontSize: '16px', show: true, formatter: function (val) { return val + '%'; } }
                }
            }
        },
        labels: ['Puissance Réactive']
    };

    var chart_puissance_reactive = new ApexCharts(document.querySelector("#graph_puissance_reactive"), options_puissance_reactive);
    chart_puissance_reactive.render();

    // Fonction pour mettre à jour tous les éléments du tableau de bord
    function fetchAndUpdate() {
        // Mettre à jour les barres de progression, les valeurs et les graphiques radiaux
        fetch('donnees_progress.php?t=' + new Date().getTime())
            .then(response => {
                if (!response.ok) throw new Error('Erreur réseau lors de la récupération des données de progression : ' + response.statusText);
                return response.json();
            })
            .then(data => {
                // Mettre à jour les valeurs
                document.getElementById('tension-value').textContent = (data.tension_value !== 'N/A' ? data.tension_value : 'Inconnu') + ' V';
                document.getElementById('courant-value').textContent = (data.courant_value !== 'N/A' ? data.courant_value : 'Inconnu') + ' A';
                document.getElementById('puissance-value').textContent = (data.puissance_value !== 'N/A' ? data.puissance_value : 'Inconnu') + ' W';
                document.getElementById('frequence-value').textContent = (data.frequence_value !== 'N/A' ? data.frequence_value : 'Inconnu') + ' Hz';

                // Mettre à jour les barres de progression
                document.getElementById('tension-progress').style.width = (data.tension || 0) + '%';
                document.getElementById('courant-progress').style.width = (data.courant || 0) + '%';
                document.getElementById('puissance-progress').style.width = (data.puissance || 0) + '%';
                document.getElementById('frequence-progress').style.width = (data.frequence || 0) + '%';

                // Mettre à jour les graphiques radiaux
                chart_frequence.updateSeries([data.frequence || 0]);
                chart_courant.updateSeries([data.courant || 0]);
                chart_facteur_puissance.updateSeries([data.facteur_puissance || 0]);
                chart_puissance_reactive.updateSeries([data.puissance_reactive || 0]);
            })
            .catch(error => console.error('Erreur lors de la mise à jour des progressions et graphiques radiaux :', error));

        // Mettre à jour le graphique combiné
        fetch('donnees_graph_combine.php?t=' + new Date().getTime())
            .then(response => {
                if (!response.ok) throw new Error('Erreur réseau lors de la récupération des données du graphique combiné : ' + response.statusText);
                return response.json();
            })
            .then(data => {
                // Valider les données
                if (
                    Array.isArray(data.dates) &&
                    Array.isArray(data.tensions) &&
                    Array.isArray(data.puissances) &&
                    data.dates.length > 0 &&
                    data.dates.length === data.tensions.length &&
                    data.tensions.length === data.puissances.length
                ) {
                    // Mettre à jour les séries et l'axe x séparément pour plus de stabilité
                    chart_combine.updateSeries([
                        { name: 'Tension (V)', data: data.tensions },
                        { name: 'Puissance (W)', data: data.puissances }
                    ]);
                    chart_combine.updateOptions({
                        xaxis: { categories: data.dates }
                    });
                } else {
                    console.warn('Données du graphique combiné invalides ou incomplètes :', data);
                }
            })
            .catch(error => console.error('Erreur lors de la mise à jour du graphique combiné :', error));

        // Mettre à jour les informations système
        fetch('donnees_systeme.php?t=' + new Date().getTime())
            .then(response => {
                if (!response.ok) throw new Error('Erreur réseau lors de la récupération des informations système : ' + response.statusText);
                return response.json();
            })
            .then(data => {
                document.getElementById('uptime').textContent = data.uptime || 'Inconnu';
                document.getElementById('system-status').textContent = data.systemStatus || '✗ Inactif';
                document.getElementById('system-status-icon').textContent = data.systemStatus.includes('Actif') ? '✓' : '✗';
                document.getElementById('system-status-icon').className = data.systemStatus.includes('Actif') ? 'active' : 'inactive';
                document.getElementById('current-source').textContent = data.currentSource || 'Inconnu';
                document.getElementById('last-switch').textContent = data.lastSwitchDate || 'Non disponible';
            })
            .catch(error => console.error('Erreur lors de la mise à jour des informations système :', error));

        // Mettre à jour les alertes
        fetch('donnees_alertes.php?t=' + new Date().getTime())
    .then(response => {
        if (!response.ok) throw new Error('Erreur réseau lors de la récupération des alertes : ' + response.statusText);
        return response.json();
    })
    .then(data => {
        const alertsContainer = document.getElementById('alerts-container');
        if (alertsContainer) {
            alertsContainer.innerHTML = ''; // Vider avant de réinsérer
            const alerts = data.alerts && data.alerts.length > 0 ? data.alerts : window.initialAlerts || [];
            alerts.slice(0, 2).forEach(alert => { // Limiter à 2 alertes
                const div = document.createElement('div');
                div.className = `alert ${alert.bootstrapClass} mb-2`;
                div.innerHTML = `<strong>${alert.heure}</strong> ${alert.message}`;
                alertsContainer.appendChild(div);
            });
            alertsContainer.innerHTML += '<a href="alertes.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Voir touts</a>';
        }
    })
    .catch(error => console.error('Erreur lors de la mise à jour des alertes :', error));
    
        // Mettre à jour le badge des alertes
        fetch('get_alert_count.php?t=' + new Date().getTime())
            .then(response => {
                if (!response.ok) throw new Error('Erreur réseau lors de la récupération du compte des alertes : ' + response.statusText);
                return response.json();
            })
            .then(data => {
                const badge = document.getElementById('alertBadge');
                badge.textContent = data.count > 0 ? data.count : '0';
                badge.style.display = data.count > 0 ? 'inline' : 'none';
            })
            .catch(error => console.error('Erreur lors de la mise à jour du badge :', error));
    }

    // Mettre à jour toutes les 2 secondes
    setInterval(fetchAndUpdate, 2000);

    // Mise à jour initiale au chargement de la page
    window.addEventListener('load', () => {
        console.log('Initialisation des graphiques :', { chart_combine });
        fetchAndUpdate();
    });

    // Réinitialiser le badge des alertes au clic
    document.getElementById('alertBell').addEventListener('click', function(event) {
        event.preventDefault();
        fetch('reset_alert_count.php?t=' + new Date().getTime())
            .then(response => {
                if (!response.ok) throw new Error('Erreur réseau lors de la réinitialisation : ' + response.statusText);
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    const badge = document.getElementById('alertBadge');
                    badge.textContent = '0';
                    badge.style.display = 'none';
                    window.location.href = 'alertes.php';
                }
            })
            .catch(error => console.error('Erreur lors de la réinitialisation :', error));
    });
</script>
<!-- Le reste du HTML reste inchangé -->
</body>
</html>