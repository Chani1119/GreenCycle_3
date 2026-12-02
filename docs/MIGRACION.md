# Registro de migración - GreenCycle

# Información general

- **Proyecto:** GreenCycle
- **Repositorio original:** GreenCycle
- **Nuevo repositorio:** GreenCycle_3
- **Fecha de migración:** 2 de diciembre de 2026
- **Framework:** Laravel 13
- **Autenticación:** Laravel Sanctum 4.5.0
- **Repositorio:** https://github.com/Chani1119/GreenCycle_3

# 1. Preparación del nuevo repositorio

Se creó GreenCycle_3 a partir del template oficial del curso.

Se conservaron los archivos de infraestructura del template:

- Dockerfile
- Caddyfile
- render.yaml
- scripts/render-start.sh
- .github/workflows/ci.yml
- .env.example

Se instaló Laravel Sanctum y se preparó la configuración local de Laravel.

También se conservaron las configuraciones de Docker, FrankenPHP, Caddy y Render para facilitar el despliegue.

#Validaciones:
- Se generó correctamente la clave de aplicación local.
- Se ejecutaron las pruebas iniciales del template: 2 aprobadas y 3 aserciones.
- Inicialmente, `composer validate --strict` detectó una advertencia por utilizar una versión exacta de Sanctum.
- Se corrigió la restricción de versión de `laravel/sanctum` en `composer.json`, pasando de `4.3.3` a `^4.3.3`.
- Se actualizó `composer.lock` y Sanctum quedó instalado en la versión `4.5.0`.
- Después de la corrección, `composer validate --strict` finalizó correctamente.
- La auditoría inicial `composer audit` identificó 25 avisos de seguridad en 8 paquetes. Este resultado corresponde a la revisión inicial y no representa una nueva auditoría de todas las dependencias después de la actualización.

# 2. Migración de modelos y relaciones

Se incorporaron los ocho modelos del backend original a `app/Models`:

| Modelo | Responsabilidad |
|---|---|
| User | Usuarios, autenticación, monedas y relaciones |
| SeedType | Tipos de semillas |
| Tree | Árboles, estado y progreso |
| ActiveEffect | Efectos aplicados a los árboles |
| IdempotencyKey | Control de solicitudes duplicadas |
| Inventory | Inventario de cada usuario |
| Item | Artículos y efectos de la tienda |
| Purchase | Registro de compras |

# Relaciones principales

- User tiene muchos Tree, Purchase e Inventory.
- SeedType tiene muchos Tree.
- Tree pertenece a User y SeedType, y tiene muchos ActiveEffect.
- ActiveEffect pertenece a Tree e Item.
- IdempotencyKey pertenece a User.
- Inventory pertenece a User e Item.
- Item tiene muchos Inventory, Purchase y ActiveEffect.
- Purchase pertenece a User e Item.

# Decisiones técnicas

- Se conservaron los atributos modernos `#[Fillable]` y `#[Hidden]` del modelo User del template.
- Se incorporó `HasApiTokens` para utilizar Laravel Sanctum.
- Se mantuvo `coins` como atributo entero, sin incluirlo en la asignación masiva.
- Se conservaron las relaciones Eloquent y las conversiones de tipos mediante `casts()`.

**Resultado:** ocho modelos incorporados y sus relaciones verificadas.

# 3. Migración de base de datos

Se conservaron las tres migraciones originales del template y se incorporaron diez migraciones del backend anterior.

# Tablas y modificaciones

- `users`: usuarios y autenticación.
- `cache` y `jobs`: almacenamiento de caché y trabajos del template.
- `personal_access_tokens`: autenticación de Sanctum.
- `seed_types`: tipos de semillas y recompensas.
- `trees`: árboles y sus relaciones.
- `update_trees_table_sprint_2`: campos de último cuidado y cosecha.
- `add_coins_to_users_table`: saldo de monedas.
- `items`: artículos de la tienda.
- `inventories`: artículos y cantidades por usuario.
- `purchases`: historial de compras.
- `active_effects`: efectos aplicados a los árboles.
- `idempotency_keys`: control de solicitudes repetidas.

# Decisiones técnicas

- Se conservaron las migraciones originales del template.
- Se mantuvo el orden cronológico de ejecución.
- Se conservaron las claves foráneas, restricciones únicas y reglas de eliminación.

# Validación

Se ejecutó `php artisan migrate:fresh` utilizando SQLite en memoria.

**Resultado:** las 13 migraciones finalizaron correctamente. Se verificó la creación de las tablas, las relaciones y las restricciones sin necesidad de modificar las migraciones originales.

# 4. Migración de la API y lógica de aplicación

Se incorporaron los componentes del backend original.

# Controladores

- AuthController: registro, inicio y cierre de sesión.
- TreeController: consulta, creación, actualización, cuidado y cosecha de árboles.
- ShopController: consulta de artículos, compras e inventario.
- ItemController: aplicación de artículos e idempotencia.

# Validaciones y respuestas

- LoginRequest y RegisterRequest.
- StoreTreeRequest y UpdateTreeRequest.
- UserResource y TreeResource.

# Autorización

Se incorporó TreePolicy para controlar el acceso a los árboles y garantizar que cada usuario solo pueda consultar y modificar los propios.

También se incorporó el trait `AuthorizesRequests` al controlador base para permitir el funcionamiento de las autorizaciones utilizadas por TreeController.

# Rutas y configuración

- Se incorporó `routes/api.php`.
- Se habilitó la carga de rutas API en `bootstrap/app.php`.
- Se conservaron las configuraciones del template para Render, proxies, respuestas JSON y la ruta de salud `/up`.

# Deterioro automático

Se incorporó el comando `DecayTrees`, que reduce la salud de los árboles activos en 20 puntos por minuto, respeta los efectos de protección y marca como DEAD los árboles cuya salud llega a cero.

También se registró `trees:decay` en el programador de tareas de Laravel, con frecuencia de un minuto.

# Corrección al plantar árboles

Se detectó que la respuesta inmediata al plantar un árbol devolvía valores `null` en algunos atributos, aunque la base de datos almacenaba correctamente sus valores predeterminados.

Se corrigió mediante `$tree->refresh()->load('seedType')`, para que TreeResource recibiera los valores persistidos.

**Resultado:** controladores, validaciones, recursos, políticas y rutas incorporados. La corrección de la respuesta al plantar árboles fue aplicada y comprobada.

# 5. Fábricas y seeders

Se migraron las fábricas:

- SeedTypeFactory.
- TreeFactory.
- Se conservó UserFactory del template, que incluye el campo coins.

Se incorporaron los siguientes seeders:

- SeedTypeSeeder: registra Roble, Cerezo y Pino.
- ItemSeeder: registra Fertilizante, Agua especial y Protector solar.
- DatabaseSeeder: ejecuta los seeders anteriores.

Se eliminó la creación automática del usuario de prueba del seeder principal.

Los seeders de semillas y artículos utilizan `updateOrCreate()` para evitar registros duplicados al ejecutarse nuevamente.

# Validación

Se ejecutó `php artisan migrate:fresh --seed` utilizando SQLite en memoria.

**Resultado:** las 13 migraciones y los seeders finalizaron correctamente, sin modificar bases de datos persistentes.

# 6. Pruebas automatizadas y calidad del código

Se incorporaron las pruebas:

- ItemUseTest.
- ShopTest.
- TreeCareTest.
- TreeDecayTest.
- TreeHarvestTest.

Se conservaron las pruebas del template:

- ExampleTest.
- HomePageTest.

# Validación final

| Verificación | Resultado |
|---|---|
| `php artisan test` | 38 pruebas aprobadas |
| Aserciones | 159 |
| Pruebas fallidas | 0 |
| `vendor/bin/pint --test` | 66 archivos aprobados |

**Resultado:** las pruebas automatizadas y la revisión de formato finalizaron correctamente.

# Integración continua con GitHub Actions

Se corrigió el workflow de integración continua debido a que `composer validate --strict` fallaba por la restricción exacta de versión de Laravel Sanctum.

Los cambios se realizaron en la rama `fix/composer-validation` y se incorporaron a `main` mediante el Pull Request #1.

**Commit:** `30dab1d` - arreglar compatibilidades.

# Validación en GitHub Actions

El workflow se ejecutó correctamente después de integrar la corrección.

| Trabajo | Resultado |
|---|---|
| Laravel quality checks | Aprobado |
| Validación de Composer | Aprobada |
| Instalación de dependencias PHP | Aprobada |
| Instalación de dependencias frontend | Aprobada |
| Formato PHP con Pint | Aprobado |
| Construcción de recursos frontend | Aprobada |
| Pruebas automatizadas | Aprobadas |
| Docker image build | Aprobado |

**Resultado:** ambos trabajos de integración continua finalizaron correctamente. La configuración de Composer, las pruebas automatizadas y la construcción de la imagen Docker fueron verificadas por GitHub Actions.

# 7. Despliegue y conexión con Neon

Se configuró el backend para ejecutarse en Render utilizando PostgreSQL alojado en Neon.

# Configuración

- Servicio de Render: `greencycle-api`.
- Aplicación: GreenCycle.
- Base de datos: PostgreSQL en Neon.
- Conexión mediante la variable de entorno `DB_URL`.
- Configuración SSL mediante `DB_SSLMODE=require`.
- Extensión `pdo_pgsql` instalada en Docker.
- FrankenPHP y Caddy configurados para ejecutar Laravel.

El script `scripts/render-start.sh` ejecuta las tareas de preparación, las migraciones con `php artisan migrate --force` y el inicio del servidor.

# Validación en producción

- Las 13 migraciones finalizaron correctamente en Neon.
- Se ejecutaron los seeders de tipos de semillas y artículos.
- El endpoint `/up` respondió correctamente.
- El backend quedó conectado a la base de datos de producción.

**Resultado:** backend desplegado en Render y conectado a Neon.

# 8. Verificaciones funcionales y programador de tareas

# Pruebas de la API en producción

Se realizaron pruebas mediante Postman para comprobar:

- Registro, inicio y cierre de sesión.
- Consulta de artículos e inventario.
- Creación y consulta de árboles.
- Cuidado de árboles y período de enfriamiento.
- Actualización de árboles.
- Compras y validación de saldo insuficiente.
- Restricción de uso de artículos sin inventario.
- Aplicación de fertilizante, agua especial y protector solar.
- Restricción de cosecha de árboles inmaduros.
- Cosecha de árboles maduros y entrega de recompensas.
- Restricción de acceso a árboles pertenecientes a otros usuarios.

Las respuestas observadas fueron coherentes con las reglas del backend.

# Programador de tareas

Se comprobó el registro de `trees:decay` mediante `php artisan schedule:list`.

- El comando aparece registrado correctamente.
- Su frecuencia es de un minuto.
- La configuración está en `bootstrap/app.php`, mediante `everyMinute()`.

Durante la comprobación local se utilizó temporalmente `CACHE_STORE=file`, debido a que la configuración local utiliza caché en base de datos y no había un servidor PostgreSQL local disponible.

**Estado en Render:** la tarea está registrada en Laravel, pero no existe un proceso externo configurado para invocar automáticamente el programador en producción. Su ejecución automática queda pendiente de configurar, considerando las limitaciones del servicio gratuito de Render.

No se ejecutó manualmente `trees:decay` en producción para evitar alterar la salud de los árboles de demostración.

# 9. Limpieza y preparación de la cuenta demo

Después de completar las pruebas funcionales, se eliminaron las cuentas anteriores y sus registros asociados en Neon para dejar una base de datos de demostración limpia.

Se conservaron las tablas, los tipos de semillas y los artículos de la tienda.

# Cuenta actual

- **Nombre:** Usuario Demo.
- **ID:** 4.
- **Correo:** greencycle.demo@gmail.com.
- **Saldo:** 100 monedas.
- **Inventario:** vacío.
- **Contraseña:** generada aleatoriamente y guardada fuera del repositorio.

# Árboles de demostración

| Árbol | ID | Nivel | Salud | Progreso | Estado |
|---|---:|---:|---:|---:|---|
| Roble Demo | 6 | 0 | 100 | 0 | ACTIVE |
| Cerezo Maduro Demo | 7 | 10 | 100 | 0 | MATURE |

# Verificaciones finales

- Existe una sola cuenta de usuario.
- La cuenta demo tiene 100 monedas.
- Los dos árboles pertenecen a la cuenta demo.
- Se conservan los tres tipos de semillas.
- Se conservan los tres artículos de la tienda.
- La contraseña no está incluida en el repositorio ni en este documento.

Estado final: cuenta demo preparada para la presentación. El Cerezo permanece maduro y disponible para demostrar la cosecha; el Roble permanece activo para demostrar su cuidado. No se realizaron nuevas operaciones que modificaran estos datos después de la limpieza.