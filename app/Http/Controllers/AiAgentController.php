<?php

namespace App\Http\Controllers;

use App\Models\AiChatLog;
use App\Models\AiKnowledgeEntry;
use App\Services\MaraqedAiAgentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AiAgentController extends Controller
{
    /**
     * Standalone AI Agent Studio (Beta / تجريبي) in the Admin Control Panel.
     */
    public function studio(MaraqedAiAgentService $service)
    {
        MaraqedAiAgentService::ensureSchema();
        $settings = MaraqedAiAgentService::getSettings();
        $plainKey = $settings->getPlainApiKey();
        $hasGeminiKey = ($plainKey !== '');

        $liveSourceCounts = [
            'tombs' => DB::table('tombs')->where('status', 'active')->count(),
            'blocks' => DB::table('blocks')->count(),
            'tree_members' => Schema::hasTable('family_tree_members')
                ? DB::table('family_tree_members')->where('status', 'active')->count()
                : 0,
            'personalities' => DB::table('news')->count(),
            'knowledge_entries' => AiKnowledgeEntry::where('is_active', true)->count(),
        ];

        $knowledgeEntries = AiKnowledgeEntry::orderByDesc('id')->get();
        $recentLogs = AiChatLog::orderByDesc('id')->limit(60)->get();

        $logStats = [
            'total' => AiChatLog::count(),
            'mobile_count' => AiChatLog::where('source', 'mobile_app')->count(),
            'unanswered_count' => AiChatLog::where('found_data', false)->count(),
        ];

        $currentUserName = trim((string) (Auth::user()->Name ?? ''));
        $personalizedWelcome = $service->buildWelcomeMessage($settings, $currentUserName);

        return view('admin.ai_agent.studio', [
            'settings' => $settings,
            'currentUserName' => $currentUserName,
            'personalizedWelcome' => $personalizedWelcome,
            'hasGeminiKey' => $hasGeminiKey,
            'maskedApiKey' => $settings->getMaskedApiKey(),
            'liveSourceCounts' => $liveSourceCounts,
            'knowledgeEntries' => $knowledgeEntries,
            'categories' => AiKnowledgeEntry::CATEGORIES,
            'recentLogs' => $recentLogs,
            'logStats' => $logStats,
            'defaultSuggestions' => $service->defaultSuggestions($currentUserName),
        ]);
    }

    /**
     * Live chat simulator inside the Admin Control Panel.
     */
    public function simulateAsk(Request $request, MaraqedAiAgentService $service)
    {
        $question = trim((string) $request->input('question', ''));
        if ($question === '') {
            return response()->json([
                'status' => false,
                'message' => 'يرجى كتابة سؤال للتجربة.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $history = (array) $request->input('history', []);
        $sessionId = trim((string) $request->input('session_id', 'admin_sim'));
        $adminName = Auth::user()->Name ?? 'مشرف اللوحة';

        try {
            $res = $service->ask(
                mb_substr($question, 0, 1000),
                $history,
                'admin_simulator',
                $adminName,
                $sessionId
            );

            return response()->json($res, 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('AI Simulator error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ تقني غير متوقع أثناء معالجة الاستفسار.',
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Test Gemini API Key live and return available models list.
     */
    public function testGeminiConnection(Request $request, MaraqedAiAgentService $service)
    {
        MaraqedAiAgentService::ensureSchema();
        $settings = MaraqedAiAgentService::getSettings();

        $typedKey = trim((string) $request->input('api_key', ''));
        $keyToTest = $typedKey !== '' ? $typedKey : $settings->getPlainApiKey();

        if ($keyToTest === '') {
            return response()->json([
                'status' => false,
                'message' => 'يرجى إدخال مفتاح التشغيل السري (API Key) أولاً.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $disc = $service->discoverGeminiModels($keyToTest, true);
        if (!$disc['ok']) {
            return response()->json([
                'status' => false,
                'message' => 'تعذّر التحقق من مفتاح التشغيل أو الاتصال بمحرك الذكاء الاصطناعي.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'status' => true,
            'message' => 'تم الاتصال بمحرك الذكاء الاصطناعي وتفعيله بنجاح!',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Save AI Agent settings & Gemini API credentials safely.
     */
    public function updateSettings(Request $request)
    {
        MaraqedAiAgentService::ensureSchema();
        $settings = MaraqedAiAgentService::getSettings();

        $settings->is_enabled = $request->boolean('is_enabled', false);
        $settings->assistant_name = trim((string) $request->input('assistant_name', 'مساعد مراقد الذكي')) ?: 'مساعد مراقد الذكي';
        $settings->gemini_model = trim((string) $request->input('gemini_model', 'auto')) ?: 'auto';
        $settings->welcome_message = trim((string) $request->input('welcome_message', ''));
        $settings->system_instructions = trim((string) $request->input('system_instructions', ''));
        $settings->daily_limit_per_user = max(5, min(500, (int) $request->input('daily_limit_per_user', 50)));
        $settings->hybrid_local_fallback = $request->boolean('hybrid_local_fallback', true);

        if ($request->boolean('clear_api_key', false)) {
            $settings->setPlainApiKey(null);
        } else {
            $newKey = trim((string) $request->input('gemini_api_key', ''));
            if ($newKey !== '') {
                $settings->setPlainApiKey($newKey);
            }
        }

        $settings->save();

        return response()->json([
            'status' => true,
            'message' => 'تم حفظ إعدادات المساعد الذكي بنجاح.',
            'has_key' => ($settings->getPlainApiKey() !== ''),
            'masked_key' => $settings->getMaskedApiKey(),
            'is_enabled' => $settings->is_enabled,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Add or update an entry in the AI Knowledge Base.
     */
    public function storeKnowledge(Request $request)
    {
        MaraqedAiAgentService::ensureSchema();
        $title = trim((string) $request->input('title', ''));
        $content = trim((string) $request->input('content', ''));
        $category = trim((string) $request->input('category', 'general'));
        $keywords = trim((string) $request->input('keywords', ''));

        if ($title === '' || $content === '') {
            return response()->json([
                'status' => false,
                'message' => 'يرجى تعبئة العنوان والمحتوى المعرفي.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        if (!array_key_exists($category, AiKnowledgeEntry::CATEGORIES)) {
            $category = 'general';
        }

        $id = (int) $request->input('id', 0);
        if ($id > 0) {
            $entry = AiKnowledgeEntry::findOrFail($id);
            $entry->update([
                'category' => $category,
                'title' => $title,
                'content' => $content,
                'keywords' => $keywords ?: null,
            ]);
            $msg = 'تم تحديث المعلومة في ذاكرة المساعد الذكي فوراً.';
        } else {
            $entry = AiKnowledgeEntry::create([
                'category' => $category,
                'title' => $title,
                'content' => $content,
                'keywords' => $keywords ?: null,
                'is_active' => true,
                'created_by' => Auth::id(),
            ]);
            $msg = 'تمت إضافة المعلومة بنجاح وتعلّمها المساعد الذكي فوراً.';
        }

        return response()->json([
            'status' => true,
            'message' => $msg,
            'entry' => [
                'id' => $entry->id,
                'category' => $entry->category,
                'category_label' => $entry->categoryLabel(),
                'title' => $entry->title,
                'content' => $entry->content,
                'keywords' => $entry->keywords,
                'is_active' => $entry->is_active,
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function toggleKnowledge(int $id)
    {
        MaraqedAiAgentService::ensureSchema();
        $entry = AiKnowledgeEntry::findOrFail($id);
        $entry->is_active = !$entry->is_active;
        $entry->save();

        return response()->json([
            'status' => true,
            'is_active' => $entry->is_active,
            'message' => $entry->is_active ? 'تم تفعيل المعلومة في المساعد الذكي.' : 'تم تعطيل المعلومة مؤقتاً.',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function deleteKnowledge(int $id)
    {
        MaraqedAiAgentService::ensureSchema();
        AiKnowledgeEntry::where('id', $id)->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف المعلومة من بنك المعرفة.',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function clearLogs(Request $request)
    {
        MaraqedAiAgentService::ensureSchema();
        $id = (int) $request->input('id', 0);
        if ($id > 0) {
            AiChatLog::where('id', $id)->delete();
            return response()->json([
                'status' => true,
                'message' => 'تم حذف السجل.',
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        AiChatLog::query()->delete();
        return response()->json([
            'status' => true,
            'message' => 'تم مسح سجل المحادثات بالكامل.',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    // =========================================================================
    // Mobile App Ready Endpoints (Isolated & Gated by $settings->is_enabled)
    // =========================================================================

    public function mobileConfigApi(Request $request, MaraqedAiAgentService $service)
    {
        $settings = MaraqedAiAgentService::getSettings();
        $userName = trim((string) $request->query('user_name', $request->input('user_name', '')));

        return response()->json([
            'status' => true,
            'is_enabled' => (bool) $settings->is_enabled,
            'assistant_name' => $settings->assistant_name ?: 'مساعد مراقد الذكي',
            'welcome_message' => $service->buildWelcomeMessage($settings, $userName),
            'suggestions' => $service->defaultSuggestions($userName),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function mobileAskApi(Request $request, MaraqedAiAgentService $service)
    {
        $settings = MaraqedAiAgentService::getSettings();
        if (!$settings->is_enabled) {
            return response()->json([
                'status' => false,
                'message' => 'خدمة المساعد الذكي غير مفعّلة حالياً من إدارة التطبيق.',
            ], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $question = trim((string) $request->input('question', ''));
        if ($question === '') {
            return response()->json([
                'status' => false,
                'message' => 'يرجى كتابة سؤالك أولاً.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        // Per-device / IP daily quota protection
        $deviceId = trim((string) $request->input('device_id', '')) ?: (string) $request->ip();
        $quotaKey = 'maraqed_ai_quota_' . date('Ymd') . '_' . substr(hash('sha256', $deviceId), 0, 16);
        $usedToday = (int) Cache::get($quotaKey, 0);
        $limit = max(5, (int) ($settings->daily_limit_per_user ?: 50));

        if ($usedToday >= $limit) {
            return response()->json([
                'status' => false,
                'message' => 'لقد وصلت إلى الحد اليومي المسموح به للاستفسارات. يرجى المحاولة غداً.',
            ], 429, [], JSON_UNESCAPED_UNICODE);
        }

        Cache::put($quotaKey, $usedToday + 1, now()->endOfDay());

        $history = (array) $request->input('history', []);
        $sessionId = trim((string) $request->input('session_id', '')) ?: null;
        $mobileUserName = trim((string) $request->input('user_name', '')) ?: 'مستخدم التطبيق';

        try {
            $res = $service->ask(
                mb_substr($question, 0, 800),
                $history,
                'mobile_app',
                $mobileUserName,
                $sessionId
            );

            return response()->json([
                'status' => true,
                'answer' => $res['answer'],
                'cards' => $res['cards'],
                'suggestions' => $res['suggestions'],
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('AI Mobile Ask error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'عذراً، تعذّرت معالجة السؤال حالياً. يرجى المحاولة مرة أخرى.',
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }
}
