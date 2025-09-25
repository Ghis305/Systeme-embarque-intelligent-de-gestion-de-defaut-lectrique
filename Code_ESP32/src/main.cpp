#include <Arduino.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <PZEM004Tv30.h>
#include <math.h>

// WiFi and server configuration
const char* ssid = "TECNO SPARK 10C";
const char* password = "expedit229";
const char* serverURL = "http://10.240.2.197/interfaces/liaison.php";
const char* alertURL = "http://10.240.2.197/interfaces/boutons.php";
const char* pcIP = "10.240.2.197"; // PC IP address for TCP communication
const int DATA_PORT = 8080; // Port for sending data to PC
const int PREDICTION_PORT = 8889; // Port for receiving predictions from PC

// Pin definitions
#define RELAY_SOURCE_1  2
#define RELAY_SOURCE_2  4
#define RELAY_GENERAL   5
#define RELAY_Charge1   15
#define RELAY_Charge2   23
#define BUZZER_PIN      18
#define LED_PIN         19
#define LED_vert        22

// PZEM-004T configuration
HardwareSerial pzemSerial(2); // Use Serial2 (GPIO16: RX, GPIO17: TX)
PZEM004Tv30 pzem(pzemSerial, 16, 17, 0xF8);

// Timing constants
const unsigned long CONNECTION_TIMEOUT = 20000;
const unsigned long HEARTBEAT_INTERVAL = 3000;
const unsigned long DECISION_INTERVAL = 1000;
const unsigned long delaiEtape = 3000;
const unsigned long PZEM_READ_INTERVAL = 1000;
const unsigned long BLINK_INTERVAL = 1000; // Clignotement rapide (100ms)

// Global variables
int PredictedClass = 0;
int ancienneClasse = 0;
int derniereClasseBasculement = 0;
bool source1 = false;
bool source2 = false;
bool arretUrgence = false;
bool activation = false;
bool arretUrgencePrecedent = false;
bool court_circuit_present = false;
bool surcharge_en_cours = false;
int current_source = 1;
unsigned long dernierTempsEtape = 0;
int etapeProgressive = 0;
unsigned long surchargeStartTime = 0;
unsigned long surchargeDelay = 3000;
int etape_surcharge = 0;
bool defaut_detecte = false;
unsigned long dernierTempsDecision = 0;
bool arretUrgenceDesactive = false;
bool changementClasseDetecte = false;
float tension_capteur = 0.0;
float courant_capteur = 0.0;
float puissance_capteur = 0.0;
float facteur_puissance_capteur = 0.0;
float frequence_capteur = 0.0;
float puissance_reactive_calculee = 0.0;

// TCP client for communication with PC
WiFiClient dataClient;
WiFiServer predictionServer(PREDICTION_PORT);
bool pcConnected = false;
unsigned long dernierEnvoiDonnees = 0;
unsigned long dernierHeartbeat = 0;
bool nouvellesDonneesCapteurs = false;
bool nouvelleClassePredite = false;

struct SensorData {
  float tension, courant, puissance, puissance_reactive;
  float facteur_puissance, frequence;
  int predicted_class;
  int current_source;
};

SensorData globalData;
SemaphoreHandle_t dataMutex;

void connectToWiFi() {
  Serial.print("Connexion WiFi...");
  WiFi.begin(ssid, password);
  unsigned long startAttemptTime = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - startAttemptTime < 15000) {
    delay(200);
    Serial.print(".");
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nConnecté ! IP: " + WiFi.localIP().toString());
  } else {
    Serial.println("\nÉchec WiFi. Redémarrage...");
    ESP.restart();
  }
}

float calculate_reactive_power(float active_power, float power_factor) {
  if (power_factor <= 0 || power_factor > 1) return 0.0;
  float phi = acos(power_factor);
  return active_power * tan(phi);
}

void readAndSendPZEMData(void *pvParameters) {
  for (;;) {
    tension_capteur = pzem.voltage();
    courant_capteur = pzem.current();
    puissance_capteur = pzem.power();
    facteur_puissance_capteur = pzem.pf();
    frequence_capteur = pzem.frequency();
    
    if (!isnan(tension_capteur)) {
      puissance_reactive_calculee = calculate_reactive_power(puissance_capteur, facteur_puissance_capteur);
      if (xSemaphoreTake(dataMutex, portMAX_DELAY)) {
        globalData = {tension_capteur, courant_capteur, puissance_capteur,
                      puissance_reactive_calculee, facteur_puissance_capteur,
                      frequence_capteur, PredictedClass, current_source};
        nouvellesDonneesCapteurs = true;
        xSemaphoreGive(dataMutex);
      }
      Serial.printf("PZEM: %.2fV, %.2fA, %.2fW, %.2fVAR, %.2f, %.2fHz\n",
                    tension_capteur, courant_capteur, puissance_capteur,
                    puissance_reactive_calculee, facteur_puissance_capteur, frequence_capteur);
    } else {
      Serial.println("Erreur PZEM!");
    }

    if (!pcConnected && WiFi.status() == WL_CONNECTED) {
      if (dataClient.connect(pcIP, DATA_PORT)) {
        Serial.println("Connecté PC");
        pcConnected = true;
        dernierEnvoiDonnees = millis();
      }
    }
    if (pcConnected && nouvellesDonneesCapteurs) {
      if (dataClient.connected()) {
        String data = String(tension_capteur, 2) + "," +
                      String(courant_capteur, 2) + "," +
                      String(puissance_capteur, 2) + "," +
                      String(facteur_puissance_capteur, 2) + "," +
                      String(frequence_capteur, 2) + "\n";
        dataClient.print(data);
        nouvellesDonneesCapteurs = false;
        dernierEnvoiDonnees = millis();
      } else {
        Serial.println("Connexion PC perdue");
        dataClient.stop();
        pcConnected = false;
      }
    }
    if (pcConnected && millis() - dernierEnvoiDonnees > HEARTBEAT_INTERVAL) {
      dataClient.print("HEARTBEAT\n");
      dernierEnvoiDonnees = millis();
    }
    if (pcConnected && !dataClient.connected()) {
      Serial.println("Connexion PC déconnectée");
      dataClient.stop();
      pcConnected = false;
    }
    vTaskDelay(PZEM_READ_INTERVAL / portTICK_PERIOD_MS);
  }
}

void getCommandFromServer(void *param) {
  bool arretUrgencePrecedentEtat = false;
  for (;;) {
    if (WiFi.status() == WL_CONNECTED) {
      HTTPClient http;
      http.begin(alertURL);
      int httpResponseCode = http.GET();
      if (httpResponseCode == 200) {
        String payload = http.getString();
        DynamicJsonDocument doc(1024);
        DeserializationError error = deserializeJson(doc, payload);
        if (!error) {
          arretUrgencePrecedentEtat = arretUrgence;
          activation = false;
          arretUrgence = false;
          source1 = false;
          source2 = false;
          if (doc.is<JsonArray>()) {
            for (JsonObject obj : doc.as<JsonArray>()) {
              String nom = obj["nom_bouton"];
              int etat = obj["etat"];
              if (nom == "activation") activation = (etat == 1);
              else if (nom == "arretUrgence") arretUrgence = (etat == 1);
              else if (nom == "source1") source1 = (etat == 1);
              else if (nom == "source2") source2 = (etat == 1);
            }
          }
          if (arretUrgencePrecedentEtat && !arretUrgence) {
            Serial.println("⚠️ Arrêt d'urgence désactivé");
            arretUrgenceDesactive = true;
           void priseDeDecision(); // Appel direct, corrigé
          }
        }
      }
      http.end();
    } else {
      connectToWiFi();
    }
    vTaskDelay(500 / portTICK_PERIOD_MS);
  }
}

void sendDataToServerTask(void *pvParameters) {
  SensorData *data = (SensorData *)pvParameters;
  for (;;) {
    if (WiFi.status() == WL_CONNECTED && xSemaphoreTake(dataMutex, portMAX_DELAY)) {
      HTTPClient http;
      http.begin(serverURL);
      http.addHeader("Content-Type", "application/x-www-form-urlencoded");
      String postData =
        "tension=" + String(data->tension, 2) +
        "&courant=" + String(data->courant, 2) +
        "&puissance=" + String(data->puissance, 2) +
        "&puissance_reactive=" + String(data->puissance_reactive, 2) +
        "&facteur_puissance=" + String(data->facteur_puissance, 2) +
        "&frequence=" + String(data->frequence, 2) +
        "&classe=" + String(data->predicted_class) +
        "&current_source=" + String(data->current_source);
      int httpResponseCode = http.POST(postData);
      xSemaphoreGive(dataMutex);
      http.end();
    }
    vTaskDelay(500 / portTICK_PERIOD_MS);
  }
}

void receivePredictionFromPC(void *pvParameters) {
  for (;;) {
    if (WiFi.status() != WL_CONNECTED) {
      vTaskDelay(500 / portTICK_PERIOD_MS);
      continue;
    }
    WiFiClient client = predictionServer.available();
    if (client) {
      unsigned long dernierTempsActivite = millis();
      while (client.connected()) {
        if (millis() - dernierTempsActivite > CONNECTION_TIMEOUT) {
          break;
        }
        if (client.available()) {
          String receivedData = client.readStringUntil('\n');
          receivedData.trim();
          Serial.println("Reçu du PC: '" + receivedData + "'");
          dernierTempsActivite = millis();
          if (receivedData.equals("HEARTBEAT")) {
            client.println("OK");
            continue;
          }
          // Parse format: class,tension,courant,puissance,facteur_puissance,frequence,reactive_power
          int firstComma = receivedData.indexOf(',');
          if (firstComma != -1) {
            String classStr = receivedData.substring(0, firstComma);
            bool isValid = true;
            for (char c : classStr) {
              if (!isDigit(c)) {
                isValid = false;
                break;
              }
            }
            if (isValid && classStr.length() > 0) {
              int receivedClass = classStr.toInt();
              if (receivedClass >= 0 && receivedClass <= 6) {
                if (xSemaphoreTake(dataMutex, portMAX_DELAY)) {
                  PredictedClass = receivedClass;
                  globalData.predicted_class = receivedClass;
                  nouvelleClassePredite = true;
                  changementClasseDetecte = (PredictedClass != ancienneClasse);
                  ancienneClasse = PredictedClass;
                  xSemaphoreGive(dataMutex);
                }
                client.println("OK");
               void priseDeDecision();
              } else {
                client.println("ERROR: Classe invalide");
              }
            } else {
              client.println("ERROR: Format incorrect");
            }
          } else {
            client.println("ERROR: Format incorrect");
          }
        }
        vTaskDelay(5 / portTICK_PERIOD_MS);
      }
      client.stop();
    }
    vTaskDelay(50 / portTICK_PERIOD_MS);
  }
}

void priseDeDecision() {
  defaut_detecte = (PredictedClass != 0);
  if (changementClasseDetecte && etapeProgressive > 0) {
    etapeProgressive = 0;
    digitalWrite(RELAY_GENERAL, HIGH);
    digitalWrite(RELAY_Charge1, HIGH);
    digitalWrite(RELAY_Charge2, HIGH);
  }

  if (arretUrgence) {
    digitalWrite(RELAY_SOURCE_1, LOW);
    digitalWrite(RELAY_SOURCE_2, LOW);
    digitalWrite(LED_PIN, LOW);
    noTone(BUZZER_PIN);
    arretUrgencePrecedent = true;
    return;
  } else if (arretUrgencePrecedent || arretUrgenceDesactive) {
    arretUrgencePrecedent = false;
    arretUrgenceDesactive = false;
    etapeProgressive = 0;
    digitalWrite(RELAY_SOURCE_1, current_source == 1 ? HIGH : LOW);
    digitalWrite(RELAY_SOURCE_2, current_source == 2 ? HIGH : LOW);
  }

  if (defaut_detecte) {
    bool etat = (millis() / BLINK_INTERVAL) % 2 == 0;
    digitalWrite(LED_vert, LOW);
    digitalWrite(LED_PIN, etat);
    if (etat) {
      tone(BUZZER_PIN, 5000); // Fréquence 5kHz pour buzzer
    } else {
      noTone(BUZZER_PIN);
    }
  } else {
    digitalWrite(LED_vert, HIGH);
    digitalWrite(LED_PIN, LOW);
    noTone(BUZZER_PIN);
  }

  if (activation && defaut_detecte) {
    digitalWrite(RELAY_SOURCE_1, source1 ? HIGH : LOW);
    digitalWrite(RELAY_SOURCE_2, source2 ? HIGH : LOW);
    if (source1) current_source = 1;
    if (source2) current_source = 2;
    return;
  }

  switch (PredictedClass) {
    case 0:
      digitalWrite(RELAY_SOURCE_1, current_source == 1 ? HIGH : LOW);
      digitalWrite(RELAY_SOURCE_2, current_source == 2 ? HIGH : LOW);
      digitalWrite(RELAY_GENERAL, HIGH);
      digitalWrite(RELAY_Charge1, HIGH);
      digitalWrite(RELAY_Charge2, HIGH);
      etapeProgressive = 0;
      break;
    case 1:
    case 2:
    case 5:
      if (PredictedClass != derniereClasseBasculement || derniereClasseBasculement == 0) {
        if (current_source == 1) {
          digitalWrite(RELAY_SOURCE_1, LOW);
          digitalWrite(RELAY_SOURCE_2, HIGH);
          current_source = 2;
        } else {
          digitalWrite(RELAY_SOURCE_2, LOW);
          digitalWrite(RELAY_SOURCE_1, HIGH);
          current_source = 1;
        }
        derniereClasseBasculement = PredictedClass;
      }
      digitalWrite(RELAY_GENERAL, HIGH);
      digitalWrite(RELAY_Charge1, HIGH);
      digitalWrite(RELAY_Charge2, HIGH);
      etapeProgressive = 0;
      break;
    case 3:
      if (etapeProgressive == 0) {
        digitalWrite(RELAY_GENERAL, LOW);
        dernierTempsEtape = millis();
        etapeProgressive = 1;
      } else if (etapeProgressive == 1 && millis() - dernierTempsEtape >= delaiEtape) {
        digitalWrite(RELAY_Charge1, LOW);
        dernierTempsEtape = millis();
        etapeProgressive = 2;
      } else if (etapeProgressive == 2 && millis() - dernierTempsEtape >= delaiEtape) {
        digitalWrite(RELAY_Charge2, LOW);
        etapeProgressive = 3;
      }
      break;
    case 4:
      break;
    case 6:
      digitalWrite(RELAY_SOURCE_1, LOW);
      digitalWrite(RELAY_SOURCE_2, LOW);
      digitalWrite(RELAY_GENERAL, LOW);
      digitalWrite(RELAY_Charge1, LOW);
      digitalWrite(RELAY_Charge2, LOW);
      court_circuit_present = true;
      etapeProgressive = 0;
      break;
    default:
      digitalWrite(LED_vert, LOW);
      digitalWrite(LED_PIN, LOW);
      noTone(BUZZER_PIN);
      digitalWrite(RELAY_SOURCE_1, HIGH);
      digitalWrite(RELAY_SOURCE_2, LOW);
      digitalWrite(RELAY_GENERAL, HIGH);
      digitalWrite(RELAY_Charge1, HIGH);
      digitalWrite(RELAY_Charge2, HIGH);
      current_source = 1;
      break;
  }
  changementClasseDetecte = false;
}

void surveillerWiFi(void *pvParameters) {
  for (;;) {
    if (WiFi.status() != WL_CONNECTED) {
      WiFi.disconnect();
      connectToWiFi();
    }
    vTaskDelay(20000 / portTICK_PERIOD_MS);
  }
}

void setup() {
  Serial.begin(9600);
  pzemSerial.begin(9600, SERIAL_8N1, 16, 17);
  pinMode(RELAY_SOURCE_1, OUTPUT);
  pinMode(RELAY_SOURCE_2, OUTPUT);
  pinMode(RELAY_GENERAL, OUTPUT);
  pinMode(RELAY_Charge1, OUTPUT);
  pinMode(RELAY_Charge2, OUTPUT);
  pinMode(BUZZER_PIN, OUTPUT);
  pinMode(LED_PIN, OUTPUT);
  pinMode(LED_vert, OUTPUT);
  digitalWrite(RELAY_SOURCE_1, HIGH);
  digitalWrite(RELAY_SOURCE_2, LOW);
  digitalWrite(RELAY_GENERAL, HIGH);
  digitalWrite(RELAY_Charge1, HIGH);
  digitalWrite(RELAY_Charge2, HIGH);
  digitalWrite(BUZZER_PIN, LOW);
  digitalWrite(LED_PIN, LOW);
  digitalWrite(LED_vert, LOW);
  connectToWiFi();
  predictionServer.begin();
  dataMutex = xSemaphoreCreateMutex();
  xTaskCreatePinnedToCore(readAndSendPZEMData, "PZEMTask", 4096, NULL, 3, NULL, 0);
  xTaskCreatePinnedToCore(sendDataToServerTask, "EnvoiServeur", 4096, &globalData, 2, NULL, 0);
  xTaskCreatePinnedToCore(getCommandFromServer, "Commande", 4096, NULL, 2, NULL, 1);
  xTaskCreatePinnedToCore(receivePredictionFromPC, "ReceptionPrediction", 4096, NULL, 3, NULL, 1);
  xTaskCreatePinnedToCore(surveillerWiFi, "SurveillanceWiFi", 2048, NULL, 1, NULL, 0);
  priseDeDecision();
}

void loop() {
  if (millis() - dernierTempsDecision >= DECISION_INTERVAL) {
    priseDeDecision();
    dernierTempsDecision = millis();
  }
  vTaskDelay(50 / portTICK_PERIOD_MS);
}