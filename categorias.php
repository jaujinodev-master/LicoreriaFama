<?php
include 'config/conexion.php';
include 'includes/header.php';

if ($_SESSION['rol'] != 'admin') {
    echo "<div class='alert alert-danger'>Acceso restringido</div>";
    include 'includes/footer.php';
    exit;
}

$cuantos_mostrar = 6;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_actual < 1) $pagina_actual = 1;
$desde_cual = ($pagina_actual - 1) * $cuantos_mostrar;

$total = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) as total FROM categorias"))['total'];
$total_de_paginas = ceil($total / $cuantos_mostrar);

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    mysqli_query($conexion, "DELETE FROM categorias WHERE id = $id");
    header("Location: categorias.php?msg=eliminado");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = strtoupper($_POST['nombre']);
    
    if (!empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        mysqli_query($conexion, "UPDATE categorias SET nombre='$nombre' WHERE id=$id");
    } else {
        $verificar_existente = mysqli_query($conexion, "SELECT id FROM categorias WHERE nombre = '$nombre'");
        
        if (mysqli_num_rows($verificar_existente) > 0) {
            header("Location: categorias.php?error=duplicado");
            exit;
        }
        
        mysqli_query($conexion, "INSERT INTO categorias (nombre) VALUES ('$nombre')");
    }
    header("Location: categorias.php?msg=guardado");
    exit;
}

$categoria_a_editar = null;
if (isset($_GET['editar'])) {
    $id = (int)$_GET['editar'];
    $resultado = mysqli_query($conexion, "SELECT * FROM categorias WHERE id = $id");
    $categoria_a_editar = mysqli_fetch_assoc($resultado);
}

$lista_categorias = mysqli_query($conexion, "SELECT * FROM categorias ORDER BY nombre LIMIT $desde_cual, $cuantos_mostrar");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="text-warning"><i class="fas fa-tags"></i> Categorías</h2>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Operación realizada correctamente
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] == 'duplicado'): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-triangle"></i> Esta categoría ya existe. Usa un nombre diferente.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card card-dark mb-4">
    <div class="card-header text-warning">
        <i class="fas fa-<?= $categoria_a_editar ? 'edit' : 'plus' ?>"></i> 
        <?= $categoria_a_editar ? 'Editar Categoría' : 'Nueva Categoría' ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="id" value="<?= $categoria_a_editar ? $categoria_a_editar['id'] : '' ?>">
            
            <div class="row g-3">
                <div class="col-md-10">
                    <label class="form-label">Nombre de la Categoría</label>
                    <input type="text" name="nombre" class="form-control form-control-dark" 
                           value="<?= $categoria_a_editar ? $categoria_a_editar['nombre'] : '' ?>" 
                           placeholder="Ej: VINOS, CERVEZAS, LICORES, etc." required>
                    <small class="text-muted">El nombre se guardará en mayúsculas automáticamente</small>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-gold w-100">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </div>
            
            <?php if ($categoria_a_editar): ?>
            <div class="mt-2">
                <a href="categorias.php" class="btn btn-sm btn-secondary">Cancelar</a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card card-dark">
    <div class="card-body p-0 table-responsive">
        <table class="table table-dark-custom table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Categoría</th>
                    <th>Productos</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($cat = mysqli_fetch_assoc($lista_categorias)): ?>
                <?php
                $consulta_contar = mysqli_query($conexion, "SELECT COUNT(*) as total FROM productos WHERE categoria_id = " . $cat['id']);
                $contar = mysqli_fetch_assoc($consulta_contar);
                $cuantos_productos = $contar['total'];
                ?>
                <tr>
                    <td><?= $cat['id'] ?></td>
                    <td class="fw-bold"><?= $cat['nombre'] ?></td>
                    <td>
                        <span class="badge bg-info"><?= $cuantos_productos ?> productos</span>
                    </td>
                    <td>
                        <a href="categorias.php?editar=<?= $cat['id'] ?>" class="btn btn-sm btn-info" title="Editar">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="categorias.php?eliminar=<?= $cat['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Seguro que quieres eliminar esta categoría?')" title="Eliminar">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_de_paginas > 1): ?>
    <div class="card-footer bg-transparent">
        <nav>
            <ul class="pagination pagination-sm justify-content-center mb-0">
                <li class="page-item <?= ($pagina_actual <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link bg-dark text-light border-secondary" href="?pagina=<?= $pagina_actual - 1 ?>">« Anterior</a>
                </li>
                
                <?php for ($i = 1; $i <= $total_de_paginas; $i++): ?>
                <li class="page-item <?= ($i == $pagina_actual) ? 'active' : '' ?>">
                    <a class="page-link <?= ($i == $pagina_actual) ? 'bg-warning text-dark border-warning' : 'bg-dark text-light border-secondary' ?>" 
                       href="?pagina=<?= $i ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                
                <li class="page-item <?= ($pagina_actual >= $total_de_paginas) ? 'disabled' : '' ?>">
                    <a class="page-link bg-dark text-light border-secondary" href="?pagina=<?= $pagina_actual + 1 ?>">Siguiente »</a>
                </li>
            </ul>
        </nav>
        <p class="text-center text-muted small mt-2 mb-0">
            Página <?= $pagina_actual ?> de <?= $total_de_paginas ?> (<?= $total ?> categorías)
        </p>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
