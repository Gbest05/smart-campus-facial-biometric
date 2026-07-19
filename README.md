# Smart Campus Facial Biometric Verification System

An AI-powered, secure web application designed to verify the identity of students using contactless facial recognition before granting access to campus services.

---

## Folder Structure

```
/ (project root)
├── app/
│   ├── Controllers/       # Controller classes (AuthController, AdminController, etc.)
│   ├── Models/            # Database Models using PDO (User, StudentProfile, etc.)
│   ├── Views/             # PHP View files and templates (layout files, student, admin dashboards)
│   ├── Core/              # Core MVC Framework classes (Router, Controller, Model, Session, Database)
│   ├── Middleware/        # AuthMiddleware, CSRFMiddleware, RoleMiddleware
│   └── Helpers/           # CSRF, Validator, Logger, CurlHelper, Response
├── config/
│   ├── config.php         # Application configuration settings
│   └── bootstrap.php      # Setup session, error handlers, and class autoloader
├── database/
│   ├── smartcampus.db     # SQLite Database File
│   └── setup.php          # Database migration & seed script
├── public/
│   ├── css/
│   │   └── style.css      # Core styles (glassmorphism, dark/light themes, animations)
│   ├── js/
│   │   ├── main.js        # Global scripts (AJAX helper, alerts, dark mode)
│   │   └── camera.js      # Facial enrollment and verification capturing script
│   └── face_images/       # Temp directory for processing face uploads
├── python_api/
│   ├── main.py            # FastAPI entry point
│   ├── models/            # InsightFace model cache folder
│   ├── embeddings/        # Saved numpy embeddings (.npy)
│   └── requirements.txt   # Python dependencies
├── routes/
│   └── web.php            # Web UI/API routes definitions
├── logs/                  # App log files (app.log, auth.log, api.log)
├── docker-compose.yml     # Docker compose orchestration
├── Dockerfile             # Dockerfile for PHP app
├── Dockerfile.python      # Dockerfile for Python FastAPI app
├── nginx.conf             # Nginx reverse proxy configuration
├── supervisord.conf       # Supervisord configuration for managing processes
├── index.php              # Main entry point (Front Controller)
└── .htaccess              # Apache URL rewrite rules for clean routes
```

---

## System Architecture

```mermaid
graph TD
    User[Student / Admin] <-->|HTTP/HTTPS| NginxProxy[Nginx Proxy Port 80]
    NginxProxy <-->|Path '/'| PHP[PHP MVC Web App]
    NginxProxy <-->|Path '/python-api/'| PythonAPI[FastAPI Python service]
    PHP <-->|SQLite PDO| DB[(smartcampus.db)]
    PHP <-->|Internal HTTP Curl| PythonAPI
    PythonAPI <-->|Local Storage| EmbeddingsDir[embeddings/ *.npy]
```

1. **Front Controller**: All requests pass through `index.php` which executes the custom autoloader, starts a secure session, establishes rate limits, and matches routes.
2. **Biometric Gating**: Students logging in with their passwords are not allowed to view their dashboards until they pass face verification.
3. **Face Analysis Backend**: The PHP backend issues API requests to the Python FastAPI container to analyze face data. Uvicorn executes OpenCV liveness metrics and uses InsightFace (with face_recognition fallback) to perform calculations.

---

## Database Schema (SQLite)

The database schema is defined and initialized inside `database/smartcampus.db`. The relationship links are as follows:

```
  +------------------+          +-----------------------+
  |      users       | <------+ |   student_profiles    |
  |------------------|          |-----------------------|
  | id (PK)          |          | id (PK)               |
  | email (Unique)   |          | user_id (FK -> users) |
  | password_hash    |          | full_name             |
  | role             |          | matric_number (Unique)|
  | status           |          | faculty_id (FK)       |
  | remember_token   |          | department_id (FK)    |
  | reset_token      |          +-----------------------+
  +------------------+                      |
           |                                v
           |                    +-----------------------+
           |                    |      departments      |
           |                    |-----------------------|
           |                    | id (PK)               |
           |                    | faculty_id (FK)       |
           |                    | name, code (Unique)   |
           |                    +-----------------------+
           v
  +-----------------------+
  |   verification_logs   |
  |-----------------------|
  | id (PK)               |
  | user_id (FK -> users) |
  | date, time            |
  | device, browser, IP   |
  | score, status         |
  | photo_path            |
  +-----------------------+
```

---

## Python Biometric API Endpoints

The FastAPI server exposes the following endpoints (default on `http://localhost:8000` or via `/python-api/` proxy path):

### 1. `GET /health`
* **Purpose**: Checks the running status and returns the active face processing library.
* **Response**:
  ```json
  {
    "status": "healthy",
    "engine": "InsightFace (buffalo_sc)",
    "active_backend": "InsightFace"
  }
  ```

### 2. `POST /register-face`
* **Purpose**: Generates and stores the average face embedding for a user.
* **Payload**:
  ```json
  {
    "user_id": "123",
    "images": [
      "data:image/jpeg;base64,...",
      "..."
    ]
  }
  ```
* **Response**:
  ```json
  {
    "success": true,
    "message": "Successfully enrolled face embedding from 15 frames.",
    "saved_frames": 15
  }
  ```

### 3. `POST /verify-face`
* **Purpose**: Performs liveness quality checks (blur, illumination, face count) and compares cosine similarity against stored vectors.
* **Payload**:
  ```json
  {
    "user_id": "123",
    "image": "data:image/jpeg;base64,..."
  }
  ```
* **Response (Match)**:
  ```json
  {
    "verified": true,
    "score": 0.85,
    "distance": 0.15,
    "similarity": 0.70,
    "engine": "InsightFace"
  }
  ```

### 4. `POST /delete-face`
* **Purpose**: Deletes the saved `.npy` embedding file for the specified user.
* **Payload**:
  ```json
  {
    "user_id": "123"
  }
  ```

---

## Installation and Execution Guide

### Method A: Running Locally with XAMPP (Windows)

1. **Web Server Setup**:
   * Move the project folder into `C:\xampp\htdocs\face_bio`.
   * Open the XAMPP Control Panel and start **Apache**.

2. **Initialize Database**:
   * Open PowerShell and run:
     ```bash
     php database/setup.php
     ```
   * This generates `database/smartcampus.db` and seeds the admin account:
     * **Email**: `admin@smartcampus.edu`
     * **Password**: `admin123`

3. **Face Verification Config (Mock Mode vs Python Server)**:
   * By default, Mock Mode is enabled in `config/config.php` (`define('PYTHON_API_MOCK', true);`). This allows you to test the entire application workflow (login, webcam enrollment, liveness prompts, and dashboard redirects) immediately, even if Python is not running on your host system.
   * To connect to a live Python API:
     * Install Python 3.10 and run:
       ```bash
       pip install -r python_api/requirements.txt
       python -m uvicorn python_api.main:app --port 8000
       ```
     * Set `define('PYTHON_API_MOCK', false);` in `config/config.php`.

4. **Access Portal**:
   * Visit `http://localhost/face_bio/` in your browser.

---

### Method B: Running with Docker (Production Ready)

To deploy the application in separate isolated containers (Nginx proxy, PHP Apache web application, Python FastAPI service) with persistent volumes:

1. **Build & Start Containers**:
   * Open terminal in the project root directory and execute:
     ```bash
     docker-compose up --build -d
     ```

2. **Run Migrations inside PHP Container**:
   * Execute migration seed:
     ```bash
     docker exec -it campus_php_app php database/setup.php
     ```

3. **Access Portal**:
   * Visit `http://localhost/` (Nginx proxies traffic to both PHP and Python backends).
