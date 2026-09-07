<?php

/* =========================================================
   SESSION
========================================================= */

session_start();


/* =========================================================
   ERROR REPORTING
========================================================= */

error_reporting(E_ALL);
ini_set('display_errors', '1');


/* =========================================================
   DATABASE CONNECTION
========================================================= */

require_once "../config/db_connect.php";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");
    exit;

}


/* =========================================================
   USER ID
========================================================= */

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   FETCH USER'S DETECTION HISTORY
========================================================= */

/*
 * IMPORTANT:
 * Only detections belonging to the currently logged-in
 * farmer are displayed.
 */

$query = "
    SELECT
        detection_id,
        crop_name,
        disease_name,
        confidence,
        image_path,
        validation_status,
        expert_note,
        validated_at,
        created_at
    FROM crop_detections
    WHERE user_id = $1
    ORDER BY detection_id DESC
";


$result = pg_query_params(
    $conn,
    $query,
    array($user_id)
);


if (!$result) {

    die("Failed to load detection history.");

}


/* =========================================================
   TOTAL USER SCANS
========================================================= */

$total_detections = pg_num_rows($result);

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>AI Detection History</title>


    <style>

        /* =================================================
           GLOBAL
        ================================================= */

        * {
            box-sizing: border-box;
        }


        body {

            font-family: Arial, sans-serif;

            background: #f4f8f3;

            margin: 0;

            padding: 30px 15px;

            color: #333;

        }


        /* =================================================
           MAIN CONTAINER
        ================================================= */

        .container {

            width: 100%;

            max-width: 1100px;

            margin: auto;

        }


        /* =================================================
           HEADER
        ================================================= */

        .header {

            background: white;

            padding: 25px;

            border-radius: 15px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08);

            margin-bottom: 25px;

        }


        /* =================================================
           BACK BUTTON
        ================================================= */

        .back-button {

            display: inline-block;

            text-decoration: none;

            background: #2e7d32;

            color: white;

            padding: 10px 18px;

            border-radius: 8px;

            font-weight: bold;

            margin-bottom: 20px;

        }


        .back-button:hover {

            background: #1b5e20;

        }


        /* =================================================
           PAGE TITLE
        ================================================= */

        h1 {

            text-align: center;

            color: #2e7d32;

            margin: 5px 0;

            font-size: 32px;

        }


        .subtitle {

            text-align: center;

            color: #777;

            margin-top: 8px;

        }


        /* =================================================
           STAT CARDS
        ================================================= */

        .stats {

            display: flex;

            gap: 15px;

            margin-bottom: 25px;

            flex-wrap: wrap;

        }


        .stat-card {

            flex: 1;

            min-width: 200px;

            background: white;

            padding: 20px;

            border-radius: 12px;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.07);

            text-align: center;

        }


        .stat-number {

            font-size: 28px;

            font-weight: bold;

            color: #2e7d32;

        }


        .stat-label {

            margin-top: 5px;

            color: #777;

        }


        /* =================================================
           DETECTION CARD
        ================================================= */

        .card {

            background: white;

            padding: 22px;

            margin-bottom: 18px;

            border-radius: 14px;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.08);

            border-left: 5px solid #4caf50;

        }


        /* =================================================
           CARD TOP
        ================================================= */

        .card-top {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            flex-wrap: wrap;

        }


        .disease {

            font-size: 21px;

            font-weight: bold;

            color: #2e7d32;

        }


        /* =================================================
           CROP BADGE
        ================================================= */

        .badge {

            display: inline-block;

            padding: 7px 13px;

            border-radius: 20px;

            background: #e8f5e9;

            color: #2e7d32;

            font-weight: bold;

            font-size: 14px;

        }


        /* =================================================
           CONFIDENCE
        ================================================= */

        .confidence {

            margin-top: 12px;

            font-size: 17px;

        }


        .confidence-value {

            color: #2e7d32;

        }


        .confidence-bar {

            width: 100%;

            height: 9px;

            background: #e0e0e0;

            border-radius: 10px;

            margin-top: 8px;

            overflow: hidden;

        }


        .confidence-fill {

            height: 100%;

            background: #4caf50;

            border-radius: 10px;

        }


        /* =================================================
           DETAILS
        ================================================= */

        .details {

            margin-top: 15px;

            padding-top: 15px;

            border-top: 1px solid #eee;

        }


        .detail-row {

            margin: 8px 0;

            color: #555;

        }


        .date {

            margin-top: 12px;

            color: #777;

            font-size: 14px;

        }


        /* =================================================
           EXPERT VALIDATION SECTION
        ================================================= */

        .expert-section {

            margin-top: 18px;

            padding-top: 15px;

            border-top: 1px solid #eee;

        }


        .expert-title {

            font-size: 16px;

            font-weight: bold;

            margin-bottom: 10px;

        }


        /* =================================================
           VERIFIED
        ================================================= */

        .verified-status {

            background: #d1e7dd;

            color: #0f5132;

            padding: 12px 15px;

            border-radius: 8px;

            font-weight: bold;

        }


        /* =================================================
           REJECTED
        ================================================= */

        .rejected-status {

            background: #f8d7da;

            color: #842029;

            padding: 12px 15px;

            border-radius: 8px;

            font-weight: bold;

        }


        /* =================================================
           PENDING
        ================================================= */

        .pending-status {

            background: #fff3cd;

            color: #856404;

            padding: 12px 15px;

            border-radius: 8px;

            font-weight: bold;

        }


        /* =================================================
           EXPERT NOTE
        ================================================= */

        .expert-note {

            background: #eef8f1;

            color: #374151;

            padding: 12px 15px;

            margin-top: 10px;

            border-radius: 8px;

            line-height: 1.5;

        }


        .validated-date {

            margin-top: 8px;

            color: #666;

            font-size: 13px;

        }


        /* =================================================
           EMPTY STATE
        ================================================= */

        .empty {

            text-align: center;

            background: white;

            padding: 50px 25px;

            border-radius: 14px;

            color: #777;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.08);

        }


        .empty-icon {

            font-size: 50px;

        }


        /* =================================================
           NEW SCAN BUTTON
        ================================================= */

        .new-scan {

            display: inline-block;

            margin-top: 15px;

            text-decoration: none;

            background: #2e7d32;

            color: white;

            padding: 11px 20px;

            border-radius: 8px;

            font-weight: bold;

        }


        .new-scan:hover {

            background: #1b5e20;

        }


        /* =================================================
           RESPONSIVE
        ================================================= */

        @media (max-width: 600px) {

            body {

                padding: 15px;

            }


            h1 {

                font-size: 25px;

            }


            .header {

                padding: 18px;

            }


            .card {

                padding: 18px;

            }


            .disease {

                font-size: 18px;

            }


            .stat-card {

                min-width: 100%;

            }


            .card-top {

                align-items: flex-start;

            }

        }

    </style>

</head>


<body>


<div class="container">


    <!-- =================================================
         HEADER
    ================================================== -->

    <div class="header">


        <a
            class="back-button"
            href="ai_detection.php"
        >
            ← Back to AI Detection
        </a>


        <h1>
            🌱 AI Detection History
        </h1>


        <p class="subtitle">
            View your previous crop disease analysis reports
        </p>


    </div>


    <!-- =================================================
         DETECTION DATA
    ================================================== -->

    <?php if ($total_detections > 0): ?>


        <!-- =================================================
             STATISTICS
        ================================================== -->

        <div class="stats">


            <div class="stat-card">

                <div class="stat-number">

                    <?php
                    echo $total_detections;
                    ?>

                </div>

                <div class="stat-label">

                    Total AI Scans

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-number">
                    🤖
                </div>

                <div class="stat-label">

                    AI Powered Analysis

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-number">
                    🌿
                </div>

                <div class="stat-label">

                    Crop Health Monitoring

                </div>

            </div>


        </div>


        <!-- =================================================
             DETECTION LOOP
        ================================================== -->

        <?php while ($row = pg_fetch_assoc($result)): ?>


            <?php

            /* ---------------------------------------------
               CONFIDENCE
            --------------------------------------------- */

            $confidence = (float) $row['confidence'];


            if ($confidence >= 85) {

                $confidence_status = "High Confidence";

            } elseif ($confidence >= 70) {

                $confidence_status = "Moderate Confidence";

            } else {

                $confidence_status = "Low Confidence";

            }


            /* ---------------------------------------------
               VALIDATION STATUS
            --------------------------------------------- */

            $validation_status =
                $row['validation_status'] ?? 'Pending';

            ?>


            <!-- =================================================
                 SINGLE DETECTION CARD
            ================================================== -->

            <div class="card">


                <!-- =================================================
                     CARD TOP
                ================================================== -->

                <div class="card-top">


                    <div class="disease">

                        🌿

                        <?php

                        echo htmlspecialchars(
                            $row['disease_name']
                        );

                        ?>

                    </div>


                    <?php if (!empty($row['crop_name'])): ?>


                        <div class="badge">

                            🌱

                            <?php

                            echo htmlspecialchars(
                                $row['crop_name']
                            );

                            ?>

                        </div>


                    <?php endif; ?>


                </div>


                <!-- =================================================
                     CONFIDENCE
                ================================================== -->

                <div class="confidence">


                    Confidence:


                    <strong class="confidence-value">

                        <?php

                        echo number_format(
                            $confidence,
                            2
                        );

                        ?>%

                    </strong>


                    <span style="color:#777;">

                        —

                        <?php

                        echo htmlspecialchars(
                            $confidence_status
                        );

                        ?>

                    </span>


                    <div class="confidence-bar">


                        <div
                            class="confidence-fill"
                            style="
                                width:
                                <?php
                                echo min(
                                    max($confidence, 0),
                                    100
                                );
                                ?>%;
                            "
                        ></div>


                    </div>


                </div>


                <!-- =================================================
                     DETECTION DETAILS
                ================================================== -->

                <div class="details">


                    <div class="detail-row">

                        📷

                        <strong>
                            Image:
                        </strong>

                        <?php

                        echo htmlspecialchars(
                            $row['image_path']
                        );

                        ?>

                    </div>


                    <div class="detail-row">

                        🆔

                        <strong>
                            Detection ID:
                        </strong>

                        <?php

                        echo htmlspecialchars(
                            $row['detection_id']
                        );

                        ?>

                    </div>


                    <div class="date">

                        🕒

                        <?php

                        echo htmlspecialchars(
                            $row['created_at']
                        );

                        ?>

                    </div>


                </div>


                <!-- =================================================
                     EXPERT VALIDATION
                ================================================== -->

                <div class="expert-section">


                    <div class="expert-title">

                        🧑‍🌾 Expert Validation

                    </div>


                    <?php if ($validation_status === "Verified"): ?>


                        <!-- VERIFIED -->

                        <div class="verified-status">

                            ✅ Expert Verified

                        </div>


                        <?php if (!empty($row['expert_note'])): ?>


                            <div class="expert-note">

                                <strong>
                                    📝 Expert Note:
                                </strong>

                                <?php

                                echo htmlspecialchars(
                                    $row['expert_note']
                                );

                                ?>

                            </div>


                        <?php endif; ?>


                        <?php if (!empty($row['validated_at'])): ?>


                            <div class="validated-date">

                                🕒

                                Validated At:

                                <?php

                                echo htmlspecialchars(
                                    $row['validated_at']
                                );

                                ?>

                            </div>


                        <?php endif; ?>


                    <?php elseif ($validation_status === "Rejected"): ?>


                        <!-- REJECTED -->

                        <div class="rejected-status">

                            ❌ Expert Rejected

                        </div>


                        <?php if (!empty($row['expert_note'])): ?>


                            <div class="expert-note">

                                <strong>
                                    📝 Expert Note:
                                </strong>

                                <?php

                                echo htmlspecialchars(
                                    $row['expert_note']
                                );

                                ?>

                            </div>


                        <?php endif; ?>


                        <?php if (!empty($row['validated_at'])): ?>


                            <div class="validated-date">

                                🕒

                                Reviewed At:

                                <?php

                                echo htmlspecialchars(
                                    $row['validated_at']
                                );

                                ?>

                            </div>


                        <?php endif; ?>


                    <?php else: ?>


                        <!-- PENDING -->

                        <div class="pending-status">

                            ⏳ Expert Verification Pending

                        </div>


                    <?php endif; ?>


                </div>


            </div>


        <?php endwhile; ?>


    <?php else: ?>


        <!-- =================================================
             EMPTY STATE
        ================================================== -->

        <div class="empty">


            <div class="empty-icon">
                🌱
            </div>


            <h2>
                No AI detection history yet
            </h2>


            <p>
                Upload a crop leaf image to create
                your first AI report.
            </p>


            <a
                class="new-scan"
                href="ai_detection.php"
            >

                🔍 Start New AI Scan

            </a>


        </div>


    <?php endif; ?>


</div>


</body>

</html>