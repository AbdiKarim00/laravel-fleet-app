<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    /**
     * Boot the auditable trait for a model.
     */
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            $model->auditCreate();
        });

        static::updated(function (Model $model) {
            $model->auditUpdate();
        });

        static::deleted(function (Model $model) {
            $model->auditDelete();
        });
    }

    /**
     * Log model creation
     */
    protected function auditCreate(): void
    {
        AuditLog::logCreated($this);
    }

    /**
     * Log model update
     */
    protected function auditUpdate(): void
    {
        $changes = $this->getChanges();
        $original = $this->getOriginal();

        // Remove timestamps from changes if not explicitly auditable
        if (!$this->auditTimestamps()) {
            unset($changes['updated_at'], $changes['created_at']);
        }

        if (empty($changes)) {
            return;
        }

        AuditLog::logUpdated($this, [
            'old' => array_intersect_key($original, $changes),
            'new' => $changes
        ]);
    }

    /**
     * Log model deletion
     */
    protected function auditDelete(): void
    {
        AuditLog::logDeleted($this);
    }

    /**
     * Get the resource name for auditing
     */
    protected function getAuditResource(): string
    {
        if (property_exists($this, 'auditResource')) {
            return $this->auditResource;
        }

        return strtolower(class_basename($this));
    }

    /**
     * Get auditable attributes (excluding sensitive data)
     */
    protected function getAuditableAttributes(): array
    {
        $attributes = $this->getAttributes();

        // Remove sensitive attributes
        $sensitiveAttributes = $this->getAuditExclude();
        
        foreach ($sensitiveAttributes as $attribute) {
            if (isset($attributes[$attribute])) {
                $attributes[$attribute] = '[REDACTED]';
            }
        }

        return $attributes;
    }

    /**
     * Get attributes to exclude from auditing
     */
    protected function getAuditExclude(): array
    {
        return property_exists($this, 'auditExclude') 
            ? $this->auditExclude 
            : ['password', 'remember_token'];
    }

    /**
     * Whether to audit timestamp changes
     */
    protected function auditTimestamps(): bool
    {
        return property_exists($this, 'auditTimestamps') 
            ? $this->auditTimestamps 
            : false;
    }

    /**
     * Log custom audit event
     */
    public function auditCustom(string $action, array $details = []): void
    {
        AuditLog::logEvent(
            $action,
            $this,
            [],
            [],
            $details
        );
    }
}