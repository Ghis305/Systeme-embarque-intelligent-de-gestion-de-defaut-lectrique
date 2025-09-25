<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="font-awesome/css/all.min.css" />
    <title>Inscription || Connexion sur Power Suite</title>
    <link rel="stylesheet" href="styles/inscription.css" />
</head>
<body>
    <div class="container">
      <!-- Left Side: Form -->
      <div class="form-container">
        <div class="form-box" id="formBox">
          <!-- Login Form -->
          <div class="form login-form">
            <h2>Se connecter</h2>
            <form id="loginForm" action="login.php" method="POST">
              <div class="input-group">
                <input type="email" name="email" placeholder="votre@gmail.com" required />
                <span class="icon"><i class="fas fa-envelope"></i></span>
              </div>
              <div class="input-group">
                <input type="password" name="password" placeholder="Password" id="loginPassword" required />
                <span class="toggle-password" onclick="togglePassword('loginPassword')"><i class="fas fa-eye"></i></span>
              </div>
              <a href="#" class="forgot">Mot de passe oublié?</a>
              <button type="submit" class="btn btn-primary w-100">Se connecter</button>
            </form>
            <p>Connexion à Power Suite</p>
            <div class="social-icons">
              <a href="#"><img src="images/google.png" alt="Google" /></a>
              <a href="#"><img src="images/fb.png" alt="Facebook" /></a>
              <a href="#"><img src="images/gitub.png" alt="GitHub" /></a>
              <a href="#"><img src="images/linkedin.png" alt="LinkedIn" /></a>
            </div>
          </div>
          <!-- Registration Form -->
          <div class="form register-form">
            <h2>Inscription</h2>
            <form id="registerForm">
              <div class="progress-container">
                <button type="button" id="backButton" style="display: none;" onclick="switchStep('back')">
                  <i class="fas fa-arrow-left"></i>
                </button>
                <div class="progress-bar">
                  <div class="progress" id="progress"></div>
                </div>
                <button type="button" id="nextButton" onclick="switchStep('next')">
                  <i class="fas fa-arrow-right"></i>
                </button>
              </div>
              <!-- Étape 1 : 3 premiers champs -->
              <div class="step step-1" id="step1">
                <div class="input-group">
                  <input type="text" placeholder="Nom de l'Établissement" required id="establishmentName" name="establishment_name" />
                  <span class="icon"><i class="fas fa-building"></i></span>
                </div>
                <div class="input-group">
                  <input type="email" placeholder="votre@gmail.com" required id="email" name="email" />
                  <span class="icon"><i class="fas fa-envelope"></i></span>
                </div>
                <div class="input-group">
                  <input type="password" placeholder="Mot de passe" required id="registerPassword" name="password" />
                  <span class="toggle-password" onclick="togglePassword('registerPassword')"><i class="fas fa-eye"></i></span>
                </div>
              </div>
              <!-- Étape 2 : 3 derniers champs -->
              <div class="step step-2" id="step2" style="display: none;">
                <div class="input-group">
                  <input type="text" placeholder="Adresse Complète" required id="address" name="address" />
                  <span class="icon"><i class="fas fa-map-marker-alt"></i></span>
                </div>
                <div class="input-group">
                  <input type="tel" placeholder="+229 01..." required id="phone" name="phone" />
                  <span class="icon"><i class="fas fa-phone"></i></span>
                </div>
                <div class="input-group">
                  <input type="text" placeholder="Numéro d'Identification" required id="identification" name="identification" />
                  <span class="icon"><i class="fas fa-id-card"></i></span>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" value="" id="checkIndeterminate">
                  <label class="form-check-label" for="checkIndeterminate">
                    J'accepte les termes et conditions
                  </label>
                </div>
                <button type="submit" id="submitButton" style="display: none;" class="btn btn-primary w-100">S'inscrire</button>
              </div>
            </form>
            <p>Inscription sur Power Suite</p>
            <div class="social-icons">
              <a href="#"><img src="images/google.png" alt="Google" /></a>
              <a href="#"><img src="images/fb.png" alt="Facebook" /></a>
              <a href="#"><img src="images/gitub.png" alt="GitHub" /></a>
              <a href="#"><img src="images/linkedin.png" alt="LinkedIn" /></a>
            </div>
          </div>
        </div>
      </div>
      <!-- Right Side: Welcome Message -->
      <div class="welcome-container">
        <div class="welcome-box login-welcome">
          <h1>Bienvenue sur Power Suite!</h1>
          <p>Vous avez déjà un compte?</p>
          <button onclick="toggleForm('login')" class="btn btn-outline-primary">Se connecter</button>
        </div>
        <div class="welcome-box register-welcome">
          <h1>Bienvenue sur Power Suite!</h1>
          <p>Vous n'avez pas un compte?</p>
          <button onclick="toggleForm('register')" class="btn btn-outline-primary">S'inscrire</button>
        </div>
      </div>
    </div>
    <script src="java/inscription.js"></script>
</body>
</html>