<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once "../config/db_connect.php";

$message = "";
$message_type = "";


/* =========================================================
   HANDLE EXPERT VALIDATION
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $detection_id = intval($_POST["detection_id"] ?? 0);
    $status = $_POST["status"] ?? "";
    $expert_note = trim($_POST["expert_note"] ?? "");

    if ($detection_id <= 0) {

        $message = "Invalid detection ID.";
        $message_type = "error";

    } elseif (!in_array($status, ["Verified", "Rejected"])) {

        $message = "Invalid validation status.";
        $message_type = "error";

    } else {

        $query = "
            UPDATE crop_detections
            SET
                validation_status = $1,
                expert_note = $2,
                validated_at = CURRENT_TIMESTAMP
            WHERE detection_id = $3
        ";

        $update_result = pg_query_params(
            $conn,
            $query,
            [
                $status,
                $expert_note,
                $detection_id
            ]
        );

        if ($update_result) {

            $message = "Detection #"
                . $detection_id
                . " marked as "
                . $status
                . ".";

            $message_type = "success";

        } else {

            $message = "Database update failed.";
            $message_type = "error";
        }
    }
}


/* =========================================================
   FETCH ALL AI DETECTIONS
========================================================= */

$query = "
    SELECT
        detection_id,
        crop_name,
        disease_name,
        confidence,
        image_path,
        validation_status,
        expert_note,
        created_at,
        validated_at
    FROM crop_detections
    ORDER BY detection_id DESC
";

$result = pg_query($conn, $query);

if (!$result) {
    die("Failed to load detection records.");
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Expert Validation</title>


    <style>

        * {
            box-sizing: border-box;
        }


        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7f5;
            color: #1f2937;
        }


        /* =================================================
           HEADER
        ================================================= */

        .header {
            background: #176b35;
            color: white;
            padding: 22px;
            text-align: center;
        }


        .header h1 {
            margin: 0;
            font-size: 30px;
        }


        .header p {
            margin: 8px 0 0;
            font-size: 16px;
        }


        /* =================================================
           MAIN CONTAINER
        ================================================= */

        .container {
            max-width: 1350px;
            margin: 20px auto;
            padding: 0 15px;
        }


        /* =================================================
           BACK BUTTON
        ================================================= */

        .back {
            display: inline-block;
            margin-bottom: 18px;
            color: #176b35;
            text-decoration: none;
            font-weight: bold;
            font-size: 16px;
        }


        .back:hover {
            text-decoration: underline;
        }


        /* =================================================
           MESSAGE
        ================================================= */

        .message {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-weight: bold;
        }


        .success {
            background: #d1e7dd;
            color: #0f5132;
        }


        .error {
            background: #f8d7da;
            color: #842029;
        }


        /* =================================================
           CARDS GRID
        ================================================= */

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }


        /* =================================================
           DETECTION CARD
        ================================================= */

        .card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.07);
        }


        /* =================================================
           CARD HEADER
        ================================================= */

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }


        .card-header h2 {
            margin: 0;
            color: #176b35;
            font-size: 21px;
        }


        /* =================================================
           STATUS BADGES
        ================================================= */

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }


        .pending {
            background: #fff3cd;
            color: #856404;
        }


        .verified {
            background: #d1e7dd;
            color: #0f5132;
        }


        .rejected {
            background: #f8d7da;
            color: #842029;
        }


        /* =================================================
           DETAILS
        ================================================= */

        .details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 12px;
        }


        .detail {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
        }


        .detail small {
            display: block;
            color: #6b7280;
            font-size: 12px;
            margin-bottom: 4px;
        }


        .detail strong {
            display: block;
            font-size: 14px;
            word-break: break-word;
        }


        .confidence {
            color: #176b35;
        }


        /* =================================================
           EXPERT NOTE
        ================================================= */

        .existing-note {
            background: #eef8f1;
            padding: 10px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 14px;
            line-height: 1.5;
        }


        /* =================================================
           FORM
        ================================================= */

        form {
            margin-top: 10px;
        }


        form label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 14px;
        }


        textarea {
            width: 100%;
            min-height: 60px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            resize: vertical;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }


        textarea:focus {
            outline: none;
            border-color: #198754;
        }


        /* =================================================
           BUTTONS
        ================================================= */

        .buttons {
            display: flex;
            gap: 10px;
            margin-top: 8px;
        }


        button {
            border: none;
            padding: 9px 14px;
            border-radius: 7px;
            color: white;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
        }


        .verify {
            background: #198754;
        }


        .reject {
            background: #dc3545;
        }


        button:hover {
            opacity: 0.9;
        }


        /* =================================================
           EMPTY STATE
        ================================================= */

        .empty {
            text-align: center;
            padding: 50px;
            color: #6b7280;
        }


        /* =================================================
           MOBILE
        ================================================= */

        @media (max-width: 850px) {

            .cards-grid {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 600px) {

            .details {
                grid-template-columns: 1fr;
            }


            .buttons {
                flex-direction: column;
            }


            button {
                width: 100%;
            }


            .card-header {
                align-items: flex-start;
            }

        }

    </style>

</head>


<body>


    <!-- =====================================================
         HEADER
    ====================================================== -->

    <div class="header">

        <h1>
            🧑‍🌾 Expert Validation Panel
        </h1>

        <p>
            Review and validate AI crop disease detections
        </p>

    </div>


    <!-- =====================================================
         MAIN CONTAINER
    ====================================================== -->

    <div class="container">


        <!-- BACK TO ADMIN -->

        <a href="manage_users.php" class="back">
            ← Back to Admin Panel
        </a>


        <!-- SUCCESS / ERROR MESSAGE -->

        <?php if ($message !== ""): ?>

            <div class="message <?php echo $message_type; ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>


        <!-- =================================================
             DETECTION CARDS
        ================================================== -->

        <?php if (pg_num_rows($result) === 0): ?>

            <div class="card empty">

                <h2>
                    No Detection Records
                </h2>

                <p>
                    No AI crop disease detections are available
                    for validation.
                </p>

            </div>

        <?php else: ?>


            <div class="cards-grid">


                <?php

                while ($row = pg_fetch_assoc($result)) {

                    $status = $row["validation_status"] ?? "Pending";

                    $status_class = strtolower($status);

                    $confidence = floatval($row["confidence"]);

                ?>


                    <!-- =====================================
                         SINGLE DETECTION CARD
                    ====================================== -->

                    <div class="card">


                        <!-- CARD HEADER -->

                        <div class="card-header">

                            <h2>
                                🌱
                                <?php
                                echo htmlspecialchars(
                                    $row["crop_name"] ?: "Unknown Crop"
                                );
                                ?>
                            </h2>


                            <span class="badge <?php echo $status_class; ?>">

                                <?php
                                echo htmlspecialchars($status);
                                ?>

                            </span>

                        </div>


                        <!-- =================================
                             DETECTION DETAILS
                        ================================== -->

                        <div class="details">


                            <!-- Detection ID -->

                            <div class="detail">

                                <small>
                                    Detection ID
                                </small>

                                <strong>
                                    #<?php
                                    echo htmlspecialchars(
                                        $row["detection_id"]
                                    );
                                    ?>
                                </strong>

                            </div>


                            <!-- Disease -->

                            <div class="detail">

                                <small>
                                    AI Disease Prediction
                                </small>

                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $row["disease_name"]
                                    );
                                    ?>
                                </strong>

                            </div>


                            <!-- Confidence -->

                            <div class="detail">

                                <small>
                                    AI Confidence
                                </small>

                                <strong class="confidence">

                                    <?php
                                    echo number_format(
                                        $confidence,
                                        2
                                    );
                                    ?>%

                                </strong>

                            </div>


                            <!-- Scan Date -->

                            <div class="detail">

                                <small>
                                    Scan Date
                                </small>

                                <strong>

                                    <?php
                                    echo htmlspecialchars(
                                        $row["created_at"]
                                    );
                                    ?>

                                </strong>

                            </div>


                            <!-- Image -->

                            <div class="detail">

                                <small>
                                    Image
                                </small>

                                <strong>

                                    <?php

                                    if (!empty($row["image_path"])) {

                                        echo htmlspecialchars(
                                            basename($row["image_path"])
                                        );

                                    } else {

                                        echo "No image";

                                    }

                                    ?>

                                </strong>

                            </div>


                            <!-- Validation Date -->

                            <?php if (!empty($row["validated_at"])): ?>

                                <div class="detail">

                                    <small>
                                        Validated At
                                    </small>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            $row["validated_at"]
                                        );
                                        ?>

                                    </strong>

                                </div>

                            <?php endif; ?>


                        </div>


                        <!-- =================================
                             EXISTING EXPERT NOTE
                        ================================== -->

                        <?php if (!empty($row["expert_note"])): ?>

                            <div class="existing-note">

                                <strong>
                                    📝 Expert Note:
                                </strong>

                                <?php
                                echo htmlspecialchars(
                                    $row["expert_note"]
                                );
                                ?>

                            </div>

                        <?php endif; ?>


                        <!-- =================================
                             VALIDATION FORM
                        ================================== -->

                        <?php if ($status === "Pending"): ?>


                            <form method="POST">


                                <!-- Detection ID -->

                                <input
                                    type="hidden"
                                    name="detection_id"
                                    value="<?php
                                    echo htmlspecialchars(
                                        $row["detection_id"]
                                    );
                                    ?>"
                                >


                                <!-- Expert Note -->

                                <label>
                                    Expert Note
                                </label>

                                <textarea
                                    name="expert_note"
                                    placeholder="Enter expert observation or recommendation..."
                                ></textarea>


                                <!-- Buttons -->

                                <div class="buttons">


                                    <!-- VERIFY -->

                                    <button
                                        type="submit"
                                        name="status"
                                        value="Verified"
                                        class="verify"
                                    >

                                        ✅ Verify Detection

                                    </button>


                                    <!-- REJECT -->

                                    <button
                                        type="submit"
                                        name="status"
                                        value="Rejected"
                                        class="reject"
                                    >

                                        ❌ Reject Detection

                                    </button>


                                </div>


                            </form>


                        <?php else: ?>


                            <p>
                                <strong>
                                    This detection has already been reviewed.
                                </strong>
                            </p>


                        <?php endif; ?>


                    </div>


                <?php

                }

                ?>


            </div>


        <?php endif; ?>


    </div>


</body>

</html>