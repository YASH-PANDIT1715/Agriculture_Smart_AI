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
   JSON RESPONSE
========================================================= */

header('Content-Type: application/json');


/* =========================================================
   DATABASE CONNECTION
========================================================= */

require_once "../config/db_connect.php";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "User is not logged in."
    ]);

    exit;
}


/* =========================================================
   GET LOGGED-IN USER ID
========================================================= */

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET POST DATA
========================================================= */

$crop_name = trim($_POST['crop_name'] ?? '');

$disease_name = trim($_POST['disease_name'] ?? '');

$confidence = trim($_POST['confidence'] ?? '');

$image_path = trim($_POST['image_path'] ?? '');


/* =========================================================
   VALIDATION
========================================================= */

if (
    $crop_name === '' ||
    $disease_name === '' ||
    $confidence === ''
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Required detection data is missing."
    ]);

    exit;
}


/* =========================================================
   CONFIDENCE VALIDATION
========================================================= */

$confidence_value = floatval($confidence);


if ($confidence_value < 0 || $confidence_value > 100) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid confidence value."
    ]);

    exit;
}


/* =========================================================
   SAVE DETECTION
========================================================= */

$query = "
    INSERT INTO crop_detections
    (
        user_id,
        image_path,
        crop_name,
        disease_name,
        confidence,
        validation_status
    )
    VALUES
    (
        $1,
        $2,
        $3,
        $4,
        $5,
        'Pending'
    )
    RETURNING detection_id
";


$result = pg_query_params(
    $conn,
    $query,
    [
        $user_id,
        $image_path,
        $crop_name,
        $disease_name,
        $confidence_value
    ]
);


/* =========================================================
   DATABASE RESULT
========================================================= */

if (!$result) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Failed to save detection.",
        "error" => pg_last_error($conn)
    ]);

    exit;
}


/* =========================================================
   GET NEW DETECTION ID
========================================================= */

$row = pg_fetch_assoc($result);

$detection_id = $row['detection_id'];


/* =========================================================
   SUCCESS RESPONSE
========================================================= */

echo json_encode([
    "success" => true,
    "message" => "Detection saved successfully.",
    "detection_id" => $detection_id,
    "user_id" => $user_id,
    "validation_status" => "Pending"
]);

exit;

?>