<?php

namespace App\Services;

use App\Helpers\TenantContext;
use App\Models\AiGenerationLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiService
{
    private string $baseUrl;
    private string $apiKey;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = config('services.ai.base_url');
        $this->apiKey = config('services.ai.api_key');
        $this->timeout = config('services.ai.timeout', 30);
    }

    public function generateDescription(array $params): array
    {
        return $this->call('POST', '/api/v1/ai/generate-description', $params, 'description');
    }

    public function semanticSearch(string $query, array $filters = [], int $topK = 10): array
    {
        return $this->call('POST', '/api/v1/ai/semantic-search', [
            'query' => $query,
            'tenant_id' => TenantContext::getId(),
            'top_k' => $topK,
            'filters' => $filters,
        ], 'search');
    }

    public function indexProducts(array $products): array
    {
        return $this->call('POST', '/api/v1/ai/index-products', [
            'products' => $products,
            'tenant_id' => TenantContext::getId(),
        ], 'embedding');
    }

    public function predictDemand(array $params): array
    {
        return $this->call('POST', '/api/v1/ai/predict-demand', $params, 'prediction');
    }

    public function chat(string $message, array $history = []): array
    {
        return $this->call('POST', '/api/v1/ai/chat', [
            'message' => $message,
            'tenant_id' => TenantContext::getId(),
            'conversation_history' => $history,
        ], 'chat');
    }

    public function generateEmbeddings(array $texts): array
    {
        return $this->call('POST', '/api/v1/ai/embeddings/generate', [
            'texts' => $texts,
            'tenant_id' => TenantContext::getId(),
        ], 'embedding');
    }

    private function call(string $method, string $endpoint, array $data, string $type): array
    {
        $startTime = microtime(true);
        $status = 'success';
        $errorMessage = null;

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withHeaders([
                    'X-API-Key' => $this->apiKey,
                    'X-Tenant-ID' => (string) TenantContext::getId(),
                ])
                ->timeout($this->timeout)
                ->retry(config('services.ai.retry_times', 3), config('services.ai.retry_sleep', 1000))
                ->{strtolower($method)}($endpoint, $data);

            if ($response->failed()) {
                $status = 'failed';
                $errorMessage = $response->body();
                Log::error("AI Service error: {$endpoint}", ['response' => $errorMessage]);
                return ['error' => 'AI service request failed', 'details' => $errorMessage];
            }

            return $response->json();
        } catch (\Exception $e) {
            $status = 'failed';
            $errorMessage = $e->getMessage();
            Log::error("AI Service exception: {$endpoint}", ['error' => $errorMessage]);
            return ['error' => 'AI service unavailable', 'details' => $errorMessage];
        } finally {
            $elapsed = (int) ((microtime(true) - $startTime) * 1000);

            AiGenerationLog::create([
                'tenant_id' => TenantContext::getId(),
                'user_id' => auth()->id(),
                'type' => $type,
                'input' => json_encode($data),
                'output' => $status === 'success' ? 'ok' : ($errorMessage ?? 'unknown'),
                'model_used' => 'ai-service',
                'tokens_used' => 0,
                'cost_estimate' => 0,
                'response_time_ms' => $elapsed,
                'status' => $status,
                'error_message' => $errorMessage,
            ]);
        }
    }
}
