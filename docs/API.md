# GreenCycle API

# 1. Información general

API REST del proyecto GreenCycle, desarrollada con Laravel y Laravel Sanctum.

URL base de producción:

`https://greencycle-api-331s.onrender.com/api`

Formato: JSON

Autenticación: Bearer Token mediante Laravel Sanctum.

Las rutas protegidas requieren el encabezado:

```http
Authorization: Bearer {access_token}
Accept: application/json
```

Las rutas de registro e inicio de sesión son públicas.

# 2. Resumen de endpoints

| Método | Ruta | Autenticación | Descripción |
|---|---|---|---|
| POST | `/register` | No | Registrar usuario |
| POST | `/login` | No | Iniciar sesión |
| POST | `/logout` | Sí | Cerrar sesión |
| GET | `/trees` | Sí | Listar árboles del usuario |
| GET | `/trees/{tree}` | Sí | Consultar un árbol |
| POST | `/trees` | Sí | Plantar un árbol |
| PUT | `/trees/{tree}` | Sí | Actualizar un árbol |
| PATCH | `/trees/{tree}` | Sí | Actualizar parcialmente un árbol |
| POST | `/trees/{tree}/care` | Sí | Cuidar un árbol |
| POST | `/trees/{tree}/harvest` | Sí | Cosechar un árbol |
| GET | `/items` | Sí | Consultar artículos de la tienda |
| POST | `/items/{item}/purchase` | Sí | Comprar artículos |
| GET | `/inventory` | Sí | Consultar inventario |
| POST | `/trees/{tree}/items/{item}/use` | Sí | Utilizar un artículo en un árbol |

# 3. Autenticación

# 3.1 Registrar usuario

**POST** `/register`

Registra un usuario y genera un token de acceso.

Body:

```json
{
    "name": "Usuario Demo",
    "email": "demo@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

Validaciones:

| Campo | Reglas |
|---|---|
| `name` | Obligatorio, texto, máximo 255 caracteres |
| `email` | Obligatorio, correo válido, máximo 255 caracteres y único |
| `password` | Obligatorio, mínimo 8 caracteres y debe coincidir con `password_confirmation` |
| `password_confirmation` | Confirmación de contraseña requerida |

Respuesta exitosa — 201 Created:

```json
{
    "user": {
        "id": 1,
        "name": "Usuario Demo",
        "email": "demo@example.com"
    },
    "access_token": "TOKEN_GENERADO",
    "token_type": "Bearer"
}
```

# 3.2 Iniciar sesión

POST `/login`

Verifica las credenciales y genera un token de acceso.

Body:

```json
{
    "email": "demo@example.com",
    "password": "password123"
}
```

Validaciones:

| Campo | Reglas |
|---|---|
| `email` | Obligatorio y debe ser un correo válido |
| `password` | Obligatorio y de tipo