# SAPSOL AI-DevOps Hackathon - Resume-to-Role Classifier

A Laravel API that analyzes resumes and matches candidates to SAP roles using AI.

## Features

- Upload resume files (PDF, Word, Text)
- AI-powered analysis using Llama models
- Suggests SAP role (MM, FICO, PM, SD, or Basis)
- Identifies 3 skill gaps and 3 learning tips
- Logs agent reasoning steps

## Tech Stack

- Laravel 12 (PHP 8.2)
- Llama 3 via Ollama
- MySQL 8.0
- Docker & Kubernetes

## Quick Start

### Using Docker Compose

1. **Start services**
   ```bash
   docker-compose up -d
   ```

2. **Setup application**
   ```bash
   docker-compose exec app composer install
   docker-compose exec app php artisan key:generate
   docker-compose exec app php artisan migrate
   docker-compose exec app php artisan storage:link
   ```

3. **Pull Llama model**
   ```bash
   docker-compose exec ollama ollama pull llama3
   ```

4. **Access API**: http://localhost:8000

### Local Development

1. Install dependencies: `composer install`
2. Copy `.env.example` to `.env` and configure
3. Run migrations: `php artisan migrate`
4. Start server: `php artisan serve`

## API Endpoints

### POST /api/resume
Upload a resume file.

**Request:** Multipart form with `resume` file (PDF, DOC, DOCX, TXT)

**Response:**
```json
{
  "success": true,
  "data": {
    "file_name": "resume.pdf",
    "file_path": "resumes/1234567890_resume.pdf"
  }
}
```

### POST /api/match
Analyze resume and match to SAP role.

**Request:**
```json
{
  "file_path": "resumes/1234567890_resume.pdf"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "summary": "Candidate summary...",
    "suggested_role": "MM",
    "skill_gaps": ["gap1", "gap2", "gap3"],
    "learning_tips": ["tip1", "tip2", "tip3"],
    "agent_reasoning": {
      "tools_used": ["ollama_api"],
      "steps": [...]
    }
  }
}
```

## Kubernetes Deployment

```bash
kubectl apply -f k8s-deployment.yaml
```

Update the image name in `k8s-deployment.yaml` before deploying.

## Configuration

Key environment variables in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=db
DB_DATABASE=sapsol
DB_USERNAME=sapsol_user
DB_PASSWORD=sapsol_password

OLLAMA_URL=http://ollama:11434/api/generate
OLLAMA_MODEL=llama3
```

## Assumptions

1. Ollama is running and accessible (falls back to mock data if unavailable)
2. Text files fully supported; PDF/Word parsing requires additional libraries
3. Resume files stored in `storage/app/public/resumes/`
4. Default model is `llama3` (must be pulled: `ollama pull llama3`)

## Testing

```bash
# Upload resume
curl -X POST http://localhost:8000/api/resume -F "resume=@resume.pdf"

# Match resume
curl -X POST http://localhost:8000/api/match \
  -H "Content-Type: application/json" \
  -d '{"file_path": "resumes/resume.pdf"}'
```

## Future Improvements

- Add PDF/Word parsers for better file support
- Integrate LangChain for advanced agent orchestration
- Add web UI for easier testing
- Implement caching and queue jobs
- Add authentication and rate limiting

---

Built for SAPSOL Technologies Inc. AI-DevOps Hackathon Challenge
