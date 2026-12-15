<p align="center">
  <img src="public/icons/icon-192.png" alt="Logo de GuiApp" width="96">
</p>

<h1 align="center">GuiApp</h1>

<p align="center">
  <strong>Viajes en grupo y excursiones donde cualquiera puede ser el guía.</strong><br>
  Aplicación web instalable en el móvil (PWA) hecha con Laravel y Vue.
</p>

<p align="center">
  <a href="https://sergiolrr.alwaysdata.net">🌐 Ver la app publicada</a>
</p>

<p align="center">
  🔑 <strong>Pruébala con la cuenta de demo:</strong> <code>demo@guiapp.com</code> · <code>demo1234</code>
</p>

---

## 📖 ¿Qué es GuiApp?

GuiApp nace de una idea sencilla: cuando un grupo de amigos viaja junto, no siempre hay un único guía. A veces uno conoce bien una zona, otro ha organizado una ruta, otro sabe dónde comer…

En GuiApp, **cualquier miembro de un viaje puede crear una excursión y convertirse en su guía**. Desde la app puede invitar al resto, marcar las paradas en un mapa, enviar avisos al grupo y pasar lista en cada parada.

## 🔑 Cuenta de demo

Para probar la app sin registrarte, entra en [sergiolrr.alwaysdata.net](https://sergiolrr.alwaysdata.net) con:

| Email | Contraseña |
|---|---|
| `demo@guiapp.com` | `demo1234` |

Encontrarás el viaje **"Escapada a Lisboa"** ya preparado con cinco miembros, chat, gastos repartidos y tres excursiones con sus paradas en el mapa: una que guías tú, otra en la que te han invitado y tienes que responder, y otra en la que ya estás apuntado.

Puedes crear excursiones, escribir en el chat o añadir gastos con total libertad. Lo único bloqueado son los cambios en la propia cuenta (contraseña, email, borrarla…), para que siga funcionando para el siguiente visitante.

## 📱 Capturas

<p align="center">
  <img src="docs/capturas/inicio.png" alt="Pantalla de inicio" width="200">
  &nbsp;
  <img src="docs/capturas/viaje.png" alt="Pantalla de un viaje" width="200">
  &nbsp;
  <img src="docs/capturas/excursion.png" alt="Pantalla de una excursión" width="200">
  &nbsp;
  <img src="docs/capturas/gastos.png" alt="Gastos compartidos" width="200">
</p>

## ✨ Funcionalidades

### 🏠 Inicio
- Tarjeta con la **próxima excursión** (fecha, hora, punto de encuentro y guía).
- Invitaciones pendientes para aceptar o rechazar en un toque.
- Tus viajes en tarjetas de colores que se deslizan de lado.
- Últimos avisos de los guías.

### 🧳 Viajes
- Crear un viaje con título, destino y fechas.
- Unirse a un viaje con un **código de acceso** de 8 caracteres, que se copia con un toque para compartirlo.
- Resumen del viaje de un vistazo: miembros, número de mensajes, número de fotos y tu saldo de gastos.
- **Chat del grupo** por viaje (se actualiza cada pocos segundos).

### 📸 Galería de fotos
- Cada viaje tiene su galería compartida: cualquier miembro sube fotos (hasta 10 a la vez).
- Las fotos se **reducen en el propio móvil** antes de subirlas (~300 KB), lo que ahorra espacio y elimina la ubicación GPS que llevan dentro.
- Visor a pantalla completa: deslizar para pasar de foto, descargar y borrar.

### 💶 Gastos compartidos
- Apuntar gastos indicando quién pagó y entre quiénes se reparte (a partes iguales).
- **Saldo** de cada persona y cálculo de los **pagos mínimos para quedar en paz**.
- "Marcar como pagado" para saldar deudas.
- Los importes se guardan en **céntimos** (números enteros) para evitar errores de redondeo.

### 🥾 Excursiones
- Cualquier miembro del viaje puede crear una excursión y **es su guía**.
- Excursiones **abiertas** (cualquiera se apunta) o **privadas** (solo invitados).
- Invitar a miembros al crearla o **más adelante**.
- Aceptar o rechazar invitaciones.
- **Editar** y **eliminar** excursiones (solo el guía).

### 🗺️ Paradas y mapa
- Paradas con nombre, hora y ubicación en un **mapa** (OpenStreetMap).
- El guía sitúa cada parada tocando el mapa o con su ubicación actual.
- Enlace **"Cómo llegar"** que abre la ruta en Google Maps.

### 📣 Avisos y asistencia
- El guía envía **avisos** al grupo.
- **Pasar lista** en cada parada, viendo el teléfono y las observaciones de cada persona (alergias, movilidad…).

### 🔔 Notificaciones push
Llegan al móvil aunque la app esté cerrada:
- Avisos del guía.
- Nuevas invitaciones y respuestas a ellas.
- Alguien se une a un viaje o se apunta a una excursión.
- Cambios de fecha o punto de encuentro, y excursiones canceladas.
- Mensajes nuevos del chat.
- Fotos nuevas en la galería.
- Gastos nuevos (con lo que te toca pagar) y pagos recibidos.

### 👤 Perfil
- Foto de perfil, teléfono y observaciones por viaje.
- Historial de viajes y excursiones, y contadores.
- Interruptor para activar o desactivar las notificaciones.

### 📱 App instalable (PWA)
- Se instala en la pantalla de inicio del móvil con su propio icono.
- Se abre a pantalla completa, como una app nativa.
- Pantalla de aviso cuando no hay conexión.

## 🎨 Diseño

El diseño sigue un estilo **"atardecer acogedor"**: cálido y amable, pensado sobre todo para usarse desde el móvil.

- **Paisaje ilustrado** (cielo de atardecer, sol y colinas) en la cabecera de cada pantalla y en el login.
- Fondo crema, tarjetas blancas con sombras suaves y colores pastel para distinguir viajes y secciones.
- Tipografía redondeada **Nunito**.
- **Barra de navegación flotante** con forma de píldora: la pestaña activa muestra su nombre.
- Pantallas de inicio de sesión y registro fijas, sin scroll, con el formulario translúcido sobre la ilustración.

| Color | Uso |
|---|---|
| `#FCF6EE` crema | Fondo de la app |
| `#0F766E` verde azulado | Botones y acciones principales |
| `#FBE3D3` melocotón | Fechas y detalles |
| `#DCEFE3` verde menta | Estados positivos ("Apuntado") |
| `#FFF1C9` amarillo suave | Avisos y gastos |

## 🛠️ Tecnologías

| Parte | Tecnología |
|---|---|
| Backend | **Laravel 13** (PHP 8.3+) |
| Frontend | **Vue 3** + **Inertia.js** + TypeScript |
| Estilos | Tailwind CSS + tipografía Nunito |
| Base de datos | MySQL / MariaDB |
| Mapas | Leaflet + OpenStreetMap |
| Notificaciones | Web Push (`minishlink/web-push`) + Service Worker |
| Autenticación | Laravel Fortify (registro, login, verificación por correo) |
| Hosting | alwaysdata |

## 🗄️ Base de datos

```mermaid
erDiagram
    USERS ||--o{ INSCRIPCIONES : "es miembro"
    VIAJES ||--o{ INSCRIPCIONES : "tiene"
    VIAJES ||--o{ EXCURSIONES : "contiene"
    USERS ||--o{ EXCURSIONES : "guía"
    EXCURSIONES ||--o{ PARTICIPACIONES : "tiene"
    USERS ||--o{ PARTICIPACIONES : "participa"
    EXCURSIONES ||--o{ PARADAS : "incluye"
    PARADAS ||--o{ ASISTENCIAS : "registra"
    USERS ||--o{ ASISTENCIAS : "marca"
    EXCURSIONES ||--o{ AVISOS : "publica"
    VIAJES ||--o{ MENSAJES : "chat"
    USERS ||--o{ MENSAJES : "escribe"
    USERS ||--o{ PUSH_SUBSCRIPTIONS : "dispositivos"
    VIAJES ||--o{ FOTOS : "galería"
    USERS ||--o{ FOTOS : "sube"
    VIAJES ||--o{ GASTOS : "tiene"
    USERS ||--o{ GASTOS : "paga"
    GASTOS ||--o{ GASTO_PARTICIPANTES : "se reparte"
    USERS ||--o{ GASTO_PARTICIPANTES : "le toca"

    VIAJES {
        bigint id PK
        bigint creador_id FK
        string titulo
        string destino
        date fecha_inicio
        date fecha_fin
        char codigo_acceso
    }
    INSCRIPCIONES {
        bigint viaje_id PK
        bigint user_id PK
        string observaciones
    }
    EXCURSIONES {
        bigint id PK
        bigint viaje_id FK
        bigint guia_id FK
        string titulo
        datetime fecha
        string punto_encuentro
        enum visibilidad
    }
    PARTICIPACIONES {
        bigint excursion_id PK
        bigint user_id PK
        bigint viaje_id FK
        enum estado
    }
    PARADAS {
        bigint id PK
        bigint excursion_id FK
        string nombre
        datetime hora
        decimal lat
        decimal lng
        int orden
    }
    GASTOS {
        bigint id PK
        bigint viaje_id FK
        bigint pagado_por FK
        string concepto
        int importe_centimos
        enum tipo
    }
    GASTO_PARTICIPANTES {
        bigint gasto_id PK
        bigint user_id PK
        bigint viaje_id FK
        int parte_centimos
    }
```

**Reglas garantizadas por la propia base de datos** mediante claves foráneas compuestas:
- El guía de una excursión tiene que ser miembro del viaje.
- Solo se puede invitar a una excursión a miembros del **mismo** viaje.
- Quien paga un gasto, y quienes participan en él, tienen que ser miembros del viaje.

## 🚀 Instalación en local

**Requisitos:** PHP 8.3+, Composer, Node.js y MySQL.

```bash
# 1. Clonar el repositorio
git clone https://github.com/sergioregaladorocha-lang/GuiApp.git
cd GuiApp

# 2. Instalar dependencias
composer install
npm install

# 3. Configuración
cp .env.example .env
php artisan key:generate
```

Edita el `.env` con los datos de tu base de datos (`DB_*`). Para las notificaciones push, genera las claves VAPID:

```bash
php -r "require 'vendor/autoload.php'; print_r(Minishlink\WebPush\VAPID::createVapidKeys());"
```

y añádelas al `.env`:

```env
VAPID_SUBJECT=mailto:tu_correo@ejemplo.com
VAPID_PUBLIC_KEY=...
VAPID_PRIVATE_KEY=...
```

```bash
# 4. Crear las tablas y el enlace para las fotos
php artisan migrate
php artisan storage:link

# 5. (Opcional) Cargar la cuenta de demo con datos de ejemplo
php artisan db:seed --class=DemoSeeder

# 6. Arrancar
composer run dev
```

La app quedará disponible en `http://localhost:8000`.

## ☁️ Despliegue

La versión publicada está alojada en **alwaysdata**. Para actualizarla:

```bash
# En local
npm run build
git add .
git commit -m "Descripción del cambio"
git push

# En el servidor (por SSH)
cd ~/www/app-viajes
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
```

Para dejar la cuenta de demo como nueva (borra lo que hayan añadido los visitantes y vuelve a crear los datos de ejemplo):

```bash
php artisan db:seed --class=DemoSeeder --force
```

## 📂 Estructura principal

```
app/
├── Http/Controllers/   # Viajes, excursiones, asistencia, chat, fotos, gastos, perfil, notificaciones
├── Models/             # Viaje, Excursion, Parada, Asistencia, Aviso, Mensaje, Foto, Gasto…
└── Services/           # Notificador (envío de notificaciones push)
database/migrations/    # Estructura de la base de datos
database/seeders/       # DemoSeeder: cuenta de demo con datos de ejemplo
resources/js/
├── components/         # Mapa, paisaje de cabecera, fondo del login, interruptor de notificaciones
├── layouts/            # Diseño con barra de navegación flotante
└── pages/              # Pantallas de la app
docs/capturas/          # Capturas de pantalla del README
public/
├── manifest.webmanifest
├── sw.js               # Service worker (PWA y notificaciones)
└── icons/
lang/es/                # Traducciones al español
```

## 🔮 Próximas mejoras

- Recordatorio automático por notificación antes de cada excursión.
- Botones "Llego tarde" / "Ya estoy aquí" para avisar al guía.
- Tests automáticos con Pest.
- Chat en tiempo real con WebSockets (Laravel Reverb).

## 👤 Autor

**Sergio Luis Regalado Rocha**
Proyecto de 2.º de Desarrollo de Aplicaciones Web (DAW).
