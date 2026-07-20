# Especificación técnica — Integración SAP-PI → Moodle 5.0

**Proyecto:** Sincronización de empleados desde SAP-PI hacia usuarios de Moodle
**Versión del documento:** 1.0
**Fecha:** 2026-07-14
**Tipo de solución:** Plugin local de Moodle (PHP)
**Estado:** Borrador para revisión

---

## 1. Objetivo

Desarrollar un plugin local de Moodle 5.0 (`local_sapsync`) que consuma la API REST expuesta por SAP-PI (autenticación por API Key), obtenga el catálogo de empleados y lo sincronice contra los usuarios de Moodle, ejecutándose de forma **manual** (botón en la administración y comando CLI).

### 1.1 Alcance funcional

| # | Operación | Descripción |
|---|-----------|-------------|
| 1 | Alta | Crear usuarios de Moodle para empleados que no existan |
| 2 | Actualización | Actualizar datos de usuarios existentes cuando cambien en SAP |
| 3 | Suspensión / baja | Suspender la cuenta cuando el empleado quede inactivo (`idEstatus ≠ 1`) |
| 4 | Cohortes / roles | Asignar el usuario a cohortes según reglas (p. ej. por `tituloPuesto`) y opcionalmente roles a nivel sistema/categoría |

### 1.2 Fuera de alcance

- Sincronización en tiempo real o por eventos (webhooks).
- Matriculación directa a cursos (se resuelve vía cohortes + *cohort sync enrolment*, nativo de Moodle).
- Modificaciones del lado SAP-PI.
- Borrado físico de usuarios (solo suspensión).

---

## 2. Arquitectura

```
┌─────────────┐   HTTPS + APIKey   ┌──────────────────────────────┐
│   SAP-PI    │ ─────────────────▶ │  Moodle 5.0                  │
│  (API REST) │   GET /empleados   │  local_sapsync (plugin)      │
└─────────────┘                    │   ├─ Cliente HTTP (curl)     │
                                   │   ├─ Motor de sincronización │
                                   │   ├─ Mapeo de campos         │
                                   │   ├─ Reglas de cohortes      │
                                   │   ├─ UI admin (ejecución     │
                                   │   │   manual + reportes)     │
                                   │   ├─ CLI (cli/sync.php)      │
                                   │   └─ Log de sincronización   │
                                   └──────────────────────────────┘
```

**Decisión de integración con Moodle:** al ser un plugin PHP que corre *dentro* de Moodle, la creación/actualización de usuarios se hace con las **API internas de Moodle** (`user_create_user()`, `user_update_user()`, `cohort_add_member()`, etc.), **no** con Web Services REST ni inserción directa en BD. Ventajas:

- Se respetan validaciones, eventos (`\core\event\user_created`), hooks y limpieza de caché.
- No requiere habilitar Web Services ni tokens adicionales.
- Transaccionalidad con `$DB->start_delegated_transaction()`.

---

## 3. Origen de datos (SAP-PI)

### 3.1 Contrato de la API

- **Método:** `GET` (endpoint de empleados; URL configurable por entorno).
- **Autenticación:** header `APIKey: <valor>` (nombre del header configurable).
- **Formato:** JSON, arreglo de empleados.

### 3.2 Estructura de respuesta (muestra real)

```json
[
  {
    "idEmpleado": "1000",
    "nombre": "ANGEL",
    "apellidoPaterno": "PEREZ",
    "apellidoMaterno": "PEREZ",
    "correoElectronico": "",
    "idEstatus": 1,
    "tituloPuesto": "Ayudante de Carga Trasera",
    "fechaHoraCreacion": "2025-12-05T17:19:23.06",
    "fechaHoraUltimaModificacion": "2026-04-24T13:31:48.147",
    "rfc": null,
    "numeroLicencia": null
  }
]
```

- **Volumen esperado:** ~6,000 registros por ejecución (respuesta completa, sin paginación confirmada — ver §10 Pendientes).
- **Semántica de `idEstatus`:** `1` = activo; cualquier otro valor = inactivo (confirmar catálogo completo — ver §10).

---

## 4. Mapeo de campos SAP → Moodle

| Campo SAP | Campo Moodle (`user`) | Transformación / regla |
|---|---|---|
| `idEmpleado` | `username` y `idnumber` | `username` = idEmpleado normalizado a minúsculas. `idnumber` = idEmpleado (clave de correlación primaria). |
| `nombre` | `firstname` | Conversión a formato Título (ANGEL → Angel). |
| `apellidoPaterno` + `apellidoMaterno` | `lastname` | Concatenación con espacio, formato Título. |
| `correoElectronico` | `email` | Si viene vacío/null: generar correo sintético `{idEmpleado}@{dominio-configurable}` y marcar `maildisplay=0`. Ver §10. |
| `idEstatus` | `suspended` | `1` → `suspended=0`; otro → `suspended=1`. |
| `tituloPuesto` | Campo de perfil personalizado `sap_puesto` (y entrada de reglas de cohorte) | El plugin crea el campo de perfil en la instalación. |
| `rfc` | Campo de perfil `sap_rfc` | Solo si no es null. |
| `numeroLicencia` | Campo de perfil `sap_licencia` | Solo si no es null. |
| `fechaHoraUltimaModificacion` | — (control interno) | Se guarda en tabla del plugin para detectar cambios (sincronización incremental). |
| — | `auth` | Valor configurable, por defecto `manual`. Si se usa SSO (LDAP/OAuth2), configurar acorde. |
| — | `password` | Generada aleatoria + flag de "forzar cambio", **o** no aplica si `auth` delega la autenticación. Configurable. |
| — | `lang`, `city`, `country` | Valores por defecto configurables en settings. |

**Clave de correlación:** `user.idnumber = idEmpleado`. Nunca se correlaciona por email (puede venir vacío) ni por nombre.

---

## 5. Lógica de sincronización

### 5.1 Flujo de una ejecución

1. **Fetch:** GET al endpoint SAP-PI con la API Key. Timeout configurable (default 60 s), 3 reintentos con backoff exponencial (2 s, 4 s, 8 s).
2. **Validación de payload:** JSON válido, arreglo no vacío, campos obligatorios presentes (`idEmpleado`, `nombre`, `apellidoPaterno`, `idEstatus`). Registros inválidos se reportan y se omiten (no abortan la corrida).
3. **Guardia de seguridad:** si SAP devuelve menos del X % (default 50 %) de los usuarios actualmente sincronizados, **abortar** sin suspender a nadie (protección contra respuestas truncadas).
4. **Diff por registro** (comparando contra la tabla espejo `local_sapsync_emp`):
   - No existe en Moodle → **crear** usuario + campos de perfil + cohortes.
   - Existe y `fechaHoraUltimaModificacion` cambió → **actualizar** campos mapeados.
   - `idEstatus ≠ 1` y usuario activo → **suspender**.
   - `idEstatus = 1` y usuario suspendido por el plugin → **reactivar**.
   - Existe en la tabla espejo pero ya no viene en SAP → **suspender** (configurable: suspender / no hacer nada).
5. **Cohortes:** evaluar reglas (§5.2) y agregar/retirar membresías gestionadas por el plugin.
6. **Cierre:** persistir resumen en el log del plugin y mostrar reporte (creados / actualizados / suspendidos / reactivados / errores / omitidos).

- El plugin **solo toca usuarios que él mismo gestiona** (marcados en su tabla espejo). Usuarios creados manualmente por administradores no se modifican salvo colisión de `idnumber`, que se reporta como conflicto.
- Procesamiento por lotes de 200 registros con transacción por lote; 6,000 registros ≈ ejecución de 1–3 min.
- **Candado de concurrencia** (`\core\lock`) para impedir dos corridas simultáneas.

### 5.2 Reglas de cohortes

- Tabla de reglas configurable en la UI del plugin: `patrón sobre tituloPuesto` (texto exacto o expresión regular) → `cohorte destino` (+ rol opcional a nivel sistema).
- Cohorte general configurable (default: `Empleados SAP`) a la que pertenecen todos los activos.
- Las cohortes se crean si no existen (idnumber con prefijo `sap_`).

### 5.3 Ejecución manual

- **UI:** página de administración *Administración del sitio → Plugins → local_sapsync → Ejecutar sincronización*, con:
  - Botón **"Vista previa (dry-run)"**: ejecuta el diff sin escribir y muestra qué haría.
  - Botón **"Sincronizar ahora"**: ejecuta vía tarea adhoc en background y muestra progreso/resultado.
  - Historial de las últimas N corridas con su resumen y detalle descargable (CSV).
- **CLI:** `php local/sapsync/cli/sync.php [--dry-run] [--verbose]` para operadores.
- Aunque la ejecución es manual, se registra como `\core\task\adhoc_task` para que corra por cron y no dependa del timeout de PHP en web.

---
## 6. Estructura del plugin

```
local/sapsync/
├── version.php                  # Moodle 5.0 (requires 2025040800)
├── settings.php                 # Configuración admin
├── lang/es/local_sapsync.php    # Cadenas en español (+ en/ por convención)
├── db/
│   ├── install.xml              # Tablas local_sapsync_emp, local_sapsync_log, local_sapsync_rules
│   ├── access.php               # Capabilities: local/sapsync:manage, local/sapsync:run
│   └── install.php              # Alta de campos de perfil sap_*
├── classes/
│   ├── client/sap_client.php    # Cliente HTTP (curl de Moodle), reintentos, APIKey
│   ├── sync/engine.php          # Motor de sincronización (diff + acciones)
│   ├── sync/mapper.php          # Mapeo y normalización de campos
│   ├── sync/cohort_manager.php  # Reglas y membresías de cohortes
│   ├── task/sync_adhoc.php      # Tarea adhoc de ejecución
│   └── output/…                 # Renderables del reporte
├── cli/sync.php
├── index.php                    # UI: ejecutar, dry-run, historial
└── tests/                       # PHPUnit (ver §9)
```

### 6.1 Configuración (settings.php)

| Setting | Descripción | Default |
|---|---|---|
| `endpoint_url`| https://apimqa.integracionesras.com/empleados/api/sap/empleados?apikey=A1291cbf856f44acab16e319d4871d44
| `apikey` | API Key (almacenada con `admin_setting_configpasswordunmask`) | — |
| `apikey_header` | Nombre del header de autenticación | `APIKey` |
| `timeout` | Timeout HTTP (s) | 60 |
| `email_domain` | Dominio para correos sintéticos | — |
| `auth_method` | Método `auth` de los usuarios creados | `manual` |
| `suspend_missing` | Suspender empleados ausentes en la respuesta | Sí |
| `safety_threshold` | % mínimo de registros para permitir suspensiones masivas | 50 % |
| `default_cohort` | Cohorte general | `Empleados SAP` |
| `batch_size` | Tamaño de lote | 200 |

---
## 7. Entornos
- MOODLE_WS_URL: 'https://aikidonl.org/lms/moodle/webservice/rest/server.php'
- Token generado en Moodle: Administración del sitio > Servidor > Servicios web > Administrar tokens
- MOODLE_WS_TOKEN: 'e9ee25075b154fabbc5983e020b4dd25');

| Entorno | Moodle | SAP-PI | Notas |
|---|---|---|---|
| **Dev** | Instancia local / contenedor | Endpoint QA de SAP-PI o mock (JSON estático) | Datos de prueba; correo saliente deshabilitado (`noemailever`) |
| **QA** | Réplica de producción | Endpoint QA de SAP-PI | Pruebas de volumen con dump anonimizado |
| **Prod** | Moodle 5.0 productivo | Endpoint productivo | Primera corrida siempre en dry-run |

- URL y API Key son configuración **por entorno** (nunca hardcodeadas ni versionadas).
- Promoción del plugin por Git (tags) → despliegue estándar de plugins Moodle.

---
## 8. Seguridad, errores y observabilidad

### 8.1 Seguridad
- API Key guardada en la configuración cifrable de Moodle; nunca en logs ni en repositorio.
- Comunicación exclusivamente HTTPS con verificación de certificado.
- Capabilities propias: solo `local/sapsync:manage` configura; `local/sapsync:run` ejecuta.
- Datos personales (RFC) en campos de perfil ocultos (`visible = 0`); registrar el plugin en la API de privacidad de Moodle (GDPR provider).

### 8.2 Manejo de errores

| Error | Comportamiento |
|---|---|
| SAP no responde / 5xx | 3 reintentos con backoff; si falla, corrida abortada y notificación |
| 401/403 (API Key inválida) | Abortar inmediato, mensaje claro en UI/log |
| JSON malformado | Abortar, guardar payload crudo para diagnóstico |
| Registro inválido | Omitir y listar en el reporte; la corrida continúa |
| Colisión de `username`/`idnumber` con usuario no gestionado | No tocar al usuario; reportar conflicto |
| Error de BD en un lote | Rollback del lote, continuar con el siguiente, reportar |

### 8.3 Logging y monitoreo

- Tabla `local_sapsync_log`: una fila por corrida (inicio, fin, disparador, totales por acción, estado) + detalle por registro con error.
- Eventos de Moodle (`event\sync_completed`, `event\sync_failed`) para integrarse con el logstore estándar.
- Notificación por mensaje de Moodle / email a administradores configurables cuando una corrida falla.
- Reporte CSV descargable por corrida.

---
## 9. Plan de pruebas
1. **Unitarias (PHPUnit):** mapper (normalización de nombres, correo vacío, estatus), motor de diff, reglas de cohortes, guardia de seguridad.
2. **Integración:** cliente HTTP contra mock server (respuestas 200/401/500/timeout/JSON inválido).
3. **Funcionales en Dev/QA:**
   - Alta de 6,000 empleados desde cero (medir tiempo y memoria).
   - Corrida idempotente: segunda ejecución sin cambios → 0 acciones.
   - Cambio de puesto → actualización + recálculo de cohorte.
   - `idEstatus` a inactivo → suspensión; regreso a 1 → reactivación.
   - Empleado desaparece del payload → suspensión (y caso con guardia activada).
   - Dry-run: verifica que no escribe nada.
4. **Aceptación (UAT):** checklist con el área de RH/Capacitación sobre datos reales en QA.

---
## 10. Pendientes por confirmar
| # | Pregunta | Impacto |
|---|---|---|
| 1 | Catálogo completo de `idEstatus` (¿qué valores existen además de 1?) | Regla de suspensión |
| 2 | ¿La API pagina o siempre devuelve el catálogo completo? ¿Soporta filtro por fecha de modificación? | Diseño del fetch / sincronización incremental |
| 3 | Política para `correoElectronico` vacío: ¿correo sintético, campo obligatorio en RH, o usuario sin email? | Mapeo §4 |
| 4 | Método de autenticación real de los usuarios (¿manual, LDAP, OAuth2/SSO?) | Campo `auth` y política de contraseñas |
| 5 | Reglas exactas puesto → cohorte (lista inicial) | Configuración inicial §5.2 |
| 6 | ¿Se requiere notificar al empleado al crearle la cuenta? | Flujo de alta |
| 7 | Nombre exacto del header de la API Key y ejemplo de URL por entorno | Cliente HTTP |

---
## 11. Estimación y fases

| Fase | Entregable | Estimación |
|---|---|---|
| 1 | Esqueleto del plugin, settings, cliente SAP-PI, tabla espejo | 1 semana |
| 2 | Motor de sincronización (alta/actualización/suspensión) + dry-run | 1–1.5 semanas |
| 3 | Cohortes/roles, UI de administración e historial | 1 semana |
| 4 | Pruebas (unitarias + QA con volumen), hardening, documentación | 1 semana |
| — | **Total** | **~4–4.5 semanas** |