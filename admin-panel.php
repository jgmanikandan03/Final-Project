<?php
include('func.php');
include('newfunc.php');
include('include/email.php');
$con = mysqli_connect("localhost", "root", "", "myhmsdb");

$pid = isset($_SESSION['pid']) ? (int) $_SESSION['pid'] : 0;
$username = $_SESSION['username'] ?? '';
$email = $_SESSION['email'] ?? '';
$fname = $_SESSION['fname'] ?? '';
$gender = $_SESSION['gender'] ?? '';
$lname = $_SESSION['lname'] ?? '';
$contact = $_SESSION['contact'] ?? '';

if ($pid <= 0) {
  header('Location:index1.php');
  exit;
}



if (isset($_POST['app-submit'])) {
  try {
    $pid = isset($_SESSION['pid']) ? (int) $_SESSION['pid'] : 0;
    $username = $_SESSION['username'] ?? '';
    $email = $_SESSION['email'] ?? '';
    $fname = $_SESSION['fname'] ?? '';
    $lname = $_SESSION['lname'] ?? '';
    $gender = $_SESSION['gender'] ?? '';
    $contact = $_SESSION['contact'] ?? '';

    if ($pid <= 0 || $email === '' || $fname === '' || $lname === '') {
      echo "<script>alert('Please login again and then book an appointment.');window.location.href='index1.php';</script>";
      exit;
    }

    $doctor = trim((string) ($_POST['doctor'] ?? ''));
    $docFeesRaw = trim((string) ($_POST['docFees'] ?? '0'));
    $docFees = is_numeric($docFeesRaw) ? (int) $docFeesRaw : 0;

    $appdate = trim((string) ($_POST['appdate'] ?? ''));
    $apptime = trim((string) ($_POST['apptime'] ?? ''));

    if ($doctor === '' || $appdate === '' || $apptime === '') {
      echo "<script>alert('Please fill doctor, date and time.');</script>";
    } else {
  $cur_date = date("Y-m-d");
  date_default_timezone_set('Asia/Kolkata');
  $cur_time = date("H:i:s");
  $apptime1 = strtotime($apptime);
  $appdate1 = strtotime($appdate);

  if (date("Y-m-d", $appdate1) >= $cur_date) {
    if ((date("Y-m-d", $appdate1) == $cur_date and date("H:i:s", $apptime1) > $cur_time) or date("Y-m-d", $appdate1) > $cur_date) {
      $check_stmt = mysqli_prepare($con, "select apptime from appointmenttb where doctor=? and appdate=? and apptime=?");
      mysqli_stmt_bind_param($check_stmt, 'sss', $doctor, $appdate, $apptime);
      mysqli_stmt_execute($check_stmt);
      mysqli_stmt_store_result($check_stmt);
      $alreadyBooked = mysqli_stmt_num_rows($check_stmt) > 0;
      mysqli_stmt_close($check_stmt);

      if (!$alreadyBooked) {
        $insert_stmt = mysqli_prepare(
          $con,
          "insert into appointmenttb(pid,fname,lname,gender,email,contact,doctor,docFees,appdate,apptime,userStatus,doctorStatus) values(?,?,?,?,?,?,?,?,?,?,1,1)"
        );
        mysqli_stmt_bind_param($insert_stmt, 'issssssiss', $pid, $fname, $lname, $gender, $email, $contact, $doctor, $docFees, $appdate, $apptime);
        $ok = mysqli_stmt_execute($insert_stmt);
        mysqli_stmt_close($insert_stmt);

        if ($ok) {
          $patientName = $fname . ' ' . $lname;
          
          $emailJSParams = array(
              'to_email' => 'jgmanikandan3@gmail.com',
              'to_name' => 'Admin',
              'message' => 'New Patient Appointment Booked. Patient: ' . $patientName . ', Doctor: ' . $doctor . ', Date: ' . $appdate . ' at ' . $apptime
          );
          sendEmailJSNotification($emailJSParams);

          echo "<script>alert('Your appointment successfully booked');</script>";
        } else {
          echo "<script>alert('Unable to process your request. Please try again!');</script>";
        }
      } else {
        echo "<script>alert('We are sorry to inform that the doctor is not available in this time or date. Please choose different time or date!');</script>";
      }
    } else {
      echo "<script>alert('Select a time or date in the future!');</script>";
    }
  } else {
    echo "<script>alert('Select a time or date in the future!');</script>";
  }
    }
  } catch (mysqli_sql_exception $e) {
    echo "<script>alert('Database error while booking appointment. Please login again and retry.');</script>";
  }
}

if (isset($_GET['cancel'])) {
  $query = mysqli_query($con, "update appointmenttb set userStatus='0' where ID = '" . $_GET['ID'] . "'");
  if ($query) {
    $appointmentId = $_GET['ID'];
    $detailsResult = mysqli_query($con, "select doctor, appdate, apptime from appointmenttb where ID = '" . $appointmentId . "'");
    if ($detailsResult && mysqli_num_rows($detailsResult) > 0) {
      $detailsRow  = mysqli_fetch_assoc($detailsResult);
      $patientName = $fname . ' ' . $lname;
      $emailBody   = buildAppointmentCancelledEmail(
        $patientName,
        $detailsRow['doctor'],
        $detailsRow['appdate'],
        $detailsRow['apptime'],
        'patient'
      );
      
      $emailJSParams = array(
          'to_email' => 'jgmanikandan3@gmail.com',
          'to_name' => 'Admin',
          'message' => 'Appointment Cancelled by Patient. Patient: ' . $patientName . ', Doctor: ' . $detailsRow['doctor'] . ', Date: ' . $detailsRow['appdate'] . ' at ' . $detailsRow['apptime']
      );
      sendEmailJSNotification($emailJSParams);
    }
    echo "<script>alert('Your appointment successfully cancelled');</script>";
  }
}





function generate_bill()
{
  $con = mysqli_connect("localhost", "root", "", "myhmsdb");
  $pid = $_SESSION['pid'];
  $output = '';
  $query = mysqli_query($con, "select p.pid,p.ID,p.fname,p.lname,p.doctor,p.appdate,p.apptime,p.disease,p.allergy,p.prescription,a.docFees from prestb p inner join appointmenttb a on p.ID=a.ID and p.pid = '$pid' and p.ID = '" . $_GET['ID'] . "'");
  while ($row = mysqli_fetch_array($query)) {
    $output .= '
    <label> Patient ID : </label>' . $row["pid"] . '<br/><br/>
    <label> Appointment ID : </label>' . $row["ID"] . '<br/><br/>
    <label> Patient Name : </label>' . $row["fname"] . ' ' . $row["lname"] . '<br/><br/>
    <label> Doctor Name : </label>' . $row["doctor"] . '<br/><br/>
    <label> Appointment Date : </label>' . $row["appdate"] . '<br/><br/>
    <label> Appointment Time : </label>' . $row["apptime"] . '<br/><br/>
    <label> Disease : </label>' . $row["disease"] . '<br/><br/>
    <label> Allergies : </label>' . $row["allergy"] . '<br/><br/>
    <label> Prescription : </label>' . $row["prescription"] . '<br/><br/>
    <label> Fees Paid : </label>' . $row["docFees"] . '<br/>
    
    ';
  }

  return $output;
}


if (isset($_GET["generate_bill"])) {
  require_once("TCPDF/tcpdf.php");
  $obj_pdf = new TCPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
  $obj_pdf->SetCreator(PDF_CREATOR);
  $obj_pdf->SetTitle("Generate Bill");
  $obj_pdf->SetHeaderData('', '', PDF_HEADER_TITLE, PDF_HEADER_STRING);
  $obj_pdf->SetHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
  $obj_pdf->SetFooterFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
  $obj_pdf->SetDefaultMonospacedFont('helvetica');
  $obj_pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
  $obj_pdf->SetMargins(PDF_MARGIN_LEFT, '5', PDF_MARGIN_RIGHT);
  $obj_pdf->SetPrintHeader(false);
  $obj_pdf->SetPrintFooter(false);
  $obj_pdf->SetAutoPageBreak(TRUE, 10);
  $obj_pdf->SetFont('helvetica', '', 12);
  $obj_pdf->AddPage();

  $content = '';

  $content .= '
      <br/>
      <h2 align ="center"> BOSS Hospital</h2></br>
      <h3 align ="center"> Bill</h3>
      

  ';

  $content .= generate_bill();
  $obj_pdf->writeHTML($content);
  ob_end_clean();
  $obj_pdf->Output("bill.pdf", 'I');
}

function get_specs()
{
  $con = mysqli_connect("localhost", "root", "", "myhmsdb");
  $query = mysqli_query($con, "select username,spec from doctb");
  $docarray = array();
  while ($row = mysqli_fetch_assoc($query)) {
    $docarray[] = $row;
  }
  return json_encode($docarray);
}

?>
<!DOCTYPE html>
<html lang="en">

<head>


  <!-- Required meta tags -->
  <meta charset="utf-8">
  <link rel="shortcut icon" type="image/x-icon" href="images/logo.png" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="stylesheet" type="text/css" href="font-awesome-4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="style.css">
  <!-- Bootstrap CSS -->

  <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">








  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/css/bootstrap.min.css" integrity="sha384-/Y6pD6FV/Vv2HJnA6t+vslU6fwYXjCFtcEpHbNJ0lyAFsXTsjBbfaDjzALeQsN6M" crossorigin="anonymous">

  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">

  <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700&display=swap" rel="stylesheet">
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
    <a class="navbar-brand" href="#"><i class="fa fa-user-plus" aria-hidden="true"></i> BOSS HOSPITAL </a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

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

      .btn-primary {
        background-color: #009688;
        border-color: #009688;
      }

      .btn-primary:hover {
        background-color: #00796b;
        border-color: #00796b;
      }
    </style>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav mr-auto">
        <li class="nav-item">
          <a class="nav-link" href="logout.php"><i class="fa fa-sign-out" aria-hidden="true"></i>Logout</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#"></a>
        </li>
      </ul>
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
    <h3 style="margin-left: 40%;  padding-bottom: 20px; font-family: 'Inter', sans-serif;"> Welcome &nbsp<?php echo $username ?>
    </h3>
    <div class="row">
      <div class="col-md-4" style="max-width:25%; margin-top: 3%">
        <div class="list-group" id="list-tab" role="tablist">
          <a class="list-group-item list-group-item-action active" id="list-dash-list" data-toggle="list" href="#list-dash" role="tab" aria-controls="home">Dashboard</a>
          <a class="list-group-item list-group-item-action" id="list-home-list" data-toggle="list" href="#list-home" role="tab" aria-controls="home">Book Appointment</a>
          <a class="list-group-item list-group-item-action" href="#app-hist" id="list-pat-list" role="tab" data-toggle="list" aria-controls="home">Appointment History</a>
          <a class="list-group-item list-group-item-action" href="#list-pres" id="list-pres-list" role="tab" data-toggle="list" aria-controls="home">Prescriptions</a>

        </div><br>
      </div>
      <div class="col-md-8" style="margin-top: 3%;">
        <div class="tab-content" id="nav-tabContent" style="width: 950px;">


          <div class="tab-pane fade  show active" id="list-dash" role="tabpanel" aria-labelledby="list-dash-list">
            <div class="container-fluid container-fullw bg-white">
              <div class="row">
                <div class="col-sm-4" style="left: 5%">
                  <div class="panel panel-white no-radius text-center">
                    <div class="panel-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-terminal fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;"> Book My Appointment</h4>
                      <script>
                        function clickDiv(id) {
                          document.querySelector(id).click();
                        }
                      </script>
                      <p class="links cl-effect-1">
                        <a href="#list-home" onclick="clickDiv('#list-home-list')">
                          Book Appointment
                        </a>
                      </p>
                    </div>
                  </div>
                </div>

                <div class="col-sm-4" style="left: 10%">
                  <div class="panel panel-white no-radius text-center">
                    <div class="panel-body">
                      <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-paperclip fa-stack-1x fa-inverse"></i> </span>
                      <h4 class="StepTitle" style="margin-top: 5%;">My Appointments</h2>

                        <p class="cl-effect-1">
                          <a href="#app-hist" onclick="clickDiv('#list-pat-list')">
                            View Appointment History
                          </a>
                        </p>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-sm-4" style="left: 20%;margin-top:5%">
                <div class="panel panel-white no-radius text-center">
                  <div class="panel-body">
                    <span class="fa-stack fa-2x"> <i class="fa fa-square fa-stack-2x text-primary"></i> <i class="fa fa-list-ul fa-stack-1x fa-inverse"></i> </span>
                    <h4 class="StepTitle" style="margin-top: 5%;">Prescriptions</h2>

                      <p class="cl-effect-1">
                        <a href="#list-pres" onclick="clickDiv('#list-pres-list')">
                          View Prescription List
                        </a>
                      </p>
                  </div>
                </div>
              </div>


            </div>
          </div>





          <div class="tab-pane fade" id="list-home" role="tabpanel" aria-labelledby="list-home-list">
            <div class="container-fluid">
              <div class="card">
                <div class="card-body">
                  <center>
                    <h4>Create an appointment</h4>
                  </center><br>
                  <form class="form-group" method="post" action="admin-panel.php" id="appointment-form">
                    <input type="hidden" id="hidden-fname" value="<?php echo htmlspecialchars($fname); ?>" />
                    <input type="hidden" id="hidden-lname" value="<?php echo htmlspecialchars($lname); ?>" />
                    <input type="hidden" id="hidden-email" value="<?php echo htmlspecialchars($email); ?>" />
                    <div class="row">

                      <!-- <?php

                            $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                            $query = mysqli_query($con, "select username,spec from doctb");
                            $docarray = array();
                            while ($row = mysqli_fetch_assoc($query)) {
                              $docarray[] = $row;
                            }
                            echo json_encode($docarray);

                            ?> -->


                      <div class="col-md-4">
                        <label for="spec">Specialization:</label>
                      </div>
                      <div class="col-md-8">
                        <select name="spec" class="form-control" id="spec">
                          <option value="" disabled selected>Select Specialization</option>
                          <?php
                          display_specs();
                          ?>
                        </select>
                      </div>

                      <br><br>

                      <script>
                        document.getElementById('spec').onchange = function foo() {
                          let spec = this.value;
                          console.log(spec)
                          let docs = [...document.getElementById('doctor').options];

                          docs.forEach((el, ind, arr) => {
                            arr[ind].setAttribute("style", "");
                            if (el.getAttribute("data-spec") != spec) {
                              arr[ind].setAttribute("style", "display: none");
                            }
                          });
                        };
                      </script>

                      <div class="col-md-4"><label for="doctor">Doctors:</label></div>
                      <div class="col-md-8">
                        <select name="doctor" class="form-control" id="doctor" required="required">
                          <option value="" disabled selected>Select Doctor</option>

                          <?php display_docs(); ?>
                        </select>
                      </div><br /><br />


                      <script>
                        document.getElementById('doctor').onchange = function updateFees(e) {
                          var selection = document.querySelector(`[value=${this.value}]`).getAttribute('data-value');
                          document.getElementById('docFees').value = selection;
                        };
                      </script>





                      <!-- <div class="col-md-4"><label for="doctor">Doctors:</label></div>
                                <div class="col-md-8">
                                    <select name="doctor" class="form-control" id="doctor1" required="required">
                                      <option value="" disabled selected>Select Doctor</option>
                                      
                                    </select>
                                </div>
                                <br><br> -->

                      <!-- <script>
                                  document.getElementById("spec").onchange = function updateSpecs(event) {
                                      var selected = document.querySelector(`[data-value=${this.value}]`).getAttribute("value");
                                      console.log(selected);

                                      var options = document.getElementById("doctor1").querySelectorAll("option");

                                      for (i = 0; i < options.length; i++) {
                                        var currentOption = options[i];
                                        var category = options[i].getAttribute("data-spec");

                                        if (category == selected) {
                                          currentOption.style.display = "block";
                                        } else {
                                          currentOption.style.display = "none";
                                        }
                                      }
                                    }
                                </script> -->


                      <!-- <script>
                    let data = 
                
              document.getElementById('spec').onchange = function updateSpecs(e) {
                let values = data.filter(obj => obj.spec == this.value).map(o => o.username);   
                document.getElementById('doctor1').value = document.querySelector(`[value=${values}]`).getAttribute('data-value');
              };
            </script> -->



                      <div class="col-md-4"><label for="consultancyfees">
                          Consultancy Fees
                        </label></div>
                      <div class="col-md-8">
                        <!-- <div id="docFees">Select a doctor</div> -->
                        <input class="form-control" type="text" name="docFees" id="docFees" readonly="readonly" />
                      </div><br><br>

                      <div class="col-md-4"><label>Appointment Date</label></div>
                      <div class="col-md-8"><input type="date" class="form-control datepicker" name="appdate"></div><br><br>

                      <div class="col-md-4"><label>Appointment Time</label></div>
                      <div class="col-md-8">
                        <!-- <input type="time" class="form-control" name="apptime"> -->
                        <select name="apptime" class="form-control" id="apptime" required="required">
                          <option value="" disabled selected>Select Time</option>
                          <option value="08:00:00">8:00 AM</option>
                          <option value="10:00:00">10:00 AM</option>
                          <option value="12:00:00">12:00 PM</option>
                          <option value="14:00:00">2:00 PM</option>
                          <option value="16:00:00">4:00 PM</option>
                          <option value="18:00:00">6:00 PM</option>
                          <option value="20:00:00">8:00 PM</option>
                          <option value="22:00:00">10:00 PM</option>
                        </select>

                      </div><br><br>

                      <div class="col-md-4">
                        <input type="submit" name="app-submit" value="Create new entry" class="btn btn-primary" id="inputbtn">
                      </div>
                      <div class="col-md-8"></div>
                    </div>
                  </form>
                </div>
              </div>
            </div><br>
          </div>

          <div class="tab-pane fade" id="app-hist" role="tabpanel" aria-labelledby="list-pat-list">

            <table class="table table-hover">
              <thead>
                <tr>

                  <th scope="col">Doctor Name</th>
                  <th scope="col">Consultancy Fees</th>
                  <th scope="col">Appointment Date</th>
                  <th scope="col">Appointment Time</th>
                  <th scope="col">Current Status</th>
                  <th scope="col">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php

                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;

                $query = "select ID,doctor,docFees,appdate,apptime,userStatus,doctorStatus from appointmenttb where fname ='$fname' and lname='$lname';";
                $result = mysqli_query($con, $query);
                while ($row = mysqli_fetch_array($result)) {

                  #$fname = $row['fname'];
                  #$lname = $row['lname'];
                  #$email = $row['email'];
                  #$contact = $row['contact'];
                ?>
                  <tr>
                    <td><?php echo $row['doctor']; ?></td>
                    <td><?php echo $row['docFees']; ?></td>
                    <td><?php echo $row['appdate']; ?></td>
                    <td><?php echo $row['apptime']; ?></td>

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
                        echo "Cancelled by You";
                      }

                      if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 0)) {
                        echo "Cancelled by Doctor";
                      }
                      ?></td>

                    <td>
                      <?php if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 1)) { 
                          if ($is_past) {
                            // Do not show the action button for past actions
                          } else {
                        ?>


                        <a href="admin-panel.php?ID=<?php echo $row['ID'] ?>&cancel=update"
                          onClick="return confirm('Are you sure you want to cancel this appointment ?')"
                          title="Cancel Appointment" tooltip-placement="top" tooltip="Remove"><button class="btn btn-danger">Cancel</button></a>
                      <?php } 
                      } else {

                        echo "Cancelled";
                      } ?>

                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
            <br>
          </div>



          <div class="tab-pane fade" id="list-pres" role="tabpanel" aria-labelledby="list-pres-list">

            <table class="table table-hover">
              <thead>
                <tr>

                  <th scope="col">Doctor Name</th>
                  <th scope="col">Appointment ID</th>
                  <th scope="col">Appointment Date</th>
                  <th scope="col">Appointment Time</th>
                  <th scope="col">Diseases</th>
                  <th scope="col">Allergies</th>
                  <th scope="col">Prescriptions</th>
                  <th scope="col">AI Health Guide</th>
                  <th scope="col">Bill Payment</th>
                </tr>
              </thead>
              <tbody>
                <?php

                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;

                $query = "select doctor,ID,appdate,apptime,disease,allergy,prescription,ai_image_url,ai_video_url from prestb where pid='$pid';";

                $result = mysqli_query($con, $query);
                if (!$result) {
                  echo mysqli_error($con);
                }

                while ($row = mysqli_fetch_array($result)) {
                ?>
                  <tr>
                    <td><?php echo $row['doctor']; ?></td>
                    <td><?php echo $row['ID']; ?></td>
                    <td><?php echo $row['appdate']; ?></td>
                    <td><?php echo $row['apptime']; ?></td>
                    <td><?php echo $row['disease']; ?></td>
                    <td><?php echo $row['allergy']; ?></td>
                    <td><?php echo $row['prescription']; ?></td>
                    <td>
                      <?php if(!empty($row['ai_image_url'])) { ?>
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#aiModal<?php echo $row['ID']; ?>">View Guide</button>
                        
                        <!-- AI Guide Modal -->
                        <div class="modal fade" id="aiModal<?php echo $row['ID']; ?>" tabindex="-1" role="dialog" aria-labelledby="aiModalLabel<?php echo $row['ID']; ?>" aria-hidden="true">
                          <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                              <div class="modal-header">
                                <h5 class="modal-title" id="aiModalLabel<?php echo $row['ID']; ?>">AI Health Guide: <?php echo $row['disease']; ?></h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                  <span aria-hidden="true">&times;</span>
                                </button>
                              </div>
                              <div class="modal-body">
                                <h6>Diagnosis Overview</h6>
                                <img src="<?php echo $row['ai_image_url']; ?>" class="img-fluid mb-3" alt="AI Generated Graphic for <?php echo $row['disease']; ?>">
                                
                                <h6>Explainer Video</h6>
                                <video width="100%" controls>
                                  <source src="<?php echo $row['ai_video_url']; ?>" type="video/mp4">
                                  Your browser does not support HTML video.
                                </video>
                                <p class="mt-2 text-muted"><strong>Prescription Instructions:</strong> <?php echo $row['prescription']; ?></p>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                              </div>
                            </div>
                          </div>
                        </div>
                      <?php } else { echo "Not available"; } ?>
                    </td>
                    <td>
                      <form method="get">
                        <!-- <a href="admin-panel.php?ID=" 
                              onClick=""
                              title="Pay Bill" tooltip-placement="top" tooltip="Remove"><button class="btn btn-success">Pay</button>
                              </a></td> -->

                        <a href="admin-panel.php?ID=<?php echo $row['ID'] ?>">
                          <input type="hidden" name="ID" value="<?php echo $row['ID'] ?>" />
                          <input type="submit" onclick="alert('Bill Paid Successfully');" name="generate_bill" class="btn btn-success" value="Pay Bill" />
                        </a>
                    </td>
                    </form>


                  </tr>
                <?php }
                ?>
              </tbody>
            </table>
            <br>
          </div>




          <div class="tab-pane fade" id="list-messages" role="tabpanel" aria-labelledby="list-messages-list">...</div>
          <div class="tab-pane fade" id="list-settings" role="tabpanel" aria-labelledby="list-settings-list">
            <form class="form-group" method="post" action="func.php">
              <label>Doctors name: </label>
              <input type="text" name="name" placeholder="Enter doctors name" class="form-control">
              <br>
              <input type="submit" name="doc_sub" value="Add Doctor" class="btn btn-primary">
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

  <script src="https://cdn.jsdelivr.net/npm/@emailjs/browser@3/dist/email.min.js"></script>
  <script>
    document.addEventListener("DOMContentLoaded", function() {
        emailjs.init("lbA4IRgpiJD3ICk7z");

        const form = document.getElementById("appointment-form");
        
        if (form) {
            form.addEventListener("submit", function(e) {
                e.preventDefault();

                const doctorSelect = form.querySelector('[name="doctor"]');
                const doctorText = (doctorSelect && doctorSelect.selectedIndex >= 0) 
                    ? doctorSelect.options[doctorSelect.selectedIndex].text 
                    : "";

                const params = {
                    fname: form.querySelector('[id="hidden-fname"]')?.value || "",
                    lname: form.querySelector('[id="hidden-lname"]')?.value || "",
                    email: form.querySelector('[id="hidden-email"]')?.value || "",
                    doctor: doctorText,
                    appdate: form.querySelector('[name="appdate"]')?.value || "",
                    apptime: form.querySelector('[name="apptime"]')?.value || ""
                };

                console.log(params);

                emailjs.send("service_iwr2nle", "template_h63rjln", params)
                    .then(function(response) {
                        console.log("SUCCESS", response);
                        alert("Email sent successfully");
                        
                        // Submit form normally
                        const input = document.createElement("input");
                        input.type = "hidden";
                        input.name = "app-submit";
                        input.value = "Create new entry";
                        form.appendChild(input);
                        form.submit();
                    }, function(error) {
                        console.error("FAILED", error);
                        alert("Email failed: " + JSON.stringify(error));
                        
                        // Still submit form normally
                        const input = document.createElement("input");
                        input.type = "hidden";
                        input.name = "app-submit";
                        input.value = "Create new entry";
                        form.appendChild(input);
                        form.submit();
                    });
            });
        }
    });
  </script>

</body>

</html>