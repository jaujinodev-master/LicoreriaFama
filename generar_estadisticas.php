<?php
include 'config/conexion.php';
require 'includes/fpdf/fpdf.php';

$consulta_categorias = "SELECT c.nombre, SUM(p.stock) as stock, SUM(p.stock * p.precio) as valor
           FROM productos p 
           JOIN categorias c ON p.categoria_id = c.id 
           GROUP BY c.nombre";
$resultado_categorias = mysqli_query($conexion, $consulta_categorias);

$datos_categorias = [];
$stock_maximo = 0;
while ($fila = mysqli_fetch_assoc($resultado_categorias)) {
    $datos_categorias[] = $fila;
    if ($fila['stock'] > $stock_maximo) $stock_maximo = $fila['stock'];
}

class PDF extends FPDF {
    function Header() {
        if (file_exists('img/logo.png')) $this->Image('img/logo.png', 10, 8, 20);
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, utf8_decode('ESTADÍSTICAS DE INVENTARIO'), 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, utf8_decode('LICORERÍA FAMA'), 0, 1, 'C');
        $this->Cell(0, 5, 'Generado: ' . date('d/m/Y H:i'), 0, 1, 'C');
        $this->Ln(15);
    }
}

$pdf = new PDF();
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, utf8_decode('STOCK POR CATEGORÍA'), 0, 1);
$pdf->Ln(3);

$posicion_x = 20;
$posicion_y = 55;
$ancho_grafico = 150;
$alto_grafico = 50;
$cantidad_barras = count($datos_categorias);
if ($cantidad_barras > 0) {
    $ancho_barra = ($ancho_grafico / $cantidad_barras) - 5;
}

$pdf->Line($posicion_x, $posicion_y, $posicion_x, $posicion_y + $alto_grafico);
$pdf->Line($posicion_x, $posicion_y + $alto_grafico, $posicion_x + $ancho_grafico, $posicion_y + $alto_grafico);

$indice = 0;
foreach ($datos_categorias as $categoria) {
    $altura_barra = ($stock_maximo > 0) ? ($categoria['stock'] / $stock_maximo) * $alto_grafico : 0;
    $pos_x_barra = $posicion_x + 5 + ($indice * ($ancho_barra + 5));
    $pos_y_barra = ($posicion_y + $alto_grafico) - $altura_barra;
    
    $pdf->SetFillColor(212, 175, 55);
    $pdf->Rect($pos_x_barra, $pos_y_barra, $ancho_barra, $altura_barra, 'F');
    
    $pdf->SetFont('Arial', 'B', 7);
    $pdf->SetXY($pos_x_barra, $pos_y_barra - 5);
    $pdf->Cell($ancho_barra, 5, $categoria['stock'], 0, 0, 'C');
    
    $pdf->SetXY($pos_x_barra, $posicion_y + $alto_grafico + 1);
    $pdf->SetFont('Arial', '', 6);
    $pdf->MultiCell($ancho_barra, 3, utf8_decode($categoria['nombre']), 0, 'C');
    
    $indice++;
}

$pdf->SetY($posicion_y + $alto_grafico + 20);
$pdf->Ln(5);

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, utf8_decode('DETALLE NUMÉRICO'), 0, 1);

$pdf->SetFillColor(50, 50, 50);
$pdf->SetTextColor(255);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(80, 8, utf8_decode('CATEGORÍA'), 1, 0, 'C', true);
$pdf->Cell(40, 8, 'STOCK', 1, 0, 'C', true);
$pdf->Cell(50, 8, 'VALOR (S/)', 1, 1, 'C', true);

$pdf->SetTextColor(0);
$pdf->SetFont('Arial', '', 10);

$total_stock = 0;
$total_valor = 0;

foreach ($datos_categorias as $categoria) {
    $pdf->Cell(80, 7, utf8_decode($categoria['nombre']), 1, 0);
    $pdf->Cell(40, 7, $categoria['stock'], 1, 0, 'C');
    $pdf->Cell(50, 7, number_format($categoria['valor'], 2), 1, 1, 'R');
    $total_stock += $categoria['stock'];
    $total_valor += $categoria['valor'];
}

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(80, 8, 'TOTALES', 1, 0, 'R');
$pdf->Cell(40, 8, $total_stock, 1, 0, 'C');
$pdf->Cell(50, 8, number_format($total_valor, 2), 1, 1, 'R');

$pdf->Output();
?>
