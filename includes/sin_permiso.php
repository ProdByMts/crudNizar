<?php
// Pantalla "Sin permiso" (HTTP 403). La abre exigir_rol() cuando el rol del usuario no alcanza.
$menu = '';
require __DIR__ . '/admin_header.php';
?>
<section class="aviso-bd" aria-labelledby="t-permiso">
    <h1 id="t-permiso">No tienes permiso para esta sección</h1>
    <p>Tu cuenta (<?= e(usuario_actual()['cargo']) ?>) no puede entrar aquí. Si lo necesitas, pídeselo al administrador.</p>
    <p class="botones"><a class="boton boton-oro" href="panel.php">Volver al panel</a></p>
</section>
<?php require __DIR__ . '/admin_footer.php'; ?>
