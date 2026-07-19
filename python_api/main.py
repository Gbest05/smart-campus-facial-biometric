import os
import base64
import numpy as np
import cv2
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from typing import List

# Initialize FastAPI App
app = FastAPI(title="Smart Campus Biometric Verification API", version="1.0")

# Paths setup
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
EMBEDDINGS_DIR = os.path.join(BASE_DIR, "embeddings")
os.makedirs(EMBEDDINGS_DIR, exist_ok=True)

# Face Recognition Backend Engine Loading
engine_name = "None"
insight_app = None
face_rec_enabled = False

# 1. Try loading InsightFace (Preferred)
try:
    import insightface
    from insightface.app import FaceAnalysis
    # buffalo_sc is a smaller, faster model suited for lightweight Docker containers.
    # buffalo_l is larger but more accurate. We will use buffalo_sc to minimize memory.
    insight_app = FaceAnalysis(name='buffalo_sc', providers=['CPUExecutionProvider'])
    insight_app.prepare(ctx_id=0, det_size=(640, 640))
    engine_name = "InsightFace (buffalo_sc)"
    print(f"Biometric engine successfully loaded: {engine_name}")
except Exception as e:
    print(f"InsightFace load failed ({e}). Attempting fallback to face_recognition...")
    # 2. Try loading face_recognition (dlib-based)
    try:
        import face_recognition
        face_rec_enabled = True
        engine_name = "face_recognition (dlib)"
        print(f"Biometric engine successfully loaded: {engine_name}")
    except Exception as e2:
        print(f"All biometric engines failed to load. API will run, but face processing is disabled. Error: {e2}")

# --- Pydantic Schemas ---
class RegisterFaceRequest(BaseModel):
    user_id: str
    images: List[str] # List of base64 encoded images

class VerifyFaceRequest(BaseModel):
    user_id: str
    image: str # Base64 encoded image

# --- Helper Functions ---
def decode_base64_image(base64_str: str) -> np.ndarray:
    try:
        if ',' in base64_str:
            base64_str = base64_str.split(',')[1]
        img_data = base64.b64decode(base64_str)
        nparr = np.frombuffer(img_data, np.uint8)
        img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
        if img is None:
            raise ValueError("Decoded image is empty")
        return img
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Invalid base64 image data: {str(e)}")

def extract_face_embedding(img: np.ndarray):
    """
    Extracts the first face embedding using the active engine.
    Also returns checks: (num_faces, is_blurry, brightness)
    """
    # 1. Liveness & Quality Checks
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    
    # Blur Check (Laplacian variance)
    blur_score = cv2.Laplacian(gray, cv2.CV_64F).var()
    is_blurry = blur_score < 50.0  # Threshold (lower means more blurry)
    
    # Lighting Check (Average pixel brightness)
    brightness = np.mean(gray)
    is_poor_lighting = brightness < 40.0 or brightness > 240.0

    # 2. Embedding Extraction
    embedding = None
    num_faces = 0

    if insight_app is not None:
        faces = insight_app.get(img)
        num_faces = len(faces)
        if num_faces == 1:
            embedding = faces[0].embedding
    elif face_rec_enabled:
        # Convert BGR to RGB
        rgb_img = cv2.cvtColor(img, cv2.COLOR_BGR2RGB)
        face_locations = face_recognition.face_locations(rgb_img)
        num_faces = len(face_locations)
        if num_faces == 1:
            encodings = face_recognition.face_encodings(rgb_img, face_locations)
            if len(encodings) > 0:
                embedding = encodings[0]

    return embedding, num_faces, is_blurry, brightness, is_poor_lighting

# --- API Endpoints ---

@app.get("/health")
def health():
    return {
        "status": "healthy",
        "engine": engine_name,
        "active_backend": "InsightFace" if insight_app else ("face_recognition" if face_rec_enabled else "Offline")
    }

@app.post("/register-face")
def register_face(payload: RegisterFaceRequest):
    if insight_app is None and not face_rec_enabled:
        raise HTTPException(status_code=503, detail="Biometric processing engine is offline.")

    embeddings = []
    errors = []
    
    for i, base64_img in enumerate(payload.images):
        try:
            img = decode_base64_image(base64_img)
            emb, num_faces, is_blurry, brightness, is_poor_lighting = extract_face_embedding(img)
            
            if num_faces == 0:
                errors.append(f"Frame {i+1}: No face detected.")
            elif num_faces > 1:
                errors.append(f"Frame {i+1}: Multiple faces detected.")
            elif is_blurry:
                errors.append(f"Frame {i+1}: Image is too blurry.")
            elif is_poor_lighting:
                errors.append(f"Frame {i+1}: Poor lighting conditions (Brightness: {brightness:.1f}).")
            else:
                embeddings.append(emb)
        except Exception as e:
            errors.append(f"Frame {i+1} processing error: {str(e)}")

    # Reject if less than 6 valid frames were extracted
    if len(embeddings) < 5:
        raise HTTPException(
            status_code=400, 
            detail={
                "message": "Failed to enroll face. Too few high-quality frames captured.",
                "errors": errors
            }
        )

    # Average the embeddings for stability and noise reduction
    avg_embedding = np.mean(embeddings, axis=0)
    
    # Save embedding to file named after user ID
    file_path = os.path.join(EMBEDDINGS_DIR, f"{payload.user_id}.npy")
    np.save(file_path, avg_embedding)

    return {
        "success": True,
        "message": f"Successfully enrolled face embedding from {len(embeddings)} frames.",
        "saved_frames": len(embeddings)
    }

@app.post("/verify-face")
def verify_face(payload: VerifyFaceRequest):
    if insight_app is None and not face_rec_enabled:
        raise HTTPException(status_code=503, detail="Biometric processing engine is offline.")

    file_path = os.path.join(EMBEDDINGS_DIR, f"{payload.user_id}.npy")
    if not os.path.exists(file_path):
        raise HTTPException(status_code=404, detail="Face enrollment record not found for this user.")

    # Load stored average embedding
    stored_embedding = np.load(file_path)

    # Decode and analyze live capture frame
    img = decode_base64_image(payload.image)
    live_embedding, num_faces, is_blurry, brightness, is_poor_lighting = extract_face_embedding(img)

    # Liveness quality rejection rules
    if num_faces == 0:
        return {"verified": False, "score": 0.0, "reason": "No face detected in video stream."}
    if num_faces > 1:
        return {"verified": False, "score": 0.0, "reason": "Multiple faces detected. Verification blocked."}
    if is_blurry:
        return {"verified": False, "score": 0.0, "reason": "Captured frame is too blurry. Keep still."}
    if is_poor_lighting:
        return {"verified": False, "score": 0.0, "reason": "Poor lighting. Ensure face is well lit."}

    # Similarity Comparison
    if insight_app is not None:
        # Cosine Similarity for InsightFace (higher is better, threshold ~0.60)
        dot_product = np.dot(stored_embedding, live_embedding)
        norm_a = np.linalg.norm(stored_embedding)
        var_norm_b = np.linalg.norm(live_embedding)
        similarity = float(dot_product / (norm_a * var_norm_b))
        
        # Scale range [-1, 1] to a percentage [0, 1]
        score = max(0.0, (similarity + 1) / 2)
        
        # Threshold: Cosine similarity >= 0.60
        threshold = 0.60
        verified = similarity >= threshold
        distance = float(1.0 - similarity)
        
        return {
            "verified": bool(verified),
            "score": float(score),
            "distance": float(distance),
            "similarity": float(similarity),
            "engine": "InsightFace"
        }
    
    elif face_rec_enabled:
        # Euclidean Distance for face_recognition (lower is better, threshold <= 0.60)
        distance = float(np.linalg.norm(stored_embedding - live_embedding))
        
        # Scale to a confidence percentage (1 - distance)
        score = float(max(0.0, 1.0 - (distance / 1.2)))
        
        threshold = 0.60
        verified = distance <= threshold
        
        return {
            "verified": bool(verified),
            "score": float(score),
            "distance": float(distance),
            "similarity": float(1.0 - distance),
            "engine": "face_recognition"
        }

@app.post("/delete-face")
def delete_face(payload: VerifyFaceRequest):
    # payload uses VerifyFaceRequest schema just for 'user_id' field reuse
    file_path = os.path.join(EMBEDDINGS_DIR, f"{payload.user_id}.npy")
    if os.path.exists(file_path):
        os.remove(file_path)
        return {"success": True, "message": "Face biometric records deleted successfully."}
    return {"success": False, "message": "No biometric records found to delete."}
