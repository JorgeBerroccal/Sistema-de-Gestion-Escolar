# Integración y despliegue (Sprint 3)

Índice de **dónde está la evidencia** de cada entregable del Sprint 3, más lo que no estaba escrito en otro documento: la plataforma, la comunicación entre componentes y la verificación en el servidor.

- **URL pública:** <https://sge-peru.duckdns.org> (staging, solo datos ficticios).
- **Redirección:** `sge-peru.chilecentral.cloudapp.azure.com` responde 301 hacia la anterior desde `v1.2.0`.
- **Versión desplegada:** [`v1.2.0`](https://github.com/JorgeBerroccal/Sistema-de-Gestion-Escolar/releases/tag/v1.2.0), comprobada el 05/12/2026 en la [Verificación en el servidor](#verificación-en-el-servidor).

## Entregables

| Entregable | Dónde está la evidencia |
|---|---|
| 1. Proyecto **integrado y desplegado**, con URL pública | URL de arriba; [verificación en el servidor](#verificación-en-el-servidor); módulos en el [README principal](../../README.md#módulos) |
| 2. **Plataforma** de despliegue | [Plataforma de despliegue](#plataforma-de-despliegue); [diagrama de despliegue](../04-modelo-c4/Despliegue-DiagramadeDespliegue.md) |
| 3. **Documentación técnica** actualizada | Arquitectura: [`02-arquitectura-software/`](../02-arquitectura-software/); C4: [`04-modelo-c4/`](../04-modelo-c4/); configuración y procedimientos: [`despliegue/`](../despliegue/README.md); flujo de integración y despliegue: [abajo](#integración-y-despliegue-continuos); [comunicación entre componentes](#comunicación-entre-componentes) |
| 4. **Repositorio Git** | <https://github.com/JorgeBerroccal/Sistema-de-Gestion-Escolar>: código (`app/`, `resources/`, `database/`, `tests/`), documentación (`docs/`, `specs/`), configuración (`docker/`, `docker-compose*.yml`, `.github/workflows/`, [`env.staging.example`](../../deploy/env.staging.example)) y scripts ([`deploy/`](../../deploy/)). Reproducir: [local](../desarrollo-local.md) y [servidor](../despliegue/primer-despliegue.md) |

## Plataforma de despliegue

**Proveedor:** Microsoft Azure, suscripción **Azure for Students**. **Región:** Chile Central.

| Servicio | Para qué se usa | Evidencia |
|---|---|---|
| Azure Virtual Machines | Una VM Ubuntu Server 24.04 LTS (`sge-staging`) que ejecuta todos los contenedores | [creación de la VM](../../specs/002-despliegue-ci-staging/evidencias/vm-azure.md) |
| IP pública estática | Dirección fija (`57.156.62.36`) | [dominio](../despliegue/dominio-duckdns.md) |
| Grupo de seguridad de red (`sge-staging-nsg`) | Entrada solo en 22, 80 y 443 | [creación de la VM](../../specs/002-despliegue-ci-staging/evidencias/vm-azure.md) |
| Red virtual (`vnet-chilecentral-1`) | Red privada de la VM: espacio de direcciones `172.16.0.0/16`; la VM está en la subred `snet-chilecentral-1` (`172.16.0.0/24`) | `az network vnet show`, consultado el 05/12 |
| GitHub Actions | CI, publicación de imágenes y prueba de carga | [`.github/workflows/`](../../.github/workflows/) |
| GitHub Container Registry (GHCR) | Imágenes `sge-app` y `sge-web`, una por etiqueta | [`release.yml`](../../.github/workflows/release.yml) |
| Let's Encrypt | Certificado HTTPS | [certificado](../despliegue/certificado.md) |
| DuckDNS | Nombre `sge-peru.duckdns.org`, apuntando a la IP estática (sin token en el servidor) | [dominio](../despliegue/dominio-duckdns.md) |
| OpenRouter | Proveedor de IA del asistente (externo al despliegue) | [asistente](../despliegue/asistente-virtual.md) |

### Componentes desplegados

Definidos en [`docker-compose.prod.yml`](../../docker-compose.prod.yml).

| Contenedor | Imagen | Función |
|---|---|---|
| `web` | `ghcr.io/<propietario>/sge-web:<etiqueta>` (base `nginx:alpine`) | HTTPS, redirecciones, archivos estáticos y paso de PHP por FastCGI |
| `app` | `ghcr.io/<propietario>/sge-app:<etiqueta>` (base `php:8.3-fpm`) | Laravel: autenticación, módulos, boletas PDF y asistente |
| `db` | `mysql:8.0` | Datos del negocio (volumen `db_data`); sin puerto publicado |
| `redis` | `redis:7-alpine` | Sesiones, caché y limitadores; sin persistencia ni puerto publicado |

En la VM, fuera de Docker:

| Tarea | Qué hace | Definición |
|---|---|---|
| cron de respaldo | `mysqldump` diario a las 03:00 (Lima), retención de 7 días | [`cron-sge`](../../deploy/cron-sge), [respaldo](../despliegue/respaldo-y-restauracion.md) |
| `certbot.timer` | Renueva el certificado y recarga nginx | [certificado](../despliegue/certificado.md) |

### Tamaños y costo

| Perfil | Tamaño de VM | Precio de lista | Gasto real registrado |
|---|---|---|---|
| `diario` | Standard_B2ats_v2 (2 vCPU, 1 GiB) | 9,64 USD/mes | Máquina virtual: 1,73 USD en noviembre, consultado el 26/11; este tamaño está dentro del uso gratuito |
| `carga` | Standard_B2als_v2 (2 vCPU, 4 GiB) | 38,40 USD/mes (≈ 0,0526 USD/h) | Sesión del 13/11: 24,58 h ≈ 1,29 USD (horas × tarifa) |
| `carga2000` | Standard_B4als_v2 (4 vCPU, 8 GiB) | 135,78 USD/mes (0,186 USD/h) | Sesión del 25/11: ≈ 2,42 h ≈ 0,45 USD (horas × tarifa) |

Total de noviembre consultado el 26/11: 8,32 USD (incluye disco 3,53 e IP 3,06). Detalle, estimaciones y revisión pendiente: [`costo-y-tamano.md`](../despliegue/costo-y-tamano.md). Sesión del 13/11: [evidencia](../../specs/006-evaluacion-boletas/evidencias/k6-sesion-2026-11-13.md).

## Integración y despliegue continuos

![Flujo de integración y despliegue](../img/flujo-cicd.png)

> Fuente editable: [`flujo-cicd.archify.json`](../img/fuentes/flujo-cicd.archify.json) · versión interactiva: [`flujo-cicd.html`](../img/fuentes/flujo-cicd.html)

La integración es automática; **el despliegue lo lanza el responsable por SSH** (GitHub no tiene acceso al servidor).

| Paso | Procedimiento |
|---|---|
| Push o pull request: workflow `ci` (`pruebas`, `e2e`, `cobertura`, `estilo`, `scripts`) | [integración continua](../despliegue/integracion-continua.md) |
| Etiqueta `vX.Y.Z`: workflow `release` publica las imágenes en GHCR | [`release.yml`](../../.github/workflows/release.yml) |
| `deploy.sh <etiqueta>`: respaldo, descarga, migraciones, datos base, recreación y comprobación de `/up` | [desplegar y volver atrás](../despliegue/desplegar-y-volver-atras.md) |

## Comunicación entre componentes

Flujo de ejemplo: **un Docente registra notas y luego se descarga la boleta**.

| # | Recorrido | Qué ocurre | Código |
|--:|---|---|---|
| 1 | Navegador → `web` | Solicitud HTTPS a `:443`; nginx termina TLS | [`prod.conf`](../../docker/nginx/prod.conf) |
| 2 | `web` → `app` | Las rutas PHP pasan por FastCGI a `app:9000` (PHP-FPM) | [`prod.conf`](../../docker/nginx/prod.conf) |
| 3 | `app` ↔ `redis` | Se lee la sesión; el inicio de sesión y el asistente usan además limitadores | [`LoginRequest`](../../app/Http/Requests/Auth/LoginRequest.php) |
| 4 | `app` ↔ `db` | Usuario, permisos y pertenencia: el Docente solo escribe en sus asignaciones | [`EvaluacionService`](../../app/Evaluacion/EvaluacionService.php) |
| 5 | Navegador → `app` | `POST /notas/registro/{seccion}/{curso}` con CSRF | [`NotasController`](../../app/Http/Controllers/NotasController.php) |
| 6 | `app` → `db` | Valida contra la escala y guarda en una transacción; si un valor es inválido, no guarda ninguno | [`EvaluacionService`](../../app/Evaluacion/EvaluacionService.php) |
| 7 | Navegador → `app` | `GET /boletas/{estudiante}/{periodo}`; autoriza antes de generar | [`BoletaController`](../../app/Http/Controllers/BoletaController.php) |
| 8 | `app` ↔ `db` | Lee notas, promedios y asistencia | [`BoletaService`](../../app/Evaluacion/BoletaService.php) |
| 9 | `app` → navegador | Genera el PDF en la misma solicitud, sin guardarlo en disco ni en caché | [`BoletaService`](../../app/Evaluacion/BoletaService.php) |

Padre de Familia y Alumno solo descargan periodos **cerrados**. Quien tiene `boletas.ver_todas` (Administrador, Director) puede descargar un periodo abierto, marcado «BORRADOR».

**Asistente (Yachay):** navegador → `web` → `app`; `app` comprueba el permiso, resuelve el alumno, consume el límite en `redis`, arma desde `db` solo el contexto autorizado y llama por HTTPS a **OpenRouter**. Las aclaraciones y los casos sin datos no llaman al proveedor. El contenido de los mensajes no se registra ([`AsistenteService`](../../app/Asistente/AsistenteService.php)).

### Comandos para demostrarlo en el servidor

Como `sge`. Ninguno imprime secretos; no mostrar `.env` ni ejecutar `docker compose config` (expande las contraseñas).

```bash
cd /opt/sge
dc() { docker compose -p sge -f docker-compose.prod.yml "$@"; }

./deploy/deploy.sh --estado                        # versión, tamaño de VM, contenedores y certificado
dc ps                                              # web, app, db y redis
curl -s https://sge-peru.duckdns.org/up            # {"status":"ok","version":"…"} (no consulta db ni redis)

dc logs -f --since 1m web app                      # dejar abierto y repetir el flujo en el navegador (Ctrl+C para salir)
dc exec redis redis-cli info keyspace              # cantidad de claves (sesiones y limitadores), sin valores
dc exec db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot "$MYSQL_DATABASE" -e "SELECT COUNT(*) AS notas, MAX(updated_at) AS ultima_utc FROM notas"'
dc logs --since 10m app | grep asistente           # usuario (id), adaptador y resultado; sin el texto
```

## Verificación en el servidor

El responsable ejecutó el [cambio de dominio](../despliegue/dominio-duckdns.md), pasos 0 a 6, y registró estos resultados. El paso 7 (borrar el certificado del nombre de Azure) queda para después de la presentación, para poder volver atrás.

**Fecha:** 05/12/2026  **Versión informada por `/up`:** `v1.2.0`

| Hecho | Comprobación | Cómo | Resultado |
|:-:|---|---|---|
| [x] | Dominio | `getent hosts sge-peru.duckdns.org` y `curl -s https://sge-peru.duckdns.org/up` | `57.156.62.36`; `{"status":"ok","version":"v1.2.0"}` |
| [x] | Certificado (cubre los dos nombres) | `sudo certbot certificates` (como `azureuser`) | `sge-peru.duckdns.org`, ECDSA, con los dos nombres; vence el 05/03/2027. Ensayo previo y renovación simulada correctos; `webroot_map` con los dos nombres; gancho `sge-recargar-nginx.sh` presente; `certbot.timer` activo |
| [x] | Redirección 301 | `curl -sI` en `http` y `https` | `http` de ambos nombres y `https` del de Azure responden 301 a `https://sge-peru.duckdns.org`, conservando ruta y consulta (`/login?a=1`) |
| [x] | Contenedores sanos | `./deploy/deploy.sh --estado` | `app` y `web` `v1.2.0` en marcha (`web` *healthy*); `db` y `redis` *healthy* |
| [x] | Flujo de notas y boleta | Navegador: guardar notas y descargar el PDF | Ver [flujo de notas y boleta](#flujo-de-notas-y-boleta) |
| [x] | Asistente | Navegador: un mensaje a Yachay; log `asistente` | Ver [asistente](#asistente) |
| [x] | Respaldo diario | `ls -lt /var/backups/sge` y `tail /var/log/sge/backup.log` | `sge-20261205-030001-diario.sql.gz` a las 03:00; los del 03/12 y 04/12 figuran en `backup.log` |

### Despliegue

- `v1.2.0` desplegada en 36 s, con respaldo previo `sge-20261205-070239-pre-v1.2.0.sql.gz`.
- `--reconfigurar` con el `FQDN` y el `APP_URL` nuevos: salud correcta en `https://sge-peru.duckdns.org/up`.
- Variable `STAGING_URL` del repositorio actualizada a `https://sge-peru.duckdns.org`.
- Inicio de sesión correcto en el dominio nuevo con Administrador, Director y los demás roles.

### Flujo de notas y boleta

Con datos ficticios: la docente `carmen.demo` guardó notas de la alumna Ana Lucía Demo Pérez (Secundaria, 1.° B, Arte y Cultura, IV Bimestre): «Notas guardadas (3 registradas, 0 vaciadas)», promedio A. El Administrador descargó la boleta desde *Evaluación → Registro de notas*: PDF con «BORRADOR — periodo aún no publicado», promedio A y asistencia 100 %.

### Asistente

El padre ficticio Luis Demo Pérez preguntó «¿En qué grado y sección está matriculada Ana Lucía?» y Yachay respondió «1.° grado B de Secundaria para el año 2026».

| Hora (UTC) | Registro `asistente` |
|---|---|
| 20:41 | `sin_datos`: todavía no estaba vinculado como apoderado; no se llamó al proveedor |
| 20:44 | `{"usuario":2519,"adaptador":"openrouter","resultado":"respuesta"}` |
