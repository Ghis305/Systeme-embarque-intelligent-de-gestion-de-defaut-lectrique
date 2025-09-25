function toggleForm(formType) {
  const loginForm = document.querySelector(".login-form");
  const registerForm = document.querySelector(".register-form");
  const loginWelcome = document.querySelector(".login-welcome");
  const registerWelcome = document.querySelector(".register-welcome");

  if (!loginForm || !registerForm || !loginWelcome || !registerWelcome) {
    console.error("Un élément requis est manquant dans le DOM.");
    return;
  }

  loginForm.classList.remove("active");
  registerForm.classList.remove("active");
  loginWelcome.classList.remove("active");
  registerWelcome.classList.remove("active");

  if (formType === "login") {
    loginForm.classList.add("active");
    registerWelcome.classList.add("active");
  } else if (formType === "register") {
    registerForm.classList.add("active");
    loginWelcome.classList.add("active");
    initializeRegistration();
  }
}

function togglePassword(inputId) {
  const passwordInput = document.getElementById(inputId);
  const eyeIcon = passwordInput?.nextElementSibling?.querySelector("i");
  if (passwordInput && eyeIcon) {
    if (passwordInput.type === "password") {
      passwordInput.type = "text";
      eyeIcon.classList.remove("fa-eye");
      eyeIcon.classList.add("fa-eye-slash");
    } else {
      passwordInput.type = "password";
      eyeIcon.classList.remove("fa-eye-slash");
      eyeIcon.classList.add("fa-eye");
    }
  }
}

function switchStep(direction) {
  const step1 = document.getElementById("step1");
  const step2 = document.getElementById("step2");
  const backButton = document.getElementById("backButton");
  const nextButton = document.getElementById("nextButton");
  const progress = document.getElementById("progress");
  const submitButton = document.getElementById("submitButton");
  const checkbox = document.getElementById("checkIndeterminate");

  if (direction === "next" && !step2.classList.contains("active")) {
    step1.classList.add("exit");
    setTimeout(() => {
      step1.style.display = "none";
      step2.style.display = "block";
      step2.classList.add("active");
      backButton.style.display = "flex";
      nextButton.style.display = "none";
      progress.style.width = "50%";
      submitButton.style.display = checkbox.checked ? "block" : "none";
    }, 500);
  } else if (direction === "back" && step2.classList.contains("active")) {
    step2.classList.remove("active");
    setTimeout(() => {
      step2.style.display = "none";
      step1.style.display = "block";
      step1.classList.remove("exit");
      backButton.style.display = "none";
      nextButton.style.display = "flex";
      progress.style.width = "0%";
      submitButton.style.display = "none";
    }, 500);
  }
}

function initializeRegistration() {
  const step1 = document.getElementById("step1");
  const step2 = document.getElementById("step2");
  const progress = document.getElementById("progress");
  const submitButton = document.getElementById("submitButton");
  const backButton = document.getElementById("backButton");
  const nextButton = document.getElementById("nextButton");
  const inputs = {
    step1: [
      document.getElementById("establishmentName"),
      document.getElementById("email"),
      document.getElementById("registerPassword")
    ],
    step2: [
      document.getElementById("address"),
      document.getElementById("phone"),
      document.getElementById("identification")
    ]
  };
  const checkbox = document.getElementById("checkIndeterminate");
  const form = document.getElementById("registerForm");

  let progressValue = 0;

  backButton.style.display = "none";
  nextButton.style.display = "flex";

  inputs.step1.forEach((input) => {
    input.addEventListener("input", () => {
      const filledCount = inputs.step1.filter(input => input.value.trim() !== "").length;
      progressValue = (filledCount / 3) * 50;
      progress.style.width = `${progressValue}%`;
    });
  });

  inputs.step2.forEach((input) => {
    input.addEventListener("input", () => {
      const filledCountStep1 = inputs.step1.filter(input => input.value.trim() !== "").length;
      const filledCountStep2 = inputs.step2.filter(input => input.value.trim() !== "").length;
      progressValue = ((filledCountStep1 / 3) * 50) + ((filledCountStep2 / 3) * 50);
      progress.style.width = `${progressValue}%`;
      submitButton.style.display = checkbox.checked && filledCountStep2 === 3 ? "block" : "none";
    });
  });

  checkbox.addEventListener("change", () => {
    const filledCountStep2 = inputs.step2.filter(input => input.value.trim() !== "").length;
    submitButton.style.display = checkbox.checked && filledCountStep2 === 3 ? "block" : "none";
  });

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    console.log("Formulaire d'inscription soumis");
    if (!checkbox.checked) {
      showNotification("Veuillez accepter les termes et conditions.", "error");
      return;
    }

    const establishmentName = document.getElementById("establishmentName").value;
    const email = document.getElementById("email").value;
    const password = document.getElementById("registerPassword").value;
    const address = document.getElementById("address").value;
    const phone = document.getElementById("phone").value;
    const identification = document.getElementById("identification").value;

    if (!establishmentName || !email || !password || !address || !phone || !identification) {
      showNotification("Veuillez remplir tous les champs.", "error");
      return;
    }

    try {
      const response = await fetch("register.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded"
        },
        body: new URLSearchParams({
          establishment_name: establishmentName,
          email: email,
          password: password,
          address: address,
          phone: phone,
          identification: identification
        })
      });

      const result = await response.text();
      console.log("Réponse du serveur (inscription) :", result);

      if (result.includes("success")) {
        window.location.href = "index.html?status=success";
      } else if (result.includes("email_exists")) {
        showNotification("Cet email est déjà utilisé. Veuillez utiliser un autre email.", "error");
      } else {
        showNotification("Une erreur est survenue. Veuillez réessayer.", "error");
      }
    } catch (error) {
      console.error("Erreur fetch (inscription) :", error);
      showNotification("Une erreur est survenue. Veuillez réessayer.", "error");
    }
  });

  const urlParams = new URLSearchParams(window.location.search);
  const status = urlParams.get("status");
  if (status === "success") {
    console.log("Succès d'inscription détecté");
    showWelcomeDialog();
    form.reset();
    progress.style.width = "0%";
    step2.style.display = "none";
    step1.style.display = "block";
    step2.classList.remove("active");
    backButton.style.display = "none";
    nextButton.style.display = "flex";
    submitButton.style.display = "none";
  }

  if (document.querySelector(".register-form").classList.contains("active")) {
    progressValue = 0;
    progress.style.width = `${progressValue}%`;
  }
}

// Gestion de la soumission du formulaire de connexion
document.addEventListener("DOMContentLoaded", () => {
  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    loginForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      console.log("Formulaire de connexion soumis");

      const email = loginForm.querySelector("input[name='email']").value;
      const password = loginForm.querySelector("input[name='password']").value;

      console.log("Email soumis :", email);
      console.log("Mot de passe soumis :", password);

      try {
        const response = await fetch("login.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded"
          },
          body: new URLSearchParams({
            email: email,
            password: password
          })
        });

        const result = await response.json();
        console.log("Réponse du serveur (connexion) :", result);

        if (result.status === "success" && result.redirect) {
          console.log("Redirection vers :", result.redirect);
          window.location.href = result.redirect;
        } else {
          showLoginError(result.message || "Une erreur est survenue. Veuillez réessayer.");
        }
      } catch (error) {
        console.error("Erreur fetch (connexion) :", error);
        showLoginError("Une erreur réseau est survenue. Veuillez réessayer.");
      }
    });
  } else {
    console.error("Formulaire de connexion introuvable dans le DOM.");
  }
});

// Fonction pour afficher les notifications d'erreur de connexion
function showLoginError(message) {
  console.log("Affichage de l'erreur de connexion :", message);
  const notification = document.createElement("div");
  notification.className = "notification error login-error";
  notification.innerHTML = `
    <div class="notification-header">
      <i class="fas fa-exclamation-circle"></i>
      Erreur
    </div>
    <div class="notification-content">
      ${message}
    </div>
    <i class="fas fa-times" onclick="this.parentElement.remove()"></i>
  `;
  document.body.appendChild(notification);

  notification.style.opacity = '1';
  setTimeout(() => {
    notification.style.opacity = "0";
    setTimeout(() => notification.remove(), 500);
  }, 5000);
}

// Fonction pour afficher les notifications (pour l'inscription)
function showNotification(message, type = "success") {
  const notification = document.createElement("div");
  notification.className = `notification ${type}`;
  notification.innerHTML = `
    <div class="notification-header">
      <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
      ${type === 'success' ? 'Succès' : 'Erreur'}
    </div>
    <div class="notification-content">
      ${message}
    </div>
    <i class="fas fa-times" onclick="this.parentElement.remove()"></i>
  `;
  document.body.appendChild(notification);

  notification.style.opacity = '1';
  setTimeout(() => {
    notification.style.opacity = "0";
    setTimeout(() => notification.remove(), 500);
  }, 5000);
}

// Fonction pour afficher la boîte de dialogue de bienvenue
function showWelcomeDialog() {
  const dialog = document.createElement("div");
  dialog.className = "welcome-dialog";
  dialog.innerHTML = `
    <div class="dialog-content">
      <h2>Bienvenue sur Power Suite!</h2>
      <p>Votre inscription a été effectuée avec succès.</p>
      <button onclick="this.parentElement.parentElement.remove()">Fermer</button>
    </div>
  `;
  document.body.appendChild(dialog);
}

// Initialisation globale
document.addEventListener("DOMContentLoaded", () => {
  console.log("JavaScript chargé");
  const loginForm = document.querySelector(".login-form");
  const registerForm = document.querySelector(".register-form");
  const loginWelcome = document.querySelector(".login-welcome");
  const registerWelcome = document.querySelector(".register-welcome");

  if (loginForm && registerForm && loginWelcome && registerWelcome) {
    loginForm.classList.add("active");
    registerForm.classList.remove("active");
    loginWelcome.classList.remove("active");
    registerWelcome.classList.add("active");
  }
  toggleForm("login");
});