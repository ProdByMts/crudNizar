<?php
// VISTA: empleados y accesos. Recibe $empleados y $yoId (el id del administrador conectado).
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../usuarios.php'); exit; }

$titulo = 'Usuarios';
$menu = 'usuarios';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Usuarios</h1>
        <p class="sub">Empleados y quién puede entrar al sistema. Administrador lo ve y lo cambia todo; Vendedor vende y consulta.</p>
    </div>
    <a class="boton boton-oro" href="usuarios.php?action=nuevo">+ Nuevo empleado</a>
</div>

<div class="tabla-caja">
    <table class="tabla">
        <thead>
            <tr>
                <th scope="col">Nombre</th>
                <th scope="col">RUT</th>
                <th scope="col">Cargo (rol)</th>
                <th scope="col">Usuario</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($empleados as $emp) : ?>
            <tr class="<?= (int) $emp['activo'] ? '' : 'fila-oculta' ?>">
                <td><?= e($emp['nombre']) ?><small class="marca"><?= e($emp['correo']) ?></small></td>
                <td><code><?= e($emp['rut']) ?></code></td>
                <td><?= e($emp['cargo']) ?></td>
                <td><?= $emp['usuario'] ? '<code>' . e($emp['usuario']) . '</code>' : '<span class="falta">sin acceso</span>' ?></td>
                <td><span class="etiqueta <?= (int) $emp['activo'] ? 'etiqueta-ok' : 'etiqueta-off' ?>"><?= (int) $emp['activo'] ? 'Activo' : 'Desactivado' ?></span></td>
                <td class="acciones">
                    <?php if ($emp['usuario']) : ?>
                        <a href="usuarios.php?action=clave&amp;id=<?= (int) $emp['id_empleado'] ?>">Cambiar clave</a>
                        <?php if ((int) $emp['id_empleado'] !== $yoId) : ?>
                            <form method="POST" action="usuarios.php?action=estado" class="en-linea">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id_empleado" value="<?= (int) $emp['id_empleado'] ?>">
                                <button type="submit" class="enlace-boton <?= (int) $emp['activo'] ? 'peligro' : '' ?>">
                                    <?= (int) $emp['activo'] ? 'Desactivar' : 'Activar' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
