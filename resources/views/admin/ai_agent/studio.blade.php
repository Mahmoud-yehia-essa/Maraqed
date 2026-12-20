@extends('admin.master_admin')
@section('admin')
@php
    $maraqedLogoUrl = asset('backend/assets/images/logo-icon.png');
    $authAdminUser = Auth::user();
    $adminAvatarUrl = ($authAdminUser && !empty($authAdminUser->Photo) && $authAdminUser->Photo !== 'non' && is_file(public_path('users/' . $authAdminUser->Photo)))
        ? asset('users/' . $authAdminUser->Photo)
        : null;
    $adminInitial = mb_substr(trim($currentUserName ?: 'م'), 0, 1);
@endphp

<style>
    /* =====================================================================
       Maraqed AI Agent Studio (Experimental / تجريبي) — Isolated Styles
       ===================================================================== */
    .mq-ai-hero {
        background: linear-gradient(135deg, #0b2227 0%, #164146 60%, #1f575b 100%);
        border-radius: 18px;
        padding: 22px 24px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 28px rgba(11, 34, 39, 0.16);
    }

    .mq-ai-hero h4,
    .mq-ai-hero h5,
    .mq-ai-hero h6 {
        color: #ffffff !important;
    }

    .mq-ai-icon-box {
        width: 54px;
        height: 54px;
        border-radius: 15px;
        background: rgba(212, 175, 55, 0.18);
        border: 1.5px solid rgba(212, 175, 55, 0.52);
        color: #ffe58f;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        flex-shrink: 0;
    }

    .mq-ai-beta-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        background: #fef3c7;
        color: #78350f !important;
        border: 1px solid #f59e0b;
        font-size: 11.5px;
        font-weight: 800;
    }

    .mq-ai-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }

    .mq-ai-status-pill.is-gemini {
        background: rgba(16, 185, 129, 0.18);
        border: 1px solid rgba(110, 231, 183, 0.5);
        color: #a7f3d0;
    }

    .mq-ai-status-pill.is-hybrid {
        background: rgba(254, 243, 199, 0.14);
        border: 1px solid rgba(255, 229, 143, 0.45);
        color: #ffe58f;
    }

    .mq-ai-sources-bar {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
        gap: 10px;
        margin-top: 16px;
    }

    .mq-ai-source-tile {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 12px;
        padding: 10px 13px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .mq-ai-source-val {
        font-size: 20px;
        font-weight: 800;
        color: #ffe58f;
        line-height: 1.1;
    }

    .mq-ai-source-lbl {
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.85);
    }

    /* Navigation Tabs */
    .mq-ai-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .mq-ai-tab-btn {
        background: #ffffff;
        border: 1.5px solid #dce7e9;
        color: #1e293b;
        border-radius: 12px;
        padding: 10px 16px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.16s ease;
    }

    .mq-ai-tab-btn:hover {
        border-color: #194d50;
        background: #f6fbfb;
    }

    .mq-ai-tab-btn.active {
        background: linear-gradient(135deg, #0f292e 0%, #1c5054 100%);
        border-color: #d4af37;
        color: #ffe58f;
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.15);
    }

    /* =====================================================================
       Executive Maraqed Messenger Chat UI
       ===================================================================== */
    .mq-chat-shell {
        background: #ffffff;
        border-radius: 22px;
        border: 1px solid rgba(15, 41, 46, 0.12);
        box-shadow: 0 14px 36px rgba(15, 41, 46, 0.08);
        display: flex;
        flex-direction: column;
        height: 660px;
        overflow: hidden;
    }

    .mq-chat-head {
        background: linear-gradient(135deg, #0b2227 0%, #17464a 60%, #1f575b 100%);
        color: #ffffff;
        padding: 14px 20px;
        border-bottom: 2.5px solid #d4af37;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-chat-head h6 {
        color: #ffffff !important;
        font-size: 15.5px;
    }

    .mq-head-logo-wrap {
        position: relative;
        width: 44px;
        height: 44px;
        border-radius: 14px;
        background: #ffffff;
        padding: 3px;
        border: 1.5px solid #d4af37;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .mq-head-logo-wrap img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 10px;
    }

    .mq-head-presence-dot {
        position: absolute;
        bottom: -2px;
        left: -2px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #10b981;
        border: 2px solid #0e2a2f;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6);
        transition: background 0.25s ease;
    }

    .mq-chat-shell.is-busy .mq-head-presence-dot {
        background: #f59e0b;
        animation: mqPresencePulse 1.1s infinite;
    }

    @keyframes mqPresencePulse {
        0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.75); }
        70% { box-shadow: 0 0 0 8px rgba(245, 158, 11, 0); }
        100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
    }

    .mq-chat-messages {
        flex: 1 1 auto;
        overflow-y: auto;
        padding: 22px 20px;
        background-color: #f1f6f6;
        background-image: radial-gradient(rgba(15, 41, 46, 0.065) 1px, transparent 1px);
        background-size: 18px 18px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        scroll-behavior: smooth;
    }

    .mq-msg-row {
        display: flex;
        align-items: flex-end;
        gap: 10px;
        max-width: 86%;
        animation: mqBubbleEnter 0.26s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    @keyframes mqBubbleEnter {
        from {
            opacity: 0;
            transform: translateY(8px) scale(0.98);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .mq-msg-row.is-user {
        align-self: flex-start;
    }

    .mq-msg-row.is-bot {
        align-self: flex-end;
        flex-direction: row-reverse;
    }

    .mq-msg-avatar {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        font-weight: 800;
        flex-shrink: 0;
        position: relative;
    }

    .mq-msg-row.is-user .mq-msg-avatar {
        background: linear-gradient(135deg, #17464a, #0f292e);
        color: #ffe58f;
        border: 1.5px solid rgba(212, 175, 55, 0.45);
        overflow: hidden;
        box-shadow: 0 3px 8px rgba(15, 41, 46, 0.14);
    }

    .mq-msg-row.is-user .mq-msg-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .mq-msg-row.is-bot .mq-msg-avatar {
        background: #ffffff;
        padding: 3px;
        border: 1.5px solid #d4af37;
        box-shadow: 0 4px 12px rgba(15, 41, 46, 0.12);
    }

    .mq-msg-row.is-bot .mq-msg-avatar img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 9px;
    }

    /* Animated Golden Breathing Halo around Maraqed Logo while Waiting */
    .mq-msg-avatar.is-thinking::after {
        content: '';
        position: absolute;
        inset: -4px;
        border-radius: 15px;
        border: 2px solid #d4af37;
        opacity: 0;
        animation: mqLogoHalo 1.5s ease-out infinite;
    }

    @keyframes mqLogoHalo {
        0% {
            transform: scale(0.92);
            opacity: 0.85;
        }
        100% {
            transform: scale(1.26);
            opacity: 0;
        }
    }

    .mq-msg-bubble {
        padding: 12px 16px 9px;
        font-size: 13.5px;
        line-height: 1.75;
        word-break: break-word;
        position: relative;
    }

    .mq-msg-row.is-user .mq-msg-bubble {
        background: linear-gradient(135deg, #0e282d 0%, #1a4b50 100%);
        color: #ffffff;
        border-radius: 18px 18px 4px 18px;
        box-shadow: 0 4px 14px rgba(14, 40, 45, 0.16);
    }

    .mq-msg-row.is-bot .mq-msg-bubble {
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #dce7e9;
        border-radius: 18px 18px 18px 4px;
        box-shadow: 0 4px 16px rgba(15, 41, 46, 0.06);
    }

    .mq-bubble-foot {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 5px;
        margin-top: 5px;
        font-size: 10.5px;
        line-height: 1;
        user-select: none;
    }

    .mq-msg-row.is-user .mq-bubble-foot {
        color: rgba(255, 255, 255, 0.72);
    }

    .mq-msg-row.is-bot .mq-bubble-foot {
        color: #94a3b8;
        justify-content: space-between;
    }

    .mq-copy-reply-btn {
        border: none;
        background: transparent;
        color: #94a3b8;
        padding: 2px 5px;
        border-radius: 5px;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .mq-copy-reply-btn:hover {
        background: #f1f5f9;
        color: #0f292e;
    }

    /* Pure Visual WhatsApp / iMessage Wave Typing Indicator (Zero Text) */
    .mq-typing-bubble {
        background: #ffffff;
        border: 1px solid #dce7e9;
        border-radius: 18px 18px 18px 4px;
        padding: 14px 18px;
        box-shadow: 0 4px 16px rgba(15, 41, 46, 0.07);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        position: relative;
        overflow: hidden;
    }

    .mq-typing-bubble::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 2px;
        background: linear-gradient(90deg, transparent, #d4af37, transparent);
        animation: mqShimmerSweep 1.6s linear infinite;
    }

    @keyframes mqShimmerSweep {
        0% { left: -100%; }
        100% { left: 100%; }
    }

    .mq-wave-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #17464a;
        display: inline-block;
        animation: mqWaveBounce 1.25s ease-in-out infinite;
    }

    .mq-wave-dot:nth-child(2) {
        animation-delay: 0.16s;
        background: #236368;
    }

    .mq-wave-dot:nth-child(3) {
        animation-delay: 0.32s;
        background: #c89b3c;
    }

    @keyframes mqWaveBounce {
        0%, 60%, 100% {
            transform: translateY(0) scale(0.92);
            opacity: 0.45;
        }
        30% {
            transform: translateY(-6px) scale(1.14);
            opacity: 1;
        }
    }

    /* Actionable Rich Cards returned with AI Answers */
    .mq-action-cards-grid {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 10px;
    }

    .mq-action-card {
        background: #f8fcfb;
        border: 1px solid #c9e0e1;
        border-right: 4px solid #d4af37;
        border-radius: 12px;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .mq-action-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 41, 46, 0.06);
    }

    .mq-action-card-thumb {
        width: 44px;
        height: 44px;
        border-radius: 9px;
        object-fit: cover;
        border: 1px solid #d4af37;
        flex-shrink: 0;
    }

    .mq-suggestion-chips {
        padding: 10px 16px;
        background: #ffffff;
        border-top: 1px solid #e9f0f1;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .mq-sugg-chip {
        background: #eef6f6;
        color: #0d363a;
        border: 1px solid #c3dcdd;
        border-radius: 999px;
        padding: 5px 12px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .mq-sugg-chip:hover {
        background: #0f292e;
        color: #ffe58f;
        border-color: #0f292e;
        transform: translateY(-1px);
    }

    .mq-chat-input-bar {
        padding: 12px 16px;
        background: #ffffff;
        border-top: 1px solid #e2ecee;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .mq-chat-input-pill {
        border-radius: 999px !important;
        padding: 10px 18px !important;
        font-size: 13.5px !important;
        background: #f4f8f8 !important;
        border: 1.5px solid #dbe6e8 !important;
        transition: all 0.18s ease !important;
    }

    .mq-chat-input-pill:focus {
        background: #ffffff !important;
        border-color: #17464a !important;
        box-shadow: 0 0 0 3px rgba(23, 70, 74, 0.12) !important;
    }

    .mq-chat-send-circle {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0f292e 0%, #1c5257 100%);
        color: #ffe58f;
        border: 1.5px solid #d4af37;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        flex-shrink: 0;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(15, 41, 46, 0.18);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }

    .mq-chat-send-circle:hover:not(:disabled) {
        transform: scale(1.06);
        color: #ffffff;
    }

    .mq-chat-send-circle:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    /* Cards & Badges */
    .mq-studio-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid rgba(15, 41, 46, 0.12);
        box-shadow: 0 8px 24px rgba(15, 41, 46, 0.04);
        padding: 20px;
    }

    .mq-cat-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 7px;
        background: #ecf5f5;
        color: #0d363a !important;
        border: 1px solid #bfdadb;
        font-size: 11px;
        font-weight: 800;
    }
</style>

{{-- 1. Studio Hero Header --}}
<div class="mq-ai-hero mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="mq-ai-icon-box">
                <i class="bx bx-bot"></i>
            </div>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h4 class="mb-0 fw-bold" style="font-size:19.5px;color:#ffffff !important;">
                        المساعد الذكي — تطبيق مراقد
                    </h4>
                    <span class="mq-ai-beta-pill">
                        <i class="bx bx-chip"></i> إصدار تجريبي
                    </span>
                </div>
                <div style="font-size:13px;color:rgba(255,255,255,0.86);line-height:1.65;">
                    مساعد شخصي ذكي يتعلّم لحظياً من المراقد والبلوكات وشجرة العائلة والشخصيات وبنك المعرفة المعتمد، وقدرته على التعلم اللحظي من أي بيانات تضاف في منظومة مراقد فهو مساعد ذكي متخصص لمنظومة مراقد
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <span id="mqAppVisibilityBadge"
                  class="badge rounded-pill px-3 py-2"
                  style="background:{{ $settings->is_enabled ? '#065f46' : 'rgba(255,255,255,0.14)' }};color:#ffffff;font-size:11.5px;">
                {{ $settings->is_enabled ? 'مفعّل لتطبيق الموبايل' : 'بلوحة التحكم فقط ومخفي عن التطبيق حاليا' }}
            </span>
        </div>
    </div>

    {{-- Live Connected Knowledge Sources --}}
    <div class="mq-ai-sources-bar">
        <div class="mq-ai-source-tile">
            <div>
                <div class="mq-ai-source-lbl">المراقد المتصلة حياً</div>
                <div class="mq-ai-source-val">{{ number_format($liveSourceCounts['tombs']) }}</div>
            </div>
            <i class="bx bx-map-pin fs-3 opacity-75" style="color:#ffe58f;"></i>
        </div>
        <div class="mq-ai-source-tile">
            <div>
                <div class="mq-ai-source-lbl">أفراد شجرة العائلة</div>
                <div class="mq-ai-source-val">{{ number_format($liveSourceCounts['tree_members']) }}</div>
            </div>
            <i class="bx bx-git-branch fs-3 opacity-75" style="color:#6ee7b7;"></i>
        </div>
        <div class="mq-ai-source-tile">
            <div>
                <div class="mq-ai-source-lbl">البلوكات الموثّقة</div>
                <div class="mq-ai-source-val">{{ number_format($liveSourceCounts['blocks']) }}</div>
            </div>
            <i class="bx bx-grid-alt fs-3 text-info opacity-75"></i>
        </div>
        <div class="mq-ai-source-tile">
            <div>
                <div class="mq-ai-source-lbl">سير الشخصيات</div>
                <div class="mq-ai-source-val">{{ number_format($liveSourceCounts['personalities']) }}</div>
            </div>
            <i class="bx bx-user-voice fs-3 opacity-75" style="color:#ffe58f;"></i>
        </div>
        <div class="mq-ai-source-tile">
            <div>
                <div class="mq-ai-source-lbl">بنك المعرفة المخصّص</div>
                <div class="mq-ai-source-val" id="mqKpiKnowledgeCount">{{ number_format($liveSourceCounts['knowledge_entries']) }}</div>
            </div>
            <i class="bx bx-brain fs-3 opacity-75" style="color:#a7f3d0;"></i>
        </div>
    </div>
</div>

{{-- 2. Studio Tabs --}}
<div class="mq-ai-tabs" role="tablist">
    <button type="button" class="mq-ai-tab-btn active" data-ai-tab="simulator">
        <i class="bx bx-message-rounded-dots fs-5"></i> محاكي التجربة المباشر
    </button>
    <button type="button" class="mq-ai-tab-btn" data-ai-tab="knowledge">
        <i class="bx bx-brain fs-5"></i> تدريب المساعد وبنك المعرفة ({{ $knowledgeEntries->count() }})
    </button>
    <button type="button" class="mq-ai-tab-btn" data-ai-tab="settings">
        <i class="bx bx-cog fs-5"></i> إعدادات المساعد الذكي والتحكم
    </button>
</div>

{{-- =======================================================================
     TAB 1: LIVE AI SIMULATOR
     ======================================================================= --}}
<div class="mq-ai-pane" id="mqAiPane_simulator">
    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="mq-chat-shell" id="mqChatShell">
                <div class="mq-chat-head">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mq-head-logo-wrap">
                            <img src="{{ $maraqedLogoUrl }}" alt="شعار مراقد">
                            <span class="mq-head-presence-dot"></span>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold" id="mqSimAssistantTitle">{{ $settings->assistant_name }}</h6>
                            <small style="color:rgba(255,255,255,0.82);font-size:11.5px;">
                                متصل الآن بقاعدة بيانات مراقد وشجرة العائلة
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-light py-1 px-3" id="mqResetChatBtn" style="font-size:11.5px;border-radius:999px;">
                        <i class="bx bx-refresh"></i> محادثة جديدة
                    </button>
                </div>

                <div class="mq-chat-messages" id="mqChatMessages">
                    {{-- Personalized Welcome Message with Official Maraqed Logo --}}
                    <div class="mq-msg-row is-bot">
                        <div class="mq-msg-avatar">
                            <img src="{{ $maraqedLogoUrl }}" alt="مراقد">
                        </div>
                        <div class="min-w-0">
                            <div class="mq-msg-bubble">
                                <div>{{ $personalizedWelcome }}</div>
                                <div class="mq-bubble-foot">
                                    <span></span>
                                    <span>{{ now()->format('h:i A') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quick Test Prompts --}}
                <div class="mq-suggestion-chips" id="mqSuggestionChips">
                    @foreach($defaultSuggestions as $sugg)
                        <button type="button" class="mq-sugg-chip" data-ask-prompt="{{ $sugg }}">{{ $sugg }}</button>
                    @endforeach
                </div>

                <form class="mq-chat-input-bar" id="mqChatForm">
                    <input type="text"
                           class="form-control mq-chat-input-pill"
                           id="mqChatInput"
                           placeholder="اكتب رسالتك هنا... (مثال: من أنا؟ أو أين مرقد صادق حاجي يعقوب معرفي؟)"
                           autocomplete="off">
                    <button type="submit"
                            class="mq-chat-send-circle"
                            id="mqChatSendBtn"
                            title="إرسال">
                        <i class="bx bx-send" style="transform: scaleX(-1);"></i>
                    </button>
                </form>
            </div>
        </div>

        {{-- Right Guide & Capabilities Card --}}
        <div class="col-12 col-xl-4">
            <div class="mq-studio-card h-100">
                <h6 class="fw-bold mb-3" style="color:#0f292e;">
                    <i class="bx bx-check-shield text-success fs-5 align-middle"></i>
                    قدرات المساعد المتصلة بقاعدة البيانات الآن:
                </h6>

                <div class="d-flex flex-column gap-2 mb-3" style="font-size:12.5px;">
                    <div class="p-2 rounded-3 bg-light border">
                        <div class="fw-bold text-dark">1. الاستدلال على مواقع المراقد والبلوكات</div>
                        <div class="text-muted mt-1">يجيب برقم البلوك ورقم القبر والصف وتاريخ الوفاة ويعرض بطاقة تفتح الموقع على الخريطة مباشرة.</div>
                    </div>
                    <div class="p-2 rounded-3 bg-light border">
                        <div class="fw-bold text-dark">2. شجرة عائلة آل معرفي وكاشف صلة القرابة</div>
                        <div class="text-muted mt-1">يستخرج سلسلة النسب حتى الجد المؤسس وأبناء أي فرد، ويحسب صلة القرابة والجد المشترك بين أي شخصين.</div>
                    </div>
                    <div class="p-2 rounded-3 bg-light border">
                        <div class="fw-bold text-dark">3. سير الشخصيات وذكريات الوفاة</div>
                        <div class="text-muted mt-1">يلخّص سير شخصيات العائلة الموثّقة ويعرض وفيات اليوم أو أي شهر ميلادي مع صيغة الدعاء المناسبة.</div>
                    </div>
                    <div class="p-2 rounded-3 bg-light border">
                        <div class="fw-bold text-dark">4. التعلّم اللحظي والتحديث التلقائي</div>
                        <div class="text-muted mt-1">قدرته على التعلم اللحظي لأي مدخل في قاعدة البيانات أو أي توجيه يتم في تدريب المساعد وبنك المعرفة.</div>
                    </div>
                </div>

                @if(!$hasGeminiKey)
                    <div class="p-3 rounded-3" style="background:#fef9e7;border:1px solid #f3d179;font-size:12.5px;">
                        <div class="fw-bold" style="color:#78350f;">
                            <i class="bx bx-key"></i> ربط مفتاح المحرك الذكي السحابي:
                        </div>
                        <div class="mt-1 text-dark">
                            المحاكي يعمل الآن بالفعل عبر <strong>المحرك المحلي الذكي</strong>. ولترقيته إلى الفهم الحواري الكامل، افتح تبويب <strong>«إعدادات المساعد الذكي والتحكم»</strong> وأدخل مفتاح التشغيل.
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- =======================================================================
     TAB 2: KNOWLEDGE BASE & CUSTOM TRAINING
     ======================================================================= --}}
<div class="mq-ai-pane d-none" id="mqAiPane_knowledge">
    <div class="row g-3">
        <div class="col-12 col-xl-5">
            <div class="mq-studio-card">
                <h6 class="fw-bold mb-1" style="color:#0f292e;" id="mqKbFormHeading">
                    <i class="bx bx-plus-circle text-success"></i> إضافة معلومة جديدة لذاكرة المساعد
                </h6>
                <small class="text-muted d-block mb-3">
                    أي معلومة أو توجيه تضيفه هنا يتعلمه المساعد فوراً ويعتمد عليه في إجاباته دون الحاجة لإعادة تدريب
                </small>

                <form id="mqKnowledgeForm">
                    <input type="hidden" id="mqKbId" value="0">

                    <div class="mb-3">
                        <label class="form-label fw-bold small">التصنيف:</label>
                        <select class="form-select form-select-sm" id="mqKbCategory">
                            @foreach($categories as $catKey => $catLabel)
                                <option value="{{ $catKey }}">{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">العنوان أو السؤال الشائع:</label>
                        <input type="text" class="form-control form-control-sm" id="mqKbTitle" placeholder="مثال: مواعيد زيارة المقبرة / نبذة عن ديوان العائلة" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">المعلومات المعتمدة التي يجيب بها المساعد:</label>
                        <textarea class="form-control form-control-sm" id="mqKbContent" rows="5" placeholder="اكتب النص المعتمد بدقة ليستخدمه المساعد الذكي عند الإجابة..." required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">كلمات مفتاحية مساعدة (اختياري):</label>
                        <input type="text" class="form-control form-control-sm" id="mqKbKeywords" placeholder="مثال: مواعيد زيارة اوقات الديوان">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sm fw-bold px-4 py-2" id="mqKbSaveBtn" style="background:#0f292e;color:#ffe58f;border-radius:9px;">
                            <i class="bx bx-check-shield"></i> حفظ وتعليم المساعد فوراً
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="mqKbCancelEditBtn">
                            إلغاء التعديل
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <div class="mq-studio-card">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold mb-0" style="color:#0f292e;">
                        بنك المعرفة المعتمد حالياً ({{ $knowledgeEntries->count() }})
                    </h6>
                </div>

                <div id="mqKnowledgeList" class="d-flex flex-column gap-2">
                    @foreach($knowledgeEntries as $kb)
                        <div class="p-3 rounded-3 border bg-light" data-kb-card="{{ $kb->id }}">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                <span class="mq-cat-pill">{{ $kb->categoryLabel() }}</span>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-dark py-0 px-2 mq-kb-edit-btn"
                                            data-id="{{ $kb->id }}"
                                            data-category="{{ $kb->category }}"
                                            data-title="{{ $kb->title }}"
                                            data-content="{{ $kb->content }}"
                                            data-keywords="{{ $kb->keywords }}">
                                        <i class="bx bx-edit"></i> تعديل
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm {{ $kb->is_active ? 'btn-outline-success' : 'btn-outline-secondary' }} py-0 px-2 mq-kb-toggle-btn"
                                            data-id="{{ $kb->id }}">
                                        {{ $kb->is_active ? 'مفعّل ✓' : 'معطّل' }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger py-0 px-2 mq-kb-delete-btn"
                                            data-id="{{ $kb->id }}">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="fw-bold text-dark mt-1" style="font-size:14px;">{{ $kb->title }}</div>
                            <div class="text-secondary mt-1" style="font-size:12.5px;line-height:1.65;">{{ $kb->content }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

{{-- =======================================================================
     TAB 3: AI ENGINE CONFIGURATION & GUARDRAILS
     ======================================================================= --}}
<div class="mq-ai-pane d-none" id="mqAiPane_settings">
    <div class="mq-studio-card">
        <form id="mqSettingsForm">
            <div class="row g-4">
                <div class="col-12 col-lg-6">
                    <h6 class="fw-bold mb-3" style="color:#0f292e;">
                        <i class="bx bx-key text-primary"></i> إعدادات محرك الذكاء الاصطناعي ومفتاح التشغيل
                    </h6>

                    <div class="p-3 rounded-3 mb-3" style="background:#f4f9f9;border:1px solid #cfe3e4;font-size:12.5px;">
                        <div class="fw-bold text-dark mb-1">حماية وأمان مفتاح التشغيل:</div>
                        <div class="text-secondary" style="line-height:1.75;">
                            يُحفظ مفتاح الربط البرمجي (API Key) مشفّراً بالكامل داخل خادم لوحة التحكم فقط، ولا يتم إرساله أو كشفه داخل كود تطبيق الموبايل أو المتصفح نهائياً.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">مفتاح الربط البرمجي للمحرك الذكي (API Key):</label>
                        @if($hasGeminiKey)
                            <div class="d-flex align-items-center justify-content-between p-2 mb-2 rounded-2 bg-success-subtle border border-success-subtle small">
                                <span class="text-success fw-bold">
                                    ✓ يوجد مفتاح محفوظ ومفعّل حالياً: <code dir="ltr">{{ $maskedApiKey }}</code>
                                </span>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="mqClearApiKeyCheck">
                                    <label class="form-check-label text-danger fw-bold" for="mqClearApiKeyCheck">مسح المفتاح</label>
                                </div>
                            </div>
                        @endif
                        <div class="input-group">
                            <input type="password"
                                   class="form-control"
                                   id="mqGeminiKeyInput"
                                   dir="ltr"
                                   placeholder="{{ $hasGeminiKey ? 'اتركه فارغاً للإبقاء على المفتاح المحفوظ، أو الصق مفتاحاً جديداً...' : 'أدخل مفتاح التشغيل السري...' }}"
                                   autocomplete="new-password">
                            <button type="button" class="btn btn-outline-dark fw-bold" id="mqTestGeminiBtn">
                                <i class="bx bx-refresh"></i> اختبار الاتصال بالمحرك
                            </button>
                        </div>
                        <div id="mqGeminiTestResult" class="mt-2 small"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">وضع معالجة واستجابة المحرك الذكي:</label>
                        <select class="form-select" id="mqGeminiModelSelect">
                            <option value="auto" selected>
                                التوجيه الذكي التلقائي — أسرع استجابة وأعلى دقة (موصى به)
                            </option>
                        </select>
                        <small class="text-muted">يختار النظام تلقائياً أسرع إصدار لغوي متاح لضمان الرد خلال أقل من ثانيتين.</small>
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="mqHybridFallbackCheck" {{ $settings->hybrid_local_fallback ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold small text-dark" for="mqHybridFallbackCheck">
                            تفعيل المحرك المحلي الذكي الاحتياطي تلقائياً (يضمن استمرار الإجابة بدون أي انقطاع عند ضغط الطلبات)
                        </label>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <h6 class="fw-bold mb-3" style="color:#0f292e;">
                        <i class="bx bx-cog text-primary"></i> شخصية المساعد وضوابط الظهور في التطبيق
                    </h6>

                    <div class="p-3 rounded-3 mb-3 border" style="background:#fdfcf7;">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="mqIsEnabledForAppCheck" {{ $settings->is_enabled ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold text-dark" for="mqIsEnabledForAppCheck">
                                تفعيل واجهة API المساعد الذكي لتطبيق الموبايل
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            يمكنك إبقاؤه مغلقاً أثناء التجربة داخل لوحة التحكم، وتفعيله عندما نضيف شاشة المساعد في تطبيق Flutter.
                        </small>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-bold small">اسم المساعد الذكي:</label>
                            <input type="text" class="form-control" id="mqAssistantNameInput" value="{{ $settings->assistant_name }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small">الحد اليومي لكل مستخدم:</label>
                            <input type="number" class="form-control" id="mqDailyLimitInput" min="5" max="500" value="{{ $settings->daily_limit_per_user }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">رسالة الترحيب الافتتاحية:</label>
                        <textarea class="form-control" id="mqWelcomeMsgInput" rows="2">{{ $settings->welcome_message }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">توجيهات إضافية لأسلوب المساعد (System Instructions):</label>
                        <textarea class="form-control" id="mqSystemInstInput" rows="3">{{ $settings->system_instructions }}</textarea>
                    </div>
                </div>
            </div>

            <div class="border-top pt-3 mt-2 d-flex justify-content-end">
                <button type="submit" class="btn fw-bold px-4 py-2" id="mqSaveSettingsBtn" style="background:#0f292e;color:#ffe58f;border-radius:10px;">
                    <i class="bx bx-check-shield"></i> حفظ جميع إعدادات المساعد الذكي
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const CSRF_TOKEN = @json(csrf_token());
    const SIMULATE_URL = @json(route('ai.agent.simulate'));
    const TEST_GEMINI_URL = @json(route('ai.agent.test.gemini'));
    const SAVE_SETTINGS_URL = @json(route('ai.agent.settings.save'));
    const SAVE_KB_URL = @json(route('ai.agent.knowledge.store'));
    const CLEAR_LOGS_URL = @json(route('ai.agent.logs.clear'));
    const KB_BASE_URL = @json(url('/ai-agent/knowledge'));

    let chatHistory = [];
    const sessionId = 'sim_' + Date.now();

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatBotMarkdown(text) {
        let safe = esc(text);
        safe = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        safe = safe.replace(/^\s*[\*\-]\s+/gm, '• ');
        safe = safe.replace(/\n---\n/g, '<hr class="my-2">');
        safe = safe.replace(/\n/g, '<br>');
        return safe;
    }

    function toast(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-left', rtl: true };
            window.toastr[type](msg);
        } else {
            alert(msg);
        }
    }

    // Tab switching
    document.querySelectorAll('[data-ai-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-ai-tab');
            document.querySelectorAll('[data-ai-tab]').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            document.querySelectorAll('.mq-ai-pane').forEach(function (p) {
                p.classList.toggle('d-none', p.id !== ('mqAiPane_' + target));
            });
        });
    });

    // ================= 1. Chat Simulator =================
    const MARAQED_LOGO_URL = @json($maraqedLogoUrl);
    const ADMIN_AVATAR_URL = @json($adminAvatarUrl);
    const ADMIN_INITIAL = @json($adminInitial);

    const chatShellEl = document.getElementById('mqChatShell');
    const chatMessagesEl = document.getElementById('mqChatMessages');
    const chatFormEl = document.getElementById('mqChatForm');
    const chatInputEl = document.getElementById('mqChatInput');
    const chatSendBtn = document.getElementById('mqChatSendBtn');
    const suggChipsEl = document.getElementById('mqSuggestionChips');

    function nowTimeStr() {
        try {
            return new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        } catch (e) {
            return '';
        }
    }

    function userAvatarInnerHtml() {
        if (ADMIN_AVATAR_URL) {
            return '<img src="' + esc(ADMIN_AVATAR_URL) + '" alt="user">';
        }
        return '<span>' + esc(ADMIN_INITIAL || 'م') + '</span>';
    }

    function scrollToBotReplyStart(botRowEl) {
        if (!chatMessagesEl || !botRowEl) return;
        requestAnimationFrame(function () {
            const containerRect = chatMessagesEl.getBoundingClientRect();
            const rowRect = botRowEl.getBoundingClientRect();
            const rowTopInScroll = chatMessagesEl.scrollTop + (rowRect.top - containerRect.top);
            const maxScrollTop = Math.max(0, chatMessagesEl.scrollHeight - chatMessagesEl.clientHeight);
            // If the reply is long, stop cleanly at the VERY BEGINNING (top) of the reply so user reads from line 1 without scrolling up
            const targetTop = Math.max(0, Math.min(rowTopInScroll - 14, maxScrollTop));
            chatMessagesEl.scrollTo({ top: targetTop, behavior: 'smooth' });
        });
    }

    function botAvatarInnerHtml() {
        return '<img src="' + esc(MARAQED_LOGO_URL) + '" alt="مراقد">';
    }

    function appendUserBubble(text) {
        const div = document.createElement('div');
        div.className = 'mq-msg-row is-user';
        div.innerHTML =
            '<div class="mq-msg-avatar">' + userAvatarInnerHtml() + '</div>' +
            '<div class="min-w-0">' +
                '<div class="mq-msg-bubble">' +
                    '<div>' + esc(text) + '</div>' +
                    '<div class="mq-bubble-foot">' +
                        '<span dir="ltr">' + esc(nowTimeStr()) + '</span>' +
                        '<i class="bx bx-check-double" style="color:#ffe58f;font-size:14px;"></i>' +
                    '</div>' +
                '</div>' +
            '</div>';
        chatMessagesEl.appendChild(div);
        scrollToBotReplyStart(div);
    }

    function appendTypingBubble() {
        if (chatShellEl) chatShellEl.classList.add('is-busy');
        const div = document.createElement('div');
        div.className = 'mq-msg-row is-bot';
        div.id = 'mqTypingIndicator';
        div.innerHTML =
            '<div class="mq-msg-avatar is-thinking">' + botAvatarInnerHtml() + '</div>' +
            '<div>' +
                '<div class="mq-typing-bubble" aria-label="waiting">' +
                    '<span class="mq-wave-dot"></span>' +
                    '<span class="mq-wave-dot"></span>' +
                    '<span class="mq-wave-dot"></span>' +
                '</div>' +
            '</div>';
        chatMessagesEl.appendChild(div);
        scrollToBotReplyStart(div);
    }

    function renderActionCards(cards) {
        if (!Array.isArray(cards) || cards.length === 0) return '';
        let html = '<div class="mq-action-cards-grid">';
        cards.forEach(function (c) {
            const thumb = c.photo_url
                ? '<img src="' + esc(c.photo_url) + '" class="mq-action-card-thumb" alt="photo" onerror="this.style.display=\'none\';">'
                : '';
            let actionBtns = '';
            if (c.maps_url) {
                actionBtns += '<a href="' + esc(c.maps_url) + '" target="_blank" rel="noopener" class="btn btn-sm fw-bold py-1 px-2" style="background:#0f292e;color:#ffe58f;font-size:11px;border-radius:7px;"><i class="bx bx-map-pin"></i> الموقع على الخريطة</a>';
            }
            if (c.public_url) {
                actionBtns += '<a href="' + esc(c.public_url) + '" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark py-1 px-2 ms-1" style="font-size:11px;border-radius:7px;">فتح السجل</a>';
            }

            html +=
                '<div class="mq-action-card">' +
                    '<div class="d-flex align-items-center gap-2 min-w-0">' +
                        thumb +
                        '<div class="min-w-0">' +
                            '<div class="fw-bold text-dark" style="font-size:12.5px;">' + esc(c.title) + '</div>' +
                            '<div class="text-muted" style="font-size:11px;">' + esc(c.subtitle || '') + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="flex-shrink-0 d-flex align-items-center">' + actionBtns + '</div>' +
                '</div>';
        });
        html += '</div>';
        return html;
    }

    function appendBotBubble(data) {
        if (chatShellEl) chatShellEl.classList.remove('is-busy');
        const typing = document.getElementById('mqTypingIndicator');
        if (typing) typing.remove();

        const noticeHtml = data.engine_notice
            ? '<div class="mt-2 p-2 rounded-2 small" style="background:#fef3c7;color:#78350f;border:1px solid #f59e0b;">ملاحظة المحرك الذكي (تم الرد بالمحرك المحلي الاحتياطي): ' + esc(data.engine_notice) + '</div>'
            : '';

        const rawPlain = String(data.answer || '');
        const div = document.createElement('div');
        div.className = 'mq-msg-row is-bot';
        div.innerHTML =
            '<div class="mq-msg-avatar">' + botAvatarInnerHtml() + '</div>' +
            '<div class="min-w-0">' +
                '<div class="mq-msg-bubble">' +
                    '<div class="mq-reply-content">' + formatBotMarkdown(rawPlain) + '</div>' +
                    renderActionCards(data.cards || []) +
                    noticeHtml +
                    '<div class="mq-bubble-foot">' +
                        '<button type="button" class="mq-copy-reply-btn" title="نسخ الرد"><i class="bx bx-copy"></i></button>' +
                        '<span dir="ltr">' + esc(nowTimeStr()) + '</span>' +
                    '</div>' +
                '</div>' +
            '</div>';

        const copyBtn = div.querySelector('.mq-copy-reply-btn');
        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(rawPlain).then(function () {
                        copyBtn.innerHTML = '<i class="bx bx-check text-success"></i>';
                        setTimeout(function () { copyBtn.innerHTML = '<i class="bx bx-copy"></i>'; }, 1400);
                    });
                }
            });
        }

        chatMessagesEl.appendChild(div);
        scrollToBotReplyStart(div);

        if (Array.isArray(data.suggestions) && data.suggestions.length > 0 && suggChipsEl) {
            suggChipsEl.innerHTML = data.suggestions.map(function (s) {
                return '<button type="button" class="mq-sugg-chip" data-ask-prompt="' + esc(s) + '">' + esc(s) + '</button>';
            }).join('');
        }
    }

    function sendSimulatorQuestion(qText) {
        const q = String(qText || '').trim();
        if (!q) return;

        appendUserBubble(q);
        appendTypingBubble();
        chatInputEl.value = '';
        chatSendBtn.disabled = true;

        fetch(SIMULATE_URL, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                question: q,
                history: chatHistory.slice(-6),
                session_id: sessionId
            }),
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            chatSendBtn.disabled = false;
            if (data && data.status) {
                chatHistory.push({ role: 'user', text: q });
                chatHistory.push({ role: 'assistant', text: data.answer || '' });
                appendBotBubble(data);
            } else {
                appendBotBubble({
                    answer: (data && data.message) ? data.message : 'تعذّرت معالجة السؤال.',
                    engine: 'error',
                    latency_ms: 0
                });
            }
        })
        .catch(function () {
            chatSendBtn.disabled = false;
            appendBotBubble({
                answer: 'تعذّر الاتصال بالخادم، يرجى المحاولة مرة أخرى.',
                engine: 'error',
                latency_ms: 0
            });
        });
    }

    chatFormEl.addEventListener('submit', function (e) {
        e.preventDefault();
        sendSimulatorQuestion(chatInputEl.value);
    });

    suggChipsEl.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-ask-prompt]');
        if (!btn) return;
        sendSimulatorQuestion(btn.getAttribute('data-ask-prompt'));
    });

    const PERSONALIZED_WELCOME = @json($personalizedWelcome);

    document.getElementById('mqResetChatBtn').addEventListener('click', function () {
        chatHistory = [];
        if (chatShellEl) chatShellEl.classList.remove('is-busy');
        chatMessagesEl.innerHTML =
            '<div class="mq-msg-row is-bot">' +
                '<div class="mq-msg-avatar">' + botAvatarInnerHtml() + '</div>' +
                '<div class="min-w-0">' +
                    '<div class="mq-msg-bubble">' +
                        '<div>' + esc(PERSONALIZED_WELCOME) + '</div>' +
                        '<div class="mq-bubble-foot"><span></span><span dir="ltr">' + esc(nowTimeStr()) + '</span></div>' +
                    '</div>' +
                '</div>' +
            '</div>';
    });

    // ================= 2. Gemini Connection Tester & Settings =================
    const testGeminiBtn = document.getElementById('mqTestGeminiBtn');
    const testResultEl = document.getElementById('mqGeminiTestResult');
    const modelSelectEl = document.getElementById('mqGeminiModelSelect');

    testGeminiBtn.addEventListener('click', function () {
        const keyVal = document.getElementById('mqGeminiKeyInput').value.trim();
        testGeminiBtn.disabled = true;
        testResultEl.innerHTML = '<span class="text-secondary">جاري فحص الاتصال بمحرك الذكاء الاصطناعي...</span>';

        fetch(TEST_GEMINI_URL, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ api_key: keyVal }),
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            testGeminiBtn.disabled = false;
            if (data && data.status) {
                testResultEl.innerHTML = '<span class="text-success fw-bold">✓ ' + esc(data.message) + '</span>';
            } else {
                testResultEl.innerHTML = '<span class="text-danger fw-bold">✕ ' + esc((data && data.message) ? data.message : 'فشل الاتصال') + '</span>';
            }
        })
        .catch(function () {
            testGeminiBtn.disabled = false;
            testResultEl.innerHTML = '<span class="text-danger">تعذّر الاتصال بالخادم.</span>';
        });
    });

    document.getElementById('mqSettingsForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const saveBtn = document.getElementById('mqSaveSettingsBtn');
        const clearCheck = document.getElementById('mqClearApiKeyCheck');
        saveBtn.disabled = true;

        fetch(SAVE_SETTINGS_URL, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                is_enabled: document.getElementById('mqIsEnabledForAppCheck').checked ? 1 : 0,
                gemini_api_key: document.getElementById('mqGeminiKeyInput').value.trim(),
                clear_api_key: (clearCheck && clearCheck.checked) ? 1 : 0,
                gemini_model: modelSelectEl.value,
                assistant_name: document.getElementById('mqAssistantNameInput').value.trim(),
                daily_limit_per_user: Number(document.getElementById('mqDailyLimitInput').value || 50),
                welcome_message: document.getElementById('mqWelcomeMsgInput').value.trim(),
                system_instructions: document.getElementById('mqSystemInstInput').value.trim(),
                hybrid_local_fallback: document.getElementById('mqHybridFallbackCheck').checked ? 1 : 0
            }),
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            saveBtn.disabled = false;
            if (data && data.status) {
                toast('success', data.message || 'تم الحفظ بنجاح');
                setTimeout(function () { window.location.reload(); }, 600);
            } else {
                toast('warning', (data && data.message) ? data.message : 'تعذّر حفظ الإعدادات');
            }
        })
        .catch(function () {
            saveBtn.disabled = false;
            toast('error', 'خطأ في الاتصال بالخادم');
        });
    });

    // ================= 3. Knowledge Base CRUD =================
    const kbForm = document.getElementById('mqKnowledgeForm');
    const kbCancelBtn = document.getElementById('mqKbCancelEditBtn');

    kbForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const saveBtn = document.getElementById('mqKbSaveBtn');
        saveBtn.disabled = true;

        fetch(SAVE_KB_URL, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                id: Number(document.getElementById('mqKbId').value || 0),
                category: document.getElementById('mqKbCategory').value,
                title: document.getElementById('mqKbTitle').value.trim(),
                content: document.getElementById('mqKbContent').value.trim(),
                keywords: document.getElementById('mqKbKeywords').value.trim()
            }),
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            saveBtn.disabled = false;
            if (data && data.status) {
                toast('success', data.message);
                setTimeout(function () { window.location.reload(); }, 500);
            } else {
                toast('warning', (data && data.message) ? data.message : 'تعذّر الحفظ');
            }
        })
        .catch(function () {
            saveBtn.disabled = false;
            toast('error', 'تعذّر الاتصال بالخادم');
        });
    });

    document.getElementById('mqKnowledgeList').addEventListener('click', function (e) {
        const editBtn = e.target.closest('.mq-kb-edit-btn');
        if (editBtn) {
            document.getElementById('mqKbId').value = editBtn.getAttribute('data-id');
            document.getElementById('mqKbCategory').value = editBtn.getAttribute('data-category');
            document.getElementById('mqKbTitle').value = editBtn.getAttribute('data-title');
            document.getElementById('mqKbContent').value = editBtn.getAttribute('data-content');
            document.getElementById('mqKbKeywords').value = editBtn.getAttribute('data-keywords') || '';
            document.getElementById('mqKbFormHeading').innerHTML = '<i class="bx bx-edit text-primary"></i> تعديل المعلومة في ذاكرة المساعد';
            kbCancelBtn.classList.remove('d-none');
            kbForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const toggleBtn = e.target.closest('.mq-kb-toggle-btn');
        if (toggleBtn) {
            const id = toggleBtn.getAttribute('data-id');
            fetch(KB_BASE_URL + '/' + id + '/toggle', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.status) {
                    toast('info', data.message);
                    setTimeout(function () { window.location.reload(); }, 400);
                }
            });
            return;
        }

        const delBtn = e.target.closest('.mq-kb-delete-btn');
        if (delBtn) {
            if (!window.confirm('هل تريد حذف هذه المعلومة من بنك المعرفة؟')) return;
            const id = delBtn.getAttribute('data-id');
            fetch(KB_BASE_URL + '/' + id + '/delete', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.status) {
                    toast('info', data.message);
                    const card = document.querySelector('[data-kb-card="' + id + '"]');
                    if (card) card.remove();
                }
            });
        }
    });

    kbCancelBtn.addEventListener('click', function () {
        document.getElementById('mqKbId').value = '0';
        kbForm.reset();
        document.getElementById('mqKbFormHeading').innerHTML = '<i class="bx bx-plus-circle text-success"></i> إضافة معلومة جديدة لذاكرة المساعد';
        kbCancelBtn.classList.add('d-none');
    });

    // ================= 4. Clear Logs =================
    const clearLogsBtn = document.getElementById('mqClearAllLogsBtn');
    if (clearLogsBtn) {
        clearLogsBtn.addEventListener('click', function () {
            if (!window.confirm('هل تريد مسح سجل المحادثات بالكامل؟')) return;
            fetch(CLEAR_LOGS_URL, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.status) {
                    toast('info', data.message);
                    setTimeout(function () { window.location.reload(); }, 400);
                }
            });
        });
    }
});
</script>

@endsection
