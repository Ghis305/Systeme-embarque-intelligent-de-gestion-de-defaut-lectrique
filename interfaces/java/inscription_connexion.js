const container = document.querySelector('.container');
const registerBtn = document.querySelector('.register-btn');
const loginBtn = document.querySelector('.login-btn');

registerBtn.addEventListener('click', () => {
   container.classList.add('active');
});

loginBtn.addEventListener('click', () => {
   container.classList.remove('active');
});

// Fonction pour afficher une notification
function showNotification(message, type = 'success') {
    var notification = document.getElementById("notification");
    
    // Appliquer la classe de type de notification (success, error, info)
    notification.className = 'notification ' + type;
    
    // Afficher le message
    notification.innerHTML = message;

    // Afficher la notification avec effet d'apparition
    notification.style.display = 'block';
    setTimeout(function() {
        notification.style.opacity = 1;
    }, 10);

    // Cacher la notification après 3 secondes
    setTimeout(function() {
        notification.style.opacity = 0;
        setTimeout(function() {
            notification.style.display = 'none';
        }, 500);
    }, 3000);
}
