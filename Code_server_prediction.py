#!/usr/bin/env python3
"""
Code Python robuste pour agir comme un SERVEUR TCP.
Il attend une connexion de l'Arduino (via le module DT-06),
reçoit les données des capteurs, prédit la classe,
calcule la puissance réactive, et peut renvoyer ces valeurs à un autre appareil.
"""
import socket
import time
import numpy as np
import tensorflow as tf
import threading
import argparse
import sys
import math
import logging
from datetime import datetime
# --- Configuration du logging (inchangé) ---
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s',
    handlers=[
        logging.StreamHandler(),
        logging.FileHandler("prediction_wifi.log")
    ]
)
logger = logging.getLogger(__name__)
# --- Configuration par défaut MODIFIÉE ---
# L'IP du PC (serveur). '0.0.0.0' signifie "écouter sur toutes les interfaces réseau disponibles".
DEFAULT_SERVER_IP = "0.0.0.0"
DEFAULT_ESP_IP = "10.240.2.153"      # IP de l'ESP32 (si vous l'utilisez toujours)
DEFAULT_LISTEN_PORT = 8080            # Port sur lequel le serveur écoute les données de l'Arduino/DT-06
DEFAULT_PREDICTION_PORT = 8889        # Port pour envoyer les prédictions à l'ESP32
DEFAULT_MODEL_PATH = r"C:\Users\Cynthia KOUKOUI\.vscode\Code python\modele_defauts1"
# --- Paramètres de ligne de commande MODIFIÉS ---
parser = argparse.ArgumentParser(description='Serveur de prédiction de défauts électriques via WiFi')
# --arduino-ip a été supprimé. Remplacé par --host-ip pour le serveur.
parser.add_argument('--host-ip', type=str, default=DEFAULT_SERVER_IP, help='Adresse IP sur laquelle le serveur doit écouter')
parser.add_argument('--listen-port', type=int, default=DEFAULT_LISTEN_PORT, help='Port sur lequel écouter les données de l\'Arduino')
parser.add_argument('--esp-ip', type=str, default=DEFAULT_ESP_IP, help='Adresse IP de l\'ESP32 pour envoyer les résultats')
parser.add_argument('--prediction-port', type=int, default=DEFAULT_PREDICTION_PORT, help='Port pour envoyer les prédictions à l\'ESP32')
parser.add_argument('--model', type=str, default=DEFAULT_MODEL_PATH, help='Chemin du modèle TensorFlow')
parser.add_argument('--log-level', type=str, default='INFO', choices=['DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL'], help='Niveau de logging')
args = parser.parse_args()
logger.setLevel(getattr(logging, args.log_level))
# --- Toutes les fonctions de logique métier (expected_class, standardize_input, etc.) sont INCHANGÉES ---
# ... (je les omets ici pour la clarté, mais elles restent dans votre fichier)
def expected_class(tension: float, courant: float, facteur_puissance: float, frequence: float) -> int:
    if tension > 210: return 2
    if tension < 90: return 1
    if courant > 0.30: return 3
    if facteur_puissance < 0.82: return 4
    if frequence < 48.8: return 5
    if tension < 45 and courant > 0.42: return 6
    return 0
logger.info(f"Chargement du modèle TensorFlow depuis {args.model}...")
try:
    model = tf.keras.models.load_model(args.model)
    logger.info(f"Modèle TensorFlow chargé avec succès.")
except Exception as e:
    logger.error(f"Erreur lors du chargement du modèle TensorFlow: {e}")
    sys.exit(1)
mean_vals = np.array([128.2604574, 0.24081827, 24.40786328, 0.88848947, 49.18518593])
std_vals = np.array([128.2604574, 0.24081827, 24.40786328, 0.88848947, 49.18518593])
def standardize_input(data):
    if not np.all(std_vals > 0):
        logger.error("ERREUR: std_vals contient des zéros.")
        return data
    return (data - mean_vals) / std_vals
def predict_with_ia(inputs_ia):
    norm_inputs = standardize_input(inputs_ia)
    prediction = model.predict(norm_inputs, verbose=0)
    return int(np.argmax(prediction))
def parse_data(raw_line: str):
    try:
        parts = raw_line.strip().split(',')
        if len(parts) != 5:
            logger.warning(f"Erreur de parsing: la ligne '{raw_line}' ne contient pas 5 valeurs.")
            return None
        return np.array([float(x) for x in parts], dtype=np.float32).reshape(1, 5)
    except ValueError as e:
        logger.error(f"Erreur de parsing (ValueError): Ligne: '{raw_line}'. Erreur: {e}")
        return None
def calculate_reactive_power(active_power, power_factor):
    try:
        phi = math.acos(power_factor)
        return active_power * math.tan(phi)
    except Exception as e:
        logger.error(f"Erreur lors du calcul de la puissance réactive: {e}")
        return 0.0
class_labels = {0: "Normal", 1: "Sous-tension", 2: "Surtension", 3: "Surcharge", 4: "Mauvais FP", 5: "Anomalie fréquence", 6: "Court-circuit"}
# ... (fin des fonctions métier)
def send_prediction_to_esp32(pred_class, tension, courant, puissance, facteur_puissance, frequence, reactive_power):
    """Fonction pour envoyer les données complètes à l'ESP32 (si nécessaire)."""
    try:
        with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as prediction_socket:
            prediction_socket.settimeout(5)
            logger.info(f"Tentative de connexion à l'ESP32 ({args.esp_ip}:{args.prediction_port})...")
            prediction_socket.connect((args.esp_ip, args.prediction_port))
           
            message = f"{pred_class},{tension:.2f},{courant:.2f},{puissance:.2f},{facteur_puissance:.2f},{frequence:.2f},{reactive_power:.2f}\n"
            prediction_socket.sendall(message.encode('utf-8'))
            logger.info(f"[Envoyé à ESP32] {message.strip()}")
           
            # Attendre une réponse (optionnel)
            try:
                response = prediction_socket.recv(1024).decode('utf-8').strip()
                logger.info(f"[Réponse ESP32] {response}")
            except socket.timeout:
                logger.warning("Pas de réponse de l'ESP32 (timeout)")
    except Exception as e:
        logger.error(f"Erreur lors de l'envoi à l'ESP32: {e}")
def handle_client_connection(client_socket, client_address):
    """Gère une connexion client unique pour recevoir et traiter les données."""
    logger.info(f"Connexion acceptée de {client_address}")
    buffer = ""
    try:
        while True:
            # Recevoir les données du client (Arduino)
            data = client_socket.recv(1024)
            if not data:
                # Si data est vide, le client a fermé la connexion
                logger.warning(f"Connexion fermée par {client_address}")
                break
           
            buffer += data.decode('utf-8')
           
            # Traiter les lignes complètes dans le buffer
            while '\n' in buffer:
                line, buffer = buffer.split('\n', 1)
                line = line.strip()
                if not line:
                    continue
                logger.info(f"[{client_address} Raw] {line}")
               
                # --- Logique de traitement des données (inchangée) ---
                inputs_array = parse_data(line)
                if inputs_array is not None:
                    tension_val, courant_val, puissance_val, facteur_puissance_val, frequence_val = inputs_array[0]
                   
                    puissance_reactive = calculate_reactive_power(puissance_val, facteur_puissance_val)
                    logger.info(f"Puissance réactive calculée: {puissance_reactive:.2f} VAR")
                   
                    pred_class_ia = predict_with_ia(inputs_array)
                    logger.info(f"[IA] Classe prédite: {pred_class_ia} ({class_labels.get(pred_class_ia, 'Inconnue')})")
                   
                    regle_class_val = expected_class(tension_val, courant_val, facteur_puissance_val, frequence_val)
                    logger.info(f"[Règle] Classe attendue: {regle_class_val} ({class_labels.get(regle_class_val, 'Inconnue')})")
                   
                    final_pred_class = pred_class_ia if pred_class_ia == regle_class_val else regle_class_val
                    logger.info(f"[Final] Classe à envoyer: {final_pred_class} ({class_labels.get(final_pred_class, 'Inconnue')})")
                   
                    # Envoyer la prédiction à l'ESP32 dans un thread séparé pour ne pas bloquer la réception
                    threading.Thread(target=send_prediction_to_esp32, args=(final_pred_class, tension_val, courant_val, puissance_val, facteur_puissance_val, frequence_val, puissance_reactive)).start()
    except ConnectionResetError:
        logger.warning(f"Connexion réinitialisée par {client_address}")
    except Exception as e:
        logger.error(f"Erreur inattendue avec le client {client_address}: {e}", exc_info=True)
    finally:
        logger.info(f"Fermeture de la connexion avec {client_address}")
        client_socket.close()
def main():
    """Fonction principale du serveur."""
    logger.info("Démarrage du serveur de prédiction via WiFi...")
   
    # Création du socket serveur
    server_socket = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    # Permet de réutiliser l'adresse immédiatement après la fermeture du script
    server_socket.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
   
    try:
        # Lier le socket à l'adresse IP et au port spécifiés
        server_socket.bind((args.host_ip, args.listen_port))
        # Mettre le serveur en mode écoute, prêt à accepter des connexions
        server_socket.listen(1) # Accepte 1 connexion à la fois, suffisant pour ce cas
        logger.info(f"Serveur en écoute sur {args.host_ip}:{args.listen_port}")
        logger.info("En attente d'une connexion de l'Arduino/DT-06...")
        # Boucle principale pour accepter les connexions
        while True:
            # La fonction accept() est bloquante: elle attend qu'un client se connecte
            client_socket, client_address = server_socket.accept()
           
            # Créer un nouveau thread pour gérer ce client
            # Cela permet au serveur de rester prêt à accepter une nouvelle connexion si celle-ci se termine
            client_thread = threading.Thread(target=handle_client_connection, args=(client_socket, client_address))
            client_thread.daemon = True # Permet au programme principal de se fermer même si le thread est en cours
            client_thread.start()
    except Exception as e:
        logger.critical(f"Erreur fatale lors du démarrage ou de l'exécution du serveur: {e}", exc_info=True)
    finally:
        logger.info("Fermeture du socket serveur.")
        server_socket.close()
if __name__ == "__main__":
    try:
        main()
    except KeyboardInterrupt:
        logger.info("\nProgramme arrêté par l'utilisateur (Ctrl+C)")
    except Exception as e:
        logger.critical(f"Erreur fatale non gérée dans __main__: {e}", exc_info=True)
        sys.exit(1)