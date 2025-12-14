<?php
include 'config/conexion.php';
require 'includes/fpdf/fpdf.php';

session_start();
$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'admin';
$id_usuario = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : 0;

if ($rol == 'admin') {
    $condicion = "";
} else {
    $condicion = "WHERE usuario_id = $id_usuario";
}

$lista_ventas = mysqli_query($conexion, "SELECT v.*, u.usuario FROM ventas v JOIN usuarios u ON v.usuario_id = u.id $condicion ORDER BY v.fecha DESC");

class PDF extends FPDF {
    function Header() {
        if (file_exists('img/logo.png')) $this->Image('img/logo.png', 10, 8, 20);
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, utf8_decode('REPORTE DE VENTAS'), 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, utf8_decode('LICORERÍA FAMA'), 0, 1, 'C');
        $this->Cell(0, 5, 'Generado: ' . date('d/m/Y H:i'), 0, 1, 'C');
        $this->Ln(10);
        
        $this->SetFillColor(212, 175, 55);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(20, 7, 'ID', 1, 0, 'C', true);
        $this->Cell(40, 7, 'Fecha', 1, 0, 'C', true);
        $this->Cell(50, 7, 'Vendedor', 1, 0, 'C', true);
        $this->Cell(20, 7, 'Items', 1, 0, 'C', true);
        $this->Cell(40, 7, 'Total', 1, 1, 'C', true);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, utf8_decode('Página ') . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 9);

$total_general = 0;

while ($venta = mysqli_fetch_assoc($lista_ventas)) {
    $cantidad_items = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) as n FROM detalle_ventas WHERE venta_id = " . $venta['id']));
    
    $pdf->Cell(20, 6, str_pad($venta['id'], 6, '0', STR_PAD_LEFT), 1, 0, 'C');
    $pdf->Cell(40, 6, date('d/m/Y H:i', strtotime($venta['fecha'])), 1, 0, 'C');
    $pdf->Cell(50, 6, utf8_decode(strtoupper($venta['usuario'])), 1, 0, 'C');
    $pdf->Cell(20, 6, $cantidad_items['n'], 1, 0, 'C');
    $pdf->Cell(40, 6, 'S/ ' . number_format($venta['total'], 2), 1, 1, 'R');
    
    $total_general += $venta['total'];
}

$pdf->Ln(3);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(130, 8, 'TOTAL GENERAL:', 0, 0, 'R');
$pdf->Cell(40, 8, 'S/ ' . number_format($total_general, 2), 1, 1, 'R');

$pdf->Output();
?>
