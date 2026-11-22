/*
 * Sistema de Control y Telemetria Hidroponica NFT (nft-control)
 * Placa: ESP32-WROOM-32
 * Entorno: Arduino IDE
 *
 * Caracteristicas integradas:
 * - Conexion Wi-Fi local con reconexion automatica no bloqueante.
 * - Envio de telemetria en formato JSON via HTTP POST hacia telemetria.php.
 * - Recepcion y ejecucion bidireccional de comandos remotos (estado de bomba y modo operativo).
 * - Respaldo local autonomo en tarjeta MicroSD (SPI) ante interrupciones de red (UAT002).
 * - Temporizacion autonoma no bloqueante (millis) para ciclos de riego.
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <SPI.h>
#include <SD.h>

// CONFIGURACION DE RED Y SERVIDOR (Modificar segun entorno local)
const char* WIFI_SSID          = "TU_RED_WIFI";
const char* WIFI_PASSWORD      = "TU_CONTRASENA_WIFI";
const char* API_URL            = "http://192.168.1.100/nft-control/api/telemetria.php";
const char* CODIGO_DISPOSITIVO = "ESP32_NFT_01";

// ASIGNACION DE PINES (GPIO)n
const int PIN_RELE_BOMBA      = 26; // Control de bomba de agua 12V DC
const int PIN_RELE_VALVULA_1  = 27; // Electrovalvula 1
const int PIN_SENSOR_FLUJO    = 34; // Entrada de pulsos sensor de caudal (YF-S201)
const int PIN_SENSOR_NIVEL    = 35; // Entrada analogica/digital nivel de deposito
const int PIN_SD_CS           = 5;  // Chip Select para modulo MicroSD (SPI)

// PARAMETROS DE TIEMPO Y CONTROL (No bloqueantes)
const unsigned long INTERVALO_TELEMETRIA_MS = 3000;   // Envio cada 3 segundos (ajustable a 1000ms para PERF002)
const unsigned long INTERVALO_RECONEXION_MS = 10000;  // Intento de reconexion Wi-Fi cada 10 segundos
const unsigned long CICLO_RIEGO_ON_MS       = 900000; // 15 minutos encendido en modo automatico
const unsigned long CICLO_RIEGO_OFF_MS      = 300000; // 5 minutos reposo en modo automatico

unsigned long ultimoEnvioTelemetria = 0;
unsigned long ultimoIntentoWifi     = 0;
unsigned long ultimoCambioCiclo     = 0;
unsigned long ultimoCalculoFlujo    = 0;

// VARIABLES DE ESTADO OPERATIVO Y TELEMETRIA
int estadoBomba = 1;                  // 1 = Encendida, 0 = Apagada
String modoOperativo = "AUTOMATICO";  // "AUTOMATICO" o "MANUAL"
bool sdDisponible = false;

// Variables de medicion fisica
volatile unsigned long pulsosFlujo = 0;
float flujoAguaLPM     = 0.0;
int nivelDeposito      = 85;
float phAgua           = 6.0;
float tempAguaC        = 21.0;
float tempAmbienteC    = 24.5;
int humedadAmbientePct = 65;

// Interrupcion para conteo de pulsos del caudalimetro
void IRAM_ATTR contarPulsosFlujo() {
  pulsosFlujo++;
}

// FUNCIONES DE HARDWARE Y ACTUADORES
void aplicarEstadoBomba(int nuevoEstado) {
  estadoBomba = (nuevoEstado == 1) ? 1 : 0;
  digitalWrite(PIN_RELE_BOMBA, estadoBomba == 1 ? LOW : HIGH);
}

void actualizarSensores() {
  unsigned long ahora = millis();
  if (ahora - ultimoCalculoFlujo >= 1000) {
    noInterrupts();
    unsigned long pulsos = pulsosFlujo;
    pulsosFlujo = 0;
    interrupts();

    flujoAguaLPM = (pulsos / 7.5);
    ultimoCalculoFlujo = ahora;
  }

  int lecturaNivel = analogRead(PIN_SENSOR_NIVEL);
  nivelDeposito = map(lecturaNivel, 0, 4095, 0, 100);
}

void ejecutarControlAutonomo() {
  if (modoOperativo == "AUTOMATICO") {
    unsigned long ahora = millis();
    if (estadoBomba == 1 && (ahora - ultimoCambioCiclo >= CICLO_RIEGO_ON_MS)) {
      aplicarEstadoBomba(0);
      ultimoCambioCiclo = ahora;
      Serial.println("[CONTROL] Ciclo automatico: Bomba en reposo.");
    } else if (estadoBomba == 0 && (ahora - ultimoCambioCiclo >= CICLO_RIEGO_OFF_MS)) {
      aplicarEstadoBomba(1);
      ultimoCambioCiclo = ahora;
      Serial.println("[CONTROL] Ciclo automatico: Bomba activada.");
    }
  }
}

// ALMACENAMIENTO LOCAL DE RESPALDO EN MICROSD (Caso UAT002)
void guardarRespaldoLocalSD(const String& jsonPayload) {
  if (!sdDisponible) return;

  File archivo = SD.open("/respaldo_telemetria.txt", FILE_APPEND);
  if (archivo) {
    archivo.println(jsonPayload);
    archivo.close();
    Serial.println("[SD] Sin conexion a red. Registro respaldado localmente en MicroSD.");
  } else {
    Serial.println("[SD ERROR] No se pudo escribir en el archivo de respaldo.");
  }
}

void sincronizarRespaldoSD() {
  if (!sdDisponible || WiFi.status() != WL_CONNECTED) return;
  if (!SD.exists("/respaldo_telemetria.txt")) return;

  File archivo = SD.open("/respaldo_telemetria.txt", FILE_READ);
  if (!archivo) return;

  Serial.println("[SD] Sincronizando registros almacenados offline...");
  HTTPClient http;
  bool todoEnviado = true;

  while (archivo.available()) {
    String linea = archivo.readStringUntil('\n');
    linea.trim();
    if (linea.length() == 0) continue;

    http.begin(API_URL);
    http.addHeader("Content-Type", "application/json");
    int httpCode = http.POST(linea);
    http.end();

    if (httpCode != 200 && httpCode != 201) {
      todoEnviado = false;
      break;
    }
  }
  archivo.close();

  if (todoEnviado) {
    SD.remove("/respaldo_telemetria.txt");
    Serial.println("[SD] Sincronizacion completada y archivo temporal limpiado.");
  }
}

// COMUNICACION WI-FI Y TELEMETRIA HTTP POST
void verificarConexionWifi() {
  if (WiFi.status() == WL_CONNECTED) return;

  unsigned long ahora = millis();
  if (ahora - ultimoIntentoWifi >= INTERVALO_RECONEXION_MS) {
    ultimoIntentoWifi = ahora;
    Serial.print("[WIFI] Conectando a ");
    Serial.println(WIFI_SSID);
    WiFi.disconnect();
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  }
}

void enviarYProcesarTelemetria() {
  StaticJsonDocument<384> doc;
  doc["codigo_dispositivo"]   = CODIGO_DISPOSITIVO;
  doc["flujo_agua_lpm"]       = round(flujoAguaLPM * 10.0) / 10.0;
  doc["estado_bomba"]         = estadoBomba;
  doc["nivel_deposito"]       = nivelDeposito;
  doc["ph_agua"]              = phAgua;
  doc["temp_agua_c"]          = tempAguaC;
  doc["temp_ambiente_c"]      = tempAmbienteC;
  doc["humedad_ambiente_pct"] = humedadAmbientePct;
  doc["modo_operativo"]       = modoOperativo;

  String jsonPayload;
  serializeJson(doc, jsonPayload);

  Serial.print("TX Payload -> ");
  Serial.println(jsonPayload);

  if (WiFi.status() == WL_CONNECTED) {
    sincronizarRespaldoSD();

    HTTPClient http;
    http.setTimeout(2000); 
    http.begin(API_URL);
    http.addHeader("Content-Type", "application/json");

    int httpResponseCode = http.POST(jsonPayload);

    if (httpResponseCode == 200 || httpResponseCode == 201) {
      String respuesta = http.getString();
      Serial.print("-> [API ");
      Serial.print(httpResponseCode);
      Serial.print(" OK] Respuesta: ");
      Serial.println(respuesta);

      // Procesamiento de comandos recibidos desde el Dashboard (TC003 / INT002)
      StaticJsonDocument<512> respDoc;
      DeserializationError error = deserializeJson(respDoc, respuesta);

      if (!error && respDoc.containsKey("comandos")) {
        JsonObject comandos = respDoc["comandos"];

        if (comandos.containsKey("estado_bomba")) {
          int cmdBomba = comandos["estado_bomba"].as<int>();
          if (cmdBomba != estadoBomba) {
            aplicarEstadoBomba(cmdBomba);
            Serial.print("[COMANDO DASHBOARD] Bomba -> ");
            Serial.println(estadoBomba == 1 ? "ON" : "OFF");
          }
        }

        if (comandos.containsKey("modo_operativo")) {
          String cmdModo = comandos["modo_operativo"].as<String>();
          if (cmdModo.length() > 0 && cmdModo != modoOperativo) {
            modoOperativo = cmdModo;
            ultimoCambioCiclo = millis();
            Serial.print("[COMANDO DASHBOARD] Modo -> ");
            Serial.println(modoOperativo);
          }
        }
      }
    } else {
      Serial.print("-> [ERROR API HTTP]: ");
      Serial.println(httpResponseCode);
      guardarRespaldoLocalSD(jsonPayload);
    }

    http.end();
  } else {
    // Sin Wi-Fi: activar respaldo local en MicroSD (UAT002)
    guardarRespaldoLocalSD(jsonPayload);
  }
}

// CONFIGURACION INICIAL SETUP
void setup() {
  Serial.begin(115200);
  delay(500);
  Serial.println("\n=== INICIANDO FIRMWARE ESP32 - NFT CONTROL ===");

  pinMode(PIN_RELE_BOMBA, OUTPUT);
  pinMode(PIN_RELE_VALVULA_1, OUTPUT);
  digitalWrite(PIN_RELE_VALVULA_1, HIGH); 
  aplicarEstadoBomba(estadoBomba);

  pinMode(PIN_SENSOR_FLUJO, INPUT_PULLUP);
  attachInterrupt(digitalPinToInterrupt(PIN_SENSOR_FLUJO), contarPulsosFlujo, FALLING);
  pinMode(PIN_SENSOR_NIVEL, INPUT);

  if (SD.begin(PIN_SD_CS)) {
    sdDisponible = true;
    Serial.println("[SD] Modulo MicroSD inicializado correctamente.");
  } else {
    sdDisponible = false;
    Serial.println("[SD ADVERTENCIA] No se detecto tarjeta MicroSD.");
  }

  // Inicio de conexion Wi-Fi
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  Serial.print("[WIFI] Conectando a red local: ");
  Serial.println(WIFI_SSID);

  ultimoCambioCiclo = millis();
}

// BUCLE PRINCIPAL LOOP
void loop() {
  verificarConexionWifi();
  actualizarSensores();
  ejecutarControlAutonomo();

  unsigned long ahora = millis();
  if (ahora - ultimoEnvioTelemetria >= INTERVALO_TELEMETRIA_MS) {
    ultimoEnvioTelemetria = ahora;
    enviarYProcesarTelemetria();
  }
}