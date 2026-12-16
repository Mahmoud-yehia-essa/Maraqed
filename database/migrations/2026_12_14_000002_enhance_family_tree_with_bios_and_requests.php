<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('family_tree_members')) {
            Schema::table('family_tree_members', function (Blueprint $table) {
                if (!Schema::hasColumn('family_tree_members', 'honor_badge')) {
                    $table->string('honor_badge', 120)->nullable()->after('death_note');
                }
                if (!Schema::hasColumn('family_tree_members', 'occupation_or_title')) {
                    $table->string('occupation_or_title', 190)->nullable()->after('honor_badge');
                }
                if (!Schema::hasColumn('family_tree_members', 'biography')) {
                    $table->text('biography')->nullable()->after('occupation_or_title');
                }
                if (!Schema::hasColumn('family_tree_members', 'gallery_images')) {
                    $table->text('gallery_images')->nullable()->after('photo');
                }
            });
        }

        if (!Schema::hasTable('family_tree_requests')) {
            Schema::create('family_tree_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_type', 30)->default('new_child')->index(); // new_child | update_member
                $table->unsignedBigInteger('target_member_id')->nullable()->index();
                $table->unsignedBigInteger('approved_member_id')->nullable();
                $table->string('proposed_full_name')->nullable();
                $table->string('proposed_short_name', 120)->nullable();
                $table->string('proposed_gender', 16)->default('male');
                $table->string('proposed_relation_type', 20)->default('child');
                $table->string('proposed_birth_date', 40)->nullable();
                $table->boolean('proposed_is_deceased')->default(false);
                $table->string('proposed_death_date', 40)->nullable();
                $table->text('proposed_death_note')->nullable();
                $table->string('proposed_honor_badge', 120)->nullable();
                $table->string('proposed_occupation', 190)->nullable();
                $table->text('proposed_biography')->nullable();
                $table->string('proposed_photo')->nullable();
                $table->string('requester_name', 190);
                $table->string('requester_phone', 60)->nullable();
                $table->text('requester_note')->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
                $table->text('admin_note')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('family_tree_requests');
    }
};
