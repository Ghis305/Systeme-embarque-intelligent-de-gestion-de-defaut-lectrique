CREATE TABLE users (
  id int NOT NULL AUTO_INCREMENT,
  establishment_name varchar(255) NOT NULL,
  email varchar(100) NOT NULL,
  password varchar(255) NOT NULL,
  address text NOT NULL,
  phone varchar(20) NOT NULL,
  identification varchar(50) NOT NULL,
  verification_code varchar(6) NOT NULL,
  created_at timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
)



CREATE TABLE mesures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tension FLOAT DEFAULT 0,
    courant FLOAT DEFAULT 0,
    puissance FLOAT DEFAULT 0,
    puissance_reactive FLOAT DEFAULT 0,
    facteur_puissance FLOAT DEFAULT 0,
    frequence FLOAT DEFAULT 0,
    classe INT DEFAULT 0,
    current_source VARCHAR(50) DEFAULT '',
    date_enregistrement DATETIME DEFAULT CURRENT_TIMESTAMP
);



CREATE TABLE seuils (  
    id INT AUTO_INCREMENT PRIMARY KEY,  
    tension FLOAT,  
    courant FLOAT,      
    puissance FLOAT,    
    puissance_reactive FLOAT, 
    facteur_puissance FLOAT, 
    frequence FLOAT  
);



CREATE TABLE etats_boutons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_bouton VARCHAR(255) NOT NULL,
    etat TINYINT(1) NOT NULL DEFAULT 0,
    date_enregistrement TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE(nom_bouton(100)) 
);



CREATE DATABASE IF NOT EXISTS assistance;
USE assistance;

CREATE TABLE questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    questions TEXT NOT NULL,
    reponse TEXT NOT NULL
);



CREATE TABLE configuration (
    id INT AUTO_INCREMENT PRIMARY KEY,
    condition_nom VARCHAR(50), 
    grandeur VARCHAR(50),     
    plage_inferieure FLOAT,  
    plage_superieure FLOAT   
);
INSERT INTO configuration (condition_nom, grandeur, plage_inferieure, plage_superieure) VALUES
-- 1️⃣ Condition Normal
('Normal', 'Tension (V)', 220, 240),
('Normal', 'Courant (A)', 5, 15),
('Normal', 'Puissance Active (KW)', 1100, 3600),  
('Normal', 'Facteur de Puissance', 0.95, 1.0),
('Normal', 'Fréquence (Hz)', 49, 51),

-- 2️⃣ Condition Surtension
('Surtension', 'Tension (V)', 261, 280),
('Surtension', 'Courant (A)', 5, 15),
('Surtension', 'Puissance Active (KW)', 1305, 4200),
('Surtension', 'Facteur de Puissance', 0.95, 1.0),
('Surtension', 'Fréquence (Hz)', 49, 51),

-- 3️⃣ Condition Sous-tension
('Sous-tension', 'Tension (V)', 60, 79),
('Sous-tension', 'Courant (A)', 5, 15),
('Sous-tension', 'Puissance Active (KW)', 300, 1200),
('Sous-tension', 'Facteur de Puissance', 0.95, 1.0),
('Sous-tension', 'Fréquence (Hz)', 49, 51),

-- 4️⃣ Condition Surcharge
('Surcharge', 'Tension (V)', 220, 240),
('Surcharge', 'Courant (A)', 101, 120),
('Surcharge', 'Puissance Active (KW)', 22220, 28800),
('Surcharge', 'Facteur de Puissance', 0.95, 1.0),
('Surcharge', 'Fréquence (Hz)', 49, 51),

-- 5️⃣ Condition Mauvais FP
('Mauvais FP', 'Tension (V)', 220, 240),
('Mauvais FP', 'Courant (A)', 5, 15),
('Mauvais FP', 'Puissance Active (KW)', 825, 2700),
('Mauvais FP', 'Facteur de Puissance', 0.5, 0.79),
('Mauvais FP', 'Fréquence (Hz)', 49, 51),

-- 6️⃣ Condition Anomalie fréquence
('Anomalie fréquence', 'Tension (V)', 220, 240),
('Anomalie fréquence', 'Courant (A)', 5, 15),
('Anomalie fréquence', 'Puissance Active (KW)', 1100, 3600),
('Anomalie fréquence', 'Facteur de Puissance', 0.95, 1.0),
('Anomalie fréquence', 'Fréquence (Hz)', 40, 44),

-- 7️⃣ Condition Court-circuit
('Court-circuit', 'Tension (V)', 220, 240),
('Court-circuit', 'Courant (A)', 95, 100),
('Court-circuit', 'Puissance Active (KW)', 20900, 24000),
('Court-circuit', 'Facteur de Puissance', 0.95, 1.0),
('Court-circuit', 'Fréquence (Hz)', 49, 51);






CREATE TABLE message_alertes (
    classe INT PRIMARY KEY,
    message VARCHAR(255),
    niveau ENUM('normal', 'info', 'warning', 'danger') DEFAULT 'info'
);

INSERT INTO message_alertes (classe, message, niveau) VALUES 
(0, '✅ Système normal. Aucune anomalie détectée.', 'normal'), 
(1, '⚠️ Sous-tension détectée! Basculement vers la source disponible.', 'warning'), 
(2, '⚠️ Surtension détectée! Basculement vers la source disponible.', 'warning'), 
(3, '⚠️ Surcharge détectée.', 'danger'), 
(4, '⚠️ Mauvaise facteur de puissance! Cela pourait endommager le système.', 'info'), 
(5, '⚠️ Anomalie de fréquence! Basculement vers une autre source.', 'danger'), 
(6, '🚨 Court-circuit détecté. Arrêt d’urgence automatique activé !', 'danger');


CREATE TABLE message_recents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message VARCHAR(255),
    niveau ENUM('normal', 'info', 'warning', 'danger') DEFAULT 'info',
    date_enregistrement DATETIME DEFAULT CURRENT_TIMESTAMP
);