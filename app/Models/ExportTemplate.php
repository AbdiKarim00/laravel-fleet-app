<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExportTemplate extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'description',
        'report_type',
        'configuration',
        'branding_options',
        'version',
        'is_public',
        'created_by',
    ];

    protected $casts = [
        'configuration' => 'array',
        'branding_options' => 'array',
        'is_public' => 'boolean',
    ];

    /**
     * Get the user who created this template.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the exports that use this template.
     */
    public function exports(): HasMany
    {
        return $this->hasMany(Export::class, 'template_id');
    }

    /**
     * Get the schedules that use this template.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(ExportSchedule::class, 'template_id');
    }

    /**
     * Scope for public templates.
     */
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    /**
     * Scope for private templates.
     */
    public function scopePrivate($query)
    {
        return $query->where('is_public', false);
    }

    /**
     * Scope for templates by report type.
     */
    public function scopeByReportType($query, string $reportType)
    {
        return $query->where('report_type', $reportType);
    }

    /**
     * Scope for templates accessible by a user.
     */
    public function scopeAccessibleBy($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('is_public', true)
              ->orWhere('created_by', $userId);
        });
    }

    /**
     * Check if the template is accessible by a user.
     */
    public function isAccessibleBy(int $userId): bool
    {
        return $this->is_public || $this->created_by === $userId;
    }

    /**
     * Get the template configuration with defaults.
     */
    public function getConfigurationWithDefaults(): array
    {
        $defaults = [
            'sections' => [],
            'filters' => [],
            'formatting' => [
                'font_size' => 12,
                'font_family' => 'Arial',
                'include_headers' => true,
                'include_totals' => false,
            ],
            'layout' => [
                'orientation' => 'portrait',
                'page_size' => 'A4',
                'margins' => [
                    'top' => 20,
                    'bottom' => 20,
                    'left' => 20,
                    'right' => 20,
                ],
            ],
        ];

        return array_merge_recursive($defaults, $this->configuration ?? []);
    }

    /**
     * Get the branding options with defaults.
     */
    public function getBrandingOptionsWithDefaults(): array
    {
        $defaults = [
            'include_letterhead' => true,
            'include_watermark' => true,
            'logo_position' => 'top-left',
            'watermark_opacity' => 0.12,
            'header_text' => '',
            'footer_text' => '',
            'colors' => [
                'primary' => '#000000',
                'secondary' => '#666666',
                'accent' => '#0066cc',
            ],
        ];

        return array_merge_recursive($defaults, $this->branding_options ?? []);
    }

    /**
     * Validate the template configuration.
     */
    public function validateConfiguration(): array
    {
        $errors = [];
        $config = $this->configuration ?? [];

        // Validate required sections
        if (empty($config['sections'])) {
            $errors[] = 'Template must have at least one section defined';
        }

        // Validate section structure
        if (isset($config['sections']) && is_array($config['sections'])) {
            foreach ($config['sections'] as $index => $section) {
                if (!isset($section['name']) || empty($section['name'])) {
                    $errors[] = "Section {$index} must have a name";
                }
                if (!isset($section['type']) || empty($section['type'])) {
                    $errors[] = "Section {$index} must have a type";
                }
            }
        }

        // Validate formatting options
        if (isset($config['formatting'])) {
            $formatting = $config['formatting'];
            if (isset($formatting['font_size']) && (!is_numeric($formatting['font_size']) || $formatting['font_size'] < 8 || $formatting['font_size'] > 72)) {
                $errors[] = 'Font size must be between 8 and 72';
            }
        }

        // Validate layout options
        if (isset($config['layout'])) {
            $layout = $config['layout'];
            if (isset($layout['orientation']) && !in_array($layout['orientation'], ['portrait', 'landscape'])) {
                $errors[] = 'Orientation must be either portrait or landscape';
            }
            if (isset($layout['page_size']) && !in_array($layout['page_size'], ['A4', 'A3', 'Letter', 'Legal'])) {
                $errors[] = 'Page size must be A4, A3, Letter, or Legal';
            }
        }

        return $errors;
    }

    /**
     * Create a new version of this template.
     */
    public function createNewVersion(array $configuration, ?array $brandingOptions = null): self
    {
        $versionParts = explode('.', $this->version);
        $majorVersion = (int) $versionParts[0];
        $minorVersion = isset($versionParts[1]) ? (int) $versionParts[1] + 1 : 1;

        return static::create([
            'name' => $this->name,
            'description' => $this->description,
            'report_type' => $this->report_type,
            'configuration' => $configuration,
            'branding_options' => $brandingOptions ?? $this->branding_options,
            'version' => "{$majorVersion}.{$minorVersion}",
            'is_public' => $this->is_public,
            'created_by' => $this->created_by,
        ]);
    }

    /**
     * Get validation rules for creating templates.
     */
    public static function getValidationRules(): array
    {
        return [
            'name' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'report_type' => 'required|string|max:100',
            'configuration' => 'required|array',
            'branding_options' => 'nullable|array',
            'version' => 'nullable|string|max:20',
            'is_public' => 'boolean',
        ];
    }
}