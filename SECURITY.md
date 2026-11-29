# Seguridad y publicación

- Nunca subas `.env`, `config/config.local.php`, workflows `*.local.json`, backups, uploads ni datos reales.
- Cambia todas las claves generadas antes de publicar.
- Para producción activa HTTPS y `FIXER_COOKIE_SECURE=1`.
- Mantén `APP_DEBUG=0`; el manejador oculta detalles internos en producción.
- MariaDB solo está en la red privada de Docker y no publica el puerto 3306.
- n8n publica su interfaz en 127.0.0.1:5678; no la expongas directamente a Internet.
- Ollama no debe exponerse públicamente. En producción usa una red privada/VPN.
- Los seeders DEMO no corren con `APP_ENV=production` salvo que se fuerce explícitamente `FIXER_ALLOW_DEMO_SEED=1`. No lo fuerces en producción.
- Los perfiles y reseñas generados por seeders son ficticios y deben identificarse como demostración.
- Configura backups cifrados, rotación de secretos, actualizaciones de imágenes, firewall y monitoreo.
- La configuración incluida es una base de despliegue; requiere revisión de seguridad profesional antes de manejar datos personales o pagos reales.
