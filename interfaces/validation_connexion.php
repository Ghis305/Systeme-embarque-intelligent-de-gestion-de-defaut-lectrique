<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="font-awesome/css/all.min.css" />
    <title>Code de Vérification</title>
    <link rel="stylesheet" href="styles/validation_connexion.css" />
</head>
<body>
    <div class="container">
        <a href="inscription.php" style="position: absolute; left: 20px; top: 20px; color: #006aff; text-decoration:none;"><i class="fas fa-arrow-left"></i></a>
        <div class="logo">
            <a href="#" class="nav__logo"><i class="fa-solid fa-bolt"></i> Power Suite</a>
        </div>
        <h2 style="margin-top:20px;">Code de Vérification</h2>
        <p>Nous vous avons envoyé un code de vérification par SMS au<br><?php echo htmlspecialchars($_GET['phone'] ?? '06 53 57 96 31'); ?></p>
        <div class="code-input">
            <form method="POST" action="verify.php" id="verificationForm">
                <input type="text" name="code[]" maxlength="1">
                <input type="text" name="code[]" maxlength="1">
                <input type="text" name="code[]" maxlength="1">
                <input type="text" name="code[]" maxlength="1">
                <input type="text" name="code[]" maxlength="1">
                <input type="text" name="code[]" maxlength="1">
                <input type="hidden" name="phone" value="<?php echo htmlspecialchars($_GET['phone'] ?? ''); ?>">
            </form>
        </div>
        <div id="errorMessage" style="color: red; display: none; margin-top: 10px;">Le code de vérification n'est pas correcte, veuillez saisir le bon !</div>
        <p>Vous n’avez pas de SMS ? <span class="resend" style="text-decoration:none;">Renvoyer un code de vérification</span></p>
        <a href="index.html">
            <button style="margin-top:20px;" type="submit" form="verificationForm">Vérifier</button>
        </a>
        <p class="terms">En vous inscrivant, vous acceptez les Conditions Générales de l’Application Power Suite.</p>
        <div id="dashboardButton" style="display: none; margin-top: 20px;">
            <a href="dashboard.php"><button>Aller au dashboard</button></a>
        </div>
        <div id="successPopup" style="position: fixed; bottom: 20px; left: 20px; background-color: #4CAF50; color: white; padding: 10px; display: none;">Vérification réussie !</div>
    </div>
    <script>
// Animation des champs de saisie
const inputs = document.querySelectorAll('.code-input input[type="text"]');
inputs.forEach((input, index) => {
    input.addEventListener('focus', () => {
        input.style.transform = 'scale(1.1)';
        input.style.transition = 'transform 0.2s';
    });
    input.addEventListener('blur', () => {
        input.style.transform = 'scale(1)';
    });

    // Gestion du saut automatique au champ suivant
    input.addEventListener('input', (e) => {
        const value = e.target.value;
        if (/^\d$/.test(value) && index < inputs.length - 1) {
            inputs[index + 1].focus();
        } else if (value.length === 0 && !/^\d$/.test(value)) {
            input.value = '';
        }
    });

    // Gestion de la touche Backspace pour revenir au champ précédent
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && input.value === '' && index > 0) {
            inputs[index - 1].focus();
        }
    });
});

// Effet de survol sur le bouton
const button = document.querySelector('button');
button.addEventListener('mouseover', () => {
    button.style.backgroundColor = '#0055cc';
    button.style.transform = 'translateY(-2px)';
    button.style.transition = 'all 0.2s';
});
button.addEventListener('mouseout', () => {
    button.style.backgroundColor = '#006aff';
    button.style.transform = 'translateY(0)';
});

// Gestion du formulaire et vérification
document.getElementById('verificationForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const codeInputs = this.querySelectorAll('input[name="code[]"]');
    const code = Array.from(codeInputs).map(input => input.value).join('');
    const phone = this.querySelector('input[name="phone"]').value;

    // Validation du code
    if (code.length !== 6 || !/^\d{6}$/.test(code)) {
        showBootstrapAlert('Veuillez entrer un code de vérification à 6 chiffres !', 'danger');
        return;
    }

    fetch('verify.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `code=${encodeURIComponent(code)}&phone=${encodeURIComponent(phone)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showBootstrapAlert('Vérification réussie !', 'success');
            setTimeout(() => {
                document.querySelector('button').style.display = 'none';
                document.getElementById('dashboardButton').style.display = 'block';
                document.getElementById('errorMessage').style.display = 'none';
                // Redirection après 5 secondes
                setTimeout(() => window.location.href = 'dashboard.php', 5000);
            }, 5000);
        } else {
            showBootstrapAlert('Le code de vérification n\'est pas correcte, veuillez saisir le bon !', 'danger');
            console.log('Réponse du serveur :', data); // Débogage
        }
    })
    .catch(error => console.error('Erreur lors de la vérification :', error));
});

// Fonction pour afficher une alerte Bootstrap personnalisée
function showBootstrapAlert(message, type) {
    // Supprimer l'ancienne alerte si elle existe
    const existingAlert = document.getElementById('customAlert');
    if (existingAlert) existingAlert.remove();

    // Définir la classe et le style selon le type (success ou danger)
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const shadowColor = type === 'success' ? 'rgba(0, 128, 0, 0.5)' : 'rgba(255, 0, 0, 0.5)';

    // Créer une nouvelle alerte Bootstrap
    const alertDiv = document.createElement('div');
    alertDiv.id = 'customAlert';
    alertDiv.className = `alert ${alertClass} position-fixed top-0 start-50 translate-middle-x mt-3 p-3`;
    alertDiv.style.cssText = `
        z-index: 1050;
        max-width: 90%;
        animation: fadeIn 0.3s ease-in, fadeOut 0.5s ease-out 4.5s forwards;
    `;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" aria-label="Close" onclick="this.parentElement.remove()"></button>
    `;

    // Ajouter au body
    document.body.appendChild(alertDiv);

    // Animation CSS
    const styleSheet = document.createElement('style');
    styleSheet.textContent = `
        @keyframes fadeIn {
            from { opacity: 0; transform: translate(-50%, -10px); }
            to { opacity: 1; transform: translate(-50%, 0); }
        }
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
    `;
    document.head.appendChild(styleSheet);

    // Supprimer après 5 secondes
    setTimeout(() => {
        alertDiv.classList.add('fade');
        setTimeout(() => alertDiv.remove(), 500); // Temps pour l'animation de disparition
    }, 4500); // 4.5s avant le début de la disparition, total 5s
}

// Pop-up pour erreur de connexion
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('error') === 'invalid_credentials') {
    showBootstrapAlert('L\'email ou le mot de passe est incorrect.', 'danger');
}
    </script>
</body>
</html>