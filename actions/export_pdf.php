<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../vendor/autoload.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

if (!class_exists('FPDF')) {
    die("Error: FPDF not installed.");
}

$event_id = $_GET['event_id'] ?? null;
if (!$event_id) {
    die("Error: Please select an event to export.");
}

$stmt_ev = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt_ev->execute([$event_id]);
$event = $stmt_ev->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    die("Error: Event not found.");
}

$stmt_users = $pdo->prepare("SELECT u.name, u.email, r.created_at FROM registrations r JOIN users u ON r.user_id = u.id WHERE r.event_id = ? ORDER BY r.created_at ASC");
$stmt_users->execute([$event_id]);
$participants = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial','B',16);
        $this->Cell(0,10,'EventMaster Participant Report',0,1,'C');
        $this->Ln(5);
    }
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Page '.$this->PageNo(),0,0,'C');
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',12);
$pdf->SetFillColor(240, 240, 240);
$pdf->Cell(0, 10, ' Event Details ', 0, 1, 'L', true);
$pdf->SetFont('Arial','',11);
$pdf->Cell(40, 8, 'Type:', 0, 0); $pdf->Cell(0, 8, $event['event_type'] ?? 'Seminar', 0, 1);
$pdf->Cell(40, 8, 'Title:', 0, 0); $pdf->Cell(0, 8, $event['title'], 0, 1);
$pdf->Cell(40, 8, 'Date & Time:', 0, 0); $pdf->Cell(0, 8, date('M d, Y', strtotime($event['date'])) . ' at ' . date('h:i A', strtotime($event['time'] ?? '00:00:00')), 0, 1);
$pdf->Cell(40, 8, 'Location:', 0, 0); $pdf->Cell(0, 8, $event['location'], 0, 1);
$pdf->Cell(40, 8, 'Total Participants:', 0, 0); $pdf->Cell(0, 8, count($participants) . ' / ' . ($event['max_participants'] ?? 100), 0, 1);
$pdf->Ln(10);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(0, 10, ' Registered Participants ', 0, 1, 'L', true);

$pdf->SetFont('Arial','B',10);
$pdf->Cell(10, 8, '#', 1);
$pdf->Cell(70, 8, 'Name', 1);
$pdf->Cell(65, 8, 'Email', 1);
$pdf->Cell(45, 8, 'Registered At', 1);
$pdf->Ln();

$pdf->SetFont('Arial','',9);
$i = 1;
foreach ($participants as $p) {
    $pdf->Cell(10, 8, $i++, 1);
    $pdf->Cell(70, 8, substr($p['name'], 0, 40), 1);
    $pdf->Cell(65, 8, substr($p['email'], 0, 35), 1);
    $pdf->Cell(45, 8, date('M d, Y H:i', strtotime($p['created_at'])), 1);
    $pdf->Ln();
}

if (empty($participants)) {
    $pdf->Cell(190, 8, 'No participants registered.', 1, 1, 'C');
}

$filename = "Event_Report_" . preg_replace('/[^a-zA-Z0-9_\-]/', '_', ($event['event_type'] ?? 'Seminar') . '_' . $event['title']) . ".pdf";
$pdf->Output('D', $filename);
