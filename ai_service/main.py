from fastapi import FastAPI, UploadFile, File, Form
from fastapi.middleware.cors import CORSMiddleware
from PIL import Image
from transformers import AutoImageProcessor, AutoModelForImageClassification
import torch
import io


# =========================================================
# FastAPI Application
# =========================================================

app = FastAPI(
    title="Agriculture Crop Disease AI",
    description="AI based crop disease detection service",
    version="1.0"
)


# =========================================================
# CORS Configuration
# =========================================================

app.add_middleware(
    CORSMiddleware,
    allow_origins=[
        "http://localhost",
        "http://127.0.0.1"
    ],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


# =========================================================
# Plant Disease AI Model
# =========================================================

MODEL_NAME = (
    "linkanjarad/"
    "mobilenet_v2_1.0_224-plant-disease-identification"
)

print("Loading AI model...")


processor = AutoImageProcessor.from_pretrained(
    MODEL_NAME
)


model = AutoModelForImageClassification.from_pretrained(
    MODEL_NAME
)


model.eval()


print("AI model loaded successfully!")


# =========================================================
# Home API
# =========================================================

@app.get("/")
def home():

    return {
        "status": "online",
        "service": "Agriculture Crop Disease AI",
        "message": "AI service is running"
    }


# =========================================================
# Health Check API
# =========================================================

@app.get("/health")
def health():

    return {
        "status": "healthy",
        "model": MODEL_NAME
    }


# =========================================================
# Crop Disease Prediction API
# =========================================================

@app.post("/predict")
async def predict(
    file: UploadFile = File(...),
    crop_name: str = Form("")
):

    # -----------------------------------------------------
    # Validate uploaded image
    # -----------------------------------------------------

    if (
        not file.content_type
        or not file.content_type.startswith("image/")
    ):

        return {
            "success": False,
            "error": "Please upload a valid image file."
        }


    try:

        # -------------------------------------------------
        # Read uploaded image
        # -------------------------------------------------

        image_bytes = await file.read()


        image = Image.open(
            io.BytesIO(image_bytes)
        ).convert("RGB")


        # -------------------------------------------------
        # Preprocess image
        # -------------------------------------------------

        inputs = processor(
            images=image,
            return_tensors="pt"
        )


        # -------------------------------------------------
        # AI Prediction
        # -------------------------------------------------

        with torch.no_grad():

            outputs = model(**inputs)


        # -------------------------------------------------
        # Convert logits to probabilities
        # -------------------------------------------------

        probabilities = torch.nn.functional.softmax(
            outputs.logits,
            dim=-1
        )[0]


        # -------------------------------------------------
        # Model Labels
        # -------------------------------------------------

        labels = model.config.id2label


        # =================================================
        # Crop Specific Classes
        # =================================================

        crop_keywords = {

            "apple": [
                "Apple"
            ],

            "grape": [
                "Grape"
            ],

            "potato": [
                "Potato"
            ],

            "tomato": [
                "Tomato"
            ],

            "corn": [
                "Corn"
            ]
        }


        # -------------------------------------------------
        # Normalize selected crop
        # -------------------------------------------------

        crop_key = crop_name.strip().lower()


        # -------------------------------------------------
        # Find classes belonging to selected crop
        # -------------------------------------------------

        allowed_indices = []


        if crop_key in crop_keywords:

            for idx in range(
                len(probabilities)
            ):

                label = labels[idx]


                if any(
                    keyword.lower() in label.lower()
                    for keyword in crop_keywords[crop_key]
                ):

                    allowed_indices.append(idx)


        # =================================================
        # Crop-Specific Prediction
        # =================================================

        if allowed_indices:

            # Get probabilities only for selected crop
            allowed_probs = probabilities[
                allowed_indices
            ]


            # ---------------------------------------------
            # Normalize probabilities within crop classes
            # ---------------------------------------------

            probability_sum = allowed_probs.sum()


            if probability_sum > 0:

                crop_probabilities = (
                    allowed_probs / probability_sum
                )

            else:

                crop_probabilities = allowed_probs


            # ---------------------------------------------
            # Find best class
            # ---------------------------------------------

            best_position = torch.argmax(
                crop_probabilities
            ).item()


            predicted_class = allowed_indices[
                best_position
            ]


            # ---------------------------------------------
            # Crop-specific confidence
            # ---------------------------------------------

            confidence = crop_probabilities[
                best_position
            ].item()


        # =================================================
        # General Prediction
        # =================================================

        else:

            predicted_class = torch.argmax(
                probabilities
            ).item()


            confidence = probabilities[
                predicted_class
            ].item()


        # =================================================
        # Disease Name
        # =================================================

        disease_name = labels[
            predicted_class
        ]


        # =================================================
        # Debug Information
        # =================================================

        top_probs, top_indices = torch.topk(
            probabilities,
            5
        )


        print("")
        print("==============================")
        print("AI PREDICTION")
        print("==============================")


        print(
            "Selected Crop:",
            crop_name
        )


        print(
            "Final Prediction:",
            disease_name
        )


        print(
            "Final Confidence:",
            round(
                confidence * 100,
                2
            ),
            "%"
        )


        print("")
        print("TOP 5 MODEL PREDICTIONS:")


        for prob, idx in zip(
            top_probs,
            top_indices
        ):

            print(
                labels[idx.item()],
                "->",
                round(
                    prob.item() * 100,
                    2
                ),
                "%"
            )


        print("==============================")
        print("")


        # =================================================
        # API Response
        # =================================================

        return {

            "success": True,

            "crop": crop_name,

            "disease": disease_name,

            "confidence": round(
                confidence * 100,
                2
            ),

            "message":
                "AI prediction generated successfully"
        }


    # =====================================================
    # Error Handling
    # =====================================================

    except Exception as e:

        print("")
        print("AI ERROR:")
        print(str(e))
        print("")


        return {

            "success": False,

            "error": str(e)
        }