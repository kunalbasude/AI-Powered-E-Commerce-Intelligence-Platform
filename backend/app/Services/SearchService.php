<?php

namespace App\Services;

use App\Helpers\TenantContext;
use App\Models\SearchLog;

class SearchService
{
    public function __construct(private AiService $aiService)
    {
    }

    public function semanticSearch(string $query, array $filters = [], int $topK = 10): array
    {
        $startTime = microtime(true);

        $results = $this->aiService->semanticSearch($query, $filters, $topK);

        $elapsed = (int) ((microtime(true) - $startTime) * 1000);

        SearchLog::create([
            'tenant_id' => TenantContext::getId(),
            'user_id' => auth()->id(),
            'query' => $query,
            'results_count' => count($results['results'] ?? []),
            'results' => $results['results'] ?? null,
            'response_time_ms' => $elapsed,
            'search_type' => 'semantic',
        ]);

        return $results;
    }

    public function getSearchHistory(int $limit = 20): array
    {
        return SearchLog::forTenant()
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get(['query', 'results_count', 'response_time_ms', 'created_at'])
            ->toArray();
    }
}
