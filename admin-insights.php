<?php
include('func.php');
include('include/security.php');
require_role('admin');
date_default_timezone_set('Asia/Kolkata');
$con = mysqli_connect("localhost", "root", "", "myhmsdb");
if (!$con) {
  die("Database connection failed.");
}

function table_exists($con, $tableName)
{
  $tableName = mysqli_real_escape_string($con, $tableName);
  $res = mysqli_query($con, "SHOW TABLES LIKE '{$tableName}'");
  return $res && mysqli_num_rows($res) > 0;
}

function column_exists($con, $tableName, $columnName)
{
  $tableName = mysqli_real_escape_string($con, $tableName);
  $columnName = mysqli_real_escape_string($con, $columnName);
  $res = mysqli_query($con, "SHOW COLUMNS FROM `{$tableName}` LIKE '{$columnName}'");
  return $res && mysqli_num_rows($res) > 0;
}

$adminRole = $_SESSION['admin_role'] ?? 'operations_manager';
$canViewFinance = in_array($adminRole, array('owner', 'finance_admin'), true);

mysqli_query($con, "CREATE TABLE IF NOT EXISTS admin_kpi_catalogtb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  kpi_key VARCHAR(64) NOT NULL UNIQUE,
  kpi_name VARCHAR(128) NOT NULL,
  category VARCHAR(64) NOT NULL,
  formula_text VARCHAR(255) NOT NULL,
  refresh_cycle VARCHAR(32) NOT NULL DEFAULT 'daily',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($con, "CREATE TABLE IF NOT EXISTS admin_report_scheduletb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  report_name VARCHAR(128) NOT NULL,
  frequency VARCHAR(16) NOT NULL,
  recipient_email VARCHAR(128) NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'active',
  created_by VARCHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($con, "CREATE TABLE IF NOT EXISTS appointment_queuetb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  appointment_id INT(11) NOT NULL UNIQUE,
  pid INT(11) NOT NULL,
  doctor VARCHAR(64) NOT NULL,
  appdate DATE NOT NULL,
  apptime TIME NOT NULL,
  queue_no INT(11) NOT NULL,
  queue_status VARCHAR(32) NOT NULL DEFAULT 'waiting',
  wait_minutes INT(11) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_q_date (appdate),
  KEY idx_q_doc (doctor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($con, "CREATE TABLE IF NOT EXISTS patient_timeline_tb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  pid INT(11) NOT NULL,
  event_type VARCHAR(64) NOT NULL,
  event_label VARCHAR(255) NOT NULL,
  event_time DATETIME NOT NULL,
  source_ref VARCHAR(64) DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pt_pid (pid),
  KEY idx_pt_event_time (event_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($con, "CREATE TABLE IF NOT EXISTS analytics_alertstb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  alert_type VARCHAR(64) NOT NULL,
  severity VARCHAR(16) NOT NULL,
  alert_message VARCHAR(255) NOT NULL,
  alert_value VARCHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_alert_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($con, "CREATE TABLE IF NOT EXISTS reportstb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  pid INT(11) NOT NULL,
  appointment_id INT(11) DEFAULT NULL,
  uploaded_by VARCHAR(16) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  mime VARCHAR(128) NOT NULL,
  size_bytes INT(11) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pid (pid),
  KEY idx_appointment_id (appointment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($con, "CREATE TABLE IF NOT EXISTS appointment_reminderstb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  appointment_id INT(11) NOT NULL,
  reminder_type VARCHAR(16) NOT NULL,
  send_at DATETIME NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_reminder (appointment_id, reminder_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($con, "CREATE TABLE IF NOT EXISTS no_show_recoverytb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  appointment_id INT(11) NOT NULL UNIQUE,
  pid INT(11) NOT NULL,
  doctor VARCHAR(64) NOT NULL,
  issue_type VARCHAR(32) NOT NULL DEFAULT 'no_show',
  task_status VARCHAR(16) NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($con, "CREATE TABLE IF NOT EXISTS patient_feedbacktb (
  id INT(11) NOT NULL AUTO_INCREMENT,
  appointment_id INT(11) NOT NULL,
  pid INT(11) NOT NULL,
  rating INT(11) NOT NULL,
  comments VARCHAR(500) DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$kpiSeed = array(
  array('rev_total', 'Total Revenue', 'financial', 'SUM(docFees where payment=paid)', 'daily'),
  array('collection_rate', 'Collection Rate %', 'financial', 'paid appointments / total appointments * 100', 'daily'),
  array('tele_no_show', 'Telemedicine No-show %', 'telemedicine', 'cancelled_by_patient / total appointments * 100', 'daily'),
  array('doctor_utilization', 'Doctor Utilization %', 'operations', 'active appointments / total slots * 100', 'weekly'),
  array('repeat_patient_rate', 'Repeat Patient %', 'patient', 'patients with >1 visits / total patients * 100', 'monthly')
);
foreach ($kpiSeed as $kpi) {
  $stmt = mysqli_prepare($con, "INSERT IGNORE INTO admin_kpi_catalogtb(kpi_key,kpi_name,category,formula_text,refresh_cycle) VALUES(?,?,?,?,?)");
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'sssss', $kpi[0], $kpi[1], $kpi[2], $kpi[3], $kpi[4]);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  }
}

if (table_exists($con, 'appointmenttb')) {
  $queueSeedRes = mysqli_query($con, "SELECT a.ID,a.pid,a.doctor,a.appdate,a.apptime
    FROM appointmenttb a
    WHERE a.userStatus=1 AND a.doctorStatus=1 AND a.appdate>=CURDATE()
    ORDER BY a.appdate ASC, a.doctor ASC, a.apptime ASC");
  $queueNoByGroup = array();
  if ($queueSeedRes) {
    while ($qa = mysqli_fetch_assoc($queueSeedRes)) {
      $groupKey = $qa['appdate'] . '|' . $qa['doctor'];
      if (!isset($queueNoByGroup[$groupKey])) {
        $queueNoByGroup[$groupKey] = 1;
      } else {
        $queueNoByGroup[$groupKey]++;
      }
      $waitMins = 0;
      $appTs = strtotime($qa['appdate'] . ' ' . $qa['apptime']);
      if ($appTs !== false) {
        $waitMins = max(0, (int) floor((time() - $appTs) / 60));
      }
      $stmtQ = mysqli_prepare($con, "INSERT IGNORE INTO appointment_queuetb(appointment_id,pid,doctor,appdate,apptime,queue_no,queue_status,wait_minutes) VALUES(?,?,?,?,?,?,?,?)");
      if ($stmtQ) {
        $queueStatus = 'waiting';
        mysqli_stmt_bind_param($stmtQ, 'iisssisi', $qa['ID'], $qa['pid'], $qa['doctor'], $qa['appdate'], $qa['apptime'], $queueNoByGroup[$groupKey], $queueStatus, $waitMins);
        mysqli_stmt_execute($stmtQ);
        mysqli_stmt_close($stmtQ);
      }
    }
  }
}

if (table_exists($con, 'appointmenttb')) {
  mysqli_query($con, "INSERT INTO appointment_reminderstb(appointment_id,reminder_type,send_at)
  SELECT a.ID,'T-24h', DATE_SUB(CONCAT(a.appdate,' ',a.apptime), INTERVAL 24 HOUR)
  FROM appointmenttb a
  WHERE a.userStatus=1 AND a.doctorStatus=1
  AND NOT EXISTS (
    SELECT 1 FROM appointment_reminderstb r WHERE r.appointment_id=a.ID AND r.reminder_type='T-24h'
  )");
  mysqli_query($con, "INSERT INTO appointment_reminderstb(appointment_id,reminder_type,send_at)
  SELECT a.ID,'T-2h', DATE_SUB(CONCAT(a.appdate,' ',a.apptime), INTERVAL 2 HOUR)
  FROM appointmenttb a
  WHERE a.userStatus=1 AND a.doctorStatus=1
  AND NOT EXISTS (
    SELECT 1 FROM appointment_reminderstb r WHERE r.appointment_id=a.ID AND r.reminder_type='T-2h'
  )");
  mysqli_query($con, "INSERT INTO no_show_recoverytb(appointment_id,pid,doctor)
  SELECT a.ID,a.pid,a.doctor
  FROM appointmenttb a
  WHERE a.appdate < CURDATE() AND a.userStatus=1 AND a.doctorStatus=1
  AND NOT EXISTS (
    SELECT 1 FROM no_show_recoverytb n WHERE n.appointment_id=a.ID
  )");
}

if (table_exists($con, 'appointmenttb')) {
  mysqli_query($con, "INSERT INTO patient_timeline_tb(pid,event_type,event_label,event_time,source_ref)
  SELECT a.pid,'appointment_booked',CONCAT('Appointment booked with ',a.doctor),CONCAT(a.appdate,' ',a.apptime),CONCAT('A#',a.ID)
  FROM appointmenttb a
  WHERE NOT EXISTS (
    SELECT 1 FROM patient_timeline_tb pt WHERE pt.source_ref=CONCAT('A#',a.ID) AND pt.event_type='appointment_booked'
  )");
}
if (table_exists($con, 'prestb')) {
  mysqli_query($con, "INSERT INTO patient_timeline_tb(pid,event_type,event_label,event_time,source_ref)
  SELECT p.pid,'prescription_added',CONCAT('Prescription added by ',p.doctor),CONCAT(p.appdate,' ',p.apptime),CONCAT('P#',p.ID)
  FROM prestb p
  WHERE NOT EXISTS (
    SELECT 1 FROM patient_timeline_tb pt WHERE pt.source_ref=CONCAT('P#',p.ID) AND pt.event_type='prescription_added'
  )");
}
if (table_exists($con, 'reportstb')) {
  mysqli_query($con, "INSERT INTO patient_timeline_tb(pid,event_type,event_label,event_time,source_ref)
  SELECT r.pid,'report_uploaded',CONCAT('Report uploaded: ',r.original_name),r.created_at,CONCAT('R#',r.id)
  FROM reportstb r
  WHERE NOT EXISTS (
    SELECT 1 FROM patient_timeline_tb pt WHERE pt.source_ref=CONCAT('R#',r.id) AND pt.event_type='report_uploaded'
  )");
}

if (isset($_POST['save_report_schedule'])) {
  verify_csrf_or_die();
  $reportName = trim($_POST['report_name']);
  $frequency = trim($_POST['frequency']);
  $recipient = trim($_POST['recipient_email']);
  $createdBy = $_SESSION['username1'];
  if ($reportName !== '' && $frequency !== '' && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    $stmt = mysqli_prepare($con, "INSERT INTO admin_report_scheduletb(report_name,frequency,recipient_email,created_by) VALUES(?,?,?,?)");
    mysqli_stmt_bind_param($stmt, 'ssss', $reportName, $frequency, $recipient, $createdBy);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $statusMsg = 'Report schedule saved.';
  }
}

if (isset($_POST['update_queue_status'])) {
  verify_csrf_or_die();
  $queueId = (int) ($_POST['queue_id'] ?? 0);
  $queueStatus = clean_text($_POST['queue_status'] ?? 'waiting', 32);
  if ($queueId > 0 && in_array($queueStatus, array('waiting', 'in_consultation', 'completed', 'no_show'), true)) {
    $stmt = mysqli_prepare($con, "UPDATE appointment_queuetb SET queue_status=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'si', $queueStatus, $queueId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  }
}

$totalAppointments = 0;
$activeAppointments = 0;
$cancelledAppointments = 0;
$paidAppointments = 0;
$totalRevenue = 0;

if (table_exists($con, 'appointmenttb')) {
  $totalAppointments = (int) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM appointmenttb"))['c'] ?? 0);
  $activeAppointments = (int) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM appointmenttb WHERE userStatus=1 AND doctorStatus=1"))['c'] ?? 0);
  $cancelledAppointments = (int) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM appointmenttb WHERE userStatus=0 OR doctorStatus=0"))['c'] ?? 0);
  if (column_exists($con, 'appointmenttb', 'payment')) {
    $paidAppointments = (int) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM appointmenttb WHERE LOWER(payment)='paid'"))['c'] ?? 0);
    $totalRevenue = (float) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COALESCE(SUM(docFees),0) amount FROM appointmenttb WHERE LOWER(payment)='paid'"))['amount'] ?? 0);
  } else {
    $paidAppointments = $activeAppointments;
    $totalRevenue = (float) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COALESCE(SUM(docFees),0) amount FROM appointmenttb WHERE userStatus=1 AND doctorStatus=1"))['amount'] ?? 0);
  }
}
$collectionRate = $totalAppointments > 0 ? round(($paidAppointments / $totalAppointments) * 100, 2) : 0;
$noShowRate = $totalAppointments > 0 ? round(($cancelledAppointments / $totalAppointments) * 100, 2) : 0;
$funnelBooked = $totalAppointments;
$funnelAttended = $activeAppointments;
$funnelPrescribed = table_exists($con, 'prestb') ? (int) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM prestb"))['c'] ?? 0) : 0;
$funnelPaid = $paidAppointments;
$aging0to7 = table_exists($con, 'appointmenttb') && column_exists($con, 'appointmenttb', 'payment')
  ? (int) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM appointmenttb WHERE LOWER(IFNULL(payment,'')) <> 'paid' AND appdate >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"))['c'] ?? 0) : 0;
$aging8to30 = table_exists($con, 'appointmenttb') && column_exists($con, 'appointmenttb', 'payment')
  ? (int) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM appointmenttb WHERE LOWER(IFNULL(payment,'')) <> 'paid' AND appdate < DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND appdate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"))['c'] ?? 0) : 0;
$aging31plus = table_exists($con, 'appointmenttb') && column_exists($con, 'appointmenttb', 'payment')
  ? (int) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM appointmenttb WHERE LOWER(IFNULL(payment,'')) <> 'paid' AND appdate < DATE_SUB(CURDATE(), INTERVAL 30 DAY)"))['c'] ?? 0) : 0;
$avgRating = (float) (mysqli_fetch_assoc(mysqli_query($con, "SELECT COALESCE(AVG(rating),0) avg_rating FROM patient_feedbacktb"))['avg_rating'] ?? 0);

$forecastNextWeek = round(($activeAppointments * 1.12), 0);
$forecastRevenue = round(($totalRevenue * 1.08), 2);
$insightText = "Today insights: Collection rate is {$collectionRate}%. No-show rate is {$noShowRate}%. Forecast suggests {$forecastNextWeek} active appointments next week.";
$insightText .= " Reminder schedule supports T-24h and T-2h notifications.";

$spikeLimit = 35;
if ($noShowRate > $spikeLimit) {
  mysqli_query($con, "INSERT INTO analytics_alertstb(alert_type,severity,alert_message,alert_value)
  SELECT 'no_show_spike','high','No-show rate crossed threshold','{$noShowRate}%'
  FROM DUAL
  WHERE NOT EXISTS (
    SELECT 1 FROM analytics_alertstb WHERE alert_type='no_show_spike' AND DATE(created_at)=CURDATE()
  )");
}
if ($collectionRate < 50) {
  mysqli_query($con, "INSERT INTO analytics_alertstb(alert_type,severity,alert_message,alert_value)
  SELECT 'billing_failure_risk','medium','Collection rate is below expected level','{$collectionRate}%'
  FROM DUAL
  WHERE NOT EXISTS (
    SELECT 1 FROM analytics_alertstb WHERE alert_type='billing_failure_risk' AND DATE(created_at)=CURDATE()
  )");
}

// Additional Analytics Queries for new charts
$revenueByDoctorLabels = [];
$revenueByDoctorData = [];
$revDocQuery = mysqli_query($con, "SELECT doctor, SUM(docFees) as rev FROM appointmenttb WHERE userStatus=1 AND doctorStatus=1 GROUP BY doctor ORDER BY rev DESC LIMIT 5");
if ($revDocQuery) {
  while ($row = mysqli_fetch_assoc($revDocQuery)) {
    $revenueByDoctorLabels[] = $row['doctor'];
    $revenueByDoctorData[] = $row['rev'] ?: 0;
  }
}

$appointmentsPerMonthLabels = [];
$appointmentsPerMonthData = [];
$appMonthQuery = mysqli_query($con, "SELECT DATE_FORMAT(appdate, '%b %Y') as month, COUNT(*) as count FROM appointmenttb GROUP BY YEAR(appdate), MONTH(appdate), DATE_FORMAT(appdate, '%b %Y') ORDER BY YEAR(appdate) DESC, MONTH(appdate) DESC LIMIT 6");
if ($appMonthQuery) {
  while ($row = mysqli_fetch_assoc($appMonthQuery)) {
    // Prepend to array to show oldest first in chart
    array_unshift($appointmentsPerMonthLabels, $row['month']);
    array_unshift($appointmentsPerMonthData, $row['count']);
  }
}


if (isset($_GET['export']) && $_GET['export'] === 'csv') {
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment; filename="admin_kpi_report.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, array('Metric', 'Value'));
  fputcsv($out, array('Total Appointments', $totalAppointments));
  fputcsv($out, array('Active Appointments', $activeAppointments));
  fputcsv($out, array('Cancelled Appointments', $cancelledAppointments));
  fputcsv($out, array('Collection Rate %', $collectionRate));
  fputcsv($out, array('No-show Rate %', $noShowRate));
  if ($canViewFinance) {
    fputcsv($out, array('Total Revenue', $totalRevenue));
    fputcsv($out, array('Revenue Forecast', $forecastRevenue));
  }
  fclose($out);
  exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
  require_once("TCPDF/tcpdf.php");
  $pdf = new TCPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
  $pdf->SetPrintHeader(false);
  $pdf->SetPrintFooter(false);
  $pdf->AddPage();
  $html = "<h2>Admin KPI Report</h2><table border='1' cellpadding='6'>
  <tr><th>Metric</th><th>Value</th></tr>
  <tr><td>Total Appointments</td><td>{$totalAppointments}</td></tr>
  <tr><td>Active Appointments</td><td>{$activeAppointments}</td></tr>
  <tr><td>Cancelled Appointments</td><td>{$cancelledAppointments}</td></tr>
  <tr><td>Collection Rate %</td><td>{$collectionRate}</td></tr>
  <tr><td>No-show Rate %</td><td>{$noShowRate}</td></tr>";
  if ($canViewFinance) {
    $html .= "<tr><td>Total Revenue</td><td>{$totalRevenue}</td></tr><tr><td>Revenue Forecast</td><td>{$forecastRevenue}</td></tr>";
  }
  $html .= "</table><br/><p>{$insightText}</p>";
  $pdf->writeHTML($html);
  $pdf->Output('admin_kpi_report.pdf', 'I');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Admin Insights - BOSS Hospital</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
  <script src="vendor/Chart.js/Chart.min.js"></script>
</head>
<body style="background:#f8f9fa;">
  <div class="container-fluid" style="padding:25px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Hospital Command Center</h3>
      <div>
        <a class="btn btn-outline-secondary" href="admin-panel1.php">Back to Admin Panel</a>
        <a class="btn btn-success" href="admin-insights.php?export=csv">Export CSV</a>
        <a class="btn btn-danger" href="admin-insights.php?export=pdf">Export PDF</a>
      </div>
    </div>
    <?php if (!empty($statusMsg)) { ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($statusMsg); ?></div>
    <?php } ?>

    <div class="row">
      <div class="col-md-2"><div class="card"><div class="card-body"><small>Total Appointments</small><h4><?php echo $totalAppointments; ?></h4></div></div></div>
      <div class="col-md-2"><div class="card"><div class="card-body"><small>Active</small><h4><?php echo $activeAppointments; ?></h4></div></div></div>
      <div class="col-md-2"><div class="card"><div class="card-body"><small>Cancelled</small><h4><?php echo $cancelledAppointments; ?></h4></div></div></div>
      <div class="col-md-2"><div class="card"><div class="card-body"><small>Collection Rate</small><h4><?php echo $collectionRate; ?>%</h4></div></div></div>
      <div class="col-md-2"><div class="card"><div class="card-body"><small>No-show Rate</small><h4><?php echo $noShowRate; ?>%</h4></div></div></div>
      <div class="col-md-2"><div class="card"><div class="card-body"><small>Revenue</small><h4><?php echo $canViewFinance ? $totalRevenue : 'Role Locked'; ?></h4></div></div></div>
    </div>

    <div class="row mt-4">
      <div class="col-md-6">
        <div class="card"><div class="card-body">
          <h5>KPI Catalog</h5>
          <table class="table table-sm table-bordered">
            <thead><tr><th>KPI</th><th>Category</th><th>Formula</th><th>Cycle</th></tr></thead>
            <tbody>
            <?php $kpiRes = mysqli_query($con, "SELECT kpi_name,category,formula_text,refresh_cycle FROM admin_kpi_catalogtb ORDER BY category,kpi_name");
            while ($k = mysqli_fetch_assoc($kpiRes)) { ?>
              <tr>
                <td><?php echo htmlspecialchars($k['kpi_name']); ?></td>
                <td><?php echo htmlspecialchars($k['category']); ?></td>
                <td><?php echo htmlspecialchars($k['formula_text']); ?></td>
                <td><?php echo htmlspecialchars($k['refresh_cycle']); ?></td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
        </div></div>
      </div>
      <div class="col-md-6">
        <div class="card"><div class="card-body">
          <h5>Schedule Email Reports</h5>
          <form method="post">
            <?php echo csrf_input(); ?>
            <div class="form-row">
              <div class="col"><input class="form-control" name="report_name" placeholder="Report Name" required></div>
              <div class="col">
                <select class="form-control" name="frequency" required>
                  <option value="">Frequency</option><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option>
                </select>
              </div>
              <div class="col"><input class="form-control" name="recipient_email" type="email" placeholder="Recipient Email" required></div>
              <div class="col-auto"><button class="btn btn-primary" name="save_report_schedule">Save</button></div>
            </div>
          </form>
          <table class="table table-sm mt-3">
            <thead><tr><th>Report</th><th>Frequency</th><th>Email</th><th>Status</th></tr></thead>
            <tbody>
              <?php $schedRes = mysqli_query($con, "SELECT report_name,frequency,recipient_email,status FROM admin_report_scheduletb ORDER BY id DESC LIMIT 10");
              while ($s = mysqli_fetch_assoc($schedRes)) { ?>
                <tr>
                  <td><?php echo htmlspecialchars($s['report_name']); ?></td>
                  <td><?php echo htmlspecialchars($s['frequency']); ?></td>
                  <td><?php echo htmlspecialchars($s['recipient_email']); ?></td>
                  <td><?php echo htmlspecialchars($s['status']); ?></td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div></div>
      </div>
    </div>

    <div class="row mt-4">
      <div class="col-md-6">
        <div class="card"><div class="card-body">
          <h5>Appointment Queue Management</h5>
          <table class="table table-bordered table-sm">
            <thead><tr><th>Date</th><th>Doctor</th><th>Queue #</th><th>Patient</th><th>Status</th></tr></thead>
            <tbody>
              <?php $queueRes = mysqli_query($con, "SELECT id,appdate,doctor,queue_no,pid,queue_status FROM appointment_queuetb ORDER BY appdate DESC,doctor,queue_no LIMIT 25");
              while ($q = mysqli_fetch_assoc($queueRes)) { ?>
                <tr>
                  <td><?php echo htmlspecialchars($q['appdate']); ?></td>
                  <td><?php echo htmlspecialchars($q['doctor']); ?></td>
                  <td><?php echo (int) $q['queue_no']; ?></td>
                  <td><?php echo (int) $q['pid']; ?></td>
                  <td>
                    <form method="post" class="form-inline">
                      <?php echo csrf_input(); ?>
                      <input type="hidden" name="queue_id" value="<?php echo (int) $q['id']; ?>">
                      <select name="queue_status" class="form-control form-control-sm mr-1">
                        <?php foreach (array('waiting','in_consultation','completed','no_show') as $qs) { ?>
                          <option value="<?php echo $qs; ?>" <?php echo ($q['queue_status'] === $qs) ? 'selected' : ''; ?>><?php echo $qs; ?></option>
                        <?php } ?>
                      </select>
                      <button class="btn btn-sm btn-outline-primary" name="update_queue_status">Save</button>
                    </form>
                  </td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div></div>
      </div>
      <div class="col-md-6">
        <div class="card"><div class="card-body">
          <h5>Patient Timeline</h5>
          <form method="get" class="form-inline mb-2">
            <input type="number" min="1" name="pid" class="form-control mr-2" placeholder="Enter Patient ID" value="<?php echo isset($_GET['pid']) ? (int)$_GET['pid'] : ''; ?>">
            <button class="btn btn-outline-primary">Load Timeline</button>
          </form>
          <div style="max-height:300px;overflow-y:auto;">
            <ul class="list-group">
              <?php
              $selectedPid = isset($_GET['pid']) ? (int) $_GET['pid'] : 0;
              $timelineQuery = $selectedPid > 0
                ? "SELECT event_label,event_time,event_type FROM patient_timeline_tb WHERE pid={$selectedPid} ORDER BY event_time DESC LIMIT 20"
                : "SELECT event_label,event_time,event_type FROM patient_timeline_tb ORDER BY event_time DESC LIMIT 20";
              $tlRes = mysqli_query($con, $timelineQuery);
              while ($t = mysqli_fetch_assoc($tlRes)) { ?>
                <li class="list-group-item">
                  <strong><?php echo htmlspecialchars($t['event_type']); ?></strong> - <?php echo htmlspecialchars($t['event_label']); ?>
                  <div class="text-muted" style="font-size:12px;"><?php echo htmlspecialchars($t['event_time']); ?></div>
                </li>
              <?php } ?>
            </ul>
          </div>
        </div></div>
      </div>
    </div>

    <div class="row mt-4">
      <div class="col-md-4">
        <div class="card"><div class="card-body">
          <h5>Payment Aging Buckets</h5>
          <table class="table table-sm">
            <tr><td>0-7 days</td><td><?php echo $aging0to7; ?></td></tr>
            <tr><td>8-30 days</td><td><?php echo $aging8to30; ?></td></tr>
            <tr><td>31+ days</td><td><?php echo $aging31plus; ?></td></tr>
            <tr><td>Avg Feedback</td><td><?php echo round($avgRating, 2); ?>/5</td></tr>
          </table>
        </div></div>
      </div>
      <div class="col-md-8">
        <div class="card"><div class="card-body">
          <h5>Telemedicine Funnel</h5>
          <canvas id="funnelChart"></canvas>
        </div></div>
      </div>
    </div>

    <div class="row mt-4">
      <div class="col-md-7">
        <div class="card"><div class="card-body">
          <h5>Revenue and Appointment Forecast</h5>
          <canvas id="forecastChart"></canvas>
        </div></div>
      </div>
      <div class="col-md-5">
        <div class="card"><div class="card-body">
          <h5>Alerts + AI Summary</h5>
          <p><?php echo htmlspecialchars($insightText); ?></p>
          <table class="table table-sm">
            <thead><tr><th>Type</th><th>Severity</th><th>Message</th><th>Value</th></tr></thead>
            <tbody>
              <?php $alertRes = mysqli_query($con, "SELECT alert_type,severity,alert_message,alert_value FROM analytics_alertstb ORDER BY id DESC LIMIT 8");
              while ($a = mysqli_fetch_assoc($alertRes)) { ?>
                <tr>
                  <td><?php echo htmlspecialchars($a['alert_type']); ?></td>
                  <td><?php echo htmlspecialchars($a['severity']); ?></td>
                  <td><?php echo htmlspecialchars($a['alert_message']); ?></td>
                  <td><?php echo htmlspecialchars($a['alert_value']); ?></td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div></div>
      </div>
    </div>

    <!-- Advanced Analytics Dashboards -->
    <div class="row mt-4">
      <div class="col-md-6">
        <div class="card"><div class="card-body">
          <h5>Revenue by Doctor (Top 5)</h5>
          <canvas id="revenueDoctorChart"></canvas>
        </div></div>
      </div>
      <div class="col-md-6">
        <div class="card"><div class="card-body">
          <h5>Appointments per Month</h5>
          <canvas id="appointmentsMonthChart"></canvas>
        </div></div>
      </div>
    </div>

  </div>
  <script>
    new Chart(document.getElementById('forecastChart').getContext('2d'), {
      type: 'bar',
      data: {
        labels: ['Current Active', 'Forecast Active', 'Current Revenue', 'Forecast Revenue'],
        datasets: [{
          label: 'Forecast Overview',
          backgroundColor: ['#009688', '#4db6ac', '#3f51b5', '#7986cb'],
          data: [<?php echo $activeAppointments; ?>, <?php echo $forecastNextWeek; ?>, <?php echo $canViewFinance ? $totalRevenue : 0; ?>, <?php echo $canViewFinance ? $forecastRevenue : 0; ?>]
        }]
      },
      options: {legend: {display: false}}
    });
    new Chart(document.getElementById('funnelChart').getContext('2d'), {
      type: 'line',
      data: {
        labels: ['Booked', 'Attended', 'Prescribed', 'Paid'],
        datasets: [{
          label: 'Care Funnel',
          borderColor: '#009688',
          backgroundColor: 'rgba(0,150,136,0.12)',
          data: [<?php echo $funnelBooked; ?>, <?php echo $funnelAttended; ?>, <?php echo $funnelPrescribed; ?>, <?php echo $funnelPaid; ?>],
          fill: true
        }]
      },
      options: {legend: {display: false}}
    });

    new Chart(document.getElementById('revenueDoctorChart').getContext('2d'), {
      type: 'bar',
      data: {
        labels: <?php echo json_encode($revenueByDoctorLabels); ?>,
        datasets: [{
          label: 'Revenue generated (Rs.)',
          backgroundColor: ['#28a745', '#ffc107', '#17a2b8', '#dc3545', '#007bff'],
          data: <?php echo json_encode($revenueByDoctorData); ?>
        }]
      },
      options: {legend: {display: false}, scales: {yAxes: [{ticks: {beginAtZero: true}}]}}
    });

    new Chart(document.getElementById('appointmentsMonthChart').getContext('2d'), {
      type: 'line',
      data: {
        labels: <?php echo json_encode($appointmentsPerMonthLabels); ?>,
        datasets: [{
          label: 'Appointments',
          borderColor: '#17a2b8',
          backgroundColor: 'rgba(23, 162, 184, 0.2)',
          borderWidth: 2,
          data: <?php echo json_encode($appointmentsPerMonthData); ?>,
          fill: true
        }]
      },
      options: {legend: {display: false}, scales: {yAxes: [{ticks: {beginAtZero: true}}]}}
    });
  </script>
</body>
</html>
