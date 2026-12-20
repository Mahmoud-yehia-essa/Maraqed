<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AiAgentSetting extends Model
{
    protected $table = 'ai_agent_settings';

    protected $fillable = [
        'is_enabled',
        'provider',
        'gemini_api_key',
        'gemini_model',
        'assistant_name',
        'welcome_message',
        'system_instructions',
        'daily_limit_per_user',
        'hybrid_local_fallback',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'daily_limit_per_user' => 'integer',
        'hybrid_local_fallback' => 'boolean',
    ];

    /**
     * Store the Gemini API key encrypted at rest.
     */
    public function setPlainApiKey(?string $plainKey): void
    {
        $clean = trim((string) $plainKey);
        if ($clean === '') {
            $this->gemini_api_key = null;
            return;
        }
        $this->gemini_api_key = Crypt::encryptString($clean);
    }

    /**
     * Retrieve the decrypted Gemini API key (with env fallback).
     */
    public function getPlainApiKey(): string
    {
        $raw = (string) ($this->gemini_api_key ?? '');
        if ($raw !== '') {
            try {
                return trim(Crypt::decryptString($raw));
            } catch (\Throwable $e) {
                if (str_starts_with($raw, 'AIza') || str_starts_with($raw, 'AQ.')) {
                    return trim($raw);
                }
            }
        }
        return trim((string) env('GEMINI_API_KEY', ''));
    }

    /**
     * Safe masked preview for UI display (never leaks full key to browser HTML).
     */
    public function getMaskedApiKey(): string
    {
        $key = $this->getPlainApiKey();
        if ($key === '') {
            return '';
        }
        if (strlen($key) <= 10) {
            return '••••••••';
        }
        return substr($key, 0, 6) . '••••••••••••••••' . substr($key, -4);
    }
}
