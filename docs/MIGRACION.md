# Registro de migración - GreenCycle

## Información general

- **Proyecto:** GreenCycle
- **Nuevo repositorio:** GreenCycle_3
- **Fecha de inicio de la migración:** 2 de diciembre de 2026
- **Framework:** Laravel 13
- **Autenticación:** Laravel Sanctum 4.3.3

## 1. Preparación del nuevo repositorio

Se creó el repositorio GreenCycle_3 a partir del template oficial del curso.

Se conservaron los archivos de infraestructura del template, incluyendo:

- Dockerfile
- Caddyfile
- render.yaml
- scripts/render-start.sh
- .github/workflows/ci.yml
- .env.example

Se instaló Laravel Sanctum y se actualizaron las dependencias de Composer.

Se ejecutó `composer audit` y el resultado fue:
- No security vulnerability advisories found.

También se creó el archivo `.env` local y se generó correctamente la clave de aplicación.

Las pruebas iniciales del template finalizaron correctamente:
- 2 pruebas aprobadas.
- 3 aserciones.

## 2. Primer bloque: migración de modelos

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

### Relaciones principales

- User tiene muchos Tree, Purchase e Inventory.
- SeedType tiene muchos Tree.
- Tree pertenece a User y SeedType.
- Tree tiene muchos ActiveEffect.
- ActiveEffect pertenece a Tree e Item.
- IdempotencyKey pertenece a User.
- Inventory pertenece a User e Item.
- Item tiene muchos Inventory, Purchase y ActiveEffect.
- Purchase pertenece a User e Item.

### Decisiones técnicas

- Se conservaron los atributos modernos `#[Fillable]` y `#[Hidden]` del modelo User del template.
- Se incorporó `HasApiTokens` para utilizar Laravel Sanctum.
- Se mantuvo `coins` como atributo convertido a entero, sin agregarlo a la asignación masiva.
- Se conservaron las relaciones Eloquent del backend original.
- Se mantuvieron las conversiones de tipos numéricos, booleanos y fechas mediante `casts()`.
- No se reemplazaron archivos de infraestructura del template.

## 3. Estado del bloque

**Estado:** archivos incorporados y presencia verificada.

**Archivos migrados:** 8 modelos.

**Pendiente de validación:**
- Revisar las migraciones de base de datos.
- Comprobar las relaciones con las tablas correspondientes.
- Ejecutar pruebas de integración después de incorporar el resto del backend.

Este registro se actualizará después de cada bloque significativo de migración.

## 4. Segundo bloque: migración de base de datos

Se incorporaron las diez migraciones adicionales del backend original, conservando las tres migraciones del template.

### Tablas y modificaciones incorporadas

- `personal_access_tokens`: tokens de autenticación de Sanctum.
- `seed_types`: tipos de semillas y recompensas.
- `trees`: árboles y sus relaciones con usuarios y semillas.
- `update_trees_table_sprint_2`: campos de último cuidado y cosecha.
- `add_coins_to_users_table`: saldo de monedas de cada usuario.
- `items`: artículos disponibles en la tienda.
- `inventories`: artículos y cantidades por usuario.
- `purchases`: historial de compras.
- `active_effects`: efectos aplicados a los árboles.
- `idempotency_keys`: control de solicitudes repetidas.

### Decisiones técnicas

- Se conservaron las migraciones originales de `users`, `cache` y `jobs` del template.
- Se mantuvo el orden cronológico de las migraciones.
- Se conservaron las claves foráneas y sus reglas de eliminación.
- Se mantuvieron las restricciones únicas de inventario e idempotencia.
- No se modificó la estructura original de las migraciones.

### Estado del bloque

**Estado:** 13 migraciones presentes y ordenadas.

**Pendiente de validación:**
- Ejecutar las migraciones en SQLite.
- Comprobar la creación de todas las tablas.
- Verificar que las claves foráneas se resuelvan correctamente.

### Resultado de validación

Se ejecutó `php artisan migrate:fresh` utilizando SQLite en memoria.

**Resultado:** las 13 migraciones finalizaron correctamente, sin errores.

Se confirmó que:
- Las tablas se crean en el orden esperado.
- Las claves foráneas y restricciones definidas no impiden la ejecución.
- La migración de Sanctum funciona correctamente.
- No fue necesario modificar las migraciones originales.

**Estado del segundo bloque:** completado y validado en SQLite.

## 5. Tercer bloque: migración de la API y lógica de aplicación

Se incorporaron los componentes de la API del backend original:

### Controladores
- AuthController: registro, inicio y cierre de sesión.
- TreeController: consulta, creación, actualización, cuidado y cosecha de árboles.
- ShopController: consulta de artículos, compras e inventario.
- ItemController: aplicación de artículos sobre los árboles e idempotencia.

### Validaciones y respuestas
- LoginRequest y RegisterRequest.
- StoreTreeRequest y UpdateTreeRequest.
- UserResource y TreeResource.

### Autorización
- Se incorporó TreePolicy para controlar el acceso a los árboles.
- Se conserva la restricción de que cada usuario solo pueda consultar y modificar sus propios árboles.
- Se aprovecha el descubrimiento automático de políticas de Laravel.

### Rutas y configuración
- Se incorporó routes/api.php.
- Se habilitó la carga de rutas API en bootstrap/app.php.
- Se conservaron las configuraciones del template para Render, proxies, errores JSON y ruta de salud /up.
- Se configuró la ejecución de trees:decay cada minuto.

### Deterioro automático
Se incorporó el comando DecayTrees, que reduce la salud de los árboles activos en 20 puntos por minuto, respeta los efectos de protección y marca como DEAD los árboles cuya salud llega a cero.

### Validaciones realizadas
- La sintaxis de bootstrap/app.php fue comprobada con php -l.
- php artisan route:list reconoció correctamente las rutas.
- Se verificó la conservación de la ruta principal del template y de la ruta de salud /up.

**Estado del tercer bloque:** archivos incorporados y rutas reconocidas. Pendiente de pruebas funcionales de la API y del scheduler.

## 6. Cuarto bloque: fábricas y seeders

Se migraron las fábricas:
- SeedTypeFactory.
- TreeFactory.
- Se conservó UserFactory del template, que ya incluía el campo coins.

Se incorporaron los seeders:
- SeedTypeSeeder: registra Roble, Cerezo y Pino.
- ItemSeeder: registra Fertilizante, Agua especial y Protector solar.
- DatabaseSeeder: crea el usuario de prueba test@example.com y ejecuta los dos seeders anteriores.

### Validaciones realizadas

Se ejecutó `php artisan migrate:fresh --seed` utilizando SQLite en memoria.

Resultado:
- Las 13 migraciones finalizaron correctamente.
- SeedTypeSeeder se ejecutó correctamente.
- ItemSeeder se ejecutó correctamente.
- No se modificó ninguna base de datos persistente.
- Se eliminaron las variables temporales de entorno utilizadas para la prueba.

**Estado del cuarto bloque:** completado y validado con SQLite.

## 7. Quinto bloque: pruebas automatizadas

Se migraron las pruebas de funcionalidades:
- ItemUseTest.
- ShopTest.
- TreeCareTest.
- TreeDecayTest.
- TreeHarvestTest.

Se conservaron las pruebas del template:
- ExampleTest.
- HomePageTest.

Durante la primera ejecución se detectó que el controlador base del template no incluía el trait AuthorizesRequests. Se incorporó para recuperar el funcionamiento de las autorizaciones utilizadas por TreeController.

### Validación

Se ejecutó `php artisan test`.

Resultado:
- 38 pruebas aprobadas.
- 159 aserciones.
- 0 pruebas fallidas.

**Estado del quinto bloque:** completado y validado.

## 8. Sexto bloque: preparación para despliegue

Se revisó y preparó la configuración del backend para su despliegue en Render con PostgreSQL en Neon.

### Configuración verificada

- PostgreSQL está configurado como conexión disponible en Laravel.
- `DB_URL` permite configurar la conexión mediante una variable de entorno.
- `DB_SSLMODE=require` permite exigir conexión SSL.
- Docker instala la extensión `pdo_pgsql`.
- FrankenPHP y Caddy están configurados para ejecutar Laravel en Render.
- El script de inicio ejecuta las migraciones con `php artisan migrate --force`.
- La migración de usuarios incluye la tabla `sessions`.
- Las migraciones existentes incluyen las tablas de caché y trabajos.

### Ajustes realizados

- Se cambió el nombre del servicio de Render a `greencycle-api`.
- Se actualizó el nombre de la aplicación a `GreenCycle`.
- Se eliminó la creación automática del usuario de prueba del seeder principal.
- Los seeders de tipos de semillas y artículos utilizan `updateOrCreate` para evitar duplicados al ejecutarse nuevamente.
- Se aplicaron las correcciones de formato detectadas por Laravel Pint.

### Validación

Se ejecutaron nuevamente las pruebas automatizadas:

- 38 pruebas aprobadas.
- 159 aserciones.
- 0 pruebas fallidas.
- Laravel Pint: 66 archivos aprobados.

**Estado del sexto bloque:** configuración local revisada y validada. Pendiente conectar Neon y desplegar en Render.

## 9. Séptimo bloque: conexión y carga inicial en Neon

Se creó el proyecto PostgreSQL en Neon y se conectó al backend desplegado en Render mediante la variable `DB_URL`.

**Resultado de las migraciones:**
- Las 13 migraciones finalizaron correctamente en producción.
- Se crearon las tablas y relaciones de la base de datos.
- La aplicación respondió correctamente en el endpoint `/up`.

**Carga de datos iniciales:**
- Se ejecutó `php artisan db:seed --force` desde el proyecto local, conectado directamente a Neon.
- `SeedTypeSeeder`: ejecutado correctamente (Roble, Cerezo y Pino).
- `ItemSeeder`: ejecutado correctamente (Fertilizante, Agua especial y Protector solar).
- Los seeders utilizan `updateOrCreate()` para evitar duplicados.

**Resultado:** backend desplegado y conectado a Neon, migraciones y seeders ejecutados correctamente.

## 10. Corrección de respuesta al plantar árboles y pruebas

Se identificó que la respuesta inmediata al plantar un árbol devolvía valores `null` en los atributos `level`, `health`, `progress` y `status`, aunque la base de datos almacenaba correctamente sus valores predeterminados.

**Corrección:** se actualizó el modelo después de guardarlo mediante `$tree->refresh()->load('seedType')`, para que `TreeResource` recibiera los valores persistidos.

**Verificaciones locales:**
- `php artisan test`: 38 pruebas aprobadas, 159 aserciones.
- `vendor/bin/pint --test`: 66 archivos aprobados.

**Pruebas realizadas en Render:**
- Registro, inicio y cierre de sesión.
- Consulta de tienda e inventario.
- Creación y consulta de árboles.
- Cuidado de árboles y validación del período de enfriamiento.
- Actualización de árboles.
- Validación de compras y saldo insuficiente.
- Restricción de uso de artículos sin inventario.
- Restricción de cosecha de árboles inmaduros.

Las respuestas observadas fueron coherentes con las reglas del backend.

**Pendiente:** verificar en producción la corrección de la respuesta al plantar un árbol y preparar datos de demostración para compras, uso de artículos y cosecha.

## 11. Verificación del programador de tareas

Se verificó el registro de las tareas programadas mediante `php artisan schedule:list`.

**Resultado:**
- El comando `trees:decay` aparece registrado correctamente.
- Su frecuencia está configurada para ejecutarse cada minuto.
- La configuración se encuentra en `bootstrap/app.php`, mediante `everyMinute()`.

Durante la comprobación local fue necesario establecer temporalmente
`CACHE_STORE=file`, debido a que la configuración local utiliza el
almacenamiento de caché en base de datos y no hay un servidor PostgreSQL
local disponible.

**Estado en Render:**
- La tarea está registrada en Laravel.
- Todavía no se ha configurado un proceso externo que invoque el programador
  automáticamente en producción.
- La ejecución automática queda pendiente de definir, considerando las
  limitaciones del servicio gratuito de Render.

No se ejecutó manualmente `trees:decay` en producción para evitar modificar
la salud de los árboles existentes en Neon.

## 12. Cuenta de demostración y pruebas funcionales

Se creó directamente en Neon una cuenta independiente para facilitar la
demostración del backend al profesor.

**Cuenta de demostración:**
- Nombre: Usuario Demo.
- Correo: greencycle.demo@gmail.com.
- ID de usuario: 3.
- Saldo inicial: 100 monedas.
- Inventario inicial: vacío.
- Contraseña: configurada por la responsable del proyecto y no incluida
  en este documento.

**Árboles creados:**
- ID 4 – Roble Demo: nivel 0, salud 100, progreso 0 y estado ACTIVE.
- ID 5 – Cerezo Maduro Demo: nivel 10, salud 100, progreso 0 y estado MATURE.

**Pruebas realizadas en producción:**
- Inicio de sesión: correcto.
- Consulta de árboles: devuelve los dos árboles de la cuenta.
- Consulta de inventario: devuelve una colección vacía.
- Cuidado del Roble Demo: correcto; el progreso aumentó de 0 a 1.
- Cosecha del Cerezo Maduro Demo: correcta; entregó 70 monedas.
- Saldo después de la cosecha: 170 monedas.
- Estado del Cerezo después de la cosecha: HARVESTED.

**Resultado:** la cuenta de demostración quedó creada y se verificaron
correctamente las operaciones de autenticación, consulta, cuidado y cosecha
en producción. Los árboles de prueba de otros usuarios no fueron modificados.


## 12. Limpieza y preparación de la cuenta demo

Se eliminaron las cuentas de prueba anteriores y sus registros asociados en Neon, conservando las tablas, los tipos de semillas y los artículos de la tienda.

Se creó una única cuenta demo:
- Usuario: Usuario Demo (ID 4).
- Correo: greencycle.demo@gmail.com.
- Saldo inicial: 100 monedas.
- Árbol Roble Demo (ID 6): ACTIVE, nivel 0.
- Árbol Cerezo Maduro Demo (ID 7): MATURE, nivel 10.

**Verificaciones realizadas:**
- Existe una sola cuenta de usuario.
- La cuenta tiene 100 monedas.
- Los dos árboles pertenecen a la cuenta demo.
- Se conservan los 3 tipos de semillas.
- Se conservan los 3 artículos de la tienda.

La contraseña de la cuenta demo se generó de forma aleatoria y se guardó fuera del repositorio.
