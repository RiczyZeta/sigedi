# De la consola de Laragon a la aplicación de WhatsApp

Si `php artisan whatsapp:simular` ya te responde bien, el asistente funciona. Lo que falta no es programar: es que **Meta pueda
llegar a tu Laragon** y que **tu celular esté autorizado** para recibir las respuestas del número de prueba. Esta guía lo deja
listo en unos 30 minutos.

```
Tu celular ──► WhatsApp (Meta) ──► túnel https ──► Laragon (sigedi.test) ──► /webhook/whatsapp
     ▲                                                                         │
     └──────────────── respuesta por la Graph API (token permanente) ◄─────────┘
```

---

## Antes de empezar (5 min)

- [ ] El paquete del Sprint 5 está copiado y migrado: `php artisan migrate` (esta versión agrega la columna `wa_message_id`).
- [ ] `php artisan test` pasa sin fallos.
- [ ] En **Usuarios**, tu usuario (y el del Jefe de Talleres) tiene el campo **WhatsApp** con el número de 9 dígitos, por ejemplo `987654321`.

## Paso 1. Autoriza los celulares en Meta

developers.facebook.com → tu app **SIGEDI INA 54** → **WhatsApp → Configuración de la API** (API Setup).

1. En **«Para»** (*To*) → **Administrar lista de números de teléfono** → agrega tu número con `+51` y confirma el código que llega por WhatsApp.
2. Repite con el número del Jefe de Talleres y con un **tercer número que NO esté en SIGEDI** (sirve para mostrar el «Acceso restringido»).
   El número de prueba solo responde a números de esta lista (máximo 5).
3. Copia en un bloc de notas el **Phone number ID** y el **WhatsApp Business Account ID** de esta misma página.

## Paso 2. Revisa el `.env`

```env
WHATSAPP_TOKEN=EAAG...            # token permanente del usuario del sistema (no el temporal de 24 h)
WHATSAPP_PHONE_NUMBER_ID=1234...  # del paso 1
WHATSAPP_BUSINESS_ACCOUNT_ID=1041...
WHATSAPP_VERIFY_TOKEN=sigedi_ina54_2026   # lo inventas tú; el mismo irá en Meta
WHATSAPP_APP_SECRET=abcd...       # Configuración de la app → Básica → Clave secreta
WHATSAPP_API_VERSION=v23.0
GEMINI_API_KEY=...                # opcional
GEMINI_MODEL=gemini-flash-latest
```

Después de guardar: `php artisan config:clear`.

## Paso 3. Abre la ventana de 24 horas y prueba el envío

Meta solo deja enviar **texto libre** a quien te escribió en las últimas 24 horas.

1. Desde tu celular, escribe `hola` al **número de prueba** (aparece en «De» / *From* en la página de Configuración de la API).
   Todavía no responderá nada: el webhook no está registrado. Es normal.
2. En la terminal de Laragon:
   ```
   php artisan whatsapp:probar 51987654321
   ```
   (tu número con 51 delante, sin `+` ni espacios). Debe llegarte «Prueba del asistente de SIGEDI ✅».

Si falla, el motivo exacto está en `storage/logs/laravel.log` (tabla de problemas al final).

## Paso 4. Publica Laragon con el túnel

1. Instala cloudflared (una sola vez), en una terminal de Windows:
   ```
   winget install --id Cloudflare.cloudflared
   ```
2. Con Laragon encendido, abre `herramientas\iniciar-tunel.bat` (doble clic). Ejecuta:
   ```
   cloudflared tunnel --url http://localhost:80 --http-host-header sigedi.test
   ```
3. Copia la dirección `https://XXXX.trycloudflare.com` que aparece en el recuadro.
4. Ábrela en el navegador: debe aparecer el login de SIGEDI. Si ves la página de Laragon, falta `--http-host-header sigedi.test`.

**No cierres esa ventana** mientras pruebas. Si la cierras, la dirección cambia y hay que actualizarla en Meta (impedimento IMP07).

## Paso 5. Diagnóstico completo (1 comando)

En otra terminal de Laragon:

```
php artisan whatsapp:diagnostico --url=https://XXXX.trycloudflare.com/webhook/whatsapp
```

Revisa el `.env`, el token y el número en Meta, la suscripción de la app, la verificación del webhook **a través del túnel**, que
la firma se exija, las tablas y los usuarios con WhatsApp. Todo debe salir en **OK** (los **AVISO** no impiden continuar).

- Si dice «App suscrita a la WABA: no», ejecuta lo mismo agregando `--suscribir`.
- Con `--gemini` hace una consulta real de prueba a Gemini.

Captura esta pantalla: es una buena evidencia para el informe (Figura 65).

## Paso 6. Registra el webhook en Meta

developers.facebook.com → tu app → **WhatsApp → Configuración** (*Configuration*) → **Webhook** → **Editar**:

| Campo | Valor |
|---|---|
| URL de devolución de llamada | `https://XXXX.trycloudflare.com/webhook/whatsapp` |
| Token de verificación | el mismo `WHATSAPP_VERIFY_TOKEN` del `.env` |

Pulsa **Verificar y guardar**. Luego, en **Campos del webhook**, busca **messages** → **Suscribirse**.

## Paso 7. Prueba desde el celular (guion de la Sprint Review)

Desde tu número registrado, escribe al número de prueba:

| Mensaje | Qué debe pasar |
|---|---|
| `hola` | Saludo con tu nombre y ejemplos de uso |
| `estado de DIS-0012` | Equipo, ubicación, estado e incidencias abiertas |
| `cómo está la impresora dis 12` | Lo mismo, escrito de forma libre (aquí actúa Gemini) |
| `mis incidencias` | Tus incidencias abiertas |
| `INC-2026-001` | Detalle de la incidencia |
| `la impresora DIS-0012 no imprime` | Resumen del reporte y pide confirmación |
| `SÍ` | Ticket `INC-AAAA-NNN` registrado |
| (desde el tercer número) `hola` | «Acceso restringido» |

Luego entra a `http://sigedi.test` como administrador:

- **Asistente**: los mensajes aparecen con estado **enviado** y los indicadores suben.
- **Incidencias**: el ticket nuevo tiene canal **WhatsApp**.
- **Bitácora**: la creación figura con tu usuario.

Capturas sugeridas: chat de consultas (Figura 60), chat del reporte con el ticket (Figura 62), incidencia en el sistema web y en la
bitácora (Figura 63), panel Asistente (Figura 64).

## Cada día que vuelvas a probar

1. Enciende Laragon.
2. Abre `herramientas\iniciar-tunel.bat` y copia la nueva dirección.
3. En Meta → WhatsApp → Configuración → Webhook → **Editar**: pega la nueva URL → Verificar y guardar.
4. `php artisan whatsapp:diagnostico --url=...` y listo.

Para que la dirección deje de cambiar (Sprint 6), hay dos caminos gratuitos: el **dominio fijo gratuito de ngrok** (Laragon trae ngrok
integrado; la cuenta gratuita incluye un dominio `*.ngrok-free.app` que no cambia al reiniciar) o alojar SIGEDI en la nube
(respuesta prevista al riesgo R05).

---

## Problemas frecuentes

| Lo que ves | Causa | Solución |
|---|---|---|
| Meta: «No se pudo validar la URL de devolución de llamada» | El túnel está cerrado, el token no coincide o falta `config:clear` | Corre el diagnóstico con `--url`: te dice cuál de las tres es |
| Diagnóstico: error 404 en la verificación | El túnel llega a Laragon pero no a SIGEDI | Inicia el túnel con `--http-host-header sigedi.test` |
| Diagnóstico: error 419 | La ruta quedó en el grupo `web` (CSRF) | Debe cargarse con el grupo `api` (ya lo hace `AppServiceProvider`); borra la línea que la agregue a `routes/web.php` |
| Escribes y no pasa nada; el panel no muestra el mensaje | El campo **messages** no está suscrito o la app no está suscrita a la WABA | Paso 6 y `php artisan whatsapp:diagnostico --suscribir` |
| El log dice «firma no coincide» (403) | `WHATSAPP_APP_SECRET` incorrecto | Cópialo otra vez de Configuración de la app → Básica y `config:clear` |
| El panel muestra el mensaje con envío **error**; log con código **131030** | Tu número no está en la lista «Para» | Paso 1 |
| Código **131047** | Pasaron más de 24 h desde tu último mensaje | Escribe primero `hola` al número de prueba |
| Código **190** | Token vencido (era el temporal) | Genera el token permanente con el usuario del sistema |
| Responde «Acceso restringido» a tu propio número | El campo WhatsApp de tu usuario está vacío, inactivo o con otros dígitos | Corrígelo en **Usuarios** (se comparan los 9 últimos dígitos) |
| «Interpretados con Gemini» sigue en 0 | Sin `GEMINI_API_KEY`, sin cuota o el mensaje se resolvió con reglas | No es error: las reglas responden solas los mensajes con código |
| El botón **Probar** del panel de Meta no genera respuesta | Meta envía un número ficticio que no está en SIGEDI | Es normal; prueba desde tu celular |
| Error 500 en el webhook y en el log «Table 'cache' doesn't exist» | El límite de solicitudes usa la caché | `php artisan make:cache-table` y `php artisan migrate` |
