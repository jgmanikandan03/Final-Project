<?php
include('../../func1.php');

if(!isset($_SESSION['dname'])){
    header("Location: ../../index.php");
    exit();
}

$doctor = $_SESSION['dname'];
$pid = isset($_GET['pid']) ? $_GET['pid'] : '';
$ID = isset($_GET['ID']) ? $_GET['ID'] : '';
$appdate = isset($_GET['appdate']) ? $_GET['appdate'] : '';
$apptime = isset($_GET['apptime']) ? $_GET['apptime'] : '';
$fname = isset($_GET['fname']) ? $_GET['fname'] : '';
$lname = isset($_GET['lname']) ? $_GET['lname'] : '';

// Create a unique meeting room ID based on appointment ID
$meeting_room = "BossHealth_Consultation_" . $ID . "_" . $pid;

// Handle form submission via AJAX or standard post
if (isset($_POST['prescribe']) && isset($_POST['pid'])) {
    $p_appdate = $_POST['appdate'];
    $p_apptime = $_POST['apptime'];
    $disease = mysqli_real_escape_string($con, $_POST['disease']);
    $allergy = mysqli_real_escape_string($con, $_POST['allergy']);
    $p_fname = $_POST['fname'];
    $p_lname = $_POST['lname'];
    $p_pid = $_POST['pid'];
    $p_ID = $_POST['ID'];
    $prescription = mysqli_real_escape_string($con, $_POST['prescription']);
    
    // Non-AI query to match user request of omitting AI currently.
    $query = mysqli_query($con, "INSERT INTO prestb (doctor, pid, ID, fname, lname, appdate, apptime, disease, allergy, prescription) VALUES ('$doctor', '$p_pid', '$p_ID', '$p_fname', '$p_lname', '$p_appdate', '$p_apptime', '$disease', '$allergy', '$prescription')");
    
    if ($query) {
        echo "<script>alert('Prescription Saved Successfully!'); window.location.href='../../doctor-panel.php';</script>";
    } else {
        echo "<script>alert('Error saving prescription. Please try again!');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Live Consultation - Boss Hospital</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../vendor/fontawesome/css/font-awesome.min.css">
    <!-- Jitsi Meet External API -->
    <script src='https://meet.jit.si/external_api.js'></script>
    <style>
        body { background-color: #f4f6f9; font-family: 'IBM Plex Sans', sans-serif; overflow-x: hidden; }
        .split-left { height: 100vh; padding: 0; background: #000; }
        .split-right { height: 100vh; overflow-y: auto; padding: 20px; background: #fff; border-left: 1px solid #ddd; }
        #jitsi-container { width: 100%; height: 100%; }
        .navbar-custom { background: linear-gradient(to right, #009688, #00d4bd); color: white; padding: 10px 20px;}
        .form-control { border-radius: 0.5rem; }
        .btn-custom { background-color: #009688; color: #fff; border-radius: 0.5rem; }
        .btn-custom:hover { background-color: #00796b; color: #fff; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- LEFT: Video Call -->
        <div class="col-md-7 split-left relative">
            <div class="navbar-custom d-flex justify-content-between align-items-center absolute-top w-100" style="position: absolute; top:0; left:0; z-index: 10;">
                <h5 class="mb-0"><i class="fa fa-video-camera"></i> Live Connect</h5>
                <a href="../../doctor-panel.php" class="btn btn-sm btn-danger"><i class="fa fa-phone"></i> End Call</a>
            </div>
            <div id="jitsi-container"></div>
        </div>

        <!-- RIGHT: EMR & Prescription -->
        <div class="col-md-5 split-right pt-5">
            <h4 class="text-center text-secondary mb-4">Patient EMR & Prescription pad</h4>
            <div class="card mb-4 shadow-sm border-0">
                <div class="card-body text-center">
                    <img src="../../images/user.png" alt="Patient" class="img-fluid rounded-circle mb-2" style="width: 80px; height:80px; background:#ddd;">
                    <h5><?php echo htmlspecialchars($fname . " " . $lname); ?></h5>
                    <p class="text-muted mb-0">Patient ID: <?php echo htmlspecialchars($pid); ?> | Appt ID: <?php echo htmlspecialchars($ID); ?></p>
                </div>
            </div>

            <form method="post" action="doctor-live.php">
                <input type="hidden" name="pid" value="<?php echo $pid; ?>">
                <input type="hidden" name="ID" value="<?php echo $ID; ?>">
                <input type="hidden" name="fname" value="<?php echo $fname; ?>">
                <input type="hidden" name="lname" value="<?php echo $lname; ?>">
                <input type="hidden" name="appdate" value="<?php echo $appdate; ?>">
                <input type="hidden" name="apptime" value="<?php echo $apptime; ?>">

                <div class="form-group">
                    <label class="font-weight-bold">Symptoms / Disease Diagnosis:</label>
                    <textarea class="form-control bg-light" name="disease" rows="3" required placeholder="Enter diagnosed disease or symptoms..."></textarea>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">Known Allergies:</label>
                    <textarea class="form-control bg-light" name="allergy" rows="2" required placeholder="N/A if none..."></textarea>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">Prescribe Medicines:</label>
                    <textarea class="form-control bg-light" name="prescription" rows="6" required placeholder="Rx..."></textarea>
                </div>

                <button type="submit" name="prescribe" class="btn btn-custom btn-block btn-lg mt-3"><i class="fa fa-save"></i> Save Prescription & Complete</button>
            </form>
        </div>
    </div>
</div>

<script>
    // Initialize Jitsi Meet Video Call
    const domain = 'meet.jit.si';
    const options = {
        roomName: '<?php echo $meeting_room; ?>',
        width: '100%',
        height: '100%',
        parentNode: document.querySelector('#jitsi-container'),
        userInfo: {
            displayName: 'Dr. <?php echo htmlspecialchars($doctor); ?>'
        },
        configOverwrite: { startWithAudioMuted: false, startWithVideoMuted: false },
        interfaceConfigOverwrite: { filmStripOnly: false }
    };
    const api = new JitsiMeetExternalAPI(domain, options);
</script>
</body>
</html>