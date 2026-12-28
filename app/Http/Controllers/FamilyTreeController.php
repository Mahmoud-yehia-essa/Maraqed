<?php

namespace App\Http\Controllers;

use App\Models\FamilyTreeMember;
use App\Models\FamilyTreeRequest;
use App\Models\FamilyTreeSetting;
use App\Models\Tomb;
use Database\Seeders\FamilyTreeSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class FamilyTreeController extends Controller
{
    /**
     * Ensures all tables & upgraded columns exist and initial 801 members are seeded
     * automatically even on shared cPanel hosting without SSH artisan commands.
     */
    public static function ensureSchemaAndSeed(): FamilyTreeSetting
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
                $table->string('honor_badge', 120)->nullable();
                $table->string('occupation_or_title', 190)->nullable();
                $table->text('biography')->nullable();
                $table->string('branch_color', 20)->nullable();
                $table->string('pastel_color', 20)->nullable();
                $table->string('photo')->nullable();
                $table->text('gallery_images')->nullable();
                $table->unsignedBigInteger('linked_tomb_id')->nullable()->index();
                $table->integer('sort_order')->default(1);
                $table->enum('status', ['active', 'inactive'])->default('active')->index();
                $table->timestamps();
            });
        } else {
            // Auto-upgrade existing table seamlessly on cPanel
            $missingCols = [];
            foreach (['honor_badge', 'occupation_or_title', 'biography', 'gallery_images'] as $col) {
                if (!Schema::hasColumn('family_tree_members', $col)) {
                    $missingCols[] = $col;
                }
            }
            if (!empty($missingCols)) {
                Schema::table('family_tree_members', function (Blueprint $table) use ($missingCols) {
                    if (in_array('honor_badge', $missingCols, true)) {
                        $table->string('honor_badge', 120)->nullable();
                    }
                    if (in_array('occupation_or_title', $missingCols, true)) {
                        $table->string('occupation_or_title', 190)->nullable();
                    }
                    if (in_array('biography', $missingCols, true)) {
                        $table->text('biography')->nullable();
                    }
                    if (in_array('gallery_images', $missingCols, true)) {
                        $table->text('gallery_images')->nullable();
                    }
                });
            }
        }

        if (!Schema::hasTable('family_tree_requests')) {
            Schema::create('family_tree_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_type', 30)->default('new_child')->index();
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
                $table->string('status', 20)->default('pending')->index();
                $table->text('admin_note')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        FamilyTreeSeeder::seedDefaultData(false);

        // Auto-tag documented martyr badge if not yet tagged
        FamilyTreeMember::whereNull('honor_badge')
            ->where('full_name', 'like', '%شهيد الوطن%')
            ->update(['honor_badge' => 'شهيد الوطن']);

        return FamilyTreeSetting::firstOrCreate(
            ['id' => 1],
            [
                'tree_title' => 'شجرة عائلة آل معرفي',
                'tree_subtitle' => 'ذرية حيدر عبدالله الرئيس آل معرفي',
                'root_description' => 'السجل الكامل الموثق لأفراد وأجيال عائلة آل معرفي مع تواريخ الميلاد والوفاة.',
                'show_dates_on_nodes' => true,
                'show_deceased_badge' => true,
                'show_death_notes' => true,
                'default_display_mode' => 'normal',
                'initial_seed_completed' => true,
            ]
        );
    }

    /**
     * Main cPanel dashboard for managing & exploring the entire Family Tree.
     */
    public function allFamilyTree(Request $request)
    {
        $setting = self::ensureSchemaAndSeed();

        $members = FamilyTreeMember::orderBy('sort_order')->orderBy('id')->get();
        $memberById = $members->keyBy('id');

        $childrenByParent = [];
        $roots = [];
        foreach ($members as $m) {
            if ($m->parent_id && isset($memberById[$m->parent_id])) {
                $childrenByParent[$m->parent_id][] = $m;
            } else {
                $roots[] = $m;
            }
        }

        $maxDepth = 0;
        $computeDepth = function ($nodeId, $depth) use (&$computeDepth, &$childrenByParent, &$maxDepth) {
            if ($depth > $maxDepth) {
                $maxDepth = $depth;
            }
            if (!empty($childrenByParent[$nodeId])) {
                foreach ($childrenByParent[$nodeId] as $ch) {
                    $nextD = ($ch->relation_type === 'spouse') ? $depth : ($depth + 1);
                    $computeDepth($ch->id, $nextD);
                }
            }
        };
        foreach ($roots as $r) {
            $computeDepth($r->id, 1);
        }

        $pendingRequestsCount = FamilyTreeRequest::where('status', 'pending')->count();

        $stats = [
            'total' => $members->count(),
            'living' => $members->where('is_deceased', false)->count(),
            'deceased' => $members->where('is_deceased', true)->count(),
            'active' => $members->where('status', 'active')->count(),
            'generations' => $maxDepth,
            'pending_requests' => $pendingRequestsCount,
        ];

        $filter = $request->query('filter', 'all');
        $filteredMembers = $members;
        if ($filter === 'living') {
            $filteredMembers = $members->where('is_deceased', false);
        } elseif ($filter === 'deceased') {
            $filteredMembers = $members->where('is_deceased', true);
        } elseif ($filter === 'inactive') {
            $filteredMembers = $members->where('status', 'inactive');
        }

        return view('admin.family_tree.all_family_tree', compact(
            'setting',
            'members',
            'filteredMembers',
            'memberById',
            'childrenByParent',
            'roots',
            'stats',
            'filter'
        ));
    }

    public function addFamilyMember(Request $request)
    {
        self::ensureSchemaAndSeed();

        $members = FamilyTreeMember::orderBy('id')->get();
        $selectedParentId = $request->query('parent_id');
        $selectedParent = $selectedParentId ? FamilyTreeMember::find($selectedParentId) : null;
        $tombs = Schema::hasTable('tombs')
            ? Tomb::select('id', 'Name', 'DeathDate', 'BlockNumber')->orderBy('Name')->get()
            : collect();

        return view('admin.family_tree.add_family_member', compact(
            'members',
            'selectedParent',
            'tombs'
        ));
    }

    public function storeFamilyMember(Request $request)
    {
        self::ensureSchemaAndSeed();

        $request->validate([
            'full_name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:120',
            'parent_id' => 'nullable|integer|exists:family_tree_members,id',
            'gender' => 'required|in:male,female',
            'relation_type' => 'required|in:root,child,spouse',
            'birth_date' => 'nullable|string|max:40',
            'death_date' => 'nullable|string|max:40',
            'death_note' => 'nullable|string|max:1000',
            'honor_badge' => 'nullable|string|max:120',
            'occupation_or_title' => 'nullable|string|max:190',
            'biography' => 'nullable|string|max:5000',
            'branch_color' => 'nullable|string|max:20',
            'linked_tomb_id' => 'nullable|integer',
            'sort_order' => 'nullable|integer|min:0',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:6000',
            'gallery_files.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:6000',
        ], [
            'full_name.required' => 'يرجى إدخال الاسم الكامل للفرد.',
        ]);

        $parent = $request->parent_id ? FamilyTreeMember::find($request->parent_id) : null;

        $branchColor = $request->branch_color;
        if ($request->boolean('inherit_parent_color') && $parent && $parent->branch_color) {
            $branchColor = $parent->branch_color;
        }
        if (empty($branchColor)) {
            $branchColor = $parent->branch_color ?? '#2B6466';
        }

        $birthDate = trim((string) $request->birth_date) ?: null;
        $deathDate = trim((string) $request->death_date) ?: null;
        $isDeceased = $request->boolean('is_deceased') || !empty($deathDate);

        if (!$isDeceased) {
            $deathDate = null;
        }

        $dir = public_path('family_tree_photos');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $photoName = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $photoName = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $photoName);
        }

        $galleryList = [];
        if ($request->hasFile('gallery_files')) {
            foreach ($request->file('gallery_files') as $gFile) {
                if ($gFile && $gFile->isValid()) {
                    $gName = 'gal_' . date('YmdHi') . '_' . uniqid() . '.' . $gFile->getClientOriginalExtension();
                    $gFile->move($dir, $gName);
                    $galleryList[] = $gName;
                }
            }
        }

        $nextOrder = $request->filled('sort_order')
            ? (int) $request->sort_order
            : ((int) FamilyTreeMember::where('parent_id', $request->parent_id)->max('sort_order') + 1);

        $shortName = trim((string) $request->short_name);
        if ($shortName === '') {
            $shortName = self::deriveShortName($request->full_name);
        }

        FamilyTreeMember::create([
            'parent_id' => $request->parent_id ?: null,
            'full_name' => trim($request->full_name),
            'short_name' => $shortName,
            'gender' => $request->gender,
            'relation_type' => $request->parent_id ? $request->relation_type : 'root',
            'birth_date' => $birthDate,
            'birth_year' => self::extractYear($birthDate),
            'is_deceased' => $isDeceased,
            'death_date' => $deathDate,
            'death_year' => self::extractYear($deathDate),
            'death_note' => $isDeceased ? (trim((string) $request->death_note) ?: null) : null,
            'honor_badge' => trim((string) $request->honor_badge) ?: null,
            'occupation_or_title' => trim((string) $request->occupation_or_title) ?: null,
            'biography' => trim((string) $request->biography) ?: null,
            'branch_color' => $branchColor,
            'pastel_color' => $parent->pastel_color ?? '#F3F8F7',
            'photo' => $photoName,
            'gallery_images' => !empty($galleryList) ? $galleryList : null,
            'linked_tomb_id' => $request->linked_tomb_id ?: null,
            'sort_order' => $nextOrder,
            'status' => $request->input('status', 'active') === 'inactive' ? 'inactive' : 'active',
        ]);

        return redirect()->route('all.family.tree')->with([
            'message' => 'تمت إضافة الفرد إلى شجرة العائلة بنجاح',
            'alert-type' => 'success',
        ]);
    }

    public function editFamilyMember($id)
    {
        self::ensureSchemaAndSeed();

        $member = FamilyTreeMember::findOrFail($id);
        $members = FamilyTreeMember::where('id', '!=', $member->id)->orderBy('id')->get();
        $childrenCount = FamilyTreeMember::where('parent_id', $member->id)->count();
        $tombs = Schema::hasTable('tombs')
            ? Tomb::select('id', 'Name', 'DeathDate', 'BlockNumber')->orderBy('Name')->get()
            : collect();

        return view('admin.family_tree.edit_family_member', compact(
            'member',
            'members',
            'childrenCount',
            'tombs'
        ));
    }

    public function updateFamilyMember(Request $request)
    {
        self::ensureSchemaAndSeed();

        $member = FamilyTreeMember::findOrFail($request->id);

        $request->validate([
            'full_name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:120',
            'parent_id' => 'nullable|integer|exists:family_tree_members,id',
            'gender' => 'required|in:male,female',
            'relation_type' => 'required|in:root,child,spouse',
            'birth_date' => 'nullable|string|max:40',
            'death_date' => 'nullable|string|max:40',
            'death_note' => 'nullable|string|max:1000',
            'honor_badge' => 'nullable|string|max:120',
            'occupation_or_title' => 'nullable|string|max:190',
            'biography' => 'nullable|string|max:5000',
            'branch_color' => 'nullable|string|max:20',
            'linked_tomb_id' => 'nullable|integer',
            'sort_order' => 'nullable|integer|min:0',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:6000',
            'gallery_files.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:6000',
        ], [
            'full_name.required' => 'يرجى إدخال الاسم الكامل للفرد.',
        ]);

        $newParentId = $request->parent_id ? (int) $request->parent_id : null;
        if ($newParentId !== null) {
            if ($newParentId === (int) $member->id || self::isDescendantOf($newParentId, (int) $member->id)) {
                return redirect()->back()->with([
                    'message' => 'لا يمكن اختيار أحد الأبناء أو الأحفاد كأب لهذا الفرد لمنع تكرار الحلقة.',
                    'alert-type' => 'error',
                ]);
            }
        }

        $birthDate = trim((string) $request->birth_date) ?: null;
        $deathDate = trim((string) $request->death_date) ?: null;
        $isDeceased = $request->boolean('is_deceased') || !empty($deathDate);
        if (!$isDeceased) {
            $deathDate = null;
        }

        $dir = public_path('family_tree_photos');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $photoName = $member->photo;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $newPhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $newPhoto);

            if (!empty($photoName) && file_exists($dir . '/' . $photoName)) {
                @unlink($dir . '/' . $photoName);
            }
            $photoName = $newPhoto;
        }

        // Manage Historical Photo & Document Gallery
        $existingGallery = is_array($member->gallery_images) ? $member->gallery_images : [];
        $toRemove = (array) $request->input('remove_gallery', []);
        if (!empty($toRemove)) {
            $kept = [];
            foreach ($existingGallery as $imgFile) {
                if (in_array($imgFile, $toRemove, true)) {
                    if (file_exists($dir . '/' . $imgFile)) {
                        @unlink($dir . '/' . $imgFile);
                    }
                } else {
                    $kept[] = $imgFile;
                }
            }
            $existingGallery = $kept;
        }

        if ($request->hasFile('gallery_files')) {
            foreach ($request->file('gallery_files') as $gFile) {
                if ($gFile && $gFile->isValid()) {
                    $gName = 'gal_' . date('YmdHi') . '_' . uniqid() . '.' . $gFile->getClientOriginalExtension();
                    $gFile->move($dir, $gName);
                    $existingGallery[] = $gName;
                }
            }
        }

        $branchColor = $request->branch_color ?: ($member->branch_color ?: '#2B6466');
        $shortName = trim((string) $request->short_name);
        if ($shortName === '') {
            $shortName = self::deriveShortName($request->full_name);
        }

        $member->update([
            'parent_id' => $newParentId,
            'full_name' => trim($request->full_name),
            'short_name' => $shortName,
            'gender' => $request->gender,
            'relation_type' => $newParentId ? $request->relation_type : 'root',
            'birth_date' => $birthDate,
            'birth_year' => self::extractYear($birthDate),
            'is_deceased' => $isDeceased,
            'death_date' => $deathDate,
            'death_year' => self::extractYear($deathDate),
            'death_note' => $isDeceased ? (trim((string) $request->death_note) ?: null) : null,
            'honor_badge' => trim((string) $request->honor_badge) ?: null,
            'occupation_or_title' => trim((string) $request->occupation_or_title) ?: null,
            'biography' => trim((string) $request->biography) ?: null,
            'branch_color' => $branchColor,
            'photo' => $photoName,
            'gallery_images' => !empty($existingGallery) ? array_values($existingGallery) : null,
            'linked_tomb_id' => $request->linked_tomb_id ?: null,
            'sort_order' => $request->filled('sort_order') ? (int) $request->sort_order : $member->sort_order,
            'status' => $request->input('status', 'active') === 'inactive' ? 'inactive' : 'active',
        ]);

        if ($request->boolean('apply_color_to_descendants')) {
            self::applyColorToSubtree((int) $member->id, $branchColor);
        }

        return redirect()->route('all.family.tree')->with([
            'message' => 'تم تحديث بيانات الفرد في شجرة العائلة بنجاح',
            'alert-type' => 'success',
        ]);
    }

    public function memberActive($id)
    {
        self::ensureSchemaAndSeed();
        FamilyTreeMember::findOrFail($id)->update(['status' => 'active']);
        return redirect()->back()->with([
            'message' => 'تم إظهار الفرد في شجرة العائلة',
            'alert-type' => 'success',
        ]);
    }

    public function memberInactive($id)
    {
        self::ensureSchemaAndSeed();
        FamilyTreeMember::findOrFail($id)->update(['status' => 'inactive']);
        return redirect()->back()->with([
            'message' => 'تم إخفاء الفرد من العرض في التطبيق',
            'alert-type' => 'info',
        ]);
    }

    public function deleteFamilyMember(Request $request, $id)
    {
        self::ensureSchemaAndSeed();
        $member = FamilyTreeMember::findOrFail($id);
        $childrenCount = FamilyTreeMember::where('parent_id', $member->id)->count();

        if ($childrenCount > 0 && !$request->boolean('cascade')) {
            return redirect()->back()->with([
                'message' => "لا يمكن حذف «{$member->full_name}» مباشرة لأن تحته ({$childrenCount}) من الأبناء المتفرعين. يمكنك إخفاؤه أو نقل أبنائه أولاً.",
                'alert-type' => 'warning',
            ]);
        }

        if ($childrenCount > 0 && $request->boolean('cascade')) {
            self::deleteSubtreeIds((int) $member->id);
        } else {
            if (!empty($member->photo)) {
                $path = public_path('family_tree_photos/' . $member->photo);
                if (file_exists($path)) {
                    @unlink($path);
                }
            }
            $member->delete();
        }

        return redirect()->route('all.family.tree')->with([
            'message' => 'تم الحذف من شجرة العائلة بنجاح',
            'alert-type' => 'success',
        ]);
    }

    /**
     * Inline AJAX photo upload / replacement directly from the Family Tree table without page reload.
     */
    public function updateMemberPhotoAjax(Request $request, $id)
    {
        self::ensureSchemaAndSeed();
        $member = FamilyTreeMember::findOrFail($id);

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:6000',
        ], [
            'photo.required' => 'يرجى اختيار ملف صورة صالح.',
            'photo.image' => 'الملف المختار يجب أن يكون صورة.',
            'photo.mimes' => 'الصيغ المدعومة: JPG, PNG, WEBP, GIF.',
            'photo.max' => 'حجم الصورة يجب ألا يتجاوز 6 ميجابايت.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $dir = public_path('family_tree_photos');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file = $request->file('photo');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $newPhoto = date('YmdHi') . '_' . uniqid() . '.' . $ext;
        $file->move($dir, $newPhoto);

        $oldPhoto = $member->photo;
        if (!empty($oldPhoto) && is_file($dir . '/' . $oldPhoto)) {
            @unlink($dir . '/' . $oldPhoto);
        }

        $member->update(['photo' => $newPhoto]);

        return response()->json([
            'status' => true,
            'member_id' => (int) $member->id,
            'full_name' => $member->full_name,
            'photo_url' => url('family_tree_photos/' . $newPhoto) . '?v=' . time(),
            'raw_photo_url' => url('family_tree_photos/' . $newPhoto),
            'message' => 'تم تحديث صورة «' . $member->full_name . '» بنجاح.',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Inline AJAX photo removal directly from the Family Tree table without page reload.
     */
    public function deleteMemberPhotoAjax(Request $request, $id)
    {
        self::ensureSchemaAndSeed();
        $member = FamilyTreeMember::findOrFail($id);

        $dir = public_path('family_tree_photos');
        if (!empty($member->photo) && is_file($dir . '/' . $member->photo)) {
            @unlink($dir . '/' . $member->photo);
        }

        $member->update(['photo' => null]);

        return response()->json([
            'status' => true,
            'member_id' => (int) $member->id,
            'full_name' => $member->full_name,
            'message' => 'تم حذف صورة «' . $member->full_name . '» بنجاح.',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function settingsFamilyTree()
    {
        $setting = self::ensureSchemaAndSeed();
        $totalCount = FamilyTreeMember::count();
        return view('admin.family_tree.settings_family_tree', compact('setting', 'totalCount'));
    }

    public function updateSettingsFamilyTree(Request $request)
    {
        $setting = self::ensureSchemaAndSeed();

        $request->validate([
            'tree_title' => 'required|string|max:200',
            'tree_subtitle' => 'nullable|string|max:255',
            'root_description' => 'nullable|string|max:2000',
            'default_display_mode' => 'required|in:normal,ar',
        ]);

        $setting->update([
            'tree_title' => trim($request->tree_title),
            'tree_subtitle' => trim((string) $request->tree_subtitle),
            'root_description' => trim((string) $request->root_description) ?: null,
            'show_dates_on_nodes' => $request->boolean('show_dates_on_nodes'),
            'show_deceased_badge' => $request->boolean('show_deceased_badge'),
            'show_death_notes' => $request->boolean('show_death_notes'),
            'default_display_mode' => $request->default_display_mode,
        ]);

        return redirect()->back()->with([
            'message' => 'تم حفظ إعدادات شجرة العائلة بنجاح وستنعكس مباشرة في التطبيق',
            'alert-type' => 'success',
        ]);
    }

    // =========================================================================
    // Idea #8: Crowdsourced Family Tree Requests (Mobile API + Admin Approval)
    // =========================================================================

    public function submitUpdateRequestApi(Request $request)
    {
        self::ensureSchemaAndSeed();

        $requestType = $request->input('request_type') === 'update_member'
            ? 'update_member'
            : 'new_child';

        $requesterName = trim((string) $request->input('requester_name'));
        if ($requesterName === '') {
            return response()->json([
                'status' => false,
                'message' => 'يرجى إدخال اسم مقدّم الطلب للتوثيق.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        if ($requestType === 'new_child' && trim((string) $request->input('proposed_full_name')) === '') {
            return response()->json([
                'status' => false,
                'message' => 'يرجى إدخال الاسم الكامل للمولود أو الفرع المقترح.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $birthDateInput = self::normalizeArabicDigits(trim((string) $request->input('proposed_birth_date')));
        if ($birthDateInput === '') {
            return response()->json([
                'status' => false,
                'message' => 'يرجى اختيار تاريخ الميلاد (اليوم والشهر والسنة).',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $requesterPhone = self::normalizeArabicDigits(trim((string) $request->input('requester_phone')));
        $phoneDigitsOnly = preg_replace('/\D+/', '', $requesterPhone);
        if ($requesterPhone === '' || strlen((string) $phoneDigitsOnly) < 7) {
            return response()->json([
                'status' => false,
                'message' => 'يرجى إدخال رقم هاتف صحيح للتواصل.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        if (!$request->hasFile('photo') || !$request->file('photo')->isValid()) {
            return response()->json([
                'status' => false,
                'message' => 'يرجى إرفاق صورة شخصية أو وثيقة رسمية / تاريخية.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'heic', 'heif', 'pdf', 'doc', 'docx'];
        $file = $request->file('photo');
        $rawExt = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $file->getClientOriginalExtension()));
        if ($rawExt === '' || !in_array($rawExt, $allowedExtensions, true)) {
            return response()->json([
                'status' => false,
                'message' => 'صيغة المرفق غير مدعومة؛ يرجى إرفاق صورة أو ملف PDF أو مستند Word.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $dir = public_path('family_tree_photos');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $photoName = 'req_' . date('YmdHi') . '_' . uniqid() . '.' . $rawExt;
        $file->move($dir, $photoName);

        $deathDateInput = self::normalizeArabicDigits(trim((string) $request->input('proposed_death_date')));

        $created = FamilyTreeRequest::create([
            'request_type' => $requestType,
            'target_member_id' => $request->filled('target_member_id') ? (int) $request->input('target_member_id') : null,
            'proposed_full_name' => trim((string) $request->input('proposed_full_name')) ?: null,
            'proposed_short_name' => trim((string) $request->input('proposed_short_name')) ?: null,
            'proposed_gender' => $request->input('proposed_gender') === 'female' ? 'female' : 'male',
            'proposed_relation_type' => in_array($request->input('proposed_relation_type'), ['child', 'spouse'], true)
                ? $request->input('proposed_relation_type')
                : 'child',
            'proposed_birth_date' => $birthDateInput ?: null,
            'proposed_is_deceased' => $request->boolean('proposed_is_deceased'),
            'proposed_death_date' => $deathDateInput ?: null,
            'proposed_death_note' => trim((string) $request->input('proposed_death_note')) ?: null,
            'proposed_honor_badge' => trim((string) $request->input('proposed_honor_badge')) ?: null,
            'proposed_occupation' => trim((string) $request->input('proposed_occupation')) ?: null,
            'proposed_biography' => trim((string) $request->input('proposed_biography')) ?: null,
            'proposed_photo' => $photoName,
            'requester_name' => $requesterName,
            'requester_phone' => $requesterPhone,
            'requester_note' => trim((string) $request->input('requester_note')) ?: null,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'تم إرسال طلب التحديث إلى إدارة شجرة العائلة بنجاح، وسيظهر في الشجرة فور اعتماده.',
            'request_id' => $created->id,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function requestsFamilyTree(Request $request)
    {
        self::ensureSchemaAndSeed();

        $statusFilter = $request->query('status', 'pending');
        $query = FamilyTreeRequest::with('targetMember')->orderByDesc('id');
        if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $statusFilter);
        }
        $requests = $query->get();

        $counts = [
            'pending' => FamilyTreeRequest::where('status', 'pending')->count(),
            'approved' => FamilyTreeRequest::where('status', 'approved')->count(),
            'rejected' => FamilyTreeRequest::where('status', 'rejected')->count(),
        ];

        return view('admin.family_tree.requests_family_tree', compact(
            'requests',
            'statusFilter',
            'counts'
        ));
    }

    public function approveFamilyTreeRequest(Request $request, $id)
    {
        self::ensureSchemaAndSeed();

        $reqItem = FamilyTreeRequest::findOrFail($id);
        if ($reqItem->status === 'approved') {
            return redirect()->back()->with([
                'message' => 'تم اعتماد هذا الطلب مسبقاً.',
                'alert-type' => 'info',
            ]);
        }

        if ($reqItem->request_type === 'new_child') {
            $parent = $reqItem->target_member_id ? FamilyTreeMember::find($reqItem->target_member_id) : null;
            $fullName = $reqItem->proposed_full_name ?: 'فرد جديد';
            $shortName = $reqItem->proposed_short_name ?: self::deriveShortName($fullName);
            $nextOrder = (int) FamilyTreeMember::where('parent_id', optional($parent)->id)->max('sort_order') + 1;

            $isDeceased = (bool) $reqItem->proposed_is_deceased || !empty($reqItem->proposed_death_date);

            $newMember = FamilyTreeMember::create([
                'parent_id' => optional($parent)->id,
                'full_name' => $fullName,
                'short_name' => $shortName,
                'gender' => $reqItem->proposed_gender ?: 'male',
                'relation_type' => $parent ? ($reqItem->proposed_relation_type ?: 'child') : 'root',
                'birth_date' => $reqItem->proposed_birth_date,
                'birth_year' => self::extractYear($reqItem->proposed_birth_date),
                'is_deceased' => $isDeceased,
                'death_date' => $isDeceased ? $reqItem->proposed_death_date : null,
                'death_year' => $isDeceased ? self::extractYear($reqItem->proposed_death_date) : null,
                'death_note' => $isDeceased ? $reqItem->proposed_death_note : null,
                'honor_badge' => $reqItem->proposed_honor_badge,
                'occupation_or_title' => $reqItem->proposed_occupation,
                'biography' => $reqItem->proposed_biography,
                'branch_color' => optional($parent)->branch_color ?? '#2B6466',
                'pastel_color' => optional($parent)->pastel_color ?? '#F3F8F7',
                'photo' => self::isImageAttachment($reqItem->proposed_photo) ? $reqItem->proposed_photo : null,
                'sort_order' => $nextOrder,
                'status' => 'active',
            ]);

            $reqItem->update([
                'status' => 'approved',
                'approved_member_id' => $newMember->id,
                'admin_note' => trim((string) $request->input('admin_note')) ?: null,
                'reviewed_at' => now(),
            ]);
        } else {
            $target = $reqItem->target_member_id ? FamilyTreeMember::find($reqItem->target_member_id) : null;
            if (!$target) {
                return redirect()->back()->with([
                    'message' => 'لم يتم العثور على الفرد المستهدف للتحديث.',
                    'alert-type' => 'error',
                ]);
            }

            $updates = [];
            if (!empty($reqItem->proposed_full_name)) {
                $updates['full_name'] = $reqItem->proposed_full_name;
                $updates['short_name'] = $reqItem->proposed_short_name ?: self::deriveShortName($reqItem->proposed_full_name);
            }
            if (!empty($reqItem->proposed_birth_date)) {
                $updates['birth_date'] = $reqItem->proposed_birth_date;
                $updates['birth_year'] = self::extractYear($reqItem->proposed_birth_date);
            }
            if ($reqItem->proposed_is_deceased || !empty($reqItem->proposed_death_date)) {
                $updates['is_deceased'] = true;
                if (!empty($reqItem->proposed_death_date)) {
                    $updates['death_date'] = $reqItem->proposed_death_date;
                    $updates['death_year'] = self::extractYear($reqItem->proposed_death_date);
                }
            }
            if (!empty($reqItem->proposed_death_note)) {
                $updates['death_note'] = $reqItem->proposed_death_note;
            }
            if (!empty($reqItem->proposed_honor_badge)) {
                $updates['honor_badge'] = $reqItem->proposed_honor_badge;
            }
            if (!empty($reqItem->proposed_occupation)) {
                $updates['occupation_or_title'] = $reqItem->proposed_occupation;
            }
            if (!empty($reqItem->proposed_biography)) {
                $updates['biography'] = $reqItem->proposed_biography;
            }
            if (!empty($reqItem->proposed_photo) && self::isImageAttachment($reqItem->proposed_photo)) {
                if (empty($target->photo)) {
                    $updates['photo'] = $reqItem->proposed_photo;
                } else {
                    $gal = is_array($target->gallery_images) ? $target->gallery_images : [];
                    $gal[] = $reqItem->proposed_photo;
                    $updates['gallery_images'] = array_values(array_unique($gal));
                }
            }

            if (!empty($updates)) {
                $target->update($updates);
            }

            $reqItem->update([
                'status' => 'approved',
                'approved_member_id' => $target->id,
                'admin_note' => trim((string) $request->input('admin_note')) ?: null,
                'reviewed_at' => now(),
            ]);
        }

        return redirect()->back()->with([
            'message' => 'تم اعتماد الطلب وتحديث شجرة العائلة مباشرةً بنجاح!',
            'alert-type' => 'success',
        ]);
    }

    public function rejectFamilyTreeRequest(Request $request, $id)
    {
        self::ensureSchemaAndSeed();
        $reqItem = FamilyTreeRequest::findOrFail($id);
        $reqItem->update([
            'status' => 'rejected',
            'admin_note' => trim((string) $request->input('admin_note')) ?: null,
            'reviewed_at' => now(),
        ]);

        return redirect()->back()->with([
            'message' => 'تم رفض الطلب وحفظه في الأرشيف.',
            'alert-type' => 'info',
        ]);
    }

    public function deleteFamilyTreeRequest($id)
    {
        self::ensureSchemaAndSeed();
        $reqItem = FamilyTreeRequest::findOrFail($id);
        $photoName = trim((string) ($reqItem->proposed_photo ?? ''));

        $reqItem->delete();

        // Safely remove the uploaded attachment only if no tree member or other request uses it
        if ($photoName !== '') {
            $usedByMember = FamilyTreeMember::where('photo', $photoName)
                ->orWhere('gallery_images', 'like', '%' . $photoName . '%')
                ->exists();
            $usedByOtherReq = FamilyTreeRequest::where('proposed_photo', $photoName)->exists();

            if (!$usedByMember && !$usedByOtherReq) {
                $fullPath = public_path('family_tree_photos/' . $photoName);
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }

        return redirect()->back()->with([
            'message' => 'تم حذف الطلب نهائياً بنجاح.',
            'alert-type' => 'success',
        ]);
    }

    // =========================================================================
    // Idea #10: Smart Auto Tomb Matching & Excel (UTF-8 CSV) Export/Import
    // =========================================================================

    public function autoMatchTombsPage()
    {
        self::ensureSchemaAndSeed();

        $deceasedMembers = FamilyTreeMember::where('is_deceased', true)->orderBy('id')->get();
        $tombs = Schema::hasTable('tombs') ? Tomb::all() : collect();

        $preTokenizedTombs = [];
        foreach ($tombs as $t) {
            $tokens = self::tokenizeArabicNameForMatch((string) $t->Name);
            $parsed = self::extractCoreAndTail($tokens);
            if (!empty($parsed['core'])) {
                $dYear = self::extractYear((string) $t->DeathDate);
                $bYear = self::extractYear((string) ($t->birthDateFull ?? ''));
                if (!$bYear && $dYear && is_numeric(trim((string) ($t->BirtDate ?? '')))) {
                    $age = (int) trim((string) $t->BirtDate);
                    if ($age > 0 && $age < 130) {
                        $bYear = $dYear - $age;
                    }
                }
                $preTokenizedTombs[] = [
                    'tomb' => $t,
                    'core' => $parsed['core'],
                    'has_tail' => $parsed['has_tail'],
                    'birth_year' => $bYear,
                    'death_year' => $dYear,
                ];
            }
        }

        $suggestions = [];
        $alreadyLinkedCount = 0;

        foreach ($deceasedMembers as $member) {
            if (!empty($member->linked_tomb_id)) {
                $alreadyLinkedCount++;
            }
            $mTokens = self::tokenizeArabicNameForMatch($member->full_name);
            $mParsed = self::extractCoreAndTail($mTokens);
            $mCore = $mParsed['core'];
            if (empty($mCore)) {
                continue;
            }
            $mYear = $member->death_year ?: self::extractYear($member->death_date);
            $mBirthYear = $member->birth_year ?: self::extractYear($member->birth_date);

            $bestTomb = null;
            $bestScore = 0;

            foreach ($preTokenizedTombs as $cand) {
                $tCore = $cand['core'];
                if ($mCore[0] !== $tCore[0]) {
                    continue;
                }

                $tYear = $cand['death_year'];
                $tBirthYear = $cand['birth_year'];
                $score = 0;

                if (count($mCore) >= 3 && count($tCore) >= 3) {
                    if ($mCore[0] !== $tCore[0] || $mCore[1] !== $tCore[1] || $mCore[2] !== $tCore[2]) {
                        continue;
                    }
                    if (count($mCore) >= 4 && count($tCore) >= 4 && $mCore[3] !== $tCore[3]) {
                        continue;
                    }
                    $score = 75 + ((count($mCore) >= 4 && count($tCore) >= 4 && $mCore[3] === $tCore[3]) ? 12 : 0);
                } elseif (count($mCore) === count($tCore) && $mParsed['has_tail'] && $cand['has_tail']) {
                    if ($mCore !== $tCore) {
                        continue;
                    }
                    if (count($mCore) === 2) {
                        $score = 68;
                    } elseif (count($mCore) === 1) {
                        if ((!$mYear || !$tYear) && (!$mBirthYear || !$tBirthYear)) {
                            continue;
                        }
                        $score = 62;
                    } else {
                        continue;
                    }
                } elseif (count($mCore) >= 2 && count($tCore) >= 2 && $mCore[0] === $tCore[0] && $mCore[1] === $tCore[1] && $mParsed['has_tail'] && $cand['has_tail']) {
                    if ($mYear && $tYear && abs($mYear - $tYear) <= 1) {
                        $score = 60;
                    } else {
                        continue;
                    }
                } else {
                    continue;
                }

                if ($mYear && $tYear) {
                    $diff = abs($mYear - $tYear);
                    if ($diff === 0) {
                        $score += 18;
                    } elseif ($diff <= 2) {
                        $score += 10;
                    } else {
                        continue;
                    }
                }

                if ($mBirthYear && $tBirthYear) {
                    $bDiff = abs($mBirthYear - $tBirthYear);
                    if ($bDiff === 0) {
                        $score += 14;
                    } elseif ($bDiff <= 3) {
                        $score += 7;
                    } elseif ($bDiff > 10) {
                        continue;
                    }
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestTomb = $cand['tomb'];
                }
            }

            if ($bestTomb && $bestScore >= 62) {
                $suggestions[] = [
                    'member' => $member,
                    'tomb' => $bestTomb,
                    'confidence' => min(100, $bestScore),
                    'already_same' => ((int) $member->linked_tomb_id === (int) $bestTomb->id),
                ];
            }
        }

        return view('admin.family_tree.tomb_matching_family_tree', [
            'deceasedCount' => $deceasedMembers->count(),
            'totalTombsCount' => $tombs->count(),
            'alreadyLinkedCount' => $alreadyLinkedCount,
            'suggestions' => $suggestions,
        ]);
    }

    public function applyAutoTombMatches(Request $request)
    {
        self::ensureSchemaAndSeed();

        $pairs = (array) $request->input('matches', []);
        $applied = 0;
        foreach ($pairs as $memberId => $tombId) {
            if ($memberId && $tombId) {
                $updated = FamilyTreeMember::where('id', (int) $memberId)
                    ->update(['linked_tomb_id' => (int) $tombId]);
                if ($updated) {
                    $applied++;
                }
            }
        }

        return redirect()->back()->with([
            'message' => "تم اعتماد وربط ({$applied}) من أفراد الشجرة المتوفين بمراقدهم بنجاح!",
            'alert-type' => 'success',
        ]);
    }

    public function exportFamilyTreeCsv()
    {
        self::ensureSchemaAndSeed();
        $members = FamilyTreeMember::orderBy('id')->get();
        $fileName = 'marafie_family_tree_' . date('Y_m_d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($members) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel opens Arabic columns cleanly
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'id',
                'parent_id',
                'full_name',
                'short_name',
                'gender',
                'relation_type',
                'birth_date',
                'is_deceased',
                'death_date',
                'death_note',
                'honor_badge',
                'occupation_or_title',
                'biography',
                'branch_color',
                'linked_tomb_id',
                'sort_order',
                'status',
            ]);

            foreach ($members as $m) {
                fputcsv($out, [
                    $m->id,
                    $m->parent_id,
                    $m->full_name,
                    $m->short_name,
                    $m->gender,
                    $m->relation_type,
                    $m->birth_date,
                    $m->is_deceased ? '1' : '0',
                    $m->death_date,
                    $m->death_note,
                    $m->honor_badge,
                    $m->occupation_or_title,
                    $m->biography,
                    $m->branch_color,
                    $m->linked_tomb_id,
                    $m->sort_order,
                    $m->status,
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importFamilyTreeCsv(Request $request)
    {
        self::ensureSchemaAndSeed();

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10000',
        ], [
            'csv_file.required' => 'يرجى اختيار ملف CSV المصدّر من Excel.',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $rawContent = file_get_contents($path);
        // Strip UTF-8 BOM if present
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        $lines = preg_split('/\r\n|\r|\n/', $rawContent);
        if (count($lines) < 2) {
            return redirect()->back()->with([
                'message' => 'الملف فارغ أو غير صالح.',
                'alert-type' => 'error',
            ]);
        }

        $firstLine = $lines[0];
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        $header = array_map('trim', str_getcsv($firstLine, $delimiter));
        $colIndex = array_flip($header);

        if (!isset($colIndex['full_name'])) {
            return redirect()->back()->with([
                'message' => 'لم يتم العثور على عمود full_name في الملف. يرجى استخدام قالب التصدير المعتمد.',
                'alert-type' => 'error',
            ]);
        }

        $updatedCount = 0;
        $createdCount = 0;

        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }
            $row = str_getcsv($line, $delimiter);
            $get = function (string $key) use ($row, $colIndex) {
                if (!isset($colIndex[$key])) {
                    return null;
                }
                $val = $row[$colIndex[$key]] ?? null;
                $val = is_string($val) ? trim($val) : $val;
                return ($val === '' || $val === null) ? null : $val;
            };

            $fullName = $get('full_name');
            if (!$fullName) {
                continue;
            }

            $id = $get('id') ? (int) $get('id') : null;
            $parentId = $get('parent_id') ? (int) $get('parent_id') : null;
            $birthDate = $get('birth_date');
            $deathDate = $get('death_date');
            $isDeceasedRaw = strtolower((string) $get('is_deceased'));
            $isDeceased = in_array($isDeceasedRaw, ['1', 'true', 'yes', 'متوفى'], true) || !empty($deathDate);

            $data = [
                'parent_id' => $parentId,
                'full_name' => $fullName,
                'short_name' => $get('short_name') ?: self::deriveShortName($fullName),
                'gender' => $get('gender') === 'female' ? 'female' : 'male',
                'relation_type' => in_array($get('relation_type'), ['root', 'child', 'spouse'], true)
                    ? $get('relation_type')
                    : ($parentId ? 'child' : 'root'),
                'birth_date' => $birthDate,
                'birth_year' => self::extractYear($birthDate),
                'is_deceased' => $isDeceased,
                'death_date' => $isDeceased ? $deathDate : null,
                'death_year' => $isDeceased ? self::extractYear($deathDate) : null,
                'death_note' => $get('death_note'),
                'honor_badge' => $get('honor_badge'),
                'occupation_or_title' => $get('occupation_or_title'),
                'biography' => $get('biography'),
                'branch_color' => $get('branch_color') ?: '#2B6466',
                'linked_tomb_id' => $get('linked_tomb_id') ? (int) $get('linked_tomb_id') : null,
                'sort_order' => $get('sort_order') ? (int) $get('sort_order') : 1,
                'status' => $get('status') === 'inactive' ? 'inactive' : 'active',
            ];

            if ($id && FamilyTreeMember::where('id', $id)->exists()) {
                FamilyTreeMember::where('id', $id)->update($data);
                $updatedCount++;
            } else {
                FamilyTreeMember::create($data);
                $createdCount++;
            }
        }

        return redirect()->route('all.family.tree')->with([
            'message' => "تم استيراد ملف Excel/CSV بنجاح: تحديث ({$updatedCount}) فرد وإضافة ({$createdCount}) فرد جديد.",
            'alert-type' => 'success',
        ]);
    }

    public function exportFamilyTreeJson()
    {
        $setting = self::ensureSchemaAndSeed();
        $members = FamilyTreeMember::orderBy('id')->get();
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'settings' => $setting,
            'members' => $members,
        ];

        $fileName = 'marafie_family_tree_backup_' . date('Y_m_d_His') . '.json';
        return response()->json($payload, 200, [
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function restoreDefaultSeed()
    {
        self::ensureSchemaAndSeed();
        $count = FamilyTreeSeeder::seedDefaultData(true);
        return redirect()->route('all.family.tree')->with([
            'message' => "تمت استعادة البيانات الأصلية الموثقة للشجرة ({$count} اسم) بنجاح",
            'alert-type' => 'success',
        ]);
    }

    /**
     * Public REST API consumed by the Flutter Mobile App.
     */
    public function getFamilyTreeApi(Request $request)
    {
        $setting = self::ensureSchemaAndSeed();

        $allMembers = FamilyTreeMember::orderBy('sort_order')->orderBy('id')->get();

        $byId = $allMembers->keyBy('id');
        $activeCache = [];

        $isNodeVisible = function ($node) use (&$isNodeVisible, &$byId, &$activeCache) {
            if (isset($activeCache[$node->id])) {
                return $activeCache[$node->id];
            }
            if ($node->status !== 'active') {
                return $activeCache[$node->id] = false;
            }
            if ($node->parent_id === null) {
                return $activeCache[$node->id] = true;
            }
            if (!isset($byId[$node->parent_id])) {
                return $activeCache[$node->id] = false;
            }
            return $activeCache[$node->id] = $isNodeVisible($byId[$node->parent_id]);
        };

        $visibleMembers = $allMembers->filter($isNodeVisible)->values();

        $linkedTombIds = $visibleMembers->pluck('linked_tomb_id')->filter()->unique()->values()->all();
        $tombsById = [];
        if (!empty($linkedTombIds) && Schema::hasTable('tombs')) {
            $tombsById = Tomb::whereIn('id', $linkedTombIds)->get()->keyBy('id');
        }

        $membersPayload = $visibleMembers->map(function (FamilyTreeMember $m) use ($tombsById, $setting) {
            $linkedTomb = ($m->linked_tomb_id && isset($tombsById[$m->linked_tomb_id]))
                ? $tombsById[$m->linked_tomb_id]
                : null;

            $galleryFiles = is_array($m->gallery_images) ? $m->gallery_images : [];
            $galleryUrls = array_values(array_filter(array_map(function ($f) {
                return !empty($f) ? url('family_tree_photos/' . $f) : null;
            }, $galleryFiles)));

            return [
                'id' => $m->id,
                'parent_id' => $m->parent_id,
                'full_name' => $m->full_name,
                'short_name' => $m->short_name ?: self::deriveShortName($m->full_name),
                'gender' => $m->gender ?: 'male',
                'relation_type' => $m->relation_type ?: 'child',
                'birth_date' => $m->birth_date,
                'birth_year' => $m->birth_year,
                'is_deceased' => (bool) $m->is_deceased,
                'death_date' => $m->death_date,
                'death_year' => $m->death_year,
                'death_note' => $setting->show_death_notes ? $m->death_note : null,
                'honor_badge' => $m->honor_badge,
                'occupation_or_title' => $m->occupation_or_title,
                'biography' => $m->biography,
                'branch_color' => $m->branch_color ?: '#2B6466',
                'pastel_color' => $m->pastel_color ?: '#F3F8F7',
                'photo_url' => $m->photo ? url('family_tree_photos/' . $m->photo) : null,
                'gallery_urls' => $galleryUrls,
                'linked_tomb_id' => $m->linked_tomb_id,
                'linked_tomb' => $linkedTomb ? [
                    'id' => $linkedTomb->id,
                    'Name' => $linkedTomb->Name,
                    'Latitude' => $linkedTomb->Latitude,
                    'Longitude' => $linkedTomb->Longitude,
                    'BirtDate' => $linkedTomb->BirtDate,
                    'DeathDate' => $linkedTomb->DeathDate,
                    'BlockNumber' => $linkedTomb->BlockNumber,
                    'Vertical' => $linkedTomb->Vertical,
                    'Horizontal' => $linkedTomb->Horizontal,
                    'TombNumber' => $linkedTomb->TombNumber,
                    'DeathPhoto' => $linkedTomb->DeathPhoto,
                    'TombPlace' => $linkedTomb->TombPlace,
                    'InsideKuwait' => $linkedTomb->InsideKuwait,
                    'Photo2' => $linkedTomb->Photo2,
                    'qrCodeTomb' => $linkedTomb->qrCodeTomb,
                    'birthDateFull' => $linkedTomb->birthDateFull,
                ] : null,
                'sort_order' => $m->sort_order,
            ];
        });

        return response()->json([
            'status' => true,
            'settings' => [
                'tree_title' => $setting->tree_title,
                'tree_subtitle' => $setting->tree_subtitle,
                'root_description' => $setting->root_description,
                'show_dates_on_nodes' => (bool) $setting->show_dates_on_nodes,
                'show_deceased_badge' => (bool) $setting->show_deceased_badge,
                'show_death_notes' => (bool) $setting->show_death_notes,
                'default_display_mode' => $setting->default_display_mode ?: 'normal',
            ],
            'stats' => [
                'total_members' => $visibleMembers->count(),
                'living_count' => $visibleMembers->where('is_deceased', false)->count(),
                'deceased_count' => $visibleMembers->where('is_deceased', true)->count(),
            ],
            'members' => $membersPayload,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private static function tokenizeArabicNameForMatch(string $raw): array
    {
        $s = preg_replace('/\([^)]*\)/u', ' ', $raw);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}ـ]/u', '', $s);
        $s = str_replace(['أ', 'إ', 'آ'], 'ا', $s);
        $s = str_replace(['ة'], 'ه', $s);
        $s = str_replace(['ى', 'ئ'], 'ي', $s);
        $s = str_replace(['ؤ'], 'و', $s);
        $s = preg_replace('/[^\x{0621}-\x{064A}0-9\s]/u', ' ', $s);
        $s = preg_replace('/(^|\s)عبد\s+(ال\S+)/u', '$1عبد$2', $s);
        $s = preg_replace('/(^|\s)نصر\s+الله(?=\s|$)/u', '$1نصرالله', $s);
        $s = preg_replace('/(^|\s)اسد\s+الله(?=\s|$)/u', '$1اسدالله', $s);
        $s = preg_replace('/(^|\s)الله\s+كرم(?=\s|$)/u', '$1اللهكرم', $s);
        $s = preg_replace('/(^|\s)خدا\s+كرم(?=\s|$)/u', '$1خداكرم', $s);
        $s = preg_replace('/(^|\s)ملا\s+هادي(?=\s|$)/u', '$1ملاهادي', $s);
        $s = preg_replace('/(^|\s)ابو\s+القاسم(?=\s|$)/u', '$1ابوالقاسم', $s);
        $s = preg_replace('/(^|\s)ابو\s+الفهود(?=\s|$)/u', '$1ابوالفهود', $s);
        $s = preg_replace('/(^|\s)زين\s+العابدين(?=\s|$)/u', '$1زينالعابدين', $s);
        $s = preg_replace('/(^|\s)ام\s+الخير(?=\s|$)/u', '$1امالخير', $s);

        $stopWords = [
            'المرحوم', 'المرحومه', 'مرحوم', 'مرحومه', 'الحاج', 'الحاجه',
            'السيد', 'السيده', 'الشيخ', 'الشيخه', 'العم', 'الدكتور', 'الدكتوره',
            'المهندس', 'المهندسه', 'الاستاذ', 'الاستاذه', 'المغفور', 'الفقيد',
            'الفقيده', 'فقيد', 'فقيده', 'الشاب', 'الطفل', 'الطفله', 'له', 'لها',
            'الشهيد', 'الشهيده', 'شهيد', 'شهيده', 'الوطن', 'بن', 'ابن', 'بنت',
            'ال', 'ال', 'آل', 'د', 'م',
        ];

        $parts = preg_split('/\s+/u', trim($s));
        $out = [];
        foreach ($parts as $w) {
            if ($w === '' || in_array($w, $stopWords, true)) {
                continue;
            }
            $out[] = $w;
        }
        return $out;
    }

    private static function extractCoreAndTail(array $words): array
    {
        $tails = ['معرفي', 'المعرفي', 'الرئيس', 'القنواتي'];
        $hasTail = false;
        foreach ($words as $w) {
            if (in_array($w, $tails, true)) {
                $hasTail = true;
                break;
            }
        }
        $core = $words;
        while (!empty($core) && in_array(end($core), $tails, true)) {
            array_pop($core);
        }
        return [
            'core' => array_values($core),
            'has_tail' => $hasTail,
        ];
    }

    private static function stripFamilySurnameTail(array $words): array
    {
        $tails = ['معرفي', 'المعرفي', 'الرئيس', 'القنواتي'];
        while (count($words) > 2 && in_array(end($words), $tails, true)) {
            array_pop($words);
        }
        return $words;
    }

    private static function extractYear(?string $dateStr): ?int
    {
        if (empty($dateStr)) {
            return null;
        }
        if (preg_match('/\b(1[5-9]\d{2}|20\d{2})\b/', $dateStr, $m)) {
            return (int) $m[1];
        }
        return null;
    }

    private static function deriveShortName(string $fullName): string
    {
        $fullName = trim($fullName);
        $compounds = [
            'محمد رفيع (معرفي)',
            'أبو الفهود رازي',
            'زين العابدين',
            'كمال الدين',
            'أبو القاسم',
            'أم الخير',
            'محمد رفيع',
            'محمد زمان',
            'محمد رضا',
            'محمد حسن',
            'محمد قاسم',
            'محمد تقي',
            'محمد جواد',
            'محمد علي',
            'محمد صالح',
            'محمد طاهر',
            'محمد صادق',
            'محمد مهدي',
            'محمد أمين',
            'محمد ناصر',
            'محمد زين',
            'الله كرم',
            'خدا كرم',
        ];
        foreach ($compounds as $cp) {
            if ($fullName === $cp || str_starts_with($fullName, $cp . ' ')) {
                return $cp;
            }
        }
        $parts = preg_split('/\s+/u', $fullName);
        return $parts[0] ?? $fullName;
    }

    private static function isDescendantOf(int $candidateId, int $ancestorId): bool
    {
        $visited = [];
        $current = FamilyTreeMember::find($candidateId);
        while ($current && $current->parent_id !== null) {
            if (isset($visited[$current->id])) {
                break;
            }
            $visited[$current->id] = true;
            if ((int) $current->parent_id === $ancestorId) {
                return true;
            }
            $current = FamilyTreeMember::find($current->parent_id);
        }
        return false;
    }

    private static function applyColorToSubtree(int $parentId, string $hexColor): void
    {
        $children = FamilyTreeMember::where('parent_id', $parentId)->pluck('id');
        if ($children->isEmpty()) {
            return;
        }
        FamilyTreeMember::whereIn('id', $children)->update(['branch_color' => $hexColor]);
        foreach ($children as $childId) {
            self::applyColorToSubtree((int) $childId, $hexColor);
        }
    }

    private static function deleteSubtreeIds(int $rootId): void
    {
        $children = FamilyTreeMember::where('parent_id', $rootId)->pluck('id');
        foreach ($children as $childId) {
            self::deleteSubtreeIds((int) $childId);
        }
        $node = FamilyTreeMember::find($rootId);
        if ($node) {
            if (!empty($node->photo)) {
                $path = public_path('family_tree_photos/' . $node->photo);
                if (file_exists($path)) {
                    @unlink($path);
                }
            }
            $node->delete();
        }
    }

    private static function normalizeArabicDigits(string $input): string
    {
        return strtr($input, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    private static function isImageAttachment(?string $filename): bool
    {
        if (empty($filename)) {
            return false;
        }
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'heic', 'heif'], true);
    }
}
