<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once "../config/db_connect.php";

$result = null;

$crop = "";
$latitude = "";
$longitude = "";
$temperature = "";
$humidity = "";
$rainfall = "";

$error_message = "";
$save_message = "";

function calculateRisk($crop, $temperature, $humidity, $rainfall)
{
    $riskScore = 0;
    $crop = strtolower(trim($crop));

    if ($humidity >= 80) {
        $riskScore += 2;
    } elseif ($humidity >= 65) {
        $riskScore += 1;
    }

    if ($rainfall >= 20) {
        $riskScore += 2;
    } elseif ($rainfall >= 5) {
        $riskScore += 1;
    }

    if ($temperature >= 30) {
        $riskScore += 1;
    }

    if ($crop === "tomato") {
        if ($humidity >= 75 && $rainfall >= 10) {
            $riskScore += 2;
        }
    } elseif ($crop === "potato") {
        if ($humidity >= 75 && $temperature >= 15 && $temperature <= 25) {
            $riskScore += 2;
        }
    } elseif ($crop === "grape") {
        if ($humidity >= 75 && $rainfall >= 10) {
            $riskScore += 2;
        }
    } elseif ($crop === "apple") {
        if ($humidity >= 75 && $rainfall >= 5) {
            $riskScore += 2;
        }
    } elseif ($crop === "corn") {
        if ($humidity >= 75 && $temperature >= 25) {
            $riskScore += 2;
        }
    }

    if ($riskScore >= 5) {
        return [
            "level" => "High",
            "message" => "High disease risk. Monitor the crop closely and consider expert advice."
        ];
    } elseif ($riskScore >= 3) {
        return [
            "level" => "Medium",
            "message" => "Moderate disease risk. Regularly inspect leaves and crop condition."
        ];
    } else {
        return [
            "level" => "Low",
            "message" => "Low disease risk under the current weather conditions."
        ];
    }
}


/* =========================
   LIVE WEATHER API
========================= */

if (isset($_POST["get_weather"])) {

    $crop = trim($_POST["crop_name"] ?? "");
    $latitude = trim($_POST["latitude"] ?? "");
    $longitude = trim($_POST["longitude"] ?? "");

    if ($crop === "" || $latitude === "" || $longitude === "") {

        $error_message = "Please select crop and enter latitude/longitude.";

    } else {

        $lat = floatval($latitude);
        $lon = floatval($longitude);

        if ($lat < -90 || $lat > 90) {

            $error_message = "Invalid latitude.";

        } elseif ($lon < -180 || $lon > 180) {

            $error_message = "Invalid longitude.";

        } else {

            $url = "https://api.open-meteo.com/v1/forecast"
                 . "?latitude=" . urlencode($lat)
                 . "&longitude=" . urlencode($lon)
                 . "&current=temperature_2m,relative_humidity_2m,precipitation,rain"
                 . "&temperature_unit=celsius"
                 . "&precipitation_unit=mm"
                 . "&timezone=auto";

            $response = @file_get_contents($url);

            if ($response === false) {

                $error_message = "Unable to fetch live weather data.";

            } else {

                $data = json_decode($response, true);

                if (
                    !$data ||
                    !isset($data["current"])
                ) {

                    $error_message = "Invalid weather API response.";

                } else {

                    $temperature = $data["current"]["temperature_2m"];
                    $humidity = $data["current"]["relative_humidity_2m"];

                    /*
                     * Open-Meteo current precipitation/rain
                     * is used as current rainfall.
                     */
                    $rainfall = $data["current"]["rain"];

                }
            }
        }
    }
}


/* =========================
   CALCULATE RISK + SAVE
========================= */

if (isset($_POST["calculate_risk"])) {

    $crop = trim($_POST["crop_name"] ?? "");
    $latitude = trim($_POST["latitude"] ?? "");
    $longitude = trim($_POST["longitude"] ?? "");
    $temperature = trim($_POST["temperature"] ?? "");
    $humidity = trim($_POST["humidity"] ?? "");
    $rainfall = trim($_POST["rainfall"] ?? "");

    if (
        $crop === "" ||
        $temperature === "" ||
        $humidity === "" ||
        $rainfall === ""
    ) {

        $error_message = "Please get live weather data first.";

    } else {

        $temperature_value = floatval($temperature);
        $humidity_value = floatval($humidity);
        $rainfall_value = floatval($rainfall);

        if ($humidity_value < 0 || $humidity_value > 100) {

            $error_message = "Invalid humidity value.";

        } elseif ($rainfall_value < 0) {

            $error_message = "Rainfall cannot be negative.";

        } else {

            $result = calculateRisk(
                $crop,
                $temperature_value,
                $humidity_value,
                $rainfall_value
            );


            /* Save to PostgreSQL */

            $query = "
                INSERT INTO disease_risk
                (
                    user_id,
                    crop_name,
                    temperature,
                    humidity,
                    rainfall,
                    risk_level,
                    risk_message
                )
                VALUES
                (
                    NULL,
                    $1,
                    $2,
                    $3,
                    $4,
                    $5,
                    $6
                )
            ";

            $save_result = pg_query_params(
                $conn,
                $query,
                [
                    $crop,
                    $temperature_value,
                    $humidity_value,
                    $rainfall_value,
                    $result["level"],
                    $result["message"]
                ]
            );

            if ($save_result) {

                $save_message = "Weather risk saved successfully.";

            } else {

                $save_message = "Risk calculated, but database save failed.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Live Weather Disease Risk</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f4f7f5;
    margin: 0;
    padding: 30px;
}

.container {
    max-width: 850px;
    margin: auto;
}

.card {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

h1 {
    text-align: center;
    color: #176b35;
}

label {
    font-weight: bold;
    display: block;
    margin-top: 15px;
}

input,
select {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #ccc;
    border-radius: 7px;
    box-sizing: border-box;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 20px;
    border: none;
    border-radius: 7px;
    background: #198754;
    color: white;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #146c43;
}

.weather-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-top: 20px;
}

.weather-box {
    background: #eef8f1;
    padding: 20px;
    text-align: center;
    border-radius: 10px;
}

.weather-box strong {
    display: block;
    font-size: 24px;
    color: #176b35;
}

.success {
    background: #d1e7dd;
    color: #0f5132;
    padding: 12px;
    border-radius: 7px;
}

.error {
    background: #f8d7da;
    color: #842029;
    padding: 12px;
    border-radius: 7px;
}

.risk {
    text-align: center;
    padding: 20px;
    border-radius: 10px;
    background: #fff3cd;
}

.risk h2 {
    margin: 0;
}

.back {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #176b35;
    text-decoration: none;
    font-weight: bold;
}

</style>

</head>


<body>

<div class="container">

<h1>🌦️ Live Weather Disease Risk</h1>


<div class="card">

<form method="POST">

<label>Select Crop</label>

<select name="crop_name" required>

<option value="">-- Select Crop --</option>

<option value="Tomato"
<?php if ($crop === "Tomato") echo "selected"; ?>>
Tomato
</option>

<option value="Potato"
<?php if ($crop === "Potato") echo "selected"; ?>>
Potato
</option>

<option value="Grape"
<?php if ($crop === "Grape") echo "selected"; ?>>
Grape
</option>

<option value="Apple"
<?php if ($crop === "Apple") echo "selected"; ?>>
Apple
</option>

<option value="Corn"
<?php if ($crop === "Corn") echo "selected"; ?>>
Corn
</option>

</select>


<label>Latitude</label>

<input
    type="number"
    step="any"
    name="latitude"
    value="<?php echo htmlspecialchars($latitude); ?>"
    placeholder="Example: 19.08"
    required
>


<label>Longitude</label>

<input
    type="number"
    step="any"
    name="longitude"
    value="<?php echo htmlspecialchars($longitude); ?>"
    placeholder="Example: 74.73"
    required
>


<button type="submit" name="get_weather">
    🌤️ Get Live Weather
</button>


<?php if ($temperature !== "" && $humidity !== ""): ?>

<div class="weather-grid">

<div class="weather-box">
    🌡️
    <strong>
        <?php echo htmlspecialchars($temperature); ?>°C
    </strong>
    Temperature
</div>

<div class="weather-box">
    💧
    <strong>
        <?php echo htmlspecialchars($humidity); ?>%
    </strong>
    Humidity
</div>

<div class="weather-box">
    🌧️
    <strong>
        <?php echo htmlspecialchars($rainfall); ?> mm
    </strong>
    Rain
</div>

</div>


<!-- Hidden weather values -->

<input
    type="hidden"
    name="temperature"
    value="<?php echo htmlspecialchars($temperature); ?>"
>

<input
    type="hidden"
    name="humidity"
    value="<?php echo htmlspecialchars($humidity); ?>"
>

<input
    type="hidden"
    name="rainfall"
    value="<?php echo htmlspecialchars($rainfall); ?>"
>


<button type="submit" name="calculate_risk">
    🔍 Calculate Disease Risk
</button>

<?php endif; ?>

</form>

</div>


<?php if ($error_message !== ""): ?>

<div class="card error">
    ❌ <?php echo htmlspecialchars($error_message); ?>
</div>

<?php endif; ?>


<?php if ($save_message !== ""): ?>

<div class="card success">
    ✅ <?php echo htmlspecialchars($save_message); ?>
</div>

<?php endif; ?>


<?php if ($result !== null): ?>

<div class="card">

<div class="risk">

<h2>
    🌱 <?php echo htmlspecialchars($crop); ?> Disease Risk
</h2>

<h2>
    <?php echo htmlspecialchars($result["level"]); ?> Risk
</h2>

<p>
    <?php echo htmlspecialchars($result["message"]); ?>
</p>

</div>

</div>

<?php endif; ?>


<a class="back"
   href="view_services.php">
   ← Back to Services
</a>

</div>

</body>

</html>