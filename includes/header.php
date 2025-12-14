<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cual_pagina_es = basename($_SERVER['PHP_SELF']);

if (!isset($_SESSION['usuario_id']) && $cual_pagina_es != 'index.php' && $cual_pagina_es != 'logout.php') {
    header("Location: index.php");
    exit;
}

$foto_del_usuario = isset($_SESSION['foto']) ? $_SESSION['foto'] : 'default.png';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LICORERÍA FAMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-dark text-light">

<?php if (isset($_SESSION['usuario_id'])): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-black border-bottom border-warning">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="inicio.php">
            <img src="img/logo.png" alt="Logo" height="40" class="me-2">
            <span class="text-warning fw-bold">LICORERÍA FAMA</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="menuNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?= ($cual_pagina_es == 'inicio.php') ? 'text-warning' : '' ?>" href="inicio.php">
                        <i class="fas fa-home"></i> Inicio
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($cual_pagina_es == 'ventas.php') ? 'text-warning' : '' ?>" href="ventas.php">
                        <i class="fas fa-cash-register"></i> Ventas
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?= ($cual_pagina_es == 'inventario.php') ? 'text-warning' : '' ?>" href="inventario.php">
                        <i class="fas fa-boxes"></i> Inventario
                    </a>
                </li>
                
                <?php if ($_SESSION['rol'] == 'admin'): ?>

                <li class="nav-item">
                    <a class="nav-link <?= ($cual_pagina_es == 'categorias.php') ? 'text-warning' : '' ?>" href="categorias.php">
                        <i class="fas fa-tags"></i> Categorías
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($cual_pagina_es == 'usuarios.php') ? 'text-warning' : '' ?>" href="usuarios.php">
                        <i class="fas fa-users"></i> Usuarios
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="nav-item">
                    <a class="nav-link <?= ($cual_pagina_es == 'reportes.php') ? 'text-warning' : '' ?>" href="reportes.php">
                        <i class="fas fa-chart-bar"></i> Reportes
                    </a>
                </li>
                
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                        <img src="img/usuarios/<?= $foto_del_usuario ?>" class="rounded-circle avatar-nav me-2" alt="Avatar">
                        <?= htmlspecialchars($_SESSION['nombre']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end">
                        <li><span class="dropdown-header"><?= ucfirst($_SESSION['rol']) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Salir</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="container py-4">
