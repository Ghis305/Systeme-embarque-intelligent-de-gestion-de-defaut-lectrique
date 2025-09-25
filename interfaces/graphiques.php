<?php
$conn = new mysqli("localhost", "root", "", "interface_inverseur");

// Vérifie la connexion
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// Compter le nombre d'alertes nouvelles
$sqlAlerts = "SELECT COUNT(*) FROM messages_recents WHERE is_new = 1";
$resultAlerts = $conn->query($sqlAlerts);
$alertCount = $resultAlerts->fetch_row()[0] ?? 0;

// Récupère les données
$sql = "SELECT date_enregistrement, tension, courant, puissance, puissance_reactive, facteur_puissance, frequence 
        FROM mesures 
        ORDER BY date_enregistrement ASC";
$result = $conn->query($sql);

// Initialiser les tableaux
$tension = $courant = $puissance = $puissance_reactive = $facteur_puissance = $frequence = [];

while ($row = $result->fetch_assoc()) {
    $timestamp = strtotime($row['date_enregistrement']) * 1000; // ApexCharts utilise les timestamps en millisecondes

    $tension[] = "[$timestamp, {$row['tension']}]";
    $courant[] = "[$timestamp, {$row['courant']}]";
    $puissance[] = "[$timestamp, {$row['puissance']}]";
    $puissance_reactive[] = "[$timestamp, {$row['puissance_reactive']}]";
    $facteur_puissance[] = "[$timestamp, {$row['facteur_puissance']}]";
    $frequence[] = "[$timestamp, {$row['frequence']}]";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href='boxicons/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="font-awesome/css/all.min.css">
    <link rel="stylesheet" href="styles/graphiques.css">
    <title>Graphiques de Consommation || Power Suite</title>

    <style>
        .dashboard-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            grid-template-rows: repeat(3, 1fr);
            grid-gap: 20px;
            transform: translateX(2px);
        }
        .row {
            display: contents;
        }
        .col {
            padding: 10px;
        }
        .dashboard-container h5 {
            margin-top: 20px;
            padding: 20px;
        }
        .chart-container {
            cursor: pointer;
            transition: transform 0.2s;
        }
        .chart-container:hover {
            transform: scale(1.02);
        }

        /* Style pour les modals */
        .modal-content {
            border-radius: 15px;
        }
        .modal-header {
            background-color: #007bff;
            color: white;
            border-bottom: none;
            padding: 15px 20px;
            border-top-left-radius: 15px;
            border-top-right-radius: 15px;
        }
        .modal-body {
            padding: 20px;
        }
        .modal-lg {
            max-width: 90%;
        }
        #modal-chart {
            height: 70vh;
        }

        /* Style pour le badge */
        .badge {
            display: inline;
        }
        .badge:empty {
            display: none;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                grid-template-columns: 1fr;
                grid-gap: 20px;
            }
            .dashboard-container .row {
                display: flex;
                flex-direction: column;
            }
            .dashboard-container .col {
                width: 100%;
                margin-bottom: 20px;
            }
            .chart-container {
                margin-bottom: 20px;
            }
            .modal-lg {
                max-width: 100%;
            }
        }

        @media (max-width: 380px) {
            .dashboard-container {
                grid-template-columns: 1fr;
                grid-gap: 20px;
            }
            .dashboard-container .row {
                display: flex;
                flex-direction: column;
            }
            .dashboard-container .col {
                width: 100%;
                margin-bottom: 20px;
            }
            .chart-container {
                margin-bottom: 20px;
            }
            .modal-lg {
                max-width: 100%;
            }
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
            <li><a href="graphiques.php" class="active"><i class="fa-solid fa-chart-line icon"></i> Graphiques</a></li>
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

        <!-- MAIN -->
        <main>
            <h1 class="title">Graphiques de Consommation</h1>
            <ul class="breadcrumbs">
                <li><a href="#">Accueil</a></li>
				<li class="divider">/</li>
                <li><a href="#" class="active">Graphiques</a></li>
            </ul>

            <div class="dashboard-container">
                <div class="row">
                    <div class="col">
                        <div class="chart-container bg-white shadow" style="border-radius: 15px;" data-target="#tensionModal">
                            <h5 class="text-tension" style="transform: translateX(24px);">Tension</h5>
                            <div id="tension-chart"></div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="chart-container bg-white shadow" style="border-radius: 15px;" data-target="#courantModal">
                            <h5 class="text-courant" style="transform: translateX(24px);">Courant</h5>
                            <div id="courant-chart"></div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col">
                        <div class="chart-container bg-white shadow" style="border-radius: 15px;" data-target="#puissanceModal">
                            <h5 class="text-puissance" style="transform: translateX(24px);">Puissance</h5>
                            <div id="puissance-chart"></div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="chart-container bg-white shadow" style="border-radius: 15px;" data-target="#puissanceReactiveModal">
                            <h5 class="text-puissance-reactive" style="transform: translateX(24px);">Puissance Réactive</h5>
                            <div id="puissance_reactive-chart"></div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col">
                        <div class="chart-container bg-white shadow" style="border-radius: 15px;" data-target="#facteurPuissanceModal">
                            <h5 class="text-facteur-puissance" style="transform: translateX(24px);">Facteur de Puissance</h5>
                            <div id="facteur_puissance-chart"></div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="chart-container bg-white shadow" style="border-radius: 15px;" data-target="#frequenceModal">
                            <h5 class="text-frequence" style="transform: translateX(24px);">Fréquence</h5>
                            <div id="frequence-chart"></div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <!-- MAIN -->
    </section>
    <!-- NAVBAR -->

    <!-- Modals -->
    <div class="modal fade" id="tensionModal" tabindex="-1" aria-labelledby="tensionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tensionModalLabel">Tension (Agrandie)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-tension-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="courantModal" tabindex="-1" aria-labelledby="courantModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="courantModalLabel">Courant (Agrandie)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-courant-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="puissanceModal" tabindex="-1" aria-labelledby="puissanceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="puissanceModalLabel">Puissance (Agrandie)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-puissance-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="puissanceReactiveModal" tabindex="-1" aria-labelledby="puissanceReactiveModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="puissanceReactiveModalLabel">Puissance Réactive (Agrandie)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-puissance_reactive-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="facteurPuissanceModal" tabindex="-1" aria-labelledby="facteurPuissanceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="facteurPuissanceModalLabel">Facteur de Puissance (Agrandie)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-facteur_puissance-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="frequenceModal" tabindex="-1" aria-labelledby="frequenceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="frequenceModalLabel">Fréquence (Agrandie)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-frequence-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="java/apexcharts.min.js"></script>
    <script>
        // Chart options template
        const optionsTemplate = (title, color, dataSet, gradientStops) => ({
            chart: {
                type: 'area',
                height: 350
            },
            series: [{
                name: title,
                data: dataSet
            }],
            xaxis: {
                type: 'datetime',
                labels: {
                    datetimeFormatter: {
                        hour: 'HH:mm'
                    }
                }
            },
            colors: [color],
            fill: {
                type: 'gradient',
                gradient: {
                    type: 'vertical',
                    shadeIntensity: 0.5,
                    opacityFrom: 0.6,
                    opacityTo: 0,
                    stops: [0, 90, 100],
                    colorStops: [gradientStops]
                }
            },
            stroke: {
                curve: 'smooth',
                width: 2
            },
            dataLabels: {
                enabled: false
            }
        });

        // Initialize charts
        const tensionChart = new ApexCharts(
            document.querySelector("#tension-chart"),
            optionsTemplate("Tension", "#007bff", [<?= implode(',', $tension) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#007bff", opacity: 0.5 }
            ])
        );

        const courantChart = new ApexCharts(
            document.querySelector("#courant-chart"),
            optionsTemplate("Courant", "#ffc107", [<?= implode(',', $courant) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#ffc107", opacity: 0.5 }
            ])
        );

        const puissanceChart = new ApexCharts(
            document.querySelector("#puissance-chart"),
            optionsTemplate("Puissance", "#81D43A", [<?= implode(',', $puissance) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#81D43A", opacity: 0.5 }
            ])
        );

        const puissanceReactiveChart = new ApexCharts(
            document.querySelector("#puissance_reactive-chart"),
            optionsTemplate("Puissance Réactive", "#fd7e14", [<?= implode(',', $puissance_reactive) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#fd7e14", opacity: 0.5 }
            ])
        );

        const facteurPuissanceChart = new ApexCharts(
            document.querySelector("#facteur_puissance-chart"),
            optionsTemplate("Facteur de Puissance", "#6f42c1", [<?= implode(',', $facteur_puissance) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#6f42c1", opacity: 0.5 }
            ])
        );

        const frequenceChart = new ApexCharts(
            document.querySelector("#frequence-chart"),
            optionsTemplate("Fréquence", "#28a745", [<?= implode(',', $frequence) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#28a745", opacity: 0.5 }
            ])
        );

        // Initialize modal charts
        const modalTensionChart = new ApexCharts(
            document.querySelector("#modal-tension-chart"),
            optionsTemplate("Tension", "#007bff", [<?= implode(',', $tension) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#007bff", opacity: 0.5 }
            ], { chart: { height: '70vh' } })
        );

        const modalCourantChart = new ApexCharts(
            document.querySelector("#modal-courant-chart"),
            optionsTemplate("Courant", "#ffc107", [<?= implode(',', $courant) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#ffc107", opacity: 0.5 }
            ], { chart: { height: '70vh' } })
        );

        const modalPuissanceChart = new ApexCharts(
            document.querySelector("#modal-puissance-chart"),
            optionsTemplate("Puissance", "#81D43A", [<?= implode(',', $puissance) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#81D43A", opacity: 0.5 }
            ], { chart: { height: '70vh' } })
        );

        const modalPuissanceReactiveChart = new ApexCharts(
            document.querySelector("#modal-puissance_reactive-chart"),
            optionsTemplate("Puissance Réactive", "#fd7e14", [<?= implode(',', $puissance_reactive) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#fd7e14", opacity: 0.5 }
            ], { chart: { height: '70vh' } })
        );

        const modalFacteurPuissanceChart = new ApexCharts(
            document.querySelector("#modal-facteur_puissance-chart"),
            optionsTemplate("Facteur de Puissance", "#6f42c1", [<?= implode(',', $facteur_puissance) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#6f42c1", opacity: 0.5 }
            ], { chart: { height: '70vh' } })
        );

        const modalFrequenceChart = new ApexCharts(
            document.querySelector("#modal-frequence-chart"),
            optionsTemplate("Fréquence", "#28a745", [<?= implode(',', $frequence) ?>], [
                { offset: 0, color: "#FFFFFF", opacity: 0.05 },
                { offset: 100, color: "#28a745", opacity: 0.5 }
            ], { chart: { height: '70vh' } })
        );

        // Render charts
        tensionChart.render();
        courantChart.render();
        puissanceChart.render();
        puissanceReactiveChart.render();
        facteurPuissanceChart.render();
        frequenceChart.render();
        modalTensionChart.render();
        modalCourantChart.render();
        modalPuissanceChart.render();
        modalPuissanceReactiveChart.render();
        modalFacteurPuissanceChart.render();
        modalFrequenceChart.render();

        // Function to fetch and update data
        function fetchAndUpdate() {
            fetch('donnees_graph.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    tensionChart.updateSeries([{ data: data.tension }]);
                    courantChart.updateSeries([{ data: data.courant }]);
                    puissanceChart.updateSeries([{ data: data.puissance }]);
                    puissanceReactiveChart.updateSeries([{ data: data.puissance_reactive }]);
                    facteurPuissanceChart.updateSeries([{ data: data.facteur_puissance }]);
                    frequenceChart.updateSeries([{ data: data.frequence }]);
                    modalTensionChart.updateSeries([{ data: data.tension }]);
                    modalCourantChart.updateSeries([{ data: data.courant }]);
                    modalPuissanceChart.updateSeries([{ data: data.puissance }]);
                    modalPuissanceReactiveChart.updateSeries([{ data: data.puissance_reactive }]);
                    modalFacteurPuissanceChart.updateSeries([{ data: data.facteur_puissance }]);
                    modalFrequenceChart.updateSeries([{ data: data.frequence }]);
                })
                .catch(error => console.error('Erreur lors de la récupération des données:', error));
        }

        setInterval(fetchAndUpdate, 5000);

        // Open modal on chart container click
        document.querySelectorAll('.chart-container').forEach(container => {
            container.addEventListener('click', () => {
                const targetModal = new bootstrap.Modal(document.querySelector(container.getAttribute('data-target')));
                targetModal.show();
            });
        });

        // SIDEBAR DROPDOWN
        const allDropdown = document.querySelectorAll('#sidebar .side-dropdown');
        const sidebar = document.getElementById('sidebar');

        allDropdown.forEach(item => {
            const a = item.parentElement.querySelector('a:first-child');
            a.addEventListener('click', function (e) {
                e.preventDefault();

                if (!this.classList.contains('active')) {
                    allDropdown.forEach(i => {
                        const aLink = i.parentElement.querySelector('a:first-child');
                        aLink.classList.remove('active');
                        i.classList.remove('show');
                    });
                }

                this.classList.toggle('active');
                item.classList.toggle('show');
            });
        });

        // SIDEBAR COLLAPSE
        const toggleSidebar = document.querySelector('nav .toggle-sidebar');
        const allSideDivider = document.querySelectorAll('#sidebar .divider');

        if (sidebar.classList.contains('hide')) {
            allSideDivider.forEach(item => {
                item.textContent = '-';
            });
            allDropdown.forEach(item => {
                const a = item.parentElement.querySelector('a:first-child');
                a.classList.remove('active');
                item.classList.remove('show');
            });
        } else {
            allSideDivider.forEach(item => {
                item.textContent = item.dataset.text;
            });
        }

        toggleSidebar.addEventListener('click', function () {
            sidebar.classList.toggle('hide');

            if (sidebar.classList.contains('hide')) {
                allSideDivider.forEach(item => {
                    item.textContent = '-';
                });

                allDropdown.forEach(item => {
                    const a = item.parentElement.querySelector('a:first-child');
                    a.classList.remove('active');
                    item.classList.remove('show');
                });
            } else {
                allSideDivider.forEach(item => {
                    item.textContent = item.dataset.text;
                });
            }
        });

        sidebar.addEventListener('mouseleave', function () {
            if (this.classList.contains('hide')) {
                allDropdown.forEach(item => {
                    const a = item.parentElement.querySelector('a:first-child');
                    a.classList.remove('active');
                    item.classList.remove('show');
                });
                allSideDivider.forEach(item => {
                    item.textContent = '-';
                });
            }
        });

        sidebar.addEventListener('mouseenter', function () {
            if (this.classList.contains('hide')) {
                allDropdown.forEach(item => {
                    const a = item.parentElement.querySelector('a:first-child');
                    a.classList.remove('active');
                    item.classList.remove('show');
                });
                allSideDivider.forEach(item => {
                    item.textContent = item.dataset.text;
                });
            }
        });

        // PROFILE DROPDOWN
        const profile = document.querySelector('nav .profile');
        const imgProfile = profile.querySelector('img');
        const dropdownProfile = profile.querySelector('.profile-link');

        imgProfile.addEventListener('click', function () {
            dropdownProfile.classList.toggle('show');
        });

        // MENU
        const allMenu = document.querySelectorAll('main .content-data .head .menu');

        allMenu.forEach(item => {
            const icon = item.querySelector('.icon');
            const menuLink = item.querySelector('.menu-link');

            icon.addEventListener('click', function () {
                menuLink.classList.toggle('show');
            });
        });

        window.addEventListener('click', function (e) {
            if (e.target !== imgProfile) {
                if (e.target !== dropdownProfile) {
                    if (dropdownProfile.classList.contains('show')) {
                        dropdownProfile.classList.remove('show');
                    }
                }
            }

            allMenu.forEach(item => {
                const icon = item.querySelector('.icon');
                const menuLink = item.querySelector('.menu-link');

                if (e.target !== icon) {
                    if (e.target !== menuLink) {
                        if (menuLink.classList.contains('show')) {
                            menuLink.classList.remove('show');
                        }
                    }
                }
            });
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