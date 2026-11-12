# Instalación del Sprint 5 · Asistente virtual de WhatsApp (cierre)

> **Versión de cierre (semana 10).** Si ya copiaste el paquete anterior del Sprint 5, vuelve a copiar este encima y ejecuta
> `php artisan migrate`: solo agrega lo necesario para pasar de la consola a la aplicación de WhatsApp.
>
> | Nuevo en esta versión | Para qué |
> |---|---|
> | `php artisan whatsapp:diagnostico` | Revisa en un solo paso el `.env`, el token y el número en Meta, la suscripción de la app, el webhook a través del túnel (`--url`), la firma, las tablas y Gemini. |
> | Migración `wa_message_id` | Cada mensaje de Meta se atiende una sola vez aunque se reinicie el servidor (antes dependía de la caché). |
> | Límite de 120 solicitudes por minuto | Protección del webhook (lo que dice la Tabla 44 del informe). |
> | Panel **Asistente** | Muestra el comando de diagnóstico y avisa cuando la dirección del webhook es la local. |
> | `herramientas/iniciar-tunel.bat` | Abre el túnel de Cloudflare con el encabezado correcto para `sigedi.test`. |
> | `docs/CONECTAR_WHATSAPP_REAL.md` | Guía paso a paso para probar desde el celular. **Empieza por aquí.** |
> | Pruebas nuevas | `DiagnosticoWhatsAppTest` (7) y 1 caso más en `WhatsAppWebhookTest`. |

Paquete único del Sprint 5 (semanas 9 y 10), preparado para copiarse **encima del Sprint 4**:

| Semana | Historia | Qué incluye |
|---|---|---|
| 9 | **HU24** | Código interno automático **DIS-NNNN** en cada dispositivo (formulario, importación, búsqueda, incidencias, ficha, bitácora). El código patrimonial y la serie pasan a ser opcionales. |
| 9 | **HU17** | Webhook de WhatsApp Cloud API (verificación, firma `X-Hub-Signature-256`, envío de respuestas). |
| 9 | **HU19** | Solo responde a números registrados de usuarios activos. |
| 10 | **HU18** | Consultas en lenguaje natural (equipo, incidencia, «mis incidencias») con reglas locales + Gemini API. |
| 10 | **HU20** | Reporte de incidencias por WhatsApp con confirmación y número de ticket. |
| 10 | — | Panel **Asistente** (administrador) y comandos `whatsapp:simular` y `whatsapp:probar`. |
| adelanto | **HU08** | Botón **Exportar PDF** en Dispositivos (inventario imprimible, A4 horizontal), ya adaptado al código interno. |

> Si ya aplicaste el código de la semana 9 a mano, no pasa nada: este paquete trae esos mismos archivos (con ajustes) y la migración
> de HU24 conserva su nombre, así que **no se ejecuta dos veces**. Tampoco se duplica la ruta del webhook si ya la agregaste en `bootstrap/app.php`.

## Archivos que se REEMPLAZAN (versión del Sprint 4 → Sprint 5)

Si personalizaste alguno de estos archivos fuera de los sprints, guarda una copia antes de copiar el paquete:

`Dispositivo`, `DispositivoObserver`, `DispositivoRequest`, `DispositivoController`, `MantenimientoController`, `IncidenciaController`,
`ImportacionDispositivoController`, `ImportadorDispositivos`, `Bitacora`, `Incidencia`, `AppServiceProvider`, `routes/web.php`,
las vistas de `dispositivos/`, `incidencias/`, `bitacora/_linea` y `layouts/app`, y las pruebas `DispositivoTest`,
`ImportacionDispositivosTest` y `FichaDispositivoTest` (se ajustaron al código interno).
Todo lo demás son archivos nuevos.

## Pasos

0. **Copia de seguridad de la base de datos** (Laragon → *Base de datos* → Exportar, o `mysqldump`). La migración de HU24 modifica la tabla `dispositivos`.
1. Descomprime `sigedi-sprint5.zip` en una carpeta.
2. En la terminal de Laragon, dentro de `C:\laragon\www\sigedi`, instala la librería del PDF (HU08; necesita internet):
   ```
   composer require dompdf/dompdf
   ```
3. Copia el código encima del proyecto (cambia la ruta por la de tu carpeta; es una sola línea):
   ```
   xcopy "RUTA\DE\LA\CARPETA\sigedi-sprint5" "C:\laragon\www\sigedi" /E /Y /I
   ```
4. Migra y limpia la caché:
   ```
   php artisan migrate
   php artisan optimize:clear
   ```
   La migración asigna **DIS-0001, DIS-0002…** a los dispositivos que ya existen, en el orden en que se registraron.
5. Revisa el archivo `.env` (las claves se obtienen como indica `docs/CONFIGURAR_META_WHATSAPP.md`):
   ```
   WHATSAPP_TOKEN=...
   WHATSAPP_PHONE_NUMBER_ID=...
   WHATSAPP_VERIFY_TOKEN=...        (el texto que elegiste al configurar el webhook en Meta)
   WHATSAPP_APP_SECRET=...          (clave secreta de la app: valida la firma de Meta)
   GEMINI_API_KEY=...               (opcional: sin ella el asistente usa solo las reglas locales)
   GEMINI_MODEL=gemini-flash-latest (o el modelo que prefieras; el informe usa este alias)
   ```
   Después de editar el `.env` ejecuta `php artisan config:clear`.
6. Ejecuta las pruebas:
   ```
   php artisan test
   ```
   Deben pasar todas. Las pruebas del asistente simulan a Meta y a Gemini: no gastan cuota ni necesitan internet.
7. Para que Meta llegue a tu equipo, publica el sitio con tu túnel (Cloudflare Tunnel) y registra en Meta la dirección que muestra el
   panel **Asistente** (termina en `/webhook/whatsapp`) con tu `WHATSAPP_VERIFY_TOKEN`.

## Qué probar en `http://sigedi.test`

| Paso | Entra como | Qué hacer |
|---|---|---|
| 1 | `admin@ina54.edu.pe` | **Dispositivos**: la primera columna muestra el código **DIS-NNNN**; hay otra columna «Cód. patrimonial». Los 45 equipos tienen código. |
| 2 | `admin@ina54.edu.pe` | **Nuevo dispositivo**: «Código interno: Se asigna al guardar». Déjalo sin código patrimonial y guarda: el mensaje dice «Dispositivo registrado con el código DIS-00NN». |
| 3 | `admin@ina54.edu.pe` | Busca `dis 12` o `DIS-0012` en el listado: encuentra el equipo. |
| 4 | `admin@ina54.edu.pe` | **Importar desde Excel** con una fila sin código patrimonial y otra con la serie repetida: la primera recibe su código (tabla «Códigos asignados») y la segunda se informa como error. |
| 5 | `admin@ina54.edu.pe` | **Dispositivos → Exportar PDF** (con y sin filtros). Se descarga `inventario-dispositivos-AAAAMMDD-HHMM.pdf`. |
| 6 | `tecnico@ina54.edu.pe` | **Dispositivos**: no aparece Exportar PDF; abrir `/exportar-dispositivos/pdf` da error 403. |
| 7 | `admin@ina54.edu.pe` | Menú **Asistente**: credenciales configuradas, dirección del webhook, 6 indicadores y últimos mensajes. |
| 8 | — | Sin Meta: `php artisan whatsapp:simular 9XXXXXXXX "estado de DIS-0001"` (usa el número de WhatsApp de un usuario registrado). |
| 9 | — | Con Meta: desde un número registrado escribe `hola`, `estado de DIS-0046`, `mis incidencias`, `INC-2026-001`. |
| 10 | — | Reporte: `la impresora DIS-0012 no imprime` → el asistente muestra el equipo y pide confirmación → responde `SÍ` → entrega el ticket `INC-AAAA-NNN`. La incidencia aparece en **Incidencias** con canal WhatsApp y en la **Bitácora**. |
| 11 | — | Desde un número NO registrado: responde «Acceso restringido» y no entrega datos. |

Para verificar el envío real por Meta: `php artisan whatsapp:probar 51987654321` (número agregado como destinatario de prueba).
Para revisar toda la conexión: `php artisan whatsapp:diagnostico --url=https://XXXX.trycloudflare.com/webhook/whatsapp` (detalle en `docs/CONECTAR_WHATSAPP_REAL.md`).

## Cómo funciona el asistente (para la sustentación)

1. **Interprete** aplica reglas locales (códigos `INC-AAAA-NNN`, `DIS-NNNN` —también «dis 46»— o patrimonial, y palabras clave).
2. Si las reglas no bastan, consulta a **Gemini** (temperatura 0, salida JSON con esquema, 1000 caracteres máximo, 6 segundos, sin nombre ni teléfono del usuario).
3. Todo código que proponga una u otra fuente **se valida contra la base de datos**. La respuesta se arma solo con datos de MySQL: la IA no puede inventar estados ni equipos.
4. El reporte es una conversación guiada (`whatsapp_conversaciones`) que vence a los 30 minutos y siempre pide confirmación antes de registrar.

## Si algo falla

| Síntoma | Causa y solución |
|---|---|
| `Class "Dompdf\Dompdf" not found` | Falta el paso 2: `composer require dompdf/dompdf`. |
| `Table 'whatsapp_mensajes' doesn't exist` | Falta `php artisan migrate`. |
| Meta no verifica el webhook | Revisa `WHATSAPP_VERIFY_TOKEN`, ejecuta `php artisan config:clear` y confirma que el túnel está activo. El panel Asistente muestra la dirección exacta. |
| Meta entrega el mensaje pero el asistente no responde (403 en el log) | `WHATSAPP_APP_SECRET` vacío o incorrecto: la firma no coincide. |
| El asistente responde «Acceso restringido» a un usuario válido | El campo **WhatsApp** del usuario está vacío, está desactivado, o el número no coincide en sus 9 últimos dígitos. |
| «Errores de envío» en el panel | Token vencido, número no agregado como destinatario de prueba o ventana de 24 horas cerrada. El detalle está en `storage/logs/laravel.log`. |
| Gemini no se usa («Interpretados con Gemini» en 0) | `GEMINI_API_KEY` vacío o sin cuota. No es un error: el asistente sigue con las reglas. |
| El escudo no aparece en el PDF | Activa la extensión **gd** de PHP (Laragon → PHP → Extensiones) y reinicia Apache. |

## Capturas para el informe

Semana 10 (numeración del documento `Informe_Sprint5_semana10.docx`): chat con las consultas (Figura 60), chat del reporte con el ticket (Figura 62),
incidencia por WhatsApp en el sistema web y en la bitácora (Figura 63), panel **Asistente** (Figura 64), `whatsapp:diagnostico` y webhook verificado en Meta
(Figura 65), `php artisan test` (Figura 66) y foto del Daily Scrum (Figura 67). El botón y el PDF del inventario (HU08) se reservan para el Sprint 6.
