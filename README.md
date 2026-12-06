# Distribuidora NIZAR · catálogo web + CRUD de productos

Página pública con el catálogo del PDF (147 productos, 16 categorías, promociones y servicios de impresión) y un
panel de administración (el CRUD del taller) conectado a la misma base de datos MySQL de XAMPP.

## 1. Instalar en XAMPP (5 pasos)

1. Abre el **panel de XAMPP** y presiona **Start** en *Apache* y en *MySQL*.
2. Copia esta carpeta completa a `C:\xampp\htdocs\crudNizar` (en Mac: `/Applications/XAMPP/htdocs/crudNizar`).
3. Abre **http://localhost/phpmyadmin** → pestaña **Importar** → elige `sql/distribuidora_nizar.sql` → **Importar**.
   Crea la base `distribuidora_nizar` con todas las tablas y los 147 productos.
4. *(Opcional, solo para probar)* Importa también `sql/demo_stock_costos.sql`. Agrega costos, stock, una compra,
   ventas y kardex **inventados**. Para volver a los datos reales, importa de nuevo el primer archivo.
5. Abre **http://localhost/crudNizar/** (sitio público) o **http://localhost/crudNizar/controlador.php** (administración).

Si algo no conecta, la propia página te dice qué revisar. Usuario y contraseña de MySQL se cambian en `config.php`
(por defecto `root` sin contraseña, que es lo normal en XAMPP).

## 2. Qué hay en la carpeta

| Archivo / carpeta | Para qué sirve |
|---|---|
| `index.php` | Sitio público: portada, promociones, catálogo con buscador y filtros, servicios, contacto |
| `controlador.php` | **C** de MVC del panel: recibe `?action=...`, valida y llama al modelo |
| `modelo.php` | **M**: único archivo que habla con la base de datos (`Producto_model` para el CRUD, `Catalogo_model` para el sitio) |
| `producto_view.php`, `crear_producto.php`, `editar_producto.php`, `confirmar_eliminar.php` | **V**: las pantallas del panel |
| `config.php` | Datos de conexión, datos del negocio y funciones auxiliares |
| `includes/` | Piezas compartidas (cabecera, formulario, pantalla de error) |
| `assets/` | CSS, JavaScript, tipografías y las 146 fotos extraídas del PDF |
| `sql/distribuidora_nizar.sql` | Crea la base y carga el catálogo real |
| `sql/demo_stock_costos.sql` | Datos de prueba inventados (opcional) |
| `docs/diagrama_er_actualizado.png` | Diagrama de relaciones con las 15 tablas |

## 3. Cómo se relaciona con tu diagrama de proceso

`listar → crear / editar / eliminar → ¿datos válidos? → ¿código único y FK existentes? → INSERT / UPDATE / DELETE → mensaje`

- **¿Datos válidos?** `controlador.php` → `validar()`: código, nombre, precios, stock, fecha y código de barras.
- **¿Código único y FK existentes?** `existeCodigo()` y `existeCategoria()` en el modelo.
- **¿Confirma eliminación?** Pantalla `confirmar_eliminar.php`. Si el producto ya tiene ventas, compras o kardex,
  **no se puede borrar**, pero sí **ocultar** del catálogo (el historial se conserva).
- Borrar y modificar solo funcionan por **POST con token** (antes un simple enlace `?action=eliminar&id=` borraba).

## 4. Qué se corrigió del CRUD original

1. `vencimiento` era `INT NOT NULL` en el SQL, pero el formulario manda una fecha: el `INSERT` de productos fallaba
   (`ERROR 1364`) y arrastraba a `detalle_venta`. Ahora es `DATE` opcional.
2. `editar_producto.php` tenía dos líneas de texto al inicio ("Editar producto · PHP") que se mostraban en la página.
3. Al editar, un vencimiento vacío se enviaba como `''` y MySQL lo rechazaba. Ahora los campos vacíos pasan a `NULL`.
4. Los textos se muestran escapados (`htmlspecialchars`): un nombre con `<script>` ya no se ejecuta.
5. Los errores de SQL lanzan excepción en vez de fallar en silencio.

## 5. Lo que salió de la entrevista

| Respuesta del dueño | Dónde quedó |
|---|---|
| **D1** costo de compra además de cantidades | `productos.precio_costo` (neto) |
| **D2** 6 bodegas; solo la sala de venta descuenta al vender | tabla `bodegas` (`descuenta_en_venta`), `stock_bodega`; `productos.stock` = sala de venta |
| **D6** margen = venta neta − costo neto; comisión de la máquina | vista `v_productos_margen`; tabla `medios_pago` (1,49 % Nizar; 2,19 / 2,69 / 3,19 % MIA) |
| **D6** datos de cada compra (fecha, proveedor y RUT, N° factura, neto, IVA, total) | tablas `proveedores`, `compras`, `detalle_compra` |
| **D7** descuentos por mayor y por fidelidad | `detalle_venta.descuento` |
| **D8** servicios aparte de los productos | tabla `servicios` (impresiones, fotocopias, escáner, plastificado) |
| **D9** promociones que cambian poco y define el administrador | tabla `promociones` (con fechas opcionales) |
| **C1 / C2** venta sin documento (registro interno) | `ventas.tipo_documento = 'Sin documento'` |
| **C3** kardex, entradas/salidas con motivo, inventario valorizado | tabla `movimientos_inventario` y vista `v_kardex` |
| **C5 / M1-M3 / T1** lo que Nizar entrega a MIA, valorizado a precio | movimiento `Consumo interno` con `centro_destino = 'MIA'` y `valor_unitario_venta` |
| **V6-V8** código de barras para vender rápido | `productos.codigo_barra` (listo para cuando exista la pantalla de ventas) |

## 6. Lo que este paquete NO incluye todavía

- **Pantalla de ventas (POS), compras y kardex.** Las tablas, las vistas y los datos demo existen, pero falta construir
  esas pantallas. Ahí irán el escaneo de código de barras, el vale único y el descuento de stock de la sala de venta.
- **Inicio de sesión.** El panel de administración no pide contraseña. En el XAMPP de tu computador no importa; si lo
  publicas en internet, hay que agregar login antes (la entrevista D4 dice que solo el administrador debe operar).
- **Costos y stock reales.** El catálogo en PDF no los trae y la entrevista dice que hoy no hay registro de stock
  (R3, R5, R6). Por eso parten en 0 y el sitio no muestra disponibilidad (`MOSTRAR_DISPONIBILIDAD` en `config.php`).
  Cuando el stock esté cargado, cámbialo a `true` y el catálogo mostrará *Disponible / Últimas unidades / Agotado*.

## 7. Datos que conviene confirmar con el dueño

- **Precios con IVA.** Asumí que los precios del catálogo son el precio final al público (con IVA), por la respuesta D6.
- **«100 c/u» y «250 c/u»** en el porta hotdog y el vaso rojo (página 17), y **«$4.990 sobre 2»** en la sabanilla
  alternativa (página 16): están copiados tal cual aparecen en el catálogo, sin interpretarlos.
- **Link de pago en Nizar:** la entrevista solo da la comisión 3,19 % para MIA. En `medios_pago` quedó el mismo valor para
  Nizar, marcado «POR CONFIRMAR».
- **Marcas:** salen del texto del catálogo o de lo que se lee en la foto. Los productos sin marca visible quedan sin marca.
- Algunas fotos del PDF traen detalles de la captura original (por ejemplo, las flechas de carrusel en la foto de
  *Toallas húmedas Emubaby*). Se pueden reemplazar subiendo otra foto desde *Editar producto*.

## 8. Créditos

Tipografías **Cormorant Garamond** y **Poppins**, licencia SIL Open Font License (ver `assets/fonts/LICENCIAS.txt`).
Fotos, logo, precios y datos de contacto: catálogo de Distribuidora NIZAR.
