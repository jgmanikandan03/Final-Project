<?php include_once('include/security.php'); ?>
﻿<html>



<head>

    <title>BOSS</title>

    <link rel="icon" href="images/logo.png" type="image/x-icon">

    <link rel="shortcut icon" type="image/x-icon" href="image/logo.png" />

    <link rel="stylesheet" type="text/css" href="style1.css">

    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700&display=swap" rel="stylesheet">

    <!-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css" integrity="sha384-HSMxcRTRxnN+Bdg0JdbxYKrThecOKuH5zCYotlSAcp1+c8xmyTe9GYg1l9a69psu" crossorigin="anonymous"> -->



    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">



    <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">

    <link href="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">



    <style>

        .form-control {

            border-radius: 0.75rem;

        }

    </style>



    <script>

        var check = function() {

            if (document.getElementById('password').value ==

                document.getElementById('cpassword').value) {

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



        function checklen() {

            var pass1 = document.getElementById("password");

            if (pass1.value.length < 6) {

                alert("Password must be at least 6 characters long. Try again!");

                return false;

            }

        }

    </script>




    <!-- Boss AI Framework Features -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        :root {
            --primary: #009688;     /* Hospital Theme Teal */
            --secondary: #00d4bd;   /* Hospital Theme Light Teal */
            --dark: #121921;
        }
        .hero-bg {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            z-index: -2; overflow: hidden; background: var(--dark);
        }
        .hero-bg video {
            position: absolute; top: 50%; left: 50%;
            min-width: 100%; min-height: 100%; transform: translate(-50%, -50%);
            opacity: 0.15; object-fit: cover; filter: hue-rotate(160deg) saturate(2); 
        }
        .hero-overlay {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(135deg, rgba(18,25,33,0.9) 0%, rgba(0,150,136,0.3) 100%);
            z-index: -1;
        }
        .shape {
            position: absolute; background: linear-gradient(45deg, var(--primary), transparent);
            border-radius: 50%; filter: blur(40px);
            animation: float 15s infinite alternate; opacity: 0.3;
        }
        @keyframes float {
            0% { transform: translateY(0) scale(1) rotate(0deg); }
            50% { transform: translateY(-100px) scale(1.2) rotate(180deg); }
            100% { transform: translateY(0) scale(1) rotate(360deg); }
        }
        .features { padding: 80px 0; position: relative; z-index: 5; background: #ffffff; border-top: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 2rem; border-top: 2px solid var(--primary); }
        .section-title { text-align: center; color: var(--primary); margin-bottom: 40px; font-family:'Poppins',sans-serif; text-transform: uppercase; font-size: 2.2rem; }
        .feature-card { background: #ffffff; box-shadow: 0 5px 15px rgba(0,0,0,0.08); border: 1px solid rgba(0,150,136,0.2); border-radius: 20px; padding: 40px 20px; text-align: center; transform-style: preserve-3d; transition: border-color 0.3s; color: #333333;}
        .feature-card:hover { border-color: var(--primary); }
        .feature-icon { font-size: 50px; color: var(--primary); margin-bottom: 20px; transform: translateZ(50px); display: inline-block; }
        .feature-card h4 { transform: translateZ(30px); font-weight: 600; color: #333333;}
        .stats { background: linear-gradient(45deg, var(--primary), var(--dark)); padding: 60px 0; color: white; text-align: center; z-index: 5; position: relative;}
        .stat-number { font-size: 3.5rem; font-weight: 800; font-family:'Poppins',sans-serif; }
        .stat-text { font-size: 1.1rem; color: var(--primary); text-transform: uppercase; font-weight: 600; }
        .doctors { padding: 80px 0; background: rgba(15,21,28,0.95); z-index: 5; position: relative; }
        .doc-card { background: #1f2937; border-radius: 15px; overflow: hidden; text-align: center; color:white; }
        .doc-img { width: 100%; height: 250px; object-fit: cover; border-bottom: 3px solid var(--primary); }
        .doc-info { padding: 15px; }
        .doc-info h4 { margin-bottom: 5px; }
    </style>
</head>




<!------ Include the above in your HEAD tag ---------->



<body>
    
        <div class="shape" style="width: 300px; height: 300px; top: 10%; left: 10%;"></div>
        <div class="shape" style="width: 400px; height: 400px; bottom: 10%; right: 5%; animation-delay: -5s;"></div>
    </div>


    <nav class="navbar navbar-expand-lg navbar-dark fixed-top" id="mainNav">

        <div class="container">



            <a class="navbar-brand js-scroll-trigger" href="#" style="margin-top: 10px;margin-left:-65px;font-family: 'Inter', sans-serif;">

                <h4><i class="fa fa-user-plus" aria-hidden="true"></i>&nbsp BOSS HOSPITAL</h4>

            </a>

            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation">

                <span class="navbar-toggler-icon"></span>

            </button>

            <div class="collapse navbar-collapse" id="navbarResponsive">

                <ul class="navbar-nav ml-auto">

                    <li class="nav-item" style="margin-right: 40px;">

                        <a class="nav-link js-scroll-trigger" href="index.php" style="color: white;font-family: 'Inter', sans-serif;">

                            <h6>HOME</h6>

                        </a>

                    </li>



                    <li class="nav-item" style="margin-right: 40px;">

                        <a class="nav-link js-scroll-trigger" href="services.html" style="color: white;font-family: 'Inter', sans-serif;">

                            <h6>ABOUT US</h6>

                        </a>

                    </li>



                    <li class="nav-item">

                        <a class="nav-link js-scroll-trigger" href="contact.html" style="color: white;font-family: 'Inter', sans-serif;">

                            <h6>CONTACT</h6>

                        </a>

                    </li>

                </ul>

            </div>

        </div>

    </nav>







    <div class="container-fluid" style="margin-top: 80px; text-align: center; color: white;">

        <h1 class="display-4" style="font-weight: 700;">Welcome to BOSS HOSPITAL</h1>

        <p class="lead">Providing World-Class Healthcare for You and Your Family</p>

    </div>



    <div class="container register" style="font-family: 'Inter', sans-serif;">

        <div class="row">

            <div class="col-md-3 register-left" style="margin-top: 10%;right: 5%">

                <img src="images/logo.png" alt="" style="width: 100px; margin-bottom: 20px;" />

                <h3>Welcome</h3>

                <p>You can manage your appointments and health records here.</p>

            </div>

            <div class="col-md-9 register-right" style="margin-top: 40px;left: 80px;">

                <ul class="nav nav-tabs nav-justified" id="myTab" role="tablist" style="width: 40%;">

                    <li class="nav-item">

                        <a class="nav-link active" id="home-tab" data-toggle="tab" href="#home" role="tab" aria-controls="home" aria-selected="true">Patient</a>

                    </li>

                    <li class="nav-item">

                        <a class="nav-link" id="profile-tab" data-toggle="tab" href="#profile" role="tab" aria-controls="profile" aria-selected="false">Doctor</a>

                    </li>

                    <li class="nav-item">

                        <a class="nav-link" id="admin-tab" data-toggle="tab" href="#admin" role="tab" aria-controls="admin" aria-selected="false">Receptionist</a>

                    </li>

                </ul>

                <div class="tab-content" id="myTabContent">

                    <div class="tab-pane fade show active" id="home" role="tabpanel" aria-labelledby="home-tab">

                        <h3 class="register-heading">Register as Patient</h3>

                        <form method="post" action="func2.php">
                            <?php echo csrf_input(); ?>

                            <div class="row register-form">



                                <div class="col-md-6">

                                    <div class="form-group">

                                        <input type="text" class="form-control" placeholder="First Name *" name="fname" onkeydown="return alphaOnly(event);" required />

                                    </div>

                                    <div class="form-group">

                                        <input type="email" class="form-control" placeholder="Your Email *" name="email" />

                                    </div>

                                    <div class="form-group">

                                        <input type="password" class="form-control" placeholder="Password *" id="password" name="password" onkeyup='check();' required />

                                    </div>



                                    <div class="form-group">

                                        <div class="maxl">

                                            <label class="radio inline">

                                                <input type="radio" name="gender" value="Male" checked>

                                                <span> Male </span>

                                            </label>

                                            <label class="radio inline">

                                                <input type="radio" name="gender" value="Female">

                                                <span>Female </span>

                                            </label>

                                        </div>

                                        <a href="index1.php">Already have an account?</a>

                                    </div>

                                </div>



                                <div class="col-md-6">

                                    <div class="form-group">

                                        <input type="text" class="form-control" placeholder="Last Name *" name="lname" onkeydown="return alphaOnly(event);" required />

                                    </div>



                                    <div class="form-group">

                                        <input type="tel" minlength="10" maxlength="10" name="contact" class="form-control" placeholder="Your Phone *" />

                                    </div>

                                    <div class="form-group">

                                        <input type="password" class="form-control" id="cpassword" placeholder="Confirm Password *" name="cpassword" onkeyup='check();' required /><span id='message'></span>

                                    </div>

                                    <input type="submit" class="btnRegister" name="patsub1" onclick="return checklen();" value="Register" />

                                </div>



                            </div>

                        </form>

                    </div>





                    <div class="tab-pane fade show" id="profile" role="tabpanel" aria-labelledby="profile-tab">

                        <h3 class="register-heading">Login as Doctor</h3>

                        <form method="post" action="func1.php">
                            <?php echo csrf_input(); ?>

                            <div class="row register-form">

                                <div class="col-md-6">

                                    <div class="form-group">

                                        <input type="text" class="form-control" placeholder="User Name *" name="username3" onkeydown="return alphaOnly(event);" required />

                                    </div>

                                </div>

                                <div class="col-md-6">

                                    <div class="form-group">

                                        <input type="password" class="form-control" placeholder="Password *" name="password3" required />

                                    </div>



                                    <input type="submit" class="btnRegister" name="docsub1" value="Login" />

                                </div>

                            </div>

                        </form>

                    </div>





                    <div class="tab-pane fade show" id="admin" role="tabpanel" aria-labelledby="profile-tab">

                        <h3 class="register-heading">Login as Admin</h3>

                        <form method="post" action="func3.php">
                            <?php echo csrf_input(); ?>

                            <div class="row register-form">

                                <div class="col-md-6">

                                    <div class="form-group">

                                        <input type="text" class="form-control" placeholder="User Name *" name="username1" onkeydown="return alphaOnly(event);" required />

                                    </div>







                                </div>

                                <div class="col-md-6">

                                    <div class="form-group">

                                        <input type="password" class="form-control" placeholder="Password *" name="password2" required />

                                    </div>



                                    <input type="submit" class="btnRegister" name="adsub" value="Login" />

                                </div>

                            </div>

                        </form>

                    </div>





                </div>



            </div>

        </div>



    </div>



    <div class="container" style="margin-top: 50px; margin-bottom: 50px;">

        <div class="row text-center">

            <div class="col-md-4">

                <div class="card shadow-sm p-3 mb-5 bg-white rounded">

                    <div class="card-body">

                        <i class="fa fa-ambulance fa-4x" aria-hidden="true" style="color: #009688;"></i>

                        <h4 class="card-title mt-3">24/7 Emergency</h4>

                        <p class="card-text">Always ready to serve you with our dedicated emergency response team.</p>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card shadow-sm p-3 mb-5 bg-white rounded">

                    <div class="card-body">

                        <i class="fa fa-user-md fa-4x" aria-hidden="true" style="color: #009688;"></i>

                        <h4 class="card-title mt-3">Expert Doctors</h4>

                        <p class="card-text">Top-tier specialists providing the best care for your specific needs.</p>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card shadow-sm p-3 mb-5 bg-white rounded">

                    <div class="card-body">

                        <i class="fa fa-hospital-o fa-4x" aria-hidden="true" style="color: #009688;"></i>

                        <h4 class="card-title mt-3">Modern Facilities</h4>

                        <p class="card-text">State-of-the-art technology and comfortable infrastructure.</p>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <?php include('chatbot_widget.php'); ?>


    <?php
    $app_con = mysqli_connect("localhost", "root", "", "myhmsdb");
    $doc_query = mysqli_query($app_con, "SELECT username, spec FROM doctb LIMIT 4");
    ?>
    <section id="features" class="features container-fluid">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">AI Platform Capabilities</h2>
            <div class="row">
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-card" data-tilt data-tilt-max="20">
                        <i class="fa fa-comments-o feature-icon"></i>
                        <h4>AI Chatbot</h4>
                        <p>Instantly check symptoms and get guided to the right department.</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card" data-tilt data-tilt-max="20">
                        <i class="fa fa-video-camera feature-icon"></i>
                        <h4>Telemedicine</h4>
                        <p>High-quality remote consultations with live annotations.</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-card" data-tilt data-tilt-max="20">
                        <i class="fa fa-heartbeat feature-icon"></i>
                        <h4>Smart Vitals</h4>
                        <p>Track your blood pressure, sugar, and temp daily for your doctor.</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-card" data-tilt data-tilt-max="20">
                        <i class="fa fa-bar-chart feature-icon"></i>
                        <h4>Predictive Auth</h4>
                        <p>Hospital administration uses machine learning to prevent no-shows.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    
</body>




<script src="https://code.jquery.com/jquery-3.3.1.min.js" integrity="sha256-FgpCb/KJQlLNfOu91ta32o/NMZxltwRo8QtmkMRdAu8=" crossorigin="anonymous"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js" integrity="sha384-UO2eT0CpHqdSJQ6hJty5KVphtPhzWj9WO1clHTMGa3JDZwrnQq4sF86dIHNDz0W1" crossorigin="anonymous"></script>

<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js" integrity="sha384-JjSmVgyd0p3pXB1rRibZUAYoIIy6OrQ6VrjIEaFf/nJGzIxFDsf4x0xIM+B07jRM" crossorigin="anonymous"></script>




<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-tilt/1.7.0/vanilla-tilt.min.js"></script>
<script>
    AOS.init({ once: true });
    const counters = document.querySelectorAll('.counter');
    const animateCounters = () => { counters.forEach(counter => { const updateCount = () => { const target = +counter.getAttribute('data-target'); const count = +counter.innerText; const inc = target / 200; if (count < target) { counter.innerText = Math.ceil(count + inc); setTimeout(updateCount, 10); } else { counter.innerText = target + (target > 500 ? "+" : ""); } }; updateCount(); }); };
    let counterStarted = false;
    window.addEventListener('scroll', () => { if (!counterStarted) { let statsOffset = document.getElementById('stats').offsetTop - window.innerHeight + 100; if(window.scrollY > statsOffset) { animateCounters(); counterStarted = true; } } });
</script>
</html>


