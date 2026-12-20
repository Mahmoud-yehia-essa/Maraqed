<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiKnowledgeEntry extends Model
{
    protected $table = 'ai_knowledge_entries';

    protected $fillable = [
        'category',
        'title',
        'content',
        'keywords',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public const CATEGORIES = [
        'general' => 'معلومات عامة عن التطبيق والعائلة',
        'cemetery_guide' => 'دليل المقبرة والبلوكات والمراقد',
        'family_history' => 'تاريخ وأنساب عائلة آل معرفي',
        'etiquette' => 'آداب الزيارة والأدعية المأثورة',
        'faq' => 'أسئلة شائعة وإجابات معتمدة',
    ];

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'معلومات عامة';
    }
}
