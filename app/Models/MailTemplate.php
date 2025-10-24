<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MailTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'display_name',
        'subject',
        'content',
        'variables',
        'description',
        'category',
        'is_active',
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get template by name
     */
    public static function getByName(string $name): ?self
    {
        return static::where('name', $name)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Get templates by category
     */
    public static function getByCategory(string $category): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('category', $category)
            ->where('is_active', true)
            ->orderBy('display_name')
            ->get();
    }

    /**
     * Replace template variables with actual values
     */
    public function renderContent(array $data = []): string
    {
        $content = $this->content;
        
        // Handle conditional blocks first
        $content = $this->processConditionalBlocks($content, $data);
        
        // Replace simple variables
        foreach ($data as $key => $value) {
            $placeholder = '{{' . $key . '}}';
            $content = str_replace($placeholder, (string) $value, $content);
        }
        
        // Clean up any remaining placeholders
        $content = preg_replace('/\{\{[^}]+\}\}/', '', $content);
        
        return $content;
    }

    /**
     * Replace template variables in subject
     */
    public function renderSubject(array $data = []): string
    {
        $subject = $this->subject;
        
        foreach ($data as $key => $value) {
            $placeholder = '{{' . $key . '}}';
            $subject = str_replace($placeholder, (string) $value, $subject);
        }
        
        // Clean up any remaining placeholders in subject
        $subject = preg_replace('/\{\{[^}]+\}\}/', '', $subject);
        
        return $subject;
    }

    /**
     * Process conditional blocks in template content
     */
    private function processConditionalBlocks(string $content, array $data): string
    {
        // Handle {{#variable}} ... {{/variable}} blocks
        $pattern = '/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s';
        
        return preg_replace_callback($pattern, function ($matches) use ($data) {
            $variable = $matches[1];
            $blockContent = $matches[2];
            
            // Show block only if variable exists and is truthy
            if (isset($data[$variable]) && !empty($data[$variable])) {
                return $blockContent;
            }
            
            return '';
        }, $content);
    }

    /**
     * Validate that all required variables are present in data
     */
    public function validateVariables(array $data): array
    {
        $missing = [];
        $variables = $this->variables ?? [];
        
        foreach ($variables as $variable) {
            if (isset($variable['required']) && $variable['required'] && !isset($data[$variable['name']])) {
                $missing[] = $variable['name'];
            }
        }
        
        return $missing;
    }

    /**
     * Get all template variables used in content and subject
     */
    public function getUsedVariables(): array
    {
        $content = $this->content . ' ' . $this->subject;
        $variables = [];
        
        // Find all {{variable}} patterns
        preg_match_all('/\{\{([^}#\/]+)\}\}/', $content, $matches);
        
        if (!empty($matches[1])) {
            $variables = array_unique($matches[1]);
        }
        
        return $variables;
    }

    /**
     * Validate template syntax
     */
    public function validateTemplateSyntax(): array
    {
        $errors = [];
        $content = $this->content;
        
        // Check for unmatched conditional blocks
        $openBlocks = [];
        preg_match_all('/\{\{#(\w+)\}\}/', $content, $openMatches);
        preg_match_all('/\{\{\/(\w+)\}\}/', $content, $closeMatches);
        
        $openTags = $openMatches[1] ?? [];
        $closeTags = $closeMatches[1] ?? [];
        
        foreach ($openTags as $tag) {
            if (!in_array($tag, $closeTags)) {
                $errors[] = "Unclosed conditional block: {{#{$tag}}}";
            }
        }
        
        foreach ($closeTags as $tag) {
            if (!in_array($tag, $openTags)) {
                $errors[] = "Unmatched closing tag: {{/{$tag}}}";
            }
        }
        
        return $errors;
    }
}