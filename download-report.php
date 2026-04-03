<?php
include('func.php');

$con = mysqli_connect("localhost", "root", "", "myhmsdb");

$reportId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($reportId <= 0) {
  http_response_code(400);
  echo "Invalid report id";
  exit;
}

$doctorName = $_SESSION['dname'] ?? '';
$patientPid = isset($_SESSION['pid']) ? (int) $_SESSION['pid'] : 0;
$isDoctor = $doctorName !== '';
$isPatient = $patientPid > 0;

if (!$isDoctor && !$isPatient) {
  http_response_code(401);
  echo "Please login";
  exit;
}

$res = mysqli_query($con, "select id,pid,appointment_id,original_name,stored_name,mime,size_bytes from reportstb where id='" . $reportId . "' limit 1");
if (!$res || mysqli_num_rows($res) === 0) {
  http_response_code(404);
  echo "Report not found";
  exit;
}
$row = mysqli_fetch_assoc($res);

$ownerPid = (int) $row['pid'];
$appointmentId = isset($row['appointment_id']) ? (int) $row['appointment_id'] : 0;

$allowed = false;
if ($isPatient && $patientPid === $ownerPid) {
  $allowed = true;
}

if (!$allowed && $isDoctor && $appointmentId > 0) {
  $check = mysqli_query(
    $con,
    "select ID from appointmenttb where ID='" . $appointmentId . "' and pid='" . $ownerPid . "' and doctor='" . mysqli_real_escape_string($con, $doctorName) . "' limit 1"
  );
  if ($check && mysqli_num_rows($check) > 0) {
    $allowed = true;
  }
}

if (!$allowed) {
  http_response_code(403);
  echo "Not allowed";
  exit;
}

$stored = basename($row['stored_name']);
$path = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'reports' . DIRECTORY_SEPARATOR . $stored;
if (!is_file($path)) {
  http_response_code(404);
  echo "File missing on server";
  exit;
}

$mime = $row['mime'] ?: 'application/octet-stream';
$name = $row['original_name'] ?: 'report';
$size = filesize($path);

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"');
header('Content-Length: ' . $size);
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: public');

readfile($path);
exit;

