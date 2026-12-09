<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class RoleChangeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'old_role_id',
        'new_role_id',
        'action',
        'reason',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function previousRole()
    {
        return $this->belongsTo(Role::class, 'old_role_id');
    }

    public function newRole()
    {
        return $this->belongsTo(Role::class, 'new_role_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    // Helpers
    public function toArray()
    {
        $data = parent::toArray();
        $data['previous_role'] = $this->previousRole?->name;
        $data['new_role'] = $this->newRole?->name;
        $data['changed_by_name'] = $this->changedBy?->name;

        return $data;
    }
}
