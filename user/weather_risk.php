<?php

session_start();

/*
|--------------------------------------------------------------------------
| Farmer Login Check
|--------------------------------------------------------------------------
| Only logged-in farmer can use this page.
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];


require_once "../config/db_connect.php";


$result = null;
$error = "";


/*
|--------------------------------------------------------------------------
| Calculate Disease Risk
|--------------------------------------------------------------------------
*/

function calculateRisk($crop, $temperature, $humidity, $rainfall)
{
    $score = 0;


    // General weather conditions
    if ($humidity >= 80) {
        $score += 2;
    } elseif ($humidity >= 65) {
        $score += 1;
    }


    if ($rainfall >= 20) {
        $score += 2;
    } elseif ($rainfall >= 5) {
        $score += 1;
    }


    if ($temperature >= 30) {
        $score += 1;
    }


    // Crop-specific conditions

    if ($crop === "Tomato") {

        if ($humidity >= 75 && $rainfall >= 10) {
            $score += 2;
        }
    }


    if ($crop === "Potato") {

        if (
            $humidity >= 75 &&
            $temperature >= 15 &&
            $temperature <= 25
        ) {
            $score += 2;
        }
    }


    if ($crop === "Grape") {

        if ($humidity >= 75 && $rainfall >= 10) {
            $score += 2;
        }
    }


    if ($crop === "Apple") {

        if ($humidity >= 75 && $rainfall >= 5) {
            $score += 2;
        }
    }


    if ($crop === "Corn") {

        if ($humidity >= 75 && $temperature >= 25) {
            $score += 2;
        }
    }


    // Risk level

    if ($score >= 5) {

        return [
            "level" => "High",
            "message" =>
                "High disease risk. Monitor the crop closely and consider expert advice."
        ];

    } elseif ($score >= 3) {

        return [
            "level" => "Medium",
            "message" =>
                "Moderate disease risk. Monitor the crop and follow preventive measures."
        ];

    } else {

        return [
            "level" => "Low",
            "message" =>
                "Low disease risk under the current weather conditions."
        ];
    }
}



/*
|--------------------------------------------------------------------------
| Form Submission
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    $crop_name =
        trim($_POST["crop_name"] ?? "");


    $district =
        trim($_POST["district"] ?? "");


    $taluka =
        trim($_POST["taluka"] ?? "");



    /*
    |--------------------------------------------------------------------------
    | Validate Input
    |--------------------------------------------------------------------------
    */

    if (
        $crop_name === "" ||
        $district === "" ||
        $taluka === ""
    ) {

        $error =
            "Please select crop, district and taluka.";

    } else {


        /*
        |--------------------------------------------------------------------------
        | 1. GEOCODING
        |--------------------------------------------------------------------------
        |
        | Search only Taluka name.
        | Then accept ONLY Maharashtra + India result.
        |
        */

        $geo_url =
            "https://geocoding-api.open-meteo.com/v1/search?" .
            http_build_query([
                "name"     => $taluka,
                "count"    => 10,
                "language" => "en",
                "format"   => "json"
            ]);


        $geo_response =
            @file_get_contents($geo_url);



        if ($geo_response === false) {

            $error =
                "Unable to connect to location service.";

        } else {


            $geo_data =
                json_decode(
                    $geo_response,
                    true
                );


            $latitude = null;
            $longitude = null;



            /*
            |--------------------------------------------------------------------------
            | Find Maharashtra Location
            |--------------------------------------------------------------------------
            */

            if (
                isset($geo_data["results"]) &&
                is_array($geo_data["results"])
            ) {


                foreach (
                    $geo_data["results"]
                    as $place
                ) {


                    $country =
                        $place["country"] ?? "";


                    $state =
                        $place["admin1"] ?? "";


                    /*
                    |--------------------------------------------------------------------------
                    | ONLY Maharashtra, India
                    |--------------------------------------------------------------------------
                    */

                    if (
                        stripos($country, "India") !== false &&
                        stripos($state, "Maharashtra") !== false
                    ) {


                        $latitude =
                            (float)$place["latitude"];


                        $longitude =
                            (float)$place["longitude"];


                        break;
                    }
                }
            }



            /*
            |--------------------------------------------------------------------------
            | Location Not Found
            |--------------------------------------------------------------------------
            */

            if (
                $latitude === null ||
                $longitude === null
            ) {


                $error =
                    "Could not find " .
                    htmlspecialchars($taluka) .
                    " in Maharashtra. Please select another taluka.";


            } else {


                /*
                |--------------------------------------------------------------------------
                | 2. LIVE WEATHER API
                |--------------------------------------------------------------------------
                */

                $weather_url =
                    "https://api.open-meteo.com/v1/forecast?" .
                    http_build_query([
                        "latitude" =>
                            $latitude,

                        "longitude" =>
                            $longitude,

                        "current" =>
                            "temperature_2m,relative_humidity_2m,precipitation,rain",

                        "temperature_unit" =>
                            "celsius",

                        "precipitation_unit" =>
                            "mm",

                        "timezone" =>
                            "auto"
                    ]);



                $weather_response =
                    @file_get_contents(
                        $weather_url
                    );



                if (
                    $weather_response === false
                ) {


                    $error =
                        "Unable to fetch live weather data.";


                } else {


                    $weather_data =
                        json_decode(
                            $weather_response,
                            true
                        );



                    /*
                    |--------------------------------------------------------------------------
                    | Check Weather Data
                    |--------------------------------------------------------------------------
                    */

                    if (
                        isset(
                            $weather_data["current"]["temperature_2m"]
                        ) &&
                        isset(
                            $weather_data["current"]["relative_humidity_2m"]
                        )
                    ) {


                        $temperature =
                            (float)
                            $weather_data["current"]["temperature_2m"];


                        $humidity =
                            (float)
                            $weather_data["current"]["relative_humidity_2m"];


                        $rainfall =
                            (float)
                            (
                                $weather_data["current"]["precipitation"]
                                ?? 0
                            );



                        /*
                        |--------------------------------------------------------------------------
                        | 3. CALCULATE DISEASE RISK
                        |--------------------------------------------------------------------------
                        */

                        $risk =
                            calculateRisk(
                                $crop_name,
                                $temperature,
                                $humidity,
                                $rainfall
                            );



                        /*
                        |--------------------------------------------------------------------------
                        | 4. SAVE TO DATABASE
                        |--------------------------------------------------------------------------
                        |
                        | IMPORTANT:
                        | Logged-in farmer's actual user_id is saved.
                        |
                        */

                        $insert_query = "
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
                                $1,
                                $2,
                                $3,
                                $4,
                                $5,
                                $6,
                                $7
                            )
                        ";



                        $save_result =
                            pg_query_params(
                                $conn,
                                $insert_query,
                                [
                                    $user_id,
                                    $crop_name,
                                    $temperature,
                                    $humidity,
                                    $rainfall,
                                    $risk["level"],
                                    $risk["message"]
                                ]
                            );



                        /*
                        |--------------------------------------------------------------------------
                        | Check Database Save
                        |--------------------------------------------------------------------------
                        */

                        if ($save_result === false) {

                            $error =
                                "Weather fetched successfully, but database save failed.";

                        } else {


                            /*
                            |--------------------------------------------------------------------------
                            | 5. RESULT
                            |--------------------------------------------------------------------------
                            */

                            $result = [

                                "crop" =>
                                    $crop_name,

                                "district" =>
                                    $district,

                                "taluka" =>
                                    $taluka,

                                "temperature" =>
                                    $temperature,

                                "humidity" =>
                                    $humidity,

                                "rainfall" =>
                                    $rainfall,

                                "risk" =>
                                    $risk["level"],

                                "message" =>
                                    $risk["message"]
                            ];
                        }


                    } else {

                        $error =
                            "Weather data is incomplete.";
                    }
                }
            }
        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Live Weather Disease Risk
</title>


<style>

* {
    box-sizing: border-box;
}


body {

    margin: 0;

    font-family:
        Arial,
        sans-serif;

    background:
        #eef8f1;

    color:
        #172b1a;
}


.container {

    max-width:
        1160px;

    margin:
        35px auto;

    padding:
        0 20px;
}


.card {

    background:
        white;

    border-radius:
        22px;

    padding:
        35px;

    margin-bottom:
        30px;

    box-shadow:
        0 8px 25px
        rgba(0,0,0,0.08);
}


h1 {

    text-align:
        center;

    color:
        #2e7d32;

    margin-bottom:
        10px;
}


.subtitle {

    text-align:
        center;

    color:
        #666;

    margin-bottom:
        30px;
}


label {

    display:
        block;

    font-size:
        18px;

    font-weight:
        bold;

    margin-bottom:
        10px;
}


select,
button {

    width:
        100%;

    padding:
        16px;

    border-radius:
        12px;

    font-size:
        17px;
}


select {

    border:
        1px solid #ccc;

    background:
        white;

    margin-bottom:
        20px;
}


button {

    border:
        none;

    background:
        #2e7d32;

    color:
        white;

    font-weight:
        bold;

    cursor:
        pointer;

    margin-top:
        10px;

    transition:
        0.2s;
}


button:hover {

    background:
        #256628;
}


.location-grid {

    display:
        grid;

    grid-template-columns:
        1fr 1fr;

    gap:
        20px;
}


.error {

    background:
        #ffecec;

    color:
        #b00020;

    padding:
        15px;

    border-radius:
        10px;

    margin-bottom:
        20px;

    font-weight:
        bold;
}


.success {

    background:
        #edf8e8;

    color:
        #256628;

    padding:
        15px;

    border-radius:
        10px;

    margin-top:
        25px;

    text-align:
        center;

    font-weight:
        bold;
}


.result-title {

    text-align:
        center;

    color:
        #2e7d32;

    font-size:
        32px;

    margin-bottom:
        10px;
}


.location {

    text-align:
        center;

    color:
        #2e7d32;

    font-size:
        20px;

    font-weight:
        bold;

    margin-bottom:
        25px;
}


.risk {

    text-align:
        center;

    font-size:
        48px;

    font-weight:
        bold;

    margin:
        30px 0;
}


.risk-high {

    color:
        #d32f2f;
}


.risk-medium {

    color:
        #f57c00;
}


.risk-low {

    color:
        #2e7d32;
}


.message {

    background:
        #f3f8e9;

    padding:
        25px;

    border-radius:
        15px;

    text-align:
        center;

    font-size:
        19px;

    margin-bottom:
        25px;
}


.weather-grid {

    display:
        grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap:
        20px;
}


.weather-box {

    background:
        #f5faf6;

    padding:
        25px;

    border-radius:
        16px;

    text-align:
        center;
}


.weather-icon {

    font-size:
        35px;
}


.weather-value {

    font-size:
        30px;

    font-weight:
        bold;

    color:
        #2e7d32;

    margin-top:
        10px;
}


.back {

    display:
        inline-block;

    margin-top:
        20px;

    color:
        #2e7d32;

    text-decoration:
        none;

    font-weight:
        bold;
}


.user-info {

    text-align:
        center;

    color:
        #666;

    font-size:
        14px;

    margin-top:
        -20px;

    margin-bottom:
        25px;
}


@media(max-width:700px) {

    .location-grid,
    .weather-grid {

        grid-template-columns:
            1fr;
    }


    .card {

        padding:
            22px;
    }


    .risk {

        font-size:
            38px;
    }

}

</style>

</head>


<body>


<div class="container">


<!-- =====================================================
     INPUT CARD
===================================================== -->

<div class="card">


<h1>
    🌱 Live Weather Disease Risk
</h1>


<div class="subtitle">

    Check crop disease risk using your
    Taluka's live weather conditions

</div>


<div class="user-info">

    👨‍🌾 Farmer ID:
    <?php echo htmlspecialchars($user_id); ?>

</div>


<?php if ($error !== ""): ?>

<div class="error">

    ⚠️

    <?php
    echo htmlspecialchars($error);
    ?>

</div>

<?php endif; ?>


<form method="POST">


<!-- =====================================================
     CROP
===================================================== -->

<label>
    🌱 Select Crop
</label>


<select
    name="crop_name"
    required
>


<option value="">
    -- Select Crop --
</option>


<option
    value="Tomato"
    <?php
    echo
    (($_POST["crop_name"] ?? "") === "Tomato")
    ? "selected"
    : "";
    ?>
>
    Tomato
</option>


<option
    value="Potato"
    <?php
    echo
    (($_POST["crop_name"] ?? "") === "Potato")
    ? "selected"
    : "";
    ?>
>
    Potato
</option>


<option
    value="Grape"
    <?php
    echo
    (($_POST["crop_name"] ?? "") === "Grape")
    ? "selected"
    : "";
    ?>
>
    Grape
</option>


<option
    value="Apple"
    <?php
    echo
    (($_POST["crop_name"] ?? "") === "Apple")
    ? "selected"
    : "";
    ?>
>
    Apple
</option>


<option
    value="Corn"
    <?php
    echo
    (($_POST["crop_name"] ?? "") === "Corn")
    ? "selected"
    : "";
    ?>
>
    Corn
</option>


</select>



<!-- =====================================================
     DISTRICT + TALUKA
===================================================== -->

<div class="location-grid">


<div>


<label>
    🏛️ District
</label>


<select
    name="district"
    id="district"
    required
>


<option value="">
    -- Select District --
</option>


<option
    value="Ahmednagar"
    <?php
    echo
    (($_POST["district"] ?? "") === "Ahmednagar")
    ? "selected"
    : "";
    ?>
>
    Ahmednagar
</option>


<option
    value="Pune"
    <?php
    echo
    (($_POST["district"] ?? "") === "Pune")
    ? "selected"
    : "";
    ?>
>
    Pune
</option>


<option
    value="Nashik"
    <?php
    echo
    (($_POST["district"] ?? "") === "Nashik")
    ? "selected"
    : "";
    ?>
>
    Nashik
</option>


<option
    value="Aurangabad"
    <?php
    echo
    (($_POST["district"] ?? "") === "Aurangabad")
    ? "selected"
    : "";
    ?>
>
    Aurangabad
</option>


<option
    value="Solapur"
    <?php
    echo
    (($_POST["district"] ?? "") === "Solapur")
    ? "selected"
    : "";
    ?>
>
    Solapur
</option>


</select>

</div>



<div>


<label>
    📍 Taluka
</label>


<select
    name="taluka"
    id="taluka"
    required
>


<option value="">
    -- Select Taluka --
</option>


</select>

</div>


</div>



<!-- BUTTON -->

<button type="submit">

    🌦️ Get Live Weather & Check Risk

</button>


</form>


<a
    href="view_services.php"
    class="back"
>

    ← Back to Services

</a>


</div>



<!-- =====================================================
     RESULT CARD
===================================================== -->

<?php if ($result): ?>


<div class="card">


<h2 class="result-title">

    🌱

    <?php
    echo htmlspecialchars(
        $result["crop"]
    );
    ?>

    Disease Risk

</h2>


<div class="location">

    📍

    <?php
    echo htmlspecialchars(
        $result["taluka"]
    );
    ?>,

    <?php
    echo htmlspecialchars(
        $result["district"]
    );
    ?>,
    Maharashtra

</div>



<?php

$risk_class = "risk-low";
$risk_icon  = "🟢";


if ($result["risk"] === "High") {

    $risk_class =
        "risk-high";

    $risk_icon =
        "🔴";

} elseif ($result["risk"] === "Medium") {

    $risk_class =
        "risk-medium";

    $risk_icon =
        "🟡";
}

?>



<div
    class="risk <?php echo $risk_class; ?>"
>

    <?php
    echo $risk_icon;
    ?>

    <?php
    echo htmlspecialchars(
        $result["risk"]
    );
    ?>

    Risk

</div>



<div class="message">

    <?php
    echo htmlspecialchars(
        $result["message"]
    );
    ?>

</div>



<!-- =====================================================
     WEATHER CARDS
===================================================== -->

<div class="weather-grid">


<!-- Temperature -->

<div class="weather-box">

    <div class="weather-icon">
        🌡️
    </div>

    <div>
        Temperature
    </div>

    <div class="weather-value">

        <?php
        echo htmlspecialchars(
            $result["temperature"]
        );
        ?>°C

    </div>

</div>



<!-- Humidity -->

<div class="weather-box">

    <div class="weather-icon">
        💧
    </div>

    <div>
        Humidity
    </div>

    <div class="weather-value">

        <?php
        echo htmlspecialchars(
            $result["humidity"]
        );
        ?>%

    </div>

</div>



<!-- Rainfall -->

<div class="weather-box">

    <div class="weather-icon">
        🌧️
    </div>

    <div>
        Rainfall
    </div>

    <div class="weather-value">

        <?php
        echo htmlspecialchars(
            $result["rainfall"]
        );
        ?> mm

    </div>

</div>


</div>



<div class="success">

    ✅ Live weather fetched and disease risk
    saved successfully for Farmer ID
    <?php echo htmlspecialchars($user_id); ?>.

</div>


</div>


<?php endif; ?>


</div>



<!-- =====================================================
     TALUKA DATA
===================================================== -->

<script>


const talukas = {


    "Ahmednagar": [

        "Ahmednagar",
        "Akole",
        "Jamkhed",
        "Karjat",
        "Kopargaon",
        "Nagar",
        "Nevasa",
        "Parner",
        "Pathardi",
        "Rahata",
        "Rahuri",
        "Sangamner",
        "Shevgaon",
        "Shrigonda",
        "Shrirampur"

    ],



    "Pune": [

        "Pune",
        "Haveli",
        "Mulshi",
        "Maval",
        "Khed",
        "Shirur",
        "Baramati",
        "Daund",
        "Indapur",
        "Junnar",
        "Ambegaon",
        "Purandar",
        "Bhor",
        "Velhe"

    ],



    "Nashik": [

        "Nashik",
        "Dindori",
        "Igatpuri",
        "Kalwan",
        "Malegaon",
        "Nandgaon",
        "Niphad",
        "Peint",
        "Sinnar",
        "Trimbakeshwar",
        "Yeola",
        "Chandwad",
        "Deola",
        "Baglan"

    ],



    "Aurangabad": [

        "Aurangabad",
        "Kannad",
        "Sillod",
        "Vaijapur",
        "Gangapur",
        "Paithan",
        "Phulambri",
        "Khultabad",
        "Soegaon"

    ],



    "Solapur": [

        "Solapur North",
        "Solapur South",
        "Akkalkot",
        "Barshi",
        "Karmala",
        "Madha",
        "Malshiras",
        "Mangalwedha",
        "Mohol",
        "Pandharpur",
        "Sangola"

    ]

};



const districtSelect =
    document.getElementById(
        "district"
    );


const talukaSelect =
    document.getElementById(
        "taluka"
    );


const selectedDistrict =
    <?php
    echo json_encode(
        $_POST["district"] ?? ""
    );
    ?>;


const selectedTaluka =
    <?php
    echo json_encode(
        $_POST["taluka"] ?? ""
    );
    ?>;



function loadTalukas(district)
{

    talukaSelect.innerHTML =
        '<option value="">-- Select Taluka --</option>';


    if (!talukas[district]) {

        return;
    }


    talukas[district].forEach(
        function(taluka)
        {


            const option =
                document.createElement(
                    "option"
                );


            option.value =
                taluka;


            option.textContent =
                taluka;


            if (
                taluka === selectedTaluka
            ) {

                option.selected =
                    true;
            }


            talukaSelect.appendChild(
                option
            );

        }
    );
}



districtSelect.addEventListener(
    "change",
    function()
    {

        loadTalukas(
            this.value
        );

    }
);



if (
    selectedDistrict !== ""
) {

    loadTalukas(
        selectedDistrict
    );

}

</script>


</body>

</html>