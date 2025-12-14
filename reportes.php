<?php
include 'config/conexion.php';
include 'includes/header.php';

$id_usuario = $_SESSION['usuario_id'];
$rol = $_SESSION['rol'];

$cuantos_mostrar = 6;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_actual < 1) $pagina_actual = 1;
$desde_cual = ($pagina_actual - 1) * $cuantos_mostrar;

if ($rol == 'admin') {
    $donde = "";
    $donde_contar = "";
    $titulo = "Historial de Ventas (Todas)";
} else {
    $donde = "WHERE v.usuario_id = $id_usuario";
    $donde_contar = "WHERE usuario_id = $id_usuario";
    $titulo = "Mis Ventas";
}

$total = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) as total FROM ventas $donde_contar"))['total'];
$total_de_paginas = ceil($total / $cuantos_mostrar);

$lista_ventas = mysqli_query($conexion, "SELECT v.*, u.nombre as vendedor FROM ventas v JOIN usuarios u ON v.usuario_id = u.id $donde ORDER BY v.fecha DESC LIMIT $desde_cual, $cuantos_mostrar");

if ($rol == 'admin') {
    $consulta_grafico = "SELECT DATE(fecha) as dia, SUM(total) as monto FROM ventas WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(fecha) ORDER BY dia";
} else {
    $consulta_grafico = "SELECT DATE(fecha) as dia, SUM(total) as monto FROM ventas WHERE usuario_id = $id_usuario AND fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(fecha) ORDER BY dia";
}
$datos_grafico = mysqli_query($conexion, $consulta_grafico);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="text-warning"><i class="fas fa-chart-bar"></i> <?= $titulo ?></h2>
    <div>
        <?php if ($rol == 'admin'): ?>
        <a href="generar_pdf.php" target="_blank" class="btn btn-outline-danger">
            <i class="fas fa-file-pdf"></i> Reporte PDF
        </a>
        <a href="generar_estadisticas.php" target="_blank" class="btn btn-outline-info">
            <i class="fas fa-chart-pie"></i> Estadísticas PDF
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- GRÁFICO DE VENTAS -->
<div class="card card-dark mb-4">
    <div class="card-header text-warning">
        <i class="fas fa-chart-line"></i> Ventas Últimos 7 Días
    </div>
    <div class="card-body">
        <div id="graficoVentas" style="height: 250px;"></div>
    </div>
</div>

<!-- TABLA DE VENTAS -->
<div class="card card-dark">
    <div class="card-body p-0 table-responsive">
        <table class="table table-dark-custom table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <?php if ($rol == 'admin'): ?><th>Vendedor</th><?php endif; ?>
                    <th>Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($v = mysqli_fetch_assoc($lista_ventas)): ?>
                <tr>
                    <td><span class="badge bg-secondary">#<?= str_pad($v['id'], 6, '0', STR_PAD_LEFT) ?></span></td>
                    <td><?= date('d/m/Y H:i', strtotime($v['fecha'])) ?></td>
                    <?php if ($rol == 'admin'): ?><td><?= $v['vendedor'] ?></td><?php endif; ?>
                    <td class="fw-bold text-success">S/ <?= number_format($v['total'], 2) ?></td>
                    <td>
                        <a href="generar_boleta.php?id=<?= $v['id'] ?>" target="_blank" class="btn btn-sm btn-outline-warning">
                            <i class="fas fa-print"></i> Ticket
                        </a>
                        <button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#modal<?= $v['id'] ?>">
                            <i class="fas fa-eye"></i> Detalle
                        </button>
                        
                        <!-- Modal Detalle -->
                        <div class="modal fade" id="modal<?= $v['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content bg-dark text-light">
                                    <div class="modal-header border-secondary">
                                        <h5 class="modal-title text-warning">Venta #<?= $v['id'] ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body p-0">
                                        <table class="table table-dark-custom mb-0">
                                            <thead>
                                                <tr><th>Producto</th><th>Cant</th><th>Precio</th><th>Subtotal</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $det = mysqli_query($conexion, "SELECT d.*, p.nombre FROM detalle_ventas d JOIN productos p ON d.producto_id = p.id WHERE d.venta_id = " . $v['id']);
                                                while ($d = mysqli_fetch_assoc($det)):
                                                ?>
                                                <tr>
                                                    <td><?= $d['nombre'] ?></td>
                                                    <td><?= $d['cantidad'] ?></td>
                                                    <td><?= $d['precio_unitario'] ?></td>
                                                    <td><?= $d['subtotal'] ?></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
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
        <p class="text-center text-muted small mt-2 mb-0">Página <?= $pagina_actual ?> de <?= $total_de_paginas ?> (<?= $total ?> ventas)</p>
    </div>
    <?php endif; ?>
</div>

<!-- Google Charts -->
<script src="https://www.gstatic.com/charts/loader.js"></script>
<script>
google.charts.load('current', {'packages':['corechart']});
google.charts.setOnLoadCallback(function() {
    var data = google.visualization.arrayToDataTable([
        ['Día', 'Ventas S/'],
        <?php 
        if (mysqli_num_rows($datos_grafico) > 0) {
            mysqli_data_seek($datos_grafico, 0);
            while ($row = mysqli_fetch_assoc($datos_grafico)) {
                $dia = date('d/m', strtotime($row['dia']));
                echo "['" . $dia . "', " . (float)$row['monto'] . "],";
            }
        }
        ?>
    ]);
    
    var options = {
        backgroundColor: 'transparent',
        legend: {position: 'none'},
        colors: ['#d4af37'],
        hAxis: {textStyle: {color: '#ccc'}},
        vAxis: {textStyle: {color: '#ccc'}}
    };
    
    var chart = new google.visualization.ColumnChart(document.getElementById('graficoVentas'));
    chart.draw(data, options);
});
</script>

<?php include 'includes/footer.php'; ?>
