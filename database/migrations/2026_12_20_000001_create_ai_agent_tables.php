<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ai_agent_settings')) {
            Schema::create('ai_agent_settings', function (Blueprint $table) {
                $table->id();
                $table->boolean('is_enabled')->default(false);
                $table->string('provider', 32)->default('gemini');
                $table->text('gemini_api_key')->nullable();
                $table->string('gemini_model', 100)->default('auto');
                $table->string('assistant_name', 120)->default('مساعد مراقد الذكي');
                $table->text('welcome_message')->nullable();
                $table->text('system_instructions')->nullable();
                $table->unsignedInteger('daily_limit_per_user')->default(50);
                $table->boolean('hybrid_local_fallback')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_knowledge_entries')) {
            Schema::create('ai_knowledge_entries', function (Blueprint $table) {
                $table->id();
                $table->string('category', 50)->default('general')->index();
                $table->string('title', 255);
                $table->text('content');
                $table->string('keywords', 255)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_chat_logs')) {
            Schema::create('ai_chat_logs', function (Blueprint $table) {
                $table->id();
                $table->string('source', 32)->default('mobile_app')->index();
                $table->string('session_id', 80)->nullable()->index();
                $table->string('user_identifier', 120)->nullable();
                $table->text('question');
                $table->longText('answer');
                $table->string('engine_used', 40)->default('local_hybrid');
                $table->json('tools_called')->nullable();
                $table->unsignedSmallInteger('cards_count')->default(0);
                $table->boolean('found_data')->default(true)->index();
                $table->unsignedInteger('latency_ms')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_logs');
        Schema::dropIfExists('ai_knowledge_entries');
        Schema::dropIfExists('ai_agent_settings');
    }
};
