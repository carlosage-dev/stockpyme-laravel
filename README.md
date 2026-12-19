# StockPyme · versión Laravel

![Tests](https://github.com/carlosage-dev/stockpyme-laravel/actions/workflows/tests.yml/badge.svg)

Aplicación web para que una pequeña empresa lleve su **almacén, ventas y compras**: productos con stock mínimo, movimientos de entrada y salida, presupuestos, pedidos, facturas en PDF e informes.

Es la versión en **Laravel** de [StockPyme](https://github.com/carlosage-dev/stockpyme), que hice primero en PHP sin framework. Aquí el framework se encarga del login, las rutas, la validación y la base de datos, y el código queda más corto y más fácil de leer.

> 🚧 **En construcción: fase 5 de 6.** La aplicación ya está completa: login, roles, usuarios, inventario (productos con foto, movimientos e importar/exportar Excel), ventas (clientes, presupuestos, pedidos y facturas con su PDF), compras (proveedores, pedidos a proveedor y recepción de mercancía) e informes con gráficos. Falta la demo online.

| Fase | Qué incluye | Estado |
|---|---|---|
| 1 | Docker, base de datos (15 tablas), datos de prueba, login, roles y usuarios | ✅ |
| 2 | Inventario: productos con foto, movimientos, importar y exportar Excel | ✅ |
| 3 | Ventas: clientes, presupuestos, pedidos y PDF | ✅ |
| 4 | Compras: proveedores, pedidos a proveedor y recepciones | ✅ |
| 5 | Facturas e informes con gráficos | ✅ |
| 6 | Demo online | ⏳ |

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

---

Hecho por **Carlos Alberto García Espinoza** · 2.º DAW · 2026
