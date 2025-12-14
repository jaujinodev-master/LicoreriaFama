    <?php
    require('../fpdf/fpdf.php');
    require('../../CONEXION/conexion.php');

    // Conexión
    $conexion = $conn;
    if ($conexion->connect_error) {
        die("Error de conexión: " . $conexion->connect_error);
    }
    $conexion->set_charset("utf8");

    // === CLASE PDF ===
    class PDF extends FPDF {
        function Header() {
            $logo = '../../IMG/logo.png';
            if(file_exists($logo)){
                $this->Image($logo,10,8,25);
            }
            $this->SetFont('Arial','B',14);
            $this->Cell(0,6,utf8_decode("Restobar - REPORTE DE INVENTARIO"),0,1,'C');
            $this->SetFont('Arial','',10);
            $this->SetTextColor(80,80,80);
            $this->Cell(0,5,utf8_decode("Dirección: Jr. Junin 498 - Jauja, Perú"),0,1,'C');
            $this->Cell(0,5,utf8_decode("Teléfono: (064) 123-456 | Email: contacto@lafama.pe"),0,1,'C');
            $this->SetDrawColor(200,200,200);
            $this->Line(10,35,200,35);
            $this->Ln(10);
        }

        function Footer() {
            $this->SetY(-20);
            $this->SetFont('Arial','I',8);
            $this->SetTextColor(100,100,100);
            $this->Line(10,$this->GetY(),200,$this->GetY());
            $this->Cell(0,6,utf8_decode("Generado el: ".date('d/m/Y H:i:s')),0,1,'L');
            $this->Cell(0,5,utf8_decode("RestoBar La Fama © Todos los derechos reservados"),0,0,'C');
            $this->Cell(0,5,utf8_decode('Página '.$this->PageNo().'/{nb}'),0,0,'R');
        }
    }

    // === CREACIÓN DEL PDF ===
    $pdf = new PDF('P','mm','A4');
    $pdf->AliasNbPages();
    $pdf->AddPage();

    // TÍTULO
    $pdf->SetFont('Arial','B',12);
    $titulo = "Gráfico y Reporte de Stock de Productos";
    $pdf->Cell(0,10,utf8_decode($titulo),0,1,'C');
    $pdf->Ln(5);
    // Generar el gráfico antes de crear el PDF
include('grafico_inventario.php');

    // GRAFICO
    $grafico = "grafico_inventario.jpg";
    if(file_exists($grafico)){
        $pdf->Image($grafico,25,$pdf->GetY(),160,80);
        $pdf->Ln(90);
    } else {
        $pdf->Cell(0,10,utf8_decode("No se encontró el gráfico."),0,1,'C');
        $pdf->Ln(10);
    }

    // ENCABEZADO DE TABLA
    $pdf->SetFont('Arial','B',10);
    $pdf->SetFillColor(23, 162, 184);
    $pdf->SetTextColor(255,255,255);
    $pdf->Cell(15,10,utf8_decode("ID"),1,0,'C',true);
    $pdf->Cell(60,10,utf8_decode("Producto"),1,0,'C',true);
    $pdf->Cell(35,10,utf8_decode("Categoría"),1,0,'C',true);
    $pdf->Cell(25,10,utf8_decode("Stock"),1,0,'C',true);
    $pdf->Cell(25,10,utf8_decode("Valor Total"),1,0,'C',true);
    $pdf->Cell(30,10,utf8_decode("Caducidad"),1,1,'C',true);

    // DATOS DE TABLA
    $pdf->SetFont('Arial','',9);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFillColor(245,245,245);
    $fill = false;

    // Consulta SQL sin filtro
    $sql = "SELECT id_inventario, producto, categoria, stock, valor_total, caducidad 
            FROM tbl_inventario ORDER BY producto ASC";
    $resultado = $conexion->query($sql);

    if ($resultado && $resultado->num_rows > 0) {
        while ($row = $resultado->fetch_assoc()) {
            $pdf->Cell(15,8,$row['id_inventario'],1,0,'C',$fill);
            $pdf->Cell(60,8,utf8_decode($row['producto']),1,0,'L',$fill);
            $pdf->Cell(35,8,utf8_decode($row['categoria']),1,0,'L',$fill);
            $pdf->Cell(25,8,$row['stock'],1,0,'C',$fill);
            $pdf->Cell(25,8,number_format($row['valor_total'],2),1,0,'C',$fill);
            $pdf->Cell(30,8,date('d/m/Y', strtotime($row['caducidad'])),1,1,'C',$fill);
            $fill = !$fill;
        }
    } else {
        $pdf->Cell(0,10,utf8_decode("No hay registros en el inventario."),1,1,'C');
    }

    $conexion->close();

    // SALIDA
    $pdf->Output('I','Reporte_Inventario_Productos.pdf');
    ?>
