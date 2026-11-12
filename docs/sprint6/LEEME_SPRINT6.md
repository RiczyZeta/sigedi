# SIGEDI · Sprint 6 — Guía de integración con la terminal de Laragon

**Proyecto:** Sistema web con asistente virtual de IA en WhatsApp para la gestión de dispositivos e incidencias en la I.E. INA 54 – Tambogrande, 2026 (SIGEDI)
**Plan de prácticas:** actividad 20 — *Sprint 6: Dashboard de indicadores, reportes e integración final web–WhatsApp* (semanas 11 y 12)
**Base:** Laravel 12 · PHP 8.3 · MySQL 8.4 · Bootstrap 5 · PhpSpreadsheet 5 · WhatsApp Cloud API (Sprints 1 a 5 terminados)

---

## 1. Qué incluye el paquete

| Historia | SP | Qué se implementó | Dónde se ve |
|---|---|---|---|
| **HU23** Panel de indicadores | 5 | Dispositivos por estado, incidencias por estado, categoría y prioridad, tiempo promedio de atención (registro → cierre), tendencia mensual, equipos con más fallas, carga por técnico e indicadores OE2, OE3, OE5 y OE6. Filtro por periodo y PDF para la Dirección. | `/indicadores` |
| **HU08** Exportar inventario PDF y Excel | 3 | Inventario con encabezado institucional que **respeta los filtros** (búsqueda, «dis 46», tipo, ubicación, estado). Además: reporte de incidencias (PDF/Excel) y **ficha del dispositivo imprimible** (pedido del Product Owner en la Sprint Review del Sprint 4). | `/reportes` |
| **HU21** Preguntas frecuentes | 5 | Base de conocimiento administrada en el sistema (CRUD), 13 preguntas iniciales de soporte, motor de coincidencias sin IA externa (no inventa respuestas, RNF08), prueba en línea y página **Ayuda** para todos los roles. | `/preguntas-frecuentes`, `/ayuda` |
| **HU22** Aviso por WhatsApp al cambiar el estado | 5 | Cada cambio de estado de una incidencia genera un aviso al número del solicitante. Sin costo: mensaje libre; si pasaron más de 24 h (error 131047) queda pendiente y se entrega cuando el usuario vuelve a escribir. Registro de envíos, errores y reintentos. | `/whatsapp/canal` |
| Integración final web–WhatsApp | — | Diagnóstico de Meta (*health_status*), pausa automática ante el error **131031**, reintentos con espera creciente y **simulador del asistente** en la web para demostrar el flujo aunque Meta bloquee el número. | `/whatsapp/canal` |
| RNF05 Respaldo diario | — | `php artisan sigedi:respaldo` con mysqldump de Laragon (o PHP si no está), compresión y rotación. | `storage/app/respaldos` |

Story points del Sprint 6: **18** (109 − 91 terminados al cierre del Sprint 5; HU19 se adelantó al Sprint 5).

**Permisos:** administrador y técnico → indicadores, reportes y preguntas frecuentes · solo administrador → canal WhatsApp y eliminar preguntas · usuario solicitante → solo **Ayuda** (error 403 en lo demás).

**No se modifica ningún archivo de los Sprints 1 a 5**, salvo dos inserciones que hace el instalador con copia de seguridad: una línea en `bootstrap/providers.php` y el menú en `resources/views/layouts/app.blade.php`.

---

## 2. Antes de empezar

Abre la **terminal de Laragon** (botón *Terminal*, Cmder) y crea una rama para el Sprint 6:

```bat
cd C:\laragon\www\sigedi
git status
git checkout -b sprint-6
```

> Si `git status` muestra cambios sin guardar, haz primero un commit del Sprint 5.

## 3. Copiar el paquete al proyecto

Descarga `SIGEDI_Sprint6.zip` (por ejemplo, en *Descargas*) y extráelo **sobre la carpeta del proyecto** (las carpetas `app`, `config`, `resources`… se combinan con las tuyas; todos los archivos son nuevos):

```bat
powershell -NoProfile -Command "Expand-Archive -Path '%USERPROFILE%\Downloads\SIGEDI_Sprint6.zip' -DestinationPath . -Force"
git status
```

`git status` debe mostrar solo archivos nuevos (*untracked*).

## 4. Instalar dompdf (PDF)

PhpSpreadsheet ya está instalado desde el Sprint 2. Para los PDF:

```bat
composer require barryvdh/laravel-dompdf
```

> Sin dompdf el sistema funciona igual: el botón PDF abre una versión imprimible (Ctrl + P › Guardar como PDF).

## 5. Ejecutar el instalador

```bat
composer dump-autoload
php artisan sigedi:instalar-sprint6
```

El instalador (se puede ejecutar varias veces sin duplicar nada):

1. Verifica las tablas y columnas de los Sprints 1 a 5 (`dispositivos.codigo`, `bitacoras.fecha`, etc.).
2. Registra `App\Providers\Sprint6ServiceProvider` en `bootstrap/providers.php` (carga las rutas del Sprint 6 sin tocar `routes/web.php`).
3. Detecta tu layout y su sección (`@yield('content')`), el escudo para los reportes y el `mysqldump` de Laragon, y lo escribe en el `.env`.
4. Reutiliza las credenciales de WhatsApp del Sprint 5: escribe `SIGEDI_WA_TOKEN="${WHATSAPP_...}"` apuntando a tus variables (no copia el token).
5. Agrega el menú **Reportes** a tu barra de navegación (pide confirmación y guarda una copia en `storage/app/sprint6`).
6. Ejecuta `php artisan migrate` (tablas `preguntas_frecuentes` y `whatsapp_notificaciones`) y carga las 13 preguntas iniciales.

Opciones: `--yes` (sin preguntas), `--sin-menu`, `--sin-migrar`.

Abre `http://sigedi.test/indicadores` con el administrador.

## 6. Conectar la base de conocimiento al asistente (HU21) — único cambio manual

En el servicio `AsistenteWhatsApp` del Sprint 5 (el instalador te muestra la ruta y las líneas sugeridas), **antes de responder con el mensaje por defecto** (intención desconocida / menú de ayuda), agrega:

```php
// HU21 · Sprint 6: preguntas frecuentes desde la base de conocimiento (RNF08)
$respuestaFaq = app(\App\Services\Sprint6\BaseConocimiento::class)->responder($texto);
if ($respuestaFaq !== null) {
    return $respuestaFaq; // o envíala con WhatsAppCliente, según cómo responda tu servicio
}
```

- `$texto` es el mensaje que escribió el usuario (usa el nombre de tu variable).
- Los mensajes con un código **DIS-** o **INC-** devuelven `null`, así que tus consultas y reportes del Sprint 5 siguen igual.
- `faq` lista las preguntas y `faq 3` responde la n.° 3. Agrega en tu menú de bienvenida: `• Preguntas frecuentes: «faq»`.
- Si usas Gemini para clasificar la intención, ubica el bloque donde Gemini devuelve «otro» o «desconocida»: la respuesta sale de la base de conocimiento y no del modelo.

Pruébalo con tu simulador: `php artisan whatsapp:simular 910118188 "la impresora no imprime"`.

## 7. Verificar con las pruebas

```bat
php artisan test --filter=Sprint6
php artisan test
```

| Archivo | Casos | Criterio de aceptación |
|---|---|---|
| `PanelIndicadoresTest` | 7 | HU23: estados, categorías y tiempo promedio desde la BD; periodo; 403 al usuario |
| `ExportacionReportesTest` | 7 | HU08: filtros respetados, encabezado institucional, ficha PDF, 403 |
| `PreguntasFrecuentesTest` | 9 | HU21: CRUD validado, respuesta desde la base, sin inventar, `faq N` |
| `NotificacionEstadoWhatsAppTest` | 6 | HU22: aviso al solicitante, 131031, 131047 → pendiente → entrega |
| `CanalWhatsAppTest` | 4 | Integración: diagnóstico BLOCKED/AVAILABLE, solo administrador |
| `Unit/Sprint6/MotorPreguntasTest` | 6 | Motor de coincidencias y clasificación de estados |

Las respuestas de Meta se simulan con `Http::fake()`: las pruebas no envían mensajes reales ni dependen de internet. Si alguna prueba falla por un nombre de campo distinto en tu proyecto, el mensaje de PHPUnit indica la columna; ajústala en `tests/Feature/Sprint6/DatosSigedi.php`.

## 8. Tareas programadas (respaldo y reintentos)

El proveedor programa `sigedi:respaldo` (diario, `SIGEDI_RESPALDO_HORA`, 13:00 por defecto) y `whatsapp:reintentar` (cada 30 min). Para que corran:

- **Durante la práctica:** deja abierta una pestaña de la terminal con `php artisan schedule:work`.
- **En el equipo del Taller:** Programador de tareas de Windows › Crear tarea básica › Diariamente › Iniciar un programa › `docs\sprint6\sigedi_programador.bat`; en *Propiedades › Desencadenadores* marca «Repetir la tarea cada **1 minuto**» (escribe el valor).

Prueba manual: `php artisan sigedi:respaldo`.

## 9. Opcional: botones en tus vistas actuales

| Vista | Línea |
|---|---|
| Listado de dispositivos (junto a «Importar desde Excel») | `@include('sprint6.partials.botones-exportar-inventario')` |
| Ficha del dispositivo (junto a «Editar») | `@include('sprint6.partials.boton-ficha', ['dispositivo' => $dispositivo])` |
| Detalle de la incidencia (debajo de la solución) | `@include('sprint6.partials.notificaciones-incidencia', ['incidencia' => $incidencia])` |
| Panel principal | `@include('sprint6.partials.resumen-panel')` |

---

## 10. El error de la semana 10: 131031 «Business Account has been locked»

**Qué significa (documentación oficial de Meta):** la cuenta de WhatsApp Business fue **restringida o deshabilitada por una infracción de políticas**, o **los datos de la solicitud no coinciden con los de la cuenta**, por ejemplo un **PIN de verificación en dos pasos incorrecto**. No es un error del código de SIGEDI: tus logs ya mostraban que el webhook recibe, interpreta y arma la respuesta; lo que falla es la entrega.

> Para el informe: las causas que anotaste (ráfagas de mensajes de prueba, negocio sin verificar, cuenta nueva) son factores de riesgo razonables, pero la definición oficial es la anterior. Conviene citarla así y agregar el resultado del diagnóstico.

**Qué hace ahora el sistema:** registra cada aviso como *fallido* con el código 131031, **pausa los envíos 30 minutos** para no insistir, reintenta solo con espera creciente y nunca bloquea el cambio de estado en la web. Cuando el diagnóstico responde AVAILABLE, la pausa se libera y `php artisan whatsapp:reintentar --todas` envía lo pendiente.

**Pasos para resolverlo:**

1. Ejecuta `php artisan whatsapp:diagnostico` (o el botón *Ejecutar diagnóstico* en `/whatsapp/canal`). Consulta `health_status` del número y de la cuenta: si una entidad aparece **BLOCKED**, Meta indica el código, la descripción y la solución sugerida.
2. Entra a **Business Support Home** (business.facebook.com › Calidad de la cuenta). Si figura una infracción, pulsa **Solicitar revisión** y explica que es un proyecto académico de la I.E. INA 54 que usa el número de prueba con números registrados. La respuesta suele tardar de 24 a 48 horas.
3. Si no figura ninguna infracción, revisa el **PIN de verificación en dos pasos**: desactívalo en WhatsApp Manager, vuelve a registrar el número y define un PIN nuevo (el PIN de la API debe coincidir).
4. Continúa la **verificación del negocio** en el Centro de seguridad (ya la iniciaste) y evita ráfagas de mensajes de prueba al mismo número.
5. Si el bloqueo persiste, abre un caso en **Meta Direct Support** con el ID de la cuenta (WABA), el número y el código 131031.

**Para la Sprint Review y la validación mientras Meta responde:** usa el **simulador** de `/whatsapp/canal` (ejecuta tu `whatsapp:simular` desde la web) y el probador de `/preguntas-frecuentes`; registra el bloqueo como impedimento del Sprint 6 con su evidencia (captura del diagnóstico).

Otros códigos que el sistema explica en pantalla: 131047 (ventana de 24 h), 131030 (número no agregado a la lista del número de prueba), 190 (token vencido), 130429/131056 (límites de envío).

---

## 11. Variables del `.env` del Sprint 6

| Variable | Valor por defecto | Uso |
|---|---|---|
| `SIGEDI_LAYOUT` / `SIGEDI_SECCION` | `layouts.app` / `content` | Layout que heredan las vistas (lo detecta el instalador) |
| `SIGEDI_LOGO` | — | Escudo en los reportes, ruta dentro de `public/` |
| `SIGEDI_WA_TOKEN`, `SIGEDI_WA_PHONE_NUMBER_ID`, `SIGEDI_WA_WABA_ID`, `SIGEDI_WA_VERSION` | Variables del Sprint 5 | Envío de avisos y diagnóstico |
| `SIGEDI_NOTIFICAR_WHATSAPP` | `true` | Activa o desactiva los avisos de HU22 |
| `SIGEDI_WA_PLANTILLA_ESTADO` | vacío | Opcional (con costo): plantilla aprobada para avisar fuera de las 24 h, con variables {{1}} código y {{2}} estado |
| `SIGEDI_FAQ_UMBRAL` | `0.5` | Exigencia del motor de preguntas frecuentes (0 a 1) |
| `SIGEDI_RESPALDO_HORA`, `SIGEDI_RESPALDO_CONSERVAR`, `SIGEDI_MYSQLDUMP` | `13:00`, `15`, mysqldump | Respaldo diario (RNF05) |

Después de editar el `.env`: `php artisan config:clear`.

## 12. Archivos del paquete

```
app/Console/Commands/Sprint6/    InstalarSprint6, RespaldoBaseDatos, DiagnosticoWhatsApp, ReintentarNotificacionesWhatsApp
app/Http/Controllers/Sprint6/    PanelIndicadores, Reporte, PreguntaFrecuente, CanalWhatsApp
app/Http/Middleware/             PermitirRoles (403 por rol)
app/Http/Requests/Sprint6/       PreguntaFrecuenteRequest
app/Models/                      PreguntaFrecuente, NotificacionWhatsApp
app/Observers/Sprint6/           NotificarCambioEstadoIncidencia (HU22)
app/Providers/                   Sprint6ServiceProvider
app/Services/Sprint6/            Indicadores, ConsultaReportes, ExportadorExcel, BaseConocimiento,
                                 MensajeroWhatsApp, NotificadorWhatsApp, EntregaPendientesWhatsApp, EsquemaSigedi
app/Support/Sprint6/             Catalogo, MotorPreguntas, RolSigedi, Formato, Periodo, ErroresWhatsApp, GeneradorPdf, ResultadoEnvio
config/sigedi.php
database/migrations/             2026_11_11_090000_create_preguntas_frecuentes_table, 2026_11_11_090100_create_whatsapp_notificaciones_table
database/seeders/                PreguntasFrecuentesSeeder
public/vendor/sigedi-sprint6/    chart.umd.min.js (Chart.js 4.4.9, MIT, sin CDN)
resources/views/sprint6/         indicadores, reportes (+ pdf), faq, whatsapp, partials, layouts
routes/sprint6.php
tests/Feature/Sprint6/, tests/Unit/Sprint6/
docs/sprint6/                    esta guía y sigedi_programador.bat
```

## 13. Guardar el avance

```bat
php artisan test
git add .
git commit -m "Sprint 6: indicadores (HU23), reportes PDF/Excel (HU08), preguntas frecuentes (HU21), avisos WhatsApp (HU22) e integración web-WhatsApp"
git push -u origin sprint-6
```

Luego integra la rama en `main` cuando el Product Owner acepte el incremento en la Sprint Review.

**Si necesitas deshacer:** `git checkout main` (la rama `sprint-6` conserva todo). La copia del layout original está en `storage/app/sprint6/`.
