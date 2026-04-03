<?php
include('func.php');

$con = mysqli_connect("localhost", "root", "", "myhmsdb");

mysqli_query(
  $con,
  "CREATE TABLE IF NOT EXISTS reportstb (\n"
    . "  id INT(11) NOT NULL AUTO_INCREMENT,\n"
    . "  pid INT(11) NOT NULL,\n"
    . "  appointment_id INT(11) DEFAULT NULL,\n"
    . "  uploaded_by VARCHAR(16) NOT NULL,\n"
    . "  original_name VARCHAR(255) NOT NULL,\n"
    . "  stored_name VARCHAR(255) NOT NULL,\n"
    . "  mime VARCHAR(128) NOT NULL,\n"
    . "  size_bytes INT(11) NOT NULL,\n"
    . "  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,\n"
    . "  PRIMARY KEY (id),\n"
    . "  KEY idx_pid (pid),\n"
    . "  KEY idx_appointment_id (appointment_id)\n"
    . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$doctorName = $_SESSION['dname'] ?? '';
$patientPid = isset($_SESSION['pid']) ? (int) $_SESSION['pid'] : 0;

$isDoctor = $doctorName !== '';
$isPatient = $patientPid > 0;

$targetPid = isset($_GET['pid']) ? (int) $_GET['pid'] : 0;
$appointmentId = isset($_GET['appointment_id']) ? (int) $_GET['appointment_id'] : 0;

if ($isPatient) {
  $targetPid = $patientPid;
}

if (!$isDoctor && !$isPatient) {
  echo "<script>alert('Please login first.');window.location.href='index1.php';</script>";
  exit;
}

if ($isDoctor) {
  if ($targetPid <= 0 || $appointmentId <= 0) {
    echo "<script>alert('Missing patient or appointment.');window.location.href='doctor-panel.php';</script>";
    exit;
  }
  $check = mysqli_query(
    $con,
    "select ID from appointmenttb where ID='" . $appointmentId . "' and pid='" . $targetPid . "' and doctor='" . mysqli_real_escape_string($con, $doctorName) . "' limit 1"
  );
  if (!$check || mysqli_num_rows($check) === 0) {
    echo "<script>alert('Appointment not found for this doctor/patient.');window.location.href='doctor-panel.php';</script>";
    exit;
  }
}

if (isset($_POST['upload_report'])) {
  $appointmentIdPost = isset($_POST['appointment_id']) ? (int) $_POST['appointment_id'] : 0;
  $pidPost = isset($_POST['pid']) ? (int) $_POST['pid'] : 0;

  if ($isPatient) {
    $pidPost = $patientPid;
    $appointmentIdPost = null;
  }

  if (!isset($_FILES['report_file']) || $_FILES['report_file']['error'] !== UPLOAD_ERR_OK) {
    echo "<script>alert('Please choose a file to upload.');</script>";
  } else {
    $fileTmp = $_FILES['report_file']['tmp_name'];
    $origName = basename($_FILES['report_file']['name']);
    $size = (int) $_FILES['report_file']['size'];

    if ($size <= 0 || $size > (10 * 1024 * 1024)) {
      echo "<script>alert('File too large. Max 10MB.');</script>";
    } else {
      $finfo = new finfo(FILEINFO_MIME_TYPE);
      $mime = $finfo->file($fileTmp);
      $allowed = array(
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
      );

      if (!isset($allowed[$mime])) {
        echo "<script>alert('Only PDF, JPG, PNG files are allowed.');</script>";
      } else {
        $ext = $allowed[$mime];
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $destDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'reports';
        $destPath = $destDir . DIRECTORY_SEPARATOR . $stored;

        if (!is_dir($destDir)) {
          @mkdir($destDir, 0775, true);
        }

        if (move_uploaded_file($fileTmp, $destPath)) {
          $uploadedBy = $isDoctor ? 'doctor' : 'patient';
          $stmt = mysqli_prepare($con, "insert into reportstb(pid,appointment_id,uploaded_by,original_name,stored_name,mime,size_bytes) values(?,?,?,?,?,?,?)");
          mysqli_stmt_bind_param($stmt, 'iissssi', $pidPost, $appointmentIdPost, $uploadedBy, $origName, $stored, $mime, $size);
          $ok = mysqli_stmt_execute($stmt);
          mysqli_stmt_close($stmt);

          if ($ok) {
            echo "<script>alert('Report uploaded successfully.');</script>";
          } else {
            @unlink($destPath);
            echo "<script>alert('Database error while saving report.');</script>";
          }
        } else {
          echo "<script>alert('Unable to store uploaded file.');</script>";
        }
      }
    }
  }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
  <title>Upload Report - BOSS Hospital</title>
</head>
<body style="padding-top:30px;">
  <div class="container" style="max-width:720px;">
    <h3>Upload Medical Report</h3>
    <p class="text-muted">Allowed: PDF, JPG, PNG. Max 10MB.</p>

    <div class="card">
      <div class="card-body">
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="pid" value="<?php echo (int) $targetPid; ?>">
          <input type="hidden" name="appointment_id" value="<?php echo (int) $appointmentId; ?>">

          <?php if ($isDoctor) { ?>
            <div class="form-group">
              <label>Patient ID</label>
              <input class="form-control" value="<?php echo (int) $targetPid; ?>" readonly>
            </div>
            <div class="form-group">
              <label>Appointment ID</label>
              <input class="form-control" value="<?php echo (int) $appointmentId; ?>" readonly>
            </div>
          <?php } ?>

          <div class="form-group">
            <label>Choose file</label>
            <input type="file" class="form-control" name="report_file" accept=".pdf,.jpg,.jpeg,.png" required>
          </div>

          <button type="submit" class="btn btn-primary" name="upload_report">Upload</button>
          <a class="btn btn-secondary" href="<?php echo $isDoctor ? 'doctor-panel.php' : 'admin-panel.php'; ?>">Back</a>
        </form>
      </div>
    </div>
  </div>
</body>
</html>

