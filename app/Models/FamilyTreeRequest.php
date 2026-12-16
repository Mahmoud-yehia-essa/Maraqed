<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamilyTreeRequest extends Model
{
    protected $table = 'family_tree_requests';

    protected $guarded = [];

    protected $casts = [
        'target_member_id' => 'integer',
        'approved_member_id' => 'integer',
        'proposed_is_deceased' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function targetMember()
    {
        return $this->belongsTo(FamilyTreeMember::class, 'target_member_id');
    }
}
