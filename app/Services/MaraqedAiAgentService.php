<?php

namespace App\Services;

use App\Models\AiAgentSetting;
use App\Models\AiChatLog;
use App\Models\AiKnowledgeEntry;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MaraqedAiAgentService
{
    private static bool $schemaChecked = false;

    /**
     * Auto-ensure isolated AI Agent tables & default starter entries exist without touching any other table.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }

        try {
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

            if (AiAgentSetting::count() === 0) {
                AiAgentSetting::create([
                    'is_enabled' => false,
                    'provider' => 'gemini',
                    'gemini_model' => 'auto',
                    'assistant_name' => 'مساعد مراقد الذكي',
                    'welcome_message' => 'أهلاً بك في مساعد مراقد الذكي. يمكنني مساعدتك في البحث عن مواقع المراقد والبلوكات، استعراض شجرة عائلة آل معرفي وحساب صلة القرابة، وسير شخصيات العائلة وذكريات الوفاة.',
                    'system_instructions' => 'التزم بالأسلوب الوقور والمهذب، واذكر الدعاء بالرحمة للمتوفين (رحمه الله / رحمها الله)، ولا تذكر أي معلومة غير موثّقة في قاعدة البيانات.',
                    'daily_limit_per_user' => 50,
                    'hybrid_local_fallback' => true,
                ]);
            }

            if (AiKnowledgeEntry::count() === 0) {
                $starters = [
                    [
                        'category' => 'general',
                        'title' => 'عن تطبيق مراقد وشجرة عائلة آل معرفي',
                        'content' => 'تطبيق مراقد هو المنصة الرسمية لتوثيق مراقد وشجرة عائلة آل معرفي الكرام (ذرية الجد المؤسس حيدر عبدالله الرئيس آل معرفي)، ويسهّل الوصول لمواقع القبور والبلوكات عبر الخريطة التفاعلية، وتوثيق الأنساب عبر الأجيال، والتذكير بذكريات الوفاة والدعاء للراحلين.',
                        'keywords' => 'تطبيق مراقد عن التطبيق عائلة معرفي آل معرفي الرئيس',
                    ],
                    [
                        'category' => 'cemetery_guide',
                        'title' => 'كيفية الاستدلال على موقع المرقد في المقبرة',
                        'content' => 'للوصول إلى أي مرقد في المقبرة: ابحث باسم المتوفى لمعرفة رقم البلوك ورقم المرقد والصف العمودي والأفقي، ثم اضغط على زر فتح الموقع على الخريطة للتوجيه المباشر عبر GPS إلى موقع القبر ومشاهدة صورة الشاهد للتأكد.',
                        'keywords' => 'كيف اوصل للمرقد موقع القبر بلوك خريطة اتجاهات زيارة',
                    ],
                    [
                        'category' => 'etiquette',
                        'title' => 'آداب زيارة المقابر والدعاء للمتوفين',
                        'content' => 'يُستحب عند زيارة القبور السلام على أهل الديار من المؤمنين والمسلمين، وقراءة سورة الفاتحة وما تيسر من القرآن الكريم، والدعاء للميت بالمغفرة والرحمة ورفع الدرجات، والتزام السكينة والوقار وعدم وطء القبور.',
                        'keywords' => 'اداب زيارة المقبرة دعاء للميت الفاتحة السلام على اهل القبور',
                    ],
                ];

                foreach ($starters as $st) {
                    AiKnowledgeEntry::create(array_merge($st, ['is_active' => true]));
                }
            }

            self::$schemaChecked = true;
        } catch (\Throwable $e) {
            Log::warning('MaraqedAiAgentService::ensureSchema warning: ' . $e->getMessage());
        }
    }

    public static function getSettings(): AiAgentSetting
    {
        self::ensureSchema();
        return AiAgentSetting::first() ?? new AiAgentSetting([
            'is_enabled' => false,
            'provider' => 'gemini',
            'gemini_model' => 'auto',
            'assistant_name' => 'مساعد مراقد الذكي',
            'daily_limit_per_user' => 50,
            'hybrid_local_fallback' => true,
        ]);
    }

    /**
     * Discover active generateContent-capable Gemini models live from Google AI Studio API.
     */
    public function discoverGeminiModels(string $apiKey, bool $forceRefresh = false): array
    {
        $cleanKey = trim($apiKey);
        if ($cleanKey === '') {
            return ['ok' => false, 'error' => 'مفتاح التشغيل فارغ.', 'models' => [], 'recommended' => null];
        }

        $cacheKey = 'maraqed_gemini_models_' . substr(hash('sha256', $cleanKey), 0, 16);
        if (!$forceRefresh && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && !empty($cached['models'])) {
                return $cached;
            }
        }

        try {
            $resp = Http::timeout(12)
                ->acceptJson()
                ->withHeaders(['x-goog-api-key' => $cleanKey])
                ->get('https://generativelanguage.googleapis.com/v1beta/models', [
                    'pageSize' => 100,
                ]);

            if (!$resp->successful()) {
                return [
                    'ok' => false,
                    'error' => 'تعذّر التحقق من صلاحية مفتاح التشغيل (HTTP ' . $resp->status() . ').',
                    'models' => [],
                    'recommended' => null,
                ];
            }

            $rawModels = (array) data_get($resp->json(), 'models', []);
            $candidates = [];

            foreach ($rawModels as $m) {
                $fullName = (string) ($m['name'] ?? ''); // e.g. models/gemini-2.5-flash
                $shortId = preg_replace('#^models/#', '', $fullName);
                $methods = (array) ($m['supportedGenerationMethods'] ?? []);

                if (!in_array('generateContent', $methods, true)) {
                    continue;
                }
                if (!str_starts_with($shortId, 'gemini-')) {
                    continue;
                }
                // Skip pure image/tts/embedding/vision-only specialized endpoints
                if (preg_match('/(tts|image|embedding|aqa|veo|imagen|robotics|computer-use|audio)/i', $shortId)) {
                    continue;
                }

                $score = $this->scoreGeminiModel($shortId);
                $candidates[] = [
                    'id' => $shortId,
                    'display_name' => (string) ($m['displayName'] ?? $shortId),
                    'score' => $score,
                ];
            }

            usort($candidates, fn (array $a, array $b) => $b['score'] <=> $a['score']);

            $recommended = $candidates[0]['id'] ?? null;
            $result = [
                'ok' => true,
                'error' => null,
                'models' => $candidates,
                'recommended' => $recommended,
            ];

            if (!empty($candidates)) {
                Cache::put($cacheKey, $result, now()->addHours(6));
            }

            return $result;
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => 'خطأ في الاتصال بمحرك الذكاء الاصطناعي.',
                'models' => [],
                'recommended' => null,
            ];
        }
    }

    private function scoreGeminiModel(string $id): int
    {
        // Top priority: ultra-fast sub-second Flash Lite & evergreen aliases verified live (< 1s latency + full Function Calling)
        if ($id === 'gemini-flash-lite-latest') {
            return 340;
        }
        if ($id === 'gemini-3.5-flash-lite') {
            return 335;
        }
        if ($id === 'gemini-3-flash-preview') {
            return 320;
        }
        if ($id === 'gemini-2.5-flash') {
            return 310;
        }

        $score = 100;
        if (str_contains($id, 'flash-lite')) {
            $score += 95;
        } elseif (str_contains($id, 'flash')) {
            $score += 50;
        } elseif (str_contains($id, 'pro')) {
            $score += 25;
        }

        if (preg_match('/gemini-(\d+)\.(\d+)/', $id, $ver)) {
            $score += ((int) $ver[1] * 15) + ((int) $ver[2] * 3);
        } elseif (preg_match('/gemini-(\d+)-/', $id, $ver)) {
            $score += ((int) $ver[1] * 15);
        }

        if (str_contains($id, '8b') || str_contains($id, '1.5')) {
            $score -= 60;
        }

        return $score;
    }

    public function buildWelcomeMessage(AiAgentSetting $settings, ?string $userName = null): string
    {
        $cleanName = $this->cleanPersonName($userName);
        $base = trim((string) ($settings->welcome_message ?: 'أهلاً بك في مساعد مراقد الذكي. يمكنني مساعدتك في البحث عن مواقع المراقد والبلوكات، استعراض شجرة عائلة آل معرفي وحساب صلة القرابة، وسير شخصيات العائلة وذكريات الوفاة.'));
        $base = $this->sanitizeAssistantText($base, $cleanName);

        if ($cleanName === '') {
            return $base;
        }

        if (preg_match('/^أهلاً\s+بك\s+في\b/u', $base)) {
            return preg_replace('/^أهلاً\s+بك\s+في\b/u', "أهلاً بك يا {$cleanName} في", $base, 1) ?: $base;
        }
        if (preg_match('/^اهلا\s+بك\s+في\b/u', $base)) {
            return preg_replace('/^اهلا\s+بك\s+في\b/u', "أهلاً بك يا {$cleanName} في", $base, 1) ?: $base;
        }
        if (!str_contains($base, $cleanName)) {
            return "أهلاً بك يا {$cleanName}! " . $base;
        }

        return $base;
    }

    private function cleanPersonName(?string $rawName): string
    {
        $name = trim((string) $rawName);
        if ($name === '' || in_array($name, ['مشرف اللوحة', 'مستخدم التطبيق', 'زائر'], true)) {
            return '';
        }
        return $name;
    }

    private function sanitizeAssistantText(string $text, string $cleanUserName = '', bool $allowGreeting = false): string
    {
        if ($cleanUserName !== '') {
            $text = preg_replace('/(أهلاً|اهلا|مرحباً|مرحبا)\s+بك\s+يا\s*رعاك\s*الله/u', '$1 بك يا ' . $cleanUserName, $text) ?? $text;
            $text = preg_replace('/يا\s*رعاك\s*الله/u', 'يا ' . $cleanUserName, $text) ?? $text;
        } else {
            $text = preg_replace('/\s*يا\s*رعاك\s*الله/u', '', $text) ?? $text;
        }

        if (!$allowGreeting) {
            // Strip repetitive leading greetings ("أهلاً بك يا فلان! " / "مرحباً بك..." / "حياك الله...") so greeting happens only once in welcome message
            if ($cleanUserName !== '') {
                $quotedName = preg_quote($cleanUserName, '/');
                $text = preg_replace(
                    '/^\s*(?:أهلاً|اهلا|مرحباً|مرحبا|حياك\s+الله)(?:\s+بك)?(?:\s+مجدداً)?(?:\s+يا\s+(?:\*\*)?' . $quotedName . '(?:\*\*)?)?[\s،,!.؛:\-–—]+/u',
                    '',
                    $text
                ) ?? $text;
            }
            $text = preg_replace(
                '/^\s*(?:أهلاً\s+وسهلاً|أهلاً\s+بك|اهلا\s+بك|مرحباً\s+بك|مرحبا\s+بك|حياك\s+الله)[\s،,!.؛:\-–—]+/u',
                '',
                $text
            ) ?? $text;
        }

        $text = $this->arabicDigitsToAscii($text);

        return trim($text);
    }

    private function isPureGreetingQuestion(string $normQ): bool
    {
        return (bool) preg_match('/^(السلام عليكم|سلام عليكم|مرحبا|اهلا|صباح الخير|مساء الخير|يعطيك العافيه)(\s+ورحمه الله(\s+وبركاته)?)?$/u', $normQ);
    }

    private function isWhoAmIQuestion(string $normQ): bool
    {
        return (bool) preg_match('/^(من انا|منو انا|مين انا|ما اسمي|ما هو اسمي|شنو اسمي|وش اسمي|هل تعرفني|تعرف من انا|تعرفني)(\s|$)/u', $normQ);
    }

    private function isSelfTreeQuestion(string $normQ): bool
    {
        return (bool) preg_match('/(بياناتي|ملفي|سجلي|نسبي|سلسله نسبي|ابنائي|اولادي|اخوتي|جيل انا|في الشجره خاصتي)/u', $normQ);
    }

    /**
     * Main entry point to answer a user or admin question.
     *
     * @param string $question
     * @param array  $history      Optional array of [['role' => 'user'|'assistant', 'text' => '...']]
     * @param string $source       'admin_simulator' | 'mobile_app'
     * @param string $userTag      Authenticated user's registered Name (or fallback label)
     * @param string|null $sessionId
     */
    public function ask(
        string $question,
        array $history = [],
        string $source = 'admin_simulator',
        string $userTag = 'مشرف اللوحة',
        ?string $sessionId = null
    ): array {
        self::ensureSchema();
        $t0 = microtime(true);
        $cleanQuestion = trim($question);
        $registeredName = $this->cleanPersonName($userTag);

        if ($cleanQuestion === '') {
            return [
                'status' => false,
                'answer' => 'يرجى كتابة سؤالك أولاً.',
                'cards' => [],
                'suggestions' => $this->defaultSuggestions($registeredName),
                'engine' => 'none',
                'tools_called' => [],
                'latency_ms' => 0,
            ];
        }

        $settings = self::getSettings();
        $apiKey = $settings->getPlainApiKey();
        $toolsCalled = [];
        $collectedCards = [];
        $foundData = true;
        $engineUsed = 'local_hybrid';
        $answerText = '';
        $geminiErrorNote = null;
        $normQuestion = $this->normalizeArabic($cleanQuestion);
        $isWhoAmI = $this->isWhoAmIQuestion($normQuestion);
        $allowGreeting = $this->isPureGreetingQuestion($normQuestion);

        if ($apiKey !== '') {
            $geminiResult = $this->askGeminiWithTools($cleanQuestion, $history, $settings, $apiKey, $registeredName);
            if ($geminiResult['ok']) {
                $answerText = $geminiResult['answer'];
                $toolsCalled = $geminiResult['tools_called'];
                $collectedCards = $geminiResult['cards'];
                $foundData = $geminiResult['found_data'];
                $engineUsed = 'ai_cloud';
            } else {
                $geminiErrorNote = $geminiResult['error'];
                Log::warning('Maraqed AI cloud fallback triggered: ' . $geminiErrorNote);
            }
        }

        // Hybrid Local Arabic Engine if Gemini key is not set yet or hit an error
        if ($answerText === '') {
            if ($apiKey !== '' && !$settings->hybrid_local_fallback) {
                $answerText = 'عذراً، خدمة المساعد الذكي مشغولة حالياً. يرجى المحاولة بعد قليل.';
                $foundData = false;
                $engineUsed = 'gemini_error';
            } else {
                $localRes = $this->answerWithLocalArabicEngine($cleanQuestion, $registeredName);
                $answerText = $localRes['answer'];
                $toolsCalled = $localRes['tools_called'];
                $collectedCards = $localRes['cards'];
                $foundData = $localRes['found_data'];
                $engineUsed = 'local_hybrid';
            }
        }

        $answerText = $this->sanitizeAssistantText($answerText, $registeredName, $allowGreeting);

        $latencyMs = (int) round((microtime(true) - $t0) * 1000);
        $dedupedCards = $this->deduplicateCards($collectedCards);

        try {
            AiChatLog::create([
                'source' => $source,
                'session_id' => $sessionId ? mb_substr($sessionId, 0, 80) : null,
                'user_identifier' => mb_substr($registeredName ?: $userTag, 0, 120),
                'question' => $cleanQuestion,
                'answer' => $answerText,
                'engine_used' => $engineUsed,
                'tools_called' => $toolsCalled,
                'cards_count' => count($dedupedCards),
                'found_data' => $foundData,
                'latency_ms' => $latencyMs,
            ]);
        } catch (\Throwable $e) {
            Log::warning('AiChatLog save warning: ' . $e->getMessage());
        }

        $customSuggestions = $isWhoAmI
            ? $this->whoAmISuggestions($registeredName)
            : $this->contextualSuggestions($toolsCalled, $registeredName);

        return [
            'status' => true,
            'answer' => $answerText,
            'cards' => $dedupedCards,
            'suggestions' => $customSuggestions,
            'engine' => $engineUsed,
            'engine_notice' => ($source === 'admin_simulator' && $geminiErrorNote)
                ? preg_replace('/\b(google|gemini)\b/i', 'AI', $geminiErrorNote)
                : null,
            'tools_called' => $toolsCalled,
            'found_data' => $foundData,
            'latency_ms' => $latencyMs,
        ];
    }

    /**
     * Multi-step Gemini Function-Calling execution grounded strictly on Maraqed live DB tools.
     */
    private function askGeminiWithTools(
        string $question,
        array $history,
        AiAgentSetting $settings,
        string $apiKey,
        string $registeredName = ''
    ): array {
        $selectedModel = trim((string) ($settings->gemini_model ?: 'auto'));
        if ($selectedModel === '' || $selectedModel === 'auto') {
            $selectedModel = 'gemini-flash-lite-latest';
        }

        $todayStr = Carbon::now()->format('Y-m-d');
        $currentArabicMonth = RemembranceTickerService::ARABIC_MONTHS[(int) Carbon::now()->month] ?? '';

        $customRules = trim((string) $settings->system_instructions);
        $knowledgeSnippets = $this->getAllActiveKnowledgeSummary();

        $userContextBlock = $registeredName !== ''
            ? <<<USERCTX
بيانات المستخدم الحالي الذي يحادثك الآن:
- الاسم المسجّل للمستخدم الحالي هو: "{$registeredName}".
- هام جداً: لقد تم الترحيب بالمستخدم مسبقاً في بداية المحادثة؛ لذلك **لا تبدأ ردودك أبداً بعبارات ترحيب أو ذكر اسمه** (لا تقل "أهلاً بك يا {$registeredName}" ولا "مرحباً" ولا "يا رعاك الله") في رسائلك؛ بل ادخل مباشرةً في صلب الإجابة بأسلوب مهذب وواضح.
- اذكر اسمه المسجّل ("{$registeredName}") **فقط** إذا سألك صراحةً: "من أنا؟" أو "ما اسمي؟" أو "هل تعرفني؟"، وحينها أخبره مباشرةً بأنه مسجّل باسم "{$registeredName}" واقترح عليه بلطف مساعدته في إيجاد وعرض بياناته وسلسلة نسبه في شجرة عائلة آل معرفي (دون سرد الشجرة كاملة حتى يطلبها).
- إذا طلب المستخدم عرض "بياناتي في الشجرة" أو "سلسلة نسبي" أو "أبنائي في الشجرة"، استدعِ أداة search_family_tree بالاسم "{$registeredName}" واعرض بياناته ونسبه مباشرةً بدون تكرار عبارات الترحيب.
USERCTX
            : '- ادخل في الإجابة مباشرةً بدون مقدمات ترحيب مكررة، ولا تستخدم عبارة "يا رعاك الله" إطلاقاً.';

        $systemPrompt = <<<PROMPT
أنت "{$settings->assistant_name}"، المساعد الشخصي الذكي الرسمي في "تطبيق مراقد" الخاص بتوثيق مراقد وشجرة عائلة آل معرفي الكرام (ذرية الجد المؤسس حيدر عبدالله الرئيس آل معرفي).
تاريخ اليوم الميلادي: {$todayStr} (شهر {$currentArabicMonth}).

{$userContextBlock}

القواعد الصارمة التي يجب الالتزام بها دائماً:
1. اعتمد حصرياً وبنسبة 100% على الأدوات المتاحة لك (Tools) وبنك المعرفة المعتمد أدناه للإجابة عن أي اسم أو مرقد أو بلوك أو نسب أو قرابة أو شخصية أو تاريخ وفاة.
2. إياك أن تخترع أو تخمّن أي اسم أو تاريخ أو رقم بلوك أو صلة قرابة من عندك. إذا استدعيت الأداة ولم تجد الاسم في قاعدة البيانات، اعتذر بلطف وأوضح أن هذا الاسم غير مسجّل حالياً في قاعدة بيانات التطبيق.
3. استخدم لغة عربية واضحة وراقية ومحترمة، وعند ذكر أي متوفى قل "رحمه الله" للذكر و"رحمها الله" للأنثى.
4. عند الإجابة عن موقع مرقد، اذكر بوضوح: الاسم الكامل، رقم البلوك، رقم المرقد (والصف العمودي/الأفقي إن وجد)، تاريخ الوفاة، ومكان المرقد، ونبّه المستخدم إلى إمكانية الضغط على البطاقة المرفقة أسفل الرسالة لفتح الموقع على الخريطة.
5. إذا سأل المستخدم سؤالاً خارج نطاق تطبيق مراقد أو عائلة آل معرفي أو زيارة المقابر والأدعية المأثورة (مثل السياسة أو البرمجة أو الرياضة)، اعتذر بلطف شديد ووضّح أنك مخصّص لخدمة مستخدمي تطبيق مراقد وشجرة عائلة آل معرفي فقط.
6. لا تعرض أرقام معرفات داخلية تقنية (مثل ID قاعدة البيانات) للمستخدم، واجعل الإجابة منظمة ومباشرة وسهلة القراءة.
7. لا تذكر أبداً اسم أي شركة أو نموذج ذكاء اصطناعي خارجي (مثل Google أو Gemini أو غيرها)؛ عرّف نفسك دائماً بأنك "{$settings->assistant_name}" الخاص بتطبيق مراقد فقط.

توجيهات المشرف الإضافية:
{$customRules}

بنك المعرفة المعتمد من إدارة التطبيق:
{$knowledgeSnippets}
PROMPT;

        $contents = [];
        foreach (array_slice($history, -6) as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $role = (($turn['role'] ?? '') === 'assistant') ? 'model' : 'user';
            $txt = trim((string) ($turn['text'] ?? ''));
            if ($txt !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => mb_substr($txt, 0, 1500)]],
                ];
            }
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $question]],
        ];

        $toolsPayload = [
            ['functionDeclarations' => $this->geminiToolDeclarations()],
        ];

        $toolsCalled = [];
        $cards = [];
        $anyToolHadResults = true;
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$selectedModel}:generateContent";

        for ($step = 0; $step < 4; $step++) {
            try {
                $response = Http::timeout(12)
                    ->acceptJson()
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post($endpoint, [
                        'systemInstruction' => [
                            'parts' => [['text' => $systemPrompt]],
                        ],
                        'contents' => $contents,
                        'tools' => $toolsPayload,
                        'generationConfig' => [
                            'temperature' => 0.15,
                            'maxOutputTokens' => 1100,
                        ],
                    ]);
            } catch (\Throwable $e) {
                if ($step === 0 && $selectedModel !== 'gemini-flash-lite-latest') {
                    $selectedModel = 'gemini-flash-lite-latest';
                    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$selectedModel}:generateContent";
                    continue;
                }
                return ['ok' => false, 'error' => 'انتهت مهلة الاتصال بالمحرك السحابي.'];
            }

            if (!$response->successful()) {
                $errMsg = data_get($response->json(), 'error.message') ?: ('HTTP ' . $response->status());
                // If saved model was deprecated, retry once with auto-discovered model
                if ($step === 0 && ($response->status() === 404 || str_contains(strtolower($errMsg), 'not found'))) {
                    $disc = $this->discoverGeminiModels($apiKey, true);
                    if ($disc['ok'] && !empty($disc['recommended']) && $disc['recommended'] !== $selectedModel) {
                        $selectedModel = $disc['recommended'];
                        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$selectedModel}:generateContent";
                        continue;
                    }
                }
                return ['ok' => false, 'error' => $errMsg];
            }

            $json = $response->json();
            $candidateParts = (array) data_get($json, 'candidates.0.content.parts', []);
            if (empty($candidateParts)) {
                return ['ok' => false, 'error' => 'لم يُرجع موديل Gemini محتوى نصياً.'];
            }

            // Ensure empty functionCall.args stays a JSON object {} (stdClass) rather than a PHP list [] on re-encode
            foreach ($candidateParts as &$cp) {
                if (isset($cp['functionCall']) && is_array($cp['functionCall'])) {
                    if (!isset($cp['functionCall']['args']) || (is_array($cp['functionCall']['args']) && empty($cp['functionCall']['args']))) {
                        $cp['functionCall']['args'] = new \stdClass();
                    }
                }
            }
            unset($cp);

            // Preserve model turn exactly (including thoughtSignature if present on Gemini 3.x models)
            $contents[] = [
                'role' => 'model',
                'parts' => $candidateParts,
            ];

            $functionCalls = [];
            $textFragments = [];

            foreach ($candidateParts as $part) {
                if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                    $functionCalls[] = $part['functionCall'];
                } elseif (isset($part['text']) && is_string($part['text']) && empty($part['thought'])) {
                    $textFragments[] = $part['text'];
                }
            }

            if (empty($functionCalls)) {
                $finalAnswer = trim(implode("\n", $textFragments));
                if ($finalAnswer === '') {
                    return ['ok' => false, 'error' => 'استجابة فارغة من Gemini.'];
                }
                return [
                    'ok' => true,
                    'model' => $selectedModel,
                    'answer' => $finalAnswer,
                    'tools_called' => array_values(array_unique($toolsCalled)),
                    'cards' => $cards,
                    'found_data' => $anyToolHadResults,
                ];
            }

            // Execute requested tool calls against live Maraqed DB
            $responseParts = [];
            foreach ($functionCalls as $fc) {
                $fnName = (string) ($fc['name'] ?? '');
                $fnArgs = (array) ($fc['args'] ?? []);
                $toolsCalled[] = $fnName;

                $exec = $this->executeLiveTool($fnName, $fnArgs);
                if (!empty($exec['cards'])) {
                    $cards = array_merge($cards, $exec['cards']);
                }
                if (isset($exec['has_results']) && $exec['has_results'] === false) {
                    $anyToolHadResults = false;
                } else {
                    $anyToolHadResults = true;
                }

                $responseParts[] = [
                    'functionResponse' => [
                        'name' => $fnName,
                        'response' => [
                            'result' => $exec['data'],
                        ],
                    ],
                ];
            }

            $contents[] = [
                'role' => 'user',
                'parts' => $responseParts,
            ];
        }

        return ['ok' => false, 'error' => 'تجاوز الحد الأقصى لخطوات الاستعلام.'];
    }

    /**
     * Gemini function declarations covering 100% of Maraqed public heritage data.
     */
    private function geminiToolDeclarations(): array
    {
        return [
            [
                'name' => 'search_tombs',
                'description' => 'البحث عن مرقد أو قبر متوفى في المقبرة لمعرفة رقم البلوك، رقم المرقد، الصف العمودي والأفقي، تاريخ الوفاة، العمر، مكان المرقد، وإحداثيات الخريطة.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'name_query' => [
                            'type' => 'STRING',
                            'description' => 'اسم المتوفى أو جزء منه بالعربية للبحث عن مرقده',
                        ],
                        'block_number' => [
                            'type' => 'STRING',
                            'description' => 'رقم البلوك إن طلب المستخدم مراقد بلوك معين فقط (اختياري)',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'search_family_tree',
                'description' => 'البحث في شجرة عائلة آل معرفي (801 فرد عبر 11 جيلاً) لمعرفة سلسلة نسب الفرد حتى الجد المؤسس، أبنائه، إخوته، جيله، حالته (حي أو متوفى)، وسيرته.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'name_query' => [
                            'type' => 'STRING',
                            'description' => 'اسم الفرد المراد البحث عنه في شجرة العائلة',
                        ],
                    ],
                    'required' => ['name_query'],
                ],
            ],
            [
                'name' => 'calculate_kinship',
                'description' => 'حساب صلة القرابة الدقيقة والجد المشترك الأقرب بين أي فردين في شجرة عائلة آل معرفي.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'first_person_name' => [
                            'type' => 'STRING',
                            'description' => 'اسم الشخص الأول',
                        ],
                        'second_person_name' => [
                            'type' => 'STRING',
                            'description' => 'اسم الشخص الثاني',
                        ],
                    ],
                    'required' => ['first_person_name', 'second_person_name'],
                ],
            ],
            [
                'name' => 'search_personalities',
                'description' => 'البحث في قسم الشخصيات التاريخية والرموز الموثّقة لعائلة آل معرفي لاستعراض نبذة عن حياتهم وإنجازاتهم وسيرتهم.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'اسم الشخصية أو كلمة مفتاحية، أو اتركه فارغاً لعرض قائمة الشخصيات الموثّقة',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_remembrance_anniversaries',
                'description' => 'جلب قائمة المتوفين الذين تصادف ذكرى وفاتهم اليوم أو هذا الأسبوع أو في شهر ميلادي معين (1 إلى 12) للدعاء لهم.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'scope' => [
                            'type' => 'STRING',
                            'description' => 'النطاق الزمني: today (اليوم) أو week (هذا الأسبوع) أو month (شهر محدد)',
                        ],
                        'month' => [
                            'type' => 'INTEGER',
                            'description' => 'رقم الشهر الميلادي من 1 (يناير) إلى 12 (ديسمبر) عند السؤال عن وفيات شهر معين',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_blocks_guide',
                'description' => 'جلب معلومات البلوكات في المقبرة (22 بلوك)، فترة الدفن في كل بلوك، عدد المراقد المسجلة فيه، وموقعه.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'block_number' => [
                            'type' => 'STRING',
                            'description' => 'رقم البلوك (مثل 1 أو 14)، أو اتركه فارغاً لعرض ملخص جميع البلوكات',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_maraqed_overview',
                'description' => 'جلب الإحصائيات العامة الموثّقة لتطبيق مراقد وشجرة عائلة آل معرفي وبنك المعرفة المعتمد.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'topic' => [
                            'type' => 'STRING',
                            'description' => 'موضوع السؤال العام إن وجد',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Execute one of the 7 read-only heritage tools (ZERO access to users table).
     */
    public function executeLiveTool(string $toolName, array $args): array
    {
        return match ($toolName) {
            'search_tombs' => $this->toolSearchTombs(
                (string) ($args['name_query'] ?? ''),
                (string) ($args['block_number'] ?? '')
            ),
            'search_family_tree' => $this->toolSearchFamilyTree((string) ($args['name_query'] ?? '')),
            'calculate_kinship' => $this->toolCalculateKinship(
                (string) ($args['first_person_name'] ?? ''),
                (string) ($args['second_person_name'] ?? '')
            ),
            'search_personalities' => $this->toolSearchPersonalities((string) ($args['query'] ?? '')),
            'get_remembrance_anniversaries' => $this->toolGetRemembrance(
                (string) ($args['scope'] ?? 'today'),
                isset($args['month']) ? (int) $args['month'] : null
            ),
            'get_blocks_guide' => $this->toolGetBlocksGuide((string) ($args['block_number'] ?? '')),
            'get_maraqed_overview' => $this->toolGetOverview((string) ($args['topic'] ?? '')),
            default => ['has_results' => false, 'data' => ['message' => 'أداة غير معروفة'], 'cards' => []],
        };
    }

    /**
     * Tool 1: Search active tombs with Arabic fuzzy token matching.
     */
    private function toolSearchTombs(string $nameQuery, string $blockNumber = ''): array
    {
        $rows = DB::table('tombs')
            ->where('status', 'active')
            ->get([
                'id', 'Name', 'Latitude', 'Longitude', 'BirtDate', 'birthDateFull',
                'DeathDate', 'BlockNumber', 'Vertical', 'Horizontal', 'TombNumber',
                'DeathPhoto', 'Photo2', 'TombPlace', 'InsideKuwait',
            ]);

        $cleanBlock = preg_replace('/[^0-9]/', '', $blockNumber);
        $tokens = $this->extractSearchTokens($nameQuery);

        $scored = [];
        foreach ($rows as $r) {
            if ($cleanBlock !== '' && (int) preg_replace('/[^0-9]/', '', (string) $r->BlockNumber) !== (int) $cleanBlock) {
                continue;
            }

            $normName = $this->normalizeArabic((string) $r->Name);
            $nameWords = explode(' ', $normName);
            $score = 0;

            if (empty($tokens)) {
                if ($cleanBlock === '') {
                    continue;
                }
                $score = 10;
            } else {
                $matchedTokens = 0;
                foreach ($tokens as $idx => $tok) {
                    if ($this->tokenMatchesArabicWords($tok, $nameWords)) {
                        $matchedTokens++;
                        $score += ($idx === 0 ? 35 : ($idx === 1 ? 25 : 15));
                    }
                }
                if ($matchedTokens === 0) {
                    continue;
                }
                if (count($tokens) >= 2 && $matchedTokens < 2) {
                    if (($nameWords[0] ?? '') !== $tokens[0]) {
                        continue;
                    }
                    $score -= 15;
                }
                if ($matchedTokens === count($tokens)) {
                    $score += 40;
                }
                if (($nameWords[0] ?? '') === $tokens[0]) {
                    $score += 65;
                }
                $fullQueryNorm = implode(' ', $tokens);
                if (mb_strpos($normName, $fullQueryNorm) !== false) {
                    $score += 50;
                }
                $wordCountDiff = max(0, count($nameWords) - count($tokens));
                $score -= min(20, $wordCountDiff * 3);
            }

            $scored[] = ['row' => $r, 'score' => $score];
        }

        usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);
        $top = array_slice($scored, 0, 5);

        if (empty($top)) {
            return [
                'has_results' => false,
                'data' => [
                    'found_count' => 0,
                    'message' => 'لم يتم العثور على مرقد مطابق لهذا الاسم في سجل المراقد الحالي.',
                ],
                'cards' => [],
            ];
        }

        $items = [];
        $cards = [];
        foreach ($top as $hit) {
            $t = $hit['row'];
            $gender = RemembranceTickerService::detectArabicGender((string) $t->Name);
            $photoUrl = $this->resolveTombPhoto($t->Photo2 ?? null, $t->DeathPhoto ?? null);
            $lat = is_numeric($t->Latitude) ? (float) $t->Latitude : null;
            $lng = is_numeric($t->Longitude) ? (float) $t->Longitude : null;
            $hasValidGps = ($lat !== null && $lng !== null && abs($lat) > 1 && abs($lng) > 1);

            $items[] = [
                'name' => trim((string) $t->Name),
                'gender' => $gender,
                'mercy_phrase' => $gender === 'female' ? 'رحمها الله' : 'رحمه الله',
                'block_number' => trim((string) ($t->BlockNumber ?? '')),
                'tomb_number' => trim((string) ($t->TombNumber ?? '')),
                'vertical_row' => trim((string) ($t->Vertical ?? '')),
                'horizontal_row' => trim((string) ($t->Horizontal ?? '')),
                'death_date' => trim((string) ($t->DeathDate ?? '')),
                'birth_date' => trim((string) ($t->birthDateFull ?? '')),
                'age_at_death' => is_numeric($t->BirtDate) && (int) $t->BirtDate > 0 ? ((int) $t->BirtDate . ' عاماً') : null,
                'place' => trim((string) ($t->TombPlace ?? '')) ?: (((int) ($t->InsideKuwait ?? 1) === 1) ? 'الكويت' : 'خارج الكويت'),
                'inside_kuwait' => ((int) ($t->InsideKuwait ?? 1) === 1),
                'has_gps_coordinates' => $hasValidGps,
                'latitude' => $hasValidGps ? $lat : null,
                'longitude' => $hasValidGps ? $lng : null,
            ];

            $subParts = [];
            if (!empty($t->BlockNumber)) {
                $subParts[] = 'بلوك ' . trim((string) $t->BlockNumber);
            }
            if (!empty($t->TombNumber)) {
                $subParts[] = 'مرقد رقم ' . trim((string) $t->TombNumber);
            }
            if (!empty($t->DeathDate)) {
                $subParts[] = 'الوفاة: ' . trim((string) $t->DeathDate);
            }

            $cards[] = [
                'type' => 'tomb',
                'id' => (int) $t->id,
                'title' => trim((string) $t->Name),
                'subtitle' => implode(' • ', $subParts) ?: 'مرقد موثّق',
                'block_number' => trim((string) ($t->BlockNumber ?? '')),
                'tomb_number' => trim((string) ($t->TombNumber ?? '')),
                'death_date' => trim((string) ($t->DeathDate ?? '')),
                'latitude' => $hasValidGps ? $lat : null,
                'longitude' => $hasValidGps ? $lng : null,
                'maps_url' => $hasValidGps ? "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}" : null,
                'public_url' => url('/tomb/' . $t->id),
                'photo_url' => $photoUrl,
            ];
        }

        return [
            'has_results' => true,
            'data' => [
                'found_count' => count($scored),
                'showing_top' => count($items),
                'tombs' => $items,
            ],
            'cards' => array_slice($cards, 0, 3),
        ];
    }

    /**
     * Tool 2: Search family tree members, lineage to founder, children, and generation.
     */
    private function toolSearchFamilyTree(string $nameQuery): array
    {
        $tree = $this->loadIndexedFamilyTree();
        if (empty($tree['by_id'])) {
            return ['has_results' => false, 'data' => ['message' => 'شجرة العائلة غير متوفرة حالياً.'], 'cards' => []];
        }

        $matches = $this->matchFamilyMembers($nameQuery, $tree['by_id'], 4);
        if (empty($matches)) {
            return [
                'has_results' => false,
                'data' => [
                    'found_count' => 0,
                    'message' => 'لم يتم العثور على هذا الاسم في شجرة عائلة آل معرفي.',
                ],
                'cards' => [],
            ];
        }

        $results = [];
        $cards = [];
        foreach ($matches as $m) {
            $id = (int) $m->id;
            $lineageIds = $this->getAncestorsChain($id, $tree['by_id']); // [self, father, ..., root]
            $generation = count($lineageIds);
            $lineageNames = array_map(fn (int $aid) => $tree['by_id'][$aid]->full_name, $lineageIds);

            $childIds = $tree['children'][$id] ?? [];
            $childrenNames = array_map(fn (int $cid) => $tree['by_id'][$cid]->full_name, $childIds);

            $parentName = ($m->parent_id && isset($tree['by_id'][(int) $m->parent_id]))
                ? $tree['by_id'][(int) $m->parent_id]->full_name
                : null;

            $isDeceased = (bool) $m->is_deceased;
            $isFemale = (($m->gender ?? 'male') === 'female');
            $statusLabel = $isDeceased
                ? ($isFemale ? 'متوفاة (رحمها الله)' : 'متوفى (رحمه الله)')
                : ($isFemale ? 'على قيد الحياة (حفظها الله)' : 'على قيد الحياة (حفظه الله)');

            $photoUrl = $this->resolveTreePhoto($m->photo ?? null);

            $results[] = [
                'full_name' => $m->full_name,
                'gender' => $m->gender ?? 'male',
                'generation' => $generation,
                'status' => $statusLabel,
                'parent_name' => $parentName,
                'lineage_to_founder' => implode(' ← ', $lineageNames),
                'children_count' => count($childrenNames),
                'children_names' => array_slice($childrenNames, 0, 15),
                'birth_year' => $m->birth_year ?: null,
                'death_year' => $m->death_year ?: null,
                'death_date' => ($m->death_date && !str_ends_with((string) $m->death_date, '-01-01')) ? $m->death_date : null,
                'occupation_or_title' => $m->occupation_or_title ?: null,
                'biography' => $m->biography ? mb_substr(strip_tags((string) $m->biography), 0, 500) : null,
                'linked_tomb_id' => $m->linked_tomb_id ? (int) $m->linked_tomb_id : null,
            ];

            $cards[] = [
                'type' => 'tree_member',
                'id' => $id,
                'title' => $m->full_name,
                'subtitle' => "الجيل {$generation} • {$statusLabel} • الأبناء: " . count($childrenNames),
                'generation' => $generation,
                'children_count' => count($childrenNames),
                'linked_tomb_id' => $m->linked_tomb_id ? (int) $m->linked_tomb_id : null,
                'photo_url' => $photoUrl,
            ];
        }

        return [
            'has_results' => true,
            'data' => [
                'found_count' => count($results),
                'members' => $results,
            ],
            'cards' => array_slice($cards, 0, 3),
        ];
    }

    /**
     * Tool 3: Deterministic Lowest Common Ancestor (LCA) & Arabic kinship calculator.
     */
    private function toolCalculateKinship(string $name1, string $name2): array
    {
        $tree = $this->loadIndexedFamilyTree();
        $hit1 = $this->matchFamilyMembers($name1, $tree['by_id'], 1)[0] ?? null;
        $hit2 = $this->matchFamilyMembers($name2, $tree['by_id'], 1)[0] ?? null;

        if (!$hit1 || !$hit2) {
            $missing = [];
            if (!$hit1) {
                $missing[] = $name1;
            }
            if (!$hit2) {
                $missing[] = $name2;
            }
            return [
                'has_results' => false,
                'data' => [
                    'message' => 'تعذّر العثور على (' . implode(' ، ', $missing) . ') في شجرة العائلة لحساب صلة القرابة. يرجى كتابة الاسم الثلاثي أو الرباعي بدقة.',
                ],
                'cards' => [],
            ];
        }

        if ((int) $hit1->id === (int) $hit2->id) {
            return [
                'has_results' => true,
                'data' => [
                    'person_1' => $hit1->full_name,
                    'person_2' => $hit2->full_name,
                    'relationship' => 'الاسمان يشيران إلى نفس الفرد في شجرة العائلة.',
                ],
                'cards' => [],
            ];
        }

        $chain1 = $this->getAncestorsChain((int) $hit1->id, $tree['by_id']); // [id1, p1, ..., root]
        $chain2 = $this->getAncestorsChain((int) $hit2->id, $tree['by_id']); // [id2, p2, ..., root]

        $dist1Map = array_flip($chain1); // ancestor_id => steps from person 1
        $lcaId = null;
        $d1 = 0;
        $d2 = 0;

        foreach ($chain2 as $stepsFrom2 => $ancId) {
            if (isset($dist1Map[$ancId])) {
                $lcaId = $ancId;
                $d1 = (int) $dist1Map[$ancId];
                $d2 = (int) $stepsFrom2;
                break;
            }
        }

        if ($lcaId === null) {
            return [
                'has_results' => false,
                'data' => ['message' => 'لا يوجد جد مشترك مسجّل بين الفردين في الشجرة الحالية.'],
                'cards' => [],
            ];
        }

        $lcaMember = $tree['by_id'][$lcaId];
        $lcaGen = count($this->getAncestorsChain($lcaId, $tree['by_id']));
        $gen1 = count($chain1);
        $gen2 = count($chain2);

        $relationSummary = $this->describeArabicKinship($hit1, $hit2, $lcaMember, $d1, $d2);

        return [
            'has_results' => true,
            'data' => [
                'person_1' => $hit1->full_name,
                'person_1_generation' => $gen1,
                'person_2' => $hit2->full_name,
                'person_2_generation' => $gen2,
                'common_ancestor' => $lcaMember->full_name,
                'common_ancestor_generation' => $lcaGen,
                'steps_from_person_1_to_ancestor' => $d1,
                'steps_from_person_2_to_ancestor' => $d2,
                'total_degree_steps' => $d1 + $d2,
                'exact_arabic_relationship' => $relationSummary,
            ],
            'cards' => [
                [
                    'type' => 'kinship',
                    'id' => $lcaId,
                    'title' => $relationSummary,
                    'subtitle' => "الجد المشترك الأقرب: {$lcaMember->full_name} (الجيل {$lcaGen})",
                    'person_1' => $hit1->full_name,
                    'person_2' => $hit2->full_name,
                    'common_ancestor' => $lcaMember->full_name,
                ],
            ],
        ];
    }

    /**
     * Tool 4: Search documented family personalities (news table + rich tree biographies).
     */
    private function toolSearchPersonalities(string $query = ''): array
    {
        $rows = DB::table('news')->orderByDesc('id')->get(['id', 'title', 'des', 'photo']);
        $tokens = $this->extractSearchTokens($query);

        $matched = [];
        foreach ($rows as $row) {
            $plainText = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $row->des)));
            $haystack = $this->normalizeArabic($row->title . ' ' . $plainText);

            $score = 0;
            if (empty($tokens)) {
                $score = 10;
            } else {
                foreach ($tokens as $tok) {
                    if (mb_strpos($this->normalizeArabic((string) $row->title), $tok) !== false) {
                        $score += 35;
                    } elseif (mb_strpos($haystack, $tok) !== false) {
                        $score += 12;
                    }
                }
                if ($score === 0) {
                    continue;
                }
            }

            $photoUrl = null;
            if (!empty($row->photo) && is_file(public_path('news/' . $row->photo))) {
                $photoUrl = asset('news/' . $row->photo);
            }

            $matched[] = [
                'score' => $score,
                'item' => [
                    'id' => (int) $row->id,
                    'title' => trim((string) $row->title),
                    'biography_excerpt' => mb_substr($plainText, 0, empty($tokens) ? 220 : 850),
                ],
                'card' => [
                    'type' => 'personality',
                    'id' => (int) $row->id,
                    'title' => trim((string) $row->title),
                    'subtitle' => mb_substr($plainText, 0, 110) . (mb_strlen($plainText) > 110 ? '...' : ''),
                    'public_url' => url('/member/' . $row->id),
                    'photo_url' => $photoUrl,
                ],
            ];
        }

        usort($matched, fn (array $a, array $b) => $b['score'] <=> $a['score']);
        $top = array_slice($matched, 0, empty($tokens) ? 10 : 4);

        if (empty($top)) {
            return [
                'has_results' => false,
                'data' => [
                    'found_count' => 0,
                    'message' => 'لا توجد سيرة شخصية مطابقة في قسم الشخصيات الموثّقة حالياً.',
                ],
                'cards' => [],
            ];
        }

        return [
            'has_results' => true,
            'data' => [
                'total_documented_personalities' => count($rows),
                'results' => array_column($top, 'item'),
            ],
            'cards' => array_slice(array_column($top, 'card'), 0, 3),
        ];
    }

    /**
     * Tool 5: Get death anniversaries for today, this week, or a specific month.
     */
    private function toolGetRemembrance(string $scope = 'today', ?int $month = null): array
    {
        $pool = RemembranceTickerService::buildUnifiedDeceasedPool();
        $today = Carbon::now()->startOfDay();

        if ($month !== null && $month >= 1 && $month <= 12) {
            $scope = 'month';
        } else {
            $month = (int) $today->month;
        }

        $list = [];
        $cards = [];
        foreach ($pool as $rec) {
            $p = $rec['parsed'];
            $m = (int) $p['month'];
            $d = (int) $p['day'];

            if ($scope === 'month') {
                if ($m !== $month) {
                    continue;
                }
                $yrs = max(0, (int) $today->year - (int) $p['year']);
                $list[] = [
                    'day' => $d,
                    'name' => $rec['name'],
                    'gender' => $rec['gender'] ?? 'male',
                    'death_date' => sprintf('%02d/%02d/%04d', $d, $m, $p['year']),
                    'years_elapsed' => RemembranceTickerService::formatYearsElapsed($yrs),
                    'block' => $rec['block'] ?: null,
                    'tomb_id' => $rec['tomb_id'] ?? null,
                    'photo_url' => $rec['photo_url'] ?? null,
                ];
            } else {
                $nextOcc = $this->resolveNextOccurrence($m, $d, $today);
                $daysUntil = (int) $today->diffInDays($nextOcc, false);
                if ($scope === 'today' && $daysUntil !== 0) {
                    continue;
                }
                if ($scope === 'week' && ($daysUntil < 0 || $daysUntil > 7)) {
                    continue;
                }
                $yrs = max(0, (int) $nextOcc->year - (int) $p['year']);
                $list[] = [
                    'day' => $d,
                    'days_until' => $daysUntil,
                    'name' => $rec['name'],
                    'gender' => $rec['gender'] ?? 'male',
                    'death_date' => sprintf('%02d/%02d/%04d', $d, $m, $p['year']),
                    'years_elapsed' => RemembranceTickerService::formatYearsElapsed($yrs),
                    'block' => $rec['block'] ?: null,
                    'tomb_id' => $rec['tomb_id'] ?? null,
                    'photo_url' => $rec['photo_url'] ?? null,
                ];
            }
        }

        usort($list, fn (array $a, array $b) => ($a['days_until'] ?? $a['day']) <=> ($b['days_until'] ?? $b['day']));

        foreach (array_slice($list, 0, 4) as $entry) {
            if (!empty($entry['tomb_id'])) {
                $sub = 'الوفاة: ' . $entry['death_date'] . ' (' . $entry['years_elapsed'] . ')'
                    . (!empty($entry['block']) ? ' • بلوك ' . $entry['block'] : '');
                $cards[] = [
                    'type' => 'tomb',
                    'id' => (int) $entry['tomb_id'],
                    'title' => $entry['name'],
                    'subtitle' => $sub,
                    'public_url' => url('/tomb/' . $entry['tomb_id']),
                    'photo_url' => $entry['photo_url'] ?? null,
                ];
            }
        }

        $monthName = RemembranceTickerService::ARABIC_MONTHS[$month] ?? '';

        return [
            'has_results' => true,
            'data' => [
                'scope' => $scope,
                'month_name' => $monthName,
                'count' => count($list),
                'deceased_list' => array_slice($list, 0, 25),
            ],
            'cards' => $cards,
        ];
    }

    private function resolveNextOccurrence(int $month, int $day, Carbon $today): Carbon
    {
        $year = (int) $today->year;
        $isLeap = Carbon::create($year, 1, 1)->isLeapYear();
        $effDay = ($month === 2 && $day === 29 && !$isLeap) ? 28 : $day;
        $candidate = Carbon::create($year, $month, $effDay)->startOfDay();

        if ($candidate->lt($today)) {
            $nextYear = $year + 1;
            $nextLeap = Carbon::create($nextYear, 1, 1)->isLeapYear();
            $nextEffDay = ($month === 2 && $day === 29 && !$nextLeap) ? 28 : $day;
            $candidate = Carbon::create($nextYear, $month, $nextEffDay)->startOfDay();
        }

        return $candidate;
    }

    /**
     * Tool 6: Blocks directory & burial date ranges.
     */
    private function toolGetBlocksGuide(string $blockNumber = ''): array
    {
        $cleanNum = preg_replace('/[^0-9]/', '', $blockNumber);
        $blocks = DB::table('blocks')->orderBy('id')->get();
        $tombCounts = DB::table('tombs')
            ->where('status', 'active')
            ->select('BlockNumber', DB::raw('COUNT(*) as cnt'))
            ->groupBy('BlockNumber')
            ->get();

        $countsByInt = [];
        foreach ($tombCounts as $tc) {
            $num = (int) preg_replace('/[^0-9]/', '', (string) $tc->BlockNumber);
            if ($num > 0) {
                $countsByInt[$num] = ($countsByInt[$num] ?? 0) + (int) $tc->cnt;
            }
        }

        $items = [];
        $cards = [];
        foreach ($blocks as $b) {
            $bInt = (int) preg_replace('/[^0-9]/', '', (string) ($b->BlockNumber ?: $b->Name));
            if ($cleanNum !== '' && $bInt !== (int) $cleanNum) {
                continue;
            }
            $lat = is_numeric($b->Latitude) ? (float) $b->Latitude : null;
            $lng = is_numeric($b->Longitude) ? (float) $b->Longitude : null;
            $hasGps = ($lat !== null && $lng !== null && abs($lat) > 1 && abs($lng) > 1);
            $cnt = $countsByInt[$bInt] ?? 0;

            $items[] = [
                'name' => trim((string) $b->Name),
                'block_number' => $bInt ?: trim((string) $b->BlockNumber),
                'period_start' => trim((string) ($b->Start ?? '')) ?: null,
                'period_end' => trim((string) ($b->End ?? '')) ?: null,
                'registered_tombs_count' => $cnt,
                'latitude' => $hasGps ? $lat : null,
                'longitude' => $hasGps ? $lng : null,
            ];

            if ($cleanNum !== '') {
                $cards[] = [
                    'type' => 'block',
                    'id' => (int) $b->id,
                    'title' => trim((string) $b->Name),
                    'subtitle' => "عدد المراقد الموثّقة: {$cnt}" . (!empty($b->Start) ? " • الفترة: {$b->Start} إلى {$b->End}" : ''),
                    'latitude' => $hasGps ? $lat : null,
                    'longitude' => $hasGps ? $lng : null,
                    'maps_url' => $hasGps ? "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}" : null,
                    'public_url' => url('/block/' . $b->id),
                ];
            }
        }

        if (empty($items)) {
            return [
                'has_results' => false,
                'data' => ['message' => 'لم يتم العثور على بلوك بهذا الرقم.'],
                'cards' => [],
            ];
        }

        return [
            'has_results' => true,
            'data' => [
                'blocks_count' => count($items),
                'blocks' => $items,
            ],
            'cards' => $cards,
        ];
    }

    /**
     * Tool 7: Live Maraqed statistics + supervisor Knowledge Base.
     */
    private function toolGetOverview(string $topic = ''): array
    {
        $totalTombs = DB::table('tombs')->where('status', 'active')->count();
        $totalBlocks = DB::table('blocks')->count();
        $totalTree = Schema::hasTable('family_tree_members')
            ? DB::table('family_tree_members')->where('status', 'active')->count()
            : 0;
        $livingTree = Schema::hasTable('family_tree_members')
            ? DB::table('family_tree_members')->where('status', 'active')->where('is_deceased', 0)->count()
            : 0;
        $deceasedTree = max(0, $totalTree - $livingTree);
        $totalPersonalities = DB::table('news')->count();

        $kbRows = AiKnowledgeEntry::where('is_active', true)->orderByDesc('id')->get();
        $kbList = [];
        foreach ($kbRows as $kb) {
            $kbList[] = [
                'category' => $kb->categoryLabel(),
                'title' => $kb->title,
                'content' => $kb->content,
            ];
        }

        return [
            'has_results' => true,
            'data' => [
                'founder' => 'حيدر عبدالله الرئيس آل معرفي',
                'active_tombs_count' => $totalTombs,
                'blocks_count' => $totalBlocks,
                'family_tree_total_members' => $totalTree,
                'family_tree_living_members' => $livingTree,
                'family_tree_deceased_members' => $deceasedTree,
                'documented_personalities_count' => $totalPersonalities,
                'knowledge_base' => $kbList,
            ],
            'cards' => [],
        ];
    }

    /**
     * Local Arabic Heritage NLP Engine (Zero-cost instant fallback & companion).
     */
    private function answerWithLocalArabicEngine(string $question, string $registeredName = ''): array
    {
        $normQ = $this->normalizeArabic($question);

        // 0. Identity / "من أنا؟" intent
        if ($this->isWhoAmIQuestion($normQ)) {
            if ($registeredName !== '') {
                $treeCheck = $this->toolSearchFamilyTree($registeredName);
                $offerTree = $treeCheck['has_results']
                    ? "\n\nيسعدني أيضاً أن أساعدك في عرض **بياناتك وسلسلة نسبك الكاملة في شجرة عائلة آل معرفي** — يمكنك الضغط على الاقتراح بالأسفل لعرضها فوراً."
                    : "\n\nيمكنني أيضاً مساعدتك في البحث عن بياناتك وسلسلة نسبك في شجرة عائلة آل معرفي بمجرد كتابة اسمك الكامل.";
                return [
                    'answer' => "أنت مسجّل في لوحة التحكم باسم: **{$registeredName}**." . $offerTree,
                    'tools_called' => [],
                    'cards' => [],
                    'found_data' => true,
                ];
            }

            return [
                'answer' => "يمكنك كتابة اسمك الكامل لأساعدك فوراً في إيجاد بياناتك وسلسلة نسبك في شجرة عائلة آل معرفي.",
                'tools_called' => [],
                'cards' => [],
                'found_data' => true,
            ];
        }

        // 0b. Self-tree lookup: "اعرض بياناتي وسلسلة نسبي في شجرة العائلة"
        if ($registeredName !== '' && $this->isSelfTreeQuestion($normQ)) {
            $selfTree = $this->toolSearchFamilyTree($registeredName);
            if ($selfTree['has_results']) {
                return [
                    'answer' => "إليك بياناتك الموثّقة في شجرة عائلة آل معرفي:\n\n"
                        . $this->formatTreeLocalAnswer(array_slice($selfTree['data']['members'], 0, 1)),
                    'tools_called' => ['search_family_tree'],
                    'cards' => array_slice($selfTree['cards'], 0, 1),
                    'found_data' => true,
                ];
            }
        }

        // 1. Kinship intent always takes top priority when user asks about relationship between two people
        if (preg_match('/(قرابه|يقرب|صله|علاقه|نسب بين|الجد المشترك)/u', $normQ)) {
            $pair = $this->extractTwoNamesFromKinshipQuestion($question);
            if ($pair !== null) {
                $res = $this->toolCalculateKinship($pair[0], $pair[1]);
                if ($res['has_results']) {
                    $d = $res['data'];
                    $ans = "🔗 **نتيجة كاشف صلة القرابة في شجرة عائلة آل معرفي:**\n\n"
                        . "• **الطرف الأول:** {$d['person_1']} (الجيل {$d['person_1_generation']})\n"
                        . "• **الطرف الثاني:** {$d['person_2']} (الجيل {$d['person_2_generation']})\n"
                        . "• **صلة القرابة:** {$d['exact_arabic_relationship']}\n"
                        . "• **الجد المشترك الأقرب:** {$d['common_ancestor']} (الجيل {$d['common_ancestor_generation']})";
                    return [
                        'answer' => $ans,
                        'tools_called' => ['calculate_kinship'],
                        'cards' => $res['cards'],
                        'found_data' => true,
                    ];
                }
                return [
                    'answer' => $res['data']['message'],
                    'tools_called' => ['calculate_kinship'],
                    'cards' => [],
                    'found_data' => false,
                ];
            }
        }

        // 2. Direct high-precision match in Admin Custom Knowledge Base (when >= 2 title/keyword terms & >= 50% of query words match title/keywords)
        $kbHit = $this->findBestKnowledgeMatch($normQ);
        if ($kbHit !== null && $kbHit['title_hits'] >= 2 && $kbHit['ratio'] >= 0.5) {
            $kbEntry = $kbHit['entry'];
            return [
                'answer' => "💡 **{$kbEntry->title}**\n\n{$kbEntry->content}",
                'tools_called' => ['get_maraqed_overview'],
                'cards' => [],
                'found_data' => true,
            ];
        }

        // 3. Death Anniversaries intent: "من توفي اليوم / هذا الشهر / في شهر يناير..."
        $detectedMonth = $this->detectMonthInArabicQuestion($normQ);
        if ($detectedMonth !== null || preg_match('/(في مثل هذا اليوم|توفي اليوم|وفيات اليوم|ذكرى اليوم|وفيات هذا الاسبوع|وفيات هذا الشهر|رحلوا)/u', $normQ)) {
            $scope = 'today';
            if ($detectedMonth !== null || str_contains($normQ, 'الشهر')) {
                $scope = 'month';
            } elseif (str_contains($normQ, 'الاسبوع')) {
                $scope = 'week';
            }
            $res = $this->toolGetRemembrance($scope, $detectedMonth);
            $d = $res['data'];
            if ($d['count'] === 0) {
                $label = $scope === 'today' ? 'في مثل هذا اليوم' : ($scope === 'week' ? 'خلال هذا الأسبوع' : 'في شهر ' . $d['month_name']);
                return [
                    'answer' => "لا توجد ذكريات وفاة مسجّلة {$label}. تغمّد الله جميع موتى عائلة آل معرفي والمسلمين بواسع رحمته.",
                    'tools_called' => ['get_remembrance_anniversaries'],
                    'cards' => [],
                    'found_data' => true,
                ];
            }

            $heading = $scope === 'today'
                ? "🕯️ **رحلوا في مثل هذا اليوم ({$d['count']}):**"
                : ($scope === 'week'
                    ? "🕯️ **ذكريات الوفاة خلال هذا الأسبوع ({$d['count']}):**"
                    : "🕯️ **ذكريات الوفاة في شهر {$d['month_name']} ({$d['count']}):**");

            $lines = [$heading, ''];
            foreach (array_slice($d['deceased_list'], 0, 12) as $item) {
                $mercy = ($item['gender'] === 'female') ? 'رحمها الله' : 'رحمه الله';
                $blk = !empty($item['block']) ? " • بلوك {$item['block']}" : '';
                $lines[] = "• **{$item['name']}** ({$mercy}) — تاريخ الوفاة: {$item['death_date']} ({$item['years_elapsed']}{$blk})";
            }
            if ($d['count'] > 12) {
                $lines[] = "\n*(وعدد " . ($d['count'] - 12) . " آخرين في نفس الشهر — نسألكم قراءة الفاتحة والدعاء لهم جميعاً)*";
            } else {
                $lines[] = "\nنسألكم الدعاء لهم وقراءة سورة الفاتحة على أرواحهم الطاهرة.";
            }

            return [
                'answer' => implode("\n", $lines),
                'tools_called' => ['get_remembrance_anniversaries'],
                'cards' => $res['cards'] ?? [],
                'found_data' => true,
            ];
        }

        // 4. Block Guide intent: "بلوك 14" / "كم عدد البلوكات"
        if (preg_match('/بلوك\s*([0-9٠-٩]+)/u', $this->arabicDigitsToAscii($normQ), $bm)) {
            $res = $this->toolGetBlocksGuide($bm[1]);
            if ($res['has_results']) {
                $b = $res['data']['blocks'][0];
                $period = '';
                if ($b['period_start'] && $b['period_end']) {
                    $period = "\n• **فترة الدفن المسجّلة:** من {$b['period_start']} إلى {$b['period_end']}";
                } elseif ($b['period_start']) {
                    $period = "\n• **فترة الدفن المسجّلة:** منذ {$b['period_start']}";
                }
                $ans = "📍 **معلومات {$b['name']}:**\n\n"
                    . "• **عدد المراقد الموثّقة فيه:** {$b['registered_tombs_count']} مرقد"
                    . $period
                    . ($b['latitude'] ? "\n• **الإحداثيات على الخريطة:** متوفرة (اضغط على البطاقة أدناه للانتقال إلى البلوك)" : '');
                return [
                    'answer' => $ans,
                    'tools_called' => ['get_blocks_guide'],
                    'cards' => $res['cards'],
                    'found_data' => true,
                ];
            }
        }

        // 5. Personalities intent: "شخصيات العائلة" / "نبذة عن عبدالجبار" / "سيرة"
        if (preg_match('/(شخصيات|شخصيه|سيره|نبذه|رموز|تاريخ حياه)/u', $normQ)) {
            $res = $this->toolSearchPersonalities($question);
            if ($res['has_results']) {
                $results = $res['data']['results'];
                if (count($results) === 1 || count($this->extractSearchTokens($question)) >= 2) {
                    $p = $results[0];
                    $ans = "📜 **{$p['title']}**\n\n{$p['biography_excerpt']}";
                } else {
                    $lines = ["📜 **الشخصيات الموثّقة في تطبيق مراقد ({$res['data']['total_documented_personalities']} شخصية):**", ''];
                    foreach (array_slice($results, 0, 8) as $p) {
                        $lines[] = "• **{$p['title']}**";
                    }
                    $lines[] = "\nيمكنك سؤالي عن أي شخصية بالاسم لعرض نبذة تفصيلية عن سيرتها.";
                    $ans = implode("\n", $lines);
                }
                return [
                    'answer' => $ans,
                    'tools_called' => ['search_personalities'],
                    'cards' => $res['cards'],
                    'found_data' => true,
                ];
            }
        }

        // 6. Quantitative statistics intent first, then general KB questions
        if (preg_match('/(كم عدد|احصائيات|اجمالي|عدد افراد|عدد المراقد)/u', $normQ)) {
            $ov = $this->toolGetOverview($question)['data'];
            $ans = "📊 **الإحصائيات الموثّقة في تطبيق مراقد:**\n\n"
                . "• **عدد أفراد شجرة عائلة آل معرفي:** {$ov['family_tree_total_members']} فرد (الأحياء: {$ov['family_tree_living_members']} • المتوفون: {$ov['family_tree_deceased_members']})\n"
                . "• **الجد المؤسس:** {$ov['founder']}\n"
                . "• **عدد المراقد الموثّقة:** {$ov['active_tombs_count']} مرقد\n"
                . "• **عدد البلوكات:** {$ov['blocks_count']} بلوك\n"
                . "• **الشخصيات التاريخية الموثّقة:** {$ov['documented_personalities_count']} شخصية";
            return [
                'answer' => $ans,
                'tools_called' => ['get_maraqed_overview'],
                'cards' => [],
                'found_data' => true,
            ];
        }

        if ($kbHit !== null && preg_match('/(ما هو|ما هي|عن تطبيق|اداب|كيف|زياره)/u', $normQ)) {
            $kbEntry = $kbHit['entry'];
            return [
                'answer' => "💡 **{$kbEntry->title}**\n\n{$kbEntry->content}",
                'tools_called' => ['get_maraqed_overview'],
                'cards' => [],
                'found_data' => true,
            ];
        }

        // 7. Family Tree / Lineage intent OR Tomb search (run both when a person name is queried!)
        $wantsTreeFirst = (bool) preg_match('/(نسب|شجره|ابناء|ذريه|اولاد|جيل|والد|من هو)/u', $normQ);
        $tombRes = $this->toolSearchTombs($question);
        $treeRes = $this->toolSearchFamilyTree($question);

        if ($tombRes['has_results'] || $treeRes['has_results']) {
            $sections = [];
            $called = [];
            $cards = [];

            if ($wantsTreeFirst && $treeRes['has_results']) {
                $sections[] = $this->formatTreeLocalAnswer($treeRes['data']['members']);
                $called[] = 'search_family_tree';
                $cards = array_merge($cards, $treeRes['cards']);
            }

            if ($tombRes['has_results']) {
                $sections[] = $this->formatTombLocalAnswer($tombRes['data']['tombs']);
                $called[] = 'search_tombs';
                $cards = array_merge($cards, $tombRes['cards']);
            }

            if (!$wantsTreeFirst && $treeRes['has_results']) {
                $sections[] = $this->formatTreeLocalAnswer(array_slice($treeRes['data']['members'], 0, 1));
                $called[] = 'search_family_tree';
                $cards = array_merge($cards, array_slice($treeRes['cards'], 0, 1));
            }

            return [
                'answer' => implode("\n\n---\n\n", $sections),
                'tools_called' => $called,
                'cards' => $cards,
                'found_data' => true,
            ];
        }

        if ($kbHit !== null) {
            $kbEntry = $kbHit['entry'];
            return [
                'answer' => "💡 **{$kbEntry->title}**\n\n{$kbEntry->content}",
                'tools_called' => ['get_maraqed_overview'],
                'cards' => [],
                'found_data' => true,
            ];
        }

        return [
            'answer' => "عذراً، لم أعثر على سجل مطابق لاستفسارك في قاعدة بيانات المراقد أو شجرة العائلة حالياً.\n\n"
                . "يمكنك التجربة بكتابة:\n"
                . "• **اسم المتوفى الثلاثي** لمعرفة رقم البلوك وموقع المرقد على الخريطة.\n"
                . "• **«نسب [الاسم]»** لعرض سلسلة نسبه في شجرة عائلة آل معرفي.\n"
                . "• **«ما صلة القرابة بين [الاسم الأول] و [الاسم الثاني]»**.\n"
                . "• **«وفيات اليوم»** أو **«وفيات شهر يناير»**.",
            'tools_called' => ['search_tombs', 'search_family_tree'],
            'cards' => [],
            'found_data' => false,
        ];
    }

    private function formatTombLocalAnswer(array $tombs): string
    {
        $t = $tombs[0];
        $lines = [
            "📍 **بيانات المرقد الموثّق:**",
            "• **الاسم:** {$t['name']} ({$t['mercy_phrase']})",
        ];
        if ($t['block_number'] !== '') {
            $lines[] = "• **رقم البلوك:** بلوك {$t['block_number']}"
                . ($t['tomb_number'] !== '' ? " — مرقد رقم {$t['tomb_number']}" : '');
        }
        if ($t['vertical_row'] !== '' || $t['horizontal_row'] !== '') {
            $lines[] = "• **الصف:** عمودي ({$t['vertical_row']}) • أفقي ({$t['horizontal_row']})";
        }
        if ($t['death_date'] !== '') {
            $lines[] = "• **تاريخ الوفاة:** {$t['death_date']}" . ($t['age_at_death'] ? " (العمر: {$t['age_at_death']})" : '');
        }
        $lines[] = "• **المكان:** {$t['place']}";
        if ($t['has_gps_coordinates']) {
            $lines[] = "\n*(اضغط على بطاقة المرقد بالأسفل لفتح الموقع والتوجيه المباشر على الخريطة)*";
        }

        if (count($tombs) > 1) {
            $others = array_map(fn ($x) => $x['name'] . ($x['block_number'] ? " (بلوك {$x['block_number']})" : ''), array_slice($tombs, 1, 3));
            $lines[] = "\n**نتائج أخرى قريبة بالاسم:** " . implode(' ، ', $others);
        }

        return implode("\n", $lines);
    }

    private function formatTreeLocalAnswer(array $members): string
    {
        $m = $members[0];
        $lines = [
            "🌳 **السجل في شجرة عائلة آل معرفي:**",
            "• **الاسم:** {$m['full_name']}",
            "• **الجيل:** الجيل {$m['generation']} — {$m['status']}",
            "• **سلسلة النسب حتى الجد المؤسس:** {$m['lineage_to_founder']}",
        ];
        if ($m['children_count'] > 0) {
            $lines[] = "• **الأبناء المسجّلون ({$m['children_count']}):** " . implode(' ، ', array_slice($m['children_names'], 0, 8));
        }
        if (!empty($m['biography'])) {
            $lines[] = "• **نبذة:** {$m['biography']}";
        }
        return implode("\n", $lines);
    }

    private function describeArabicKinship(object $p1, object $p2, object $lca, int $d1, int $d2): string
    {
        $p1Female = (($p1->gender ?? 'male') === 'female');
        $p2Female = (($p2->gender ?? 'male') === 'female');

        if ($d1 === 0) {
            if ($d2 === 1) {
                return "{$p1->full_name} هو " . ($p1Female ? 'والدة' : 'والد') . " {$p2->full_name}";
            }
            if ($d2 === 2) {
                return "{$p1->full_name} هو " . ($p1Female ? 'جدة' : 'جد') . " {$p2->full_name}";
            }
            return "{$p1->full_name} هو الجد الأعلى ({$d2} أجيال) لـ {$p2->full_name}";
        }

        if ($d2 === 0) {
            if ($d1 === 1) {
                return "{$p1->full_name} " . ($p1Female ? 'هي ابنة' : 'هو ابن') . " {$p2->full_name}";
            }
            if ($d1 === 2) {
                return "{$p1->full_name} " . ($p1Female ? 'هي حفيدة' : 'هو حفيد') . " {$p2->full_name}";
            }
            return "{$p1->full_name} من أحفاد {$p2->full_name} (بفارق {$d1} أجيال)";
        }

        if ($d1 === 1 && $d2 === 1) {
            return $p1Female && $p2Female ? 'شقيقتان (يجتمعان في الأب ' . $lca->full_name . ')'
                : 'إخوة أشقاء (يجتمعان في الأب ' . $lca->full_name . ')';
        }

        if ($d1 === 1 && $d2 === 2) {
            return "{$p1->full_name} " . ($p1Female ? 'هي عمة' : 'هو عم') . " {$p2->full_name}";
        }

        if ($d1 === 2 && $d2 === 1) {
            return "{$p2->full_name} " . ($p2Female ? 'هي عمة' : 'هو عم') . " {$p1->full_name}";
        }

        if ($d1 === 2 && $d2 === 2) {
            return "أبناء عمومة مباشرين (يجتمعان في الجد {$lca->full_name})";
        }

        return "أبناء عمومة من ذرية الجد المشترك ({$lca->full_name}) — بفارق {$d1} أجيال للطرف الأول و{$d2} أجيال للطرف الثاني";
    }

    private function loadIndexedFamilyTree(): array
    {
        if (!Schema::hasTable('family_tree_members')) {
            return ['by_id' => [], 'children' => []];
        }

        $rows = DB::table('family_tree_members')
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $byId = [];
        $children = [];
        foreach ($rows as $r) {
            $id = (int) $r->id;
            $byId[$id] = $r;
            if (!empty($r->parent_id)) {
                $children[(int) $r->parent_id][] = $id;
            }
        }

        return ['by_id' => $byId, 'children' => $children];
    }

    private function getAncestorsChain(int $memberId, array $byId): array
    {
        $chain = [];
        $curr = $memberId;
        $guard = 0;
        while ($curr > 0 && isset($byId[$curr]) && $guard < 30) {
            if (in_array($curr, $chain, true)) {
                break;
            }
            $chain[] = $curr;
            $curr = (int) ($byId[$curr]->parent_id ?? 0);
            $guard++;
        }
        return $chain;
    }

    private function matchFamilyMembers(string $query, array $byId, int $limit = 4): array
    {
        $tokens = $this->extractSearchTokens($query);
        if (empty($tokens)) {
            return [];
        }

        $scored = [];
        foreach ($byId as $m) {
            $norm = $this->normalizeArabic((string) $m->full_name);
            $nameWords = explode(' ', $norm);
            $matched = 0;
            $score = 0;
            foreach ($tokens as $idx => $tok) {
                if ($this->tokenMatchesArabicWords($tok, $nameWords)) {
                    $matched++;
                    $score += ($idx === 0 ? 35 : ($idx === 1 ? 25 : 15));
                }
            }
            if ($matched === 0) {
                continue;
            }
            if (count($tokens) >= 2 && $matched < 2 && ($nameWords[0] ?? '') !== $tokens[0]) {
                continue;
            }
            if ($matched === count($tokens)) {
                $score += 45;
            }
            if (($nameWords[0] ?? '') === $tokens[0]) {
                $score += 70;
            }
            if (mb_strpos($norm, implode(' ', $tokens)) !== false) {
                $score += 50;
            }
            $wordCountDiff = max(0, count($nameWords) - count($tokens));
            $score -= min(24, $wordCountDiff * 3);
            $scored[] = ['member' => $m, 'score' => $score];
        }

        usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);
        return array_map(fn (array $x) => $x['member'], array_slice($scored, 0, $limit));
    }

    private function extractTwoNamesFromKinshipQuestion(string $question): ?array
    {
        $clean = $this->normalizeArabic($question);
        $clean = preg_replace('/^(ما هي|ما|وش|شنو|احسب|اعرف)?\s*(صله|درجه|علاقه)?\s*(القرابه|قرابه|النسب|يقرب)?\s*(ما\s*)?(بين)?\s*/u', '', $clean);
        $parts = preg_split('/\s+(?:و|وبين|مع)\s+/u', trim((string) $clean), 2);
        if (is_array($parts) && count($parts) === 2 && mb_strlen(trim($parts[0])) >= 2 && mb_strlen(trim($parts[1])) >= 2) {
            return [trim($parts[0]), trim($parts[1])];
        }
        return null;
    }

    private function detectMonthInArabicQuestion(string $normQ): ?int
    {
        $monthsMap = [
            1 => ['يناير', 'كانون الثاني'],
            2 => ['فبراير', 'شباط'],
            3 => ['مارس', 'اذار'],
            4 => ['ابريل', 'نيسان'],
            5 => ['مايو', 'ايار'],
            6 => ['يونيو', 'حزيران'],
            7 => ['يوليو', 'تموز'],
            8 => ['اغسطس', 'اب'],
            9 => ['سبتمبر', 'ايلول'],
            10 => ['اكتوبر', 'تشرين الاول'],
            11 => ['نوفمبر', 'تشرين الثاني'],
            12 => ['ديسمبر', 'كانون الاول'],
        ];

        foreach ($monthsMap as $num => $aliases) {
            foreach ($aliases as $al) {
                if (preg_match('/(^|\s)' . preg_quote($al, '/') . '($|\s)/u', $normQ)) {
                    return $num;
                }
            }
        }

        if (preg_match('/شهر\s*([0-9]{1,2})/u', $this->arabicDigitsToAscii($normQ), $m)) {
            $n = (int) $m[1];
            if ($n >= 1 && $n <= 12) {
                return $n;
            }
        }
        return null;
    }

    private function findBestKnowledgeMatch(string $normQ): ?array
    {
        $entries = AiKnowledgeEntry::where('is_active', true)->get();
        $ignore = ['ما', 'هي', 'هو', 'هل', 'في', 'من', 'عن', 'الى', 'على', 'كم', 'ال', 'معرفي', 'الرئيس'];
        $qWords = array_values(array_filter(explode(' ', $normQ), fn ($w) => mb_strlen($w) >= 2 && !in_array($w, $ignore, true)));
        if (empty($qWords)) {
            return null;
        }

        $best = null;
        $bestScore = 0;
        $bestTitleHits = 0;
        foreach ($entries as $entry) {
            $titleKeywordsNorm = $this->normalizeArabic($entry->title . ' ' . ($entry->keywords ?? ''));
            $hay = $this->normalizeArabic($entry->title . ' ' . ($entry->keywords ?? '') . ' ' . $entry->content);
            $score = 0;
            $titleHits = 0;
            foreach ($qWords as $w) {
                if (mb_strpos($titleKeywordsNorm, $w) !== false) {
                    $score += 22;
                    $titleHits++;
                } elseif (mb_strpos($hay, $w) !== false) {
                    $score += 5;
                }
            }
            if ($score >= 22 && $score > $bestScore) {
                $bestScore = $score;
                $best = $entry;
                $bestTitleHits = $titleHits;
            }
        }

        if (!$best) {
            return null;
        }

        return [
            'entry' => $best,
            'score' => $bestScore,
            'title_hits' => $bestTitleHits,
            'ratio' => $bestTitleHits / max(1, count($qWords)),
        ];
    }

    private function getAllActiveKnowledgeSummary(): string
    {
        $entries = AiKnowledgeEntry::where('is_active', true)->orderByDesc('id')->limit(25)->get();
        if ($entries->isEmpty()) {
            return 'لا توجد ملاحظات إضافية.';
        }
        $lines = [];
        foreach ($entries as $e) {
            $lines[] = "- [{$e->title}]: {$e->content}";
        }
        return implode("\n", $lines);
    }

    public function normalizeArabic(string $text): string
    {
        $s = mb_strtolower(trim($text));
        // Remove tashkeel & tatweel
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s);
        // Normalize alef, teh marbuta, alef maqsura, hamza forms
        $s = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $s);
        $s = str_replace(['ة'], 'ه', $s);
        $s = str_replace(['ى'], 'ي', $s);
        $s = str_replace(['ؤ'], 'و', $s);
        $s = str_replace(['ئ'], 'ي', $s);
        // Normalize compound Abd- and Abu- names so "عبد الله" matches "عبدالله" and "أبو القاسم" matches "أبوالقاسم"
        $s = preg_replace('/\bعبد\s+(الله|الرحمن|العزيز|الرسول|الوهاب|المجيد|الحميد|النبي|الكريم|اللطيف|الرضا|الحسين|المحسن|الامير|الخالق|الصمد|الستار|الجبار)/u', 'عبد$1', $s);
        $s = preg_replace('/\bابو\s+(القاسم|الحسن|الفضل|طالب|بكر|عبدالله|محمد|علي|احمد)/u', 'ابو$1', $s);
        // Remove punctuation
        $s = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $s);
        $s = preg_replace('/\s+/u', ' ', $s);
        return trim((string) $s);
    }

    private function extractSearchTokens(string $rawQuery): array
    {
        $norm = $this->normalizeArabic($rawQuery);
        if ($norm === '') {
            return [];
        }

        $stopWords = [
            'وين', 'اين', 'قبر', 'مرقد', 'مقبره', 'موقع', 'مكان', 'عنوان', 'بلوك', 'رقم', 'اسم',
            'المرحوم', 'المرحومه', 'المغفور', 'له', 'لها', 'الحاج', 'الحاجه', 'العم', 'العمه',
            'فقيد', 'فقيده', 'متى', 'توفي', 'توفى', 'توفيت', 'وفاه', 'تاريخ', 'سنه',
            'من', 'هو', 'هي', 'ما', 'هل', 'عن', 'في', 'على', 'الى', 'ابحث', 'اريد', 'اعرف',
            'نسب', 'شجره', 'عائله', 'ال', 'معرفي', 'الرئيس', 'ابناء', 'اولاد', 'ذريه', 'جيل',
            'سيره', 'نبذه', 'شخصيه', 'شخصيات', 'رحمه', 'رحمها', 'الله', 'لو', 'سمحت', 'فضلك',
        ];

        $words = explode(' ', $norm);
        $tokens = [];
        foreach ($words as $w) {
            if (mb_strlen($w) < 2) {
                continue;
            }
            if (in_array($w, $stopWords, true)) {
                continue;
            }
            $tokens[] = $w;
        }

        // If the user literally searched "معرفي" or "الرئيس" alone, fall back to raw words
        if (empty($tokens)) {
            foreach ($words as $w) {
                if (in_array($w, ['معرفي', 'الرئيس'], true)) {
                    $tokens[] = $w;
                }
            }
        }

        return array_values(array_unique($tokens));
    }

    private function tokenMatchesArabicWords(string $tok, array $nameWords): bool
    {
        $tokNoAl = str_starts_with($tok, 'ال') && mb_strlen($tok) >= 4 ? mb_substr($tok, 2) : $tok;
        foreach ($nameWords as $w) {
            if ($w === '') {
                continue;
            }
            $wNoAl = str_starts_with($w, 'ال') && mb_strlen($w) >= 4 ? mb_substr($w, 2) : $w;
            if ($w === $tok || $wNoAl === $tokNoAl) {
                return true;
            }
            if (mb_strlen($tokNoAl) >= 4 && str_starts_with($wNoAl, $tokNoAl)) {
                return true;
            }
        }
        return false;
    }

    private function arabicDigitsToAscii(string $s): string
    {
        return strtr($s, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    private function resolveTombPhoto(?string $photo2, ?string $deathPhoto): ?string
    {
        if (!empty($photo2) && is_file(public_path('photos2/' . $photo2))) {
            return asset('photos2/' . $photo2);
        }
        if (!empty($deathPhoto) && is_file(public_path('death_photos/' . $deathPhoto))) {
            return asset('death_photos/' . $deathPhoto);
        }
        return null;
    }

    private function resolveTreePhoto(?string $photo): ?string
    {
        if (!empty($photo)) {
            if (is_file(public_path('family_tree_photos/' . $photo))) {
                return asset('family_tree_photos/' . $photo);
            }
            if (is_file(public_path($photo))) {
                return asset($photo);
            }
        }
        return null;
    }

    private function deduplicateCards(array $cards): array
    {
        $seen = [];
        $out = [];
        foreach ($cards as $c) {
            $key = ($c['type'] ?? '') . '_' . ($c['id'] ?? '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $c;
        }
        return array_slice($out, 0, 4);
    }

    public function defaultSuggestions(string $registeredName = ''): array
    {
        $curMonthName = RemembranceTickerService::ARABIC_MONTHS[(int) Carbon::now()->month] ?? 'ديسمبر';
        $items = [];
        if ($registeredName !== '' && mb_strtolower($registeredName) !== 'admin') {
            $items[] = 'اعرض بياناتي وسلسلة نسبي في شجرة العائلة';
        }
        $items[] = 'كم عدد أفراد شجرة العائلة والمراقد الموثّقة؟';
        $items[] = 'أين يقع مرقد صادق حاجي يعقوب معرفي؟';
        $items[] = 'من رحلوا في شهر ' . $curMonthName . '؟';
        $items[] = 'أعطني نبذة عن شخصيات عائلة آل معرفي';
        return $items;
    }

    private function whoAmISuggestions(string $registeredName = ''): array
    {
        $clean = $this->cleanPersonName($registeredName);
        if ($clean !== '' && mb_strtolower($clean) !== 'admin') {
            return [
                'اعرض بياناتي وسلسلة نسبي في شجرة العائلة',
                'من هم أبنائي في شجرة العائلة؟',
                'من رحلوا في مثل هذا اليوم؟',
                'أعطني نبذة عن شخصيات عائلة آل معرفي',
            ];
        }

        return [
            'ابحث عن بياناتي في شجرة العائلة',
            'كم عدد أفراد شجرة العائلة والمراقد الموثّقة؟',
            'من رحلوا في مثل هذا اليوم؟',
        ];
    }

    private function contextualSuggestions(array $toolsCalled, string $registeredName = ''): array
    {
        if (in_array('search_tombs', $toolsCalled, true)) {
            return [
                'ما هي آداب زيارة المقابر والدعاء للمتوفين؟',
                'من رحلوا في مثل هذا اليوم؟',
                'أعطني نبذة عن شخصيات عائلة آل معرفي',
            ];
        }
        if (in_array('search_family_tree', $toolsCalled, true) || in_array('calculate_kinship', $toolsCalled, true)) {
            return [
                'كم عدد أفراد شجرة العائلة عبر الأجيال؟',
                'من هو الجد المؤسس لعائلة آل معرفي؟',
                'أعطني نبذة عن شخصيات عائلة آل معرفي',
            ];
        }
        return $this->defaultSuggestions($registeredName);
    }
}
