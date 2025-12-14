<?php
include 'config/conexion.php';
include 'includes/header.php';

$es_admin = ($_SESSION['rol'] == 'admin');

$cuantos_mostrar = 6;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_actual < 1) $pagina_actual = 1;
$desde_cual = ($pagina_actual - 1) * $cuantos_mostrar;

$total = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) as total FROM productos WHERE categoria_id IS NOT NULL"))['total'];
$total_de_paginas = ceil($total / $cuantos_mostrar);

if (isset($_GET['eliminar']) && $es_admin) {
    $id = (int)$_GET['eliminar'];
    mysqli_query($conexion, "DELETE FROM productos WHERE id = $id");
    header("Location: inventario.php?msg=eliminado");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $es_admin) {
    $nombre = strtoupper($_POST['nombre']);
    $categoria_id = (int)$_POST['categoria_id'];
    $precio = (float)$_POST['precio'];
    $stock = (int)$_POST['stock'];
    
    if (!empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        mysqli_query($conexion, "UPDATE productos SET nombre='$nombre', categoria_id=$categoria_id, precio=$precio, stock=$stock WHERE id=$id");
    } else {
        mysqli_query($conexion, "INSERT INTO productos (nombre, categoria_id, precio, stock) VALUES ('$nombre', $categoria_id, $precio, $stock)");
    }
    header("Location: inventario.php?msg=guardado");
    exit;
}


$producto_a_editar = null;
if (isset($_GET['editar']) && $es_admin) {
    $id = (int)$_GET['editar'];
    $resultado = mysqli_query($conexion, "SELECT * FROM productos WHERE id = $id");
    $producto_a_editar = mysqli_fetch_assoc($resultado);
}

$lista_productos = mysqli_query($conexion, "SELECT p.*, c.nombre as categoria FROM productos p JOIN categorias c ON p.categoria_id = c.id WHERE p.categoria_id IS NOT NULL ORDER BY p.id DESC LIMIT $desde_cual, $cuantos_mostrar");
$lista_categorias = mysqli_query($conexion, "SELECT * FROM categorias ORDER BY nombre");
?>

<!-- ENCABEZADO -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="text-warning"><i class="fas fa-boxes"></i> Inventario</h2>
    <a href="generar_estadisticas.php" target="_blank" class="btn btn-outline-info">
        <i class="fas fa-chart-bar"></i> Reporte PDF
    </a>
</div>

<!-- MENSAJE DE ÉXITO -->
<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Operación realizada correctamente
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($es_admin): ?>
<div class="card card-dark mb-4">
    <div class="card-header text-warning">
        <i class="fas fa-<?= $editar ? 'edit' : 'plus' ?>"></i> 
        <?= $producto_a_editar ? 'Editar Producto' : 'Nuevo Producto' ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <!-- Campo oculto para el ID (solo cuando editamos) -->
            <input type="hidden" name="id" value="<?= $producto_a_editar ? $producto_a_editar['id'] : '' ?>">
            
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre" class="form-control form-control-dark" 
                           value="<?= $producto_a_editar ? $producto_a_editar['nombre'] : '' ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Categoría</label>
                    <select name="categoria_id" class="form-select form-control-dark" required>
                        <?php 
                        mysqli_data_seek($lista_categorias, 0); // Volver al inicio del resultado
                        while ($cat = mysqli_fetch_assoc($lista_categorias)): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($producto_a_editar && $producto_a_editar['categoria_id'] == $cat['id']) ? 'selected' : '' ?>>
                            <?= $cat['nombre'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Precio (S/)</label>
                    <input type="number" step="0.01" name="precio" class="form-control form-control-dark" 
                           value="<?= $producto_a_editar ? $producto_a_editar['precio'] : '' ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Stock</label>
                    <input type="number" name="stock" class="form-control form-control-dark" 
                           value="<?= $producto_a_editar ? $producto_a_editar['stock'] : '' ?>" required>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-gold w-100">
                        <i class="fas fa-save"></i>
                    </button>
                </div>
            </div>
            
            <?php if ($producto_a_editar): ?>
            <div class="mt-2">
                <a href="inventario.php" class="btn btn-sm btn-secondary">Cancelar</a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- TABLA DE PRODUCTOS -->
<div class="card card-dark">
    <div class="card-body p-0 table-responsive">
        <table class="table table-dark-custom table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Valor</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p = mysqli_fetch_assoc($lista_productos)): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td class="fw-bold"><?= $p['nombre'] ?></td>
                    <td><span class="badge bg-secondary"><?= $p['categoria'] ?></span></td>
                    <td>S/ <?= number_format($p['precio'], 2) ?></td>
                    <td class="<?= ($p['stock'] <= 5) ? 'stock-bajo' : 'stock-ok' ?>">
                        <?= $p['stock'] ?>
                        <?php if ($p['stock'] <= 5): ?>
                        <i class="fas fa-exclamation-circle"></i>
                        <?php endif; ?>
                    </td>
                    <td>S/ <?= number_format($p['precio'] * $p['stock'], 2) ?></td>
                    <td>
                        <?php if ($es_admin): ?>
                        <a href="inventario.php?editar=<?= $p['id'] ?>" class="btn btn-sm btn-info">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="inventario.php?eliminar=<?= $p['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Eliminar este producto?')">
                            <i class="fas fa-trash"></i>
                        </a>
                        <?php else: ?>
                        <span class="badge bg-secondary">Solo lectura</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <!-- PAGINACIÓN -->
    <?php if ($total_de_paginas > 1): ?>
    <div class="card-footer bg-transparent">
        <nav>
            <ul class="pagination pagination-sm justify-content-center mb-0">
                <!-- Botón Anterior -->
                <li class="page-item <?= ($pagina_actual <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link bg-dark text-light border-secondary" href="?pagina=<?= $pagina_actual - 1 ?>">« Anterior</a>
                </li>
                
                <!-- Números de página -->
                <?php for ($i = 1; $i <= $total_de_paginas; $i++): ?>
                <li class="page-item <?= ($i == $pagina_actual) ? 'active' : '' ?>">
                    <a class="page-link <?= ($i == $pagina_actual) ? 'bg-warning text-dark border-warning' : 'bg-dark text-light border-secondary' ?>" 
                       href="?pagina=<?= $i ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                
                <!-- Botón Siguiente -->
                <li class="page-item <?= ($pagina_actual >= $total_de_paginas) ? 'disabled' : '' ?>">
                    <a class="page-link bg-dark text-light border-secondary" href="?pagina=<?= $pagina_actual + 1 ?>">Siguiente »</a>
                </li>
            </ul>
        </nav>
        <p class="text-center text-muted small mt-2 mb-0">
            Página <?= $pagina_actual ?> de <?= $total_de_paginas ?> (<?= $total ?> productos)
        </p>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
