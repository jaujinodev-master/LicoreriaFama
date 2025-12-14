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

$total = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) as total FROM usuarios"))['total'];
$total_de_paginas = ceil($total / $cuantos_mostrar);

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if ($id != $_SESSION['usuario_id']) {
        // Primero desvincular las ventas de este usuario (poner usuario_id en NULL)
        // Esto evita el error de foreign key constraint y preserva el historial de ventas
        mysqli_query($conexion, "UPDATE ventas SET usuario_id = NULL WHERE usuario_id = $id");
        
        // Ahora sí podemos eliminar el usuario sin problemas
        mysqli_query($conexion, "DELETE FROM usuarios WHERE id = $id");
    }
    header("Location: usuarios.php?msg=eliminado");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre'];
    $usuario = $_POST['usuario'];
    $rol = $_POST['rol'];
    
    $foto_nombre = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $foto_nombre = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], 'img/usuarios/' . $foto_nombre);
        }
    }
    
    if (!empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $consulta = "UPDATE usuarios SET nombre='$nombre', usuario='$usuario', rol='$rol'";
        
        if (!empty($_POST['password'])) {
            $consulta .= ", password='" . $_POST['password'] . "'";
        }
        
        if ($foto_nombre) {
            $consulta .= ", foto='$foto_nombre'";
        }
        
        $consulta .= " WHERE id=$id";
        mysqli_query($conexion, $consulta);
        header("Location: usuarios.php?msg=guardado");
        exit;
    } else {
        $buscar_usuario_existente = mysqli_query($conexion, "SELECT id FROM usuarios WHERE usuario = '$usuario'");
        
        if (mysqli_num_rows($buscar_usuario_existente) > 0) {
            header("Location: usuarios.php?error=duplicado");
            exit;
        }
        
        $password = $_POST['password'];
        $foto = $foto_nombre ? $foto_nombre : 'default.png';
        mysqli_query($conexion, "INSERT INTO usuarios (nombre, usuario, password, rol, foto) VALUES ('$nombre', '$usuario', '$password', '$rol', '$foto')");
        header("Location: usuarios.php?msg=guardado");
        exit;
    }
}

$usuario_a_editar = null;
if (isset($_GET['editar'])) {
    $id = (int)$_GET['editar'];
    $resultado = mysqli_query($conexion, "SELECT * FROM usuarios WHERE id = $id");
    $usuario_a_editar = mysqli_fetch_assoc($resultado);
}

$lista_usuarios = mysqli_query($conexion, "SELECT * FROM usuarios ORDER BY id LIMIT $desde_cual, $cuantos_mostrar");
?>

<!-- ENCABEZADO -->
<h2 class="text-warning mb-4"><i class="fas fa-users"></i> Usuarios</h2>

<!-- MENSAJE DE ÉXITO -->
<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Operación realizada correctamente
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- MENSAJE DE ERROR: Usuario duplicado -->
<?php if (isset($_GET['error']) && $_GET['error'] == 'duplicado'): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-triangle"></i> El nombre de usuario ya existe. Usa otro diferente.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- FORMULARIO -->
<div class="card card-dark mb-4">
    <div class="card-header text-warning">
        <i class="fas fa-<?= $editar ? 'edit' : 'user-plus' ?>"></i> 
        <?= $usuario_a_editar ? 'Editar Usuario' : 'Nuevo Usuario' ?>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $usuario_a_editar ? $usuario_a_editar['id'] : '' ?>">
            
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Nombre Completo</label>
                    <input type="text" name="nombre" class="form-control form-control-dark" 
                           value="<?= $usuario_a_editar ? $usuario_a_editar['nombre'] : '' ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Usuario</label>
                    <input type="text" name="usuario" class="form-control form-control-dark" 
                           value="<?= $usuario_a_editar ? $usuario_a_editar['usuario'] : '' ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control form-control-dark" 
                           placeholder="<?= $usuario_a_editar ? '(sin cambios)' : '' ?>" <?= $usuario_a_editar ? '' : 'required' ?>>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Rol</label>
                    <select name="rol" class="form-select form-control-dark">
                        <option value="vendedor" <?= ($usuario_a_editar && $usuario_a_editar['rol'] == 'vendedor') ? 'selected' : '' ?>>Vendedor</option>
                        <option value="admin" <?= ($usuario_a_editar && $usuario_a_editar['rol'] == 'admin') ? 'selected' : '' ?>>Admin</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Foto</label>
                    <input type="file" name="foto" class="form-control form-control-dark">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-gold w-100">
                        <i class="fas fa-save"></i>
                    </button>
                </div>
            </div>
            
            <?php if ($usuario_a_editar): ?>
            <div class="mt-2">
                <a href="usuarios.php" class="btn btn-sm btn-secondary">Cancelar</a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- TABLA DE USUARIOS -->
<div class="card card-dark">
    <div class="card-body p-0 table-responsive">
        <table class="table table-dark-custom table-hover mb-0">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nombre</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($u = mysqli_fetch_assoc($lista_usuarios)): ?>
                <tr>
                    <td>
                        <img src="img/usuarios/<?= $u['foto'] ?>" class="rounded-circle" width="40" height="40" style="object-fit:cover">
                    </td>
                    <td class="fw-bold"><?= $u['nombre'] ?></td>
                    <td><?= $u['usuario'] ?></td>
                    <td>
                        <span class="badge <?= ($u['rol'] == 'admin') ? 'bg-danger' : 'bg-primary' ?>">
                            <?= strtoupper($u['rol']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="usuarios.php?editar=<?= $u['id'] ?>" class="btn btn-sm btn-info">
                            <i class="fas fa-edit"></i>
                        </a>
                        <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                        <a href="usuarios.php?eliminar=<?= $u['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Eliminar este usuario?')">
                            <i class="fas fa-trash"></i>
                        </a>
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
            Página <?= $pagina_actual ?> de <?= $total_de_paginas ?> (<?= $total ?> usuarios)
        </p>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
