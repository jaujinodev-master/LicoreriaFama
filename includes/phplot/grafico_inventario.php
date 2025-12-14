<?php
require_once('../../CONEXION/conexion.php');
require_once('phplot/phplot.php');

// Conexión a la base de datos
$conexion = $conn;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
$conexion->set_charset("utf8");

// Consulta: productos vs stock
$sql = "SELECT producto, stock FROM tbl_inventario ORDER BY producto ASC";
$resultado = $conexion->query($sql);

$data = array();
if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $data[] = array($row['producto'], (float)$row['stock']);
    }
} else {
    die("No hay datos disponibles para el gráfico.");
}


// Crear gráfico PHPlot
$grafico = new PHPlot(800, 600);
$grafico->SetImageBorderType('plain');
$grafico->SetPlotType('bars');
$grafico->SetDataType('text-data');
$grafico->SetDataValues($data);

// Títulos
$grafico->SetTitle(utf8_decode("Gráfico de Productos vs Stock"));
$grafico->SetXTitle('Productos');
$grafico->SetYTitle('Cantidad en Stock');

// Configuración visual
$grafico->SetBackgroundColor('white');
$grafico->SetDrawYGrid(true);
$grafico->SetShading(2);
$grafico->SetXDataLabelPos('plotdown');
$grafico->SetXTickLabelPos('none');
$grafico->SetXTickPos('none');


// === Generar gráfico y guardarlo como imagen real ===
$grafico->SetIsInline(true); // evita salida directa al navegador
$grafico->SetOutputFile('grafico_inventario.jpg'); // guarda en la misma carpeta
$grafico->SetFileFormat('jpg'); // fuerza formato JPEG
$grafico->DrawGraph();


?>
