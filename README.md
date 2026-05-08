# cuidandote

## Despliegue sin borrar datos del admin

El contenido editable del panel no debe subirse desde local al servidor.
Para cambios de diseño como el footer, sube solo los archivos modificados
(`*.html`, `css/styles.css`, `js/*`, `assets/*` si toca).

No subir ni reemplazar en producción:

- `content.json`
- `admin/data/`
- `admin/backups/`
- `admin/form-logs/`
- `admin/smtp-config.php`

El admin guarda la base de datos en una carpeta `cuidandote-data` fuera de la
carpeta pública cuando el hosting lo permite. También puedes fijar una ruta
propia con la variable de entorno `CUIDANDOTE_DATA_DIR`.

Si se han perdido cambios tras una subida, antes de volver a guardar nada en el
admin descarga del servidor `admin/backups/`, `admin/data/` y `content.json`.
La recuperación suele estar en el último `content-YYYYMMDD-HHMMSS.json` o en una
copia de seguridad del hosting.
