# Certificados HTTPS de estadísticas

`certificados-ca.pem` es el almacén de certificados de Mozilla distribuido por curl:
https://curl.se/docs/caextract.html

Fuente del archivo: https://curl.se/ca/cacert.pem
Suma oficial: https://curl.se/ca/cacert.pem.sha256
Licencia del almacén: Mozilla Public License 2.0.

Se utiliza cuando no están configurados `WR_STATS_CA_FILE` ni `curl.cainfo`.
Al actualizarlo, descarga ambas fuentes por HTTPS y comprueba SHA-256 antes de
publicar el archivo. Nunca desactives la verificación SSL para resolver un error.
