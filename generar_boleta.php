<?php
include 'config/conexion.php';
require 'includes/fpdf/fpdf.php';

if (!isset($_GET['id'])) die("Venta no especificada");
$id = (int)$_GET['id'];

$consulta_venta = "SELECT v.*, u.nombre as vendedor FROM ventas v JOIN usuarios u ON v.usuario_id = u.id WHERE v.id = $id";
$datos_venta = mysqli_fetch_assoc(mysqli_query($conexion, $consulta_venta));
if (!$datos_venta) die("Venta no encontrada");

$productos_vendidos = mysqli_query($conexion, "SELECT d.*, p.nombre FROM detalle_ventas d JOIN productos p ON d.producto_id = p.id WHERE d.venta_id = $id");

$cantidad_productos = mysqli_num_rows($productos_vendidos);
$altura_ticket = 70 + ($cantidad_productos * 7);

$pdf = new FPDF('P', 'mm', array(80, $altura_ticket));
$pdf->AddPage();
$pdf->SetMargins(3, 3, 3);

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(74, 5, 'LICORERIA FAMA', 0, 1, 'C');
$pdf->SetFont('Arial', '', 7);
$pdf->Cell(74, 4, 'RUC: 20123456789', 0, 1, 'C');
$pdf->Cell(74, 4, 'Av. Principal 123 - Lima', 0, 1, 'C');
$pdf->Cell(74, 4, 'Telf: (01) 555-1234', 0, 1, 'C');
$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(74, 4, 'TICKET #' . str_pad($datos_venta['id'], 6, '0', STR_PAD_LEFT), 0, 1, 'C');
$pdf->SetFont('Arial', '', 7);
$pdf->Cell(74, 4, 'Fecha: ' . date('d/m/Y H:i', strtotime($datos_venta['fecha'])), 0, 1, 'L');
$pdf->Cell(74, 4, 'Vendedor: ' . utf8_decode($datos_venta['vendedor']), 0, 1, 'L');
$pdf->Ln(1);

$pdf->Cell(74, 0, '', 'T');
$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 7);
$pdf->Cell(35, 4, 'Producto', 0, 0, 'L');
$pdf->Cell(10, 4, 'Cant', 0, 0, 'C');
$pdf->Cell(14, 4, 'Precio', 0, 0, 'R');
$pdf->Cell(15, 4, 'Subtot', 0, 1, 'R');

$pdf->SetFont('Arial', '', 7);
while ($d = mysqli_fetch_assoc($productos_vendidos)) {
    $nombre = substr(utf8_decode($d['nombre']), 0, 18);
    $pdf->Cell(35, 4, $nombre, 0, 0, 'L');
    $pdf->Cell(10, 4, $d['cantidad'], 0, 0, 'C');
    $pdf->Cell(14, 4, $d['precio_unitario'], 0, 0, 'R');
    $pdf->Cell(15, 4, $d['subtotal'], 0, 1, 'R');
}

$pdf->Ln(1);
$pdf->Cell(74, 0, '', 'T');
$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(50, 5, 'TOTAL:', 0, 0, 'R');
$pdf->Cell(24, 5, 'S/ ' . number_format($datos_venta['total'], 2), 0, 1, 'R');

$pdf->Ln(3);
$pdf->SetFont('Arial', 'I', 7);
$pdf->Cell(74, 4, 'Gracias por su compra!', 0, 1, 'C');

$pdf->Output('I', 'Ticket_' . $id . '.pdf');
?>
