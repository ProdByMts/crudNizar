<?php
// VISTA: formulario para crear un producto. La abre el controlador (?action=agregar).
// Recibe $categorias, $form (valores para rellenar) y $errores.
if (!defined('DESDE_CONTROLADOR')) { header('Location: controlador.php'); exit; }

$titulo = 'Agregar producto';
$menu = 'productos';
require __DIR__ . '/includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Agregar producto</h1>
        <p class="sub">Los campos con * son obligatorios.</p>
    </div>
</div>

<!-- El formulario se vincula con el controlador, con la acción "insertar".
     enctype multipart es necesario para poder subir la foto. -->
<form class="formulario" action="controlador.php?action=insertar" method="POST" enctype="multipart/form-data" novalidate>
    <?php require __DIR__ . '/includes/_form_producto.php'; ?>
    <div class="botones">
        <button type="submit" class="boton boton-oro">Guardar producto</button>
        <a class="boton boton-claro" href="controlador.php?action=listar">Cancelar</a>
    </div>
</form>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
