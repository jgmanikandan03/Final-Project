<?php
session_start();
include('include/security.php');
require_role('doctor');
$con = mysqli_connect("localhost", "root", "", "myhmsdb");
if (isset($_POST['search_submit'])) {
  verify_csrf_or_die();
  $contact = clean_text($_POST['contact'] ?? '', 20);
  $docname = clean_text($_SESSION['dname'] ?? '', 80);
  $stmt = mysqli_prepare($con, "select fname,lname,email,contact,appdate,apptime from appointmenttb where contact=? and doctor=?");
  mysqli_stmt_bind_param($stmt, 'ss', $contact, $docname);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  echo '<!DOCTYPE html>
<html lang="en">
  <head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/css/bootstrap.min.css" integrity="sha384-/Y6pD6FV/Vv2HJnA6t+vslU6fwYXjCFtcEpHbNJ0lyAFsXTsjBbfaDjzALeQsN6M" crossorigin="anonymous">
  </head>
  <body style="background-color:#009688;color:white;text-align:center;padding-top:50px;">
  <div class="container" style="text-align:left;">
  <center><h3>Search Results</h3></center><br>
  <table class="table table-hover">
  <thead>
    <tr>
      <th>First Name</th>
      <th>Last Name</th>
      <th>Email</th>
      <th>Contact</th>
      <th>Appointment Date</th>
      <th>Appointment Time</th>
    </tr>
  </thead>
  <tbody>
  ';
  $found = false;
  while ($row = mysqli_fetch_array($result)) {
    $found = true;
    $fname = $row['fname'];
    $lname = $row['lname'];
    $email = $row['email'];
    $contact = $row['contact'];
    $appdate = $row['appdate'];
    $apptime = $row['apptime'];
    echo '<tr>
      <td>' . $fname . '</td>
      <td>' . $lname . '</td>
      <td>' . $email . '</td>
      <td>' . $contact . '</td>
      <td>' . $appdate . '</td>
      <td>' . $apptime . '</td>
    </tr>';
  }
  if (!$found) {
    echo '<tr><td colspan="6">No matching appointments found.</td></tr>';
  }
  echo '</tbody></table></div> 
<div><a href="doctor-panel.php" class="btn btn-light">Go Back</a></div>
<!-- Optional JavaScript -->
    <!-- jQuery first, then Popper.js, then Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.11.0/umd/popper.min.js" integrity="sha384-b/U6ypiBEHpOf/4+1nzFpr53nxSS+GLCkfwBdFNTxtclqqenISfwAzpKaMNFNmj4" crossorigin="anonymous"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/js/bootstrap.min.js" integrity="sha384-h0AbiXch4ZDo7tp9hKZ4TsHbi047NrKGLO3SEJAg45jXxnGIfYzk4Si90RDIqNm1" crossorigin="anonymous"></script>
  </body>
</html>';
}
