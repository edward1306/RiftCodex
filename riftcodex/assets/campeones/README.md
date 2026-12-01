# Imagenes de tarjeta

Cada campeon tiene una carpeta (por ejemplo `Janna/`). Los espacios y signos
del nombre se sustituyen por guiones: `Dr-Mundo/`, `Kai-Sa/`, `Lee-Sin/`.

En Editar campeon puedes pegar un enlace, subir un archivo desde tu dispositivo
o elegir un archivo existente en su carpeta. Los archivos subidos tienen un
nombre unico para conservar los anteriores y evitar problemas de cache.
Formatos: PNG, JPG, WebP y GIF. Limite de la aplicacion: 10 MB; el servidor
puede aplicar un limite inferior.

Janna/Janna_0.png esta disponible para seleccionarla; copiarla a la biblioteca
no cambia automaticamente la imagen guardada del campeon.

Para el hosting, copia esta carpeta completa y los archivos PHP/JS/CSS
modificados. La carpeta debe permitir que PHP cree subcarpetas y guarde imagenes.
No se necesita una migracion SQL. Se usa el campo existente `campeones.imagen`.

Para crear carpetas de campeones ya registrados en otro entorno, ejecuta
`php base_de_datos/crear_carpetas_campeones.php` con su conexion configurada.
El script solo crea carpetas y consulta los nombres: no cambia datos.
Las nuevas altas crean su carpeta automaticamente.
