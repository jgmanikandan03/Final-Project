<?php
include('../../func.php'); // Assuming func.php is for patient session
$patient_fname = isset($_SESSION['fname']) ? $_SESSION['fname'] : 'Patient';
$patient_lname = isset($_SESSION['lname']) ? $_SESSION['lname'] : '';

if(!isset($_SESSION['pid'])){
    header("Location: ../../index.php");
    exit();
}

$pid = $_SESSION['pid'];
$ID = isset($_GET['ID']) ? $_GET['ID'] : '';

if(empty($ID)) {
    die("Invalid Appointment ID. Please return to your dashboard.");
}

// Generate the exact same meeting room ID
$meeting_room = "BossHealth_Consultation_" . $ID . "_" . $pid;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Virtual Waiting Room - Boss Hospital</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../vendor/fontawesome/css/font-awesome.min.css">
    <!-- Jitsi Meet External API -->
    <script src='https://meet.jit.si/external_api.js'></script>
    <style>
        body, html { height: 100%; margin: 0; background: #0f172a; color: white; font-family: 'IBM Plex Sans', sans-serif;}
        .header { background: #1e293b; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #009688;}
        #jitsi-container { width: 100%; height: calc(100vh - 65px); }
        .btn-end { background-color: #ef4444; color: white; border: none; padding: 8px 20px; border-radius: 5px; text-decoration: none;}
        .btn-end:hover { background-color: #dc2626; color: white; text-decoration: none;}
        .title { font-size: 1.2rem; font-weight: 500; }
    </style>
</head>
<body>

<div class="header">
    <div class="title"><i class="fa fa-stethoscope text-info"></i> Boss Virtual Clinic</div>
    <div>
        <span class="mr-4 text-light"><i class="fa fa-user-circle"></i> <?php echo htmlspecialchars($patient_fname . " " . $patient_lname); ?></span>
        <a href="../../admin-panel.php" class="btn-end"><i class="fa fa-sign-out"></i> Leave Room</a>
    </div>
</div>

<div id="jitsi-container"></div>

<script>
    const domain = 'meet.jit.si';
    const options = {
        roomName: '<?php echo $meeting_room; ?>',
        width: '100%',
        height: '100%',
        parentNode: document.querySelector('#jitsi-container'),
        userInfo: {
            displayName: '<?php echo htmlspecialchars($patient_fname . " " . $patient_lname); ?>'
        }
    };
    const api = new JitsiMeetExternalAPI(domain, options);
    
    // Event listener to redirect patient when call ends
    api.addEventListener('videoConferenceLeft', () => {
        window.location.href = '../../admin-panel.php';
    });
</script>

</body>
</html>