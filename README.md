# ERP ELEAM (Gestión Integral de Personal y Operaciones)

Sistema de gestión de personal, planificación de turnos, control de asistencia, vacaciones, finanzas y remuneraciones para **Establecimientos de Larga Estadía para Adultos Mayores (ELEAM)** en Chile. Los cálculos laborales son apoyo operativo y requieren validación profesional antes de usarse para pagos o documentación oficial.

## 📊 Estado de la versión

| | |
| --- | --- |
| Versión publicada | **v0.2.0** (2026-11-17) |
| Estado | Piloto técnico / demostración — no aprobado para producción ni pagos reales |
| Pruebas | SQLite: 129 aprobadas, 1 omitida (490 aserciones) · PostgreSQL 17: 130 aprobadas (496 aserciones); CI verde el 2026-11-25 |
| Dependencias | 0 avisos en auditorías Composer y npm (2026-11-25) |
| Instalador | `ERP-ELEAM-Setup-0.2.0.exe` (pendiente: PC limpio y firma) |
| Detalle | [Notas de lanzamiento v0.2.0](docs/RELEASE_NOTES_0.2.0.md) |

---

## 🚀 Stack Tecnológico

- **Backend:** Laravel 12 (PHP 8.2+)
- **Panel Administrativo:** FilamentPHP 5
- **Base de Datos:** SQLite (optimizado con modo WAL y transacciones concurrentes)
- **Calendario Interactivo:** FullCalendar (`saade/filament-fullcalendar`)
- **Gestión de Permisos:** Spatie Laravel Permission
- **Auditoría de Registros:** Owen-It Laravel Auditing
- **Generación de Reportes:** Barryvdh DomPDF
- **Pruebas Automatizadas:** Pest & PHPUnit

---

## 📌 Progreso y Funcionalidades Implementadas

### ✅ Etapa 0: Configuración y Optimización Base
- [x] Configuración de Laravel 12 con SQLite en modo WAL (`DB_JOURNAL_MODE=WAL`, `DB_SYNCHRONOUS=NORMAL`, `DB_BUSY_TIMEOUT=5000`) para alto rendimiento en Windows.
- [x] Idioma regionalizado en Español (`es`) y zona horaria de Chile (`America/Santiago`).
- [x] Concurrencia de servidor local habilitada (`PHP_CLI_SERVER_WORKERS=4`).
- [x] Caché y optimización de componentes e iconos Filament precompilados.

### ✅ Etapa 1: Trabajadores, Contratos y Accesos
- [x] Modelo y gestión de `Trabajador` con datos personales, previsión (AFP y Salud) y selector de color para el calendario.
- [x] Validación personalizada `RutChile` que verifica matemáticamente el dígito verificador y exige guión.
- [x] Restricción de fecha de ingreso para evitar fechas futuras.
- [x] Modelo y gestión de `Contrato` con sueldo base en pesos chilenos, tipo de contrato (Indefinido, Plazo Fijo) y horas semanales.
- [x] Control de roles y permisos (Administrador, Jefe de Turno, Contador, Solo Lectura), aplicado mediante Policies con la siguiente matriz:
    - **Administrador:** acceso total en todos los módulos.
    - **Jefe de Turno:** gestiona turnos, asistencias y vacaciones; solo consulta el resto.
    - **Contador:** gestiona gastos, ingresos y liquidaciones; solo consulta el resto.
    - **Solo Lectura:** únicamente consulta (ver, sin modificar).

### ✅ Etapa 2: Módulo de Turnos y Calendario
- [x] Modelo `Turno` con tipo de jornada, estado (Programado, Completado, Ausente) y observaciones.
- [x] **Horarios automáticos inteligentes:**
  - **Día:** Auto-ajuste de horario de **08:00 a 20:00** (de 8 a 8).
  - **Noche:** Auto-ajuste de horario de **20:00 a 08:00** del día siguiente.
- [x] **Prevención de choques de turnos:** Validación en tiempo real para impedir solapamientos horarios del mismo trabajador.
- [x] **Dashboard con FullCalendar optimizado para móviles:**
  - Visualización priorizando el **primer nombre e inicial** al frente (`Hector M. (08:00-20:00)`) con salto de línea adaptativo para que en teléfonos nunca se corte el nombre del colaborador.
  - Vistas conmutables: **Mes**, **Agenda** (lista vertical diaria) y **Día**.
  - Bloques coloreados según el color distintivo de cada trabajador.

### ✅ Etapa 3: Módulo de Vacaciones
- [x] Registro y aprobación de solicitudes de días de vacaciones hábiles.
- [x] **Cálculo automático de Saldo Legal:** 1.25 días hábiles acumulados por cada mes trabajado desde la fecha de ingreso, descontando días aprobados.
- [x] Notificación visual del saldo disponible en tiempo real.

### ✅ Etapa 4: Finanzas - Egresos (Gastos)
- [x] Registro de gastos operativos categorizados con respaldo de comprobantes digitales.
- [x] Estadísticas en Dashboard con balance de gastos mensuales.

### ✅ Etapa 5: Finanzas - Ingresos y Reloj Control
- [x] Registro de ingresos del establecimiento.
- [x] Widget interactivo de caja y balance financiero neto en tiempo real.
- [x] Control de Asistencia (Reloj Control) con registro de marcas de entrada y salida vinculadas a turnos programados.

### ✅ Etapa 6: Remuneraciones y Liquidaciones de Sueldo (PDF)
- [x] Módulo `ParametroLegal` con trazabilidad de origen, fecha de actualización y verificación humana por usuario.
- [x] **Actualización de UF y UTM desde `https://mindicador.cl/api`** y sueldo mínimo desde una tabla de vigencia configurable (`config/legal.php`), mediante el panel o el comando `php artisan eleam:parametros-actualizar`. Los topes y el SIS se conservan y deben revisarse contra la normativa.
- [x] Servicio `RemuneracionService`:
  - Cálculo de Sueldo Base proporcional a los días trabajados.
  - Gratificación Legal automática (25% con tope de 4.75 ingresos mínimos anuales / 12).
  - AFP con la tasa propia de cada trabajador (`trabajadores.afp_tasa`) o la tasa de referencia configurada.
  - Salud según el trabajador: Fonasa 7% o plan Isapre en UF, con mínimo legal de 7% y tope imponible de 60 UF.
  - Seguro de Cesantía (0.6% trabajador para contratos indefinidos).
  - **Impuesto único de segunda categoría** sobre la renta líquida imponible, con la tabla SII 2026 configurable en `config/legal.php`.
  - Descuentos adicionales (anticipo, sindicato y otros) y haberes no imponibles; el cálculo se rechaza si los descuentos superan los haberes.
  - **SIS como aporte informativo del empleador**, sin descontarlo del líquido.
- [x] **Origen de los días trabajados:** mes completo menos licencias médicas no rechazadas, días con marca de asistencia o ingreso manual.
- [x] **Cierre y reapertura con trazabilidad:** una liquidación cerrada no puede recalcularse; el administrador puede reabrirla con un motivo obligatorio, registrando usuario y fecha. El cierre exige parámetros legales verificados.
- [x] **Generador masivo e individual:** Botón *"Generar Liquidación Mensual"* en el panel; si faltan datos previsionales de un trabajador, se informa ese caso y se continúa con el resto.
- [x] **Exportación a PDF:** Emisión y descarga de liquidaciones en PDF con detalle de haberes, descuentos, SIS del empleador, desglose de turnos y líneas de firma.
- [ ] Pendiente de validación laboral/contable: contrastar el IUSC, la salud Isapre, el tratamiento de licencias/ausencias, los topes y la gratificación con un responsable. Que la fórmula esté implementada y con pruebas no constituye certificación legal.

### ✅ Etapa 7: Experiencia Móvil y Autenticación Flexible
- [x] **Inicio de sesión híbrido (Correo O RUT):** El usuario puede ingresar usando su correo electrónico o su RUT chileno (con o sin puntos/guión).
- [x] **Interfaz de inicio de sesión de alto contraste:** Botón principal *"Entrar al Sistema"* azul vibrante y botón del ojito estilizado para mostrar/ocultar contraseña táctilmente.
- [x] **Acceso en red local Wi-Fi:** Configurado para conectarse desde cualquier teléfono o tablet conectada a la misma red local.

### ✅ Etapa 8: Interfaz y validaciones en español
- [x] Español (`es`) como idioma predeterminado y de respaldo; Faker usa la configuración regional `es_ES`.
- [x] Traducciones en español para mensajes de autenticación, validaciones y paginación.
- [x] Portada de bienvenida en español, con enlaces directos al panel de administración y al inicio de sesión.
- [x] Pruebas de regresión para confirmar el idioma del inicio de sesión, la portada, el panel y los mensajes de validación.

### ✅ Etapa 9: Menú simplificado y despliegue con Docker + PostgreSQL
- [x] **Menú lateral organizado en 4 secciones colapsables** para reducir la carga visual:
  - **Operación:** Turnos, Asistencias, Vacaciones, Licencias Médicas.
  - **Personal:** Trabajadores, Contratos.
  - **Finanzas:** Ingresos, Gastos, Liquidaciones, Finiquitos.
  - **Configuración:** Parámetros Legales, Usuarios *(visibles solo para el Administrador)*.
- [x] Iconos distintivos por módulo y visibilidad automática según el rol del usuario.
- [x] **Despliegue profesional con Docker:** `Dockerfile` (nginx + PHP-FPM + OPcache), `docker-compose.yml` (aplicación + PostgreSQL 17) y guía completa en **[docs/DESPLIEGUE_DOCKER.md](docs/DESPLIEGUE_DOCKER.md)**.
- [x] **Migración de datos SQLite → PostgreSQL en un comando:** `php artisan eleam:migrate-sqlite` (copia tablas, convierte booleanos y sincroniza secuencias).
- [x] **Índices de rendimiento** en turnos, asistencias, liquidaciones, vacaciones, gastos e ingresos para acelerar las consultas más frecuentes.
- [x] **Despliegue como App Web sin Docker:** instalador automático para servidor Ubuntu (`deploy/instalar-servidor.sh`), script de actualización (`deploy/actualizar.sh`), respaldo automático (`deploy/respaldar.sh`) y guía en **[docs/DESPLIEGUE_SERVIDOR.md](docs/DESPLIEGUE_SERVIDOR.md)**.
- [x] **Comando para crear/restablecer administradores con clave segura:** `php artisan eleam:admin-crear`.

### ✅ Etapa 10: Licencias Médicas, Finiquitos y Libro de Remuneraciones DT
- [x] **Módulo de Licencias Médicas** (menú *Operación*):
  - Registro de folio, tipo (Común, Maternal, Accidente del Trabajo, Enfermedad Profesional), entidad emisora (Fonasa, Isapre, Mutual), fechas y estado (Pendiente, Validada, Rechazada).
  - Servicio `SubsidioLicenciaService` con cálculo automático del subsidio:
    - *Común:* 75% del sueldo diario, tope de 60 UF y 3 días de carencia.
    - *Maternal y Laboral:* 100% del sueldo, sin carencia.
  - Los días de reposo y el subsidio se recalculan automáticamente al guardar o editar.
- [x] **Módulo de Finiquitos** (menú *Finanzas*):
  - Botón *"Calcular Finiquito"* con la causal del término (Art. 159, 160, 161, renuncia).
  - Servicio `FiniquitoService` con normativa chilena:
    - Indemnización por años de servicio: 30 días por año, **tope 11 años** y sueldo tope **90 UF** (causal Art. 161).
    - Indemnización sustitutiva del aviso previo: 1 mes de sueldo.
    - Vacaciones pendientes valorizadas y gratificación proporcional.
  - **PDF formal del finiquito** con detalle de haberes, descuentos, líquido a pagar y líneas de firma.
  - Recalculo automático del líquido al ajustar descuentos manualmente.
- [x] **Libro de Remuneraciones Digital (DT) en CSV:**
  - Botón *"Libro de Remuneraciones DT"* en el módulo de Liquidaciones.
  - Exporta el período completo en CSV con BOM UTF-8 (compatible con Excel en español): identificación del trabajador, tipo de contrato, haberes, descuentos legales y líquido pagado.
  - Neutraliza fórmulas de Excel y escapa separadores, comillas y saltos de línea, incluso si un nombre o cargo contiene caracteres especiales.

### ✅ Etapa 11: Búsqueda inteligente en todo el sistema
- [x] **Búsqueda tolerante a tildes y mayúsculas:** escribir `hector` encuentra a **Héctor**, `munoz` a **Muñoz** y `gonzalez` a **González**, tanto en los selectores de trabajador como en el buscador de todas las tablas.
- [x] Aplica a los selectores de **Turnos, Asistencias, Contratos, Vacaciones, Licencias Médicas, Finiquitos y Liquidaciones** (incluido el botón *"Generar Liquidación Mensual"*).
- [x] **Búsqueda de RUT con o sin formato:** `19486694`, `19.486.694-1` y `19486694-1` encuentran al mismo trabajador.
- [x] Implementado con `App\Support\Buscador`, que normaliza el término buscado y los datos en PHP y en SQL (compatible con SQLite y PostgreSQL).

### ✅ Etapa 12: Dashboard operativo, notificaciones y respaldos
- [x] Dashboard con tarjetas de trabajadores, contratos por vencer, licencias activas, finiquitos pendientes, vacaciones y riesgo DT.
- [x] Calendario de turnos en el dashboard, con persona, fecha y horario; incluye turnos nocturnos que cruzan el límite del período mostrado.
- [x] Gráfico de gastos vs. ingresos de los últimos 12 meses, actividad reciente y próximos turnos.
- [x] Cálculo eficiente del saldo de vacaciones, sin consultas N+1 en listados y widgets.
- [x] Notificaciones diarias por correo y en base de datos: contratos por vencer (30/15/7/3/1 días), vacaciones acumuladas y licencias médicas por vencer o vencidas.
- [x] Reportes PDF semanales y mensuales de notificaciones, con envío opcional a administradores.
- [x] Respaldo automático a Google Drive de la base de datos, `storage/` y un `.env` sanitizado. En SQLite se copia con `VACUUM INTO` (incluye las transacciones del WAL); en PostgreSQL se usa `pg_dump` en formato custom, restaurable con `pg_restore`. Requiere credenciales y carpeta de Drive; si no están configuradas, la tarea programada se omite. En PostgreSQL el servidor necesita el cliente `pg_dump` o la variable `PG_DUMP_PATH`.
- [x] Scheduler con tareas diarias, semanales y mensuales; comandos de mantenimiento `log:clear` y `db:optimize`. El instalador de servidor configura el cron de Laravel, Docker lo ejecuta en el contenedor y en local se usa `php artisan schedule:work`.
- [x] Pruebas de dashboard, notificaciones, reportes, respaldo simulado, respaldo/restauración de PostgreSQL y comandos programados.

---

## 💻 Puesta en Marcha Rápida

### Instalación en Windows (recomendada)

ERP ELEAM se instala como una aplicación de escritorio para **un PC con
Windows 10/11 x64**: incluye su propio runtime PHP, no requiere instalar PHP,
Composer ni Node, y guarda los datos fuera de la carpeta del programa. Desde
2026-11-04 existe el instalador **`ERP-ELEAM-Setup-0.2.0.exe`**, compilado con
Inno Setup y probado en el PC de desarrollo.

1. Ejecuta `ERP-ELEAM-Setup-0.2.0.exe` (generado en `dist\`; ver
   [instalación en Windows](docs/INSTALACION_WINDOWS.md) para construirlo y
   usarlo).
2. En el primer inicio se crean la base SQLite, las migraciones y el
   administrador con una contraseña aleatoria que se muestra una sola vez.
3. El panel queda disponible en `http://127.0.0.1:<puerto>/admin`; la bandeja
   del sistema permite abrir, respaldar, actualizar y detener el servidor.

Antes de distribuirlo a otros equipos, falta probarlo en un **PC Windows
limpio** y firmar el ejecutable. Es una instalación para un solo PC; no la
expongas a la red ni a internet.

### Paquete portable para Windows (preview)

También existe un paquete portable de preview que incluye PHP, las dependencias y SQLite; en el
PC de uso no necesitas instalar PHP, Composer ni Node.js. Para construirlo desde
la carpeta del proyecto en el PC de desarrollo (con PHP 8.2+, Composer y Node.js
instalados), ejecuta:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File windows\Preparar-ERP-Portatil.ps1
```

El archivo se genera en `dist\ERP-ELEAM-portable-preview.zip`. Copia el ZIP al
PC de destino, extráelo en una carpeta donde tu usuario pueda escribir y abre
`windows\Iniciar-ERP.bat`. En el primer inicio se crea la base, se aplican las
migraciones y se solicita la información del administrador; la contraseña
generada se muestra una sola vez. El panel queda en
`http://127.0.0.1:8000/admin`; usa `windows\Detener-ERP.bat` para cerrar el
servidor.

Esta versión es solo para ese PC y no debe exponerse a la red ni a internet.
El ZIP es un artefacto local ignorado por Git; las instrucciones y scripts sí
forman parte del repositorio. Antes de distribuirlo, pruébalo en otro PC Windows
limpio. Consulta la [guía de instalación portable](docs/INSTALACION_WINDOWS_PORTATIL.md)
para los límites, copias de seguridad y demás pasos.

### Servidor local para desarrollo y pruebas

El siguiente modo requiere PHP y las dependencias del proyecto ya instaladas.
Al enlazar con `0.0.0.0`, otros dispositivos de la misma red pueden conectarse;
úsalo solo en una red de confianza y no lo expongas directamente a internet.

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

En Windows también puedes abrirlo como aplicación con doble clic en
`windows\Iniciar-ERP.bat`: levanta el servidor, espera a que responda y abre
Edge en modo app con un perfil dedicado. Para detenerlo, usa
`windows\Detener-ERP.bat`.

### 2. Ingresar al panel administrativo
- **Desde tu PC:** 👉 **[http://localhost:8000/admin](http://localhost:8000/admin)**
- **Desde tu teléfono móvil:** 👉 **`http://192.168.1.122:8000/admin`**

### 3. Ejecutar las tareas automáticas (opcional en local)
El scheduler envía notificaciones, genera reportes y ejecuta mantenciones. En una terminal aparte:
```bash
php artisan schedule:work
```
En producción, el instalador de servidor configura el cron de Laravel y Docker
incluye el scheduler en el contenedor; si instalas de otra forma, agrégalo
manualmente. El respaldo a Google Drive se ejecuta si existen
`GOOGLE_DRIVE_CREDENTIALS_PATH` y `GOOGLE_DRIVE_BACKUP_FOLDER_ID`. En
PostgreSQL requiere `pg_dump` instalado o `PG_DUMP_PATH` configurado.

### 🐳 Modo profesional con Docker + PostgreSQL

Para instalar el sistema con base de datos PostgreSQL, respaldos fáciles y acceso
estable desde varios dispositivos a la vez:

```bash
copy .env.production.example .env.production
docker compose --env-file .env.production up -d --build
docker compose --env-file .env.production exec app php artisan eleam:migrate-sqlite
```

### 🌐 Publicar como App Web (sin Docker — recomendado)

Para tener el sistema en internet con tu propio dominio (ej: `erp.tu-eleam.cl`),
accesible desde cualquier PC o teléfono sin depender de una PC encendida:

```bash
# En un servidor Ubuntu limpio (VPS), un solo comando:
sudo bash deploy/instalar-servidor.sh erp.tu-eleam.cl \
     https://github.com/chicohector953/Erp-eleam.git tu-correo@dominio.cl
```

📖 **Guías completas paso a paso:**
- 🌐 **[docs/DESPLIEGUE_SERVIDOR.md](docs/DESPLIEGUE_SERVIDOR.md)** — App web propia (VPS, sin Docker, recomendado)
- 🐳 **[docs/DESPLIEGUE_DOCKER.md](docs/DESPLIEGUE_DOCKER.md)** — Docker + PostgreSQL

**Acceso local:**

El proyecto no incluye contraseñas fijas. En local, el seeder crea las cuentas
demo con claves aleatorias y las muestra una sola vez en la consola; fuera de
local no crea usuarios demo. Para crear o restablecer tu administrador:

```bash
php artisan eleam:admin-crear admin@eleam.cl
```

El comando genera una contraseña aleatoria, la muestra una vez y asigna el rol
**Administrador**. Guárdala en un gestor de contraseñas y no la publiques. Sigue
la [guía de prueba local](docs/PRUEBA_LOCAL.md) para el resto de la preparación.

### Configuración regional
La configuración inicial usa español de Chile para la interfaz (`APP_LOCALE=es`), español como idioma de respaldo (`APP_FALLBACK_LOCALE=es`) y español de España para los datos de prueba (`APP_FAKER_LOCALE=es_ES`). Al crear la configuración local, copia `.env.example` y genera una clave propia con `php artisan key:generate`.

---

## 🧪 Pruebas Automatizadas (Tests)

El sistema incluye una completa suite de pruebas automatizadas:
```bash
php artisan test
```

Para probar módulos puntuales:
```bash
# Validaciones de RUT y Trabajadores
php artisan test --filter=TrabajadorTest

# Lógica y prevención de cruces de Turnos
php artisan test --filter=TurnoTest

# Cálculo de Liquidaciones según normativa chilena
php artisan test --filter=RemuneracionServiceTest

# Cálculo del saldo legal y solicitudes de vacaciones
php artisan test --filter=VacacionTest

# Permisos y acceso al panel por rol
php artisan test --filter=AutorizacionTest

# Interfaz y validaciones en español
php artisan test --filter=SpanishLocaleTest

# Cálculo de totales de finanzas (servicio FinanzasService)
php artisan test --filter=FinanzasServiceTest

# Cálculo del subsidio de Licencias Médicas (75% común / 100% maternal y laboral)
php artisan test --filter=LicenciaMedicaTest

# Cálculo de Finiquitos (indemnizaciones, topes legales y PDF)
php artisan test --filter=FiniquitoTest

# Exportación del Libro de Remuneraciones DT (CSV y anti fórmulas)
php artisan test --filter=LibroRemuneracionesTest

# AFP por trabajador, Isapre, SIS y contrato vigente
php artisan test --filter=RemuneracionPrevisionalTest

# Actualización y verificación de parámetros legales
php artisan test --filter=ParametroLegalServiceTest

# Permisos de configuración y acceso a PDF por rol
php artisan test --filter=SeguridadTest

# Búsqueda tolerante a tildes (selectores de trabajador y tablas)
php artisan test --filter=BusquedaSinAcentosTest

# Dashboard, widgets y consultas del panel
php artisan test --filter=DashboardWidgetsTest

# Notificaciones diarias y reportes PDF
php artisan test --filter=NotificacionesDiariasTest
php artisan test --filter=ComandosMantenimientoTest
```

La suite completa se ejecuta con `php artisan test` y también corre en GitHub Actions en cada push o pull request, con dos jobs: **PHP 8.2 + SQLite** y **PHP 8.3 + PostgreSQL 17**. El resultado vigente y la fecha de verificación se registran en [HOJA_DE_RUTA.md](docs/HOJA_DE_RUTA.md). La versión publicada está etiquetada como **`v0.2.0`** ([notas de lanzamiento](docs/RELEASE_NOTES_0.2.0.md)). **Reverificado el 2026-11-04 y repetido el 2026-11-17: 128 pruebas aprobadas, 1 omitida y 487 aserciones en SQLite; 129 pruebas y 493 aserciones en PostgreSQL 18.3 nativo en Windows** (detalle en [validación técnica](docs/VALIDACION_TECNICA_2026-11-04.md)).

Para probar el motor de producción, con PostgreSQL disponible:

```powershell
php artisan migrate:fresh --force
vendor/bin/phpunit -c phpunit.pgsql.xml
```

`phpunit.pgsql.xml` usa `eleam_test` en `127.0.0.1:5432`; puedes cambiar host, puerto, base y credenciales con `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`.

Si todavía no configuraste el entorno local, crea `.env` desde `.env.example`
antes de ejecutar los tests. PHPUnit usa una clave de cifrado fija exclusiva
para pruebas; no la reutilices en desarrollo ni producción.

---

## 📖 Documentación para el Usuario
Para conocer a fondo el flujo de trabajo y uso diario del sistema, consulta la **[Guía de Uso del Usuario](GUIA_DE_USO.md)**.

## 🧭 Contexto y entrega
- [Notas de lanzamiento v0.2.0](docs/RELEASE_NOTES_0.2.0.md) — cambios, validación, hashes de artefactos y límites conocidos.
- [Contexto del proyecto](docs/CONTEXTO_DEL_PROYECTO.md) — arquitectura, módulos, límites de uso y cómo ejecutar pruebas.
- [Hoja de ruta y preparación para entrega](docs/HOJA_DE_RUTA.md) — estado, prioridades de cierre y criterios para demo, piloto o producción.
- [Instalación en Windows](docs/INSTALACION_WINDOWS.md) — instalador de escritorio, uso diario, respaldos, actualización y desinstalación.
- [Validación técnica 2026-11-04](docs/VALIDACION_TECNICA_2026-11-04.md) — pruebas, PostgreSQL de ensayo, respaldo/restauración, instalador y pendientes.
- [Instalación portable en Windows](docs/INSTALACION_WINDOWS_PORTATIL.md) — preparar, instalar y usar el paquete local.
- [Prueba local en Windows](docs/PRUEBA_LOCAL.md) — preparación, acceso al navegador y cuenta local segura.
- [Handoff para continuar con otra IA](docs/CONTINUAR_CON_IA.md) — cambios pendientes, pruebas, entorno y riesgos que debe conocer quien retome.

Para cargar un conjunto sintético de trabajador, contrato, turnos, asistencia,
vacaciones, licencia y finanzas en la base local, sigue la sección de escenario
ficticio de la [guía de prueba local](docs/PRUEBA_LOCAL.md). No representa datos
reales de personas ni valores legales certificados.
