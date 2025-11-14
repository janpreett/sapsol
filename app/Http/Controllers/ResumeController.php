<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ResumeController extends Controller
{
    /**
     * Upload a resume file (PDF, Word, or Text)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upload(Request $request)
    {
        // Validate that a file was uploaded
        $request->validate([
            'resume' => 'required|file|mimes:pdf,doc,docx,txt|max:10240', // Max 10MB
        ]);

        try {
            // Store the uploaded file
            $file = $request->file('resume');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('resumes', $fileName, 'public');

            // Log the upload
            Log::info('Resume uploaded', [
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_size' => $file->getSize(),
            ]);

            // Return success response with file info
            return response()->json([
                'success' => true,
                'message' => 'Resume uploaded successfully',
                'data' => [
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'file_size' => $file->getSize(),
                ],
            ], 201);

        } catch (\Exception $e) {
            // Log error and return failure
            Log::error('Resume upload failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload resume',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Run AI agent to analyze resume and match to SAP role
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function match(Request $request)
    {
        // Validate request
        $request->validate([
            'file_path' => 'required|string',
        ]);

        try {
            // Get the resume file content
            $filePath = $request->input('file_path');
            $fullPath = storage_path('app/public/' . $filePath);

            if (!file_exists($fullPath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resume file not found',
                ], 404);
            }

            // Extract text from resume (simple text extraction for now)
            $resumeText = $this->extractTextFromFile($fullPath);

            // Call AI agent to analyze resume
            $analysis = $this->analyzeResumeWithAI($resumeText);

            // Log agent reasoning steps
            Log::info('AI Agent Analysis', [
                'file_path' => $filePath,
                'reasoning_steps' => $analysis['reasoning_steps'] ?? [],
                'tools_used' => $analysis['tools_used'] ?? [],
            ]);

            // Return structured JSON response
            return response()->json([
                'success' => true,
                'data' => [
                    'summary' => $analysis['summary'] ?? '',
                    'suggested_role' => $analysis['suggested_role'] ?? '',
                    'skill_gaps' => $analysis['skill_gaps'] ?? [],
                    'learning_tips' => $analysis['learning_tips'] ?? [],
                    'agent_reasoning' => [
                        'tools_used' => $analysis['tools_used'] ?? [],
                        'steps' => $analysis['reasoning_steps'] ?? [],
                    ],
                ],
            ], 200);

        } catch (\Exception $e) {
            // Log error
            Log::error('Resume matching failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to analyze resume',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Extract text from resume file (PDF, Word, or Text)
     *
     * @param string $filePath
     * @return string
     */
    private function extractTextFromFile($filePath)
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        switch ($extension) {
            case 'txt':
                // Simple text file - just read it
                return file_get_contents($filePath);

            case 'pdf':
                // For PDF, we'll use a simple approach
                // In production, you'd use a library like smalot/pdfparser
                // For now, return a placeholder
                return "PDF text extraction - requires PDF parser library";

            case 'doc':
            case 'docx':
                // For Word documents, you'd use a library like phpoffice/phpword
                // For now, return a placeholder
                return "Word document text extraction - requires Word parser library";

            default:
                return file_get_contents($filePath);
        }
    }

    /**
     * Analyze resume using AI agent (Llama via HTTP API)
     *
     * @param string $resumeText
     * @return array
     */
    private function analyzeResumeWithAI($resumeText)
    {
        // Get Ollama API URL from environment (default to local)
        $ollamaUrl = env('OLLAMA_URL', 'http://localhost:11434/api/generate');
        $model = env('OLLAMA_MODEL', 'llama3');

        // Create prompt for AI agent
        $prompt = $this->createAnalysisPrompt($resumeText);

        // Prepare request to Ollama API
        $client = new \GuzzleHttp\Client();

        try {
            $response = $client->post($ollamaUrl, [
                'json' => [
                    'model' => $model,
                    'prompt' => $prompt,
                    'stream' => false,
                ],
                'timeout' => 120, // 2 minutes timeout
            ]);

            $responseData = json_decode($response->getBody(), true);
            $aiResponse = $responseData['response'] ?? '';

            // Parse AI response to extract structured data
            return $this->parseAIResponse($aiResponse, $resumeText);

        } catch (\Exception $e) {
            // If AI service is not available, return mock data for demo
            Log::warning('AI service unavailable, using mock data', [
                'error' => $e->getMessage(),
            ]);

            return $this->getMockAnalysis($resumeText);
        }
    }

    /**
     * Create prompt for AI agent analysis
     *
     * @param string $resumeText
     * @return string
     */
    private function createAnalysisPrompt($resumeText)
    {
        return "You are an AI agent that analyzes resumes and matches candidates to SAP roles.

Analyze the following resume and provide a JSON response with this exact structure:
{
    \"summary\": \"Brief summary of the candidate (2-3 sentences)\",
    \"suggested_role\": \"One of: MM, FICO, PM, SD, or Basis\",
    \"skill_gaps\": [\"gap1\", \"gap2\", \"gap3\"],
    \"learning_tips\": [\"tip1\", \"tip2\", \"tip3\"],
    \"reasoning\": \"Brief explanation of why this role was chosen\"
}

Resume text:
{$resumeText}

Provide ONLY valid JSON, no additional text.";
    }

    /**
     * Parse AI response and extract structured data
     *
     * @param string $aiResponse
     * @param string $resumeText
     * @return array
     */
    private function parseAIResponse($aiResponse, $resumeText)
    {
        // Try to extract JSON from response
        $jsonStart = strpos($aiResponse, '{');
        $jsonEnd = strrpos($aiResponse, '}');

        if ($jsonStart !== false && $jsonEnd !== false) {
            $jsonString = substr($aiResponse, $jsonStart, $jsonEnd - $jsonStart + 1);
            $parsed = json_decode($jsonString, true);

            if ($parsed) {
                return [
                    'summary' => $parsed['summary'] ?? 'Candidate summary not available',
                    'suggested_role' => $parsed['suggested_role'] ?? 'Basis',
                    'skill_gaps' => $parsed['skill_gaps'] ?? ['Skill gap analysis unavailable'],
                    'learning_tips' => $parsed['learning_tips'] ?? ['Learning tips unavailable'],
                    'tools_used' => ['ollama_api', 'text_parser'],
                    'reasoning_steps' => [
                        [
                            'step' => 'Text Extraction',
                            'input' => 'Resume file',
                            'output' => 'Extracted text content',
                        ],
                        [
                            'step' => 'AI Analysis',
                            'input' => 'Resume text',
                            'output' => $parsed['reasoning'] ?? 'Role matching completed',
                        ],
                    ],
                ];
            }
        }

        // If parsing fails, return mock data
        return $this->getMockAnalysis($resumeText);
    }

    /**
     * Get mock analysis data (fallback when AI is unavailable)
     *
     * @param string $resumeText
     * @return array
     */
    private function getMockAnalysis($resumeText)
    {
        // Simple keyword matching for demo
        $text = strtolower($resumeText);
        $role = 'Basis'; // Default role

        if (strpos($text, 'material') !== false || strpos($text, 'inventory') !== false) {
            $role = 'MM';
        } elseif (strpos($text, 'finance') !== false || strpos($text, 'accounting') !== false) {
            $role = 'FICO';
        } elseif (strpos($text, 'project') !== false || strpos($text, 'maintenance') !== false) {
            $role = 'PM';
        } elseif (strpos($text, 'sales') !== false || strpos($text, 'distribution') !== false) {
            $role = 'SD';
        }

        return [
            'summary' => 'Candidate with relevant experience in SAP modules. Analysis based on resume content.',
            'suggested_role' => $role,
            'skill_gaps' => [
                'Advanced configuration knowledge',
                'Integration experience with other modules',
                'Industry-specific best practices',
            ],
            'learning_tips' => [
                'Complete SAP certification for ' . $role . ' module',
                'Practice with hands-on projects',
                'Join SAP community forums for knowledge sharing',
            ],
            'tools_used' => ['keyword_matcher', 'text_analyzer'],
            'reasoning_steps' => [
                [
                    'step' => 'Text Extraction',
                    'input' => 'Resume file',
                    'output' => 'Extracted text content',
                ],
                [
                    'step' => 'Keyword Analysis',
                    'input' => 'Resume text',
                    'output' => 'Identified keywords matching ' . $role . ' role',
                ],
            ],
        ];
    }
}

