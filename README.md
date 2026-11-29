# Fixer — Plataforma web de servicios técnicos

Aplicación web PHP + MariaDB para conectar clientes con técnicos, administrar equipos, reportar fallas, recibir cotizaciones, agendar servicios, consultar seguimiento y calificar trabajos.

## Inicio rápido (Docker: Mac, Windows y Linux)

```bash
git clone <url-del-repositorio> fixer
cd fixer
docker compose up -d --build
```

Abre http://localhost:8080. El primer arranque crea la base, aplica migraciones, carga datos DEMO e importa los workflows de n8n sin pasos manuales.

Guía completa (requisitos, `.env`, IA, respaldos y problemas comunes): **[docs/INSTALACION.md](docs/INSTALACION.md)**.

> Docker es la única forma oficial de ejecutar Fixer. Ya no se usa XAMPP.

## Stack

- PHP 8.2 + Apache (contenedor `web`)
- MariaDB 10.11 + PDO (contenedor `db`)
- HTML5, CSS3, JavaScript y Bootstrap 5
- n8n 2.47.5 (contenedor `n8n`, concurrencia 1 para el modelo ligero)
- FastAPI con PyTorch y TensorFlow en CPU (contenedor `ml`, Python 3.13)
- Ollama + `llama3.2:1b` (en tu equipo, o con el contenedor opcional `--profile ollama`)

## Cuentas demo local

| Rol | Correo | Contraseña |
|---|---|---|
| Admin | `admin@fixer.demo` | `FixerAdmin2026!` |
| Cliente | `cliente@fixer.demo` | `FixerDemo2026!` |
| Técnico | `ana@fixer.demo` | `FixerDemo2026!` |
| Técnicos adicionales | `roberto@fixer.demo`, `lucia@fixer.demo`, `miguel@fixer.demo` | `FixerDemo2026!` |

Son credenciales de demostración que solo se crean con `FIXER_SEED_DEMO=1`. Cámbialas antes de cualquier despliegue.

## Base de datos

- `database/schema.sql`: crea las 27 tablas. MariaDB lo ejecuta una sola vez, al crear el volumen.
- `database/setup.php`: lo ejecuta el contenedor `web` en cada arranque. Aplica las migraciones incrementales (idempotentes) y carga `seed.php` y `seed_demo_network.php` si aún no se cargaron.
- `tests/db_smoke.php`: revisa la conectividad, las 27 tablas, los datos DEMO y la consistencia de relaciones.

## Equipos, disponibilidad y mapas

- El alta de equipo captura nombre, categoría/tipo, marca, modelo, número de serie, fecha de adquisición, último mantenimiento, frecuencia y notas. El próximo mantenimiento se calcula solo cuando existe una fecha inicial.
- El título visible es `Nombre · Marca Modelo`; se reutiliza en inventario, recordatorios, detalles y reporte de fallas.
- El técnico puede administrar especialidades y disponibilidad semanal; el flujo de programación valida el día, horario y traslapes.
- El seguimiento usa Leaflet 1.9.4, mosaicos OpenStreetMap y rutas del servicio OSRM público configurables en `config/services.php`. No necesita clave de Google Maps. En el mapa se muestra atribución de OpenStreetMap. El punto GPS se comparte por decisión del técnico mientras la cita está `in_transit`; se conserva solo la última posición y se elimina al detener la compartición o finalizar/cancelar.
- Las coordenadas DEMO de las direcciones y del técnico son aproximadas y están marcadas como simuladas. No deben usarse para navegación real. Para producción, configura un proveedor de mapas/rutas con condiciones de uso y capacidad acordes al tráfico esperado.

## IA local y reseñas

- Fixer reutiliza el contenedor Ollama existente y el modelo `llama3.2:1b`; no instala ni descarga Qwen adicional.
- Al publicar una reseña de un servicio completado, PHP envía un evento a n8n. n8n consulta las opiniones públicas del técnico, las procesa en grupos de 8 con Ollama, consolida una frase de hasta 22 palabras y la guarda en `technician_ai_summaries`.
- El perfil público del técnico muestra su resumen sobre la lista de opiniones. Se requieren al menos 3 comentarios publicados con texto.
- Los detalles de IA están en `docs/INTEGRACIONES_IA_N8N_ML.md`. La primera generación masiva se solicita con `docker compose exec web php database/queue_technician_summaries.php`.

## Pruebas

```bash
docker compose exec web sh tests/run.sh
docker compose exec ml python -m unittest discover -s tests -p "test_*.py"
```

Estas pruebas no sustituyen probar cada flujo de negocio en el navegador.

## Estructura

- `app/`: helpers, middleware, modelos y servicios.
- `config/`: configuración; en Docker los valores vienen de variables de entorno.
- `docker/`: vhost de Apache y scripts de arranque de los contenedores.
- `database/`: esquema, migraciones, `setup.php` y datos demo.
- `public/`: front controller y endpoints públicos.
- `resources/views/`: vistas reutilizables.
- `storage/`: archivos subidos y bitácoras privadas.
- `ml-service/`: servicio Python y entrenamiento ML.
- `integrations/n8n/`: workflows importables.
- `tests/`: smoke tests y `run.sh`.
- `docs/`: instalación, arquitectura y prototipo.

## Estado y límites

La pila Docker completa (web, MariaDB, n8n, ML y Ollama) se verificó de punta a punta; consulta `docs/ESTADO_VERIFICACION.md`. Los modelos ML iniciales son demostrativos y usan datos sintéticos; no deben presentarse como modelos de producción validados.

## Reseñas y reputación profesional

Las reseñas pueden calificar el servicio en general y cuatro aspectos separados: puntualidad, calidad del trabajo, limpieza del área y comunicación. Solo el cliente dueño de una cita completada puede publicar una reseña, y existe una sola reseña por cita. El técnico puede publicar una respuesta asociada a una reseña propia y también calificar al cliente tras una cita completada; la opinión recibida por el cliente aparece en su perfil privado. El panel muestra promedio, distribución de estrellas, promedios por aspecto y el resumen de IA cuando está disponible.

Las migraciones correspondientes (`migrate_review_aspects.php`, `migrate_customer_reviews.php`) se aplican solas al arrancar el contenedor `web`.

## Mejoras de equipos, técnicos, seguimiento y reseñas

- El alta de equipos solicita tipo, marca, modelo, serie, fecha de compra, último mantenimiento, frecuencia y notas. Las pantallas usan un título compuesto `Nombre · Marca Modelo`.
- El panel profesional incluye agenda, disponibilidad semanal que se valida al agendar, solicitudes, cotizaciones, ingresos estimados y reputación.
- El seguimiento utiliza Leaflet + OpenStreetMap y OSRM público para mostrar una ruta estimada; el técnico comparte voluntariamente su ubicación durante el estado `in_transit`. Consulta `docs/MAPAS_SEGUIMIENTO.md`.
- La reseña incluye puntuación general y dimensiones de puntualidad, calidad, limpieza y comunicación; el técnico puede responder.
- La instalación inicial incluye 40 equipos DEMO y mantenimientos de muestra.


## Colaborar por GitHub

Cada integrante clona el repositorio y ejecuta `docker compose up -d --build`. No subas `.env`, `config/config.local.php`, respaldos `.sql`, `storage/uploads/` ni modelos entrenados; `.gitignore` ya los excluye.

El login no muestra botones ni contraseñas DEMO, y los seeders se bloquean si `APP_ENV=production`.
