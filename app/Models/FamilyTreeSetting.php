<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamilyTreeSetting extends Model
{
    protected $table = 'family_tree_settings';

    protected $guarded = [];

    protected $casts = [
        'show_dates_on_nodes' => 'boolean',
        'show_deceased_badge' => 'boolean',
        'show_death_notes' => 'boolean',
        'initial_seed_completed' => 'boolean',
    ];
}
