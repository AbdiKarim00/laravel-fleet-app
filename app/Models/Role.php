<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'description', 'permissions'];

    protected $attributes = [
        'permissions' => '[]', // Default empty JSON array
    ];

    protected $casts = [
        'permissions' => 'array',
    ];

    /**
     * Ensure permissions is always an array
     */
    public function getPermissionsAttribute($value)
    {
        if (is_string($value)) {
            return json_decode($value, true) ?? [];
        }
        
        return $value ?? [];
    }

    /**
     * Ensure permissions is stored as JSON
     */
    public function setPermissionsAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['permissions'] = json_encode($value);
        } elseif (is_string($value)) {
            $this->attributes['permissions'] = $value;
        } else {
            $this->attributes['permissions'] = '[]';
        }
    }
}
