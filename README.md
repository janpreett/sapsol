# SAPSOL AI-DevOps Hackathon - Resume-to-Role Classifier

A Laravel API that analyzes resumes using AI and matches candidates to SAP roles (MM, FICO, PM, SD, or Basis).

## What It Does

- Upload resume files (PDF, Word, Text)
- AI analyzes the resume using Llama models
- Suggests one SAP role
- Lists 3 skill gaps and 3 learning tips
- Logs agent reasoning steps

## Project Structure

```
sapsol/
├── app/Http/Controllers/ResumeController.php  # Main API logic
├── routes/api.php                             # API endpoints
├── Dockerfile                                 # Container image
├── docker-compose.yml                         # Local development setup
├── k8s-deployment.yaml                        # Kubernetes deployment
└── public/test.html                           # Test interface
```

## How to Run

### Prerequisites
- Docker and Docker Compose installed

### Steps

1. **Start all services**
   ```bash
   docker-compose up -d
   ```

2. **Setup Laravel**
   ```bash
   docker-compose exec app composer install
   docker-compose exec app php artisan key:generate
   docker-compose exec app php artisan migrate
   docker-compose exec app php artisan storage:link
   ```

3. **Download AI model**
   ```bash
   docker-compose exec ollama ollama pull llama3
   ```

4. **Access the application**
   - API: http://localhost:8000
   - Test page: http://localhost:8000/test.html

## API Endpoints

- **POST /api/resume** - Upload resume file
- **POST /api/match** - Analyze resume and get SAP role match

## Tech Stack

- Laravel 12, PHP 8.2
- Llama 3 (via Ollama)
- MySQL 8.0
- Docker & Kubernetes

---

Built for SAPSOL Technologies Inc. AI-DevOps Hackathon Challenge
