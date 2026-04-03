<!DOCTYPE html>
<?php
include('func1.php');
include('include/email.php');
$con = mysqli_connect("localhost", "root", "", "myhmsdb");
$doctor = $_SESSION['dname'];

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

if (isset($_POST['meet_submit'])) {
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
<html lang="en">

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
    <a class="navbar-brand" href="#"><i class="fa fa-user-plus" aria-hidden="true"></i> BOSS HOSPITAL </a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <style>
      .btn-outline-light:hover {
        color: #009688;
        background-color: #f8f9fa;
        border-color: #f8f9fa;
      }
    </style>

    <style>
      .bg-primary {
        background: -webkit-linear-gradient(left, #009688, #00d4bd);
      }

      .list-group-item.active {
        z-index: 2;
        color: #fff;
        background-color: #009688;
        border-color: #009688;
      }

      .text-primary {
        color: #009688 !important;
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

        </div><br>
      </div>
      <div class="col-md-8" style="margin-top: 3%;">
        <div class="tab-content" id="nav-tabContent" style="width: 950px;">
          <div class="tab-pane fade show active" id="list-dash" role="tabpanel" aria-labelledby="list-dash-list">

            <div class="container-fluid container-fullw bg-white">
              <div class="row">

                <div class="col-sm-4" style="left: 10%">
                  <div class="panel panel-white no-radius text-center">
                    <div class="panel-body">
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
                  <div class="panel panel-white no-radius text-center">
                    <div class="panel-body">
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

            <table class="table table-hover">
              <thead>
                <tr>
                  <th scope="col">Patient ID</th>
                  <th scope="col">Appointment ID</th>
                  <th scope="col">First Name</th>
                  <th scope="col">Last Name</th>
                  <th scope="col">Gender</th>
                  <th scope="col">Email</th>
                  <th scope="col">Contact</th>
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
                $query = "select a.pid,a.ID,a.fname,a.lname,a.gender,a.email,a.contact,a.appdate,a.apptime,a.meet_link,a.userStatus,a.doctorStatus,e.id as confirmedEvent from appointmenttb a left join appointment_eventstb e on e.appointment_id=a.ID and e.event_type='EMAIL_CONFIRMED_SENT' where a.doctor='$dname';";
                $result = mysqli_query($con, $query);
                while ($row = mysqli_fetch_array($result)) {
                  $isConfirmed = !empty($row['confirmedEvent']);
                ?>
                  <tr>
                    <td><?php echo $row['pid']; ?></td>
                    <td><?php echo $row['ID']; ?></td>
                    <td><?php echo $row['fname']; ?></td>
                    <td><?php echo $row['lname']; ?></td>
                    <td><?php echo $row['gender']; ?></td>
                    <td><?php echo $row['email']; ?></td>
                    <td><?php echo $row['contact']; ?></td>
                    <td><?php echo $row['appdate']; ?></td>
                    <td><?php echo $row['apptime']; ?></td>
                    <td>
                      <?php if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 1)) { ?>
                        <form method="post" style="display:flex;gap:6px;align-items:center;">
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
                          echo "Booked Previous";
                        } else {
                          echo "Active";
                        }
                      }
                      if (($row['userStatus'] == 0) && ($row['doctorStatus'] == 1)) {
                        echo "Cancelled by Patient";
                      }

                      if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 0)) {
                        echo "Cancelled by You";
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
                <?php } ?>
              </tbody>
            </table>
            <br>
          </div>



          <div class="tab-pane fade" id="list-pres" role="tabpanel" aria-labelledby="list-pres-list">
            <table class="table table-hover">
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

            <table class="table table-hover">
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
          <div class="tab-pane fade" id="list-attend" role="tabpanel" aria-labelledby="list-attend-list">...</div>
        </div>
      </div>
    </div>
  </div>
  <!-- Optional JavaScript -->
  <!-- jQuery first, then Popper.js, then Bootstrap JS -->
  <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.11.0/umd/popper.min.js" integrity="sha384-b/U6ypiBEHpOf/4+1nzFpr53nxSS+GLCkfwBdFNTxtclqqenISfwAzpKaMNFNmj4" crossorigin="anonymous"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/js/bootstrap.min.js" integrity="sha384-h0AbiXch4ZDo7tp9hKZ4TsHbi047NrKGLO3SEJAg45jXxnGIfYzk4Si90RDIqNm1" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/6.10.1/sweetalert2.all.min.js"></script>
</body>

</html>