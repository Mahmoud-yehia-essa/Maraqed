<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('scheduled_notifications')) {
            Schema::create('scheduled_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->longText('description');
                $table->string('photo_url', 500)->nullable();
                $table->string('target_type', 20)->default('all');
                $table->json('target_user_ids')->nullable();
                $table->string('memorial_key', 190)->nullable()->index();
                $table->string('memorial_name')->nullable();
                $table->dateTime('scheduled_at')->index();
                $table->string('timezone_label', 80)->nullable();
                $table->string('status', 24)->default('pending')->index();
                $table->dateTime('sent_at')->nullable();
                $table->unsignedInteger('recipients_count')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_notifications');
    }
};
