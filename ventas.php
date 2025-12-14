<?php
include 'config/conexion.php';
include 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['finalizar'])) {
    $carrito_compras = isset($_SESSION['carrito']) ? $_SESSION['carrito'] : [];
    
    if (!empty($carrito_compras)) {
        $total = 0;
        foreach ($carrito_compras as $item) {
            $total += $item['subtotal'];
        }
        
        $usuario_id = $_SESSION['usuario_id'];
        mysqli_query($conexion, "INSERT INTO ventas (usuario_id, total) VALUES ($usuario_id, $total)");
        $venta_id = mysqli_insert_id($conexion);
        
        foreach ($carrito_compras as $item) {
            $id_producto = $item['id'];
            $cantidad = $item['cantidad'];
            $precio = $item['precio'];
            $subtotal = $item['subtotal'];
            
            mysqli_query($conexion, "INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES ($venta_id, $id_producto, $cantidad, $precio, $subtotal)");
            mysqli_query($conexion, "UPDATE productos SET stock = stock - $cantidad WHERE id = $id_producto");
        }
        
        unset($_SESSION['carrito']);
        
        header("Location: ventas.php?exito=$venta_id");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar'])) {
    $id_producto = (int)$_POST['producto_id'];
    $cantidad = (int)$_POST['cantidad'];
    
    if ($cantidad > 0) {
        $resultado_producto = mysqli_query($conexion, "SELECT * FROM productos WHERE id = $id_producto");
        $producto_encontrado = mysqli_fetch_assoc($resultado_producto);
        
        if ($producto_encontrado && $producto_encontrado['stock'] >= $cantidad) {
            if (!isset($_SESSION['carrito'])) {
                $_SESSION['carrito'] = [];
            }
            
            $ya_esta_en_carrito = false;
            foreach ($_SESSION['carrito'] as &$item) {
                if ($item['id'] == $id_producto) {
                    $item['cantidad'] += $cantidad;
                    $item['subtotal'] = $item['cantidad'] * $item['precio'];
                    $ya_esta_en_carrito = true;
                    break;
                }
            }
            
            if (!$ya_esta_en_carrito) {
                $_SESSION['carrito'][] = [
                    'id' => $producto_encontrado['id'],
                    'nombre' => $producto_encontrado['nombre'],
                    'precio' => $producto_encontrado['precio'],
                    'cantidad' => $cantidad,
                    'subtotal' => $producto_encontrado['precio'] * $cantidad
                ];
            }
        }
    }
    header("Location: ventas.php");
    exit;
}

if (isset($_GET['quitar'])) {
    $index = (int)$_GET['quitar'];
    if (isset($_SESSION['carrito'][$index])) {
        unset($_SESSION['carrito'][$index]);
        $_SESSION['carrito'] = array_values($_SESSION['carrito']);
    }
    header("Location: ventas.php");
    exit;
}

if (isset($_GET['vaciar'])) {
    unset($_SESSION['carrito']);
    header("Location: ventas.php");
    exit;
}

$productos_disponibles = mysqli_query($conexion, "SELECT p.*, c.nombre as categoria FROM productos p JOIN categorias c ON p.categoria_id = c.id WHERE p.stock > 0 ORDER BY c.nombre, p.nombre");

$carrito_compras = isset($_SESSION['carrito']) ? $_SESSION['carrito'] : [];
$total_a_pagar = 0;
foreach ($carrito_compras as $item) {
    $total_a_pagar += $item['subtotal'];
}

$usuario_id = $_SESSION['usuario_id'];
$ventas_del_dia = mysqli_query($conexion, "SELECT v.*, COUNT(d.id) as cantidad_items FROM ventas v LEFT JOIN detalle_ventas d ON v.id = d.venta_id WHERE v.usuario_id = $usuario_id AND DATE(v.fecha) = CURDATE() GROUP BY v.id ORDER BY v.fecha DESC");
?>

<h2 class="text-warning mb-4"><i class="fas fa-cash-register"></i> Punto de Venta</h2>

<?php if (isset($_GET['exito'])): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i> Venta registrada exitosamente. 
    <a href="generar_boleta.php?id=<?= $_GET['exito'] ?>" target="_blank" class="btn btn-sm btn-outline-dark ms-2">
        <i class="fas fa-print"></i> Imprimir Ticket
    </a>
</div>
<?php endif; ?>

<div class="row">
    <!-- PRODUCTOS -->
    <div class="col-lg-7 mb-4">
        <div class="card card-dark">
            <div class="card-header text-warning">
                <i class="fas fa-wine-bottle"></i> Productos Disponibles
            </div>
            <div class="card-body p-0 table-responsive" style="max-height: 500px; overflow-y: auto;">
                <table class="table table-dark-custom table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Agregar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($p = mysqli_fetch_assoc($productos_disponibles)): ?>
                        <tr>
                            <td class="fw-bold"><?= $p['nombre'] ?></td>
                            <td><small class="text-muted"><?= $p['categoria'] ?></small></td>
                            <td>S/ <?= number_format($p['precio'], 2) ?></td>
                            <td class="<?= ($p['stock'] <= 5) ? 'stock-bajo' : 'stock-ok' ?>"><?= $p['stock'] ?></td>
                            <td>
                                <form method="POST" class="d-flex gap-1">
                                    <input type="hidden" name="producto_id" value="<?= $p['id'] ?>">
                                    <input type="number" name="cantidad" value="1" min="1" max="<?= $p['stock'] ?>" 
                                           class="form-control form-control-sm form-control-dark" style="width: 60px;">
                                    <button type="submit" name="agregar" class="btn btn-sm btn-success">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- CARRITO -->
    <div class="col-lg-5 mb-4">
        <div class="card card-dark">
            <div class="card-header text-warning d-flex justify-content-between">
                <span><i class="fas fa-shopping-cart"></i> Carrito</span>
                <?php if (!empty($carrito_compras)): ?>
                <a href="ventas.php?vaciar=1" class="btn btn-sm btn-outline-danger">Vaciar</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if (empty($carrito_compras)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                    <p>Carrito vacío</p>
                </div>
                <?php else: ?>
                <table class="table table-dark-custom mb-0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cant</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($carrito_compras as $i => $item): ?>
                        <tr>
                            <td><?= $item['nombre'] ?></td>
                            <td><?= $item['cantidad'] ?></td>
                            <td>S/ <?= number_format($item['subtotal'], 2) ?></td>
                            <td>
                                <a href="ventas.php?quitar=<?= $i ?>" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-times"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-warning text-dark">
                            <th colspan="2">TOTAL</th>
                            <th colspan="2">S/ <?= number_format($total_a_pagar, 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
                <?php endif; ?>
            </div>
            <?php if (!empty($carrito_compras)): ?>
            <div class="card-footer">
                <form method="POST">
                    <button type="submit" name="finalizar" class="btn btn-gold w-100 py-2">
                        <i class="fas fa-check-circle"></i> FINALIZAR VENTA
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="col-md-12 mt-4">
    <div class="card card-dark">
        <div class="card-header text-warning">
            <i class="fas fa-history"></i> Ventas de Hoy
        </div>
        <div class="card-body p-0">
            <?php if (mysqli_num_rows($ventas_del_dia) == 0): ?>
            <div class="text-center text-muted py-4">
                <i class="fas fa-receipt fa-2x mb-2"></i>
                <p>Aún no hay ventas hoy</p>
            </div>
            <?php else: ?>
            <table class="table table-dark-custom table-hover mb-0">
                <thead>
                    <tr>
                        <th>Hora</th>
                        <th>Ticket</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($v = mysqli_fetch_assoc($ventas_del_dia)): ?>
                    <tr>
                        <td><?= date('H:i', strtotime($v['fecha'])) ?></td>
                        <td><span class="badge bg-secondary">#<?= str_pad($v['id'], 6, '0', STR_PAD_LEFT) ?></span></td>
                        <td><?= $v['cantidad_items'] ?> productos</td>
                        <td class="text-warning fw-bold">S/ <?= number_format($v['total'], 2) ?></td>
                        <td>
                            <a href="generar_boleta.php?id=<?= $v['id'] ?>" target="_blank" class="btn btn-sm btn-info" title="Ver ticket">
                                <i class="fas fa-receipt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

</div>

<?php include 'includes/footer.php'; ?>
