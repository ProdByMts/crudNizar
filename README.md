# Distribuidora NIZAR · catálogo web + sistema de ventas e inventario

Proyecto del **Taller Integrador de Base de Datos** (UCEN). Tiene dos partes sobre la misma base de datos MySQL/MariaDB de XAMPP:

- **Sitio público** (`index.php`): catálogo del PDF (147 productos, 16 categorías, promociones y servicios de impresión).
- **Panel interno con inicio de sesión**: CRUD de productos con foto, **punto de venta**, compras a proveedores, kardex,
  usuarios y reportes de utilidad. Hay dos roles: **Administrador** y **Vendedor**.

## 1. Instalar en XAMPP (6 pasos)

1. Abre el **panel de XAMPP** y presiona **Start** en *Apache* y en *MySQL*.
2. Copia esta carpeta completa a `C:\xampp\htdocs\crudNizar` (en Mac: `/Applications/XAMPP/htdocs/crudNizar`).
3. Abre **http://localhost/phpmyadmin** → pestaña **Importar**.
4. Importa **en este orden** (uno por uno, cada vez *Importar*):
   1. `sql/01_distribuidora_nizar.sql` → crea la base `distribuidora_nizar` (si ya existía, borra y recrea las tablas), las 15 tablas, las vistas y el catálogo real.
   2. `sql/02_triggers.sql` → los 4 triggers.
   3. `sql/03_procedimientos.sql` → los 6 procedimientos almacenados.
   4. `sql/04_demo_datos.sql` → *(opcional)* costos, stock, compras, ventas y kardex **inventados** para la demostración.
5. Abre **http://localhost/crudNizar/** (sitio público) o **http://localhost/crudNizar/login.php** (sistema interno).
6. Ingresa con un usuario de demostración (tabla de abajo).

Para volver a empezar de cero, importa de nuevo los archivos 01 → 04 (el 01 borra y recrea las tablas).
Si algo no conecta, la propia página te dice qué revisar. Usuario y clave de MySQL se cambian en `config.php`
(por defecto `root` sin clave, que es lo normal en XAMPP).

> **Importante:** si importas `02_triggers.sql` o `03_procedimientos.sql` y phpMyAdmin se queja del `DELIMITER`,
> revisa que estés importando el archivo completo (pestaña *Importar*, no pegando el texto en *SQL*).

## 2. Usuarios de demostración y roles

| Usuario | Clave | Rol |
|---|---|---|
| `pedro` | `Admin2026!` | Administrador |
| `carolina` | `Vende2026!` | Vendedor |
| `luis` | `Vende2026!` | Vendedor |

**Cambia estas claves antes de publicar el sistema** (menú *Usuarios* o *Mi clave*). Las claves se guardan con hash
(Argon2id si tu PHP lo soporta; si no, bcrypt) y se actualizan solas al iniciar sesión. Los cargos *Bodeguero* y
*Repartidor* existen en la tabla `empleados` pero no tienen usuario de acceso.

| Función | Administrador | Vendedor |
|---|---|---|
| Panel de inicio | Completo (ventas, utilidad real, stock bajo) | Sus ventas de hoy |
| Ver productos | Con costo y margen | Solo lectura, sin costo |
| Crear / editar / eliminar / ocultar productos | Sí | No |
| Registrar ventas | Sí | Sí |
| Historial de ventas | Todas | Solo las suyas |
| Anular ventas | Sí | No |
| Compras, kardex y usuarios | Sí | No |
| Cambiar su propia clave | Sí | Sí |

## 3. Qué hay en la carpeta

| Archivo / carpeta | Para qué sirve |
|---|---|
| `index.php` | Sitio público: portada, promociones, catálogo con buscador y filtros, servicios, contacto |
| `login.php`, `logout.php` | Inicio y cierre de sesión (el cierre es por POST con token) |
| `panel.php` | Panel de inicio según el rol |
| `controlador.php`, `producto_view.php`, `crear_producto.php`, `editar_producto.php`, `confirmar_eliminar.php` | CRUD de productos (con foto) |
| `ventas.php` | Punto de venta, historial, detalle y anulación |
| `compras.php` | Compras a proveedores (historial, nueva, detalle) |
| `usuarios.php` | Gestión de usuarios y cambio de clave |
| `kardex.php` | Movimientos de inventario por producto |
| `modelo.php` | Único archivo que habla con la base (clases `Producto_model`, `Venta_model`, `Compra_model`, `Reporte_model`, `Auth_model`, `Usuario_model`, `Catalogo_model`) |
| `config.php` | Conexión, datos del negocio y funciones auxiliares (RUT, fechas, mensajes) |
| `includes/` | Cabecera con menú por rol, autenticación (`auth.php`), pantalla de error y de falta de permiso |
| `vistas/` | Pantallas de ventas, compras, usuarios, kardex y paneles |
| `assets/` | CSS, JavaScript (`carrito.js` es el carrito del punto de venta), tipografías y las 146 fotos del catálogo |
| `sql/01…04` | Base, triggers, procedimientos y datos de demostración |
| `docs/diagrama_er_actualizado.png` | Modelo Entidad-Relación con las 15 tablas |

## 4. Cómo se cumple la rúbrica del taller

| Requisito | Dónde |
|---|---|
| ≥ 6 interfaces con diseño consistente | Más de 15 pantallas con la misma cabecera y hoja de estilos |
| MER a 3FN y análisis de 4FN | Informe, sección 2 · `sql/01_distribuidora_nizar.sql` |
| CRUD completo | Productos: `controlador.php?action=listar` |
| Función principal de punta a punta | Venta: `ventas.php?action=nueva` |
| Carga de imágenes | Foto del producto → `assets/img/productos/`, nombre en `productos.imagen` |
| Inicio de sesión y 2 roles, claves con hash | `login.php`, `includes/auth.php` |
| ≥ 4 triggers (2 con escritura en otras tablas, 2 con IF/ELSEIF) | `sql/02_triggers.sql` |
| ≥ 3 procedimientos llamados desde PHP | `sql/03_procedimientos.sql` y `modelo.php` |

### Triggers (4)

| Trigger | Cuándo | Qué hace |
|---|---|---|
| `trg_detalle_venta_ai` | después de insertar una línea de venta | Descuenta stock, anota la salida en el kardex y suma al total de la venta |
| `trg_detalle_compra_ai` | después de insertar una línea de compra | Suma stock, actualiza el costo y anota la entrada en el kardex |
| `trg_detalle_venta_bi` | antes de insertar una línea de venta | `IF/ELSEIF`: venta anulada, producto oculto, stock insuficiente, descuento excesivo; congela el costo |
| `trg_ventas_bu` | antes de modificar una venta | `IF/ELSEIF`: venta anulada intocable, motivo obligatorio, fecha de anulación |

### Procedimientos almacenados (6)

`sp_crear_venta`, `sp_agregar_linea_venta`, `sp_anular_venta`, `sp_crear_compra`, `sp_agregar_linea_compra`,
`sp_resumen_ventas`. PHP los llama dentro de una transacción PDO: si algo falla (por ejemplo, stock insuficiente), se
revierte todo y se muestra el mensaje del trigger.

## 5. Reglas de negocio que conviene saber

- **El precio sale de la base de datos**, nunca del navegador; **el vendedor sale de la sesión**, nunca del formulario.
- Las ventas **no se borran**: se **anulan** con un motivo (el stock vuelve y queda el movimiento en el kardex).
- IVA 19 %. `descuento` es un monto en pesos por línea. La **factura** exige un cliente con RUT (el cliente
  «mostrador» 66.666.666-6 sirve para boletas). El RUT se valida con módulo 11.
- `productos.stock` es el stock de la **sala de venta** (bodega 6). Las demás bodegas están en `stock_bodega`.
  Las compras ingresan a la sala de venta.
- El total, el neto, el IVA y la utilidad de las compras no se guardan: los calcula la vista `v_compras`
  (`v_utilidad_ventas` y `v_productos_margen` hacen lo mismo para ventas y márgenes).
- Seguridad básica: consultas preparadas (PDO), token CSRF en todos los formularios, texto escapado al mostrarlo,
  cookie de sesión `HttpOnly` + `SameSite`, expiración por inactividad (120 min) y bloqueo de 30 s tras 5 intentos fallidos.

## 6. Qué se corrigió del CRUD original

1. `vencimiento` era `INT NOT NULL` en el SQL, pero el formulario manda una fecha: el `INSERT` de productos fallaba
   (`ERROR 1364`). Ahora es `DATE` opcional.
2. `editar_producto.php` tenía dos líneas de texto al inicio que se mostraban en la página.
3. Al editar, un vencimiento vacío se enviaba como `''` y MySQL lo rechazaba. Ahora los campos vacíos pasan a `NULL`.
4. Los textos se muestran escapados (`htmlspecialchars`): un nombre con `<script>` ya no se ejecuta.
5. Los errores de SQL lanzan excepción en vez de fallar en silencio.
6. Borrar y modificar solo funcionan por **POST con token** (antes un enlace `?action=eliminar&id=` borraba).
7. Si un producto ya tiene ventas, compras o kardex, **no se puede borrar**, pero sí **ocultar** (se conserva el historial).

## 7. Lo que salió de la entrevista

| Respuesta del dueño | Dónde quedó |
|---|---|
| **D1** costo de compra además de cantidades | `productos.precio_costo` (neto), actualizado por las compras |
| **D2** 6 bodegas; solo la sala de venta descuenta al vender | tabla `bodegas` (`descuenta_en_venta`), `stock_bodega`; `productos.stock` = sala de venta |
| **D4** solo el administrador opera | inicio de sesión con roles |
| **D6** margen = venta neta − costo neto; comisión de la máquina | vista `v_productos_margen`; tabla `medios_pago`; `sp_resumen_ventas` |
| **D6** datos de cada compra (fecha, proveedor y RUT, N° factura, neto, IVA, total) | `proveedores`, `compras`, `detalle_compra`, vista `v_compras` |
| **D7** descuentos por mayor y por fidelidad | `detalle_venta.descuento` |
| **D8** servicios aparte de los productos | tabla `servicios` |
| **D9** promociones que define el administrador | tabla `promociones` |
| **C1 / C2** venta sin documento | `ventas.tipo_documento = 'Sin documento'` |
| **C3** kardex con motivo e inventario valorizado | `movimientos_inventario` y vista `v_kardex` (pantalla `kardex.php`) |
| **C5 / M1-M3 / T1** lo que Nizar entrega a MIA | movimiento `Consumo interno` con `centro_destino = 'MIA'` (sin pantalla todavía) |
| **V6-V8** código de barras para vender rápido | `productos.codigo_barra`; el punto de venta busca por código, código de barras o nombre |

## 8. Lo que NO incluye todavía

- **Traspasos entre bodegas y consumo interno hacia MIA:** están modelados en el kardex, pero no tienen pantalla.
- **Documentos tributarios electrónicos (SII):** la boleta y la factura son un registro interno.
- **Bodeguero y Repartidor** no tienen acceso al sistema.
- **Costos y stock reales:** el catálogo en PDF no los trae. Los datos de `04_demo_datos.sql` son **inventados**; el sitio
  público no muestra disponibilidad mientras `MOSTRAR_DISPONIBILIDAD` sea `false` en `config.php`.

## 9. Datos que conviene confirmar con el dueño

- **Precios con IVA.** Se asumió que los precios del catálogo son el precio final al público (con IVA).
- **«100 c/u» y «250 c/u»** (porta hotdog y vaso rojo, página 17) y **«$4.990 sobre 2»** (sabanilla alternativa,
  página 16) están copiados tal cual aparecen en el catálogo.
- **Link de pago en Nizar:** la entrevista solo da la comisión 3,19 % para MIA; en `medios_pago` quedó el mismo valor
  para Nizar, marcado «POR CONFIRMAR».
- **Marcas:** salen del texto del catálogo o de lo que se lee en la foto; los productos sin marca visible quedan sin marca.

## 10. Créditos

Tipografías **Cormorant Garamond** y **Poppins**, licencia SIL Open Font License (ver `assets/fonts/LICENCIAS.txt`).
Fotos, logo, precios y datos de contacto: catálogo de Distribuidora NIZAR.
