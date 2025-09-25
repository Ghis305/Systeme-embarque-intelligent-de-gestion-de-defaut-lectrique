<?php 
// Connexion à la base de données
include('update_messages_recents.php');

$host = "localhost";
$dbname = "interface_inverseur";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Requête pour récupérer les messages liés à chaque classe dans les dernières 24h
    $stmt = $pdo->query("
        SELECT m.classe, m.date_enregistrement, a.message, a.niveau
        FROM mesures m
        JOIN message_alertes a ON m.classe = a.classe
        WHERE m.date_enregistrement >= NOW() - INTERVAL 1 DAY
        ORDER BY m.date_enregistrement DESC
    ");
    $alertes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Dernière classe prédite
    $derniereClasse = $alertes[0]['classe'] ?? null;

    // Récupérer les états des boutons depuis la base de données
    $etatsBoutons = [];
    $stmt = $pdo->query("SELECT nom_bouton, etat FROM etats_boutons");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $etatsBoutons[$row['nom_bouton']] = $row['etat'];
    }

    // Réception et traitement des requêtes POST venant du JavaScript
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $donnees = json_decode(file_get_contents('php://input'), true);
        $nom = $donnees['nom'] ?? '';
        $etat = $donnees['etat'] ?? 0;

        // Mise à jour des états des boutons dans la base de données
        if ($nom && isset($etat)) {
            $stmt = $pdo->prepare("
                INSERT INTO etats_boutons (nom_bouton, etat)
                VALUES (:nom_bouton, :etat)
                ON DUPLICATE KEY UPDATE etat = :etat
            ");
            $stmt->execute(['nom_bouton' => $nom, 'etat' => $etat]);

            // Réponse
            echo json_encode(['status' => 'ok', 'nom' => $nom, 'etat' => $etat]);
            exit;
        }
    }

    // Compter le nombre d'alertes nouvelles
    $stmtAlerts = $pdo->query("SELECT COUNT(*) FROM messages_recents WHERE is_new = 1");
    $alertCount = $stmtAlerts->fetchColumn();

} catch (PDOException $e) {
    echo "Erreur de connexion : " . $e->getMessage();
    exit();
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
    <link rel="stylesheet" href="styles/alertes.css">
    <title>Alerte et notification du système || Power Suite</title>
    <style>
        .col-droite .chart .autre {
            background-color: #fff;
            height: 30px;
            width: 100%;
            padding: 18px;
            border-radius: 10px;
            box-shadow: rgba(0, 0, 0, 0.2);
        }
        /* Style pour les modales d'arrêt d'urgence (rouge) */
        .modal-content-arret {
            border-radius: 10px;
            border: none;
        }
        .modal-header-arret {
            background-color: #FC3B56;
            color: white;
            border-bottom: none;
            padding: 15px 20px;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }
        .modal-title-arret {
            font-size: 18px;
            font-weight: 600;
        }
        .modal-body-arret {
            padding: 20px;
            text-align: center;
            font-size: 16px;
            color: #333;
        }
        .modal-footer-arret {
            border-top: none;
            padding: 10px 20px;
            justify-content: center;
            gap: 10px;
        }
        .modal-footer-arret .btn {
            padding: 8px 20px;
            font-size: 14px;
            border-radius: 5px;
        }
        .modal-footer-arret .btn-secondary {
            background-color: #8D959CFF;
            border: none;
        }
        .modal-footer-arret .btn-danger {
            background-color: #FC3B56;
            border: none;
        }
        .modal-footer-arret .btn-danger:hover {
            background-color: #FC3B56;
        }
        /* Style pour les modales d'activation manuelle (vert) */
        .modal-content-activation {
            border-radius: 10px;
            border: none;
        }
        .modal-header-activation {
            background-color: #81D43A;
            color: white;
            border-bottom: none;
            padding: 15px 20px;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }
        .modal-title-activation {
            font-size: 18px;
            font-weight: 600;
        }
        .modal-body-activation {
            padding: 20px;
            text-align: center;
            font-size: 16px;
            color: #333;
        }
        .modal-footer-activation {
            border-top: none;
            padding: 10px 20px;
            justify-content: center;
            gap: 10px;
        }
        .modal-footer-activation .btn {
            padding: 8px 20px;
            font-size: 14px;
            border-radius: 5px;
        }
        .modal-footer-activation .btn-secondary {
            background-color: #A1B1BEFF;
            border: none;
        }
        .modal-footer-activation .btn-success {
            background-color: #81D43A;
            border: none;
        }
        .modal-footer-activation .btn-success:hover {
            background-color: #81D43A;
        }
        /* Style pour la pop-up native de l'arrêt d'urgence */
        .emergency-popup {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 10px 2px rgba(252, 59, 86, 0.7);
            z-index: 10000;
            width: 400px;
            max-width: 90%;
            overflow: hidden;
        }
        .emergency-popup-header {
            background-color: #FC3B56;
            color: white;
            padding: 12px 20px;
            font-size: 18px;
            font-weight: 600;
            text-align: center;
        }
        .emergency-popup-body {
            padding: 20px;
            text-align: center;
            font-size: 16px;
            color: #333;
        }
        /* Style pour la pop-up native des sources */
        .source-popup {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 10px 2px rgba(129, 212, 58, 0.7);
            z-index: 10000;
            width: 400px;
            max-width: 90%;
            overflow: hidden;
        }
        .source-popup-header {
            background-color: #81D43A;
            color: white;
            padding: 12px 20px;
            font-size: 18px;
            font-weight: 600;
            text-align: center;
        }
        .source-popup-body {
            padding: 20px;
            text-align: center;
            font-size: 16px;
            color: #333;
        }
        @media screen and (max-width: 768px) {
            .col-droite {
                width: 285px;
            }
            .autre {
                width: 285px;
            }
            .inf {
                width: 30px;
            }
            .emergency-popup, .source-popup {
                width: 300px;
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
            <li><a href="graphiques.php"><i class="fa-solid fa-chart-line icon"></i> Graphiques</a></li>
            <li><a href="decision_ia.php"><i class="fa-solid fa-brain icon"></i>Décision IA</a></li>
            <li><a href="alertes.php" class="active"><i class="fa-solid fa-bell icon"></i>Alertes</a></li>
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
            <form action="alertes.php">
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
            <h1 class="title">Alertes du Système</h1>
            <ul class="breadcrumbs">
                <li><a href="#">Accueil</a></li>
                <li class="divider">/</li>
                <li><a href="#" class="active">Dernière mis à jour des Alertes</a></li>
            </ul>

            <div class="data">
                <div class="content-data" style="max-width: 800px; height: 520px; box-shadow: none;">
                    <div class="head">
                        <!-- Affichage des alertes -->
                        <div class="alertes-box" style="width: 100%; height: 480px;">
                            <div class="alertes-list">
                                <?php
                                $dernierMessage = null;
                                foreach ($alertes as $alerte):
                                    if ($alerte['message'] !== $dernierMessage):
                                ?>
                                        <div class="<?= htmlspecialchars($alerte['niveau']) ?>">
                                            <?= htmlspecialchars($alerte['message']) ?>
                                            <br><small><i><?= date('d/m/Y H:i:s', strtotime($alerte['date_enregistrement'])) ?></i></small>
                                        </div>
                                <?php
                                        $dernierMessage = $alerte['message'];
                                    endif;
                                endforeach;
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-droite" style="display: flex; flex-direction: column; gap: 20px;">
                    <div style="display: flex; align-items: flex-start; gap: 20px;">
                        <div class="chart" style="background: #fff; border-radius: 12px; padding: 6px 12px; width: 400px; height: 190px; justify-content: center;">
                            <!-- Boutons de contrôle -->
                            <div class="switch-container" style="margin-top:13px;">
                                <span class="switch-label">Arrêt d'urgence</span>
                                <label class="switch">
                                    <input type="checkbox" id="arretUrgence" data-etat="<?= isset($etatsBoutons['arretUrgence']) ? $etatsBoutons['arretUrgence'] : 0 ?>">
                                    <span class="slider round"></span>
                                </label>
                            </div>

                            <div class="switch-container">
                                <span class="switch-label">Activation manuelle</span>
                                <label class="switch">
                                    <input type="checkbox" id="activation" data-etat="<?= isset($etatsBoutons['activation']) ? $etatsBoutons['activation'] : 0 ?>" <?= ($derniereClasse == 1 || $derniereClasse == 2 || $derniereClasse == 3 || $derniereClasse == 5) ? '' : 'disabled' ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>

                            <div class="switch-container">
                                <span class="switch-label">Source 1</span>
                                <label class="switch">
                                    <input type="checkbox" id="source1" data-etat="<?= isset($etatsBoutons['source1']) ? $etatsBoutons['source1'] : 0 ?>" <?= ($derniereClasse == 1 || $derniereClasse == 2 || $derniereClasse == 3 || $derniereClasse == 5) ? '' : 'disabled' ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>

                            <div class="switch-container">
                                <span class="switch-label">Source 2</span>
                                <label class="switch">
                                    <input type="checkbox" id="source2" data-etat="<?= isset($etatsBoutons['source2']) ? $etatsBoutons['source2'] : 0 ?>" <?= ($derniereClasse == 1 || $derniereClasse == 2 || $derniereClasse == 3 || $derniereClasse == 5) ? '' : 'disabled' ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Autre contenu -->
                    <div class="autre" style="background: #fff; border-radius: 12px; padding: 20px 12px; max-width: 400px; max-height: 310px; justify-content: center;">
                        <div class="inf" style="background-color:#fff; color:#ccc; height: 80px; width: 100%; padding: 18px; box-shadow: 0 0 0 1px #ccc; border-radius: 10px; margin-top: 15px;">
                            <a href="decision_ia.php" style="color:#8D8D8D;">
                                <i class="fa-solid fa-comment-nodes icon" style="color: #81D43A"></i>
                                <span>Voir les classes et les dernières décisions prise par l'IA <a href="decision_ia.php">cliquez-ici</a></span>
                            </a>
                        </div>

                        <div style="background-color:#fff; color:#ccc; height: 80px; width: 100%; padding: 18px; box-shadow: 0 0 0 1px #ccc; border-radius: 10px; margin-top: 15px;">
                            <a href="configuration.php" style="color:#8D8D8D;">
                                <i class="fa-solid fa-gear icon" style="color: #81D43A;"></i>
                                <span>Voir les configuration du système pour les plages de décisions <a href="configuration.php">cliquez-ici</a></span>
                            </a>
                        </div>

                        <div style="background-color:#fff; color:#ccc; height: 80px; width: 100%; padding: 18px; box-shadow: 0 0 0 1px #ccc; border-radius: 10px; margin-top: 15px;">
                            <a href="assistance.php" style="color:#8D8D8D;">
                                <i class="fa-solid fa-comment-nodes icon" style="color: #81D43A"></i>
                                <span>Discutez avec l'assistance pour mieux comprendre le système <a href="assistance.php">cliquez-ici</a></span>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="alert alert-success" role="alert">
                    <h4 class="alert-heading">Soyez alerté avant qu’un défaut ne devienne une crise!</h4>
                    <p>Notre système de surveillance intelligente détecte chaque anomalie en temps réel. Dès qu’un comportement anormal est identifié (sous-tension, surtension, surcharge, court-circuit, etc.), l’IA attribue automatiquement une classe de gravité à l’événement.</p>
                    <hr>
                    <p class="mb-0">Chaque anomalie détectée est classifiée, horodatée et affichée avec un message clair. Votre réactivité est notre priorité.</p>
                </div>
            </div>
        </main>
    </section>
    <!-- NAVBAR -->

    <!-- Modale de confirmation pour l'activation de l'arrêt d'urgence -->
    <div class="modal fade" id="arretUrgenceModal" tabindex="-1" aria-labelledby="arretUrgenceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-arret">
                <div class="modal-header modal-header-arret">
                    <h5 class="modal-title modal-title-arret" id="arretUrgenceModalLabel">Confirmation Arrêt d'Urgence</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body modal-body-arret">
                    Êtes-vous sûr de vouloir activer l'arrêt d'urgence ? Cette action désactivera tous les autres contrôles.
                </div>
                <div class="modal-footer modal-footer-arret">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="arretUrgenceNon">Non</button>
                    <button type="button" class="btn btn-danger" id="arretUrgenceOui">Oui</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modale de confirmation pour la désactivation de l'arrêt d'urgence -->
    <div class="modal fade" id="desactiverArretUrgenceModal" tabindex="-1" aria-labelledby="desactiverArretUrgenceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-arret">
                <div class="modal-header modal-header-arret">
                    <h5 class="modal-title modal-title-arret" id="desactiverArretUrgenceModalLabel">Confirmation Désactivation Arrêt d'Urgence</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body modal-body-arret">
                    Êtes-vous sûr de vouloir désactiver l'arrêt d'urgence ? Cela réactivera les autres contrôles.
                </div>
                <div class="modal-footer modal-footer-arret">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="desactiverArretUrgenceNon">Non</button>
                    <button type="button" class="btn btn-danger" id="desactiverArretUrgenceOui">Oui</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modale de confirmation pour l'activation de l'activation manuelle -->
    <div class="modal fade" id="activationManuelleModal" tabindex="-1" aria-labelledby="activationManuelleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-activation">
                <div class="modal-header modal-header-activation">
                    <h5 class="modal-title modal-title-activation" id="activationManuelleModalLabel">Confirmation Activation Manuelle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body modal-body-activation">
                    Êtes-vous sûr de vouloir activer le mode manuel ? Cela permettra de contrôler les sources manuellement.
                </div>
                <div class="modal-footer modal-footer-activation">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="activationManuelleNon">Non</button>
                    <button type="button" class="btn btn-success" id="activationManuelleOui">Oui</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modale de confirmation pour la désactivation de l'activation manuelle -->
    <div class="modal fade" id="desactiverActivationManuelleModal" tabindex="-1" aria-labelledby="desactiverActivationManuelleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-activation">
                <div class="modal-header modal-header-activation">
                    <h5 class="modal-title modal-title-activation" id="desactiverActivationManuelleModalLabel">Confirmation Désactivation Mode Manuel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body modal-body-activation">
                    Êtes-vous sûr de vouloir désactiver le mode manuel ? Cela désactivera le contrôle manuel des sources.
                </div>
                <div class="modal-footer modal-footer-activation">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="desactiverActivationManuelleNon">Non</button>
                    <button type="button" class="btn btn-success" id="desactiverActivationManuelleOui">Oui</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="java/dashboard.js"></script>
    <script>
        // Vérifier si Bootstrap est chargé
        if (typeof bootstrap === 'undefined' || typeof bootstrap.Modal === 'undefined') {
            console.error("Bootstrap Modal n'est pas chargé. Vérifiez l'inclusion de bootstrap.bundle.min.js.");
        } else {
            // Initialisation des modales avec vérification
            const arretUrgenceModalElement = document.getElementById('arretUrgenceModal');
            const desactiverArretUrgenceModalElement = document.getElementById('desactiverArretUrgenceModal');
            const activationManuelleModalElement = document.getElementById('activationManuelleModal');
            const desactiverActivationManuelleModalElement = document.getElementById('desactiverActivationManuelleModal');

            if (!arretUrgenceModalElement || !desactiverArretUrgenceModalElement || !activationManuelleModalElement || 
                !desactiverActivationManuelleModalElement) {
                console.error("Un ou plusieurs éléments de modale sont introuvables dans le DOM.");
            } else {
                const arretUrgenceModal = new bootstrap.Modal(arretUrgenceModalElement);
                const desactiverArretUrgenceModal = new bootstrap.Modal(desactiverArretUrgenceModalElement);
                const activationManuelleModal = new bootstrap.Modal(activationManuelleModalElement);
                const desactiverActivationManuelleModal = new bootstrap.Modal(desactiverActivationManuelleModalElement);

                const activation = document.getElementById("activation");
                const source1 = document.getElementById("source1");
                const source2 = document.getElementById("source2");
                const arretUrgence = document.getElementById("arretUrgence");
                const arretUrgenceOui = document.getElementById("arretUrgenceOui");
                const arretUrgenceNon = document.getElementById("arretUrgenceNon");
                const desactiverArretUrgenceOui = document.getElementById("desactiverArretUrgenceOui");
                const desactiverArretUrgenceNon = document.getElementById("desactiverArretUrgenceNon");
                const activationManuelleOui = document.getElementById("activationManuelleOui");
                const activationManuelleNon = document.getElementById("activationManuelleNon");
                const desactiverActivationManuelleOui = document.getElementById("desactiverActivationManuelleOui");
                const desactiverActivationManuelleNon = document.getElementById("desactiverActivationManuelleNon");

                // Fonction pour afficher la pop-up native pour l'arrêt d'urgence
                function showEmergencyPopup() {
                    const popup = document.createElement('div');
                    popup.className = 'emergency-popup';
                    popup.setAttribute('role', 'alert');
                    popup.innerHTML = `
                        <div class="emergency-popup-header">Arrêt d'Urgence</div>
                        <div class="emergency-popup-body">
                            Le système est maintenant en arrêt d'urgence. Tous les contrôles sont désactivés.
                        </div>
                    `;
                    document.body.appendChild(popup);
                    setTimeout(() => {
                        popup.style.opacity = '0';
                        popup.style.transition = 'opacity 0.5s ease';
                        setTimeout(() => popup.remove(), 500);
                    }, 6500);
                }

                // Fonction pour afficher la pop-up native pour les sources
                function showSourcePopup(source) {
                    const popup = document.createElement('div');
                    popup.className = 'source-popup';
                    popup.setAttribute('role', 'alert');
                    popup.innerHTML = `
                        <div class="source-popup-header">Source ${source} Activée</div>
                        <div class="source-popup-body">
                            Le système est maintenant alimenté par la Source ${source}.
                        </div>
                    `;
                    document.body.appendChild(popup);
                    setTimeout(() => {
                        popup.style.opacity = '0';
                        popup.style.transition = 'opacity 0.8s ease';
                        setTimeout(() => popup.remove(), 500);
                    }, 6500);
                }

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

                // Gestion arrêt d'urgence avec modale de confirmation
                arretUrgence.addEventListener("change", () => {
                    if (arretUrgence.checked) {
                        arretUrgenceModal.show();
                    } else {
                        desactiverArretUrgenceModal.show();
                    }
                });

                arretUrgenceOui.addEventListener("click", () => {
                    arretUrgence.checked = true;
                    reinitialiserBoutons();
                    activation.disabled = true;
                    source1.disabled = true;
                    source2.disabled = true;
                    envoyerEtat("arretUrgence", 1);
                    arretUrgenceModal.hide();
                    showEmergencyPopup();
                });

                arretUrgenceNon.addEventListener("click", () => {
                    arretUrgence.checked = false;
                    arretUrgenceModal.hide();
                });

                desactiverArretUrgenceOui.addEventListener("click", () => {
                    arretUrgence.checked = false;
                    activation.disabled = false;
                    const derniereClasse = <?= $derniereClasse ?>;
                    if (derniereClasse == 1 || derniereClasse == 2 || derniereClasse == 3 || derniereClasse == 5) {
                        source1.disabled = false;
                        source2.disabled = false;
                    }
                    envoyerEtat("arretUrgence", 0);
                    desactiverArretUrgenceModal.hide();
                });

                desactiverArretUrgenceNon.addEventListener("click", () => {
                    arretUrgence.checked = true;
                    desactiverArretUrgenceModal.hide();
                });

                // Gestion Activation manuelle avec modale de confirmation
                activation.addEventListener("change", () => {
                    if (activation.checked) {
                        activationManuelleModal.show();
                    } else {
                        desactiverActivationManuelleModal.show();
                    }
                });

                activationManuelleOui.addEventListener("click", () => {
                    activation.checked = true;
                    arretUrgence.checked = false;
                    arretUrgence.disabled = true;
                    envoyerEtat("arretUrgence", 0);
                    source1.disabled = false;
                    source2.disabled = false;
                    envoyerEtat("activation", 1);
                    activationManuelleModal.hide();
                });

                activationManuelleNon.addEventListener("click", () => {
                    activation.checked = false;
                    activationManuelleModal.hide();
                });

                desactiverActivationManuelleOui.addEventListener("click", () => {
                    activation.checked = false;
                    arretUrgence.disabled = false;
                    source1.checked = false;
                    source2.checked = false;
                    envoyerEtat("source1", 0);
                    envoyerEtat("source2", 0);
                    source1.disabled = true;
                    source2.disabled = true;
                    envoyerEtat("activation", 0);
                    desactiverActivationManuelleModal.hide();
                });

                desactiverActivationManuelleNon.addEventListener("click", () => {
                    activation.checked = true;
                    desactiverActivationManuelleModal.hide();
                });

                // Gestion Source 1 avec pop-up native
                source1.addEventListener("change", () => {
                    if (source1.checked) {
                        source2.checked = false;
                        envoyerEtat("source2", 0);
                        envoyerEtat("source1", 1);
                        showSourcePopup("1");
                    } else {
                        envoyerEtat("source1", 0);
                    }
                });

                // Gestion Source 2 avec pop-up native
                source2.addEventListener("change", () => {
                    if (source2.checked) {
                        source1.checked = false;
                        envoyerEtat("source1", 0);
                        envoyerEtat("source2", 1);
                        showSourcePopup("2");
                    } else {
                        envoyerEtat("source2", 0);
                    }
                });

                window.addEventListener("DOMContentLoaded", () => {
                    const etatArretUrgence = parseInt(arretUrgence.getAttribute('data-etat'));
                    const etatActivation = parseInt(activation.getAttribute('data-etat'));
                    const etatSource1 = parseInt(source1.getAttribute('data-etat'));
                    const etatSource2 = parseInt(source2.getAttribute('data-etat'));

                    arretUrgence.checked = etatArretUrgence === 1;
                    activation.checked = etatActivation === 1;
                    source1.checked = etatSource1 === 1;
                    source2.checked = etatSource2 === 1;

                    if (!activation.checked) {
                        source1.disabled = true;
                        source2.disabled = true;
                    }

                    if (arretUrgence.checked) {
                        activation.disabled = true;
                        source1.disabled = true;
                        source2.disabled = true;
                    }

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
            }
        }

        // Fonction pour mettre à jour la liste des alertes
        function updateAlertsList() {
            fetch('donnees_alertes.php?t=' + new Date().getTime())
                .then(response => {
                    if (!response.ok) throw new Error('Erreur réseau lors de la récupération des alertes : ' + response.statusText);
                    return response.json();
                })
                .then(data => {
                    const alertsContainer = document.querySelector('.alertes-list');
                    if (alertsContainer) {
                        alertsContainer.innerHTML = '';
                        if (data.alertes && data.alertes.length > 0) {
                            data.alertes.forEach(alerte => {
                                const div = document.createElement('div');
                                div.className = alerte.niveau;
                                div.innerHTML = `${alerte.message}<br><small><i>${alerte.date_enregistrement}</i></small>`;
                                alertsContainer.appendChild(div);
                            });
                        } else {
                            alertsContainer.innerHTML = '<div class="alert-info">Aucune alerte récente.</div>';
                        }
                    }
                })
                .catch(error => console.error('Erreur lors de la mise à jour des alertes :', error));
        }

        // Fonction pour mettre à jour le badge des alertes
        function updateAlertBadge() {
            fetch('get_alert_count.php?t=' + new Date().getTime())
                .then(response => {
                    if (!response.ok) throw new Error('Erreur réseau lors de la récupération du compte des alertes : ' + response.statusText);
                    return response.json();
                })
                .then(data => {
                    const badge = document.getElementById('alertBadge');
                    if (badge) {
                        badge.textContent = data.count > 0 ? data.count : '0';
                        badge.style.display = data.count > 0 ? 'inline' : 'none';
                    }
                })
                .catch(error => console.error('Erreur lors de la mise à jour du badge :', error));
        }

        // Mettre à jour la liste des alertes et le badge toutes les 5 secondes
        setInterval(() => {
            updateAlertsList();
            updateAlertBadge();
        }, 1000);

        // Mise à jour initiale au chargement de la page
        window.addEventListener('load', () => {
            updateAlertsList();
            updateAlertBadge();
        });

        // Réinitialiser le badge après clic sur l'icône de la cloche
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
                        if (badge) {
                            badge.textContent = '0';
                            badge.style.display = 'none';
                        }
                        window.location.href = 'alertes.php';
                    }
                })
                .catch(error => console.error('Erreur lors de la réinitialisation :', error));
        });
    </script>
</body>
</html>