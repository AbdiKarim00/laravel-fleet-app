<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'subtitle',
        'url',
        'category',
        'description',
        'keywords',
        'required_roles',
        'required_permissions',
        'is_active',
        'sort_order',
        'icon'
    ];

    protected $casts = [
        'keywords' => 'array',
        'required_roles' => 'array',
        'required_permissions' => 'array',
        'is_active' => 'boolean'
    ];

    /**
     * Scope to get active pages
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get pages by category
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Check if user has access to this page
     */
    public function userHasAccess(?User $user = null): bool
    {
        if (!$user) {
            return false;
        }

        // If no role restrictions, allow access
        if (empty($this->required_roles)) {
            return true;
        }

        // Check if user's role is in required roles
        return in_array($user->role, $this->required_roles);
    }

    /**
     * Get searchable text for this page
     */
    public function getSearchableText(): string
    {
        $text = $this->title . ' ' . $this->subtitle . ' ' . $this->description;
        
        if ($this->keywords) {
            $text .= ' ' . implode(' ', $this->keywords);
        }

        return $text;
    }
}
