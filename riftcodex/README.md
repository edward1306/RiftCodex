# Rift Codex

Página para los fans de **League of Legends: Wild Rift**, el MOBA de Riot Games. Permite consultar campeones, habilidades, configuraciones de objetos, enfrentamientos y estadísticas por posición y rango.

[Abrir Rift Codex](https://riftcodex.byethost7.com/riftcodex/login.php?i=1)

## Estructura del repositorio

| Ruta | Contenido |
| --- | --- |
| Raíz | Páginas públicas y acciones PHP de la aplicación |
| `componentes/` | Plantillas y fragmentos de interfaz reutilizables |
| `servicios/` | Sesiones, autorización, estadísticas y lógica compartida |
| `base_de_datos/migraciones/` | Actualizaciones SQL numeradas. Los nombres de archivo identifican las migraciones en MySQL |
| `config/` | Mapas de datos y certificados HTTPS |
| `assets/`, `css/`, `js/` | Imágenes, multimedia, estilos y scripts del navegador |
| `pruebas/` | Pruebas PHP que se ejecutan desde terminal |

GitHub aloja el código del proyecto. Para ejecutar la aplicación usa un servidor con PHP y MySQL. Mantén las credenciales locales y de producción fuera del repositorio y conserva `.htaccess` al desplegar. Las rutas nuevas funcionan directamente. Para conservar enlaces a rutas anteriores, Apache debe tener activo `mod_rewrite` y permitir sus reglas en `.htaccess`.

## Despliegue en un hosting PHP

## 1. Configurar la base de datos

1. Crea una base de datos MySQL desde el panel del hosting.
2. Exporta `riftcodex_local` desde phpMyAdmin de AppServ.
3. Importa ese archivo SQL en la base de datos del hosting.
4. Copia `config.production.example.php` como `config.production.php`.
5. Completa `config.production.php` con el host, puerto, usuario, contraseña y nombre de la base de datos suministrados por el proveedor.

El host MySQL puede llamarse `localhost` incluso en un sitio publicado. Ese valor se refiere al servidor de base de datos del proveedor y no convierte la web en una página local.

También puedes configurar `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD` y `DB_NAME` como variables de entorno desde el panel, sin crear `config.production.php`.

## 2. Subir los archivos

Sube el contenido de esta carpeta a `public_html`, `www` o la carpeta pública indicada por el proveedor.

No subas:

- `config.local.php`
- `error_log.txt`
- archivos personales del editor

Sí debes subir `config.production.php`, pero nunca compartirlo ni incluirlo en un repositorio público.

Al actualizar los archivos, sube también `servicios/gestor_migraciones.php`, `base_de_datos/catalogo_migraciones.php`, los archivos de `base_de_datos/migraciones`, `js/migraciones.js` y `css/migraciones.css`. Inicia sesión como administrador, abre **Migraciones**, revisa las pendientes y pulsa **Aplicar pendientes**. Abrir la página solo consulta el estado; ya no ejecuta cambios automáticamente.

Cada migración muestra su descripción, SQL, estado y fecha. La ejecución respeta el orden y se detiene si hay un error. El historial conserva los intentos y los errores; las cargas de datos que admiten repetición tienen su propia acción **Volver a cargar datos**.

La migración `010_add_item_category.sql` añade el área de los ítems; los existentes se mantienen sin clasificar hasta que les asignes una.
La migración `011_add_multiple_item_categories.sql` permite asignar varias áreas al mismo ítem y copia las clasificaciones anteriores. Aplica ambas en orden antes de abrir el administrador de ítems actualizado.

Si dispones de terminal: `php migrar.php --status` consulta el estado y `php migrar.php` aplica las pendientes. Para añadir una actualización, crea el siguiente archivo SQL numerado en `base_de_datos/migraciones`; se detecta automáticamente. Puedes añadir su título y descripción en `base_de_datos/catalogo_migraciones.php`.

## 3. Requisitos del hosting

- PHP 8.0 o posterior.
- Extensiones `mysqli` y `mysqlnd`.
- MySQL o MariaDB.
- HTTPS activo para proteger las cookies de sesión.
- Apache/LiteSpeed con soporte para `.htaccess`, o reglas equivalentes en el panel.

## 4. Comprobación

Abre el dominio, registra o inicia sesión y verifica:

- Inicio y navegación.
- Perfil y cierre de sesión.
- Campeones, builds, counters y matchup.
- Funciones administrativas.

Las rutas del proyecto son relativas, por lo que funcionan en el dominio principal o dentro de una subcarpeta sin escribir el dominio en el código.

## 5. Estadísticas reales de Wild Rift

### Fuente de los datos y requisitos de la API

- El servidor PHP consulta por HTTPS el endpoint de estadísticas de **Wild Rift China**, alojado por Tencent. La integración funciona sin una clave de API. Los porcentajes de victorias, selección y veto corresponden al servidor chino. [Endpoint de Tencent](https://mlol.qt.qq.com/go/lgame_battle_info/hero_rank_list_v2)
- Rift Codex convierte los identificadores chinos con el [mapa incluido en el proyecto](config/mapa-identidades-wild-rift.json). También consulta un catálogo comunitario auxiliar para vincular campeones con sus fichas locales. [Catálogo comunitario](https://ry2x.github.io/WildRift-Merged-Champion-Data/data_en_US.json)
- El navegador consulta el endpoint JSON del propio sitio, `estadisticasWildRift.php`. Por ejemplo, `?rol=top&rango=all` solicita la posición superior en todos los rangos. El servidor valida los datos y guarda un caché compartido en MySQL. En condiciones normales lo revisa una vez por hora. Si falla la fuente, conserva la última respuesta válida, muestra un aviso y vuelve a intentar pasados 15 minutos.
- El hosting necesita salida HTTPS hacia las dos fuentes, PHP con `curl`, `openssl`, `json`, `mysqli` y `mysqlnd`, y la migración **012** aplicada en MySQL. El proyecto incluye un [archivo de certificados CA](config/CERTIFICADOS_CA.md). La caché se actualiza con las visitas y también admite una tarea programada opcional.

Sube estos archivos conservando sus carpetas:

- `actualizarCampeon.php`, `actualizarEstadisticas.php`, `agregarCampeon.php`, `componentes/campos_estadisticas_campeon.php`, `editarCampeon.php`, `eliminarTier.php`, `guardarCampeon.php`, `guardarTier.php`, `meta.php`, `estadisticasWildRift.php` y `servicios/estadisticas_wild_rift.php`.
- `config/certificados-ca.pem` y `config/CERTIFICADOS_CA.md`.
- `config/mapa-identidades-wild-rift.json` (identidades publicas necesarias para convertir la fuente china).
- `css/estadisticas-wild-rift.css` y `js/estadisticas-wild-rift.js`.
- `base_de_datos/catalogo_migraciones.php` y `base_de_datos/migraciones/012_add_wildrift_statistics.sql`.

En **Migraciones**, aplica la 012 y abre **Meta**. La primera consulta descarga los datos por HTTPS y los guarda en MySQL. No copies el caché de tu base local al hosting: cada servidor mantiene el suyo. No necesitas instalar Node, un framework ni una API key.

La URL intermedia `ry2x.github.io/WildRift-Merged-Stats-Data/heroStats.json` dejo de publicar el archivo (HTTP 404). El servicio consulta directamente la fuente china que usaba ese proyecto y transforma sus identificadores mediante `config/mapa-identidades-wild-rift.json`; no se generan porcentajes. Para reparar una instalacion ya migrada, basta subir `servicios/estadisticas_wild_rift.php` y `config/mapa-identidades-wild-rift.json`, y pulsar **Actualizar datos**. No hace falta otra migracion. Si el hosting bloquea la conexion saliente con la fuente, se conservan los ultimos datos validos y se muestra el error.

Meta abre las estadísticas del servidor de **China**; la pestaña **Tier list** conserva los tiers editoriales y su uso por Match Up. Los IDs locales no son claves Riot ni `hero_id`. El editor de campeones permite revisar la detección automática o fijar una vinculación manual. Los campeones que no tengan ficha local conservan sus datos y se muestran sin enlace al detalle.

El caché se comparte entre todos los visitantes y los 25 filtros: como máximo se comprueba una vez por hora. La fuente actual no publica validadores HTTP; los snapshots se reemplazan solo tras validar la respuesta completa y su fecha. Los fallos reintentan tras 15 minutos, conservando el último snapshot válido y mostrando **Datos desactualizados**. Una referencia de más de 72 horas también se advierte. No hay porcentajes de relleno cuando falta un snapshot o una combinación de filtros.

Se necesitan `curl`, `openssl`, `json`, `mysqli` y `mysqlnd`. El código sigue siendo compatible con el AppServ local PHP 7.3; para un hosting nuevo utiliza una versión de PHP con soporte vigente. No desactives SSL. Se incluye un paquete de certificados Mozilla verificado; puedes usar otro mediante `WR_STATS_CA_FILE` o `curl.cainfo`. Conserva el archivo de certificados cuando subas el proyecto y actualízalo desde la fuente indicada en `config/CERTIFICADOS_CA.md`.

El refresco por visitas funciona sin cron. Si tu hosting permite tareas programadas, ejecuta cada hora, desde el directorio del proyecto:

```sh
php actualizarEstadisticas.php
```

Para comprobar la fuente manualmente desde terminal: `php actualizarEstadisticas.php --force`. También está disponible el botón **Actualizar datos** para administradores, con CSRF y un mínimo de 60 segundos entre intentos. El comando es solo CLI y no puede invocarse por una URL pública.

La fecha de referencia de los datos se muestra como fecha UTC del proveedor; **Última consulta** se presenta en la zona horaria de Panamá. Una respuesta HTTP 304 actualiza la verificación sin sustituir ni volver a fechar el JSON.

Pruebas de regresión: `php pruebas/estadisticas_wild_rift.php`. Requieren permisos para crear una base MySQL aislada de pruebas, que se elimina al terminar. Los fixtures sintéticos de esta prueba nunca se cargan en las tablas del sitio.

### Estadísticas en las tarjetas de Campeones

Para esta mejora, actualiza `campeones.php`, `estadisticasWildRift.php` y `servicios/estadisticas_wild_rift.php`, y añade `css/estadisticas-tarjetas-campeon.css` y `js/estadisticas-tarjetas-campeon.js`. No necesita otra migración después de la 012.

Cada tarjeta muestra Win Rate, Pick Rate y Ban Rate debajo de los iconos y antes de **Ver detalles**. El selector de rango utiliza los cinco rangos de Meta. Al filtrar por rol se usan únicamente los datos de esa posición; en **Todos**, cada tarjeta indica la primera posición de sus roles que tiene datos publicados. No se calculan promedios y las ausencias se muestran con un guion.

La página consulta una sola respuesta local por rango mediante `estadisticasWildRift.php?rol=todos&rango=all`. Cada fila mantiene su `role` y sus porcentajes originales, reutilizando el mismo snapshot MySQL. Cambiar de rol no vuelve a descargar el JSON del proveedor. El rango se conserva al volver de editar. Los filtros de revisión y estado de counters solo se incluyen en el HTML de administradores.

### Mostrar un rango alternativo cuando falta el exacto

Para esta mejora, actualiza `servicios/estadisticas_wild_rift.php`, `estadisticasWildRift.php`, `meta.php`, `css/estadisticas-tarjetas-campeon.css`, `css/estadisticas-wild-rift.css`, `js/estadisticas-tarjetas-campeon.js` y `js/estadisticas-wild-rift.js`. No requiere otra migración.

Campeones y Meta consultan `fallback=nearest`. La respuesta indica `data_rank` e `is_fallback` para cada fila; la interfaz marca con «Datos de ...» cualquier cifra tomada de otro rango. El endpoint sin ese parámetro conserva su comportamiento exacto. Se elige primero el rango solicitado y después el más cercano entre All, Diamond+, Master+ y Challenger+; en empate gana el inferior. Super Server no presta ni toma registros de esos rangos. Solo se reutiliza la misma posición y el mismo snapshot validado; si no hay dato, se conserva el aviso de ausencia. Cuando la fuente publica el dato exacto, este tiene prioridad automáticamente.

### Estadísticas en la Tier list

Para mostrar Win Rate, Pick Rate y Ban Rate en la Tier list y mantener sus pestañas visibles al desplazarse, actualiza `meta.php` y añade `css/estadisticas-clasificacion.css` y `js/estadisticas-clasificacion.js`. No requiere migración. La página usa el mismo endpoint local y el rango alternativo indicado en cada tarjeta; cambiar de rol reutiliza la respuesta ya descargada en el navegador.

### Ban por linea y tiers independientes

Sube estos archivos conservando sus carpetas:

- Archivos PHP: `eliminarTier.php`, `guardarTier.php`, `enfrentamientos.php`, `servicios/sugerencias_veto_enfrentamiento.php`, `recomendacionesEnfrentamiento.php`, `meta.php`.
- CSS: `css/estilos.css`, `css/estadisticas-clasificacion.css`.
- Base de datos: `base_de_datos/catalogo_migraciones.php`, `base_de_datos/migraciones/013_split_tiers_by_role.sql`.
- JavaScript: `js/arrastre-clasificacion.js`, `js/estadisticas-clasificacion.js`.

Después, desde **Migraciones**, aplica la **013** en el hosting antes de usar la tier list actualizada.

Si una ejecucion anterior de la 013 termino con `Duplicate column name 'rol'` o con `Access denied` al crear una tabla temporal, vuelve a subir la version actual de `013_split_tiers_by_role.sql` y pulsa de nuevo **Aplicar pendientes**. Esta version no crea tablas temporales, detecta la columna existente, completa solo las lineas que faltan y conserva los tiers ya editados. No borres la columna ni marques manualmente la migracion como aplicada.

La migracion copia el tier anterior a cada rol de la ficha y crea una pareja unica campeon-linea. Por ejemplo, Akali Top y Akali Mid pueden editarse por separado. El administrador puede añadir una linea que no figure en la ficha. En la vista Todos, se muestra una tarjeta por cada linea. El arrastre guarda el cambio en el servidor; el selector **Mover** sigue disponible.

Match Up combina los tres primeros de la tier list de esa linea con los tres campeones de mayor Win Rate **All exacto** que tengan ficha local. El mismo campeon aparece una sola vez en esa lista. Se mantienen aparte las tres derrotas personales. Si el cache de estadisticas esta desactualizado, se usa con aviso; si no hay datos validos, se conservan los tiers y el historial sin valores simulados. Las derrotas historicas siguen filtrandose por los roles de la ficha, porque el historial no guarda la linea real del rival.

Comprobaciones locales: `php pruebas/sugerencias_veto_enfrentamiento.php` y `php pruebas/migracion_clasificacion.php`. La segunda prueba usa una base aislada que elimina al terminar.

### Foto de perfil y cuenta

Sube `perfil.php`, `editarCredenciales.php`, `fotoPerfil.php`, `servicios/foto_perfil.php`, `css/estilos.css`, `base_de_datos/catalogo_migraciones.php` y `base_de_datos/migraciones/014_add_profile_photo.sql`. Aplica la migracion **014** desde Migraciones antes de abrir Perfil o Editar cuenta. El servidor necesita la extension PHP GD. Las fotos se guardan en MySQL como JPEG de 256 px y solo se sirven al usuario que ha iniciado sesion.

Para aceptar originales de hasta 7 MB, sube tambien `php.ini` y `.htaccess`: solicitan 8 MB para `upload_max_filesize` y 9 MB para `post_max_size`. Comprueba los valores efectivos en el panel PHP del hosting; si el proveedor ignora estos archivos, ajustalos alli. El limite de la aplicacion sigue siendo 7 MB.

Para comprobar la funcion en un entorno local con Apache y MySQL, ejecuta `php pruebas/integracion_cuenta_perfil.php`. La prueba crea dos cuentas temporales y las elimina al terminar.

### Registro con foto y filtro de Perfil sin recarga

Sube `registro.php`, `procesar_registro.php`, `perfil.php`, `servicios/foto_perfil.php`, `css/estilos.css` y `js/perfil-roles.js`. El registro usa la columna `foto_perfil` de la migracion **014**; si ya se aplico, no hay una migracion nueva. La foto es opcional y conserva el limite de 7 MB. El filtro por rol solicita las cifras al servidor sin recargar la pagina completa y mantiene la URL y la navegacion atras/adelante.

Prueba local: `php pruebas/foto_perfil_registro.php`.

### Gestion de Tier List sin recarga

Sube `eliminarTier.php`, `guardarTier.php`, `meta.php`, `js/administrar-clasificacion.js` y `js/arrastre-clasificacion.js`. Guardar, mover con el selector, arrastrar y quitar actualizan la lista sin recargar la pagina ni perder la posicion. No se necesita migracion nueva.

### Recorte manual de foto de perfil

Sube `editarCredenciales.php`, `registro.php`, `componentes/dialogo_recorte_foto.php`, `css/estilos.css` y `js/recorte-foto-perfil.js`. El usuario puede arrastrar y ampliar cualquier imagen JPEG o PNG de hasta 7 MB antes de confirmar el recorte. El navegador envia un JPEG cuadrado de 256 px; `servicios/foto_perfil.php` conserva su validacion del archivo recibido. No se necesita otra migracion.
