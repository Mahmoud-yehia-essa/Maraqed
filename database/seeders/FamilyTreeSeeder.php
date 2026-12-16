<?php

namespace Database\Seeders;

use App\Models\FamilyTreeMember;
use App\Models\FamilyTreeSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FamilyTreeSeeder extends Seeder
{
    public function run(): void
    {
        self::seedDefaultData(false);
    }

    public static function seedDefaultData(bool $forceReset = false): int
    {
        $setting = FamilyTreeSetting::first();
        if (!$setting) {
            $setting = FamilyTreeSetting::create([
                'tree_title' => 'شجرة عائلة آل معرفي',
                'tree_subtitle' => 'ذرية حيدر عبدالله الرئيس آل معرفي',
                'root_description' => 'السجل الكامل الموثق لأفراد وأجيال عائلة آل معرفي مع تواريخ الميلاد والوفاة.',
                'show_dates_on_nodes' => true,
                'show_deceased_badge' => true,
                'show_death_notes' => true,
                'default_display_mode' => 'normal',
                'initial_seed_completed' => false,
            ]);
        }

        if (!$forceReset && ($setting->initial_seed_completed || FamilyTreeMember::count() > 0)) {
            if (!$setting->initial_seed_completed && FamilyTreeMember::count() > 0) {
                $setting->update(['initial_seed_completed' => true]);
            }
            return FamilyTreeMember::count();
        }

        $jsonPath = database_path('data/family_tree_801.json');
        if (!file_exists($jsonPath)) {
            return 0;
        }

        $records = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($records) || empty($records)) {
            return 0;
        }

        $now = now();
        DB::transaction(function () use ($records, $forceReset, $setting, $now) {
            if ($forceReset) {
                DB::table('family_tree_members')->delete();
            }

            $rows = [];
            foreach ($records as $row) {
                $rows[] = [
                    'id' => (int) $row['id'],
                    'parent_id' => isset($row['parent_id']) && $row['parent_id'] !== null ? (int) $row['parent_id'] : null,
                    'full_name' => $row['full_name'],
                    'short_name' => $row['short_name'] ?? null,
                    'gender' => $row['gender'] ?? 'male',
                    'relation_type' => $row['relation_type'] ?? 'child',
                    'birth_date' => $row['birth_date'] ?? null,
                    'birth_year' => isset($row['birth_year']) && $row['birth_year'] !== null ? (int) $row['birth_year'] : null,
                    'is_deceased' => !empty($row['is_deceased']) ? 1 : 0,
                    'death_date' => $row['death_date'] ?? null,
                    'death_year' => isset($row['death_year']) && $row['death_year'] !== null ? (int) $row['death_year'] : null,
                    'death_note' => $row['death_note'] ?? null,
                    'branch_color' => $row['branch_color'] ?? '#2B6466',
                    'pastel_color' => $row['pastel_color'] ?? '#F3F8F7',
                    'photo' => null,
                    'linked_tomb_id' => null,
                    'sort_order' => isset($row['sort_order']) ? (int) $row['sort_order'] : 1,
                    'status' => $row['status'] ?? 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('family_tree_members')->insert($chunk);
            }

            $setting->update(['initial_seed_completed' => true]);
        });

        return count($records);
    }
}
