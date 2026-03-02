<?php

namespace App\Jobs;

use App\Helpers\TenantContext;
use App\Services\AnalyticsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private int $tenantId,
        private string $reportType,
        private array $params = []
    ) {}

    public function handle(AnalyticsService $analyticsService): void
    {
        TenantContext::setById($this->tenantId);

        $data = $analyticsService->exportReport($this->reportType, $this->params);

        $filename = sprintf('reports/%d/%s_%s.json', $this->tenantId, $this->reportType, now()->format('Y-m-d_His'));
        Storage::put($filename, json_encode($data, JSON_PRETTY_PRINT));

        Log::info('Report generated', ['tenant' => $this->tenantId, 'type' => $this->reportType, 'file' => $filename]);
    }
}
