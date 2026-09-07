<?php

session_start();

require_once "../config/db_connect.php";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");
    exit;
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>AI Crop Disease Detection</title>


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

            padding: 0;

            color: #222;

        }


        /* =================================================
           MAIN CONTAINER
        ================================================= */

        .container {

            width: 90%;

            max-width: 750px;

            margin: 40px auto;

            background: white;

            padding: 30px;

            border-radius: 15px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.10);

            text-align: center;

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
           TITLE
        ================================================= */

        h1 {

            color: #2e7d32;

            margin-bottom: 10px;

        }


        .subtitle {

            color: #666;

            margin-bottom: 25px;

        }


        /* =================================================
           UPLOAD BOX
        ================================================= */

        .upload-box {

            border: 2px dashed #4caf50;

            padding: 30px;

            border-radius: 12px;

            margin: 20px 0;

        }


        input[type="file"] {

            margin: 15px;

        }


        /* =================================================
           SELECT
        ================================================= */

        select {

            padding: 10px 14px;

            margin: 10px;

            border-radius: 8px;

            border: 1px solid #aaa;

            font-size: 15px;

            background: white;

        }


        /* =================================================
           BUTTON
        ================================================= */

        button {

            background: #2e7d32;

            color: white;

            border: none;

            padding: 12px 25px;

            border-radius: 8px;

            cursor: pointer;

            font-size: 16px;

            font-weight: bold;

        }


        button:hover {

            background: #1b5e20;

        }


        /* =================================================
           LANGUAGE BOX
        ================================================= */

        .language-box {

            background: #f1f8e9;

            border-radius: 10px;

            padding: 15px;

            margin: 20px 0;

        }


        .language-box label {

            display: block;

            font-weight: bold;

            color: #2e7d32;

            margin-bottom: 8px;

        }


        .language-box select {

            margin: 0;

            min-width: 200px;

        }


        /* =================================================
           RESULT
        ================================================= */

        #result {

            margin-top: 25px;

            padding: 20px;

            border-radius: 10px;

            background: #f1f8e9;

            display: none;

        }


        .disease {

            font-size: 24px;

            font-weight: bold;

            color: #2e7d32;

        }


        .confidence {

            margin-top: 10px;

            font-size: 18px;

        }


        .error {

            color: #c62828;

            font-weight: bold;

        }


        .warning {

            color: #c62828;

            font-size: 22px;

            font-weight: bold;

        }


        /* =================================================
           ADVISORY
        ================================================= */

        .advisory {

            text-align: left;

            margin-top: 15px;

        }


        .advisory h3 {

            color: #2e7d32;

            font-size: 21px;

        }


        .advisory li {

            margin-bottom: 9px;

            line-height: 1.4;

        }


        .success-message {

            color: #2e7d32;

            font-weight: bold;

            margin-top: 20px;

        }


        /* =================================================
           RESPONSIVE
        ================================================= */

        @media (max-width: 600px) {

            .container {

                width: 94%;

                padding: 20px;

                margin: 20px auto;

            }


            h1 {

                font-size: 26px;

            }


            .upload-box {

                padding: 20px 10px;

            }

        }

    </style>

</head>


<body>


<div class="container">


    <!-- =================================================
         BACK
    ================================================== -->

    <a
        href="view_services.php"
        class="back-button"
    >
        ← Back to Services
    </a>


    <!-- =================================================
         TITLE
    ================================================== -->

    <h1>
        🌱 AI Crop Disease Detection
    </h1>


    <p class="subtitle">
        Upload a crop leaf image and let AI analyze it.
    </p>


    <!-- =================================================
         UPLOAD SECTION
    ================================================== -->

    <div class="upload-box">


        <!-- CROP -->

        <label for="cropName">

            <strong>
                Select Crop:
            </strong>

        </label>


        <select id="cropName">


            <option value="">
                Select Crop
            </option>


            <option value="Grape">
                Grape
            </option>


            <option value="Tomato">
                Tomato
            </option>


            <option value="Potato">
                Potato
            </option>


            <option value="Apple">
                Apple
            </option>


            <option value="Corn">
                Corn
            </option>


            <option value="Other">
                Other
            </option>


        </select>


        <br>


        <!-- IMAGE -->

        <input
            type="file"
            id="leafImage"
            accept="image/*"
        >


        <br><br>


        <!-- BUTTON -->

        <button onclick="detectDisease()">

            🔍 Detect Disease

        </button>


    </div>


    <!-- =================================================
         LANGUAGE SELECTOR
    ================================================== -->

    <div class="language-box">


        <label for="language">

            🌐 Advisory Language

        </label>


        <select id="language">

            <option value="en">
                English
            </option>

            <option value="mr">
                मराठी
            </option>

            <option value="hi">
                हिंदी
            </option>

        </select>


    </div>


    <!-- =================================================
         RESULT
    ================================================== -->

    <div id="result"></div>


</div>


<script>


/* =========================================================
   MULTILINGUAL ADVISORY FUNCTION
========================================================= */

function getAdvisory(disease, language) {

    const d = disease.toLowerCase();


    /* =====================================================
       HEALTHY
    ===================================================== */

    if (d.includes("healthy")) {

        if (language === "mr") {

            return `
                <strong>💚 पिक निरोगी दिसत आहे</strong>

                <ul>

                    <li>
                        नियमितपणे शेताची पाहणी करा.
                    </li>

                    <li>
                        योग्य सिंचन व्यवस्थापन ठेवा.
                    </li>

                    <li>
                        शेत स्वच्छ आणि तणमुक्त ठेवा.
                    </li>

                    <li>
                        नवीन लक्षणांसाठी पाने नियमित तपासा.
                    </li>

                </ul>
            `;

        }


        if (language === "hi") {

            return `
                <strong>💚 पौधा स्वस्थ दिखाई दे रहा है</strong>

                <ul>

                    <li>
                        खेत की नियमित निगरानी करें।
                    </li>

                    <li>
                        उचित सिंचाई व्यवस्था बनाए रखें।
                    </li>

                    <li>
                        खेत को साफ और खरपतवार मुक्त रखें।
                    </li>

                    <li>
                        नए लक्षणों के लिए पत्तियों की जांच करें।
                    </li>

                </ul>
            `;

        }


        return `
            <strong>💚 Plant appears healthy</strong>

            <ul>

                <li>
                    Continue regular field monitoring.
                </li>

                <li>
                    Maintain proper irrigation.
                </li>

                <li>
                    Keep the field clean and weed-free.
                </li>

                <li>
                    Check leaves regularly for new symptoms.
                </li>

            </ul>
        `;
    }


    /* =====================================================
       TOMATO EARLY BLIGHT
    ===================================================== */

    if (
        d.includes("tomato") &&
        d.includes("early blight")
    ) {

        if (language === "mr") {

            return `
                <strong>
                    ⚠️ टोमॅटो अर्ली ब्लाइट आढळला
                </strong>

                <ul>

                    <li>
                        जास्त बाधित खालची पाने काढून टाका.
                    </li>

                    <li>
                        झाडांमध्ये योग्य अंतर ठेवा.
                    </li>

                    <li>
                        पानांवर थेट पाणी पडणे टाळा.
                    </li>

                    <li>
                        बाधित झाडांचा कचरा निरोगी झाडांपासून दूर ठेवा.
                    </li>

                    <li>
                        आसपासच्या टोमॅटोच्या झाडांची नियमित पाहणी करा.
                    </li>

                    <li>
                        योग्य उपचारासाठी कृषी तज्ज्ञांचा सल्ला घ्या.
                    </li>

                </ul>
            `;

        }


        if (language === "hi") {

            return `
                <strong>
                    ⚠️ टमाटर अर्ली ब्लाइट पाया गया
                </strong>

                <ul>

                    <li>
                        अधिक प्रभावित निचली पत्तियों को हटा दें।
                    </li>

                    <li>
                        पौधों के बीच उचित दूरी रखें।
                    </li>

                    <li>
                        पत्तियों पर सीधे पानी गिरने से बचें।
                    </li>

                    <li>
                        संक्रमित पौधों का कचरा स्वस्थ पौधों से दूर रखें।
                    </li>

                    <li>
                        आसपास के टमाटर पौधों की नियमित जांच करें।
                    </li>

                    <li>
                        उचित उपचार के लिए कृषि विशेषज्ञ से सलाह लें।
                    </li>

                </ul>
            `;

        }


        return `
            <strong>
                ⚠️ Tomato Early Blight detected
            </strong>

            <ul>

                <li>
                    Remove severely affected lower leaves.
                </li>

                <li>
                    Maintain proper plant spacing.
                </li>

                <li>
                    Avoid water splashing onto leaves.
                </li>

                <li>
                    Keep infected plant debris away from healthy plants.
                </li>

                <li>
                    Monitor nearby tomato plants.
                </li>

                <li>
                    Consult an agriculture expert for appropriate treatment.
                </li>

            </ul>
        `;
    }


    /* =====================================================
       TOMATO LATE BLIGHT
    ===================================================== */

    if (
        d.includes("tomato") &&
        d.includes("late blight")
    ) {

        if (language === "mr") {

            return `
                <strong>
                    🚨 टोमॅटो लेट ब्लाइट आढळला
                </strong>

                <ul>

                    <li>
                        बाधित पाने आणि झाडाचे भाग काढून टाका.
                    </li>

                    <li>
                        अनावश्यक पाणी पानांवर पडू देऊ नका.
                    </li>

                    <li>
                        झाडांमध्ये हवा खेळती राहील याची काळजी घ्या.
                    </li>

                    <li>
                        बाधित कचरा शेतातून दूर करा.
                    </li>

                    <li>
                        आसपासच्या झाडांवर रोगाचा प्रसार तपासा.
                    </li>

                    <li>
                        कृषी तज्ज्ञांचा सल्ला घ्या.
                    </li>

                </ul>
            `;

        }


        if (language === "hi") {

            return `
                <strong>
                    🚨 टमाटर लेट ब्लाइट पाया गया
                </strong>

                <ul>

                    <li>
                        संक्रमित पत्तियों और पौधों के हिस्सों को हटाएं।
                    </li>

                    <li>
                        पत्तियों पर अनावश्यक पानी न डालें।
                    </li>

                    <li>
                        पौधों के बीच हवा का उचित प्रवाह रखें।
                    </li>

                    <li>
                        संक्रमित पौधों का कचरा खेत से दूर करें।
                    </li>

                    <li>
                        आसपास के पौधों में रोग के फैलाव की जांच करें।
                    </li>

                    <li>
                        कृषि विशेषज्ञ से सलाह लें।
                    </li>

                </ul>
            `;

        }


        return `
            <strong>
                🚨 Tomato Late Blight detected
            </strong>

            <ul>

                <li>
                    Remove severely infected leaves and plant parts.
                </li>

                <li>
                    Avoid unnecessary overhead irrigation.
                </li>

                <li>
                    Improve air circulation.
                </li>

                <li>
                    Remove infected plant debris.
                </li>

                <li>
                    Monitor nearby plants for rapid spread.
                </li>

                <li>
                    Consult an agriculture expert.
                </li>

            </ul>
        `;
    }


    /* =====================================================
       POTATO EARLY BLIGHT
    ===================================================== */

    if (
        d.includes("potato") &&
        d.includes("early blight")
    ) {

        if (language === "mr") {

            return `
                <strong>
                    ⚠️ बटाटा अर्ली ब्लाइट आढळला
                </strong>

                <ul>

                    <li>
                        जास्त बाधित पाने काढून टाका.
                    </li>

                    <li>
                        अनावश्यक पाणी पानांवर पडू देऊ नका.
                    </li>

                    <li>
                        झाडांमध्ये योग्य अंतर ठेवा.
                    </li>

                    <li>
                        बाधित कचरा शेतातून दूर करा.
                    </li>

                    <li>
                        बटाट्याच्या झाडांची नियमित पाहणी करा.
                    </li>

                    <li>
                        कृषी तज्ज्ञांचा सल्ला घ्या.
                    </li>

                </ul>
            `;

        }


        if (language === "hi") {

            return `
                <strong>
                    ⚠️ आलू अर्ली ब्लाइट पाया गया
                </strong>

                <ul>

                    <li>
                        अधिक प्रभावित पत्तियों को हटा दें।
                    </li>

                    <li>
                        पत्तियों पर अनावश्यक पानी न डालें।
                    </li>

                    <li>
                        पौधों के बीच उचित दूरी रखें।
                    </li>

                    <li>
                        संक्रमित कचरे को खेत से दूर करें।
                    </li>

                    <li>
                        आलू के पौधों की नियमित जांच करें।
                    </li>

                    <li>
                        कृषि विशेषज्ञ से सलाह लें।
                    </li>

                </ul>
            `;

        }


        return `
            <strong>
                ⚠️ Potato Early Blight detected
            </strong>

            <ul>

                <li>
                    Remove severely infected leaves where practical.
                </li>

                <li>
                    Avoid unnecessary overhead irrigation.
                </li>

                <li>
                    Maintain proper spacing and air circulation.
                </li>

                <li>
                    Remove infected plant debris from the field.
                </li>

                <li>
                    Monitor nearby potato plants regularly.
                </li>

                <li>
                    Consult a local agriculture expert.
                </li>

            </ul>
        `;
    }


    /* =====================================================
       POTATO LATE BLIGHT
    ===================================================== */

    if (
        d.includes("potato") &&
        d.includes("late blight")
    ) {

        if (language === "mr") {

            return `
                <strong>
                    🚨 बटाटा लेट ब्लाइट आढळला
                </strong>

                <ul>

                    <li>
                        जास्त बाधित पाने आणि झाडाचे भाग काढा.
                    </li>

                    <li>
                        पानांवर जास्त वेळ ओलावा राहू देऊ नका.
                    </li>

                    <li>
                        शेतातील पाण्याचा निचरा योग्य ठेवा.
                    </li>

                    <li>
                        बाधित कचरा शेतातून दूर करा.
                    </li>

                    <li>
                        आसपासच्या झाडांची नियमित पाहणी करा.
                    </li>

                    <li>
                        कृषी तज्ज्ञांचा त्वरित सल्ला घ्या.
                    </li>

                </ul>
            `;

        }


        if (language === "hi") {

            return `
                <strong>
                    🚨 आलू लेट ब्लाइट पाया गया
                </strong>

                <ul>

                    <li>
                        संक्रमित पत्तियों और पौधों के हिस्सों को हटाएं।
                    </li>

                    <li>
                        पत्तियों पर लंबे समय तक नमी न रहने दें।
                    </li>

                    <li>
                        खेत में उचित जल निकासी रखें।
                    </li>

                    <li>
                        संक्रमित पौधों का कचरा हटाएं।
                    </li>

                    <li>
                        आसपास के पौधों की नियमित जांच करें।
                    </li>

                    <li>
                        कृषि विशेषज्ञ से तुरंत सलाह लें।
                    </li>

                </ul>
            `;

        }


        return `
            <strong>
                🚨 Potato Late Blight detected
            </strong>

            <ul>

                <li>
                    Remove severely infected plant parts.
                </li>

                <li>
                    Avoid prolonged leaf wetness.
                </li>

                <li>
                    Improve field drainage and ventilation.
                </li>

                <li>
                    Remove infected plant material.
                </li>

                <li>
                    Monitor surrounding plants closely.
                </li>

                <li>
                    Consult an agriculture expert promptly.
                </li>

            </ul>
        `;
    }


    /* =====================================================
       POWDERY MILDEW
    ===================================================== */

    if (d.includes("powdery mildew")) {

        if (language === "mr") {

            return `
                <strong>
                    ⚠️ पावडरी मिल्ड्यू आढळला
                </strong>

                <ul>

                    <li>
                        जास्त बाधित झाडाचे भाग काढा.
                    </li>

                    <li>
                        झाडांमध्ये हवा खेळती राहू द्या.
                    </li>

                    <li>
                        झाडांची जास्त गर्दी टाळा.
                    </li>

                    <li>
                        नवीन वाढीची नियमित पाहणी करा.
                    </li>

                    <li>
                        कृषी तज्ज्ञांचा सल्ला घ्या.
                    </li>

                </ul>
            `;

        }


        if (language === "hi") {

            return `
                <strong>
                    ⚠️ पाउडरी मिल्ड्यू पाया गया
                </strong>

                <ul>

                    <li>
                        अधिक प्रभावित पौधों के हिस्से हटाएं।
                    </li>

                    <li>
                        पौधों के बीच हवा का उचित प्रवाह रखें।
                    </li>

                    <li>
                        पौधों की अधिक भीड़ से बचें।
                    </li>

                    <li>
                        नई वृद्धि की नियमित जांच करें।
                    </li>

                    <li>
                        कृषि विशेषज्ञ से सलाह लें।
                    </li>

                </ul>
            `;

        }


        return `
            <strong>
                ⚠️ Powdery Mildew detected
            </strong>

            <ul>

                <li>
                    Remove severely affected plant parts.
                </li>

                <li>
                    Improve air circulation.
                </li>

                <li>
                    Avoid excessive plant crowding.
                </li>

                <li>
                    Monitor new growth regularly.
                </li>

                <li>
                    Consult an agriculture expert.
                </li>

            </ul>
        `;
    }


    /* =====================================================
       GENERAL DISEASE
    ===================================================== */

    if (language === "mr") {

        return `
            <strong>
                🔎 पुढील तपासणी आवश्यक
            </strong>

            <ul>

                <li>
                    बाधित पिकाची नियमित पाहणी करा.
                </li>

                <li>
                    जास्त खराब झालेले भाग योग्य पद्धतीने काढा.
                </li>

                <li>
                    शेताची स्वच्छता आणि स्वच्छता व्यवस्था ठेवा.
                </li>

                <li>
                    अनावश्यक पाणी पानांवर पडू देऊ नका.
                </li>

                <li>
                    उपचार करण्यापूर्वी कृषी तज्ज्ञांचा सल्ला घ्या.
                </li>

            </ul>
        `;

    }


    if (language === "hi") {

        return `
            <strong>
                🔎 आगे की जांच आवश्यक है
            </strong>

            <ul>

                <li>
                    प्रभावित फसल की नियमित निगरानी करें।
                </li>

                <li>
                    अधिक क्षतिग्रस्त हिस्सों को उचित तरीके से हटाएं।
                </li>

                <li>
                    खेत की स्वच्छता बनाए रखें।
                </li>

                <li>
                    पत्तियों पर अनावश्यक पानी न डालें।
                </li>

                <li>
                    उपचार से पहले कृषि विशेषज्ञ से सलाह लें।
                </li>

            </ul>
        `;

    }


    return `
        <strong>
            🔎 Further inspection recommended
        </strong>

        <ul>

            <li>
                Monitor the affected crop closely.
            </li>

            <li>
                Remove severely damaged plant parts where appropriate.
            </li>

            <li>
                Maintain good field hygiene.
            </li>

            <li>
                Avoid unnecessary overhead irrigation.
            </li>

            <li>
                Consult a local agriculture expert before treatment.
            </li>

        </ul>
    `;

}


/* =========================================================
   DETECT DISEASE
========================================================= */

async function detectDisease() {


    const fileInput =
        document.getElementById("leafImage");


    const cropSelect =
        document.getElementById("cropName");


    const languageSelect =
        document.getElementById("language");


    const result =
        document.getElementById("result");


    /* =====================================================
       CHECK CROP
    ===================================================== */

    if (cropSelect.value === "") {

        result.style.display = "block";

        result.innerHTML = `

            <p class="error">

                ⚠️ Please select a crop first.

            </p>

        `;

        return;

    }


    /* =====================================================
       CHECK IMAGE
    ===================================================== */

    if (!fileInput.files.length) {

        result.style.display = "block";

        result.innerHTML = `

            <p class="error">

                ⚠️ Please select a leaf image first.

            </p>

        `;

        return;

    }


    const file =
        fileInput.files[0];


    const selectedCrop =
        cropSelect.value;


    const selectedLanguage =
        languageSelect.value;


    /* =====================================================
       FORM DATA
    ===================================================== */

    const formData =
        new FormData();


    formData.append(
        "file",
        file
    );


    formData.append(
        "crop_name",
        selectedCrop
    );


    /* =====================================================
       LOADING
    ===================================================== */

    result.style.display = "block";


    result.innerHTML = `

        🤖 AI is analyzing the image...

        <br><br>

        Please wait.

    `;


    try {


        /* =================================================
           CALL PYTHON AI
        ================================================= */

        const response =
            await fetch(
                "http://localhost:8000/predict",
                {
                    method: "POST",
                    body: formData
                }
            );


        if (!response.ok) {

            throw new Error(
                "AI server returned HTTP " +
                response.status
            );

        }


        /* =================================================
           JSON
        ================================================= */

        const data =
            await response.json();


        /* =================================================
           AI ERROR
        ================================================= */

        if (!data.success) {

            result.innerHTML = `

                <p class="error">

                    ❌
                    ${data.error ||
                    "AI prediction failed."}

                </p>

            `;

            return;

        }


        /* =================================================
           CONFIDENCE
        ================================================= */

        const confidence =
            Number(data.confidence);


        /* =================================================
           LOW CONFIDENCE
        ================================================= */

        if (confidence < 70) {

            result.innerHTML = `

                <div class="warning">

                    ⚠️ Image Could Not Be Reliably Identified

                </div>


                <p>

                    Selected Crop:

                    <strong>
                        ${selectedCrop}
                    </strong>

                </p>


                <p>

                    AI Prediction:

                    <strong>
                        ${data.disease}
                    </strong>

                </p>


                <p>

                    Confidence:

                    <strong>
                        ${data.confidence}%
                    </strong>

                </p>


                <p>

                    The AI is not confident enough
                    about this image.

                </p>


                <p>

                    Please upload a clear

                    <strong>
                        ${selectedCrop}
                    </strong>

                    leaf image.

                </p>

            `;

            return;

        }


        /* =================================================
           SAVE DETECTION
        ================================================= */

        const saveData =
            new FormData();


        saveData.append(
            "disease_name",
            data.disease
        );


        saveData.append(
            "confidence",
            data.confidence
        );


        saveData.append(
            "image_path",
            file.name
        );


        saveData.append(
            "crop_name",
            selectedCrop
        );


        const saveResponse =
            await fetch(
                "save_detection.php",
                {
                    method: "POST",
                    body: saveData
                }
            );


        let saveResult = {};


        try {

            saveResult =
                await saveResponse.json();

        } catch (e) {

            console.warn(
                "Save response was not JSON."
            );

        }


        /* =================================================
           ADVISORY
        ================================================= */

        const advisory =
            getAdvisory(
                data.disease,
                selectedLanguage
            );


        /* =================================================
           LANGUAGE NAME
        ================================================= */

        let languageName = "English";


        if (selectedLanguage === "mr") {

            languageName = "मराठी";

        }


        if (selectedLanguage === "hi") {

            languageName = "हिंदी";

        }


        /* =================================================
           FINAL RESULT
        ================================================= */

        result.innerHTML = `

            <div class="disease">

                🌿
                ${data.disease}

            </div>


            <div class="confidence">

                Crop:

                <strong>
                    ${selectedCrop}
                </strong>

            </div>


            <div class="confidence">

                Confidence:

                <strong>
                    ${data.confidence}%
                </strong>

            </div>


            <hr>


            <div class="advisory">

                <h3>

                    💡 Advisory
                    (${languageName})

                </h3>


                ${advisory}

            </div>


            <p class="success-message">

                ✅ AI prediction generated successfully

            </p>

        `;


    }


    catch (error) {


        console.error(
            "AI SERVICE ERROR:",
            error
        );


        result.innerHTML = `

            <p class="error">

                ❌ Could not connect to AI service.

                <br><br>

                Please make sure the
                Python AI server is running.

            </p>

        `;

    }

}

</script>


</body>

</html>