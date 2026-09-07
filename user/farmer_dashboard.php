<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

include('../config/db_connect.php');


/* =====================================================
   LOGIN CHECK
===================================================== */

if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");
    exit;

}


$user_id = $_SESSION['user_id'];


/* =====================================================
   FARMER DETAILS
===================================================== */

$user_query = "
    SELECT user_id, name, email
    FROM users
    WHERE user_id = $1
";

$user_result = pg_query_params(
    $conn,
    $user_query,
    array($user_id)
);

$user = pg_fetch_assoc($user_result);


/* =====================================================
   TOTAL AI SCANS
===================================================== */

$ai_query = "
    SELECT COUNT(*) AS total
    FROM crop_detections
    WHERE user_id = $1
";

$ai_result = pg_query_params(
    $conn,
    $ai_query,
    array($user_id)
);

$ai_data = pg_fetch_assoc($ai_result);

$total_ai = $ai_data['total'];


/* =====================================================
   TOTAL WEATHER CHECKS
===================================================== */

$weather_query = "
    SELECT COUNT(*) AS total
    FROM disease_risk
    WHERE user_id = $1
";

$weather_result = pg_query_params(
    $conn,
    $weather_query,
    array($user_id)
);

$weather_data = pg_fetch_assoc($weather_result);

$total_weather = $weather_data['total'];


/* =====================================================
   TOTAL BOOKINGS
===================================================== */

$booking_query = "
    SELECT COUNT(*) AS total
    FROM bookings
    WHERE user_id = $1
";

$booking_result = pg_query_params(
    $conn,
    $booking_query,
    array($user_id)
);

$booking_data = pg_fetch_assoc($booking_result);

$total_bookings = $booking_data['total'];


/* =====================================================
   LATEST AI DETECTION
===================================================== */

$latest_ai_query = "
    SELECT
        crop_name,
        disease_name,
        confidence,
        created_at
    FROM crop_detections
    WHERE user_id = $1
    ORDER BY created_at DESC
    LIMIT 1
";

$latest_ai_result = pg_query_params(
    $conn,
    $latest_ai_query,
    array($user_id)
);

$latest_ai = pg_fetch_assoc($latest_ai_result);


/* =====================================================
   LATEST WEATHER RISK
===================================================== */

$latest_weather_query = "
    SELECT
        crop_name,
        temperature,
        humidity,
        rainfall,
        risk_level,
        created_at
    FROM disease_risk
    WHERE user_id = $1
    ORDER BY created_at DESC
    LIMIT 1
";

$latest_weather_result = pg_query_params(
    $conn,
    $latest_weather_query,
    array($user_id)
);

$latest_weather = pg_fetch_assoc($latest_weather_result);

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Farmer Dashboard
    </title>


    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }


        body {

            min-height: 100vh;

            background:
                linear-gradient(
                    rgba(240, 248, 240, 0.94),
                    rgba(240, 248, 240, 0.94)
                );

        }


        /* ================= HEADER ================= */

        .dashboard-header {

            background: #2e7d32;

            color: white;

            padding: 20px 50px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

        }


        .dashboard-title {

            font-size: 30px;

            font-weight: bold;

        }


        .farmer-info {

            text-align: right;

        }


        .farmer-info strong {

            font-size: 18px;

        }


        .farmer-info span {

            font-size: 14px;

            opacity: 0.9;

        }


        /* ================= MAIN ================= */

        .dashboard-container {

            width: min(1200px, 94%);

            margin: 30px auto;

        }


        .welcome-box {

            background: white;

            padding: 25px;

            border-radius: 18px;

            box-shadow:
                0 8px 25px
                rgba(0,0,0,0.10);

            margin-bottom: 25px;

        }


        .welcome-box h1 {

            color: #2e7d32;

            font-size: 28px;

            margin-bottom: 8px;

        }


        .welcome-box p {

            color: #555;

            font-size: 16px;

        }


        /* ================= STATS ================= */

        .stats-grid {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 20px;

            margin-bottom: 30px;

        }


        .stat-card {

            background: white;

            padding: 22px;

            border-radius: 16px;

            text-align: center;

            box-shadow:
                0 6px 20px
                rgba(0,0,0,0.08);

        }


        .stat-icon {

            font-size: 35px;

        }


        .stat-number {

            font-size: 30px;

            font-weight: bold;

            color: #2e7d32;

            margin: 5px 0;

        }


        .stat-label {

            color: #666;

        }


        /* ================= SECTION TITLE ================= */

        .section-title {

            color: #2e7d32;

            text-align: center;

            font-size: 28px;

            margin-bottom: 20px;

        }


        /* ================= QUICK ACTIONS ================= */

        .action-grid {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 20px;

            margin-bottom: 30px;

        }


        .action-card {

            background: white;

            padding: 25px 20px;

            border-radius: 18px;

            text-align: center;

            box-shadow:
                0 7px 22px
                rgba(0,0,0,0.10);

            transition: 0.2s;

        }


        .action-card:hover {

            transform:
                translateY(-5px);

        }


        .action-icon {

            font-size: 45px;

            margin-bottom: 10px;

        }


        .action-card h3 {

            color: #2e7d32;

            margin-bottom: 8px;

        }


        .action-card p {

            color: #666;

            min-height: 42px;

            font-size: 14px;

            line-height: 1.4;

        }


        .action-btn {

            display: inline-block;

            margin-top: 15px;

            padding: 11px 20px;

            background: #2e7d32;

            color: white;

            text-decoration: none;

            border-radius: 9px;

            font-weight: bold;

        }


        .action-btn:hover {

            background: #256628;

        }


        /* ================= RECENT INFORMATION ================= */

        .recent-grid {

            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 20px;

        }


        .recent-card {

            background: white;

            padding: 22px;

            border-radius: 16px;

            box-shadow:
                0 6px 20px
                rgba(0,0,0,0.08);

        }


        .recent-card h3 {

            color: #2e7d32;

            margin-bottom: 15px;

        }


        .recent-card p {

            color: #555;

            margin: 8px 0;

        }


        .recent-card strong {

            color: #222;

        }


        /* ================= LOGOUT ================= */

        .logout-btn {

            display: inline-block;

            margin-top: 25px;

            padding: 11px 25px;

            background: #c62828;

            color: white;

            text-decoration: none;

            border-radius: 8px;

            font-weight: bold;

        }


        .logout-btn:hover {

            background: #a61c1c;

        }


        /* ================= MOBILE ================= */

        @media(max-width: 800px) {

            .dashboard-header {

                flex-direction: column;

                text-align: center;

            }


            .farmer-info {

                text-align: center;

            }


            .stats-grid,
            .action-grid,
            .recent-grid {

                grid-template-columns: 1fr;

            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     HEADER
===================================================== -->

<header class="dashboard-header">

    <div class="dashboard-title">

        🌾 Farmer Dashboard

    </div>


    <div class="farmer-info">

        <strong>
            <?php echo htmlspecialchars($user['name']); ?>
        </strong>

        <br>

        <span>

            Farmer ID:
            <?php echo htmlspecialchars($user['user_id']); ?>

            |
            
            <?php echo htmlspecialchars($user['email']); ?>

        </span>

    </div>

</header>


<!-- =====================================================
     MAIN
===================================================== -->

<main class="dashboard-container">


    <!-- ================= WELCOME ================= -->

    <div class="welcome-box">

        <h1>

            Welcome,
            <?php echo htmlspecialchars($user['name']); ?>! 👨‍🌾

        </h1>

        <p>

            Your Agriculture Service Center —
            AI disease detection, weather risk,
            agricultural services and bookings
            are available from one dashboard.

        </p>

    </div>


    <!-- ================= STATS ================= -->

    <div class="stats-grid">


        <div class="stat-card">

            <div class="stat-icon">
                🤖
            </div>

            <div class="stat-number">

                <?php echo $total_ai; ?>

            </div>

            <div class="stat-label">

                Total AI Disease Scans

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🌦️
            </div>

            <div class="stat-number">

                <?php echo $total_weather; ?>

            </div>

            <div class="stat-label">

                Weather Risk Checks

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                📅
            </div>

            <div class="stat-number">

                <?php echo $total_bookings; ?>

            </div>

            <div class="stat-label">

                My Bookings

            </div>

        </div>


    </div>


    <!-- ================= QUICK ACTIONS ================= -->

    <h2 class="section-title">

        🌾 Agriculture Services & Tools

    </h2>


    <div class="action-grid">


        <!-- AI -->

        <div class="action-card">

            <div class="action-icon">
                🌿
            </div>

            <h3>
                AI Disease Detection
            </h3>

            <p>

                Upload crop leaf image
                and identify possible diseases.

            </p>

            <a
                href="ai_detection.php"
                class="action-btn"
            >

                Start AI Scan

            </a>

        </div>


        <!-- WEATHER -->

        <div class="action-card">

            <div class="action-icon">
                🌦️
            </div>

            <h3>
                Weather Disease Risk
            </h3>

            <p>

                Check live weather and
                crop disease risk.

            </p>

            <a
                href="weather_risk.php"
                class="action-btn"
            >

                Check Risk

            </a>

        </div>


        <!-- HISTORY -->

        <div class="action-card">

            <div class="action-icon">
                📋
            </div>

            <h3>
                Detection History
            </h3>

            <p>

                View your previous
                AI detection records.

            </p>

            <a
                href="detection_history.php"
                class="action-btn"
            >

                View History

            </a>

        </div>


        <!-- SERVICES -->

        <div class="action-card">

            <div class="action-icon">
                🛠️
            </div>

            <h3>
                Agriculture Services
            </h3>

            <p>

                Access equipment rental,
                fertilizer and other services.

            </p>

            <a
                href="view_services.php"
                class="action-btn"
            >

                View Services

            </a>

        </div>


        <!-- BOOKINGS -->

        <div class="action-card">

            <div class="action-icon">
                📅
            </div>

            <h3>
                My Bookings
            </h3>

            <p>

                View your booked
                agricultural services.

            </p>

            <a
                href="my_bookings.php"
                class="action-btn"
            >

                My Bookings

            </a>

        </div>


        <!-- PROFILE -->

        <div class="action-card">

            <div class="action-icon">
                👨‍🌾
            </div>

            <h3>
                Farmer Account
            </h3>

            <p>

                Your account is connected
                with all platform activities.

            </p>

            <a
                href="logout.php"
                class="action-btn"
            >

                Logout

            </a>

        </div>


    </div>


    <!-- ================= RECENT INFORMATION ================= -->

    <h2 class="section-title">

        📊 Recent Information

    </h2>


    <div class="recent-grid">


        <!-- LATEST AI -->

        <div class="recent-card">

            <h3>
                🤖 Latest AI Detection
            </h3>


            <?php if ($latest_ai) { ?>

                <p>

                    <strong>Crop:</strong>

                    <?php
                    echo htmlspecialchars(
                        $latest_ai['crop_name']
                    );
                    ?>

                </p>


                <p>

                    <strong>Disease:</strong>

                    <?php
                    echo htmlspecialchars(
                        $latest_ai['disease_name']
                    );
                    ?>

                </p>


                <p>

                    <strong>Confidence:</strong>

                    <?php
                    echo number_format(
                        $latest_ai['confidence'] * 100,
                        2
                    );
                    ?>%

                </p>

            <?php } else { ?>

                <p>
                    No AI detection recorded yet.
                </p>

            <?php } ?>

        </div>


        <!-- LATEST WEATHER -->

        <div class="recent-card">

            <h3>
                🌦️ Latest Weather Risk
            </h3>


            <?php if ($latest_weather) { ?>

                <p>

                    <strong>Crop:</strong>

                    <?php
                    echo htmlspecialchars(
                        $latest_weather['crop_name']
                    );
                    ?>

                </p>


                <p>

                    <strong>Risk:</strong>

                    <?php
                    echo htmlspecialchars(
                        $latest_weather['risk_level']
                    );
                    ?>

                </p>


                <p>

                    <strong>Temperature:</strong>

                    <?php
                    echo htmlspecialchars(
                        $latest_weather['temperature']
                    );
                    ?> °C

                </p>


                <p>

                    <strong>Humidity:</strong>

                    <?php
                    echo htmlspecialchars(
                        $latest_weather['humidity']
                    );
                    ?> %

                </p>

            <?php } else { ?>

                <p>
                    No weather risk check recorded yet.
                </p>

            <?php } ?>

        </div>


    </div>


    <div style="text-align:center;">

        <a
            href="logout.php"
            class="logout-btn"
        >

            Logout

        </a>

    </div>


</main>


</body>

</html>