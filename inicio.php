<?php
include 'config/conexion.php';
include 'includes/header.php';

$id_usuario = $_SESSION['usuario_id'];
$rol = $_SESSION['rol'];

$consulta_productos = "SELECT COUNT(*) as total, SUM(stock) as stock FROM productos";
$info_productos = mysqli_fetch_assoc(mysqli_query($conexion, $consulta_productos));

$hoy = date('Y-m-d');
$consulta_mis_ventas = "SELECT COUNT(*) as num, COALESCE(SUM(total),0) as monto 
                 FROM ventas WHERE DATE(fecha) = '$hoy' AND usuario_id = $id_usuario";
$mis_ventas_hoy = mysqli_fetch_assoc(mysqli_query($conexion, $consulta_mis_ventas));

if ($rol == 'admin') {
    $consulta_ventas_totales = "SELECT COUNT(*) as num, COALESCE(SUM(total),0) as monto 
                       FROM ventas WHERE DATE(fecha) = '$hoy'";
    $ventas_totales_hoy = mysqli_fetch_assoc(mysqli_query($conexion, $consulta_ventas_totales));
}

$consulta_stock_bajo = "SELECT COUNT(*) as total FROM productos WHERE stock <= 5 AND categoria_id IS NOT NULL";
$productos_stock_bajo = mysqli_fetch_assoc(mysqli_query($conexion, $consulta_stock_bajo));

$consulta_grafico_categorias = "SELECT c.nombre, SUM(p.stock) as cantidad 
               FROM productos p 
               JOIN categorias c ON p.categoria_id = c.id 
               WHERE p.categoria_id IS NOT NULL
               GROUP BY c.nombre";
$resultado_categorias = mysqli_query($conexion, $consulta_grafico_categorias);

$consulta_grafico_ventas = "SELECT DATE(fecha) as dia, SUM(total) as monto 
                  FROM ventas 
                  WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                  GROUP BY DATE(fecha) ORDER BY dia";
$resultado_ventas = mysqli_query($conexion, $consulta_grafico_ventas);

$consulta_top_productos = "SELECT p.nombre, SUM(d.cantidad) as vendidos 
           FROM detalle_ventas d 
           JOIN productos p ON d.producto_id = p.id 
           GROUP BY p.id ORDER BY vendidos DESC LIMIT 5";
$productos_mas_vendidos = mysqli_query($conexion, $consulta_top_productos);

if ($rol == 'admin') {
    $ventas_del_dia = mysqli_query($conexion, "SELECT v.*, u.nombre as vendedor, COUNT(d.id) as cantidad_items FROM ventas v LEFT JOIN usuarios u ON v.usuario_id = u.id LEFT JOIN detalle_ventas d ON v.id = d.venta_id WHERE DATE(v.fecha) = CURDATE() GROUP BY v.id ORDER BY v.fecha DESC LIMIT 10");
} else {
    $ventas_del_dia = mysqli_query($conexion, "SELECT v.*, COUNT(d.id) as cantidad_items FROM ventas v LEFT JOIN detalle_ventas d ON v.id = d.venta_id WHERE v.usuario_id = $id_usuario AND DATE(v.fecha) = CURDATE() GROUP BY v.id ORDER BY v.fecha DESC LIMIT 10");
}
?>

<h2 class="text-warning mb-4"><i class="fas fa-tachometer-alt"></i> Panel de Control</h2>

<!-- TARJETAS RESUMEN -->
<div class="row g-3 mb-4">
    <!-- Mis Ventas -->
    <div class="col-md-3">
        <div class="card card-dark h-100">
            <div class="card-body text-center">
                <i class="fas fa-hand-holding-usd fa-2x text-success mb-2"></i>
                <h3 class="text-white">S/ <?= number_format($mis_ventas_hoy['monto'], 2) ?></h3>
                <p class="text-secondary mb-0">MIS VENTAS HOY</p>
                <small class="text-muted"><?= $mis_ventas_hoy['num'] ?> transacciones</small>
            </div>
        </div>
    </div>
    
    <?php if ($rol == 'admin'): ?>
    <!-- Ventas Totales (Admin) -->
    <div class="col-md-3">
        <div class="card card-dark h-100">
            <div class="card-body text-center">
                <i class="fas fa-store fa-2x text-primary mb-2"></i>
                <h3 class="text-white">S/ <?= number_format($ventas_totales_hoy['monto'], 2) ?></h3>
                <p class="text-secondary mb-0">VENTAS TIENDA HOY</p>
                <small class="text-muted"><?= $ventas_totales_hoy['num'] ?> transacciones</small>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Productos -->
    <div class="col-md-3">
        <div class="card card-dark h-100">
            <div class="card-body text-center">
                <i class="fas fa-wine-bottle fa-2x text-warning mb-2"></i>
                <h3 class="text-white"><?= $info_productos['total'] ?></h3>
                <p class="text-secondary mb-0">PRODUCTOS</p>
                <small class="text-muted">Stock: <?= $info_productos['stock'] ?> unidades</small>
            </div>
        </div>
    </div>
    
    <!-- Alertas -->
    <div class="col-md-3">
        <div class="card card-dark h-100">
            <div class="card-body text-center">
                <i class="fas fa-exclamation-triangle fa-2x text-danger mb-2"></i>
                <h3 class="text-white"><?= $productos_stock_bajo['total'] ?></h3>
                <p class="text-secondary mb-0">STOCK BAJO</p>
                <small class="text-muted">Requieren reposición</small>
            </div>
        </div>
    </div>
</div>

<!-- GRÁFICOS -->
<div class="row g-3 mb-4">
    <!-- Gráfico Inventario por Categoría -->
    <div class="col-lg-6">
        <div class="card card-dark">
            <div class="card-header text-warning">
                <i class="fas fa-chart-pie"></i> Inventario por Categoría
            </div>
            <div class="card-body">
                <div id="graficoCategoria" style="height: 300px;"></div>
            </div>
        </div>
    </div>
    
    <!-- Gráfico Ventas Últimos 7 días -->
    <div class="col-lg-6">
        <div class="card card-dark">
            <div class="card-header text-warning">
                <i class="fas fa-chart-line"></i> Ventas Últimos 7 Días
            </div>
            <div class="card-body">
                <div id="graficoVentas" style="height: 300px;"></div>
            </div>
        </div>
    </div>
</div>

<?php if ($rol == 'admin'): ?>
<!-- TOP PRODUCTOS (Solo Admin) -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-dark">
            <div class="card-header text-warning">
                <i class="fas fa-trophy"></i> Top 5 Productos Más Vendidos
            </div>
            <div class="card-body p-0">
                <table class="table table-dark-custom mb-0">
                    <thead>
                        <tr><th>Producto</th><th class="text-end">Unidades</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($top = mysqli_fetch_assoc($productos_mas_vendidos)): ?>
                        <tr>
                            <td><?= $top['nombre'] ?></td>
                            <td class="text-end fw-bold"><?= $top['vendidos'] ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card card-dark">
            <div class="card-header text-warning">
                <i class="fas fa-file-pdf"></i> Reportes Rápidos
            </div>
            <div class="card-body">
                <a href="generar_pdf.php" target="_blank" class="btn btn-outline-danger w-100 mb-2">
                    <i class="fas fa-file-pdf"></i> Reporte de Ventas (PDF)
                </a>
                <a href="generar_estadisticas.php" target="_blank" class="btn btn-outline-info w-100">
                    <i class="fas fa-chart-bar"></i> Estadísticas Inventario (PDF)
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://www.gstatic.com/charts/loader.js"></script>
<script>
google.charts.load('current', {'packages':['corechart']});
google.charts.setOnLoadCallback(mostrarGraficos);

function mostrarGraficos() {
    var datosCategorias = google.visualization.arrayToDataTable([
        ['Categoría', 'Stock'],
        <?php 
        mysqli_data_seek($resultado_categorias, 0);
        while ($fila = mysqli_fetch_assoc($resultado_categorias)) {
            echo "['" . $fila['nombre'] . "', " . (int)$fila['cantidad'] . "],";
        }
        ?>
    ]);
    
    var opcionesCategorias = {
        backgroundColor: 'transparent',
        legend: {position: 'right', textStyle: {color: '#ccc'}},
        pieHole: 0.4,
        colors: ['#d4af37', '#0dcaf0', '#dc3545', '#198754', '#6f42c1']
    };
    
    var graficoCategorias = new google.visualization.PieChart(document.getElementById('graficoCategoria'));
    graficoCategorias.draw(datosCategorias, opcionesCategorias);
    
    var datosVentas = google.visualization.arrayToDataTable([
        ['Día', 'Ventas S/'],
        <?php 
        mysqli_data_seek($resultado_ventas, 0);
        while ($fila = mysqli_fetch_assoc($resultado_ventas)) {
            $dia = date('d/m', strtotime($fila['dia']));
            echo "['" . $dia . "', " . (float)$fila['monto'] . "],";
        }
        ?>
    ]);
    
    var opcionesVentas = {
        backgroundColor: 'transparent',
        legend: {position: 'none'},
        colors: ['#d4af37'],
        hAxis: {textStyle: {color: '#ccc'}},
        vAxis: {textStyle: {color: '#ccc'}}
    };
    
    var graficoVentas = new google.visualization.ColumnChart(document.getElementById('graficoVentas'));
    graficoVentas.draw(datosVentas, opcionesVentas);
}
</script>

<div class="row mt-4">
    <div class="col-12">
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
                            <?php if ($rol == 'admin'): ?>
                            <th>Vendedor</th>
                            <?php endif; ?>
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
                            <?php if ($rol == 'admin'): ?>
                            <td><?= $v['vendedor'] ?></td>
                            <?php endif; ?>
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
