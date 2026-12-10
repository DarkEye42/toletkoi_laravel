<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'unit_id',
        'building_id',
        'title',
        'description',
        'priority',
        'status',
        'estimated_cost',
        'actual_cost',
        'assigned_to',
        'completed_at',
        'images',
    ];

    protected $casts = [
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'completed_at' => 'datetime',
        'images' => 'array',
    ];

    // Relationships
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function unit()
    {
        return $this->belongsTo(PropertyUnit::class);
    }

    public function building()
    {
        return $this->belongsTo(PropertyBuilding::class);
    }

    public function assignments()
    {
        return $this->hasMany(MaintenanceAssignment::class);
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->whereIn('status', ['pending', 'assigned', 'in_progress']);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }
}
