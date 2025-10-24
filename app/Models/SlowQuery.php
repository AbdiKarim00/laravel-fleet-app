<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SlowQuery extends Model
{
    use HasFactory;

    protected $fillable = [
        'query_sql',
        'execution_time',
        'database_name',
        'user_name',
        'host',
        'rows_examined',
        'rows_sent',
        'query_time',
        'query_hash',
        'bindings'
    ];

    protected $casts = [
        'execution_time' => 'decimal:4',
        'query_time' => 'datetime',
        'bindings' => 'array'
    ];

    public static function logSlowQuery(array $data): self
    {
        $data['query_hash'] = md5($data['query_sql']);
        return self::create($data);
    }

    public function scopeByTimeRange($query, $start, $end)
    {
        return $query->whereBetween('query_time', [$start, $end]);
    }

    public function scopeSlowerThan($query, $seconds)
    {
        return $query->where('execution_time', '>', $seconds);
    }

    public function scopeGroupedByHash($query)
    {
        return $query->selectRaw('
            query_hash,
            query_sql,
            COUNT(*) as occurrence_count,
            AVG(execution_time) as avg_execution_time,
            MAX(execution_time) as max_execution_time,
            MIN(execution_time) as min_execution_time
        ')->groupBy('query_hash', 'query_sql');
    }
}
