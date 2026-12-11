<?php
// VISTA: nuevo empleado (con o sin acceso al sistema). Recibe $form, $errores y $cargos.
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../usuarios.php'); exit; }

$titulo = 'Nuevo empleado';
$menu = 'usuarios';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div><h1>Nuevo empleado</h1></div>
    <a class="boton boton-claro" href="usuarios.php?action=listar">&larr; Usuarios</a>
</div>

<?php if ($errores) : ?>
    <div class="aviso aviso-error" role="alert">
        Revisa estos puntos:
        <ul><?php foreach ($errores as $err) : ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="POST" action="usuarios.php?action=guardar" class="formulario" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <fieldset>
        <legend>Datos del empleado</legend>
        <div class="fila">
            <label class="campo">RUT <input type="text" name="rut" value="<?= e($form['rut']) ?>" required maxlength="12" placeholder="12.345.678-5"></label>
            <label class="campo">Nombre completo <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" required maxlength="100"></label>
        </div>
        <div class="fila">
            <label class="campo">Cargo
                <select name="cargo" id="cargo">
                    <?php foreach ($cargos as $c) : ?><option <?= $form['cargo'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                </select>
                <small>El cargo es el rol: Administrador y Vendedor entran al sistema; Bodeguero y Repartidor no.</small>
            </label>
            <label class="campo">Correo (opcional) <input type="email" name="correo" value="<?= e($form['correo']) ?>" maxlength="100"></label>
        </div>
        <label class="campo campo-corto">Teléfono (opcional) <input type="tel" name="telefono" value="<?= e($form['telefono']) ?>" maxlength="20"></label>
    </fieldset>

    <fieldset id="bloque-acceso">
        <legend>Acceso al sistema</legend>
        <label class="campo campo-corto">Usuario
            <input type="text" name="usuario" value="<?= e($form['usuario']) ?>" maxlength="30" autocapitalize="none" autocomplete="off" spellcheck="false">
            <small>Minúsculas, números, punto, guion o guion bajo.</small>
        </label>
        <div class="fila">
            <label class="campo">Contraseña <input type="password" name="clave" autocomplete="new-password" maxlength="72"><small><?= e(CLAVE_POLITICA) ?></small></label>
            <label class="campo">Repetir contraseña <input type="password" name="clave2" autocomplete="new-password" maxlength="72"></label>
        </div>
    </fieldset>
    <div class="botones">
        <button type="submit" class="boton boton-oro">Guardar empleado</button>
        <a class="boton boton-claro" href="usuarios.php?action=listar">Cancelar</a>
    </div>
</form>
<script>
// Muestra el bloque de acceso solo para los cargos que entran al sistema
(function () {
    var cargo = document.getElementById('cargo'), bloque = document.getElementById('bloque-acceso');
    function ver() { bloque.hidden = !(cargo.value === 'Administrador' || cargo.value === 'Vendedor'); }
    cargo.addEventListener('change', ver); ver();
})();
</script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
