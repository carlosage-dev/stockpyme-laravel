# StockPyme · versión Laravel

[![Ver la demo](https://img.shields.io/badge/Ver%20la%20demo-online-2563EB?style=for-the-badge)](https://stockpyme-laravel.onrender.com)
![Tests](https://github.com/carlosage-dev/stockpyme-laravel/actions/workflows/tests.yml/badge.svg)

Aplicación web para que una pequeña empresa lleve su **almacén, ventas y compras**: productos con stock mínimo, movimientos de entrada y salida, presupuestos, pedidos, facturas en PDF e informes.

Es la versión en **Laravel** de [StockPyme](https://github.com/carlosage-dev/stockpyme), que hice primero en PHP sin framework. Aquí el framework se encarga del login, las rutas, la validación y la base de datos, y el código queda más corto y más fácil de leer.

![Inicio de StockPyme](docs/capturas/02-inicio.png)

---

## Demo online

**👉 [stockpyme-laravel.onrender.com](https://stockpyme-laravel.onrender.com)**

- En el login hay dos botones para entrar con un clic: **Administrador** o **Empleado**.
- Puedes cambiar lo que quieras. La demo **se reinicia sola** cuando lleva un rato sin visitas y los datos vuelven a empezar.
- Está en el plan gratuito de [Render](https://render.com): si nadie la ha abierto en los últimos 15 minutos, **la primera visita tarda alrededor de 1 minuto** en arrancar.
- Los dos usuarios de prueba no se pueden cambiar ni borrar (así el siguiente visitante siempre puede entrar). Si quieres probar la gestión de usuarios, crea uno nuevo.

---

## Capturas

| | |
|---|---|
| ![Login con los usuarios de prueba](docs/capturas/01-login.png) **Login** con los usuarios de prueba | ![Productos](docs/capturas/03-productos.png) **Productos**: stock, mínimo y aviso para pedir al proveedor |
| ![Importar Excel](docs/capturas/04-importar-excel.png) **Importar Excel**: se corrigen las filas con errores antes de guardar | ![Editor de presupuestos](docs/capturas/05-editor-presupuesto.png) **Editor** de presupuestos y pedidos |
| ![Pedido servido](docs/capturas/06-pedido-servido.png) **Pedido** servido y facturado | ![Recepción de una compra](docs/capturas/07-recepcion-compra.png) **Recepción** de un pedido a proveedor |
| ![Facturas](docs/capturas/08-facturas.png) **Facturas**: pendientes, vencidas y cobradas | ![PDF de una factura](docs/capturas/09-pdf-factura.png) **PDF** de una factura con el IVA desglosado |

![Informes con gráficos](docs/capturas/10-informes.png)

---

## Probarla con Docker (sin instalar PHP ni MySQL)

Solo necesitas [Docker Desktop](https://www.docker.com/products/docker-desktop/) abierto.

```bash
git clone https://github.com/carlosage-dev/stockpyme-laravel.git
cd stockpyme-laravel
docker compose up
```

La primera vez tarda unos minutos (descarga PHP, MariaDB y los paquetes). Cuando salga `StockPyme listo`, abre:

| Qué | Dirección |
|---|---|
| La aplicación | http://localhost:8000 |
| phpMyAdmin (ver las tablas) | http://localhost:8080 |

En la pantalla de login hay dos botones para entrar con un clic:

| Usuario | Email | Contraseña | Qué puede hacer |
|---|---|---|---|
| Administrador | admin@stockpyme.test | demo1234 | Todo |
| Empleado | empleado@stockpyme.test | demo1234 | No ve precios de compra, no toca productos ni compras, no gestiona usuarios |

Los datos de prueba traen también **datos de ejemplo**: un año de entradas y salidas (para que los gráficos de Informes tengan algo que enseñar), presupuestos en todos los estados y dos facturas, una cobrada y otra vencida. No cambian el stock: solo añaden historial.

Para probar el importador, en la carpeta [`ejemplos/`](ejemplos) hay dos Excel desordenados a propósito (filas vacías, precios con €, códigos repetidos…).

### Comandos útiles

```bash
docker compose up -d                                       # arrancar en segundo plano
docker compose up --build                                  # arrancar después de actualizar el código (rehace la imagen si ha cambiado algo de Docker)
docker compose down                                        # parar (los datos se guardan)
docker compose down -v                                     # parar y BORRAR la base de datos (vuelve a los datos de prueba)
docker compose exec app php artisan test                   # pasar los tests
docker compose exec app php artisan migrate:fresh --seed   # rehacer las tablas con los datos de prueba
docker compose exec app php artisan db:seed --class=EjemplosSeeder   # añadir solo los datos de ejemplo a una base de datos que ya tienes
```

---

## Cómo está hecha

- **Laravel 13** con **PHP 8.4**, vistas **Blade** y CSS propio (sin frameworks de CSS ni de JavaScript).
- **MariaDB 11.4** en Docker. Las 15 tablas se crean con **migraciones** y se rellenan con **seeders**.
- **Login propio** con `Auth::attempt`, máximo 5 intentos fallidos por minuto y dos roles (administrador y empleado) con un middleware `admin`.
- **Stock siempre cuadrado**: el stock solo cambia con movimientos de entrada o salida, dentro de una transacción, y una salida nunca deja el stock en negativo.
- **Excel** con [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet): el importador limpia los datos (precios con €, códigos en minúsculas, categorías sin tilde…), deja corregir las filas con errores antes de guardar y avisa de lo que va a cambiar. Las exportaciones llevan fórmulas, totales y filtros.
- **Fotos de producto** guardadas fuera de `public/`: solo se ven con la sesión iniciada.
- **Presupuestos y pedidos** con un editor que guarda lo que vas haciendo en la sesión (un borrador) hasta que pulsas "Guardar": líneas de producto, líneas libres (mano de obra, portes…) y observaciones, que se pueden reordenar. Los números (`PTTO-0001/2026`, `PED-0001/2026`) se dan dentro de una transacción para que nunca se repitan.
- **Servir pedidos** por partes: cada entrega es una salida de stock enlazada al pedido, y nunca sale más de lo que hay.
- **Compras** con el mismo editor (`PC-0001/2026`, a precio de compra). Desde el aviso de "bajo mínimo" se prepara solo el pedido a cada proveedor: repone hasta el doble del mínimo y descuenta lo que ya está pedido. Al **recibir la mercancía** (de una vez o en varias) cada línea es una entrada de stock enlazada al pedido.
- **Facturas** desde un pedido servido entero (un pedido = una factura, `FAC-0001/2026`). Copian el cliente, las líneas y los totales, no se cambian ni se borran, y piden el NIF y la dirección si el pedido no los tiene. Se ven pendientes, vencidas (se calcula con la fecha de vencimiento) o cobradas, y el cobro se puede deshacer.
- **Informes** con 4 gráficos de [Chart.js](https://www.chartjs.org) (entradas y salidas por mes, productos que más salen, valor del stock por categoría y presupuestos por estado), cada uno con sus datos en una tabla. El empleado ve el valor del stock a precio de venta.
- **PDF** con [laravel-dompdf](https://github.com/barryvdh/laravel-dompdf) a partir de una vista Blade. El de la factura desglosa el IVA por tipo y lleva la forma de pago (con el IBAN si es por transferencia). Los datos de la empresa (ficticia) que salen en él están en `config/empresa.php`.
- **Tests** con PHPUnit sobre SQLite en memoria (nunca tocan tus datos). GitHub los pasa solo en cada commit.
- **Docker**: imagen oficial `php:8.4-apache` + MariaDB + phpMyAdmin. Al arrancar crea el `.env`, las tablas y los datos de prueba.
- **Demo online** en Render con la misma imagen de Docker, pero con **SQLite** dentro del contenedor (Render no tiene MySQL gratis). Al arrancar borra todo y vuelve a cargar los datos de prueba y de ejemplo. Laravel se fía del proxy de Render (`trustProxies`) para que los enlaces vayan por https.

### Las tablas

Son las mismas 15 tablas (y 25 claves ajenas) que en la versión PHP. Aquí las crean las migraciones de `database/migrations`, y los `id` son `BIGINT`, que es lo que usa Laravel.

![Modelo relacional](docs/modelo-relacional.png)

### Dónde está cada cosa

| Carpeta | Qué hay |
|---|---|
| `routes/web.php` | Todas las direcciones de la aplicación |
| `app/Http/Controllers` | Lo que hace cada página |
| `app/Models` | Una clase por tabla, con sus relaciones |
| `app/Excel` | Importar y exportar Excel (limpieza de datos incluida) |
| `app/Documentos` | Presupuestos, pedidos, pedidos a proveedor y facturas: el editor, los cálculos (base, IVA y total) y el PDF |
| `config/empresa.php` | Los datos de la empresa que salen en los PDF |
| `database/migrations` | Cómo se crea cada tabla |
| `database/seeders` | Los datos de prueba (y los de ejemplo, en `EjemplosSeeder`) |
| `resources/views` | Las páginas (Blade) |
| `public/css/estilos.css` | El diseño |
| `public/js` | Los gráficos de Informes (Chart.js guardado aquí: funciona sin internet) y el visor de fotos |
| `tests` | Los tests |
| `ejemplos/` | Excel de prueba para el importador |
| `docker/` y `compose.yaml` | La configuración de Docker |
| `docs/` | Las capturas y el diagrama de las tablas |

---

## Publicar tu propia demo en Render (gratis)

1. Crea una cuenta en [Render](https://render.com) con tu GitHub.
2. **New → Web Service**, elige el repositorio, **Language: Docker** y el plan **Free**.
3. Añade estas variables de entorno:

| Variable | Valor | Para qué |
|---|---|---|
| `PORT` | `80` | Render manda las visitas al puerto 80, que es donde escucha Apache |
| `DB_CONNECTION` | `sqlite` | Base de datos en un archivo dentro del contenedor |
| `DEMO_REINICIAR` | `true` | Al arrancar borra todo y carga los datos de prueba; enseña el aviso de demo |
| `APP_ENV` | `production` | Modo producción |
| `APP_DEBUG` | `false` | Si algo falla, no enseña el código ni los datos internos |
| `TZ` | `Europe/Madrid` | Hora de España |

4. **Deploy**. Cada vez que hagas `git push`, Render vuelve a publicar la aplicación solo.

---

## Cómo se hizo

Paso a paso, en 6 fases, pasando cada parte de la versión PHP a Laravel:

| Fase | Qué incluye |
|---|---|
| 1 | Docker, base de datos (15 tablas), datos de prueba, login, roles y usuarios |
| 2 | Inventario: productos con foto, movimientos, importar y exportar Excel |
| 3 | Ventas: clientes, presupuestos, pedidos y PDF |
| 4 | Compras: proveedores, pedidos a proveedor y recepciones |
| 5 | Facturas e informes con gráficos |
| 6 | Demo online en Render |

---

Hecho por **Carlos Alberto García Espinoza** · 2.º DAW · 2026
