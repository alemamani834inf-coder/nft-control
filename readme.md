# NFT-Control: Sistema Automatizado de Monitoreo y Control Hidropónico

**NFT-Control** es una plataforma IoT para la gestión, automatización y telemetría en tiempo real de cultivos hidropónicos verticales bajo la **Técnica de Película Nutritiva (NFT)**. Integra un nodo de control basado en el microcontrolador **ESP32-WROOM-32** con una aplicación web desarrollada en **PHP, MySQL, HTML5, CSS3 y JavaScript**, que permite supervisar el flujo hídrico, controlar la bomba de forma remota y gestionar quién accede al sistema.

> **Para probar sin hardware:** el proyecto incluye un **simulador del ESP32** (`simulador_externo.php`) que envía lecturas y recibe comandos exactamente como lo haría el microcontrolador. Ver la sección [Prueba rápida](#prueba-rápida-con-el-simulador).

## Arquitectura del Sistema

El sistema opera en una arquitectura cliente-servidor sobre una red local (LAN/WLAN), dividida en tres capas:

1. **Capa física y de control (Hardware):** ESP32 que lee sensores (caudal y nivel), conmuta la bomba y las electroválvulas mediante relés optoacoplados y guarda un respaldo local en MicroSD si se cae la red. *En esta fase puede sustituirse por el simulador.*
2. **Capa de procesamiento y persistencia (Backend):** API en PHP que recibe la telemetría en JSON por `HTTP POST`, la guarda en MySQL, evalúa alertas y responde con los comandos de control vigentes.
3. **Capa de visualización (Frontend):** panel web responsivo con barra lateral y cuadrícula de tarjetas (estado general, sensores, control, gráfica, alertas y lecturas) y módulo de gestión de usuarios por roles.

## Funcionalidades

- **Panel de control** con estado general del sistema en una frase (estable, atención, crítico, sin conexión), tarjetas de flujo, pH, temperatura del agua y nivel del depósito con minigráficos, y gráfica histórica con pestañas (caudal, pH y temperatura, ambiente).
- **Control remoto bidireccional:** encendido y apagado de la bomba, modo de operación (Automático, Manual, Mantenimiento) y parada de emergencia con opción de liberarla. El panel indica si el dispositivo ya cumplió la orden.
- **Alertas** automáticas por flujo bajo, nivel bajo, pH fuera de rango y temperatura alta, y tabla de las últimas lecturas con los valores anómalos resaltados.
- **Detección de conexión:** el panel avisa si el dispositivo deja de enviar datos durante más de 30 segundos.
- **Gestión de usuarios por roles** (ver más abajo).

### Roles y permisos

| Rol | Panel de control | Control de bomba, modo y emergencia | Gestión de usuarios |
| ----- | :---: | :---: | :---: |
| **Administrador** | Sí | Sí | Sí |
| **Operador** | Sí | Sí | No (no ve la opción en el menú y el acceso directo es rechazado) |

El administrador puede crear operadores, cambiar contraseñas y activar o desactivar usuarios. Un usuario desactivado pierde el acceso en su siguiente petición, aunque tenga la sesión abierta.

## Requisitos Previos

### Software (servidor host)

* Entorno de servidor web local como **XAMPP**, **WAMP**, **Laragon** o **LAMP** con:
  * **PHP** 8.0 o superior.
  * **MariaDB** 10.4+ (incluida en XAMPP) o MySQL 5.7+.
  * **Apache** o **Nginx**.
* Navegador web moderno (Chrome, Edge, Firefox).
* **Conexión a internet** en el navegador: el panel carga la gráfica (Chart.js) y la tipografía desde un CDN. Sin internet todo funciona, salvo la gráfica y la tipografía personalizada.

### Hardware y firmware (solo si se usa el ESP32 real)

* **Arduino IDE** (v1.8.19 o v2.x) con el soporte de placas **ESP32 by Espressif Systems**.
* Librería **ArduinoJson** (v6.x) instalada desde el Gestor de Librerías.
* Componentes: ESP32-WROOM-32, módulo de relés de 4 canales con aislamiento optoacoplado, bomba sumergible y electroválvulas de 12V DC, sensor de flujo (ej. YF-S201), sensor de nivel, módulo MicroSD (SPI, FAT32) y fuente regulada de 12V DC / 5A.

## Estructura del Repositorio

```
nft-control/
├── index.php                       # Inicio de sesión
├── dashboard.php                   # Panel de control (todos los roles)
├── usuarios.php                    # Gestión de usuarios (solo administrador)
├── logout.php                      # Cierre de sesión
├── simulador_externo.php           # Simulador del ESP32 (envía lecturas y recibe comandos)
├── api/
│   ├── telemetria.php              # Recibe lecturas del dispositivo y devuelve los comandos
│   ├── obtener_telemetria.php      # Datos para el panel (última lectura, histórico, alertas)
│   ├── control_dispositivo.php     # Lee y cambia bomba, modo y emergencia
│   ├── usuarios.php                # API de gestión de usuarios (solo administrador)
│   ├── helpers/
│   │   ├── validator.php           # Validación de la trama de telemetría
│   │   ├── dispositivo.php         # Dispositivo activo y comandos guardados
│   │   └── sesion.php              # Comprueba que el usuario siga activo en cada petición
│   ├── middleware/
│   │   ├── auth.php                # Protege páginas (exige sesión)
│   │   ├── auth_api.php            # Protege endpoints JSON (responde 401)
│   │   └── solo_admin.php          # Restringe páginas al administrador
│   └── services/
│       └── alert_service.php       # Reglas de alertas
├── assets/
│   ├── dashboard.css               # Estilos (diseño, sidebar, tarjetas)
│   ├── dashboard.js                # Lógica del panel (datos, tarjetas, control, gráfica)
│   ├── usuarios.js                 # Lógica de la página de usuarios
│   └── menu.js                     # Menú lateral en móvil
├── partials/
│   └── sidebar.php                 # Barra lateral reutilizable (módulos por rol)
├── config/
│   └── db.php                      # Parámetros de conexión a MySQL
├── database/
│   ├── nft_control.sql             # BACKUP COMPLETO de la BD (estructura, datos y usuarios)
│   ├── migracion_001_comandos.sql  # Referencia: tabla de comandos por dispositivo
│   └── migracion_002_usuarios.sql  # Referencia: columna "activo" en usuarios
├── tools/
│   └── reset_password.php          # Restablece una contraseña desde la consola
├── test/
│   └── test_runner.php             # Envía una lectura de prueba a la API
├── nft-control_hardware/
│   └── nft-control_hardware.ino    # Firmware del ESP32
└── README.md
```

## Guía de Instalación y Despliegue

> **Ruta de la carpeta:** en esta guía el proyecto está en `htdocs/nft-control`. Si tu carpeta tiene otro nombre (por ejemplo `nft-control_areglo_fase1/nft-control`), cámbialo en todas las direcciones.

### 1. Servidor web y base de datos

1. Copia el proyecto en la carpeta pública del servidor (por ejemplo `C:\xampp\htdocs\nft-control` en Windows o `/var/www/html/nft-control` en Linux).
2. Inicia **Apache** y **MySQL** desde el panel de control del servidor.
3. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`) y crea una base de datos llamada `nft_control` con cotejamiento `utf8mb4_unicode_ci`.
4. Selecciona esa base, abre la pestaña **Importar** y carga el backup `database/nft_control.sql`. Incluye la estructura completa, los datos históricos de prueba y los usuarios, y **ya contiene los cambios de las migraciones** `001` y `002`, por lo que no hace falta ejecutarlas. (Los archivos `migracion_*.sql` solo sirven para actualizar una base antigua.)
5. Verifica los datos de conexión en `config/db.php`; por defecto coinciden con XAMPP:
   ```php
   $host     = 'localhost';
   $dbname   = 'nft_control';
   $user     = 'root';
   $password = '';   // vacía por defecto en XAMPP
   ```

### 2. Red local (solo con el ESP32 real)

El servidor y el ESP32 deben estar en **la misma red Wi-Fi / LAN**.

1. Obtén la IPv4 local del servidor: en Windows, `ipconfig` en `cmd` (ejemplo: `192.168.1.100`); en Linux/macOS, `ip a` o `ifconfig`.
2. Verifica que el firewall permita conexiones entrantes al puerto `80` (Apache).

### 3. Conexión de hardware (pinout del ESP32)

Respeta la separación entre la etapa lógica (3.3V) y la de potencia (12V DC):

| Componente | Pin en el ESP32 | Notas técnicas |
| ----- | ----- | ----- |
| **Relé bomba de agua** | `GPIO 26` | Lógica activa en bajo (`LOW` = encendido) |
| **Relé electroválvula 1** | `GPIO 27` | Lógica activa en bajo (`LOW` = encendido) |
| **Sensor de caudal (señal)** | `GPIO 34` | Entrada con interrupción por flanco de bajada |
| **Sensor de nivel (señal)** | `GPIO 35` | Entrada analógica ADC |
| **Módulo MicroSD (CS)** | `GPIO 5` | Bus SPI estándar (`MOSI: 23`, `MISO: 19`, `SCK: 18`) |
| **Alimentación MicroSD** | `VIN (5V)` | Conectar a 5V para estabilidad de lectura/escritura |

### 4. Carga del firmware (solo con el ESP32 real)

1. Abre `nft-control_hardware/nft-control_hardware.ino` con **Arduino IDE**.
2. Modifica la configuración de red al inicio del código:
   ```cpp
   const char* WIFI_SSID          = "NOMBRE_DE_TU_RED_WIFI";
   const char* WIFI_PASSWORD      = "CONTRASENA_DE_TU_WIFI";
   const char* API_URL            = "http://192.168.1.100/nft-control/api/telemetria.php";
   // Debe coincidir con un dispositivo ACTIVO registrado en la tabla `dispositivos`
   const char* CODIGO_DISPOSITIVO = "ESP32_NFT_SIMULADO";
   ```
   > No uses `localhost` ni `127.0.0.1` en `API_URL`: dentro del microcontrolador apuntaría al propio ESP32.
3. Selecciona la placa y el puerto `COM`, y haz clic en **Subir**.
4. Abre el **Monitor Serial** a `115200` baudios para verificar la conexión.

## Acceso a la Plataforma Web

### Direcciones

| Recurso | Dirección |
| ----- | ----- |
| Inicio de sesión | `http://localhost/nft-control/index.php` |
| Panel de control | `http://localhost/nft-control/dashboard.php` |
| Gestión de usuarios (solo administrador) | `http://localhost/nft-control/usuarios.php` |
| Simulador del ESP32 | `http://localhost/nft-control/simulador_externo.php` |
| Prueba de la API | `http://localhost/nft-control/test/test_runner.php` |
| phpMyAdmin | `http://localhost/phpmyadmin` |

Desde otro equipo de la misma red, sustituye `localhost` por la IP del servidor (ejemplo: `http://192.168.1.100/nft-control/`).

### Credenciales de prueba

| Rol | Usuario | Contraseña |
| ----- | ----- | ----- |
| **Administrador** | `adminnft` | `admin123` |

El resto de usuarios los crea el administrador desde **Usuarios > Nuevo operador**. Si necesitas fijar o restablecer una contraseña desde la consola (el comando se ejecuta en la carpeta del proyecto):

```
php tools/reset_password.php adminnft NuevaClave123
```

En XAMPP para Windows: `C:\xampp\php\php.exe tools\reset_password.php adminnft NuevaClave123`.

## Prueba rápida con el simulador

1. Inicia sesión en `index.php` con el administrador y abre el **Panel** (`dashboard.php`).
2. En otra pestaña abre `simulador_externo.php` y pulsa **Iniciar envío**. La URL de la API se detecta sola; si el proyecto está en otra carpeta, corrígela en el campo correspondiente.
3. Vuelve al panel: la parte superior debe mostrar **En línea**, y las tarjetas empezarán a llenarse y actualizarse cada pocos segundos.
4. Prueba los **escenarios rápidos** del simulador (Bajo flujo, Depósito bajo, pH anormal, Temperatura alta, Todo crítico): la tarjeta correspondiente se pone en naranja, el estado general cambia de color y aparecen alertas.
5. En la tarjeta **Control del sistema** apaga la bomba, cambia el modo y prueba la **parada de emergencia** (pide confirmación). Verás en la consola del simulador cómo recibe cada comando. Con la emergencia activa la bomba no se puede encender hasta liberarla.
6. Como administrador, entra a **Usuarios**, crea un operador, inicia sesión con él y comprueba que solo ve el Panel.
7. Detén el envío del simulador: a los 30 segundos el panel pasa a **Sin conexión**.

## Referencia de la API

| Endpoint | Método | Quién lo usa | Acceso | Descripción |
| ----- | ----- | ----- | ----- | ----- |
| `api/telemetria.php` | POST | ESP32 / simulador | Abierto (ver limitaciones) | Registra una lectura, evalúa alertas y devuelve los comandos |
| `api/obtener_telemetria.php` | GET | Panel | Sesión | Última lectura, histórico (20), últimas 5 alertas y hora del servidor |
| `api/control_dispositivo.php` | GET / POST | Panel | Sesión | Lee o cambia bomba, modo y emergencia |
| `api/usuarios.php` | GET / POST | Página de usuarios | Sesión de administrador + token CSRF | Lista, crea, cambia contraseña y activa o desactiva usuarios |

**Trama de telemetría (POST `api/telemetria.php`):**
```json
{
  "codigo_dispositivo": "ESP32_NFT_SIMULADO",
  "flujo_agua_lpm": 13.5,
  "estado_bomba": 1,
  "nivel_deposito": 85,
  "ph_agua": 6.1,
  "temp_agua_c": 21.5,
  "temp_ambiente_c": 24.5,
  "humedad_ambiente_pct": 65,
  "modo_operativo": "AUTOMATICO"
}
```

**Respuesta (201):** `id` de la lectura, `alertas_creadas` y el bloque `comandos` con `estado_bomba`, `modo_operativo` y `parada_emergencia`, que es lo que el dispositivo debe ejecutar.

**Umbrales de alerta** (los mismos en el servidor y en el panel):

| Variable | Alerta cuando |
| ----- | ----- |
| Flujo de agua | menor a 5 LPM |
| Nivel del depósito | menor a 15 % |
| pH del agua | menor a 5.5 o mayor a 6.8 |
| Temperatura del agua | mayor a 25 °C |

## Pruebas

`http://localhost/nft-control/test/test_runner.php` envía una lectura de ejemplo a la API y muestra el código HTTP y la respuesta. Para cambiar de caso, edita la variable `$escenarioActual` (`NORMAL` o `ALERTA_PH`). Si el proyecto no está en `htdocs/nft-control`, ajusta la variable `$endpoint` del archivo.

## Tolerancia a fallos (modo offline del ESP32)

Si la conexión Wi-Fi se interrumpe:
* El microcontrolador **no detiene** los ciclos de riego en modo automático.
* La telemetría generada durante la desconexión se guarda en `/respaldo_telemetria.txt` en la **MicroSD**.
* Al volver la red, el ESP32 sincroniza automáticamente esos registros con la base de datos.

## Seguridad implementada

* Contraseñas con hash (`password_hash`) y verificación con `password_verify`; sin contraseñas por defecto en el código.
* Sesión con cookie `HttpOnly` y `SameSite`, regeneración del identificador al iniciar sesión y verificación del usuario activo en cada petición.
* Páginas y endpoints del panel protegidos por sesión; la gestión de usuarios, además, por rol de administrador en el servidor.
* Token CSRF en todas las operaciones de escritura sobre usuarios.
* Consultas SQL con parámetros preparados.
* Reglas de integridad: no se puede desactivar al propio administrador ni al último administrador activo.

## Limitaciones conocidas

* `api/telemetria.php` no exige una clave de dispositivo: cualquier cliente que conozca la URL puede enviar lecturas. Está previsto añadir una `api_key` por dispositivo.
* Con un fallo sostenido, el servidor registra una alerta en cada lectura (no hay tiempo de espera entre alertas repetidas).
* La validación de la trama revisa parte de los campos; falta acotar rangos de nivel, bomba y temperatura ambiente.
* El panel muestra un solo dispositivo (el primero activo, o el indicado con `?dispositivo=CODIGO`).
* El firmware aplica los comandos `estado_bomba` y `modo_operativo`; la parada de emergencia le llega como `estado_bomba = 0`.

## Solución de problemas

| Síntoma | Causa probable y solución |
| ----- | ----- |
| No puedo iniciar sesión | Contraseña incorrecta: restablécela con `tools/reset_password.php`. Si dice «usuario desactivado», actívalo desde **Usuarios** con otro administrador. |
| «Error de conexión en el servidor» | MySQL apagado, o `config/db.php` no coincide con tu motor, o la base `nft_control` no se importó. |
| El panel dice «Sin datos» o «Sin conexión» | El simulador no está enviando, la URL del simulador apunta a otra carpeta, o el `codigo_dispositivo` no existe en la tabla `dispositivos` como `ACTIVO` (la API responde 404). |
| «Servidor no responde» | Apache o MySQL detenidos. |
| La gráfica no aparece | El navegador no tiene internet para cargar Chart.js. |
| No puedo encender la bomba | Hay una parada de emergencia activa: libérala primero desde la tarjeta de control. |