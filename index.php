<?php
session_start();
include 'config/conexion.php';

if (isset($_SESSION['usuario_id'])) {
    header("Location: inicio.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = $_POST['usuario'];
    $password = $_POST['password'];
    
    $consulta = "SELECT * FROM usuarios WHERE usuario = '$usuario' AND password = '$password' AND estado = 1";
    $buscar_usuario = mysqli_query($conexion, $consulta);
    
    if (mysqli_num_rows($buscar_usuario) == 1) {
        $datos_usuario = mysqli_fetch_assoc($buscar_usuario);
        
        $_SESSION['usuario_id'] = $datos_usuario['id'];
        $_SESSION['nombre'] = $datos_usuario['nombre'];
        $_SESSION['usuario'] = $datos_usuario['usuario'];
        $_SESSION['rol'] = $datos_usuario['rol'];
        $_SESSION['foto'] = $datos_usuario['foto'];
        
        header("Location: inicio.php");
        exit;
    } else {
        $error = "Usuario o contraseña incorrectos";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - LICORERÍA FAMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #1a1a1a;
            min-height: 100vh;
        }
        
        /* Contenedor principal dividido */
        .login-container {
            min-height: 100vh;
            display: flex;
        }
        
        /* Lado izquierdo - Imagen */
        .login-imagen {
            flex: 1;
            background: url('img/fondo.jpg') center/cover no-repeat;
            position: relative;
        }
        
        .login-imagen::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        
        /* Lado derecho - Formulario */
        .login-form {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0d0d0d;
            padding: 40px;
        }
        
        .form-box {
            width: 100%;
            max-width: 400px;
        }
        
        .form-control-dark {
            background-color: #2a2a2a;
            border: 1px solid #444;
            color: #fff;
        }
        
        .form-control-dark:focus {
            background-color: #333;
            border-color: #d4af37;
            color: #fff;
            box-shadow: 0 0 0 0.2rem rgba(212, 175, 55, 0.25);
        }
        
        .btn-gold {
            background-color: #d4af37;
            color: #000;
            font-weight: bold;
            border: none;
        }
        
        .btn-gold:hover {
            background-color: #c9a227;
            color: #000;
        }
        
        /* Responsive: en móvil ocultar imagen */
        @media (max-width: 768px) {
            .login-imagen {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    
    <!-- LADO IZQUIERDO: Imagen -->
    <div class="login-imagen"></div>
    
    <!-- LADO DERECHO: Formulario -->
    <div class="login-form">
        <div class="form-box text-center">
            
            <!-- Logo y título -->
            <img src="img/logo.png" alt="Logo" width="120" class="mb-3">
            <h3 class="text-warning fw-bold">LICORERÍA FAMA</h3>
            <p class="text-secondary mb-4">Sistema de Gestión</p>
            
            <!-- Mensaje de error -->
            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= $error ?></div>
            <?php endif; ?>
            
            <!-- Formulario -->
            <form method="POST">
                <div class="mb-3 text-start">
                    <label class="form-label text-secondary">Usuario</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-warning">
                            <i class="fas fa-user"></i>
                        </span>
                        <input type="text" name="usuario" class="form-control form-control-dark" 
                               placeholder="Ingrese su usuario" required>
                    </div>
                </div>
                
                <div class="mb-4 text-start">
                    <label class="form-label text-secondary">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-warning">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" name="password" class="form-control form-control-dark" 
                               placeholder="Ingrese su contraseña" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-gold w-100 py-2 mb-3">
                    <i class="fas fa-sign-in-alt"></i> INGRESAR
                </button>
            </form>
            
            <p class="text-muted small mt-4">
                <i class="fas fa-info-circle"></i> 
                Credenciales: admin/123 o vendedor/123
            </p>
            
        </div>
    </div>
    
</div>

</body>
</html>
