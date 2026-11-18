# NFT-Control: Sistema Automatizado de Monitoreo y Control Hidropónico

**NFT-Control** es una plataforma IoT integral diseñada para la gestión, automatización y telemetría en tiempo real de cultivos hidropónicos verticales bajo la **Técnica de Película Nutritiva (NFT)**. El sistema integra un nodo de control embebido basado en el microcontrolador **ESP32-WROOM-32** con una aplicación web desarrollada en **PHP, MySQL, HTML5, CSS3 y JavaScript**, permitiendo supervisar el flujo hídrico, controlar actuadores de forma remota y garantizar la continuidad operativa ante caídas de red mediante respaldo local en tarjeta MicroSD.

## Arquitectura del Sistema

El ecosistema opera en una arquitectura cliente-servidor sobre una red local (LAN/WLAN) o remota, dividida en tres capas principales:

1. **Capa Física y de Control (Hardware):** Microcontrolador ESP32 encargado de la lectura de sensores físicos (caudal y nivel), conmutación de potencia mediante relés optoacoplados (bomba sumergible y electroválvulas de 12V DC) y almacenamiento local de emergencia en módulo MicroSD.

2. **Capa de Procesamiento y Persistencia (Backend):** API RESTful desarrollada en PHP que recibe tramas de telemetría en formato JSON mediante peticiones `HTTP POST`, almacena los registros históricos en MySQL y retorna comandos de control pendientes hacia el hardware.

3. **Capa de Visualización (Frontend):** Panel de control web responsivo (*Dashboard*) con gráficos en tiempo real, alertas visuales ante anomalías de flujo, control bidireccional de actuadores y gestión de acceso basada en roles (Administrador y Operador).

## Requisitos Previos

### Software (Servidor Host)

* Entorno de servidor web local como **XAMPP**, **WAMP**, **Laragon** o **LAMP** con:
  * **PHP** 8.0 o superior.
  * **MySQL** 5.7+ o **MariaDB** 10.4+.
  * **Apache** o **Nginx**.
* Navegador web moderno (Chrome, Edge, Firefox).

### Hardware y Firmware

* **Arduino IDE** (v1.8.19 o v2.x) con el soporte de placas **ESP32 by Espressif Systems** instalado.
* Librería **ArduinoJson** (v6.x de Benoit Blanchon) instalada desde el Gestor de Librerías.
* Componentes electrónicos:
  * Microcontrolador ESP32-WROOM-32.
  * Módulo de relés de 4 canales con aislamiento optoacoplado.
  * Bomba de agua sumergible (12V DC) y electroválvulas solenoides (12V DC).
  * Sensor de flujo de agua (ej. YF-S201) y sensor de nivel de tanque.
  * Módulo lector de tarjetas MicroSD (interfaz SPI) con memoria formateada en FAT32.
  * Fuente de alimentación regulada de 12V DC / 5A.

## Estructura del Repositorio

```
nft-control/
├── api/
│   └── telemetria.php         # Endpoint de recepción de datos del ESP32 y envío de comandos
├── assets/
│   ├── css/                   # Hojas de estilo del panel de control
│   └── js/                    # Lógica asíncrona (Fetch API) y renderizado de gráficos
├── config/
│   └── conexion.php           # Parámetros de conexión a la base de datos MySQL
├── database/
│   └── nft_control.sql        # Backup completo de la BD (Estructura + Historial de datos)
├── firmware/
│   └── nft_control_esp32.ino  # Código fuente C++ para el microcontrolador ESP32
├── index.php                  # Vista de inicio de sesión (Autenticación)
├── dashboard.php              # Panel principal de monitoreo y control remoto
└── README.md                  # Documentación de instalación y despliegue
```

## Guía de Instalación y Despliegue

### 1. Configuración del Servidor Web y Base de Datos (Host)

1. Clona o descarga este repositorio dentro de la carpeta pública de tu servidor web (por ejemplo, `C:\xampp\htdocs\nft-control` en Windows o `/var/www/html/nft-control` en Linux).
2. Inicia los servicios de **Apache** y **MySQL** desde el panel de control de tu servidor.
3. Accede a **phpMyAdmin** (`http://localhost/phpmyadmin`), crea una nueva base de datos llamada `nft_control` con cotejamiento `utf8mb4_unicode_ci`.
4. Importa el archivo de respaldo ubicado en `database/nft_control.sql`. Esto cargará toda la estructura de tablas junto con los datos de prueba históricos y usuarios iniciales.
5. Verifica los parámetros de conexión en el archivo `config/conexion.php` para que coincidan con las credenciales de tu motor MySQL:
   ```php
   $host = "localhost";
   $user = "root";
   $pass = "";
   $db   = "nft_control";
   ```

### 2. Configuración de Red Local (Host y Hardware)

Para que el sistema físico y la plataforma digital se comuniquen correctamente, **es indispensable que tanto la computadora que aloja el servidor web (Host) como el microcontrolador ESP32 estén conectados exactamente a la misma red Wi-Fi / LAN**.

1. Obtén la **dirección IPv4 local** de la computadora Host:
   * **Windows:** Abre la terminal (`cmd`) y ejecuta `ipconfig`. Busca la dirección bajo tu adaptador Wi-Fi o Ethernet (ejemplo: `192.168.1.100`).
   * **Linux / macOS:** Ejecuta `ip a` o `ifconfig` en la terminal.
2. Verifica que el Firewall del sistema operativo permita conexiones entrantes en el puerto `80` (HTTP) hacia Apache.

### 3. Conexión de Hardware (Pinout GPIO del ESP32)

Realiza el cableado físico respetando la separación entre la etapa lógica (3.3V DC) y la etapa de potencia (12V DC):

| Componente | Pin en el ESP32 | Notas Técnicas | 
| ----- | ----- | ----- | 
| **Relé Bomba de Agua** | `GPIO 26` | Lógica activa en bajo (`LOW` = Encendido) | 
| **Relé Electroválvula 1** | `GPIO 27` | Lógica activa en bajo (`LOW` = Encendido) | 
| **Sensor de Caudal (Señal)** | `GPIO 34` | Entrada con interrupción por flanco de bajada | 
| **Sensor de Nivel (Señal)** | `GPIO 35` | Entrada analógica ADC | 
| **Módulo MicroSD (CS)** | `GPIO 5` | Bus SPI estándar (`MOSI: 23`, `MISO: 19`, `SCK: 18`) | 
| **Alimentación MicroSD** | `VIN (5V)` | Conectar a 5V para estabilidad de lectura/escritura | 

### 4. Configuración y Carga del Firmware (ESP32)

1. Abre el archivo `firmware/nft_control_esp32.ino` utilizando **Arduino IDE**.
2. Ubica la sección de configuración de red al inicio del código y modifica las siguientes variables con los datos de tu red Wi-Fi local y la dirección IP obtenida en el paso 2:

   ```cpp
   // ============================================================================
   // CONFIGURACION DE RED Y SERVIDOR (Modificar segun entorno local)
   // ============================================================================
   const char* WIFI_SSID          = "NOMBRE_DE_TU_RED_WIFI";
   const char* WIFI_PASSWORD      = "CONTRASENA_DE_TU_WIFI";
   const char* API_URL            = "http://192.168.1.100/nft-control/api/telemetria.php";
   
   // IMPORTANTE: Este código debe coincidir con el dispositivo registrado en tu base de datos
   const char* CODIGO_DISPOSITIVO = "ESP32_NFT_SIMULADO"; 
   ```

   > **Nota:** No utilices `localhost` ni `127.0.0.1` en la variable `API_URL`, ya que dentro del microcontrolador esa dirección apunta al propio ESP32 y no al servidor web.

3. Selecciona la placa correspondiente en Arduino IDE, elige el puerto `COM` asignado y haz clic en **Subir (Upload)**.
4. Abre el **Monitor Serial** a `115200 baudios` para verificar la conexión exitosa a la red Wi-Fi.

## Acceso a la Plataforma Web

Una vez que el servidor web esté activo:

1. Abre tu navegador e ingresa a `http://localhost/nft-control/` (o mediante la IP local desde cualquier dispositivo conectado a la misma red, por ejemplo: `http://192.168.1.100/nft-control/`).
2. Inicia sesión utilizando las credenciales preconfiguradas en el backup de la base de datos. Los usuarios disponibles son:
   * **Administrador:** Usuario: `adminnft` (o `adminnftcontrol`)
   * **Operador:** Usuario: `operador@nftcontrol.local`
   *(Usa la contraseña correspondiente que estableciste durante el desarrollo del proyecto).*
3. Desde el **Dashboard** podrás visualizar el historial de lecturas, atender alertas pasadas, y controlar bidireccionalmente el sistema si el hardware está conectado.

## Tolerancia a Fallos (Modo Offline)

Si la conexión Wi-Fi se interrumpe durante la operación del cultivo:
* El microcontrolador **no detiene** los ciclos de riego programados en modo automático.
* Todos los registros de telemetría generados durante la desconexión se almacenan automáticamente en el archivo `/respaldo_telemetria.txt` dentro de la tarjeta **MicroSD**.
* En cuanto la red vuelve a estar disponible, el ESP32 sincroniza de forma automática los registros con la base de datos MySQL.