<?php
include('func1.php');
include('include/email.php');
include('include/security.php');
require_role('doctor');
$con = mysqli_connect("localhost", "root", "", "myhmsdb");
$doctor = isset($_SESSION['dname']) ? $_SESSION['dname'] : '';

if (empty($doctor)) {
  header('Location:index1.php');
  exit;
}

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

mysqli_query(
  $con,
  "CREATE TABLE IF NOT EXISTS doctor_leaves (\n"
    . "  id INT(11) NOT NULL AUTO_INCREMENT,\n"
    . "  doctor_username VARCHAR(50) NOT NULL,\n"
    . "  leave_date DATE NOT NULL,\n"
    . "  reason VARCHAR(255) DEFAULT '',\n"
    . "  PRIMARY KEY (id)\n"
    . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

mysqli_query($con, "ALTER TABLE appointmenttb ADD COLUMN meet_link VARCHAR(255) NULL DEFAULT NULL");

if (isset($_POST['leave_submit'])) {
  verify_csrf_or_die();
  $leave_date = $_POST['leave_date'];
  $reason = $_POST['reason'] ?? '';
  $dname = $_SESSION['dname'];
  $stmt = mysqli_prepare($con, "INSERT INTO doctor_leaves (doctor_username, leave_date, reason) VALUES (?, ?, ?)");
  mysqli_stmt_bind_param($stmt, 'sss', $dname, $leave_date, $reason);
  if (mysqli_stmt_execute($stmt)) {
    echo "<script>alert('Schedule updated: Marked as unavailable on ".htmlspecialchars($leave_date)."');</script>";
  } else {
    echo "<script>alert('Failed to update leave schedule.');</script>";
  }
  mysqli_stmt_close($stmt);
}

if (isset($_POST['meet_submit'])) {
  verify_csrf_or_die();
  $appointmentId = (int) ($_POST['ID'] ?? 0);
  $meetLink = trim((string) ($_POST['meet_link'] ?? ''));
  $dname = mysqli_real_escape_string($con, $_SESSION['dname']);

  if ($appointmentId > 0) {
    if ($meetLink !== '' && preg_match('/^https:\\/\\/meet\\.google\\.com\\//i', $meetLink) !== 1) {
      echo "<script>alert('Please enter a valid Google Meet link (https://meet.google.com/...)');</script>";
    } else {
      $stmt = mysqli_prepare($con, "update appointmenttb set meet_link=? where ID=? and doctor=?");
      mysqli_stmt_bind_param($stmt, 'sis', $meetLink, $appointmentId, $dname);
      $ok = mysqli_stmt_execute($stmt);
      mysqli_stmt_close($stmt);
      if ($ok) {
        echo "<script>alert('Meet link saved successfully.');</script>";
      } else {
        echo "<script>alert('Unable to save Meet link right now.');</script>";
      }
    }
  }
}

if (isset($_GET['confirm'])) {
  $appointmentId = mysqli_real_escape_string($con, $_GET['ID']);
  $dname = mysqli_real_escape_string($con, $_SESSION['dname']);

  $detailsResult = mysqli_query(
    $con,
    "select ID,fname,lname,email,doctor,appdate,apptime,meet_link,userStatus,doctorStatus from appointmenttb where ID='"
      . $appointmentId
      . "' and doctor='"
      . $dname
      . "' limit 1"
  );

  if ($detailsResult && mysqli_num_rows($detailsResult) > 0) {
    $detailsRow = mysqli_fetch_assoc($detailsResult);
    if (((int) $detailsRow['userStatus'] === 1) && ((int) $detailsRow['doctorStatus'] === 1)) {
      $insertEvent = mysqli_query(
        $con,
        "insert into appointment_eventstb(appointment_id,event_type) values('"
          . $appointmentId
          . "','EMAIL_CONFIRMED_SENT')"
      );

      if ($insertEvent) {
        $patientName  = $detailsRow['fname'] . ' ' . $detailsRow['lname'];
        $patientEmail = $detailsRow['email'];

        $bossEmail = getBossNotificationEmail();
        if (!empty($bossEmail)) {
          $bossBody = buildDoctorConfirmedEmailForBoss(
            $patientName,
            $patientEmail,
            $detailsRow['doctor'],
            $detailsRow['appdate'],
            $detailsRow['apptime']
          );
        }

        $patientBody = buildDoctorConfirmedEmailForPatient(
          $patientName,
          $detailsRow['doctor'],
          $detailsRow['appdate'],
          $detailsRow['apptime']
        );

        // EmailJS notification
        $emailJSParams = array(
            'to_email' => 'jgmanikandan3@gmail.com',
            'to_name' => 'Admin',
            'message' => 'Appointment Confirmed. Patient: ' . $patientName . ', Doctor: ' . $detailsRow['doctor'] . ', Date: ' . $detailsRow['appdate'] . ' at ' . $detailsRow['apptime']
        );
        sendEmailJSNotification($emailJSParams);

        echo "<script>alert('Appointment confirmed. Email sent to patient" . (!empty($bossEmail) ? " and boss" : "") . ".');</script>";
      } else {
        if (mysqli_errno($con) == 1062) {
          echo "<script>alert('This appointment was already confirmed earlier.');</script>";
        } else {
          echo "<script>alert('Unable to confirm appointment right now.');</script>";
        }
      }
    } else {
      echo "<script>alert('Only active appointments can be confirmed.');</script>";
    }
  } else {
    echo "<script>alert('Appointment not found for this doctor.');</script>";
  }
}

if (isset($_GET['cancel'])) {
  $query = mysqli_query($con, "update appointmenttb set doctorStatus='0' where ID = '" . $_GET['ID'] . "'");
  if ($query) {
    $appointmentId = (int) $_GET['ID'];
    $detailsResult = mysqli_query($con, "select fname,lname,email,doctor,appdate,apptime from appointmenttb where ID = '" . $appointmentId . "'");
    if ($detailsResult && mysqli_num_rows($detailsResult) > 0) {
      $detailsRow  = mysqli_fetch_assoc($detailsResult);
      $patientName = $detailsRow['fname'] . ' ' . $detailsRow['lname'];
      $emailBody   = buildAppointmentCancelledEmail(
        $patientName,
        $detailsRow['doctor'],
        $detailsRow['appdate'],
        $detailsRow['apptime'],
        'doctor'
      );
      $insertEvent = mysqli_query(
        $con,
        "insert into appointment_eventstb(appointment_id,event_type) values('"
          . $appointmentId
          . "','EMAIL_CANCELLED_BY_DOCTOR_SENT')"
      );

      $emailJSParams = array(
          'to_email' => 'jgmanikandan3@gmail.com',
          'to_name' => 'Admin',
          'message' => 'Appointment Cancelled by Doctor. Patient: ' . $patientName . ', Doctor: ' . $detailsRow['doctor'] . ', Date: ' . $detailsRow['appdate'] . ' at ' . $detailsRow['apptime']
      );
      sendEmailJSNotification($emailJSParams);
    }
    echo "<script>alert('Your appointment successfully cancelled');</script>";
  }
}

// if(isset($_GET['prescribe'])){

//   $pid = $_GET['pid'];
//   $ID = $_GET['ID'];
//   $appdate = $_GET['appdate'];
//   $apptime = $_GET['apptime'];
//   $disease = $_GET['disease'];
//   $allergy = $_GET['allergy'];
//   $prescription = $_GET['prescription'];
//   $query=mysqli_query($con,"insert into prestb(doctor,pid,ID,appdate,apptime,disease,allergy,prescription) values ('$doctor',$pid,$ID,'$appdate','$apptime','$disease','$allergy','$prescription');");
//   if($query)
//   {
//     echo "<script>alert('Prescribed successfully!');</script>";
//   }
//   else{
//     echo "<script>alert('Unable to process your request. Try again!');</script>";
//   }
// }


?>
<!DOCTYPE html>

<head>


  <!-- Required meta tags -->
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="stylesheet" type="text/css" href="font-awesome-4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="style.css">
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
  <link rel="shortcut icon" type="image/x-icon" href="images/logo.png" />
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/css/bootstrap.min.css" integrity="sha384-/Y6pD6FV/Vv2HJnA6t+vslU6fwYXjCFtcEpHbNJ0lyAFsXTsjBbfaDjzALeQsN6M" crossorigin="anonymous">

  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">

  <link href="https://fonts.googleapis.com/css?family=IBM+Plex+Sans&display=swap" rel="stylesheet">
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
    <a class="navbar-brand" href="#"><i class="fa fa-user-md" aria-hidden="true"></i> BOSS HOSPITAL - Doctor</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <style>
      .btn-outline-light:hover {
        color: #009688;
        background-color: #f8f9fa;
        border-color: #f8f9fa;
      }
      
      body {
        background-color: #f8f9fa;
        font-family: 'IBM Plex Sans', sans-serif;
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
    </style>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav mr-auto">
        <li class="nav-item">
          <a class="nav-link" href="logout1.php"><i class="fa fa-sign-out" aria-hidden="true"></i>Logout</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#"></a>
        </li>
      </ul>
      <form class="form-inline my-2 my-lg-0" method="post" action="search.php">
        <?php echo csrf_input(); ?>
        <input class="form-control mr-sm-2" type="text" placeholder="Enter contact number" aria-label="Search" name="contact">
        <input type="submit" class="btn btn-outline-light" id="inputbtn" name="search_submit" value="Search">
      </form>
    </div>
  </nav>
</head>
<style type="text/css">
  button:hover {
    cursor: pointer;
  }

  #inputbtn:hover {
    cursor: pointer;
  }
</style>

<body style="padding-top:50px;">
  <div class="container-fluid" style="margin-top:50px;">
    <h3 style="margin-left: 40%; padding-bottom: 20px;font-family:'IBM Plex Sans', sans-serif;"> Welcome &nbsp<?php echo $_SESSION['dname'] ?> </h3>
    <div class="row">
      <div class="col-md-4" style="max-width:18%;margin-top: 3%;">
        <div class="list-group" id="list-tab" role="tablist">
          <a class="list-group-item list-group-item-action active" href="#list-dash" role="tab" aria-controls="home" data-toggle="list">Dashboard</a>
          <a class="list-group-item list-group-item-action" href="#list-app" id="list-app-list" role="tab" data-toggle="list" aria-controls="home">Appointments</a>
          <a class="list-group-item list-group-item-action" href="#list-pres" id="list-pres-list" role="tab" data-toggle="list" aria-controls="home"> Prescription List</a>
          <a class="list-group-item list-group-item-action" href="#list-ehr" id="list-ehr-list" role="tab" data-toggle="list" aria-controls="home"> All Patients EHR</a>
          <a class="list-group-item list-group-item-action" href="#list-schedule" id="list-schedule-list" role="tab" data-toggle="list" aria-controls="home"> Manage Schedule</a>
          <a class="list-group-item list-group-item-action" href="#list-vitals" id="list-vitals-list" role="tab" data-toggle="list" aria-controls="home"> Patient Vitals Tracker</a>

        </div><br>
      </div>
      <div class="col-md-8" style="margin-top: 3%;">
        <div class="tab-content" id="nav-tabContent" style="width: 950px;">
          <div class="tab-pane fade show active" id="list-dash" role="tabpanel" aria-labelledby="list-dash-list">

            <div class="container-fluid container-fullw bg-white">
              <div class="row">

                <div class="col-sm-4" style="left: 10%">
                  <div class="card no-radius text-center">
                    <div class="card-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-list fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;"> View Appointments</h4>
                      <script>
                        function clickDiv(id) {
                          document.querySelector(id).click();
                        }
                      </script>
                      <p class="links cl-effect-1">
                        <a href="#list-app" onclick="clickDiv('#list-app-list')">
                          Appointment List
                        </a>
                      </p>
                    </div>
                  </div>
                </div>

                <div class="col-sm-4" style="left: 15%">
                  <div class="card no-radius text-center">
                    <div class="card-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-list-ul fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;"> Prescriptions</h4>

                      <p class="links cl-effect-1">
                        <a href="#list-pres" onclick="clickDiv('#list-pres-list')">
                          Prescription List
                        </a>
                      </p>
                    </div>
                  </div>
                </div>

              </div>
            </div>
          </div>


          <div class="tab-pane fade" id="list-app" role="tabpanel" aria-labelledby="list-home-list">

            <table class="table table-hover table-striped">
              <thead>
                <tr>
                  <th scope="col">Patient ID</th>
                  <th scope="col">Appointment ID</th>
                  <th scope="col">First Name</th>
                  <th scope="col">Last Name</th>
                  <th scope="col">Gender</th>
                  <th scope="col">Email</th>
                  <th scope="col">Contact</th>
                  <th scope="col">Message/Reason</th>
                  <th scope="col">Appointment Date</th>
                  <th scope="col">Appointment Time</th>
                  <th scope="col">Google Meet</th>
                  <th scope="col">Current Status (Active = confirmed)</th>
                  <th scope="col">Action</th>
                  <th scope="col">Prescribe</th>
                  <th scope="col">Reports</th>

                </tr>
              </thead>
              <tbody>
                <?php
                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;
                $dname = $_SESSION['dname'];
                $query = "select a.pid,a.ID,a.fname,a.lname,a.gender,a.email,a.contact,a.message,a.image_path,a.audio_path,a.appdate,a.apptime,a.meet_link,a.userStatus,a.doctorStatus,e.id as confirmedEvent from appointmenttb a left join appointment_eventstb e on e.appointment_id=a.ID and e.event_type='EMAIL_CONFIRMED_SENT' where a.doctor='$dname';";
                $result = mysqli_query($con, $query);
                if (!$result) { 
                    echo "<tr><td colspan='12'>QUERY ERROR: " . mysqli_error($con) . "</td></tr>"; 
                } else {
                    while ($row = mysqli_fetch_array($result)) {
                      $isConfirmed = !empty($row['confirmedEvent']);
                ?>
                  <tr>
                    <td><?php echo htmlspecialchars($row['pid']); ?></td>
                    <td><?php echo htmlspecialchars($row['ID']); ?></td>
                    <td><?php echo htmlspecialchars($row['fname']); ?></td>
                    <td><?php echo htmlspecialchars($row['lname']); ?></td>
                    <td><?php echo htmlspecialchars($row['gender']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo htmlspecialchars($row['contact']); ?></td>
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
                    <td><?php echo htmlspecialchars($row['appdate']); ?></td>
                    <td><?php echo htmlspecialchars($row['apptime']); ?></td>
                    <td>
                      <?php if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 1)) { ?>
                        <form method="post" style="display:flex;gap:6px;align-items:center;">
                          <?php echo csrf_input(); ?>
                          <input type="hidden" name="ID" value="<?php echo $row['ID']; ?>" />
                          <input type="url" class="form-control" name="meet_link" placeholder="https://meet.google.com/..." value="<?php echo htmlspecialchars($row['meet_link'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" style="min-width:220px;" />
                          <button class="btn btn-primary" type="submit" name="meet_submit">Save</button>
                        </form>
                      <?php } else { ?>
                        -
                      <?php } ?>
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
                        echo "<span class='badge badge-warning'>Cancelled by You</span>";
                      }
                      ?></td>

                    <td>
                      <?php if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 1)) { 
                          if ($is_past) {
                            // Do not show action buttons (Confirm/Cancel) for past appointments
                          } else {
                      ?>
                        <?php if (!$isConfirmed) { ?>
                          <a href="doctor-panel.php?ID=<?php echo $row['ID'] ?>&confirm=1"
                            onClick="return confirm('Confirm this appointment and send emails?')"
                            title="Confirm Appointment"><button class="btn btn-primary">Confirm</button></a>
                        <?php } else { ?>
                          <span class="badge badge-success">Confirmed</span>
                        <?php } ?>

                        <a href="doctor-panel.php?ID=<?php echo $row['ID'] ?>&cancel=update"
                          onClick="return confirm('Are you sure you want to cancel this appointment ?')"
                          title="Cancel Appointment" tooltip-placement="top" tooltip="Remove"><button class="btn btn-danger">Cancel</button></a>
                      <?php }
                      } else {

                        echo "Cancelled";
                      } ?>

                    </td>

                    <td>

                      <?php if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 1)) { ?>

                        <a href="prescribe.php?pid=<?php echo $row['pid'] ?>&ID=<?php echo $row['ID'] ?>&fname=<?php echo $row['fname'] ?>&lname=<?php echo $row['lname'] ?>&appdate=<?php echo $row['appdate'] ?>&apptime=<?php echo $row['apptime'] ?>"
                          tooltip-placement="top" tooltip="Remove" title="prescribe">
                          <button class="btn btn-success">Prescibe</button></a>
                        <a href="modules/telemedicine/doctor-live.php?pid=<?php echo $row['pid'] ?>&ID=<?php echo $row['ID'] ?>&fname=<?php echo $row['fname'] ?>&lname=<?php echo $row['lname'] ?>&appdate=<?php echo $row['appdate'] ?>&apptime=<?php echo $row['apptime'] ?>"
                          tooltip-placement="top" title="Live Video Consult">
                          <button class="btn btn-info"><i class="fa fa-video-camera"></i> Consult</button></a>
                      <?php } else {

                        echo "-";
                      } ?>

                    </td>

                    <td>
                      <?php if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 1)) { ?>
                        <a class="btn btn-outline-primary" href="upload-report.php?pid=<?php echo (int) $row['pid']; ?>&appointment_id=<?php echo (int) $row['ID']; ?>">Upload</a>
                      <?php } else { ?>
                        -
                      <?php } ?>
                    </td>


                  </tr></a>
                <?php } } ?>
              </tbody>
            </table>
            <br>
          </div>



          <div class="tab-pane fade" id="list-pres" role="tabpanel" aria-labelledby="list-pres-list">
            <table class="table table-hover table-striped">
              <thead>
                <tr>

                  <th scope="col">Patient ID</th>

                  <th scope="col">First Name</th>
                  <th scope="col">Last Name</th>
                  <th scope="col">Appointment ID</th>
                  <th scope="col">Appointment Date</th>
                  <th scope="col">Appointment Time</th>
                  <th scope="col">Disease</th>
                  <th scope="col">Allergy</th>
                  <th scope="col">Prescribe</th>
                </tr>
              </thead>
              <tbody>
                <?php

                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;

                $query = "select pid,fname,lname,ID,appdate,apptime,disease,allergy,prescription from prestb where doctor='$doctor';";

                $result = mysqli_query($con, $query);
                if (!$result) {
                  echo mysqli_error($con);
                }


                while ($row = mysqli_fetch_array($result)) {
                ?>
                  <tr>
                    <td><?php echo $row['pid']; ?></td>
                    <td><?php echo $row['fname']; ?></td>
                    <td><?php echo $row['lname']; ?></td>
                    <td><?php echo $row['ID']; ?></td>

                    <td><?php echo $row['appdate']; ?></td>
                    <td><?php echo $row['apptime']; ?></td>
                    <td><?php echo $row['disease']; ?></td>
                    <td><?php echo $row['allergy']; ?></td>
                    <td><?php echo $row['prescription']; ?></td>

                  </tr>
                <?php }
                ?>
              </tbody>
            </table>
          </div>




          <div class="tab-pane fade" id="list-app" role="tabpanel" aria-labelledby="list-pat-list">

            <table class="table table-hover table-striped">
              <thead>
                <tr>
                  <th scope="col">First Name</th>
                  <th scope="col">Last Name</th>
                  <th scope="col">Email</th>
                  <th scope="col">Contact</th>
                  <th scope="col">Doctor Name</th>
                  <th scope="col">Consultancy Fees</th>
                  <th scope="col">Appointment Date</th>
                  <th scope="col">Appointment Time</th>
                </tr>
              </thead>
              <tbody>
                <?php

                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;

                $query = "select * from appointmenttb;";
                $result = mysqli_query($con, $query);
                while ($row = mysqli_fetch_array($result)) {

                  #$fname = $row['fname'];
                  #$lname = $row['lname'];
                  #$email = $row['email'];
                  #$contact = $row['contact'];
                ?>
                  <tr>
                    <td><?php echo $row['fname']; ?></td>
                    <td><?php echo $row['lname']; ?></td>
                    <td><?php echo $row['email']; ?></td>
                    <td><?php echo $row['contact']; ?></td>
                    <td><?php echo $row['doctor']; ?></td>
                    <td><?php echo $row['docFees']; ?></td>
                    <td><?php echo $row['appdate']; ?></td>
                    <td><?php echo $row['apptime']; ?></td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
            <br>
          </div>





          <div class="tab-pane fade" id="list-messages" role="tabpanel" aria-labelledby="list-messages-list">...</div>
          <div class="tab-pane fade" id="list-settings" role="tabpanel" aria-labelledby="list-settings-list">
            <form class="form-group" method="post" action="admin-panel1.php">
              <div class="row">
                <div class="col-md-4"><label>Doctor Name:</label></div>
                <div class="col-md-8"><input type="text" class="form-control" name="doctor" required></div><br><br>
                <div class="col-md-4"><label>Password:</label></div>
                <div class="col-md-8"><input type="password" class="form-control" name="dpassword" required></div><br><br>
                <div class="col-md-4"><label>Email ID:</label></div>
                <div class="col-md-8"><input type="email" class="form-control" name="demail" required></div><br><br>
                <div class="col-md-4"><label>Consultancy Fees:</label></div>
                <div class="col-md-8"><input type="text" class="form-control" name="docFees" required></div><br><br>
              </div>
              <input type="submit" name="docsub" value="Add Doctor" class="btn btn-primary">
            </form>
          </div>

          <!-- All Patients EHR Tab -->
          <div class="tab-pane fade" id="list-ehr" role="tabpanel" aria-labelledby="list-ehr-list">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th scope="col">Patient Name</th>
                  <th scope="col">Date</th>
                  <th scope="col">Time</th>
                  <th scope="col">Complaint/Disease</th>
                  <th scope="col">Last Prescription</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $ehr_query = "SELECT a.pid, a.fname, a.lname, a.appdate, a.apptime, a.doctor, p.disease as disease, p.ID as pres_id FROM appointmenttb a LEFT JOIN prestb p ON a.ID = p.ID WHERE a.doctor='$doctor' ORDER BY a.appdate DESC, a.apptime DESC";
                $ehr_result = mysqli_query($con, $ehr_query);
                if (!$ehr_result) echo mysqli_error($con);
                while ($ehr_row = mysqli_fetch_array($ehr_result)) {
                ?>
                  <tr>
                    <td><?php echo htmlspecialchars($ehr_row['fname'] . ' ' . $ehr_row['lname']); ?></td>
                    <td><?php echo htmlspecialchars($ehr_row['appdate']); ?></td>
                    <td><?php echo htmlspecialchars($ehr_row['apptime']); ?></td>
                    <td><?php echo htmlspecialchars($ehr_row['disease'] ?? 'N/A'); ?></td>
                    <td>
                      <?php if($ehr_row['pres_id']) { ?>
                        <a href="download-prescription.php?ID=<?php echo $ehr_row['pres_id']; ?>" class="btn btn-sm btn-info" target="_blank">View File</a>
                      <?php } else { echo '<span class="badge badge-warning">No records</span>'; } ?>
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>

          <div class="tab-pane fade" id="list-schedule" role="tabpanel" aria-labelledby="list-schedule-list">
            <div class="container-fluid">
              <div class="card">
                <div class="card-body">
                  <center><h4>Mark Unavailable Dates</h4></center><br>
                  <form class="form-group" method="post" action="doctor-panel.php">
                    <?php echo csrf_input(); ?>
                    <div class="row">
                      <div class="col-md-4"><label>Date:</label></div>
                      <div class="col-md-8"><input type="date" class="form-control" name="leave_date" required min="<?php echo date('Y-m-d'); ?>"></div><br><br>
                      <div class="col-md-4"><label>Reason (optional):</label></div>
                      <div class="col-md-8"><input type="text" class="form-control" name="reason"></div><br><br>
                    </div>
                    <input type="submit" name="leave_submit" value="Block Schedule" class="btn btn-primary" style="margin-left: 40pc;">
                  </form>
                  <hr>
                  <center><h4 class="mt-4">Upcoming Unavailable Dates</h4></center>
                  <table class="table table-hover mt-3">
                    <thead>
                      <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Reason</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                        $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                        $query = "SELECT leave_date, reason FROM doctor_leaves WHERE doctor_username = '".$_SESSION['dname']."' AND leave_date >= CURDATE() ORDER BY leave_date ASC";
                        $result = mysqli_query($con, $query);
                        while ($row = mysqli_fetch_array($result)) {
                      ?>
                        <tr>
                          <td><?php echo $row['leave_date']; ?></td>
                          <td><?php echo $row['reason']; ?></td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
          <!-- Vitals Tracker Tab -->
          <div class="tab-pane fade" id="list-vitals" role="tabpanel" aria-labelledby="list-vitals-list">
            <div class="row">
              <div class="col-md-12">
                <div class="card panel-white">
                  <div class="card-body">
                    <h5 class="card-title text-primary"><i class="fa fa-line-chart"></i> Patient Vitals Analytics</h5>
                    <form method="GET" action="doctor-panel.php" class="form-inline mb-4">
                      <input type="hidden" name="vitals" value="1">
                      <div class="form-group mb-2">
                        <label for="searchPid" class="sr-only">Patient ID</label>
                        <input type="text" class="form-control" id="searchPid" name="searchPid" placeholder="Enter Patient ID" required>
                      </div>
                      <button type="submit" class="btn btn-primary mb-2 ml-2">Load Vitals</button>
                    </form>
                    
                    <div style="height: 400px; width: 100%;">
                      <canvas id="vitalsChart"></canvas>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    <?php
    if (isset($_POST['searchPid'])) {
      $searchPid = (int) $_POST['searchPid'];
      $vQuery = mysqli_query($con, "SELECT bp, sugar, temp, recorded_at FROM vitalstb WHERE pid=$searchPid ORDER BY recorded_at ASC LIMIT 30");
      $vLabels = []; $vBps = []; $vSugars = []; $vTemps = [];
      while ($vRow = mysqli_fetch_assoc($vQuery)) {
        $vLabels[] = date('M d H:i', strtotime($vRow['recorded_at']));
        $bpParts = explode('/', $vRow['bp']);
        $vBps[] = (int) $bpParts[0];
        $vSugars[] = (int) $vRow['sugar'];
        $vTemps[] = (float) $vRow['temp'];
      }
      echo "const vLabels = " . json_encode($vLabels) . ";\n";
      echo "const vBps = " . json_encode($vBps) . ";\n";
      echo "const vSugars = " . json_encode($vSugars) . ";\n";
      echo "const vTemps = " . json_encode($vTemps) . ";\n";
      echo "
      if(vLabels.length > 0) {
        new Chart(document.getElementById('vitalsChart'), {
          type: 'line',
          data: {
            labels: vLabels,
            datasets: [
              { label: 'Systolic BP', data: vBps, borderColor: 'rgb(255, 99, 132)', fill: false },
              { label: 'Blood Sugar', data: vSugars, borderColor: 'rgb(54, 162, 235)', fill: false },
              { label: 'Temperature (F)', data: vTemps, borderColor: 'rgb(255, 205, 86)', fill: false }
            ]
          },
          options: { responsive: true, maintainAspectRatio: false }
        });
        document.getElementById('list-vitals-list').click();
      }
      ";
    }
    ?>
  </script>
  
  <!-- Optional JavaScript -->
  <!-- jQuery first, then Popper.js, then Bootstrap JS -->
  <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.11.0/umd/popper.min.js" integrity="sha384-b/U6ypiBEHpOf/4+1nzFpr53nxSS+GLCkfwBdFNTxtclqqenISfwAzpKaMNFNmj4" crossorigin="anonymous"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/js/bootstrap.min.js" integrity="sha384-h0AbiXch4ZDo7tp9hKZ4TsHbi047NrKGLO3SEJAg45jXxnGIfYzk4Si90RDIqNm1" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/6.10.1/sweetalert2.all.min.js"></script>
</body>

</html>


