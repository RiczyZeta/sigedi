# SIGEDI – Semana 9 (Sprint 5): guía de integración

Incluye **HU24** (código interno automático del dispositivo), **HU17** (webhook de WhatsApp Cloud API) y **HU19** (acceso solo para números registrados).
El código se probó en un proyecto Laravel 12 con la estructura descrita en el informe (Tabla 18), en SQLite y en MariaDB: **20 pruebas nuevas, 52 aserciones, todas conformes**.

> Haz una copia de seguridad de la base de datos antes de migrar (en Laragon: *Database → Export*, o `mysqldump`).

---

## 1. Archivos nuevos (copiar tal cual)

Copia el contenido de `archivos_nuevos/` en la raíz de tu proyecto respetando las carpetas:

| Archivo | Para qué sirve |
|---|---|
| `database/migrations/2026_10_26_000001_agregar_codigo_interno_a_dispositivos_table.php` | Crea `codigo` (único), asigna DIS-0001… a los equipos existentes en orden de registro y vuelve opcional `codigo_patrimonial` |
| `app/Models/Concerns/TieneCodigoInterno.php` | Genera el código al crear, lo hace inmutable, normaliza patrimonial/serie y agrega el scope `buscarCodigo()` |
| `routes/whatsapp.php` | Rutas GET/POST `/webhook/whatsapp` |
| `app/Http/Middleware/VerificarFirmaMeta.php` | Valida `X-Hub-Signature-256` |
| `app/Http/Controllers/WhatsAppWebhookController.php` | Verificación del webhook y recepción de mensajes |
| `app/Services/WhatsApp/WhatsAppCloudService.php` | Envío de respuestas por la Graph API |
| `app/Services/WhatsApp/AsistenteWhatsApp.php` | HU19: identifica al remitente y arma la respuesta (aquí entrará Gemini en la semana 10) |
| `tests/Feature/*.php` | 8 + 7 + 5 pruebas |

## 2. Cambios en archivos que ya tienes

En `referencia_cambios/` están mis versiones de referencia. **No reemplaces tus archivos completos**: copia solo lo marcado con `HU24` / `Sprint 5`.

1. **`app/Models/Dispositivo.php`**: agrega `use App\Models\Concerns\TieneCodigoInterno;` arriba y `use TieneCodigoInterno;` dentro de la clase. **No** pongas `codigo` en `$fillable`.
2. **`app/Http/Requests/DispositivoRequest.php`**:
   - agrega el método `prepareForValidation()` (normaliza patrimonial y serie);
   - `codigo_patrimonial`: cambia `required` por `nullable` (deja el `unique` con `ignore`);
   - `serie`: agrega `Rule::unique('dispositivos','serie')->ignore($id)`;
   - mensajes en español de `codigo_patrimonial.unique` y `serie.unique`.
3. **`DispositivoController@store`**: cambia `Dispositivo::create(...)` por `Dispositivo::registrar(...)` y muestra el código en el mensaje: `"Dispositivo registrado con el código {$d->codigo}."`
4. **`app/Services/ImportadorDispositivos.php`** (compara con el de referencia):
   - el código patrimonial deja de ser obligatorio (quítalo de las columnas obligatorias);
   - normaliza patrimonial y serie con `Dispositivo::normalizarCodigoPatrimonial()` / `normalizarSerie()`;
   - rechaza series repetidas (en la BD y dentro del archivo, indicando la fila original);
   - crea cada fila con `Dispositivo::registrar(...)` y guarda en el resultado `asignados[] = ['fila'=>…, 'codigo'=>…]`;
   - si el Excel trae una columna `codigo`, se ignora y se agrega un aviso.
5. **Búsqueda (HU07)**: donde filtras por código patrimonial, usa el scope `->buscarCodigo($request->codigo)` (busca por código interno, abreviado como «dis 46», o por patrimonial).
6. **`bootstrap/app.php`**: dentro de `->withRouting(...)` agrega:
   ```php
   then: function () {
       \Illuminate\Support\Facades\Route::middleware('api')
           ->group(base_path('routes/whatsapp.php'));
   },
   ```
7. **`config/services.php`**: pega el bloque `'whatsapp' => [...]` de `config_services_bloque_whatsapp.php` antes del `];` final.

### Vistas Blade (ejemplos)
```blade
{{-- listado: primera columna --}}
<th>Código</th> <th>Cód. patrimonial</th>
<td><a href="{{ route('dispositivos.show', $d) }}">{{ $d->codigo }}</a></td>
<td>{{ $d->codigo_patrimonial ?? '—' }}</td>

{{-- formulario --}}
@isset($dispositivo)
  <input class="form-control" value="{{ $dispositivo->codigo }}" readonly>
@else
  <div class="form-text">El código interno (DIS-NNNN) se asignará automáticamente al guardar.</div>
@endisset
<label>Código patrimonial <span class="text-muted">(opcional)</span></label>

{{-- selector de dispositivos en incidencias --}}
<option value="{{ $d->id }}">{{ $d->codigo }} — {{ $d->tipo }} {{ $d->marca }} {{ $d->modelo }}</option>

{{-- resumen de importación --}}
@foreach($resultado['asignados'] as $a)
  <tr><td>{{ $a['fila'] }}</td><td><strong>{{ $a['codigo'] }}</strong></td><td>{{ $a['codigo_patrimonial'] ?? '—' }}</td><td>{{ $a['descripcion'] }}</td></tr>
@endforeach
```
Haz lo mismo en el encabezado de la ficha y en el detalle de la incidencia (`$incidencia->dispositivo->codigo`). En la plantilla .xlsx descargable, marca el código patrimonial como *(opcional)* en la fila de ejemplo, sin cambiar el nombre de la columna.

## 3. Migrar y probar
```bash
php artisan migrate
php artisan test
```
Si alguna prueba antigua falla porque exigía el código patrimonial obligatorio, ajústala: ahora es opcional (el `unique` sigue vigente).
En las pruebas nuevas quizá debas adaptar: el nombre de la columna del rol (`role_id`), la ruta `dispositivos.store` y la firma de `ImportadorDispositivos::importar($ruta)`.

## 4. Configurar Meta (WhatsApp Cloud API)
1. **Token permanente**: business.facebook.com → Configuración → *Usuarios del sistema* → Agregar (rol Administrador) → *Asignar activos*: la app SIGEDI → *Generar token*: caducidad **Nunca**, permisos `whatsapp_business_messaging` y `whatsapp_business_management`.
2. **Clave secreta**: developers.facebook.com → tu app → Configuración de la app → Básica → *Clave secreta de la app*.
3. **.env**:
   ```env
   WHATSAPP_TOKEN=token_permanente
   WHATSAPP_PHONE_NUMBER_ID=id_del_numero_de_prueba
   WHATSAPP_BUSINESS_ACCOUNT_ID=id_de_la_cuenta
   WHATSAPP_VERIFY_TOKEN=elige-un-texto-largo
   WHATSAPP_APP_SECRET=clave_secreta_de_la_app
   WHATSAPP_GRAPH_VERSION=v23.0
   ```
   Si ya tenías estas variables con otro nombre (Sprint 4), renómbralas o ajusta `config/services.php`. Luego ejecuta `php artisan config:clear`.
4. **Túnel** (instala `cloudflared` para Windows):
   ```bash
   cloudflared tunnel --url http://localhost:80 --http-host-header sigedi.test
   ```
   Copia la dirección `https://….trycloudflare.com` (cambia cada vez que reinicias el túnel: IMP07).
5. **Webhook**: developers.facebook.com → tu app → WhatsApp → Configuración → *URL de devolución de llamada*: `https://….trycloudflare.com/webhook/whatsapp`, *Token de verificación*: el mismo de `WHATSAPP_VERIFY_TOKEN` → Verificar y guardar → suscribe el campo **messages**.
6. **Prueba de HU19**: agrega en *Números de destino* un tercer número que **no** esté en SIGEDI y escríbele al número de prueba: debe recibir «Acceso restringido».

## 5. Capturas que faltan en el informe
Figuras 51, 52, 54, 55, 56 y 57 tienen un recuadro **[INSERTAR CAPTURA]**. Reemplázalos por tus capturas reales. Conviene actualizar también la captura del tablero de Trello (Figura 59).
