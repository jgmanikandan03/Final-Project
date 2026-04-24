<?php
include('func1.php');

if (!isset($_SESSION['pid']) && !isset($_SESSION['dname'])) {
    header('Location: index.php');
    exit();
}

if (!isset($_GET['ID'])) {
    die("Appointment ID missing!");
}

$appointmentID = $_GET['ID'];
$query = "";

// Fetch prescription details based on access level (Patient vs Doctor)
if (isset($_SESSION['pid'])) {
    $pid = $_SESSION['pid'];
    $query = "SELECT p.*, a.docFees FROM prestb p INNER JOIN appointmenttb a ON p.ID = a.ID WHERE p.pid = '$pid' AND p.ID = '$appointmentID'";
} else if (isset($_SESSION['dname'])) {
    $dname = $_SESSION['dname'];
    $query = "SELECT p.*, a.docFees FROM prestb p INNER JOIN appointmenttb a ON p.ID = a.ID WHERE p.doctor = '$dname' AND p.ID = '$appointmentID'";
}

$result = mysqli_query($con, $query);

if (mysqli_num_rows($result) == 0) {
    die("Prescription not found or unauthorized access!");
}

$row = mysqli_fetch_assoc($result);

// Include TCPDF library
require_once('TCPDF/tcpdf.php');

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('BOSS HOSPITAL');
$pdf->SetTitle('Medical Prescription');
$pdf->SetSubject('Prescription Document');

// Set header and footer data
$pdf->SetHeaderData('', 0, 'BOSS HOSPITAL', "Excellence in Healthcare\nContact: 1-800-BOSS-MED");
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 12);

// Prepare HTML content
$html = '
<h2>Medical Prescription</h2>
<table border="1" cellpadding="5">
    <tr>
        <td width="30%"><strong>Patient Name:</strong></td>
        <td width="70%">' . htmlspecialchars($row['fname'] . ' ' . $row['lname']) . '</td>
    </tr>
    <tr>
        <td><strong>Doctor Name:</strong></td>
        <td>Dr. ' . htmlspecialchars($row['doctor']) . '</td>
    </tr>
    <tr>
        <td><strong>Appointment Date:</strong></td>
        <td>' . htmlspecialchars($row['appdate']) . '</td>
    </tr>
    <tr>
        <td><strong>Appointment Time:</strong></td>
        <td>' . htmlspecialchars($row['apptime']) . '</td>
    </tr>
    <tr>
        <td><strong>Disease/Symptoms:</strong></td>
        <td>' . nl2br(htmlspecialchars($row['disease'])) . '</td>
    </tr>
    <tr>
        <td><strong>Allergies:</strong></td>
        <td>' . nl2br(htmlspecialchars($row['allergy'])) . '</td>
    </tr>
    <tr>
        <td colspan="2">
            <h3>Prescription</h3>
            <p>' . nl2br(htmlspecialchars($row['prescription'])) . '</p>
        </td>
    </tr>
</table>
<br><br>
<p><i>This is a computer-generated document. No signature is required.</i></p>
';

// Output the HTML content
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF document
$pdf->Output('Prescription_' . htmlspecialchars($row['fname'] . '_' . $row['lname']) . '.pdf', 'I');
?>
