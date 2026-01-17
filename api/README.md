

Esta es una guía pensada para alguien que llega a revisar la prueba en otro computador con **XAMPP**. En pocos pasos tendrás el **backend** y el **frontend** funcionando.

---

## Requisitos
- XAMPP (usaremos **MySQL** y opcionalmente **Apache**). 
- PHP (viene con XAMPP). 
- Este proyecto en una carpeta accesible (por ejemplo `C:\xampp\htdocs\api` si usas Apache, o cualquier carpeta si usas el servidor embebido de PHP).

---

## 1) Configurar base de datos
1. Asegúrate de que **MySQL** esté encendido en el panel de XAMPP.
2. Revisa la configuración de conexión en `api/config/config.php`:
   - Cambia `user` y `pass` si tu MySQL requiere contraseña.
   - Ajusta `host` o `port` si no usas `127.0.0.1:3306`.
3. Crear BD, tablas y datos de ejemplo:

```powershell
Push-Location "c:\Users\USUARIO\Desktop\Tecnologías Sinergiapunto3\api"
C:\xampp\php\php.exe tools\setup.php
```

Esto crea la BD `pacientes_db` y deja datos iniciales.

Opcional (cambiar clave del admin a algo conocido):

```powershell
Push-Location "c:\Users\USUARIO\Desktop\Tecnologías Sinergiapunto3\api"
C:\xampp\php\php.exe tools\reset_admin.php admin123
```

Credenciales de demo: **admin@demo.com / admin123**

---

## 2A) Arrancar con servidor embebido de PHP (simple y rápido)
1. Abrir una terminal y levantar el backend:

```powershell
Push-Location "c:\Users\USUARIO\Desktop\Tecnologías Sinergiapunto3\api"
C:\xampp\php\php.exe -S localhost:8081 index.php
```

2. Comprobar salud:

```
http://localhost:8081/api/health
```

Debería responder `{ "status": "ok" }`.

3. Abrir el frontend:

```
http://localhost:8081/public/index.html
```

4. Iniciar sesión: `admin@demo.com / admin123`

Mientras la terminal esté abierta, el servidor estará activo.

---

## 2B) Arrancar con Apache de XAMPP (si prefieres)
1. Copia esta carpeta `api/` dentro de `C:\xampp\htdocs\api`.
2. Asegúrate de que Apache tenga `mod_rewrite` habilitado. 
3. En este proyecto existe `api/.htaccess` para que Apache enruté a `index.php`.
4. Enciende **Apache** y **MySQL** en XAMPP.
5. Verifica salud:

```
http://localhost/api/health
```

6. Abre el frontend:

```
http://localhost/api/public/index.html
```

7. Inicia sesión: `admin@demo.com / admin123`.

---

## 3) Cosas útiles
- Cambiar clave del admin: `tools/reset_admin.php <nuevaClave>`.
- Mensajes y validaciones son “humanos”, orientados a claridad.
- Si el puerto `8081` está ocupado, prueba `8001` y actualiza la URL al abrir el navegador.
- Si la contraseña de MySQL no es vacía, recuerda ajustar `pass` en `config/config.php`.

---

## 4) ¿Qué revisar?
- CRUD de pacientes: crear, editar, borrar.
- Paginación y búsqueda en la tabla.
- Subida opcional de foto.
- Catálogos (departamentos, municipios, géneros, tipos de documento).

---

## 5) Problemas comunes
- `ERR_CONNECTION_REFUSED`: el servidor no está levantado o el puerto cambió. Revisa que la terminal con el servidor esté abierta.
- `No autorizado (401)`: inicia sesión nuevamente; el token expira.
- Error de conexión a MySQL: valida `user/pass/host/port` en `config/config.php` y que MySQL esté encendido.

---

Listo. Con esto deberías tener todo funcionando en minutos. Si quieres, puedes correr tests con `composer install` y `vendor\bin\phpunit`.
