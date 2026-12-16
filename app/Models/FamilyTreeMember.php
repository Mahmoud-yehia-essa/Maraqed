<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamilyTreeMember extends Model
{
    protected $table = 'family_tree_members';

    protected $guarded = [];

    protected $casts = [
        'parent_id' => 'integer',
        'birth_year' => 'integer',
        'death_year' => 'integer',
        'is_deceased' => 'boolean',
        'linked_tomb_id' => 'integer',
        'sort_order' => 'integer',
        'gallery_images' => 'array',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function linkedTomb()
    {
        return $this->belongsTo(Tomb::class, 'linked_tomb_id');
    }
}
