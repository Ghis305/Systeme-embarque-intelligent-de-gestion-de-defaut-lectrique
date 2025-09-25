// Cette fonction récupère les données dynamiquement
function fetchAndUpdateData() {
  fetch('get_table.php')
    .then(response => response.text())
    .then(html => {
      document.getElementById('table-dynamique').innerHTML = html;
    })
    .catch(error => console.error("Erreur de chargement :", error));
}

// Appel initial au chargement de la page
window.addEventListener("DOMContentLoaded", () => {
  fetchAndUpdateData();

  // Initialisation des barres de progression
  const bars = document.querySelectorAll(".progress-bar-animated");
  bars.forEach(bar => {
    const value = bar.getAttribute("data-progress");
    bar.style.width = value + "%";
  });

  // Rafraîchissement manuel
  document.getElementById("refreshButton").addEventListener("click", fetchAndUpdateData);
});

// Actualisation automatique toutes les 1 secondes
setInterval(fetchAndUpdateData, 1000);




  document.addEventListener("DOMContentLoaded", function () {
    const progressBars = document.querySelectorAll(".progress-bar-animated");
    progressBars.forEach(bar => {
      const progress = bar.getAttribute("data-progress");
      bar.style.width = progress + "%";
    });
  });


  window.addEventListener('DOMContentLoaded', () => {
    const barres = document.querySelectorAll('.barre-remplie');
    barres.forEach(barre => {
      const largeur = barre.style.width;
      barre.style.width = '0'; // Réinitialise
      setTimeout(() => {
        barre.style.width = largeur; // Applique après un délai
      }, 100); // Légère attente pour déclencher l'animation
    });
  });


