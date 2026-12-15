# Contexto para el agente: dashboard PGP Comfenalco (AFICENTER)

Fecha: 14/12/2026. Léelo completo antes de tocar código o abrir el navegador.
Para consultas a GCI, lee también `MEMORIA-GCI.txt` (raíz del proyecto) y respeta sus niveles de confianza: **confirmado / probable / hipótesis**.

---

## 1. Respuestas a tus preguntas

### ¿Qué es GCI?
- Es el **sistema de información clínico-administrativo de AFICENTER** (citas, agendas, historia clínica, facturación, RIPS).
- No es una API. Se lee **directo de su base de datos Firebird** (dialecto SQL 1) por PDO (`pdo_firebird`), **en solo lectura**, desde la red interna.
- Las credenciales están en `.env` (`GCI_HOST`, `GCI_PORT`, `GCI_DATABASE`, `GCI_USER`, `GCI_PASSWORD`). **No las copies a ningún lado** ni las pidas por chat.
- Conexión: `app/Services/Gci/GciConnection.php` (SQL a mano, sin Eloquent: no hay driver Laravel para Firebird).
- Diagnóstico: página `/conexion` del dashboard.
- Explorar el esquema: `php artisan gci:esquema --tabla=NOMBRE` (columnas) o `--mes=AAAA-MM`.
- Reglas del dialecto 1: filtrar fechas por rango de timestamp (`CITFECHA >= '2026-11-01 00:00:00' AND CITFECHA < '2026-12-01 00:00:00'`). No usar `CAST(... AS DATE)`, `CURRENT_DATE` ni `CAST(CITHORA AS TIME)`.

### ¿Qué es la nota técnica?
- Es un **Excel del contrato PGP con Comfenalco**: `nota_tecnica_2026_08_corregida.xlsx`, hoja «Nota Tecnica». Trae por CUPS la tarifa y la **CANT. ESP.** (cantidad esperada al mes, columna H).
- El dashboard tiene una copia en `resources/nota-tecnica-2026-08.json` (rango A4:L22), visible en `/nota-tecnica`.
- El cupo mensual por CUPS está en `config/pgp.php` → `cups.*.cupo`, y se asume igual para todos los meses.
- Total esperado: **13.379** al mes en 17 servicios. El dashboard configura 15; faltan 89021411 (ABA, 676) y 890214 (16).

### ¿Hay código fuente del aplicativo?
- **Este dashboard** (Laravel 12) está en `C:\laragon\www\pgp`. **No tiene Git ni otro control de versiones**: antes de cambios grandes, sugiere `git init` o haz copia.
- **El dashboard anterior** (PHP plano) está en `C:\laragon\www\dashboard-pgp`. Este proyecto todavía depende de esa carpeta: el conector TRANKI vive en `dashboard-pgp/tranki/` y deja su resultado en `dashboard-pgp/cache/tranki.json`.
- **El aplicativo externo `aficenter.innovacionyventa.com`** (el que hay que igualar) **no tiene código disponible**. Lo hizo un tercero y el usuario **no tiene acceso** (ni usuario ni contraseña).

### ¿Acceso al sitio externo?
- **No hay acceso.** No intentes entrar, adivinar credenciales ni usar sesiones del navegador del usuario sin que él lo autorice expresamente.
- Lo único que se tiene es una **captura de pantalla de noviembre 2026** (sección 4). Si el usuario consigue acceso, pídele que inicie sesión él mismo.

---

## 2. Cómo está armado el dashboard

- **Stack**: Laravel 12 + Blade + Tailwind (Vite).
- **Servidor**: Laragon/Apache, `http://pgp.test`, con **PHP 8.2**. La terminal trae PHP 8.1 en el PATH: usa `C:\laragon\bin\php\php-8.2.28-Win32-vs16-x64\php.exe` para `artisan`, `composer` (`C:\composer\composer.phar`) y pruebas.
- **Node**: no está en el PATH. Está en `C:\Users\cesarb.AFICENTER1\.cache\codex-runtimes\codex-primary-runtime\dependencies\node\bin\node.exe`. Compila estilos con `node node_modules\vite\bin\vite.js build` después de agregar clases Tailwind nuevas.
- **Pruebas**: `php artisan test`. GCI se simula con `tests/FakeGci.php` (reglas «fragmento de SQL → filas»).
  - Hoy: 38 pasan y 1 falla de antes, `IndicadoresTest > formulas del resumen`.
  - Esa falla es un bug real: sin datos del mes anterior, la variación de ejecución se calcula contra 0 en vez de quedar vacía.

| Página | Ruta | Fuente |
|---|---|---|
| Resumen (cupo vs citas, por CUPS o global) | `/` | GCI |
| Distribución diaria | `/distribucion` | GCI |
| Agendas (capacidad por sede/jornada) | `/agendas` | GCI + MySQL `visualiza_cupos.convenciones` (opcional) |
| PQRS › TRANKI | `/tranki` | portal TRANKI (conector Node + Chrome) |
| PQRS › BD Contención | `/contencion` | Excel compartido de Comfenalco en OneDrive |
| Nota técnica | `/nota-tecnica` | JSON copiado del Excel |
| Informe anual | `/informe-anual` | `resources/Comfenalco_mes_2026.csv` |
| Exportar CSV, Documentación, Conexión GCI | `/exportar`, `/documentacion`, `/conexion` | — |

- **Caché de GCI**: archivos en `storage/app/cache-gci`, con vigencia de 5 minutos. `?actualizar=1` la ignora.
- **Tareas de Windows** (usuario `cesarb`, solo con la sesión de Windows abierta):
  - `AFICENTER - TRANKI PQRS`: diaria a las 7:00 y con el botón Actualizar. Si TRANKI pide login: `pwsh -ExecutionPolicy Bypass -File dashboard-pgp\tranki\tranki.ps1 sesion -NodeExe <node>`.
  - `AFICENTER - BD Contencion`: cada 30 minutos, corre `php artisan contencion:descargar`, que baja el Excel del enlace compartido (`BD_CONTENCION_URL`).

### Consultas a GCI en uso (todas de solo lectura)
- `CitasService` (filtran citas Comfenalco por rango de `CITFECHA`, `CITCUPSQX IN (codids)` y entidad `TERNOMBRECOMERCIAL CONTAINING 'COMFENALCO VALLE EPS'`):
  - `resumenMes`: conteo por `CITESTADO` y pacientes distintos.
  - `citasPorDia`, `citasPorJornada`.
  - `ejecutadasPorCups`: atendidas por CUPS; EMG y NC en unidades de HISSESIONESCUPS (sección 3).
- `CapacidadService`: espacios abiertos (`CIT_HORARIOS` + `CIT_HORARIOSDET`), bloqueos (`CIT_BLOQUEOHORA`) y citas no canceladas. Son 3 consultas simples que se cruzan en PHP: con subconsultas tardaba unos 35 s.
- `AgendasService`: lo mismo por jornada, especialista y sede.

Estados de `CIT_CITA.CITESTADO` (confirmado): 0 asignada, 1 cancelada, 2 atendida, 3 incumplida, 4 reprogramada, 5 queja.

### Tablas de GCI y sus relaciones
- `CIT_CITA.CITPACIENTE`, `CITENTIDAD` y `CITESPECIALISTA` → `GE_TERCEROS.TERID` (confirmado).
- `CIT_CITA.CITJORNADA` → `CIT_JORNADAS_MA.ID`.
- `CIT_CITA.CITCUPSQX` → `GE_CODIGOS.CODID`. **Se filtra por ID, no por código**: hay varios CODID por CUPS y 4 códigos cambian de dígito entre GCI y Comfenalco (937000/937001, 937400/937401).
- `HISSESIONESCITAS (HISCITID → CITID, HISIDSESION, HISCODIGOITEM → CODID, HISCANTIDAD)` → `HISSESIONES (HISNROSESIONES, HISNROOPS)`.
- Facturación: `HISSESIONESFACTURAS (IDSESION, PREFIJO, FACTURA)` → `GFAFACTURAS (FAPREFIJO, FANO, FAID)` → `GFAFACTURASDET (FACODIGO, FACANTIDAD)`. **Con PGP casi no tiene datos de Comfenalco.**
- `GFARIPS_AP_HC` existe, pero está vacía para octubre y noviembre de 2026.

---

## 3. Hallazgos de esta sesión (14/12/2026)

### Confirmado
1. **El RIPS JSON no tiene campo de cantidad: es una fila por unidad.** EMG (930860) va por extremidad y neuroconducción (891509) por nervio.
2. **En GCI, las unidades de EMG + NC de un estudio son `HISSESIONES.HISNROSESIONES`** de su sesión:
   - Validado contra el RIPS de octubre: 845 en el RIPS contra 846 en GCI, y coincide en 142 de 143 estudios.
   - Noviembre: GCI da **861**, igual que la facturación (308 EMG + 553 NC).
   - Hay que sumar **una vez por `HISIDSESION`**, porque varias citas comparten sesión.
   - Ya está en el Resumen (bloque «Electrodiagnóstico en unidades»).
3. `HISSESIONESCITAS.HISCANTIDAD` es siempre 1 (0 si la cita se canceló). No sirve como cantidad.
4. El dashboard cuenta **citas, no pacientes**. Por ejemplo, en noviembre: 222 citas EMG y 101 de NC, incluidas canceladas.

### Sin fuente en GCI
- **RESUELTO (15-dic-2026): el reparto EMG/NC está en `HISSESIONESCUPS`** (HISIDSESION, HISREGISTRO, HISCODIGO → GE_CODIGOS.CODID, HISCANTIDAD). Sumar HISCANTIDAD por `TRIM(CODCUPS)` con DISTINCT (sesión, registro) sobre citas atendidas 818/819. Diciembre: 930860 = 152, 891509 = 242, igual que el aplicativo externo. Implementado en `CitasService::ejecutadasPorCups`; el Resumen mide ejecutadas (atendidas) y costo (× valor de `config/pgp.php`).

### Hipótesis fuerte sobre el dashboard externo
Sus «cantidades ejecutadas» **no se pueden reproducir desde las citas de GCI**. Se probaron por estado (2, 0+2, ≠1), por `CITCUPSQX` y por CUPS del ítem de sesión, y ninguna forma cuadra para todos los CUPS. Las razones probables:
- Su menú tiene «Inflar CUPS caídos» y «Ajuste manual ABA», y su nota dice que *«puede sumar complementos de `table_solcomfenalco2`»*: ajusta cantidades con datos de su propia base, no de GCI.
- Tiene un «Filtro afiliados: ON» que aplica una lista de afiliados de su propio bot.
- Su generador de RIPS reasigna códigos. Ejemplo: el CUPS 938303 tiene unas 100 citas en GCI pero 1.438 filas en el RIPS de octubre.

**Recomendación ya propuesta al usuario (pendiente de su decisión):** medir la ejecución leyendo los **RIPS JSON** que genera esa aplicación, que es lo que realmente se factura. Habría que contar filas por `codProcedimiento`, por mes y por corte semanal de miércoles. Con los JSON de octubre da exacto, incluido el reparto EMG/NC.
- Los JSON de muestra que pasó el usuario son `FEDV166624_oct_MRS.json` y `FEDV167292_oct_RC.json`: dos facturas de octubre, régimen MRS y RC.
- Contienen **datos personales de pacientes**: procesarlos solo en local, mostrar solo conteos y no guardarlos dentro del proyecto.

---

## 4. Referencia: dashboard externo, noviembre 2026 (de la captura)

Cantidad ejecutada (Cant. Ejec.) contra la esperada (Cant. Esp.) por CUPS:

| CUPS | Servicio | Esp. | Ejec. | % |
|---|---|---|---|---|
| 890211 | Valoración terapia física | 968 | 1.025 | 106% |
| 931001 | Terapia física integral | 7.062 | 6.634 | 94% |
| 933701 | Piso pélvico | 480 | 343 | 71% |
| 933301 | Hidroterapia | 701 | 664 | 95% |
| 890210 | Valoración fonoaudiología | 89 | 155 | 174% |
| 937400 | Neuro fono | 615 | 433 | 70% |
| 937000 | Terapia fonoaudiológica | 405 | 1.204 | 297% |
| 931101 | Neuro física | 515 | 402 | 78% |
| 938301 | Neuro ocupacional | 660 | 446 | 68% |
| 930860 | Electromiografía | 250 | 308 | 123% |
| 891509 | Neuroconducción | 125 | 553 | 442% |
| 890213 | Valoración T. ocupacional | 94 | 139 | 148% |
| 938303 | Terapia ocupacional integral | 546 | 1.339 | 245% |
| 890264 | Fisiatría primera vez | 120 | 116 | 97% |
| 890364 | Fisiatría control | 57 | 56 | 98% |
| 89021411 | Psicoterapia ABA | 676 | 9 | 1% |
| 890214 | Consulta primera vez | 16 | 0 | 0% |
| **Total** | | **13.379** | **13.826** | **103,34%** |

- Cortes semanales (miércoles): 2.682 · 3.570 · 2.907 · 4.667.
- Costo ejecutado: $275.887.730, contra $267.384.222 pactado.
- Su nota: *«Para Fisiatría, Electrodiagnóstico y ABA solo se contabilizan citas en estado ATENDIDA (CITESTADO = 2)»*.
- Su menú incluye: Generar / Validar (MUV) / Auditar RIPS JSON, Consultar CUFE, Defunciones RIPS, Inflar CUPS caídos, Ajuste manual ABA, Estado afiliados (bot), Historias clínicas, Excel copagos, Nota técnica (Excel), Cruce pacientes neuro, Usuarios.

---

## 5. Reglas de trabajo

- **Responde en español.** No inventes tablas, columnas ni reglas: valida con `gci:esquema` o con una consulta de conteo antes de afirmarlas.
- **GCI es solo lectura.** Nada de `SELECT *` sobre `GCI_USUARIOS` u otras tablas con datos sensibles. Si exploras, trae conteos, no datos de pacientes.
- **No muestres datos personales** (nombres, documentos, teléfonos, correos) en páginas, logs, chats ni archivos que salgan del equipo. Los tableros solo muestran conteos o Ids de caso.
- **Seguridad**:
  - Apache sirve toda `C:\laragon\www` a la red local.
  - El 11/12 se bloqueó la raíz de este proyecto con `.htaccess` (`Require all denied`); solo `public/` queda abierta. No lo quites.
  - Siguen expuestos los `.env` de **otros** proyectos (`autBolivar/.env`, `consulta_arl/.env`). El usuario ya está avisado; no los toques sin que lo pida.
  - Conviene cambiar la contraseña de GCI, porque estuvo expuesta.
- **No dañes lo que funciona**: cambios pequeños, con prueba, y corre la suite completa antes de dar algo por terminado.
- **Pendientes que el usuario conoce**:
  - Decidir si la ejecución se mide desde los RIPS JSON (recomendado) o si se consigue acceso al aplicativo externo.
  - Reparto EMG/NC.
  - Cupos de EMG y NC en unidades (hoy 250 + 125; la ejecución en unidades sale 229,6%).
  - Festivos configurados solo hasta marzo de 2027.
  - Usuario fijo «Jair Valdés» en el menú, sin inicio de sesión.
  - Bug de `IndicadoresTest`.
  - Auditoría general en pausa.
