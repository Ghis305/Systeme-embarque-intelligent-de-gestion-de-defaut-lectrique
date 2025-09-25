<?php
// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "interface_inverseur");

// Vérifie la connexion
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// Compter le nombre d'alertes nouvelles
$sqlAlerts = "SELECT COUNT(*) FROM messages_recents WHERE is_new = 1";
$resultAlerts = $conn->query($sqlAlerts);
$alertCount = $resultAlerts->fetch_row()[0] ?? 0;

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="boxicons/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="font-awesome/css/all.min.css">
    <link rel="stylesheet" href="styles/assistance.css">
    <title>Assistance Chatbot || Power Suite</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }

        :root {
            --grey: #F1F0F6;
            --dark-grey: #8D8D8D;
            --light: #fff;
            --dark: #000;
            --green: #81D43A;
            --light-green: #E3FFCB;
            --blue: #1775F1;
            --light-blue: #D0E4FF;
            --dark-blue: #0C5FCD;
            --red: #FC3B56;
        }

        html {
            overflow-x: hidden;
        }

        body {
            background: var(--grey);
            overflow-x: hidden;
            height: 745px;
        }

        a {
            text-decoration: none;
        }

        li {
            list-style: none;
        }

        /* SIDEBAR */
        #sidebar {
            position: fixed;
            max-width: 260px;
            width: 100%;
            background: var(--light);
            top: 0;
            left: 0;
            height: 100%;
            overflow-y: auto;
            scrollbar-width: none;
            transition: all .3s ease;
            z-index: 200;
        }
        #sidebar.hide {
            max-width: 60px;
        }
        #sidebar.hide:hover {
            max-width: 260px;
        }
        #sidebar::-webkit-scrollbar {
            display: none;
        }
        #sidebar .brand {
            font-size: 24px;
            display: flex;
            align-items: center;
            height: 64px;
            font-weight: 700;
            color: var(--blue);
            position: sticky;
            top: 0;
            left: 0;
            z-index: 100;
            background: var(--light);
            transition: all .3s ease;
            padding: 0 2px;
        }
        #sidebar .icon {
            min-width: 48px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right: 6px;
        }
        #sidebar .side-menu {
            margin: 36px 0;
            padding: 0 20px;
            transition: all .3s ease;
        }
        #sidebar.hide .side-menu {
            padding: 0 6px;
        }
        #sidebar.hide:hover .side-menu {
            padding: 0 20px;
        }
        #sidebar .side-menu a {
            display: flex;
            align-items: center;
            font-size: 14px;
            color: var(--dark);
            padding: 12px 16px 12px 0;
            transition: all .3s ease;
            border-radius: 10px;
            margin: 4px 0;
            white-space: nowrap;
        }
        #sidebar .side-menu > li > a:hover {
            background: var(--grey);
        }
        #sidebar .side-menu > li > a.active {
            background: var(--blue);
            color: var(--light);
        }
        #sidebar .divider {
            margin-top: 24px;
            font-size: 12px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--dark-grey);
            transition: all .3s ease;
            white-space: nowrap;
        }
        #sidebar.hide:hover .divider {
            text-align: left;
        }
        #sidebar.hide .divider {
            text-align: center;
        }

        /* CONTENT */
        #content {
            position: relative;
            width: calc(100% - 260px);
            left: 260px;
            transition: all .3s ease;
        }
        #sidebar.hide + #content {
            width: calc(100% - 60px);
            left: 60px;
        }
        nav {
            position: sticky;
            background: var(--light);
            height: 64px;
            padding: 0 20px;
            display: flex;
            align-items: center;
            grid-gap: 28px;
            top: 0;
            left: 0;
            z-index: 100;
        }
        nav .toggle-sidebar {
            font-size: 18px;
            cursor: pointer;
        }
        nav form {
            max-width: 400px;
            width: 100%;
            margin-right: auto;
        }
        nav .form-group {
            position: relative;
        }
        nav .form-group input {
            width: 100%;
            background: var(--grey);
            border-radius: 5px;
            border: none;
            outline: none;
            padding: 10px 36px 10px 16px;
            transition: all .3s ease;
        }
        nav .form-group input:focus {
            box-shadow: 0 0 0 1px var(--blue), 0 0 0 4px var(--light-blue);
        }
        nav .form-group .icon {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            right: 16px;
            color: var(--dark-grey);
        }
        nav .nav-link .icon {
            font-size: 18px;
            color: var(--dark);
        }
        nav .nav-link .badge {
            position: absolute;
            top: -12px;
            right: -12px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            border: 2px solid var(--light);
            background: var(--red);
            display: flex;
            justify-content: center;
            align-items: center;
            color: var(--light);
            font-size: 10px;
            font-weight: 700;
        }
        nav .divider {
            width: 1px;
            background: var(--grey);
            height: 12px;
            display: block;
        }
        nav .profile img {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            cursor: pointer;
        }
        nav .profile .profile-link {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            background: var(--light);
            padding: 10px 0;
            box-shadow: 4px 4px 16px rgba(0, 0, 0, .1);
            border-radius: 10px;
            width: 160px;
            opacity: 0;
            pointer-events: none;
            transition: all .3s ease;
        }
        nav .profile .profile-link.show {
            opacity: 1;
            pointer-events: visible;
            top: 100%;
        }
        nav .profile .profile-link a {
            padding: 10px 16px;
            display: flex;
            grid-gap: 10px;
            font-size: 14px;
            color: var(--dark);
            align-items: center;
            transition: all .3s ease;
        }
        nav .profile .profile-link a:hover {
            background: var(--grey);
        }
       
        main .title {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        main .breadcrumbs {
            display: flex;
            grid-gap: 6px;
        }
        main .breadcrumbs li,
        main .breadcrumbs li a {
            font-size: 14px;
        }
        main .breadcrumbs li a {
            color: var(--blue);
        }
        main .breadcrumbs li a.active,
        main .breadcrumbs li.divider {
            color: var(--dark-grey);
            pointer-events: none;
        }

        /* Chat Styles */
        .chat-header {
            text-align: center;
            margin-bottom: 20px;
        }
        .chat-header .title {
            font-size: 2rem;
            font-weight: 600;
            color: #333;
        }
        .chat-container {
            max-width: 900px;
            margin: 20px auto;
            height: calc(78vh - 30px);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: transparent;
        }
        .chat-box {
            flex: 1 1 auto;
            overflow-y: auto;
            padding: 20px;
            min-height: 550px;
        }
        .message {
            margin: 10px 0;
            padding: 12px 16px;
            border-radius: 8px;
            width: fit-content; /* S'adapte à la largeur du contenu */
            max-width: 80%; /* Limite maximale */
            min-width: 10px; /* Largeur minimale */
            line-height: 1.5;
            word-wrap: break-word;
            display: block; /* Force l'empilement vertical */
        }
        .user-message {
            background-color: var(--blue);
            color: white;
            margin-left: auto;
            text-align: right;
        }
        .bot-message {
            background-color: var(--light-green);
            color: #333;
            margin-right: auto;
        }
        .chat-input-container {
            padding: 10px;
            background: var(--light);
            border-radius: 0 0 20px 20px;
            width: 100%;
            min-height: 60px;
            transform: translateY(-20px);
        }
        .chat-input {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .chat-input input {
            flex: 1;
            padding: 10px 15px;
            border: none;
            border-radius: 20px;
            font-size: 1rem;
            background-color: var(--grey);
        }
        .chat-input button {
            background-color: var(--blue);
            color: white;
            border: none;
            border-radius: 50px;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .chat-input button:hover {
            background-color: var(--dark-blue);
        }
        .chat-input button i {
            font-size: 1.2rem;
        }

        @media (max-width: 820px) {
            .chat-container {
                max-width: 100%;
                margin: 10px;
                height: calc(70vh - 120px);
            }
            .chat-box {
                max-height: calc(100vh - 180px);
            }
            .chat-header .title {
                font-size: 1.5rem;
            }
            .chat-input-container {
                padding: 8px;
            }
            .chat-input input {
                font-size: 0.9rem;
            }
            .chat-input button {
                width: 40px;
                height: 40px;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <section id="sidebar" class="sidebar">
        <a href="#" class="brand" style="transform: translateX(10px);"><i class="fa-solid fa-bolt icon"></i>Power Suite</a>
        <ul class="side-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-table-columns icon"></i>Dashboard</a></li>
            <li><a href="grandeurs_mesurées.php"><i class="fa-solid fa-bolt icon"></i>Grandeur mesurées</a></li>
            <li><a href="graphiques.php"><i class="fa-solid fa-chart-line icon"></i>Graphiques</a></li>
            <li><a href="decision_ia.php"><i class="fa-solid fa-brain icon"></i>Décision IA</a></li>
            <li><a href="alertes.php"><i class="fa-solid fa-bell icon"></i>Alertes</a></li>
            <li><a href="configuration.php"><i class="fa-solid fa-gear icon"></i>Configuration</a></li>
            <li><a href="assistance.php" class="active"><i class="fa-solid fa-comment-dots icon"></i>Assistance</a></li>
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

    <!-- CONTENT -->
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
            <div class="chat-header">
                <h1 class="title">Assistance IA</h1>
            </div>
            <div class="chat-container">
                <div class="chat-box" id="chatBox">
                    <!-- Les messages seront ajoutés ici dynamiquement -->
                    <div class="message bot-message">Bienvenue ! Comment puis-je vous aider aujourd'hui ?</div>
                </div>
                <div class="chat-input-container">
                    <div class="chat-input">
                        <input type="text" id="userInput" placeholder="Tapez votre message..." class="form-control" />
                        <button onclick="sendMessage()" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i></button>
                    </div>
                </div>
            </div>
        </main>
        <!-- MAIN -->
    </section>
    <!-- CONTENT -->

    <!-- JavaScript pour le Chatbot et autres interactions -->
<!-- JavaScript pour le Chatbot et autres interactions -->
<script>
    async function sendMessage() {
        const userInput = document.getElementById('userInput').value.trim();
        if (!userInput) return;

        // Afficher le message de l'utilisateur
        const chatBox = document.getElementById('chatBox');
        const userMessage = document.createElement('div');
        userMessage.className = 'message user-message';
        userMessage.textContent = userInput;
        chatBox.appendChild(userMessage);

        // Appel au proxy local
        try {
            const response = await fetch('proxy_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    query: userInput
                })
            });
            const data = await response.json();
            const botMessage = document.createElement('div');
            botMessage.className = 'message bot-message';
            botMessage.textContent = data.response || 'Désolé, je n’ai pas compris votre demande.';
            chatBox.appendChild(botMessage);
        } catch (error) {
            console.error('Erreur:', error);
            const botMessage = document.createElement('div');
            botMessage.className = 'message bot-message';
            botMessage.textContent = 'Erreur lors de la connexion à l’IA. Veuillez réessayer. Détails : ' + error.message;
            chatBox.appendChild(botMessage);
        }

        // Faire défiler vers le bas
        chatBox.scrollTop = chatBox.scrollHeight;
        // Réinitialiser l'input
        document.getElementById('userInput').value = '';
    }

    // Envoi avec la touche Entrée
    document.getElementById('userInput').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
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

    window.addEventListener('click', function (e) {
        if (e.target !== imgProfile && e.target !== dropdownProfile) {
            if (dropdownProfile.classList.contains('show')) {
                dropdownProfile.classList.remove('show');
            }
        }
    });

    // Fonction pour mettre à jour le badge des alertes
    function updateAlertBadge() {
        fetch('get_alert_count.php')
            .then(response => response.json())
            .then(data => {
                const badge = document.getElementById('alertBadge');
                if (badge) {
                    badge.textContent = data.count > 0 ? '1' : '0';
                    badge.style.display = data.count > 0 ? 'inline' : 'none';
                }
            })
            .catch(error => console.error('Erreur lors de la récupération des alertes:', error));
    }

    // Mettre à jour toutes les 5 secondes (plus réactif)
    setInterval(updateAlertBadge, 5000);

    // Mettre à jour au chargement initial
    window.addEventListener('load', updateAlertBadge);

    // Réinitialiser le badge après clic sur l'icône de la cloche
    document.getElementById('alertBell').addEventListener('click', function(event) {
        event.preventDefault();
        fetch('reset_alert_count.php')
            .then(response => response.json())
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
            .catch(error => console.error('Erreur lors de la réinitialisation:', error));
    });
</script>
</body>
</html>