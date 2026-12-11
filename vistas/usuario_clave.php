<?php
// VISTA: cambiar contraseña. $modo = 'propia' (pide la actual) u 'otro' (el administrador asigna una nueva).
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../usuarios.php'); exit; }

$propia = $modo === 'propia';
$titulo = $propia ? 'Mi contraseña' : 'Cambiar contraseña';
$menu = $propia ? '' : 'usuarios';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1><?= $propia ? 'Mi contraseña' : 'Cambiar contraseña' ?></h1>
        <p class="sub"><?= $propia ? e($emp['nombre']) . ' (' . e($emp['usuario']) . ')' : 'Para ' . e($emp['nombre']) . ' (' . e($emp['usuario']) . ')' ?></p>
    </div>
</div>

<?php if ($errores) : ?>
    <div class="aviso aviso-error" role="alert">
        <ul><?php foreach ($errores as $err) : ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="POST" action="usuarios.php?action=<?= $propia ? 'guardar_mi_clave' : 'guardar_clave' ?>" class="formulario" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <?php if (!$propia) : ?><input type="hidden" name="id_empleado" value="<?= (int) $emp['id_empleado'] ?>"><?php endif; ?>
    <fieldset>
        <legend>Nueva contraseña</legend>
        <?php if ($propia) : ?>
            <label class="campo campo-corto">Contraseña actual <input type="password" name="actual" required autocomplete="current-password" maxlength="200"></label>
        <?php endif; ?>
        <div class="fila">
            <label class="campo">Contraseña nueva <input type="password" name="clave" required autocomplete="new-password" maxlength="72"><small><?= e(CLAVE_POLITICA) ?></small></label>
            <label class="campo">Repetir contraseña nueva <input type="password" name="clave2" required autocomplete="new-password" maxlength="72"></label>
        </div>
    </fieldset>
    <div class="botones">
        <button type="submit" class="boton boton-oro">Guardar contraseña</button>
        <a class="boton boton-claro" href="<?= $propia ? 'panel.php' : 'usuarios.php?action=listar' ?>">Cancelar</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
