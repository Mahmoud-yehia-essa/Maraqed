<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('family_tree_settings')) {
            Schema::create('family_tree_settings', function (Blueprint $table) {
                $table->id();
                $table->string('tree_title')->default('شجرة عائلة آل معرفي');
                $table->string('tree_subtitle')->default('ذرية حيدر عبدالله الرئيس آل معرفي');
                $table->text('root_description')->nullable();
                $table->boolean('show_dates_on_nodes')->default(true);
                $table->boolean('show_deceased_badge')->default(true);
                $table->boolean('show_death_notes')->default(true);
                $table->string('default_display_mode', 20)->default('normal');
                $table->boolean('initial_seed_completed')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('family_tree_members')) {
            Schema::create('family_tree_members', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('full_name');
                $table->string('short_name')->nullable();
                $table->string('gender', 16)->default('male');
                $table->string('relation_type', 20)->default('child');
                $table->string('birth_date', 40)->nullable();
                $table->integer('birth_year')->nullable()->index();
                $table->boolean('is_deceased')->default(false)->index();
                $table->string('death_date', 40)->nullable();
                $table->integer('death_year')->nullable()->index();
                $table->text('death_note')->nullable();
                $table->string('branch_color', 20)->nullable();
                $table->string('pastel_color', 20)->nullable();
                $table->string('photo')->nullable();
                $table->unsignedBigInteger('linked_tomb_id')->nullable()->index();
                $table->integer('sort_order')->default(1);
                $table->enum('status', ['active', 'inactive'])->default('active')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('family_tree_members');
        Schema::dropIfExists('family_tree_settings');
    }
};
