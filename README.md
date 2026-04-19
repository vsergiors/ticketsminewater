# 💧 Minewater — Sistema de Soporte con Tickets

Sistema completo de soporte para servidores Minecraft. Hecho en PHP puro + Supabase como backend.

---

## 📁 Estructura de archivos

```
minewater/
├── config.php   → Credenciales Supabase + helpers
├── api.php      → Todos los endpoints AJAX
├── index.php    → Login / Registro
├── app.php      → Aplicación principal (SPA)
└── README.md    → Esta guía
```

---

## 🔧 1. Crear proyecto en Supabase

1. Ve a [https://supabase.com](https://supabase.com) y crea una cuenta.
2. Haz clic en **"New Project"**, pon un nombre (ej: `minewater`) y crea.
3. Espera a que se aprovisione (~1 minuto).
4. Ve a **Settings → API** y copia:
   - `URL` → `SUPABASE_URL`
   - `anon public` → `SUPABASE_ANON_KEY`
   - `service_role` (¡mantenla secreta!) → `SUPABASE_SERVICE_KEY`

---

## 🗄️ 2. Crear las tablas en Supabase

Ve a **SQL Editor** y ejecuta este script completo:

```sql
-- ═══════════════════════════════════
--  MINEWATER — Schema completo
-- ═══════════════════════════════════

-- Perfiles de usuario (vinculados a auth.users)
CREATE TABLE profiles (
  id         UUID PRIMARY KEY REFERENCES auth.users(id) ON DELETE CASCADE,
  email      TEXT UNIQUE NOT NULL,
  username   TEXT NOT NULL,
  role       TEXT NOT NULL DEFAULT 'user'
             CHECK (role IN ('user','soporte','mod','admin','coowner','owner')),
  created_at TIMESTAMPTZ DEFAULT NOW()
);

-- Categorías de tickets
CREATE TABLE categories (
  id         SERIAL PRIMARY KEY,
  name       TEXT NOT NULL UNIQUE,
  created_at TIMESTAMPTZ DEFAULT NOW()
);

-- Insertar categorías por defecto
INSERT INTO categories (name) VALUES ('General'), ('Reporte de bug'), ('Apelación de ban'), ('Compras / Donaciones'), ('Sugerencias');

-- Tickets
CREATE TABLE tickets (
  id             SERIAL PRIMARY KEY,
  user_id        UUID NOT NULL REFERENCES profiles(id),
  title          TEXT NOT NULL,
  category       TEXT NOT NULL DEFAULT 'General',
  description    TEXT NOT NULL,
  status         TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open','closed')),
  claimed_by     UUID REFERENCES profiles(id),
  closed_by      UUID REFERENCES profiles(id),
  close_reason   TEXT,
  skip_rating    BOOLEAN DEFAULT FALSE,
  rating         INT CHECK (rating BETWEEN 1 AND 5),
  rating_comment TEXT,
  closed_at      TIMESTAMPTZ,
  created_at     TIMESTAMPTZ DEFAULT NOW()
);

-- Mensajes del ticket
CREATE TABLE messages (
  id         SERIAL PRIMARY KEY,
  ticket_id  INT NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
  user_id    UUID REFERENCES profiles(id),
  content    TEXT NOT NULL,
  is_system  BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMPTZ DEFAULT NOW()
);

-- Transcripciones (solo staff puede leer)
CREATE TABLE transcripts (
  id             SERIAL PRIMARY KEY,
  ticket_id      INT UNIQUE REFERENCES tickets(id) ON DELETE CASCADE,
  closed_by      UUID REFERENCES profiles(id),
  content        TEXT NOT NULL,
  skip_rating    BOOLEAN DEFAULT FALSE,
  rating         INT,
  rating_comment TEXT,
  created_at     TIMESTAMPTZ DEFAULT NOW()
);
```

---

## 🔒 3. Configurar Row Level Security (RLS)

Ejecuta en **SQL Editor**:

```sql
-- Activar RLS en todas las tablas
ALTER TABLE profiles   ENABLE ROW LEVEL SECURITY;
ALTER TABLE tickets    ENABLE ROW LEVEL SECURITY;
ALTER TABLE messages   ENABLE ROW LEVEL SECURITY;
ALTER TABLE categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE transcripts ENABLE ROW LEVEL SECURITY;

-- ── profiles: Service role tiene acceso total (usamos service key en PHP)
-- No necesitamos políticas para el cliente porque todo va por el backend

-- Política permisiva para service_role (ya tiene bypass automático)
-- Políticas para anon/authenticated (lectura básica para el propio usuario)
CREATE POLICY "profiles_own" ON profiles FOR SELECT
  USING (id = auth.uid());
CREATE POLICY "profiles_insert" ON profiles FOR INSERT
  WITH CHECK (id = auth.uid());
```

> **Nota:** Como usamos `service_role` en el backend PHP para todas las operaciones, las políticas RLS no bloquearán nada. Pero actívalas igualmente como buena práctica.

---

## 👑 4. Crear el primer Owner

1. Primero, regístrate normalmente en la web (se crea con rol `user`).
2. Ve a Supabase → **Table Editor → profiles**.
3. Encuentra tu usuario y edita el campo `role` a `owner`.
4. ¡Ya eres Owner! Desde el panel puedes cambiar roles a los demás.

---

## ⚙️ 5. Configurar `config.php`

Abre `config.php` y reemplaza:

```php
define('SUPABASE_URL',         'https://TU_PROYECTO.supabase.co');
define('SUPABASE_ANON_KEY',    'tu_anon_key');
define('SUPABASE_SERVICE_KEY', 'tu_service_role_key');
```

---

## 🚀 6. Subir al servidor

Requisitos del servidor:
- PHP 8.0+
- `allow_url_fopen = On` (para que `file_get_contents` pueda hacer peticiones HTTP)
- HTTPS recomendado

Sube los 4 archivos PHP a tu hosting y accede a `index.php`.

---

## 🎭 Jerarquía de roles

| Rol       | Ver tickets | Responder | Reclamar | Cerrar | Panel | Cambiar roles | Cambiar contraseñas |
|-----------|:-----------:|:---------:|:--------:|:------:|:-----:|:-------------:|:-------------------:|
| 👤 User    | Solo suyos  | ✅ | ❌ | ❌ | ❌ | ❌ | Solo la suya |
| 🎧 Soporte | Todos       | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| 🛡️ Mod     | Todos       | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| ⚡ Admin   | Todos       | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ |
| 💎 Co-Owner| Todos       | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| 👑 Owner   | Todos       | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |

---

## ✨ Funcionalidades

- **Login / Registro** con email y contraseña vía Supabase Auth
- **Mensajes en tiempo real** sin recargar (polling cada 3 segundos)
- **Rango visible** antes del nombre en cada mensaje
- **Reclamar ticket** → cualquier staff puede reclamarlo; se notifica automáticamente
- **Cierre de ticket** → obligatorio poner motivo; opción de saltar valoración
- **Valoración** → al cerrar, el usuario recibe un popup para puntuar (1-5 ⭐)
- **Transcripciones** → al cerrar se genera automáticamente, visible solo para staff
- **Panel de administración** → categorías, estadísticas, gestión de usuarios
- **Cambio de rol** → Co-Owner/Owner pueden cambiar roles desde el panel de usuarios
- **Cambio de contraseña** → todos pueden cambiar la suya; Co-Owner/Owner pueden cambiarla a cualquiera

---

## 🐛 Solución de problemas

---

### ❌ Error: "Credenciales incorrectas" aunque la contraseña sea correcta

Esto pasa cuando el correo no está confirmado. Por defecto Supabase pide confirmar el email antes de dejar entrar.

**Cómo desactivar esa confirmación:**
1. Ve a tu proyecto en Supabase
2. Menú izquierdo → **Authentication** → **Providers**
3. Haz clic en **Email**
4. Desactiva la opción **"Confirm email"**
5. Guarda

A partir de ahí los usuarios podrán entrar sin confirmar nada.

---

### ❌ Error: "Perfil no encontrado" al hacer login

El usuario existe en el sistema de autenticación pero no en la tabla `profiles`. Esto puede pasar si el registro falló a medias.

**Cómo arreglarlo:**
1. Ve a Supabase → **Authentication** → **Users**
2. Busca tu usuario y copia su **ID** (es un código largo tipo `a1b2c3...`)
3. Ve a **Table Editor** → tabla **profiles**
4. Haz clic en **Insert row** y rellena:
   - `id` → el ID que copiaste
   - `email` → tu correo
   - `username` → el nombre que quieras
   - `role` → `user` (o `owner` si eres tú)
5. Guarda e intenta entrar de nuevo

---

### ❌ Los mensajes no aparecen solos, hay que recargar la página

El sistema actualiza los mensajes automáticamente cada 3 segundos. Si no funciona, es porque tu servidor no puede conectarse a Supabase.

**Cómo comprobarlo:**
- Abre las herramientas de desarrollador del navegador (F12) → pestaña **Console**
- Si ves errores rojos con `api.php` o `Failed to fetch`, el problema está en el servidor PHP
- Algunos hostings baratos bloquean que PHP se conecte a páginas externas

**Solución:** Contacta a tu hosting y pídeles que activen `allow_url_fopen` en PHP, o que permitan conexiones salientes a `*.supabase.co`.

---

### ❌ La página se queda en blanco o da error 500

Significa que hay un error en PHP que no se está mostrando.

**Cómo ver el error real:**
1. Abre `config.php` y añade estas dos líneas al principio del archivo:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```
2. Recarga la página — ahora verás el error exacto
3. Cuando lo soluciones, quita esas dos líneas

---

### ❌ No puedo cambiar roles desde el panel de usuarios

Solo los roles **Co-Owner** y **Owner** pueden cambiar roles. Si ves el panel pero no puedes hacer cambios, comprueba que tu rol en la tabla `profiles` sea realmente `coowner` u `owner` (en minúsculas y sin tildes, exactamente así).

---

### ❌ La primera vez no hay ningún Owner

Normal, todos los registros nuevos son `user` por defecto.

**Cómo hacerte Owner la primera vez:**
1. Regístrate en la web normalmente
2. Ve a Supabase → **Table Editor** → tabla **profiles**
3. Encuentra tu fila y haz clic en el lápiz para editar
4. Cambia el campo `role` de `user` a `owner`
5. Guarda — ya puedes gestionar todo desde el panel
