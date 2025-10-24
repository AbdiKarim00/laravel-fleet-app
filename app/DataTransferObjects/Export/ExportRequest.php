<?php

namespace App\DataTransferObjects\Export;

use Carbon\Carbon;
use Illuminate\Support\Str;

class ExportRequest
{
    public readonly string $id;
    public readonly string $userId;
    public readonly string $reportType;
    public readonly string $format;
    public readonly array $sections;
    public readonly array $filters;
    public readonly array $options;
    public readonly ?string $templateId;
    public readonly Carbon $requestedAt;
    public readonly int $priority;
    public readonly ?string $tenantId;

    public function __construct(
        string $userId,
        string $reportType,
        string $format,
        array $sections = [],
        array $filters = [],
        array $options = [],
        ?string $templateId = null,
        int $priority = 5,
        ?string $tenantId = null,
        ?string $id = null
    ) {
        $this->id = $id ?? (string) Str::uuid();
        $this->userId = $userId;
        $this->reportType = $reportType;
        $this->format = $format;
        $this->sections = $sections;
        $this->filters = $filters;
        $this->options = $options;
        $this->templateId = $templateId;
        $this->requestedAt = Carbon::now();
        $this->priority = max(1, min(10, $priority)); // Ensure priority is between 1-10
        $this->tenantId = $tenantId;
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            userId: $data['user_id'],
            reportType: $data['report_type'],
            format: $data['format'],
            sections: $data['sections'] ?? [],
            filters: $data['filters'] ?? [],
            options: $data['options'] ?? [],
            templateId: $data['template_id'] ?? null,
            priority: $data['priority'] ?? 5,
            tenantId: $data['tenant_id'] ?? null,
            id: $data['id'] ?? null
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'report_type' => $this->reportType,
            'format' => $this->format,
            'sections' => $this->sections,
            'filters' => $this->filters,
            'options' => $this->options,
            'template_id' => $this->templateId,
            'requested_at' => $this->requestedAt->toISOString(),
            'priority' => $this->priority,
            'tenant_id' => $this->tenantId,
        ];
    }

    /**
     * Get estimated complexity score for resource allocation
     */
    public function getComplexityScore(): int
    {
        $score = 1;
        
        // Add complexity based on sections
        $score += count($this->sections);
        
        // Add complexity based on filters
        $score += count($this->filters);
        
        // Format complexity
        $formatComplexity = [
            'csv' => 1,
            'json' => 1,
            'excel' => 2,
            'pdf' => 3,
        ];
        $score += $formatComplexity[$this->format] ?? 2;
        
        // Template adds complexity
        if ($this->templateId) {
            $score += 2;
        }
        
        return min($score, 10); // Cap at 10
    }

    /**
     * Check if request has branding requirements
     */
    public function requiresBranding(): bool
    {
        return in_array($this->format, ['pdf', 'excel']) || 
               isset($this->options['branding']) && $this->options['branding'];
    }

    /**
     * Get cache key for this request
     */
    public function getCacheKey(): string
    {
        $keyData = [
            'report_type' => $this->reportType,
            'format' => $this->format,
            'sections' => $this->sections,
            'filters' => $this->filters,
            'template_id' => $this->templateId,
            'tenant_id' => $this->tenantId,
        ];
        
        return 'export:' . md5(serialize($keyData));
    }
}