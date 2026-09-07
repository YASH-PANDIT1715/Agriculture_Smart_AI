<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        OM Agriculture Service Center
    </title>

    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >

    <style>

        /* =====================================================
           SMART AGRICULTURE FEATURES
        ===================================================== */

        .ai-feature-section {

            max-width: 1100px;

            margin: 25px auto;

            padding: 20px;

            text-align: center;

        }


        .ai-feature-title {

            font-size: 30px;

            color: #2e7d32;

            margin-bottom: 8px;

        }


        .ai-feature-subtitle {

            color: #444;

            font-size: 16px;

            margin-bottom: 22px;

        }


        .feature-grid {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 20px;

        }


        .feature-card {

            background: rgba(255,255,255,0.88);

            padding: 22px 18px;

            border-radius: 18px;

            box-shadow:
                0 8px 25px
                rgba(0,0,0,0.12);

            transition: 0.2s;

        }


        .feature-card:hover {

            transform:
                translateY(-5px);

        }


        .feature-icon {

            font-size: 38px;

            margin-bottom: 8px;

        }


        .feature-card h3 {

            color: #2e7d32;

            margin: 8px 0;

            font-size: 20px;

        }


        .feature-card p {

            color: #555;

            min-height: 48px;

            line-height: 1.5;

            font-size: 15px;

        }


        .feature-btn {

            display: inline-block;

            margin-top: 12px;

            padding: 11px 20px;

            background: #2e7d32;

            color: white;

            text-decoration: none;

            border-radius: 10px;

            font-weight: bold;

            transition: 0.2s;

        }


        .feature-btn:hover {

            background: #256628;

            transform: translateY(-2px);

        }


        /* =====================================================
           SIH HIGHLIGHT
        ===================================================== */

        .sih-box {

            max-width: 1100px;

            margin: 20px auto 35px;

            padding: 22px;

            background:
                rgba(241,248,242,0.90);

            border-left:
                5px solid #2e7d32;

            border-radius: 14px;

            text-align: center;

        }


        .sih-box h2 {

            color: #2e7d32;

            margin-top: 0;

            margin-bottom: 8px;

        }


        .sih-box p {

            color: #555;

            font-size: 16px;

            line-height: 1.5;

        }


        /* =====================================================
           MOBILE
        ===================================================== */

        @media(max-width: 800px) {

            .feature-grid {

                grid-template-columns:
                    1fr;

            }

            .ai-feature-section,
            .sih-box {

                margin-left: 20px;

                margin-right: 20px;

            }

        }

    </style>

</head>


<body>


    <!-- =====================================================
         BACKGROUND IMAGE
    ===================================================== -->

    <img
        class="bg-img"
        src="assets/image/agriculture-bg.jpg"
        alt="background"
    >


    <!-- =====================================================
         HEADER
    ===================================================== -->

    <header class="header">


        <div class="logo site-title">

            OM Agriculture Service Center

        </div>


        <nav>

            <a href="index.php">
                Home
            </a>

            <a href="user/login.php">
                Services
            </a>

            <a href="about.php">
                About
            </a>

            <a href="user/login.php">
                Login
            </a>

        </nav>


    </header>


    <!-- =====================================================
         HERO CONTENT
    ===================================================== -->

    <section class="front-content">


        <div class="content-wrapper">


            <div class="hero-text">

                <div class="faint-bg">

                    Smart platform for crop disease
                    detection, weather risk and
                    agricultural services.

                </div>

            </div>


            <div class="btn-group-faint">


                <a
                    href="user/register.php"
                    class="btn register-btn"
                >

                    Register as Farmer

                </a>


                <a
                    href="user/login.php"
                    class="btn login-btn"
                >

                    Login

                </a>


            </div>


        </div>


    </section>


    <!-- =====================================================
         SMART AGRICULTURE FEATURES
    ===================================================== -->

    <section class="ai-feature-section">


        <h2 class="ai-feature-title">

            🌾 Smart Agriculture Features

        </h2>


        <p class="ai-feature-subtitle">

            All farmer tools are connected through
            your Farmer Dashboard.

        </p>


        <div class="feature-grid">


            <!-- =================================================
                 AI DISEASE DETECTION
            ================================================== -->

            <div class="feature-card">


                <div class="feature-icon">
                    🌿
                </div>


                <h3>
                    AI Crop Disease Detection
                </h3>


                <p>

                    Upload a crop leaf image and
                    get AI-based disease prediction
                    with confidence.

                </p>


                <a
                    href="user/login.php"
                    class="feature-btn"
                >

                    Start AI Detection

                </a>


            </div>


            <!-- =================================================
                 WEATHER RISK
            ================================================== -->

            <div class="feature-card">


                <div class="feature-icon">
                    🌦️
                </div>


                <h3>
                    Live Weather Disease Risk
                </h3>


                <p>

                    Check temperature, humidity
                    and rainfall-based crop
                    disease risk.

                </p>


                <a
                    href="user/login.php"
                    class="feature-btn"
                >

                    Check Weather Risk

                </a>


            </div>


            <!-- =================================================
                 FARMER DASHBOARD
            ================================================== -->

            <div class="feature-card">


                <div class="feature-icon">
                    👨‍🌾
                </div>


                <h3>
                    Farmer Dashboard
                </h3>


                <p>

                    Access your AI scans,
                    weather checks, services
                    and bookings in one place.

                </p>


                <a
                    href="user/login.php"
                    class="feature-btn"
                >

                    Farmer Login

                </a>


            </div>


            <!-- =================================================
                 DETECTION HISTORY
            ================================================== -->

            <div class="feature-card">


                <div class="feature-icon">
                    📋
                </div>


                <h3>
                    Detection History
                </h3>


                <p>

                    View your previous AI crop
                    disease detection records
                    from your account.

                </p>


                <a
                    href="user/login.php"
                    class="feature-btn"
                >

                    View History

                </a>


            </div>


            <!-- =================================================
                 EXPERT VALIDATION
            ================================================== -->

            <div class="feature-card">


                <div class="feature-icon">
                    👨‍🔬
                </div>


                <h3>
                    Expert Validation
                </h3>


                <p>

                    AI predictions can be reviewed
                    and validated by agricultural
                    experts.

                </p>


                <a
                    href="user/login.php"
                    class="feature-btn"
                >

                    Expert Review

                </a>


            </div>


            <!-- =================================================
                 AGRICULTURE SERVICES
            ================================================== -->

            <div class="feature-card">


                <div class="feature-icon">
                    🛠️
                </div>


                <h3>
                    Agriculture Services
                </h3>


                <p>

                    Book equipment rental,
                    fertilizer and other
                    agricultural services.

                </p>


                <a
                    href="user/login.php"
                    class="feature-btn"
                >

                    View Services

                </a>


            </div>


        </div>


    </section>


    <!-- =====================================================
         SIH / SMART FARMING HIGHLIGHT
    ===================================================== -->

    <div class="sih-box">


        <h2>
            🚜 Smart Farming Support
        </h2>


        <p>

            One farmer account connects
            AI disease detection, live weather
            risk analysis, agricultural services,
            bookings and expert validation.

        </p>


    </div>


    <!-- =====================================================
         FOOTER
    ===================================================== -->

    <div class="year-text">

        <span class="year-faint">

            © 2026 Agriculture Service Center

        </span>

    </div>


</body>

</html>