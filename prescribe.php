<!DOCTYPE html>
<?php
include('func1.php');
$pid = '';
$ID = '';
$appdate = '';
$apptime = '';
$fname = '';
$lname = '';
$doctor = $_SESSION['dname'];
if (isset($_GET['pid']) && isset($_GET['ID']) && ($_GET['appdate']) && isset($_GET['apptime']) && isset($_GET['fname']) && isset($_GET['lname'])) {
  $pid = $_GET['pid'];
  $ID = $_GET['ID'];
  $fname = $_GET['fname'];
  $lname = $_GET['lname'];
  $appdate = $_GET['appdate'];
  $apptime = $_GET['apptime'];
}

include('ai_media.php');

if (isset($_POST['prescribe']) && isset($_POST['pid']) && isset($_POST['ID']) && isset($_POST['appdate']) && isset($_POST['apptime']) && isset($_POST['lname']) && isset($_POST['fname'])) {
  $appdate = $_POST['appdate'];
  $apptime = $_POST['apptime'];
  $disease = $_POST['disease'];
  $allergy = $_POST['allergy'];
  $fname = $_POST['fname'];
  $lname = $_POST['lname'];
  $pid = $_POST['pid'];
  $ID = $_POST['ID'];
  $prescription = $_POST['prescription'];
  
  // Call AI media generation
  $ai_image = null;
  $ai_advice = null;
  
  if (function_exists('generate_ai_health_media')) {
      $ai_media = generate_ai_health_media($disease, $prescription);
      $ai_image = $ai_media['image_url'] ?? null;
      $ai_advice = $ai_media['advice'] ?? null;
  }

  // Ensure columns exist just in case they haven't been created yet
  mysqli_query($con, "ALTER TABLE prestb ADD COLUMN ai_image_url VARCHAR(500) NULL DEFAULT NULL");
  mysqli_query($con, "ALTER TABLE prestb ADD COLUMN ai_advice TEXT NULL DEFAULT NULL");

  $stmt = mysqli_prepare($con, "insert into prestb(doctor,pid,ID,fname,lname,appdate,apptime,disease,allergy,prescription,ai_image_url,ai_advice) values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
  
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ssssssssssss", $doctor, $pid, $ID, $fname, $lname, $appdate, $apptime, $disease, $allergy, $prescription, $ai_image, $ai_advice);
    $query = mysqli_stmt_execute($stmt);
    
    if ($query) {
      echo "<script>alert('Prescribed successfully! AI Guides have been generated.'); window.location.href = 'doctor-panel.php#list-pres';</script>";
    } else {
      echo "<script>alert('Unable to process your request. Error: " . htmlspecialchars(mysqli_error($con)) . "');</script>";
    }
  } else {
      echo "<script>alert('Failed to prepare statement!');</script>";
  }
}

?>

<html lang="en">

<head>


  <!-- Required meta tags -->
  <meta charset="utf-8">
  <link rel="shortcut icon" type="image/x-icon" href="images/logo.png" />
  <meta name="viewport" content="width=device-width, -scale=1, shrink-to-fit=no">
  <link rel="stylesheet" type="text/css" href="font-awesome-4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="style.css">
  <!-- Bootstrap CSS -->

  <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">

  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/css/bootstrap.min.css" integrity="sha384-/Y6pD6FV/Vv2HJnA6t+vslU6fwYXjCFtcEpHbNJ0lyAFsXTsjBbfaDjzALeQsN6M" crossorigin="anonymous">

  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">

  <link href="https://fonts.googleapis.com/css?family=IBM+Plex+Sans&display=swap" rel="stylesheet">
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
    </style>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav mr-auto">
        <li class="nav-item">
          <a class="nav-link" href="logout1.php"><i class="fa fa-sign-out" aria-hidden="true"></i>Logout</a>

        </li>
        <li class="nav-item">
          <a class="nav-link" href="doctor-panel.php"><i class="fa fa-sign-out" aria-hidden="true"></i>Back</a>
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
    <h3 style="margin-left: 40%;  padding-bottom: 20px; font-family: 'IBM Plex Sans', sans-serif;"> Welcome &nbsp<?php echo $doctor ?>
    </h3>

    <div class="tab-pane" id="list-pres" role="tabpanel" aria-labelledby="list-pres-list">
      <form class="form-group" name="prescribeform" method="post" action="prescribe.php">

        <div class="row">
          <div class="col-md-4"><label>Disease:</label></div>
          <div class="col-md-8">
            <!-- <input type="text" class="form-control" name="disease" required> -->
            <textarea id="disease" cols="86" rows="5" name="disease" required></textarea>
          </div><br><br><br>

          <div class="col-md-4"><label>Allergies:</label></div>
          <div class="col-md-8">
            <!-- <input type="text"  class="form-control" name="allergy" required> -->
            <textarea id="allergy" cols="86" rows="5" name="allergy" required></textarea>
          </div><br><br><br>
          <div class="col-md-4"><label>Prescription (Tablets / Medicine):</label></div>
          <div class="col-md-8">
            <div class="card p-3 mb-3 border border-info" style="background-color: #f8f9fa;">
              <div class="row">
                <div class="col-md-4">
                  <input type="text" id="med_name" list="medicine_names" class="form-control mb-2" placeholder="Search/Select Medicine..." autocomplete="off">
                  <datalist id="medicine_names">
                    <option value="Paracetamol (500mg)"></option>
                    <option value="Amoxicillin (500mg)"></option>
                    <option value="Azithromycin (500mg)"></option>
                    <option value="Ibuprofen (400mg)"></option>
                    <option value="Cetirizine (10mg)"></option>
                    <option value="Omeprazole (20mg)"></option>
                    <option value="Pantoprazole (40mg)"></option>
                    <option value="Domperidone (10mg)"></option>
                    <option value="Amlodipine (5mg)"></option>
                    <option value="Losartan (50mg)"></option>
                    <option value="Atorvastatin (20mg)"></option>
                    <option value="Metformin (500mg)"></option>
                    <option value="Glimepiride (1mg)"></option>
                    <option value="Diclofenac (50mg)"></option>
                    <option value="Ciprofloxacin (500mg)"></option>
                    <option value="Levofloxacin (500mg)"></option>
                    <option value="Ondansetron (4mg)"></option>
                    <option value="Ranitidine (150mg)"></option>
                    <option value="Montelukast (10mg)"></option>
                    <option value="Loratadine (10mg)"></option>
                    <option value="Vitamin C (500mg)"></option>
                    <option value="Vitamin D3 (60000 IU)"></option>
                    <option value="B-Complex (Capsule)"></option>
                    <option value="Cough Syrup (100ml)"></option>
                  </datalist>
                </div>
                <div class="col-md-3">
                  <select id="med_dosage" class="form-control mb-2">
                    <option value="">Select Dosage...</option>
                    <option value="1-0-1 (Morning, Night)">1-0-1 (Morning, Night)</option>
                    <option value="1-1-1 (3 times a day)">1-1-1 (3 times a day)</option>
                    <option value="1-0-0 (Morning only)">1-0-0 (Morning only)</option>
                    <option value="0-0-1 (Night only)">0-0-1 (Night only)</option>
                  </select>
                </div>
                <div class="col-md-3">
                  <input type="text" id="med_duration" class="form-control mb-2" placeholder="Duration (e.g. 5 Days)">
                </div>
                <div class="col-md-2">
                  <button type="button" class="btn btn-primary btn-block" onclick="addMedicine()">Add</button>
                </div>
              </div>
              <hr>
              <h5 class="text-info">Added Medicines List:</h5>
              <ul id="medicine_list" class="list-group mb-2"></ul>
            </div>
            <!-- Hidden backend textarea that receives formatted list on submit -->
            <textarea id="prescription" style="display:none;" name="prescription"></textarea>
          </div><br><br><br>
          <input type="hidden" name="fname" value="<?php echo htmlspecialchars($fname); ?>" />
          <input type="hidden" name="lname" value="<?php echo htmlspecialchars($lname); ?>" />
          <input type="hidden" name="appdate" value="<?php echo htmlspecialchars($appdate); ?>" />
          <input type="hidden" name="apptime" value="<?php echo htmlspecialchars($apptime); ?>" />
          <input type="hidden" name="pid" value="<?php echo htmlspecialchars($pid); ?>" />
          <input type="hidden" name="ID" value="<?php echo htmlspecialchars($ID); ?>" />
          <br><br><br><br>
          <input type="submit" name="prescribe" value="Prescribe (Apply)" class="btn btn-primary" style="margin-left: 40pc;" onclick="return compilePrescription()">

      </form>
      <br>

    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
  <script>
    let medicines = [];

    function addMedicine() {
      const name = document.getElementById('med_name').value.trim();
      const dosage = document.getElementById('med_dosage').value;
      const duration = document.getElementById('med_duration').value.trim();

      if (!name) {
        alert("Please enter a Tablet or Medicine name.");
        return;
      }
      
      const medEntry = name + (dosage ? " | Dosage: " + dosage : "") + (duration ? " | Duration: " + duration : "");
      medicines.push(medEntry);
      
      updateMedicineList();
      
      // Reset
      document.getElementById('med_name').value = '';
      document.getElementById('med_dosage').value = '';
      document.getElementById('med_duration').value = '';
    }

    function removeMedicine(index) {
      medicines.splice(index, 1);
      updateMedicineList();
    }

    function updateMedicineList() {
      const listEl = document.getElementById('medicine_list');
      listEl.innerHTML = '';
      
      medicines.forEach((med, index) => {
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-center list-group-item-action list-group-item-info';
        li.innerHTML = med + '<button type="button" class="btn btn-sm btn-danger" onclick="removeMedicine(' + index + ')">Remove</button>';
        listEl.appendChild(li);
      });
    }

    function compilePrescription() {
      if (medicines.length === 0) {
        alert("Please add at least one medicine/tablet before applying the prescription.");
        return false;
      }
      // Formatting the list so it is readable on the Patient's panel and Dashboard Bill
      const prescribedText = medicines.map((med, idx) => "- " + med).join('\n');
      document.getElementById('prescription').value = prescribedText;
      return true;
    }
  </script>