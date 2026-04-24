<?php
include('func.php');
include('newfunc.php');
include('include/security.php');
require_role('admin');
$con = mysqli_connect("localhost", "root", "", "myhmsdb");

mysqli_query(
  $con,
  "CREATE TABLE IF NOT EXISTS appointment_eventstb (\n"
    . "  id INT(11) NOT NULL AUTO_INCREMENT,\n"
    . "  appointment_id INT(11) NOT NULL,\n"
    . "  event_type VARCHAR(64) NOT NULL,\n"
    . "  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,\n"
    . "  PRIMARY KEY (id),\n"
    . "  UNIQUE KEY uniq_appointment_event (appointment_id, event_type),\n"
    . "  KEY idx_event_type (event_type)\n"
    . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$totalPatients = 0;
$totalDoctors = 0;
$totalAppointments = 0;
$activeAppointments = 0;
$cancelledAppointments = 0;
$upcoming7Days = 0;
$emailsToday = 0;

$r = mysqli_query($con, "select count(*) as c from patreg");
if ($r) {
  $totalPatients = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
}
$r = mysqli_query($con, "select count(*) as c from doctb");
if ($r) {
  $totalDoctors = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
}
$r = mysqli_query($con, "select count(*) as c from appointmenttb");
if ($r) {
  $totalAppointments = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
}
$r = mysqli_query($con, "select count(*) as c from appointmenttb where userStatus=1 and doctorStatus=1");
if ($r) {
  $activeAppointments = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
}
$r = mysqli_query($con, "select count(*) as c from appointmenttb where userStatus=0 or doctorStatus=0");
if ($r) {
  $cancelledAppointments = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
}
$r = mysqli_query($con, "select count(*) as c from appointmenttb where appdate >= CURDATE() and appdate < DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
if ($r) {
  $upcoming7Days = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
}
$r = mysqli_query($con, "select count(*) as c from appointment_eventstb where DATE(created_at)=CURDATE()");
if ($r) {
  $emailsToday = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
}

// Analytics Data for Charts
$dates = [];
$counts = [];
$chart_query = mysqli_query($con, "SELECT appdate, count(*) as count FROM appointmenttb GROUP BY appdate ORDER BY appdate DESC LIMIT 7");
while($row = mysqli_fetch_assoc($chart_query)) {
    $dates[] = $row['appdate'];
    $counts[] = $row['count'];
}
$dates = array_reverse($dates);
$counts = array_reverse($counts);
$datesJson = json_encode($dates);
$countsJson = json_encode($counts);

if (isset($_POST['docsub'])) {
  verify_csrf_or_die();
  $doctor = clean_text($_POST['doctor'] ?? '', 80);
  $dpassword = clean_text($_POST['dpassword'] ?? '', 120);
  $demail = clean_text($_POST['demail'] ?? '', 120);
  $spec = clean_text($_POST['special'] ?? 'General', 80);
  $docFees = (int) ($_POST['docFees'] ?? 0);
  $stmt = mysqli_prepare($con, "insert into doctb(username,password,email,spec,docFees) values(?,?,?,?,?)");
  mysqli_stmt_bind_param($stmt, 'ssssi', $doctor, $dpassword, $demail, $spec, $docFees);
  $result = mysqli_stmt_execute($stmt);
  if ($result) {
    echo "<script>alert('Doctor added successfully!');</script>";
  }
}

if (isset($_POST['docsub1'])) {
  verify_csrf_or_die();
  $demail = clean_text($_POST['demail'] ?? '', 120);
  $stmt = mysqli_prepare($con, "delete from doctb where email=?");
  mysqli_stmt_bind_param($stmt, 's', $demail);
  $result = mysqli_stmt_execute($stmt);
  if ($result) {
    echo "<script>alert('Doctor removed successfully!');</script>";
  } else {
    echo "<script>alert('Unable to delete!');</script>";
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <!-- Required meta tags -->
  <meta charset="utf-8">
  <link rel="shortcut icon" type="image/x-icon" href="images/logo.png" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" type="text/css" href="font-awesome-4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/css/bootstrap.min.css" integrity="sha384-/Y6pD6FV/Vv2HJnA6t+vslU6fwYXjCFtcEpHbNJ0lyAFsXTsjBbfaDjzALeQsN6M" crossorigin="anonymous">
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">

  <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
    <a class="navbar-brand" href="#"><i class="fa fa-cogs" aria-hidden="true"></i> BOSS HOSPITAL - Admin</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <script>
      var check = function() {
        if (document.getElementById('dpassword').value ==
          document.getElementById('cdpassword').value) {
          document.getElementById('message').style.color = '#5dd05d';
          document.getElementById('message').innerHTML = 'Matched';
        } else {
          document.getElementById('message').style.color = '#f55252';
          document.getElementById('message').innerHTML = 'Not Matching';
        }
      }

      function alphaOnly(event) {
        var key = event.keyCode;
        return ((key >= 65 && key <= 90) || key == 8 || key == 32);
      };
    </script>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav mr-auto">
        <li class="nav-item">
          <a class="nav-link" href="logout1.php"><i class="fa fa-sign-out" aria-hidden="true"></i>Logout</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#"></a>
        </li>
      </ul>
    </div>
  </nav>
  <style>
    body {
      background-color: #f8f9fa;
      font-family: 'Inter', sans-serif;
    }
    
    .navbar {
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .bg-primary {
      background: -webkit-linear-gradient(left, #009688, #00d4bd) !important;
    }

    .list-group-item {
      border: none;
      margin-bottom: 5px;
      border-radius: 8px !important;
      color: #555;
      font-weight: 500;
      transition: all 0.3s;
    }
    
    .list-group-item:hover {
      background-color: #e9ecef;
      transform: translateX(5px);
    }

    .list-group-item.active {
      z-index: 2;
      color: #fff;
      background-color: #009688 !important;
      border-color: #009688 !important;
      box-shadow: 0 4px 10px rgba(0, 150, 136, 0.3);
    }

    .text-primary {
      color: #009688 !important;
    }

    .btn-primary {
      background-color: #009688 !important;
      border-color: #009688 !important;
      box-shadow: 0 2px 5px rgba(0, 150, 136, 0.3);
      transition: all 0.3s;
    }

    .btn-primary:hover {
      background-color: #00796b !important;
      border-color: #00796b !important;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0, 150, 136, 0.4);
    }
    
    .panel-white {
      background: #ffffff;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
      transition: all 0.3s;
      padding: 20px;
      border: 1px solid #eee;
    }
    
    .panel-white:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    
    .card {
      border-radius: 12px;
      border: none;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .table {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .table thead th {
      background-color: #f8f9fa;
      border-bottom: 2px solid #eee;
      color: #333;
      font-weight: 600;
    }
    
    .table td, .table th {
      vertical-align: middle;
      padding: 15px;
    }
    
    .fa-stack-2x {
      background: rgba(0, 150, 136, 0.1);
      border-radius: 50%;
      color: #009688;
    }
    .fa-stack-1x {
      color: #009688;
    }
    
    .StepTitle {
      font-weight: 600;
      color: #333;
    }
    
    .links a {
      color: #009688;
      font-weight: 500;
      text-decoration: none;
    }
    
    .links a:hover {
      color: #00796b;
      text-decoration: underline;
    }
    
    .modal-content {
      border-radius: 15px;
      border: none;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
  </style>
</head>

<body style="padding-top:50px;">
  <div class="container-fluid" style="margin-top:50px;">
    <h3 style="margin-left: 40%; padding-bottom: 20px; font-family: 'Inter', sans-serif;"> WELCOME RECEPTIONIST </h3>
    <div class="row">
      <div class="col-md-4" style="max-width:25%;margin-top: 3%;">
        <div class="list-group" id="list-tab" role="tablist">
          <a class="list-group-item list-group-item-action active" id="list-dash-list" data-toggle="list" href="#list-dash" role="tab" aria-controls="home">Dashboard</a>
          <a class="list-group-item list-group-item-action" href="#list-doc" id="list-doc-list" role="tab" aria-controls="home" data-toggle="list">Doctor List</a>
          <a class="list-group-item list-group-item-action" href="#list-pat" id="list-pat-list" role="tab" data-toggle="list" aria-controls="home">Patient List</a>
          <a class="list-group-item list-group-item-action" href="#list-app" id="list-app-list" role="tab" data-toggle="list" aria-controls="home">Appointment Details</a>
          <a class="list-group-item list-group-item-action" href="#list-pres" id="list-pres-list" role="tab" data-toggle="list" aria-controls="home">Prescription List</a>
          <a class="list-group-item list-group-item-action" href="#list-settings" id="list-adoc-list" role="tab" data-toggle="list" aria-controls="home">Add Doctor</a>
          <a class="list-group-item list-group-item-action" href="#list-settings1" id="list-ddoc-list" role="tab" data-toggle="list" aria-controls="home">Delete Doctor</a>
          <a class="list-group-item list-group-item-action" href="#list-mes" id="list-mes-list" role="tab" data-toggle="list" aria-controls="home">Queries</a>
          <a class="list-group-item list-group-item-action" href="admin-insights.php">Admin Insights</a>
        </div><br>
      </div>
      <div class="col-md-8" style="margin-top: 3%;">
        <div class="tab-content" id="nav-tabContent" style="width: 950px;">

          <div class="tab-pane fade show active" id="list-dash" role="tabpanel" aria-labelledby="list-dash-list">
            <div class="container-fluid container-fullw bg-white">
              <div class="row mb-4">
                <div class="col-md-3">
                  <div class="card text-center">
                    <div class="card-body">
                      <div class="text-muted">Patients</div>
                      <div style="font-size:26px;font-weight:600;"><?php echo (int) $totalPatients; ?></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="card text-center">
                    <div class="card-body">
                      <div class="text-muted">Doctors</div>
                      <div style="font-size:26px;font-weight:600;"><?php echo (int) $totalDoctors; ?></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="card text-center">
                    <div class="card-body">
                      <div class="text-muted">Appointments</div>
                      <div style="font-size:26px;font-weight:600;"><?php echo (int) $totalAppointments; ?></div>
                      <div class="text-muted" style="font-size:12px;">Active: <?php echo (int) $activeAppointments; ?> | Cancelled: <?php echo (int) $cancelledAppointments; ?></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="card text-center">
                    <div class="card-body">
                      <div class="text-muted">Next 7 days</div>
                      <div style="font-size:26px;font-weight:600;"><?php echo (int) $upcoming7Days; ?></div>
                      <div class="text-muted" style="font-size:12px;">Emails today: <?php echo (int) $emailsToday; ?></div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-sm-4">
                  <div class="card no-radius text-center">
                    <div class="card-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-users fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;">Doctor List</h4>
                      <script>
                        function clickDiv(id) {
                          document.querySelector(id).click();
                        }
                      </script>
                      <p class="links cl-effect-1">
                        <a href="#list-doc" onclick="clickDiv('#list-doc-list')">
                          View Doctors
                        </a>
                      </p>
                    </div>
                  </div>
                </div>

                <div class="col-sm-4" style="left: -3%">
                  <div class="card no-radius text-center">
                    <div class="card-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-users fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;">Patient List</h4>

                      <p class="cl-effect-1">
                        <a href="#app-hist" onclick="clickDiv('#list-pat-list')">
                          View Patients
                        </a>
                      </p>
                    </div>
                  </div>
                </div>

                <div class="col-sm-4">
                  <div class="card no-radius text-center">
                    <div class="card-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-paperclip fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;">Appointment Details</h4>

                      <p class="cl-effect-1">
                        <a href="#app-hist" onclick="clickDiv('#list-app-list')">
                          View Appointments
                        </a>
                      </p>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-sm-4" style="left: 13%;margin-top: 5%;">
                  <div class="card no-radius text-center">
                    <div class="card-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-list-ul fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;">Prescription List</h4>

                      <p class="cl-effect-1">
                        <a href="#list-pres" onclick="clickDiv('#list-pres-list')">
                          View Prescriptions
                        </a>
                      </p>
                    </div>
                  </div>
                </div>

                <div class="col-sm-4" style="left: 18%;margin-top: 5%">
                  <div class="card no-radius text-center">
                    <div class="card-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-plus fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;">Manage Doctors</h4>

                      <p class="cl-effect-1">
                        <a href="#app-hist" onclick="clickDiv('#list-adoc-list')">Add Doctors</a>
                        &nbsp|
                        <a href="#app-hist" onclick="clickDiv('#list-ddoc-list')">
                          Delete Doctors
                        </a>
                      </p>
                    </div>
                  </div>
                </div>
<?php 
$app_query = mysqli_query($con, 'select * from appointmenttb');
$total_app = mysqli_num_rows($app_query);
$cancel_query = mysqli_query($con, 'select * from appointmenttb where userStatus=0 or doctorStatus=0');
$cancel_app = mysqli_num_rows($cancel_query);
$noshow_risk = ($total_app > 0) ? round(($cancel_app / $total_app) * 100, 1) : 0;
?>
                <div class="col-sm-4" style="left: 23%;margin-top: 5%">
                  <div class="card no-radius text-center">
                    <div class="card-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-danger"></i> <i class="fa fa-exclamation-triangle fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;">No-Show Risk</h4>
                      <p class="cl-effect-1 text-center" style="font-size: 24px; font-weight: bold; color: <?php echo ($noshow_risk > 20) ? 'red' : 'green'; ?>;">
                        <?php echo $noshow_risk; ?>%
                      </p>
                      <small class="text-muted">Avg missed/cancelled appointments</small>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Charts Dashboard Section -->
              <div class="row mt-5">
                <div class="col-md-6">
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title text-center text-primary">Appointments Trend (Past 7 Dates)</h5>
                      <canvas id="appointmentChart"></canvas>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title text-center text-primary">Global Appointment Statuses</h5>
                      <canvas id="statusChart"></canvas>
                    </div>
                  </div>
                </div>
              </div>
              
            </div>
          </div>

          <div class="tab-pane fade" id="list-doc" role="tabpanel" aria-labelledby="list-home-list">
            <div class="col-md-8">
              <form class="form-group" action="doctorsearch.php" method="post">
                <?php echo csrf_input(); ?>
                <div class="row">
                  <div class="col-md-10"><input type="text" name="doctor_contact" placeholder="Enter Email ID" class="form-control"></div>
                  <div class="col-md-2"><input type="submit" name="doctor_search_submit" class="btn btn-primary" value="Search"></div>
                </div>
              </form>
            </div>
            <table class="table table-hover table-striped">
              <thead>
                <tr>
                  <th scope="col">Doctor Name</th>
                  <th scope="col">Specialization</th>
                  <th scope="col">Email</th>
                  <th scope="col">Password</th>
                  <th scope="col">Fees</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;
                $query = "select * from doctb";
                $result = mysqli_query($con, $query);
                while ($row = mysqli_fetch_array($result)) {
                  $username = $row['username'];
                  $spec = $row['spec'];
                  $email = $row['email'];
                  $password = $row['password'];
                  $docFees = $row['docFees'];

                  echo "<tr>
                        <td>$username</td>
                        <td>$spec</td>
                        <td>$email</td>
                        <td>$password</td>
                        <td>$docFees</td>
                      </tr>";
                }
                ?>
              </tbody>
            </table>
            <br>
          </div>

          <div class="tab-pane fade" id="list-pat" role="tabpanel" aria-labelledby="list-pat-list">
            <div class="col-md-8">
              <form class="form-group" action="patientsearch.php" method="post">
                <?php echo csrf_input(); ?>
                <div class="row">
                  <div class="col-md-10"><input type="text" name="patient_contact" placeholder="Enter Contact" class="form-control"></div>
                  <div class="col-md-2"><input type="submit" name="patient_search_submit" class="btn btn-primary" value="Search"></div>
                </div>
              </form>
            </div>

            <table class="table table-hover table-striped">
              <thead>
                <tr>
                  <th scope="col">Patient ID</th>
                  <th scope="col">First Name</th>
                  <th scope="col">Last Name</th>
                  <th scope="col">Gender</th>
                  <th scope="col">Email</th>
                  <th scope="col">Contact</th>
                  <th scope="col">Password</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;
                $query = "select * from patreg";
                $result = mysqli_query($con, $query);
                while ($row = mysqli_fetch_array($result)) {
                  $pid = $row['pid'];
                  $fname = $row['fname'];
                  $lname = $row['lname'];
                  $gender = $row['gender'];
                  $email = $row['email'];
                  $contact = $row['contact'];
                  $password = $row['password'];

                  echo "<tr>
                        <td>$pid</td>
                        <td>$fname</td>
                        <td>$lname</td>
                        <td>$gender</td>
                        <td>$email</td>
                        <td>$contact</td>
                        <td>$password</td>
                      </tr>";
                }
                ?>
              </tbody>
            </table>
            <br>
          </div>

          <div class="tab-pane fade" id="list-pres" role="tabpanel" aria-labelledby="list-pres-list">
            <div class="col-md-8">
              <div class="row">
                <table class="table table-hover table-striped">
                  <thead>
                    <tr>
                      <th scope="col">Doctor</th>
                      <th scope="col">Patient ID</th>
                      <th scope="col">Appointment ID</th>
                      <th scope="col">First Name</th>
                      <th scope="col">Last Name</th>
                      <th scope="col">Appointment Date</th>
                      <th scope="col">Appointment Time</th>
                      <th scope="col">Disease</th>
                      <th scope="col">Allergy</th>
                      <th scope="col">Prescription</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                    global $con;
                    $query = "select * from prestb";
                    $result = mysqli_query($con, $query);
                    while ($row = mysqli_fetch_array($result)) {
                      $doctor = $row['doctor'];
                      $pid = $row['pid'];
                      $ID = $row['ID'];
                      $fname = $row['fname'];
                      $lname = $row['lname'];
                      $appdate = $row['appdate'];
                      $apptime = $row['apptime'];
                      $disease = $row['disease'];
                      $allergy = $row['allergy'];
                      $pres = $row['prescription'];

                      echo "<tr>
                        <td>$doctor</td>
                        <td>$pid</td>
                        <td>$ID</td>
                        <td>$fname</td>
                        <td>$lname</td>
                        <td>$appdate</td>
                        <td>$apptime</td>
                        <td>$disease</td>
                        <td>$allergy</td>
                        <td>$pres</td>
                      </tr>";
                    }
                    ?>
                  </tbody>
                </table>
                <br>
              </div>
            </div>
          </div>

          <div class="tab-pane fade" id="list-app" role="tabpanel" aria-labelledby="list-pat-list">
            <div class="col-md-8">
              <form class="form-group" action="appsearch.php" method="post">
                <?php echo csrf_input(); ?>
                <div class="row">
                  <div class="col-md-10"><input type="text" name="app_contact" placeholder="Enter Contact" class="form-control"></div>
                  <div class="col-md-2"><input type="submit" name="app_search_submit" class="btn btn-primary" value="Search"></div>
                </div>
              </form>
            </div>

            <table class="table table-hover table-striped">
              <thead>
                <tr>
                  <th scope="col">Appointment ID</th>
                  <th scope="col">Patient ID</th>
                  <th scope="col">First Name</th>
                  <th scope="col">Last Name</th>
                  <th scope="col">Gender</th>
                  <th scope="col">Email</th>
                  <th scope="col">Contact</th>
                  <th scope="col">Doctor Name</th>
                  <th scope="col">Consultancy Fees</th>
                  <th scope="col">Appointment Date</th>
                  <th scope="col">Appointment Time</th>
                  <th scope="col">Reason & Attachments</th>
                  <th scope="col">Appointment Status</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;

                $query = "select * from appointmenttb;";
                $result = mysqli_query($con, $query);
                while ($row = mysqli_fetch_array($result)) {
                ?>
                  <tr>
                    <td><?php echo $row['ID']; ?></td>
                    <td><?php echo $row['pid']; ?></td>
                    <td><?php echo $row['fname']; ?></td>
                    <td><?php echo $row['lname']; ?></td>
                    <td><?php echo $row['gender']; ?></td>
                    <td><?php echo $row['email']; ?></td>
                    <td><?php echo $row['contact']; ?></td>
                    <td><?php echo $row['doctor']; ?></td>
                    <td><?php echo $row['docFees']; ?></td>
                    <td><?php echo $row['appdate']; ?></td>
                    <td><?php echo $row['apptime']; ?></td>
                    <td>
                      <small><em><?php echo nl2br(htmlspecialchars(empty($row['message']) ? 'No reason provided.' : $row['message'])); ?></em></small>
                      <?php if (!empty($row['image_path'])): ?>
                        <div style="margin-top: 5px;">
                          <a href="<?php echo htmlspecialchars($row['image_path']); ?>" target="_blank">
                            <img src="<?php echo htmlspecialchars($row['image_path']); ?>" alt="Patient Image" style="max-height: 50px; max-width: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #ccc;">
                          </a>
                        </div>
                      <?php endif; ?>
                      <?php if (!empty($row['audio_path'])): ?>
                        <div style="margin-top: 5px;">
                          <audio controls style="height: 30px; width: 150px;">
                            <source src="<?php echo htmlspecialchars($row['audio_path']); ?>">
                            Your browser does not support the audio element.
                          </audio>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                        <?php 
                        date_default_timezone_set('Asia/Kolkata');
                        $cur_date = date("Y-m-d");
                        $is_past = ($row['appdate'] < $cur_date);

                        if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 1)) {
                          if ($is_past) {
                            echo "<span class='badge badge-secondary'>Booked Previous</span>";
                          } else {
                            echo "<span class='badge badge-success'>Active</span>";
                          }
                      }
                      if (($row['userStatus'] == 0) && ($row['doctorStatus'] == 1)) {
                        echo "<span class='badge badge-danger'>Cancelled by Patient</span>";
                      }

                      if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 0)) {
                        echo "<span class='badge badge-warning'>Cancelled by Doctor</span>";
                      }
                      ?></td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
            <br>
          </div>

          <div class="tab-pane fade" id="list-messages" role="tabpanel" aria-labelledby="list-messages-list">...</div>

          <div class="tab-pane fade" id="list-settings" role="tabpanel" aria-labelledby="list-settings-list">
            <form class="form-group" method="post" action="admin-panel1.php">
              <?php echo csrf_input(); ?>
              <div class="row">
                <div class="col-md-4"><label>Doctor Name:</label></div>
                <div class="col-md-8"><input type="text" class="form-control" name="doctor" onkeydown="return alphaOnly(event);" required></div><br><br>
                <div class="col-md-4"><label>Specialization:</label></div>
                <div class="col-md-8">
                  <select name="special" class="form-control" id="special" required="required">
                    <option value="head" name="spec" disabled selected>Select Specialization</option>
                    <option value="General" name="spec">General</option>
                    <option value="Cardiologist" name="spec">Cardiologist</option>
                    <option value="Neurologist" name="spec">Neurologist</option>
                    <option value="Pediatrician" name="spec">Pediatrician</option>
                    <option value="GeneralSurgery" name="spec">GeneralSurgery</option>
                    <option value="FamilyMedicine" name="spec">FamilyMedicine</option>
                    <option value="GeneralMedicine" name="spec">GeneralMedicine</option>
                    <option value="Radiology" name="spec">Radiology</option>
                    <option value="Otolaryngology" name="spec">Otolaryngology</option>
                  </select>
                </div><br><br>
                <div class="col-md-4"><label>Email ID:</label></div>
                <div class="col-md-8"><input type="email" class="form-control" name="demail" required></div><br><br>
                <div class="col-md-4"><label>Password:</label></div>
                <div class="col-md-8"><input type="password" class="form-control" onkeyup='check();' name="dpassword" id="dpassword" required></div><br><br>
                <div class="col-md-4"><label>Confirm Password:</label></div>
                <div class="col-md-8" id='cpass'><input type="password" class="form-control" onkeyup='check();' name="cdpassword" id="cdpassword" required>&nbsp &nbsp<span id='message'></span> </div><br><br>
                <div class="col-md-4"><label>Consultancy Fees:</label></div>
                <div class="col-md-8"><input type="text" class="form-control" name="docFees" required></div><br><br>
              </div>
              <input type="submit" name="docsub" value="Add Doctor" class="btn btn-primary">
            </form>
          </div>

          <div class="tab-pane fade" id="list-settings1" role="tabpanel" aria-labelledby="list-settings1-list">
            <form class="form-group" method="post" action="admin-panel1.php">
              <?php echo csrf_input(); ?>
              <div class="row">
                <div class="col-md-4"><label>Email ID:</label></div>
                <div class="col-md-8"><input type="email" class="form-control" name="demail" required></div><br><br>
              </div>
              <input type="submit" name="docsub1" value="Delete Doctor" class="btn btn-primary" onclick="confirm('do you really want to delete?')">
            </form>
          </div>

          <div class="tab-pane fade" id="list-attend" role="tabpanel" aria-labelledby="list-attend-list">...</div>

          <div class="tab-pane fade" id="list-mes" role="tabpanel" aria-labelledby="list-mes-list">
            <div class="col-md-8">
              <form class="form-group" action="messearch.php" method="post">
                <?php echo csrf_input(); ?>
                <div class="row">
                  <div class="col-md-10"><input type="text" name="mes_contact" placeholder="Enter Contact" class="form-control"></div>
                  <div class="col-md-2"><input type="submit" name="mes_search_submit" class="btn btn-primary" value="Search"></div>
                </div>
              </form>
            </div>

            <table class="table table-hover table-striped">
              <thead>
                <tr>
                  <th scope="col">User Name</th>
                  <th scope="col">Email</th>
                  <th scope="col">Contact</th>
                  <th scope="col">Message</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;
                $query = "select * from contact;";
                $result = mysqli_query($con, $query);
                while ($row = mysqli_fetch_array($result)) {
                ?>
                  <tr>
                    <td><?php echo $row['name']; ?></td>
                    <td><?php echo $row['email']; ?></td>
                    <td><?php echo $row['contact']; ?></td>
                    <td><?php echo $row['message']; ?></td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
            <br>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.11.0/umd/popper.min.js" integrity="sha384-b/U6ypiBEHpOf/4+1nzFpr53nxSS+GLCkfwBdFNTxtclqqenISfwAzpKaMNFNmj4" crossorigin="anonymous"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/js/bootstrap.min.js" integrity="sha384-h0AbiXch4ZDo7tp9hKZ4TsHbi047NrKGLO3SEJAg45jXxnGIfYzk4Si90RDIqNm1" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/6.10.1/sweetalert2.all.min.js"></script>
  <script src="vendor/Chart.js/Chart.min.js"></script>
  <script>
    var ctx1 = document.getElementById('appointmentChart').getContext('2d');
    var chart1 = new Chart(ctx1, {
        type: 'line',
        data: {
            labels: <?php echo $datesJson; ?>,
            datasets: [{
                label: 'Appointments',
                data: <?php echo $countsJson; ?>,
                backgroundColor: 'rgba(0, 150, 136, 0.2)',
                borderColor: 'rgba(0, 150, 136, 1)',
                borderWidth: 2,
                fill: true
            }]
        },
        options: {
            scales: { yAxes: [{ ticks: { beginAtZero: true } }] }
        }
    });

    var ctx2 = document.getElementById('statusChart').getContext('2d');
    var chart2 = new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: ['Active', 'Cancelled', 'Other'],
            datasets: [{
                data: [
                    <?php echo $activeAppointments; ?>, 
                    <?php echo $cancelledAppointments; ?>, 
                    <?php echo $totalAppointments - ($activeAppointments + $cancelledAppointments); ?>
                ],
                backgroundColor: ['#009688', '#f55252', '#ff9800']
            }]
        }
    });
  </script>
</body>

</html>


