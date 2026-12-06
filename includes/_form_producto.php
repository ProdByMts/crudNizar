<?php
// Campos del formulario de producto. Los comparten "Agregar" y "Editar" para no repetir código.
// Recibe: $form (valores), $categorias (lista para el desplegable), $errores (lista de textos).
?>
<?php if (!empty($errores)) : ?>
    <div class="aviso aviso-error" role="alert">
        <strong>Revisa estos puntos antes de guardar:</strong>
        <ul>
            <?php foreach ($errores as $error) : ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

<fieldset>
    <legend>Identificación</legend>
    <div class="fila">
        <label class="campo">Código interno *
            <input type="text" name="codigo" value="<?= e($form['codigo']) ?>" maxlength="20" required placeholder="Ej: DET-010">
        </label>
        <label class="campo">Código de barras
            <input type="text" name="codigo_barra" value="<?= e($form['codigo_barra'] ?? '') ?>" inputmode="numeric" maxlength="14" placeholder="Opcional (6 a 14 dígitos)">
        </label>
    </div>
    <label class="campo">Nombre *
        <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="120" required>
    </label>
    <div class="fila">
        <label class="campo">Marca
            <input type="text" name="marca" value="<?= e($form['marca'] ?? '') ?>" maxlength="40">
        </label>
        <label class="campo">Categoría *
            <select name="id_categoria" required>
                <option value="">Seleccione…</option>
                <?php foreach ($categorias as $categoria) : ?>
                    <option value="<?= e($categoria['id_categoria']) ?>" <?= (string) $categoria['id_categoria'] === (string) $form['id_categoria'] ? 'selected' : '' ?>>
                        <?= e($categoria['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <label class="campo">Descripción
        <input type="text" name="descripcion" value="<?= e($form['descripcion'] ?? '') ?>" maxlength="200">
    </label>
</fieldset>

<fieldset>
    <legend>Precios y stock</legend>
    <div class="fila fila-3">
        <label class="campo">Costo neto (CLP) *
            <input type="number" name="precio_costo" id="precio_costo" value="<?= e($form['precio_costo']) ?>" min="0" step="1" required>
            <small>Lo que pagas al proveedor, sin IVA.</small>
        </label>
        <label class="campo">Precio de venta (CLP) *
            <input type="number" name="precio_venta" id="precio_venta" value="<?= e($form['precio_venta']) ?>" min="0" step="1" required>
            <small>El que ve el cliente (el del catálogo).</small>
        </label>
        <label class="campo">Stock en sala de venta *
            <input type="number" name="stock" value="<?= e($form['stock']) ?>" min="0" step="1" required>
            <small>Unidades en la bodega 6.</small>
        </label>
    </div>
    <p class="margen" id="margen" aria-live="polite" data-iva="<?= e(IVA) ?>"></p>
    <label class="campo campo-corto">Vencimiento
        <input type="date" name="vencimiento" value="<?= e($form['vencimiento'] ?? '') ?>">
        <small>Opcional.</small>
    </label>
</fieldset>

<fieldset>
    <legend>Foto y visibilidad</legend>
    <?php if (!empty($form['imagen'])) : ?>
        <p class="foto-actual">
            <img src="<?= e($form['imagen']) ?>" alt="Foto actual de <?= e($form['nombre']) ?>" width="72" height="72">
            <span>Foto actual. Si subes otra, reemplaza a esta.</span>
        </p>
    <?php endif; ?>
    <label class="campo">Subir foto (JPG, PNG o WebP, máximo 2 MB)
        <input type="file" name="imagen_archivo" accept="image/jpeg,image/png,image/webp">
    </label>
    <label class="check">
        <input type="checkbox" name="activo" value="1" <?= !empty($form['activo']) ? 'checked' : '' ?>>
        Visible en el catálogo público
    </label>
</fieldset>
