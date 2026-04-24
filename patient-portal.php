<?php
include('include/security.php');
require_role('patient');
$con = mysqli_connect("localhost", "root", "", "myhmsdb");
$pid = (int) ($_SESSION['pid'] ?? 0);
$msg = '';

if (isset($_POST['submit_vitals'])) {
  verify_csrf_or_die();
  $bp = clean_text($_POST['bp'] ?? '');
  $sugar = clean_text($_POST['sugar'] ?? '');
  $temp = clean_text($_POST['temp'] ?? '');
  
  if ($bp != '' && $sugar != '' && $temp != '') {
    $stmt = mysqli_prepare($con, "INSERT INTO vitalstb(pid,bp,sugar,temp) VALUES(?,?,?,?)");
    mysqli_stmt_bind_param($stmt, 'isss', $pid, $bp, $sugar, $temp);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $msg = 'Vitals logged successfully.';
  }
}

if (isset($_POST['submit_feedback'])) {
  verify_csrf_or_die();
  $app_id = (int) ($_POST['appointment_id'] ?? 0);
  $rating = (int) ($_POST['rating'] ?? 0);
  $comments = clean_text($_POST['comments'] ?? '', 500);
  if ($app_id > 0 && $rating >= 1 && $rating <= 5) {
    if (mysqli_query($con, "SHOW TABLES LIKE 'patient_feedbacktb'")->num_rows > 0) {
        $stmt = mysqli_prepare($con, "INSERT INTO patient_feedbacktb(appointment_id,pid,rating,comments) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), comments=VALUES(comments)");
        mysqli_stmt_bind_param($stmt, 'iiis', $app_id, $pid, $rating, $comments);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $msg = 'Feedback saved.';
    } else {
        $msg = 'Feedback feature is currently disabled.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Patient Portal | Boss Hospital</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
  <!-- FullCalendar CSS -->
  <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
  
  <style>
    body { background: #f4f7f6; font-family: 'Inter', sans-serif; }
    .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .card-header { background: #fff; border-bottom: 1px solid #f1f1f1; font-weight: bold; border-radius: 12px 12px 0 0 !important; }
    #calendar { min-height: 400px; background: white; padding: 15px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .fc-toolbar-title { font-size: 1.2rem !important; }
  </style>
</head>
<body>

<div class="container py-4">
  <div class="d-flex justify-content-between mb-4">
    <h3 class="font-weight-bold text-primary">Patient Health Portal</h3>
    <div>
      <a href="admin-panel.php" class="btn btn-outline-secondary rounded-pill">Back to Dashboard</a>
    </div>
  </div>
  
  <?php if (!empty($msg)) { ?><div class="alert alert-success rounded-pill"><?php echo htmlspecialchars($msg); ?></div><?php } ?>

  <div class="row">
    <!-- Vitals Entry Form -->
    <div class="col-md-4">
      <div class="card">
        <div class="card-header text-primary">Log Daily Vitals</div>
        <div class="card-body">
          <form method="post">
            <?php echo csrf_input(); ?>
            <div class="form-group">
              <label>Blood Pressure (mmHg)</label>
              <input type="text" class="form-control" name="bp" placeholder="e.g. 120/80" required>
            </div>
            <div class="form-group">
              <label>Blood Sugar (mg/dL)</label>
              <input type="text" class="form-control" name="sugar" placeholder="e.g. 95 (Fasting)" required>
            </div>
            <div class="form-group">
              <label>Temperature (&deg;F)</label>
              <input type="text" class="form-control" name="temp" placeholder="e.g. 98.6" required>
            </div>
            <button class="btn btn-primary btn-block rounded-pill" name="submit_vitals">Save Vitals</button>
          </form>
        </div>
      </div>

      <!-- Feedback Form -->
      <div class="card">
        <div class="card-header text-secondary">Post Consultation Feedback</div>
        <div class="card-body">
          <form method="post">
            <?php echo csrf_input(); ?>
            <div class="form-group">
              <label>Appointment ID</label>
              <input type="number" class="form-control" name="appointment_id" required>
            </div>
            <div class="form-group">
              <label>Rating (1-5)</label>
              <input type="number" class="form-control" min="1" max="5" name="rating" required>
            </div>
            <div class="form-group">
              <label>Comments</label>
              <textarea class="form-control" name="comments" rows="2"></textarea>
            </div>
            <button class="btn btn-secondary btn-block rounded-pill" name="submit_feedback">Submit Feedback</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Smart Scheduling / Timeline -->
    <div class="col-md-8">
      <h5 class="font-weight-bold mb-3">Smart Scheduling Calendar</h5>
      <p class="text-muted small">View your active appointments across the month. To book a new customized appointment, click on any empty slot to be redirected to the booking page.</p>
      
      <!-- FullCalendar Container -->
      <div id="calendar" class="mb-4"></div>

      <div class="card">
        <div class="card-header">Recent Medical Events</div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush">
            <?php
            $ev_query = mysqli_query($con, "SELECT appdate AS event_time, CONCAT('Appointment with ',doctor) AS event_label FROM appointmenttb WHERE pid={$pid}
              ORDER BY event_time DESC LIMIT 5");
            if ($ev_query) {
                while ($ev_row = mysqli_fetch_assoc($ev_query)) { ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center border-0 border-bottom">
                    <?php echo htmlspecialchars($ev_row['event_label']); ?>
                    <span class="badge badge-light badge-pill"><?php echo date('M d, Y', strtotime($ev_row['event_time'])); ?></span>
                  </li>
                <?php } 
            } else { echo '<li class="list-group-item">No events found.</li>'; } ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    headerToolbar: {
      left: 'prev,next',
      center: 'title',
      right: 'today'
    },
    selectable: true,
    select: function(info) {
        // Redirect to booking dashboard
        window.location.href = 'admin-panel.php';
    },
    events: [
      <?php
      // Fetch upcoming appointments to display on the calendar
      $cal_query = mysqli_query($con, "SELECT doctor, appdate, apptime, userStatus, doctorStatus FROM appointmenttb WHERE pid={$pid}");
      if ($cal_query) {
          while($cal_row = mysqli_fetch_assoc($cal_query)) {
              $appd = $cal_row['appdate'];
              $appt = $cal_row['apptime'];
              // Convert to ISO 8601
              $iso = date('Y-m-d\TH:i:s', strtotime("$appd $appt"));
              $color = ($cal_row['userStatus'] == 1 && $cal_row['doctorStatus'] == 1) ? '#007bff' : '#dc3545';
              echo "{
                title: 'Dr. " . addslashes($cal_row['doctor']) . "',
                start: '" . $iso . "',
                backgroundColor: '" . $color . "',
                borderColor: '" . $color . "'
              },";
          }
      }
      ?>
    ]
  });
  calendar.render();
});
</script>
</body>
</html>