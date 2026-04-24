<?php
include('func.php');
include('newfunc.php');
include('include/email.php');
include('include/security.php');
require_role('patient');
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

// Ensure the message/reason column exists
mysqli_query($con, "ALTER TABLE appointmenttb ADD COLUMN message VARCHAR(500) DEFAULT ''");
mysqli_query($con, "ALTER TABLE appointmenttb ADD COLUMN image_path VARCHAR(255) DEFAULT NULL");
mysqli_query($con, "ALTER TABLE appointmenttb ADD COLUMN audio_path VARCHAR(255) DEFAULT NULL");

// Ensure payment columns exist (auto-migration)
mysqli_query($con, "ALTER TABLE appointmenttb ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'Pending'");
mysqli_query($con, "ALTER TABLE appointmenttb ADD COLUMN payment_mode VARCHAR(50) NOT NULL DEFAULT 'None'");
mysqli_query($con, "ALTER TABLE appointmenttb ADD COLUMN transaction_id VARCHAR(100) NULL DEFAULT NULL");
mysqli_query($con, "ALTER TABLE appointmenttb ADD COLUMN meet_link VARCHAR(255) NULL DEFAULT NULL");

// Ensure AI columns exist in prestb
mysqli_query($con, "ALTER TABLE prestb ADD COLUMN ai_image_url VARCHAR(500) NULL DEFAULT NULL");
mysqli_query($con, "ALTER TABLE prestb ADD COLUMN ai_video_url VARCHAR(500) NULL DEFAULT NULL");
mysqli_query($con, "ALTER TABLE prestb ADD COLUMN ai_advice TEXT NULL DEFAULT NULL");

if (isset($_POST['app-submit'])) {
  verify_csrf_or_die();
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
    $apptime = trim((string) ($_POST['apptime'] ?? ''));      $reason = trim((string) ($_POST['reason'] ?? ''));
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

      $leave_stmt = mysqli_prepare($con, "SELECT id FROM doctor_leaves WHERE doctor_username=? AND leave_date=?");
      mysqli_stmt_bind_param($leave_stmt, 'ss', $doctor, $appdate);
      mysqli_stmt_execute($leave_stmt);
      mysqli_stmt_store_result($leave_stmt);
      $doctorOnLeave = mysqli_stmt_num_rows($leave_stmt) > 0;
      mysqli_stmt_close($leave_stmt);

      if ($doctorOnLeave) {
         echo "<script>alert('Sorry, the doctor is on leave on this date. Please choose another date or doctor.');</script>";
      } elseif (!$alreadyBooked) {
        $image_path = null;
        $audio_path = null;
        $upload_dir = 'uploads/appointments/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        if (isset($_FILES['problem_image']) && $_FILES['problem_image']['error'] == 0) {
            $image_ext = pathinfo($_FILES['problem_image']['name'], PATHINFO_EXTENSION);
            $image_name = 'img_' . $pid . '_' . time() . '.' . $image_ext;
            if (move_uploaded_file($_FILES['problem_image']['tmp_name'], $upload_dir . $image_name)) {
                $image_path = $upload_dir . $image_name;
            }
        }

        if (isset($_FILES['problem_audio']) && $_FILES['problem_audio']['error'] == 0) {
            $audio_ext = pathinfo($_FILES['problem_audio']['name'], PATHINFO_EXTENSION);
            $audio_name = 'aud_' . $pid . '_' . time() . '.' . $audio_ext;
            if (move_uploaded_file($_FILES['problem_audio']['tmp_name'], $upload_dir . $audio_name)) {
                $audio_path = $upload_dir . $audio_name;
            }
        }

        $insert_stmt = mysqli_prepare(
          $con,
            "insert into appointmenttb(pid,fname,lname,gender,email,contact,doctor,docFees,appdate,apptime,userStatus,doctorStatus,message,image_path,audio_path) values(?,?,?,?,?,?,?,?,?,?,1,1,?,?,?)"
          );
          mysqli_stmt_bind_param($insert_stmt, 'issssssisssss', $pid, $fname, $lname, $gender, $email, $contact, $doctor, $docFees, $appdate, $apptime, $reason, $image_path, $audio_path);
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

if (isset($_POST['process_payment'])) {
  verify_csrf_or_die();
  $appointment_id = mysqli_real_escape_string($con, $_POST['appointment_id']);
  $payment_mode = mysqli_real_escape_string($con, $_POST['payment_mode']);
  $transaction_id = isset($_POST['transaction_id']) ? mysqli_real_escape_string($con, $_POST['transaction_id']) : '';
  
  $query = "UPDATE appointmenttb SET payment_status='Paid', payment_mode='$payment_mode', transaction_id='$transaction_id' WHERE ID='$appointment_id'";
  $result = mysqli_query($con, $query);
  
  if ($result) {
    echo "<script>alert('Payment Details Submitted Successfully!'); window.location.href='admin-panel.php#list-payments';</script>";
  } else {
    echo "<script>alert('Failed to submit payment details.');</script>";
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
  $query = mysqli_query($con, "select p.pid,p.ID,p.fname,p.lname,p.doctor,p.appdate,p.apptime,p.disease,p.allergy,p.prescription,a.docFees,a.payment_status,a.payment_mode,a.transaction_id from prestb p inner join appointmenttb a on p.ID=a.ID and p.pid = '$pid' and p.ID = '" . $_GET['ID'] . "'");
  while ($row = mysqli_fetch_array($query)) {
    date_default_timezone_set('Asia/Kolkata');
    $invoiceNo = "INV-" . date("Ymd") . "-" . str_pad($row['ID'], 4, "0", STR_PAD_LEFT);
    $issueDate = date("d-M-Y H:i A");

    $output .= '
    <table width="100%" cellpadding="5">
      <tr>
        <td width="50%">
          <b>Patient Details:</b><br/>
          Name: ' . $row["fname"] . ' ' . $row["lname"] . '<br/>
          Patient ID: PT-' . $row["pid"] . '<br/>
          Consulting Doctor: Dr. ' . $row["doctor"] . '
        </td>
        <td width="50%" align="right">
          <b>Invoice Details:</b><br/>
          Invoice No: ' . $invoiceNo . '<br/>
          Date of Issue: ' . $issueDate . '<br/>
          Appointment Ref: APT-' . $row["ID"] . '<br/>
          Appt. Date & Time: ' . $row["appdate"] . ' ' . $row["apptime"] . '
        </td>
      </tr>
    </table>
    <hr color="#dddddd"/>
    <br/>
    
    <h4 style="color:#004085;">Clinical Information</h4>
    <table width="100%" cellpadding="8" border="1" style="border-collapse:collapse; border-color:#cccccc;">
      <tr style="background-color:#f8f9fa;">
        <th width="30%"><strong>Diagnosis / Problem</strong></th>
        <th width="30%"><strong>Allergies</strong></th>
        <th width="40%"><strong>Prescription</strong></th>
      </tr>
      <tr>
        <td>' . ($row["disease"] ? $row["disease"] : "None reported") . '</td>
        <td>' . ($row["allergy"] ? $row["allergy"] : "N/A") . '</td>
        <td>' . ($row["prescription"] ? $row["prescription"] : "N/A") . '</td>
      </tr>
    </table>
    
    <br/><br/>
    <h4 style="color:#004085;">Billing Summary</h4>
    <table width="100%" cellpadding="8" border="1" style="border-collapse:collapse; border-color:#cccccc;">
      <tr style="background-color:#004085; color:#ffffff;">
        <th width="10%" align="center"><strong>S.No</strong></th>
        <th width="50%"><strong>Description</strong></th>
        <th width="15%" align="center"><strong>Qty</strong></th>
        <th width="25%" align="right"><strong>Amount (INR)</strong></th>
      </tr>
      <tr>
        <td align="center">1</td>
        <td>Consultation Fee (Dr. ' . $row["doctor"] . ')</td>
        <td align="center">1</td>
        <td align="right">' . number_format($row["docFees"], 2) . '</td>
      </tr>
      <tr style="background-color:#f8f9fa;">
        <td colspan="3" align="right"><strong>Total Amount:</strong></td>
        <td align="right"><strong>Rs. ' . number_format($row["docFees"], 2) . '</strong></td>
      </tr>
    </table>

    <br/><br/>
    <h4 style="color:#004085;">Payment Information</h4>
    <table width="100%" cellpadding="8" border="1" style="border-collapse:collapse; border-color:#cccccc;">
      <tr>
        <td width="25%" style="background-color:#f8f9fa;"><strong>Payment Status:</strong></td>
        <td width="25%">' . $row["payment_status"] . '</td>
        <td width="25%" style="background-color:#f8f9fa;"><strong>Payment Method:</strong></td>
        <td width="25%">' . $row["payment_mode"] . '</td>
      </tr>
      <tr>
        <td width="25%" style="background-color:#f8f9fa;"><strong>Transaction ID:</strong></td>
        <td width="75%" colspan="3">' . ($row["transaction_id"] ? $row["transaction_id"] : "N/A") . '</td>
      </tr>
    </table>
    ';
  }

  $output .= '
    <br/><br/><br/><br/><br/>
    <table width="100%">
      <tr>
        <td width="50%">
          <strong style="color:#d9534f; font-size:18px;"><i>SEAL: BOSS HOSPITAL</i></strong><br/><br/>
          <span style="font-size:10px; color:#666;">* Valid only if accompanied by official seal.<br/>* Subject to realization of payment.</span>
        </td>
        <td width="50%" align="right">
          <strong>Authorized Signatory</strong><br/><br/>
          <i style="color:#004085;">_________________________</i><br/>
          <strong>Boss Hospital Accounts Dept.</strong>
        </td>
      </tr>
    </table>
  ';

  return $output;
}


if (isset($_GET["generate_bill"])) {
  require_once("TCPDF/tcpdf.php");
  $obj_pdf = new TCPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
  $obj_pdf->SetCreator(PDF_CREATOR);
  $obj_pdf->SetTitle("Boss Hospital - Payment Receipt");
  $obj_pdf->SetHeaderData('', '', PDF_HEADER_TITLE, PDF_HEADER_STRING);
  $obj_pdf->SetHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
  $obj_pdf->SetFooterFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
  $obj_pdf->SetDefaultMonospacedFont('helvetica');
  $obj_pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
  $obj_pdf->SetMargins(PDF_MARGIN_LEFT, '5', PDF_MARGIN_RIGHT);
  $obj_pdf->SetPrintHeader(false);
  $obj_pdf->SetPrintFooter(false);
  $obj_pdf->SetAutoPageBreak(TRUE, 10);
  $obj_pdf->SetFont('helvetica', '', 11);
  $obj_pdf->AddPage();

  $content = '';

  $content .= '
    <table width="100%" cellpadding="2">
      <tr>
        <td width="60%">
          <h1 style="color:#004085; font-size:24px; margin-bottom:0;">BOSS HOSPITAL</h1>
          <span style="font-size:10px; color:#555;">
          123 Health Avenue, Medical District<br/>
          City, State - 123456<br/>
          Phone: +91-800-000-0000 | Email: billing@bosshospital.com<br/>
          GSTIN: 22AAAAA0000A1Z5
          </span>
        </td>
        <td width="40%" align="right">
          <br/><br/>
          <h2 style="color:#444444; font-size:18px;">PAYMENT RECEIPT</h2>
        </td>
      </tr>
    </table>
    <hr color="#004085"/><br/>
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
    <a class="navbar-brand" href="#"><i class="fa fa-user" aria-hidden="true"></i> BOSS HOSPITAL - Patient</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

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
          <a class="list-group-item list-group-item-action" href="#list-ehr" id="list-ehr-list" role="tab" data-toggle="list" aria-controls="home">Medical History (EHR)</a>
          <a class="list-group-item list-group-item-action" href="#list-payments" id="list-payment-list" role="tab" data-toggle="list" aria-controls="home">Billing & Payments</a>
          <a class="list-group-item list-group-item-action" href="patient-portal.php">Patient Portal</a>

        </div><br>
      </div>
      <div class="col-md-8" style="margin-top: 3%;">
        <div class="tab-content" id="nav-tabContent" style="width: 950px;">


          <div class="tab-pane fade  show active" id="list-dash" role="tabpanel" aria-labelledby="list-dash-list">
            <div class="container-fluid container-fullw bg-white">
              <div class="row">
                <div class="col-sm-4" style="left: 5%">
                  <div class="card no-radius text-center">
                    <div class="card-body">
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
                  <div class="card no-radius text-center">
                    <div class="card-body">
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
                <div class="card no-radius text-center">
                  <div class="card-body">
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
                  <form class="form-group" method="post" action="admin-panel.php" id="appointment-form" enctype="multipart/form-data">
                    <?php echo csrf_input(); ?>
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

                      <div class="col-md-4"><label>Reason for Visit</label></div>
                      <div class="col-md-8">
                        <textarea name="reason" class="form-control" id="reason" rows="3" placeholder="Briefly describe your symptoms or reason for booking..." required></textarea>
                      </div><br><br>

                      <div class="col-md-4"><label>Upload Image (Optional)</label></div>
                      <div class="col-md-8">
                        <input type="file" name="problem_image" id="problem_image" class="form-control" accept="image/*">
                      </div><br><br>

                      <div class="col-md-4"><label>Voice Message (Optional)</label></div>
                      <div class="col-md-8">
                        <button type="button" id="recordBtn" class="btn btn-secondary btn-sm" style="margin-bottom:10px;">🎤 Start Recording</button>
                        <button type="button" id="stopBtn" class="btn btn-danger btn-sm" style="display:none; margin-bottom:10px;">🛑 Stop Recording</button>
                        <button type="button" id="deleteBtn" class="btn btn-warning btn-sm" style="display:none; margin-bottom:10px; color:white;">🗑️ Delete</button>
                        <span id="recordingStatus" style="margin-left: 10px; font-weight: bold;"></span>
                        <br>
                        <audio id="audioPlayback" controls style="display:none; margin-bottom:10px; height: 30px;"></audio>
                        <p style="margin-bottom: 5px; font-size: 12px; color: #666;">Or upload an audio file:</p>
                        <input type="file" name="problem_audio" id="problem_audio" class="form-control" accept="audio/*">
                        
                        <script>
                          let mediaRecorder;
                          let audioChunks = [];
                          const recordBtn = document.getElementById("recordBtn");
                          const stopBtn = document.getElementById("stopBtn");
                          const deleteBtn = document.getElementById("deleteBtn");
                          const audioPlayback = document.getElementById("audioPlayback");
                          const recordingStatus = document.getElementById("recordingStatus");
                          const fileInput = document.getElementById("problem_audio");

                          recordBtn.addEventListener("click", async () => {
                            try {
                              const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                              mediaRecorder = new MediaRecorder(stream);
                              
                              mediaRecorder.ondataavailable = event => {
                                audioChunks.push(event.data);
                              };
                              
                              mediaRecorder.onstop = () => {
                                const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                                const audioUrl = URL.createObjectURL(audioBlob);
                                audioPlayback.src = audioUrl;
                                audioPlayback.style.display = "block";
                                
                                // Create a File object and assign it to the input[type=file]
                                const file = new File([audioBlob], "voice_message.webm", { type: 'audio/webm', lastModified: new Date().getTime() });
                                const container = new DataTransfer();
                                container.items.add(file);
                                fileInput.files = container.files;
                                
                                audioChunks = []; // Reset for next recording
                              };
                              
                              mediaRecorder.start();
                              recordBtn.style.display = "none";
                              stopBtn.style.display = "inline-block";
                              deleteBtn.style.display = "none";
                              recordingStatus.textContent = "Recording...";
                              recordingStatus.style.color = "red";
                            } catch (err) {
                              console.error(err);
                              alert("Microphone access denied or not supported by your browser!");
                            }
                          });

                          stopBtn.addEventListener("click", () => {
                            if(mediaRecorder && mediaRecorder.state !== "inactive") {
                              mediaRecorder.stop();
                              mediaRecorder.stream.getTracks().forEach(track => track.stop()); // Stop all tracks to release mic
                              recordBtn.style.display = "inline-block";
                              stopBtn.style.display = "none";
                              deleteBtn.style.display = "inline-block";
                              recordBtn.textContent = "🎤 Re-record";
                              recordingStatus.textContent = "Voice saved.";
                              recordingStatus.style.color = "green";
                            }
                          });

                          deleteBtn.addEventListener("click", () => {
                              audioPlayback.style.display = "none";
                              audioPlayback.src = "";
                              fileInput.value = "";
                              deleteBtn.style.display = "none";
                              recordBtn.textContent = "🎤 Start Recording";
                              recordingStatus.textContent = "Recording deleted.";
                              recordingStatus.style.color = "gray";
                          });
                        </script>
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

            <table class="table table-hover table-striped">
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
                          echo "<span class='badge badge-secondary'>Booked Previous</span>";
                        } else {
                          echo "<span class='badge badge-success'>Active</span>";
                        }
                      }
                      if (($row['userStatus'] == 0) && ($row['doctorStatus'] == 1)) {
                        echo "<span class='badge badge-danger'>Cancelled by You</span>";
                      }

                      if (($row['userStatus'] == 1) && ($row['doctorStatus'] == 0)) {
                        echo "<span class='badge badge-warning'>Cancelled by Doctor</span>";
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
                        <a href="modules/telemedicine/virtual-room.php?ID=<?php echo $row['ID'] ?>" title="Join Live Video Consultation">
                          <button class="btn btn-info"><i class="fa fa-video-camera"></i> Join Call</button>
                        </a>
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

            <table class="table table-hover table-striped">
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
                  <th scope="col">Receipt</th>
                  <th scope="col">Prescription Details</th>
                </tr>
              </thead>
              <tbody>
                <?php

                $con = mysqli_connect("localhost", "root", "", "myhmsdb");
                global $con;

                $query = "select doctor,ID,appdate,apptime,disease,allergy,prescription,ai_image_url,ai_advice from prestb where pid='$pid';";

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
                      <?php if(!empty($row['ai_image_url']) || !empty($row['ai_advice'])) { ?>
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
                                <?php if(!empty($row['ai_image_url'])) { ?>
                                  <img src="<?php echo $row['ai_image_url']; ?>" class="img-fluid mb-3" alt="AI Generated Graphic for <?php echo $row['disease']; ?>">
                                <?php } ?>
                                
                                <?php
                                  $disease_query = urlencode("Doctor explaining what is " . $row['disease'] . " symptoms health alert");
                                ?>
                                <div class="mb-3">
                                  <h6><i class="fa fa-user-md" style="color: #009688;"></i> Doctor's Health Alert & Explanation</h6>
                                  <p style="font-size: 14px; color: #555;">Understand your diagnosis, what symptoms to be alert for, and safety advice directly from medical professionals.</p>
                                  
                                  <?php if(!empty($row['ai_video_url'])) { ?>
                                      <div class="embed-responsive embed-responsive-16by9 mb-2">
                                          <iframe class="embed-responsive-item" src="<?php echo htmlspecialchars($row['ai_video_url']); ?>" allowfullscreen></iframe>
                                      </div>
                                  <?php } else { ?>
                                      <a href="https://www.youtube.com/results?search_query=<?php echo $disease_query; ?>" target="_blank" class="btn btn-outline-danger">
                                        <i class="fa fa-youtube-play"></i> Watch Doctor's Explanation on <?php echo htmlspecialchars($row['disease']); ?>
                                      </a>
                                  <?php } ?>
                                </div>

                                <h6 class="text-info mt-3"><i class="fa fa-stethoscope"></i> AI Hospital Virtual Assistant</h6>
                                
                                <div class="virtual-doctor-container mb-3" style="display: flex; align-items: center; background: #e0f2f1; padding: 10px; border-radius: 8px;">
                                  <div class="doctor-avatar" style="margin-right: 15px;">
                                    <i class="fa fa-user-circle fa-3x" id="avatar-icon-<?php echo $row['ID']; ?>" style="color: #009688;"></i>
                                  </div>
                                  <div class="doctor-controls">
                                      <button type="button" class="btn btn-sm btn-info" onclick='playVirtualDoctor(<?php echo htmlspecialchars(json_encode($row['ai_advice'] ?? ""), ENT_QUOTES, "UTF-8"); ?>, "avatar-icon-<?php echo $row['ID']; ?>")'o $row['ID']; ?>")'>
                                        <i class="fa fa-play-circle"></i> Play Concluding Diagnosis & Alerts
                                      </button>
                                      <button type="button" class="btn btn-sm btn-outline-danger" onclick="stopVirtualDoctor('avatar-icon-<?php echo $row['ID']; ?>')">
                                        <i class="fa fa-stop-circle"></i> Stop
                                      </button>
                                  </div>
                                </div>

                                <div class="alert alert-info" role="alert" style="font-size: 16px; border-left: 5px solid #009688;">
                                  <strong>AI Virtual Doctor says:</strong><br>
                                  <?php echo nl2br(htmlspecialchars($row['ai_advice'])); ?>
                                </div>
                                
                                <p class="mt-3 text-muted"><strong>Prescription Instructions:</strong><br><?php echo nl2br(htmlspecialchars($row['prescription'])); ?></p>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="stopVirtualDoctor('avatar-icon-<?php echo $row['ID']; ?>')">Close</button>
                              </div>
                            </div>
                          </div>
                        </div>
                      <?php } else { echo "Not available"; } ?>
                    </td>
                    <td>
                      <form method="get" action="admin-panel.php">
                        <input type="hidden" name="ID" value="<?php echo $row['ID'] ?>" />
                        <button type="submit" name="generate_bill" class="btn btn-success">Download Receipt</button>
                      </form>
                    </td>
                    <td>
                        <a href="download-prescription.php?ID=<?php echo $row['ID'] ?>" class="btn btn-info" target="_blank">Download Prescription (PDF)</a>
                    </td>
                  </tr>
                <?php }
                ?>
              </tbody>
            </table>
            <br>
          </div>

          <div class="tab-pane fade" id="list-ehr" role="tabpanel" aria-labelledby="list-ehr-list">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th scope="col">Date</th>
                  <th scope="col">Time</th>
                  <th scope="col">Doctor</th>
                  <th scope="col">Diagnosis/Disease</th>
                  <th scope="col">Records</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $ehr_query = "SELECT a.appdate, a.apptime, a.doctor, IFNULL(p.disease, 'N/A') as disease, p.ID as pres_id FROM appointmenttb a LEFT JOIN prestb p ON a.ID = p.ID WHERE a.pid='$pid' ORDER BY a.appdate DESC, a.apptime DESC";
                $ehr_result = mysqli_query($con, $ehr_query);
                if (!$ehr_result) echo mysqli_error($con);
                while ($ehr_row = mysqli_fetch_array($ehr_result)) {
                ?>
                  <tr>
                    <td><?php echo $ehr_row['appdate']; ?></td>
                    <td><?php echo $ehr_row['apptime']; ?></td>
                    <td>Dr. <?php echo $ehr_row['doctor']; ?></td>
                    <td><?php echo $ehr_row['disease']; ?></td>
                    <td>
                      <?php if($ehr_row['pres_id']) { ?>
                        <a href="download-prescription.php?ID=<?php echo $ehr_row['pres_id']; ?>" class="btn btn-sm btn-info" target="_blank">View Prescription File</a>
                      <?php } else { echo '<span class="badge badge-warning">No records</span>'; } ?>
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>


          <div class="tab-pane fade" id="list-payments" role="tabpanel" aria-labelledby="list-payment-list">
            <table class="table table-hover">
                <thead>
                  <tr>
                    <th scope="col">Doctor Name</th>
                    <th scope="col">Consultancy Fees</th>
                    <th scope="col">Appointment Date</th>
                    <th scope="col">Payment Mode</th>
                    <th scope="col">Payment Status</th>
                    <th scope="col">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                    $pid = $_SESSION['pid'];
                    $query = "select ID, doctor, docFees, appdate, apptime, payment_status, payment_mode from appointmenttb where pid='$pid' and (userStatus='1' and doctorStatus='1')";
                    $result = mysqli_query($con,$query);
                    while ($row = mysqli_fetch_array($result)){
                  ?>
                      <tr>
                        <td><?php echo $row['doctor'];?></td>
                        <td><?php echo $row['docFees'];?></td>
                        <td><?php echo $row['appdate'];?> <?php echo $row['apptime'];?></td>
                        <td><?php echo $row['payment_mode'];?></td>
                        <td><?php echo $row['payment_status'];?></td>
                        <td>
                          <?php if($row['payment_status'] == 'Pending') { ?>
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#payModal<?php echo $row['ID']; ?>">
                              Pay Bill
                            </button>
                            
                            <!-- Payment Modal -->
                            <div class="modal fade" id="payModal<?php echo $row['ID']; ?>" tabindex="-1" role="dialog" aria-labelledby="payModalLabel<?php echo $row['ID']; ?>" aria-hidden="true">
                              <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                  <div class="modal-header">
                                    <h5 class="modal-title" id="payModalLabel<?php echo $row['ID']; ?>">Pay Bill - Rs. <?php echo $row['docFees']; ?></h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                      <span aria-hidden="true">&times;</span>
                                    </button>
                                  </div>
                                  <form method="post" action="admin-panel.php">
                                    <?php echo csrf_input(); ?>
                                    <div class="modal-body">
                                      <input type="hidden" name="appointment_id" value="<?php echo $row['ID']; ?>">
                                      <div class="form-group">
                                        <label for="payment_mode_<?php echo $row['ID']; ?>">Select Payment Mode:</label>
                                        <select class="form-control payment_mode_select" id="payment_mode_<?php echo $row['ID']; ?>" name="payment_mode" required onchange="toggleGPay(<?php echo $row['ID']; ?>)">
                                          <option value="">--Select--</option>
                                          <option value="In Hospital">Pay In Hospital</option>
                                          <option value="GPay Online">Pay Online (GPay)</option>
                                        </select>
                                      </div>
                                      <div class="form-group gpay-section" id="gpay_section_<?php echo $row['ID']; ?>" style="display:none;">
                                        <p class="text-center">Scan the QR code to pay via GPay</p>
                                        <center><img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=upi://pay?pa=billing@hospital&pn=HospitalBilling&am=<?php echo $row['docFees']; ?>&cu=INR" alt="UPI QR Code" /></center>
                                        <br>
                                        <label for="transaction_id_<?php echo $row['ID']; ?>">Transaction ID / UTR:</label>
                                        <input type="text" class="form-control" id="transaction_id_<?php echo $row['ID']; ?>" name="transaction_id" placeholder="Enter transaction ID">
                                      </div>
                                    </div>
                                    <div class="modal-footer">
                                      <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                      <button type="submit" name="process_payment" class="btn btn-primary">Submit Payment</button>
                                    </div>
                                  </form>
                                </div>
                              </div>
                            </div>
                          <?php } else { ?>
                            <span class="badge badge-success">Paid</span>
                            <a href="admin-panel.php?generate_bill=1&ID=<?php echo $row['ID']; ?>" target="_blank" class="btn btn-sm btn-info mt-1">Download Receipt</a>
                          <?php } ?>
                        </td>
                      </tr>
                  <?php } ?>
                </tbody>
            </table>
            <script>
              function toggleGPay(id) {
                var val = document.getElementById('payment_mode_' + id).value;
                var gpaySection = document.getElementById('gpay_section_' + id);
                var transInput = document.getElementById('transaction_id_' + id);
                if (val === 'GPay Online') {
                  gpaySection.style.display = 'block';
                  transInput.setAttribute('required', 'required');
                } else {
                  gpaySection.style.display = 'none';
                  transInput.removeAttribute('required');
                }
              }
            </script>
          </div>

          <div class="tab-pane fade" id="list-messages" role="tabpanel" aria-labelledby="list-messages-list">...</div>
          <div class="tab-pane fade" id="list-settings" role="tabpanel" aria-labelledby="list-settings-list">
            <form class="form-group" method="post" action="func.php">
              <?php echo csrf_input(); ?>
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
        emailjs.init("hfkSMCc2xj1xMT7l2");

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
        
        // Handle tab switching on load if hash # is in URL
        var hash = window.location.hash;
        if (hash) {
            $('a[href="' + hash + '"]').tab('show');
        }
        // Update hash when tab clicked
        $('a[data-toggle="list"]').on('shown.bs.tab', function (e) {
            window.location.hash = e.target.hash;
        });

        // Speech Synthesis for AI Health Guide (Virtual Doctor)
        let activeAvatarId = null;

        window.playVirtualDoctor = function(text, avatarId) {
            if ('speechSynthesis' in window) {
                // Stop any existing
                window.stopVirtualDoctor(activeAvatarId);
                
                activeAvatarId = avatarId;
                const avatarIcon = document.getElementById(avatarId);
                if (avatarIcon) {
                    avatarIcon.classList.add("fa-spin"); // Make avatar move/spin slightly to show talking
                    avatarIcon.style.color = "#ff9800"; // Alert color while talking
                }

                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'en-US';
                utterance.rate = 0.95; // Slightly slower, calm doctor voice
                utterance.pitch = 1.0;
                
                utterance.onend = function() {
                    window.stopVirtualDoctor(avatarId);
                };

                window.speechSynthesis.speak(utterance);
            } else {
                alert("Sorry, your browser doesn't support text to speech. Please use Chrome, Edge, or Safari.");
            }
        };

        window.stopVirtualDoctor = function(avatarId) {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
            if (avatarId) {
                const avatarIcon = document.getElementById(avatarId);
                if (avatarIcon) {
                    avatarIcon.classList.remove("fa-spin");
                    avatarIcon.style.color = "#009688"; // Reset color
                }
            }
            activeAvatarId = null;
        };
        
        // Stop audio when any AI completely modal is closed
        $('.modal').on('hidden.bs.modal', function () {
            window.stopVirtualDoctor(activeAvatarId);
        });
    });
  </script>

</body>

</html>
