@extends('admin.master_admin')
@section('admin')

<!-- Leaflet CSS for Live Cemetery Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />

@php
    $tokenPercent = $usersCount > 0 ? round(($usersWithTokenCount / $usersCount) * 100) : 0;
    $livingPercent = $familyStats['total'] > 0 ? round(($familyStats['living'] / $familyStats['total']) * 100) : 0;
    $linkedTombPercent = $familyStats['deceased'] > 0
        ? min(100, round(($familyStats['linked_tombs'] / $familyStats['deceased']) * 100))
        : 0;
    $peakGen = collect($generationDistribution)->sortByDesc('total')->first();
    $genCount = (int) ($familyStats['generations'] ?? 0);
    $genWordShort = ($genCount >= 3 && $genCount <= 10) ? 'أجيال' : 'جيلاً';
    $genWordVerified = ($genCount >= 3 && $genCount <= 10) ? 'أجيال موثّقة' : 'جيلاً موثّقاً';
@endphp

<style>
/* ===== Maraqed Executive Dashboard Styling ===== */
.mq-hero-strip {
    background: linear-gradient(135deg, #ffffff 0%, #f4faf9 60%, #fdfaf0 100%);
    border: 1px solid rgba(29, 86, 88, 0.14);
    border-top: 3px solid #c89b3c;
    border-radius: 16px;
    padding: 18px 22px;
    box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
}
.mq-hero-emblem {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #0f292e, #1e5a5c);
    color: #f3d27a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    box-shadow: 0 6px 14px rgba(15, 41, 46, 0.22);
    flex-shrink: 0;
}
.mq-quick-btn {
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    padding: 7px 13px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}
.mq-quick-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(15, 41, 46, 0.12);
}
.mq-btn-emerald {
    background: linear-gradient(135deg, #11343a, #1f6163);
    color: #fff !important;
    border: none;
}
.mq-btn-gold {
    background: linear-gradient(135deg, #b88a28, #d4af37);
    color: #102429 !important;
    border: none;
}
.mq-pulse-badge {
    animation: mqPulse 2s infinite;
}
@keyframes mqPulse {
    0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.55); }
    70% { box-shadow: 0 0 0 8px rgba(220, 53, 69, 0); }
    100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
}

/* ===== Top 4 KPI Cards ===== */
.mq-kpi-card {
    border-radius: 16px;
    border: none;
    overflow: hidden;
    position: relative;
    transition: transform 0.22s ease, box-shadow 0.22s ease;
    height: 100%;
}
.mq-kpi-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(15, 41, 46, 0.16);
}
.mq-kpi-card::after {
    content: "";
    position: absolute;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.08);
    left: -30px;
    bottom: -40px;
    pointer-events: none;
}
.mq-kpi-users {
    background: linear-gradient(135deg, #3c2ed6 0%, #5a6cf8 100%);
}
.mq-kpi-tree {
    background: linear-gradient(135deg, #0d2a2f 0%, #1d5b5d 68%, #26706f 100%);
    box-shadow: inset 0 0 0 1px rgba(212, 175, 55, 0.42);
}
.mq-kpi-tombs {
    background: linear-gradient(135deg, #16181d 0%, #3a3f4b 100%);
}
.mq-kpi-blocks {
    background: linear-gradient(135deg, #0c7462 0%, #1eb87e 100%);
}
.mq-kpi-icon {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    background: rgba(255, 255, 255, 0.16);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: #fff;
}
.mq-kpi-tree .mq-kpi-icon {
    background: rgba(212, 175, 55, 0.2);
    color: #f6d87d;
    border: 1px solid rgba(212, 175, 55, 0.35);
}
.mq-kpi-value {
    font-size: 28px;
    font-weight: 800;
    line-height: 1.1;
    color: #fff;
}
.mq-kpi-sub {
    font-size: 12px;
    color: rgba(255, 255, 255, 0.85);
}

/* ===== Interactive Visual Family Tree Studio ===== */
.mq-tree-card {
    border-radius: 18px;
    border: 1px solid rgba(15, 41, 46, 0.12);
    box-shadow: 0 10px 30px rgba(15, 41, 46, 0.07);
    overflow: hidden;
    background: #fff;
}
.mq-tree-card.mq-fullscreen {
    position: fixed !important;
    inset: 0 !important;
    z-index: 9999 !important;
    border-radius: 0 !important;
    margin: 0 !important;
    display: flex;
    flex-direction: column;
    height: 100vh !important;
    width: 100vw !important;
}
.mq-tree-card.mq-fullscreen .mq-tree-stage {
    height: auto !important;
    flex: 1 1 auto !important;
}
.mq-tree-header {
    background: linear-gradient(135deg, #0f292e 0%, #1b4b4e 100%);
    color: #fff;
    padding: 16px 20px;
    border-bottom: 2px solid #c89b3c;
}
.mq-tree-toolbar {
    background: #f8fafb;
    border-bottom: 1px solid #e5ecee;
    padding: 12px 18px;
}
.mq-search-wrap {
    position: relative;
}
.mq-search-results {
    position: absolute;
    top: calc(100% + 5px);
    right: 0;
    left: 0;
    background: #fff;
    border: 1px solid #d7e2e4;
    border-radius: 12px;
    box-shadow: 0 14px 32px rgba(15, 41, 46, 0.16);
    z-index: 60;
    max-height: 310px;
    overflow-y: auto;
    display: none;
}
.mq-search-item {
    padding: 9px 13px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f6;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    transition: background 0.15s ease;
}
.mq-search-item:last-child {
    border-bottom: none;
}
.mq-search-item:hover {
    background: #f0f9f8;
}
.mq-filter-pill {
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    padding: 5px 12px;
    border: 1px solid #d1dde0;
    background: #fff;
    color: #334e54;
    transition: all 0.16s ease;
    cursor: pointer;
}
.mq-filter-pill.active {
    background: #11343a;
    color: #f6d87d;
    border-color: #11343a;
}
.mq-tree-stage {
    position: relative;
    height: 540px;
    width: 100%;
    overflow: hidden;
    user-select: none;
    cursor: grab;
    background:
        radial-gradient(circle at 80% 15%, rgba(212, 175, 55, 0.10) 0%, transparent 45%),
        radial-gradient(circle at 18% 85%, rgba(30, 140, 138, 0.16) 0%, transparent 50%),
        linear-gradient(160deg, #091a1f 0%, #0f2b31 55%, #12363c 100%);
    transition: background 0.25s ease;
}
.mq-tree-stage:active {
    cursor: grabbing;
}
.mq-tree-stage.mq-stage-light {
    background:
        radial-gradient(circle at 80% 15%, rgba(212, 175, 55, 0.08) 0%, transparent 45%),
        linear-gradient(160deg, #f8fbfb 0%, #eef5f5 100%);
}
.mq-stage-grid {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(212, 175, 55, 0.14) 1px, transparent 1px);
    background-size: 28px 28px;
    pointer-events: none;
}
.mq-tree-stage.mq-stage-light .mq-stage-grid {
    background-image: radial-gradient(rgba(15, 41, 46, 0.10) 1px, transparent 1px);
}
.mq-tree-world {
    position: absolute;
    top: 0;
    left: 0;
    width: 0;
    height: 0;
    transform-origin: 0 0;
    z-index: 2;
    will-change: transform;
}
#mqTreeLinksSvg {
    position: absolute;
    top: 0;
    left: 0;
    width: 1px;
    height: 1px;
    overflow: visible;
    pointer-events: none;
    z-index: 1;
}
#mqTreeNodesLayer {
    position: absolute;
    top: 0;
    left: 0;
    z-index: 2;
}
.mq-node-card {
    position: absolute;
    width: 218px;
    height: 82px;
    border-radius: 14px;
    padding: 9px 14px 9px 11px;
    display: flex;
    align-items: center;
    gap: 10px;
    direction: rtl;
    text-align: right;
    cursor: pointer;
    box-sizing: border-box;
    background: #122f35;
    border: 1.4px solid rgba(255, 255, 255, 0.15);
    color: #f4faf9;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.28);
    transition: opacity 0.2s ease, border-color 0.18s ease, box-shadow 0.18s ease, background 0.2s ease;
    font-family: "Cairo", sans-serif;
}
.mq-node-card:hover {
    border-color: rgba(246, 216, 125, 0.72);
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.36);
}
.mq-node-card.mq-is-root {
    background: linear-gradient(135deg, #173b40 0%, #0f292e 100%);
    border: 2px solid #d4af37;
    color: #fff8e1;
    box-shadow: 0 0 18px rgba(212, 175, 55, 0.28), 0 8px 22px rgba(0, 0, 0, 0.34);
}
.mq-node-card.mq-in-path {
    border-color: #d4af37;
}
.mq-node-card.mq-is-selected {
    border: 2px solid #f6d87d;
    box-shadow: 0 0 22px rgba(246, 216, 125, 0.55), 0 8px 24px rgba(0, 0, 0, 0.35);
}
.mq-node-card.mq-dimmed {
    opacity: 0.24;
}
.mq-tree-stage.mq-stage-light .mq-node-card {
    background: #ffffff;
    border-color: #d3e1e3;
    color: #0f292e;
    box-shadow: 0 6px 16px rgba(15, 41, 46, 0.10);
}
.mq-tree-stage.mq-stage-light .mq-node-card.mq-is-root {
    background: linear-gradient(135deg, #0f292e 0%, #1c4c50 100%);
    border-color: #d4af37;
    color: #fff8e1;
}
.mq-node-ribbon {
    position: absolute;
    top: 8px;
    bottom: 8px;
    right: 0;
    width: 5px;
    border-radius: 4px 0 0 4px;
}
.mq-node-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    flex-shrink: 0;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 15px;
    background: rgba(255, 255, 255, 0.08);
    color: #eaf6f5;
    border: 2px solid #22c55e;
}
.mq-node-card.mq-is-deceased .mq-node-avatar {
    border-color: #d4af37;
}
.mq-node-card.mq-is-root .mq-node-avatar {
    background: rgba(212, 175, 55, 0.22);
    color: #ffe599;
    border-color: #f6d87d;
}
.mq-tree-stage.mq-stage-light .mq-node-card:not(.mq-is-root) .mq-node-avatar {
    background: #eef6f6;
    color: #0f292e;
}
.mq-node-avatar img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    display: block;
}
.mq-node-dot {
    position: absolute;
    bottom: -2px;
    left: -2px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    border: 2px solid #122f35;
    background: #22c55e;
}
.mq-node-card.mq-is-deceased .mq-node-dot {
    background: #d4af37;
}
.mq-tree-stage.mq-stage-light .mq-node-card:not(.mq-is-root) .mq-node-dot {
    border-color: #ffffff;
}
.mq-node-info {
    min-width: 0;
    flex: 1 1 auto;
}
.mq-node-name {
    font-size: 12.5px;
    font-weight: 700;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mq-node-meta {
    font-size: 10.5px;
    font-weight: 600;
    color: #9ac0c2;
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mq-node-card.mq-is-root .mq-node-meta {
    color: #f0cf71;
}
.mq-tree-stage.mq-stage-light .mq-node-card:not(.mq-is-root) .mq-node-meta {
    color: #5b7277;
}
.mq-node-star {
    position: absolute;
    top: 5px;
    left: 7px;
    color: #f6d87d;
    font-size: 12px;
    line-height: 1;
}
.mq-node-toggle {
    position: absolute;
    bottom: -12px;
    left: 50%;
    transform: translateX(-50%);
    min-width: 26px;
    height: 23px;
    padding: 0 8px;
    border-radius: 12px;
    border: 2px solid #0b1e23;
    background: #d4af37;
    color: #0d2226;
    font-family: "Cairo", sans-serif;
    font-size: 11px;
    font-weight: 800;
    line-height: 19px;
    text-align: center;
    cursor: pointer;
    direction: ltr;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.28);
    transition: transform 0.15s ease, background 0.15s ease;
    z-index: 4;
}
.mq-node-toggle:hover {
    transform: translateX(-50%) scale(1.1);
}
.mq-node-toggle.mq-expanded {
    background: #1f5a5c;
    color: #ffffff;
    min-width: 24px;
    padding: 0 6px;
}
.mq-tree-stage.mq-stage-light .mq-node-toggle {
    border-color: #ffffff;
}
.mq-tree-hud-bottom {
    position: absolute;
    bottom: 14px;
    right: 16px;
    z-index: 15;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    pointer-events: none;
}
.mq-hud-chip {
    background: rgba(9, 26, 31, 0.78);
    backdrop-filter: blur(6px);
    border: 1px solid rgba(212, 175, 55, 0.28);
    color: #e6f2f1;
    border-radius: 20px;
    padding: 5px 12px;
    font-size: 11.5px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.mq-tree-stage.mq-stage-light .mq-hud-chip {
    background: rgba(255, 255, 255, 0.92);
    color: #163339;
    border-color: rgba(15, 41, 46, 0.15);
}

/* ===== Member Detail Slide Drawer inside Tree Stage ===== */
.mq-detail-drawer {
    position: absolute;
    top: 14px;
    left: 14px;
    bottom: 14px;
    width: 325px;
    max-width: calc(100% - 28px);
    background: rgba(255, 255, 255, 0.97);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(212, 175, 55, 0.45);
    border-radius: 16px;
    box-shadow: 0 18px 42px rgba(0, 0, 0, 0.30);
    z-index: 25;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    transform: translateX(-115%);
    opacity: 0;
    pointer-events: none;
    transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.22s ease;
}
.mq-detail-drawer.open {
    transform: translateX(0);
    opacity: 1;
    pointer-events: auto;
}
.mq-drawer-head {
    background: linear-gradient(135deg, #0f292e, #1f5a5c);
    color: #fff;
    padding: 14px 16px;
    position: relative;
}
.mq-drawer-body {
    padding: 14px 16px;
    overflow-y: auto;
    flex: 1 1 auto;
}
.mq-lineage-pill {
    display: inline-block;
    font-size: 11px;
    padding: 3px 8px;
    border-radius: 8px;
    background: #eef6f5;
    color: #123c42;
    border: 1px solid #d1e5e3;
    cursor: pointer;
    margin: 2px;
    transition: all 0.15s ease;
}
.mq-lineage-pill:hover {
    background: #123c42;
    color: #f6d87d;
}

/* ===== Analytics & Activity Cards ===== */
.mq-panel-card {
    border-radius: 16px;
    border: 1px solid rgba(15, 41, 46, 0.09);
    box-shadow: 0 6px 20px rgba(15, 41, 46, 0.04);
    height: 100%;
    background: #fff;
}
.mq-panel-title {
    font-size: 15.5px;
    font-weight: 700;
    color: #0f292e;
    display: flex;
    align-items: center;
    gap: 8px;
}
.mq-feed-item {
    padding: 10px 0;
    border-bottom: 1px dashed #e6eef0;
}
.mq-feed-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

/* ===== Integrated Kinship Explorer («كاشف صلة القرابة») ===== */
.mq-kinship-panel {
    background: linear-gradient(135deg, #fdfbf4 0%, #f4faf9 100%);
    border-bottom: 1px solid #e2e8e9;
    padding: 14px 18px;
    display: none;
}
.mq-kinship-panel.open {
    display: block;
}
.mq-kin-input-wrap {
    position: relative;
}
.mq-kin-dropdown {
    position: absolute;
    top: calc(100% + 4px);
    right: 0;
    left: 0;
    background: #fff;
    border: 1px solid #d5e2e4;
    border-radius: 11px;
    box-shadow: 0 14px 30px rgba(15, 41, 46, 0.16);
    max-height: 250px;
    overflow-y: auto;
    z-index: 80;
    display: none;
}
.mq-kin-result-box {
    margin-top: 12px;
    background: linear-gradient(135deg, #0f292e 0%, #194549 100%);
    border: 1.5px solid #d4af37;
    border-radius: 14px;
    padding: 14px 16px;
    color: #fff;
    display: none;
}
.mq-kin-result-box.show {
    display: block;
}
.mq-node-kin-tag {
    position: absolute;
    top: -11px;
    right: 12px;
    padding: 1px 8px;
    border-radius: 10px;
    font-size: 10px;
    font-weight: 800;
    line-height: 17px;
    white-space: nowrap;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.25);
    z-index: 5;
}
.mq-node-kin-lca {
    background: linear-gradient(135deg, #f6d87d, #d4af37);
    color: #0e2328;
}
.mq-node-kin-a {
    background: #10b981;
    color: #fff;
}
.mq-node-kin-b {
    background: #0ea5e9;
    color: #fff;
}
.mq-node-card.mq-kin-bridge {
    border: 2px solid #f6d87d;
    box-shadow: 0 0 18px rgba(246, 216, 125, 0.45), 0 8px 22px rgba(0, 0, 0, 0.34);
}
.mq-node-card.mq-kin-lca-card {
    border: 2.5px solid #ffe082;
    box-shadow: 0 0 26px rgba(255, 224, 130, 0.72), 0 8px 24px rgba(0, 0, 0, 0.36);
}
.mq-node-card.mq-kin-pending-a {
    border: 2.2px solid #10b981;
    box-shadow: 0 0 22px rgba(16, 185, 129, 0.55), 0 8px 22px rgba(0, 0, 0, 0.32);
}
.mq-node-card.mq-kin-pending-b {
    border: 2.2px solid #0ea5e9;
    box-shadow: 0 0 22px rgba(14, 165, 233, 0.55), 0 8px 22px rgba(0, 0, 0, 0.32);
}
.mq-node-card.mq-kin-pickable-a:hover {
    border-color: #10b981;
    box-shadow: 0 0 18px rgba(16, 185, 129, 0.48), 0 10px 24px rgba(0, 0, 0, 0.34);
}
.mq-node-card.mq-kin-pickable-b:hover {
    border-color: #38bdf8;
    box-shadow: 0 0 18px rgba(56, 189, 248, 0.52), 0 10px 24px rgba(0, 0, 0, 0.34);
}
.mq-node-card.mq-kin-pickable-a:hover::after,
.mq-node-card.mq-kin-pickable-b:hover::after {
    content: "اضغط لاختياره للمقارنة";
    position: absolute;
    top: -11px;
    left: 10px;
    background: #0ea5e9;
    color: #fff;
    font-size: 9.5px;
    font-weight: 800;
    padding: 1px 7px;
    border-radius: 9px;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.28);
    pointer-events: none;
    z-index: 6;
}
.mq-node-card.mq-kin-pickable-a:hover::after {
    content: "اضغط لاختياره كطرف 1";
    background: #10b981;
}
.mq-tree-pick-banner {
    position: absolute;
    top: 14px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 22;
    background: rgba(12, 35, 40, 0.94);
    backdrop-filter: blur(8px);
    border: 1.5px solid #f6d87d;
    color: #fff;
    border-radius: 30px;
    padding: 7px 16px;
    font-size: 12.5px;
    font-weight: 700;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.38);
    display: none;
    align-items: center;
    gap: 10px;
    max-width: calc(100% - 32px);
}
.mq-tree-pick-banner.show {
    display: inline-flex;
}
.mq-kin-pick-btn.active {
    background: #0f292e !important;
    color: #f6d87d !important;
    border-color: #0f292e !important;
}

/* ===== Live Cemetery Map Card ===== */
.mq-map-card-head {
    background: linear-gradient(135deg, #0f292e 0%, #1c4e50 100%);
    color: #fff;
    padding: 14px 18px;
    border-bottom: 2px solid #c89b3c;
}
#mqCemeteryMap {
    width: 100%;
    height: 410px;
    z-index: 1;
    background: #0e2429;
}
.mq-block-pin {
    background: linear-gradient(135deg, #0f292e, #1d5759);
    color: #ffe599;
    border: 1.8px solid #d4af37;
    border-radius: 16px;
    padding: 2px 8px;
    font-family: "Cairo", sans-serif;
    font-size: 10.5px;
    font-weight: 800;
    white-space: nowrap;
    max-width: 128px;
    overflow: hidden;
    text-overflow: ellipsis;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.42);
    display: inline-flex;
    align-items: center;
    gap: 3px;
    transform: translate(-50%, -50%);
}
.mq-facility-pin {
    background: linear-gradient(135deg, #0c4a6e, #0284c7);
    color: #f0f9ff;
    border: 1.5px solid #bae6fd;
    border-radius: 14px;
    padding: 2px 7px;
    font-family: "Cairo", sans-serif;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
    max-width: 118px;
    overflow: hidden;
    text-overflow: ellipsis;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.36);
    display: inline-flex;
    align-items: center;
    gap: 3px;
    transform: translate(-50%, -50%);
}
.mq-cluster-pin {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: linear-gradient(135deg, #059669, #10b981);
    color: #ffffff;
    border: 2.2px solid #ffffff;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.42);
    font-family: "Cairo", sans-serif;
    font-size: 11.5px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    transform: translate(-50%, -50%);
}
.mq-scope-pill {
    border-radius: 16px;
    font-size: 11.5px;
    font-weight: 700;
    padding: 3px 10px;
    border: 1px solid #cbd9dc;
    background: #ffffff;
    color: #1e3f45;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.mq-scope-pill.active {
    background: #0f292e;
    color: #f6d87d;
    border-color: #0f292e;
}
.leaflet-popup-content-wrapper {
    border-radius: 12px !important;
    font-family: "Cairo", sans-serif !important;
    direction: rtl;
    text-align: right;
}
.mq-missing-gps-list {
    max-height: 350px;
    overflow-y: auto;
}

/* ===== Remembrance Digest Card («ذكرى الوفاء») ===== */
.mq-remembrance-head {
    background: linear-gradient(135deg, #102a30 0%, #1f4f52 70%, #2a5d58 100%);
    color: #fff;
    padding: 14px 18px;
    border-bottom: 2px solid #d4af37;
}
.mq-rem-tab {
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    padding: 5px 11px;
    border: 1px solid #d4e2e4;
    background: #fff;
    color: #2c4a50;
    cursor: pointer;
    transition: all 0.16s ease;
}
.mq-rem-tab.active {
    background: #0f292e;
    color: #f6d87d;
    border-color: #0f292e;
}
.mq-rem-list {
    max-height: 410px;
    overflow-y: auto;
}
.mq-rem-item {
    padding: 11px 13px;
    border-radius: 12px;
    border: 1px solid #e7eff0;
    background: #fbfdfd;
    margin-bottom: 9px;
    transition: border-color 0.18s ease, background 0.18s ease;
}
.mq-rem-item:hover {
    border-color: #d4af37;
    background: #fffdf6;
}
.mq-rem-item.mq-rem-today {
    border-right: 4px solid #d4af37;
    background: linear-gradient(90deg, #ffffff 0%, #fdf9ec 100%);
}
</style>

<!-- 0. Broadcast Remembrance Ticker (Main Dashboard Only, Non-Sticky) -->
@include('admin.include.remembrance_ticker')

<!-- 1. Welcome & Quick Command Strip -->
<div class="mq-hero-strip mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="mq-hero-emblem">
                <i class="bx bx-git-branch"></i>
            </div>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h5 class="mb-0 fw-bold" style="color:#0f292e;">لوحة تحكم تطبيق مراقد</h5>
                    @if($familyStats['pending_requests'] > 0)
                        <a href="{{ route('requests.family.tree') }}" class="badge bg-danger text-white text-decoration-none mq-pulse-badge px-2 py-1">
                            <i class="bx bx-bell me-1"></i> {{ $familyStats['pending_requests'] }} طلب تحديث بانتظار المراجعة
                        </a>
                    @endif
                    @if($inactiveUsersCount > 0)
                        <a href="{{ route('all.users') }}" class="badge bg-warning text-dark text-decoration-none px-2 py-1">
                            <i class="bx bx-user-x me-1"></i> {{ $inactiveUsersCount }} حساب غير مفعّل
                        </a>
                    @endif
                </div>
                <p class="mb-0 text-muted mt-1" style="font-size:13px;">
                    {{ $familySetting->tree_title }} — {{ $familySetting->tree_subtitle }}
                </p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('add.family.member') }}" class="btn mq-quick-btn mq-btn-emerald">
                <i class="bx bx-user-plus fs-6"></i> إضافة فرد للشجرة
            </a>
            <a href="{{ route('add.tomb') }}" class="btn mq-quick-btn btn-dark">
                <i class="bx bx-plus-circle fs-6"></i> إضافة مرقد
            </a>
            <a href="{{ route('send.notification') }}" class="btn mq-quick-btn mq-btn-gold">
                <i class="bx bx-bell-plus fs-6"></i> إرسال إشعار
            </a>
        </div>
    </div>
</div>

<!-- 2. Top 4 KPI Statistics Cards (Includes New Family Tree Members Card) -->
<div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
    <!-- Card 1: Registered Users -->
    <div class="col">
        <a href="{{ route('all.users') }}" class="text-decoration-none d-block h-100">
            <div class="card mq-kpi-card mq-kpi-users mb-0">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="mb-1 text-white-50 fw-semibold" style="font-size:13px;">عدد المستخدمين</p>
                            <div class="mq-kpi-value">{{ number_format($usersCount) }}</div>
                        </div>
                        <div class="mq-kpi-icon">
                            <i class="bx bx-user"></i>
                        </div>
                    </div>
                    <div class="progress my-3 bg-white bg-opacity-25" style="height:5px; border-radius:10px;">
                        <div class="progress-bar bg-white" role="progressbar" style="width: {{ max(8, $tokenPercent) }}%"></div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mq-kpi-sub">
                        <span>مفعّلو الإشعارات: <strong>{{ number_format($usersWithTokenCount) }}</strong></span>
                        <span>{{ $tokenPercent }}%</span>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Card 2: NEW Family Tree Members Count -->
    <div class="col">
        <a href="{{ route('all.family.tree') }}" class="text-decoration-none d-block h-100">
            <div class="card mq-kpi-card mq-kpi-tree mb-0">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="mb-1 fw-semibold" style="font-size:13px; color:#f3d27a;">عدد أفراد شجرة العائلة</p>
                            <div class="mq-kpi-value">{{ number_format($familyStats['total']) }}</div>
                        </div>
                        <div class="mq-kpi-icon">
                            <i class="bx bx-git-branch"></i>
                        </div>
                    </div>
                    <div class="progress my-3 bg-white bg-opacity-25" style="height:5px; border-radius:10px;">
                        <div class="progress-bar" role="progressbar" style="width: {{ max(8, $livingPercent) }}%; background: linear-gradient(90deg, #d4af37, #ffe58f);"></div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mq-kpi-sub">
                        <span>أحياء: <strong>{{ number_format($familyStats['living']) }}</strong> • متوفون: <strong>{{ number_format($familyStats['deceased']) }}</strong></span>
                        <span style="color:#f6d87d;">{{ $familyStats['generations'] }} {{ $genWordShort }}</span>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Card 3: Tombs -->
    <div class="col">
        <a href="{{ route('all.tomb') }}" class="text-decoration-none d-block h-100">
            <div class="card mq-kpi-card mq-kpi-tombs mb-0">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="mb-1 text-white-50 fw-semibold" style="font-size:13px;">عدد المراقد</p>
                            <div class="mq-kpi-value">{{ number_format($tombsCount) }}</div>
                        </div>
                        <div class="mq-kpi-icon">
                            <i class="bx bx-map-pin"></i>
                        </div>
                    </div>
                    <div class="progress my-3 bg-white bg-opacity-25" style="height:5px; border-radius:10px;">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: {{ max(10, $linkedTombPercent) }}%"></div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mq-kpi-sub">
                        <span>مرتبطة بالشجرة: <strong>{{ number_format($familyStats['linked_tombs']) }}</strong></span>
                        <span>عرض الكل <i class="bx bx-left-arrow-alt"></i></span>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Card 4: Blocks & Figures -->
    <div class="col">
        <a href="{{ route('all.block') }}" class="text-decoration-none d-block h-100">
            <div class="card mq-kpi-card mq-kpi-blocks mb-0">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="mb-1 text-white-50 fw-semibold" style="font-size:13px;">عدد البلوكات</p>
                            <div class="mq-kpi-value">{{ number_format($blocksCount) }}</div>
                        </div>
                        <div class="mq-kpi-icon">
                            <i class="bx bx-grid-alt"></i>
                        </div>
                    </div>
                    <div class="progress my-3 bg-white bg-opacity-25" style="height:5px; border-radius:10px;">
                        <div class="progress-bar bg-white" role="progressbar" style="width: 100%"></div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mq-kpi-sub">
                        <span>الشخصيات الموثّقة: <strong>{{ number_format($newsCount) }}</strong></span>
                        <span>عرض الكل <i class="bx bx-left-arrow-alt"></i></span>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- 2A. Live Mobile App Online Users & Current Screen Radar -->
@php
    $initPresence = $livePresence ?? [
        'online_count' => 0,
        'idle_count' => 0,
        'connected_devices_count' => 0,
        'active_users' => [],
        'recent_users' => [],
        'server_clock' => '',
        'server_iso' => '',
    ];
@endphp
<style>
    .mq-live-presence-card {
        border-radius: 17px;
        border: 1px solid #d9e6e8;
        background: #ffffff;
        box-shadow: 0 8px 24px rgba(15, 41, 46, 0.06);
        overflow: hidden;
    }
    .mq-live-presence-head {
        background: linear-gradient(135deg, #0d262b 0%, #17454a 60%, #1f585d 100%);
        border-bottom: 2.5px solid #d4af37;
        padding: 13px 18px;
        color: #ffffff;
    }
    .mq-live-presence-head h6 {
        color: #ffffff !important;
        margin: 0;
        font-size: 15.5px;
        font-weight: 800;
    }
    .mq-live-radar-dot {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        display: inline-block;
        background: #10b981;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.75);
        animation: mqLiveRadarPulse 1.8s infinite;
        flex-shrink: 0;
    }
    .mq-live-radar-dot.is-idle {
        background: #f59e0b;
        box-shadow: none;
        animation: none;
    }
    .mq-live-radar-dot.is-calm {
        background: #94a3b8;
        box-shadow: none;
        animation: none;
    }
    @keyframes mqLiveRadarPulse {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.75); }
        70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    .mq-live-stat-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        background: rgba(255, 255, 255, 0.11);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: #ffffff;
        white-space: nowrap;
    }
    .mq-live-stat-pill.is-online-pill {
        background: rgba(16, 185, 129, 0.18);
        border-color: rgba(52, 211, 153, 0.45);
        color: #a7f3d0;
    }
    .mq-live-stat-pill.is-idle-pill {
        background: rgba(245, 158, 11, 0.18);
        border-color: rgba(251, 191, 36, 0.42);
        color: #fde68a;
    }
    .mq-live-user-tile {
        border: 1px solid #e2ecee;
        border-radius: 14px;
        padding: 11px 13px;
        background: linear-gradient(180deg, #ffffff 0%, #fafdfd 100%);
        transition: all 0.16s ease;
        height: 100%;
        display: flex;
        align-items: flex-start;
        gap: 11px;
    }
    .mq-live-user-tile:hover {
        border-color: #9dc2c6;
        box-shadow: 0 5px 14px rgba(15, 41, 46, 0.06);
        transform: translateY(-1px);
    }
    .mq-live-user-tile.is-online {
        border-right: 3.5px solid #10b981;
    }
    .mq-live-user-tile.is-idle {
        border-right: 3.5px solid #f59e0b;
    }
    .mq-live-avatar-wrap {
        position: relative;
        width: 46px;
        height: 46px;
        flex-shrink: 0;
    }
    .mq-live-avatar-img {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        object-fit: cover;
        border: 1.5px solid #d4af37;
        display: block;
    }
    .mq-live-avatar-fallback {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: #0f292e;
        color: #ffe58f;
        font-weight: 800;
        font-size: 17px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid rgba(212, 175, 55, 0.55);
    }
    .mq-live-avatar-status {
        position: absolute;
        bottom: -3px;
        left: -3px;
        width: 13px;
        height: 13px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        background: #10b981;
    }
    .mq-live-avatar-status.is-idle {
        background: #f59e0b;
    }
    .mq-live-avatar-status.is-offline {
        background: #94a3b8;
    }
    .mq-live-screen-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 8px;
        background: #eef6f6;
        border: 1px solid #cbe0e2;
        color: #0f292e;
        font-size: 11.5px;
        font-weight: 700;
        max-width: 100%;
        transition: background-color 0.35s ease, border-color 0.35s ease;
    }
    .mq-live-screen-badge.is-screen-updated {
        background: #fef9c3;
        border-color: #eab308;
    }
    .mq-live-device-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2.5px 8px;
        border-radius: 7px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
    }
</style>

<div class="mq-live-presence-card mb-4" id="mqLivePresenceCard">
    <div class="mq-live-presence-head d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                  style="width:38px;height:38px;background:rgba(212,175,55,0.18);color:#ffe58f;border:1px solid rgba(212,175,55,0.48);font-size:19px;">
                <i class="bx bx-broadcast"></i>
            </span>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h6>المتواجدون الآن في التطبيق</h6>
                    <span id="mqLiveHeaderDot"
                          class="mq-live-radar-dot {{ ($initPresence['online_count'] ?? 0) > 0 ? '' : ((($initPresence['idle_count'] ?? 0) > 0) ? 'is-idle' : 'is-calm') }}"></span>
                </div>
                <small style="color:rgba(255,255,255,0.82);font-size:11.5px;">
                    متابعة لحظية للمتصلين ونوع الجهاز والشاشة المتصفحة حالياً وتوقيت النشاط
                </small>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="mq-live-stat-pill is-online-pill" title="المستخدمون الذين يتصفحون التطبيق في هذه اللحظة">
                <span class="d-inline-block rounded-circle" style="width:8px;height:8px;background:#34d399;"></span>
                متصل الآن: <strong id="mqLiveOnlineCount">{{ $initPresence['online_count'] ?? 0 }}</strong>
            </span>

            <span class="mq-live-stat-pill is-idle-pill" title="نشطون خلال آخر 5 دقائق أو التطبيق في الخلفية مؤقتاً">
                <span class="d-inline-block rounded-circle" style="width:8px;height:8px;background:#fbbf24;"></span>
                نشط مؤخراً: <strong id="mqLiveIdleCount">{{ $initPresence['idle_count'] ?? 0 }}</strong>
            </span>

            <span class="mq-live-stat-pill d-none d-md-inline-flex" title="إجمالي الأجهزة المسجلة بجلسة نشطة">
                <i class="bx bx-mobile-alt"></i>
                أجهزة متصلة: <strong id="mqLiveDevicesCount">{{ $initPresence['connected_devices_count'] ?? 0 }}</strong>
            </span>

            <span class="mq-live-stat-pill" style="font-size:11px;color:rgba(255,255,255,0.88);" title="توقيت آخر تحديث لحظي">
                <i class="bx bx-time-five"></i>
                <span id="mqLiveSyncClock">تحديث: {{ $initPresence['server_clock'] ?? 'الآن' }}</span>
            </span>

            <button type="button"
                    class="btn btn-sm btn-outline-light px-2 py-1"
                    id="mqLivePresenceRefreshBtn"
                    style="border-radius:8px;font-size:12px;"
                    title="تحديث فوري الآن">
                <i class="bx bx-refresh fs-6 align-middle" id="mqLivePresenceRefreshIcon"></i>
            </button>

            <a href="{{ route('all.users', ['filter' => 'online']) }}"
               class="btn btn-sm fw-bold px-3 py-1"
               style="background:#d4af37;color:#091c20;border-radius:9px;font-size:12px;">
                <i class="bx bx-group"></i> إدارة المتصلين
            </a>
        </div>
    </div>

    <div class="p-3" id="mqLivePresenceBody">
        <div class="row g-2 d-none" id="mqLiveActiveGrid"></div>

        <div class="d-none" id="mqLiveEmptyWrap">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 rounded-3"
                 style="background:#f8fbfb;border:1px dashed #cbdce0;">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                          style="width:32px;height:32px;background:#eef6f6;color:#0f292e;">
                        <i class="bx bx-wifi"></i>
                    </span>
                    <div>
                        <div class="fw-bold text-dark" style="font-size:13px;">لا يوجد مستخدمون يتصفحون التطبيق في هذه اللحظة</div>
                        <small class="text-muted" style="font-size:11.5px;">بمجرد فتح أي مستخدم للتطبيق سيظهر هنا فوراً مع نوع جهازه والشاشة التي يتصفحها وتوقيت دخوله</small>
                    </div>
                </div>
                <a href="{{ route('all.users') }}" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;font-size:11.5px;">عرض كل المستخدمين</a>
            </div>

            <div class="d-none" id="mqLiveRecentSection">
                <div class="small fw-bold text-secondary mt-3 mb-2">
                    <i class="bx bx-history align-middle"></i> آخر المستخدمين تواجداً في التطبيق:
                </div>
                <div class="row g-2" id="mqLiveRecentGrid"></div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const LIVE_URL = @json(route('admin.live.presence'));
    const initialSnapshot = @json($initPresence);

    const bodyEl = document.getElementById('mqLivePresenceBody');
    const activeGridEl = document.getElementById('mqLiveActiveGrid');
    const emptyWrapEl = document.getElementById('mqLiveEmptyWrap');
    const recentSectionEl = document.getElementById('mqLiveRecentSection');
    const recentGridEl = document.getElementById('mqLiveRecentGrid');

    const onlineCountEl = document.getElementById('mqLiveOnlineCount');
    const idleCountEl = document.getElementById('mqLiveIdleCount');
    const devicesCountEl = document.getElementById('mqLiveDevicesCount');
    const syncClockEl = document.getElementById('mqLiveSyncClock');
    const headerDotEl = document.getElementById('mqLiveHeaderDot');
    const refreshBtn = document.getElementById('mqLivePresenceRefreshBtn');
    const refreshIcon = document.getElementById('mqLivePresenceRefreshIcon');

    if (!bodyEl || !activeGridEl || !emptyWrapEl) return;

    let isPolling = false;

    function escHtml(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function setTextIfChanged(el, val) {
        if (!el) return false;
        const next = String(val == null ? '' : val);
        if (el.textContent !== next) {
            el.textContent = next;
            return true;
        }
        return false;
    }

    function formatLocalClockWestern(isoStr, withSeconds, fallbackText) {
        if (!isoStr) return fallbackText || '';
        const dt = new Date(isoStr);
        if (isNaN(dt.getTime())) return fallbackText || '';
        let h = dt.getHours();
        const ampm = h >= 12 ? 'م' : 'ص';
        h = h % 12;
        if (h === 0) h = 12;
        const hh = h < 10 ? ('0' + h) : String(h);
        const mm = dt.getMinutes() < 10 ? ('0' + dt.getMinutes()) : String(dt.getMinutes());
        const ss = dt.getSeconds() < 10 ? ('0' + dt.getSeconds()) : String(dt.getSeconds());
        return withSeconds ? (hh + ':' + mm + ':' + ss + ' ' + ampm) : (hh + ':' + mm + ' ' + ampm);
    }

    function buildStatusBadgeHtml(isOnline, isIdle, label) {
        if (isOnline) {
            return '<span class="badge rounded-pill" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:10.5px;">متصل الآن</span>';
        }
        if (isIdle) {
            return '<span class="badge rounded-pill" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;font-size:10.5px;">' + escHtml(label || 'نشط قبل قليل') + '</span>';
        }
        return '<span class="badge rounded-pill bg-light text-secondary border" style="font-size:10.5px;">آخر ظهور</span>';
    }

    function buildAvatarInnerHtml(photoUrl, name, initialChar) {
        if (photoUrl) {
            return '<img src="' + escHtml(photoUrl) + '" alt="' + escHtml(name) + '" class="mq-live-avatar-img" decoding="async">';
        }
        return '<div class="mq-live-avatar-fallback">' + escHtml(initialChar) + '</div>';
    }

    function createUserTileElement(u, isRecentFallback) {
        const wrapper = document.createElement('div');
        wrapper.className = 'col-12 col-md-6 col-xl-4';
        wrapper.setAttribute('data-live-uid', String(u.user_id));

        wrapper.innerHTML =
            '<div class="mq-live-user-tile" data-slot="tile">' +
                '<div class="mq-live-avatar-wrap">' +
                    '<div data-slot="avatar"></div>' +
                    '<span class="mq-live-avatar-status" data-slot="dot"></span>' +
                '</div>' +
                '<div class="min-w-0 flex-grow-1">' +
                    '<div class="d-flex align-items-center justify-content-between gap-1 mb-1">' +
                        '<div class="fw-bold text-dark text-truncate" style="font-size:13.5px;" data-slot="name-wrap">' +
                            '<span data-slot="name"></span>' +
                            '<span data-slot="role"></span>' +
                        '</div>' +
                        '<div data-slot="status"></div>' +
                    '</div>' +
                    '<div class="mb-1">' +
                        '<span class="mq-live-screen-badge text-truncate" data-slot="screen-pill">' +
                            '<i class="bx bx-window-open text-success"></i> ' +
                            '<span class="text-muted fw-normal" data-slot="screen-prefix"></span> ' +
                            '<strong data-slot="screen-title"></strong>' +
                        '</span>' +
                    '</div>' +
                    '<div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mt-1">' +
                        '<span class="mq-live-device-badge text-truncate" style="max-width:175px;" data-slot="device-pill">' +
                            '<i data-slot="device-icon"></i> <span data-slot="device-name"></span>' +
                        '</span>' +
                        '<span class="small text-muted fw-bold" style="font-size:11px;" data-slot="clock-wrap">' +
                            '<i class="bx bx-time-five align-middle"></i> ' +
                            '<span data-slot="clock-text"></span>' +
                        '</span>' +
                    '</div>' +
                '</div>' +
            '</div>';

        patchUserTileElement(wrapper, u, isRecentFallback, true);
        return wrapper;
    }

    /**
     * Surgically updates ONLY changed text/classes inside an existing tile without ever
     * touching or re-creating the `<img>` element when `photo_url` is unchanged (0% flash).
     */
    function patchUserTileElement(colEl, u, isRecentFallback, isInitialMount) {
        const isOnline = !isRecentFallback && u.presence_state === 'online';
        const isIdle = !isRecentFallback && u.presence_state === 'idle';
        const tileCls = 'mq-live-user-tile' + (isOnline ? ' is-online' : (isIdle ? ' is-idle' : ''));
        const dotCls = 'mq-live-avatar-status' + (isOnline ? '' : (isIdle ? ' is-idle' : ' is-offline'));

        const tileEl = colEl.querySelector('[data-slot="tile"]');
        if (tileEl && tileEl.className !== tileCls) {
            tileEl.className = tileCls;
        }

        const dotEl = colEl.querySelector('[data-slot="dot"]');
        if (dotEl && dotEl.className !== dotCls) {
            dotEl.className = dotCls;
        }

        // Preserve existing `<img>` node untouched unless photo_url actually changed!
        const photoUrl = String(u.photo_url || '');
        const initialChar = (u.name || 'م').trim().charAt(0) || 'م';
        const avatarKey = photoUrl ? ('img:' + photoUrl) : ('char:' + initialChar);
        if (colEl.getAttribute('data-avatar-key') !== avatarKey) {
            const avatarSlot = colEl.querySelector('[data-slot="avatar"]');
            if (avatarSlot) {
                avatarSlot.innerHTML = buildAvatarInnerHtml(photoUrl, u.name || '', initialChar);
            }
            colEl.setAttribute('data-avatar-key', avatarKey);
        }

        const nameWrap = colEl.querySelector('[data-slot="name-wrap"]');
        if (nameWrap && nameWrap.getAttribute('title') !== String(u.name || '')) {
            nameWrap.setAttribute('title', String(u.name || ''));
        }
        setTextIfChanged(colEl.querySelector('[data-slot="name"]'), u.name || '');

        const roleKey = u.role === 'admin' ? 'admin' : 'user';
        if (colEl.getAttribute('data-role-key') !== roleKey) {
            const roleSlot = colEl.querySelector('[data-slot="role"]');
            if (roleSlot) {
                roleSlot.innerHTML = roleKey === 'admin'
                    ? ' <span class="badge" style="background:#0f292e;color:#ffe58f;font-size:9.5px;">مدير</span>'
                    : '';
            }
            colEl.setAttribute('data-role-key', roleKey);
        }

        const statusKey = (isOnline ? 'online' : (isIdle ? 'idle:' + (u.presence_label || '') : 'recent'));
        if (colEl.getAttribute('data-status-key') !== statusKey) {
            const statusSlot = colEl.querySelector('[data-slot="status"]');
            if (statusSlot) {
                statusSlot.innerHTML = buildStatusBadgeHtml(isOnline, isIdle, u.presence_label);
            }
            colEl.setAttribute('data-status-key', statusKey);
        }

        const screenPrefix = isOnline ? 'يتصفح الآن:' : 'آخر شاشة:';
        const screenTitle = u.current_screen || 'الرئيسية';
        setTextIfChanged(colEl.querySelector('[data-slot="screen-prefix"]'), screenPrefix);
        const screenChanged = setTextIfChanged(colEl.querySelector('[data-slot="screen-title"]'), screenTitle);

        const screenPill = colEl.querySelector('[data-slot="screen-pill"]');
        if (screenPill) {
            const fullScreenTip = screenPrefix + ' ' + screenTitle;
            if (screenPill.getAttribute('title') !== fullScreenTip) {
                screenPill.setAttribute('title', fullScreenTip);
            }
            if (screenChanged && !isInitialMount) {
                screenPill.classList.add('is-screen-updated');
                setTimeout(function () {
                    screenPill.classList.remove('is-screen-updated');
                }, 900);
            }
        }

        const platIconCls = 'bx ' + ((u.device_platform === 'ios')
            ? 'bxl-apple'
            : ((u.device_platform === 'android') ? 'bxl-android' : 'bx-mobile-alt'));
        const devIconEl = colEl.querySelector('[data-slot="device-icon"]');
        if (devIconEl && devIconEl.className !== platIconCls) {
            devIconEl.className = platIconCls;
        }
        setTextIfChanged(colEl.querySelector('[data-slot="device-name"]'), u.device_name || '');
        const devPill = colEl.querySelector('[data-slot="device-pill"]');
        if (devPill && devPill.getAttribute('title') !== String(u.device_name || '')) {
            devPill.setAttribute('title', String(u.device_name || ''));
        }

        const localClock = formatLocalClockWestern(u.last_seen_iso, isOnline, u.clock_time);
        const clockLine = (localClock ? ('الساعة ' + localClock) : '') + (u.ago_human ? (' • ' + u.ago_human) : '');
        setTextIfChanged(colEl.querySelector('[data-slot="clock-text"]'), clockLine);
        const clockWrap = colEl.querySelector('[data-slot="clock-wrap"]');
        if (clockWrap && clockWrap.getAttribute('title') !== String(u.last_seen_full || '')) {
            clockWrap.setAttribute('title', String(u.last_seen_full || ''));
        }
    }

    function reconcileUserGrid(gridEl, usersList, isRecentFallback) {
        if (!gridEl) return;
        const existingByUid = new Map();
        Array.from(gridEl.querySelectorAll('[data-live-uid]')).forEach(function (el) {
            existingByUid.set(el.getAttribute('data-live-uid'), el);
        });

        const activeUids = new Set();
        usersList.forEach(function (u, idx) {
            const uidStr = String(u.user_id);
            activeUids.add(uidStr);

            let colEl = existingByUid.get(uidStr);
            if (colEl) {
                patchUserTileElement(colEl, u, isRecentFallback, false);
            } else {
                colEl = createUserTileElement(u, isRecentFallback);
            }

            const currentAtIdx = gridEl.children[idx] || null;
            if (currentAtIdx !== colEl) {
                gridEl.insertBefore(colEl, currentAtIdx);
            }
        });

        existingByUid.forEach(function (el, uidStr) {
            if (!activeUids.has(uidStr)) {
                el.remove();
            }
        });
    }

    function renderSnapshot(snap) {
        if (!snap) return;
        const onlineCount = Number(snap.online_count || 0);
        const idleCount = Number(snap.idle_count || 0);
        const devCount = Number(snap.connected_devices_count || 0);

        setTextIfChanged(onlineCountEl, onlineCount);
        setTextIfChanged(idleCountEl, idleCount);
        setTextIfChanged(devicesCountEl, devCount);

        if (headerDotEl) {
            const nextDotCls = 'mq-live-radar-dot' + (onlineCount > 0 ? '' : (idleCount > 0 ? ' is-idle' : ' is-calm'));
            if (headerDotEl.className !== nextDotCls) {
                headerDotEl.className = nextDotCls;
            }
        }

        if (syncClockEl) {
            const clk = formatLocalClockWestern(snap.server_iso, true, snap.server_clock);
            setTextIfChanged(syncClockEl, 'تحديث: ' + (clk || 'الآن'));
        }

        const activeList = Array.isArray(snap.active_users) ? snap.active_users : [];
        const recentList = Array.isArray(snap.recent_users) ? snap.recent_users : [];

        if (activeList.length > 0) {
            emptyWrapEl.classList.add('d-none');
            activeGridEl.classList.remove('d-none');
            reconcileUserGrid(activeGridEl, activeList, false);
            return;
        }

        activeGridEl.classList.add('d-none');
        emptyWrapEl.classList.remove('d-none');

        if (recentSectionEl && recentGridEl) {
            if (recentList.length > 0) {
                recentSectionEl.classList.remove('d-none');
                reconcileUserGrid(recentGridEl, recentList, true);
            } else {
                recentSectionEl.classList.add('d-none');
                reconcileUserGrid(recentGridEl, [], true);
            }
        }
    }

    function pollLivePresence(manual) {
        if (isPolling) return;
        if (!manual && document.hidden) return;

        isPolling = true;
        if (manual && refreshIcon) {
            refreshIcon.classList.add('bx-spin');
        }

        fetch(LIVE_URL, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
            if (data && data.status && data.presence) {
                renderSnapshot(data.presence);
            }
        })
        .catch(function () {})
        .finally(function () {
            isPolling = false;
            if (refreshIcon) {
                refreshIcon.classList.remove('bx-spin');
            }
        });
    }

    renderSnapshot(initialSnapshot);

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            pollLivePresence(true);
        });
    }

    setInterval(function () {
        pollLivePresence(false);
    }, 15000);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            pollLivePresence(false);
        }
    });
})();
</script>

<!-- 2B. Proactive 48-Hour Upcoming Anniversary Smart Alert -->
@if(!empty($upcoming48hAlerts))
<div class="card border-0 mb-4 overflow-hidden"
     style="border-radius:16px;background:linear-gradient(135deg,#fffdf5 0%,#f4faf9 100%);border:1.5px solid rgba(200,155,60,0.48) !important;box-shadow:0 8px 24px rgba(15,41,46,0.07);">
    <div class="px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2"
         style="background:linear-gradient(135deg,#12353b 0%,#1f585b 100%);border-bottom:2px solid #d4af37;color:#fff;">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                  style="width:38px;height:38px;background:rgba(212,175,55,0.22);color:#ffe58f;border:1px solid rgba(212,175,55,0.5);">
                <i class="bx bxs-bell-ring fs-5"></i>
            </span>
            <div>
                <div class="fw-bold" style="font-size:15px;color:#ffe58f;">
                    تنبيه استباقي — ذكرى وفاة قادمة خلال 48 ساعة ({{ count($upcoming48hAlerts) }})
                </div>
                <div style="font-size:12.5px;color:rgba(255,255,255,0.88);">
                    توجد ذكرى وفاة خلال الـ 48 ساعة القادمة — هل تودّ جدولة إشعار الدعاء للإرسال تلقائياً في الوقت المحدد الذي تحدده؟
                </div>
            </div>
        </div>
        <a href="{{ route('scheduled.notifications') }}"
           class="btn btn-sm btn-outline-light"
           style="border-radius:9px;font-size:12px;">
            <i class="bx bx-timer"></i> الإشعارات المجدولة
        </a>
    </div>

    <div class="card-body p-3">
        <div class="row g-3">
            @foreach($upcoming48hAlerts as $upItem)
                <div class="col-12 col-lg-6">
                    <div class="p-3 rounded-3 bg-white border d-flex flex-wrap align-items-center justify-content-between gap-3 h-100"
                         style="border-color:#e2ecee !important;box-shadow:0 3px 10px rgba(15,41,46,0.03);">
                        <div class="d-flex align-items-center gap-3 min-w-0" style="flex:1 1 220px;">
                            @if(!empty($upItem['photo_url']))
                                <img src="{{ $upItem['photo_url'] }}"
                                     alt="{{ $upItem['name'] }}"
                                     style="width:52px;height:52px;border-radius:12px;object-fit:cover;border:2px solid #d4af37;flex-shrink:0;"
                                     onerror="this.style.display='none';">
                            @else
                                <div class="d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:52px;height:52px;border-radius:12px;background:#0f292e;color:#f6e08d;font-size:20px;font-weight:800;">
                                    {{ mb_substr($upItem['name'], 0, 1) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                    <span class="badge" style="background:#fef3c7;color:#92400e;border:1px solid #fcd34d;font-size:11px;">
                                        <i class="bx bx-time-five"></i>
                                        {{ $upItem['days_until'] === 1 ? 'غداً (خلال 24 ساعة)' : 'بعد يومين (خلال 48 ساعة)' }}
                                        • {{ $upItem['day_month_arabic'] ?? $upItem['formatted_date'] }}
                                    </span>
                                    @if(!empty($upItem['is_scheduled']))
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:11px;">
                                            <i class="bx bx-check-circle"></i> مجدول للإرسال
                                        </span>
                                    @endif
                                </div>
                                <div class="fw-bold text-dark" style="font-size:14px;word-break:break-word;">
                                    {{ $upItem['name'] }}
                                </div>
                                <div class="text-muted" style="font-size:11.5px;">
                                    تاريخ الوفاة: {{ $upItem['formatted_date'] }} • {{ $upItem['years_label'] }}
                                    @if($upItem['block'] !== '')
                                        • بلوك {{ $upItem['block'] }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <a href="{{ $upItem['schedule_url'] }}"
                               class="btn btn-sm fw-bold px-3 py-2"
                               style="background:linear-gradient(135deg,#b88a28,#d4af37);color:#091b1e;border-radius:9px;font-size:12px;">
                                <i class="bx bx-calendar-plus"></i>
                                {{ !empty($upItem['is_scheduled']) ? 'جدولة موعد آخر' : 'جدولة إشعار الدعاء' }}
                            </a>
                            <a href="{{ $upItem['prayer_url'] }}"
                               class="btn btn-sm btn-outline-dark py-2 px-2"
                               style="border-radius:9px;font-size:11.5px;"
                               title="إرسال فوري الآن">
                                إرسال الآن
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<!-- 3. SHOWPIECE: Interactive Visual Family Tree Explorer -->
<div class="mq-tree-card mb-4" id="mqFamilyTreeCard">
    <div class="mq-tree-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                  style="width:36px;height:36px;background:rgba(212,175,55,0.18);color:#f6d87d;border:1px solid rgba(212,175,55,0.4);">
                <i class="bx bx-sitemap fs-5"></i>
            </span>
            <div>
                <h5 class="mb-0 fw-bold text-white" style="font-size:16.5px;">
                    المستكشف البصري التفاعلي — {{ $familySetting->tree_title }}
                </h5>
                <small style="color:rgba(255,255,255,0.78); font-size:12px;">
                    اضغط على أي فرد لعرض بطاقته وخط نسبه، أو على علامة <span style="color:#f6d87d;font-weight:700;">(+العدد)</span> لتوسيع فرعه مباشرةً
                </small>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" id="mqToggleKinshipBtn" class="btn btn-sm mq-btn-gold fw-bold" style="border-radius:9px;">
                <i class="bx bx-git-compare me-1"></i> كاشف صلة القرابة
            </button>
            <span class="badge rounded-pill px-3 py-2" style="background:rgba(212,175,55,0.18);color:#ffe599;border:1px solid rgba(212,175,55,0.35);font-size:12px;">
                معروض: <strong id="mqVisibleNodesCount">0</strong> / {{ number_format($familyStats['total']) }} فرد
            </span>
            <a href="{{ route('all.family.tree') }}" class="btn btn-sm btn-outline-light" style="border-radius:9px;">
                <i class="bx bx-list-ul me-1"></i> الإدارة الكاملة للشجرة
            </a>
        </div>
    </div>

    <!-- Interactive Controls Bar -->
    <div class="mq-tree-toolbar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-4">
                <div class="mq-search-wrap">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="bx bx-search"></i>
                        </span>
                        <input type="text"
                               id="mqTreeSearchInput"
                               class="form-control border-start-0"
                               autocomplete="off"
                               placeholder="ابحث بأي اسم من الـ {{ $familyStats['total'] }} فرداً لفتح فرعه ونسبه...">
                        <button type="button" class="btn btn-outline-secondary d-none" id="mqTreeSearchClear" title="مسح البحث">
                            <i class="bx bx-x"></i>
                        </button>
                    </div>
                    <div class="mq-search-results" id="mqTreeSearchResults"></div>
                </div>
            </div>

            <div class="col-12 col-lg-4 d-flex flex-wrap align-items-center gap-1">
                <button type="button" class="mq-filter-pill active" data-filter="all">الكل ({{ $familyStats['total'] }})</button>
                <button type="button" class="mq-filter-pill" data-filter="living">الأحياء ({{ $familyStats['living'] }})</button>
                <button type="button" class="mq-filter-pill" data-filter="deceased">المتوفون ({{ $familyStats['deceased'] }})</button>
                <button type="button" class="mq-filter-pill" data-filter="tomb">بمرقد ({{ $familyStats['linked_tombs'] }})</button>
            </div>

            <div class="col-12 col-lg-4 d-flex flex-wrap align-items-center justify-content-lg-end gap-1">
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-dark" id="mqBtnPreset3" title="عرض الفروع الرئيسية (3 أجيال)">
                        الفروع الرئيسية
                    </button>
                    <button type="button" class="btn btn-outline-dark" id="mqBtnPreset4" title="توسيع 4 أجيال">
                        4 أجيال
                    </button>
                </div>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-secondary" id="mqBtnZoomIn" title="تكبير">
                        <i class="bx bx-zoom-in"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="mqBtnZoomOut" title="تصغير">
                        <i class="bx bx-zoom-out"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="mqBtnFit" title="احتواء الشجرة في الشاشة">
                        <i class="bx bx-target-lock"></i>
                    </button>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="mqBtnTheme" title="تبديل خلفية اللوحة (ملكي داكن / فاتح)">
                    <i class="bx bx-sun"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-success" id="mqBtnExportPng" title="تحميل العرض الحالي كصورة PNG عالية الدقة">
                    <i class="bx bx-download"></i>
                </button>
                <button type="button" class="btn btn-sm btn-dark" id="mqBtnFullscreen" title="عرض بملء الشاشة">
                    <i class="bx bx-fullscreen"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Integrated Kinship Explorer Panel («كاشف صلة القرابة») -->
    <div class="mq-kinship-panel" id="mqKinshipPanel">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="fw-bold" style="font-size:13.5px;color:#0f292e;">
                <i class="bx bx-git-compare text-warning fs-5 align-middle"></i>
                كاشف صلة القرابة والجد المشترك (اختر أي فردين من الـ {{ number_format($familyStats['total']) }} فرداً لإضاءة خط التقائهما على الشجرة)
            </div>
            <button type="button" id="mqCloseKinshipBtn" class="btn btn-sm btn-link text-muted p-0 text-decoration-none">
                <i class="bx bx-x fs-5"></i> إغلاق
            </button>
        </div>

        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="mq-kin-input-wrap">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text text-white fw-bold" style="background:#10b981;border-color:#10b981;">الطرف 1</span>
                        <input type="text" id="mqKinInputA" class="form-control" autocomplete="off" placeholder="ابحث بالاسم أو اضغط من الشجرة...">
                        <button type="button" id="mqKinPickTreeA" class="btn btn-outline-secondary mq-kin-pick-btn" title="اختيار الطرف الأول بالضغط مباشرةً من الشجرة">
                            <i class="bx bx-pointer"></i>
                        </button>
                    </div>
                    <div class="mq-kin-dropdown" id="mqKinDropA"></div>
                </div>
            </div>
            <div class="col-12 col-md-auto text-center">
                <button type="button" id="mqKinSwapBtn" class="btn btn-sm btn-outline-dark rounded-circle" title="تبديل الطرفين" style="width:32px;height:32px;padding:0;">
                    <i class="bx bx-transfer"></i>
                </button>
            </div>
            <div class="col-12 col-md-5">
                <div class="mq-kin-input-wrap">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text text-white fw-bold" style="background:#0ea5e9;border-color:#0ea5e9;">الطرف 2</span>
                        <input type="text" id="mqKinInputB" class="form-control" autocomplete="off" placeholder="ابحث بالاسم أو اضغط مباشرةً على فرد في الشجرة...">
                        <button type="button" id="mqKinPickTreeB" class="btn btn-outline-secondary mq-kin-pick-btn" title="اختيار الطرف الثاني بالضغط مباشرةً من الشجرة">
                            <i class="bx bx-pointer"></i>
                        </button>
                    </div>
                    <div class="mq-kin-dropdown" id="mqKinDropB"></div>
                </div>
            </div>
            <div class="col-12 col-md-auto">
                <button type="button" id="mqKinClearBtn" class="btn btn-sm btn-outline-danger w-100">
                    <i class="bx bx-reset"></i> مسح
                </button>
            </div>
        </div>

        <!-- Kinship Analysis Output Banner -->
        <div class="mq-kin-result-box" id="mqKinResultBox">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span id="mqKinBadgeTitle" class="badge px-3 py-2 fw-bold" style="background:#f6d87d;color:#0f292e;font-size:13px;border-radius:20px;"></span>
                    <button type="button" id="mqKinLcaChip" class="btn btn-sm py-1 px-2" style="background:rgba(246,216,125,0.18);color:#ffe599;border:1px solid rgba(246,216,125,0.45);border-radius:20px;font-size:12px;"></button>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div id="mqKinMetrics" class="small" style="color:rgba(255,255,255,0.82);"></div>
                    <button type="button" id="mqKinRepickBBtn" class="btn btn-xs py-1 px-2 fw-bold" style="background:#0ea5e9;color:#fff;border:none;border-radius:16px;font-size:11.5px;">
                        <i class="bx bx-pointer"></i> قارنه مع فرد آخر من الشجرة
                    </button>
                </div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-12 col-md-6">
                    <div class="p-2 rounded-3 small" style="background:rgba(16,185,129,0.16);border:1px solid rgba(16,185,129,0.38);" id="mqKinRelAB"></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="p-2 rounded-3 small" style="background:rgba(14,165,233,0.16);border:1px solid rgba(14,165,233,0.38);" id="mqKinRelBA"></div>
                </div>
            </div>
            <div id="mqKinExplanation" class="small" style="color:#d6eceb;"></div>
        </div>
    </div>

    <!-- Interactive SVG Canvas + Slide-In Member Profile Drawer -->
    <div class="mq-tree-stage" id="mqTreeStage">
        <div class="mq-stage-grid"></div>

        <!-- Floating Direct Tree-Pick Guidance Banner -->
        <div class="mq-tree-pick-banner" id="mqTreePickBanner" dir="rtl">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                  style="width:24px;height:24px;background:rgba(246,216,125,0.22);color:#f6d87d;">
                <i class="bx bx-pointer"></i>
            </span>
            <span id="mqTreePickBannerText" class="text-truncate"></span>
            <button type="button" id="mqTreePickCancelBtn" class="btn btn-xs btn-outline-light py-0 px-2 rounded-pill flex-shrink-0" style="font-size:11px;">
                إلغاء
            </button>
        </div>

        @if($familyStats['total'] === 0)
            <div class="d-flex flex-column align-items-center justify-content-center h-100 text-center text-white position-relative" style="z-index:5;">
                <i class="bx bx-git-branch fs-1 mb-2" style="color:#f6d87d;"></i>
                <h6 class="text-white fw-bold">لم يتم إضافة أفراد في شجرة العائلة بعد</h6>
                <a href="{{ route('add.family.member') }}" class="btn mq-btn-gold btn-sm mt-2">
                    <i class="bx bx-plus"></i> أضف أول فرد الآن
                </a>
            </div>
        @else
            <div class="mq-tree-world" id="mqTreeWorld">
                <svg id="mqTreeLinksSvg" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <filter id="mqGoldGlow" x="-30%" y="-30%" width="160%" height="160%">
                            <feDropShadow dx="0" dy="0" stdDeviation="3" flood-color="#f6d87d" flood-opacity="0.72" />
                        </filter>
                    </defs>
                    <g id="mqTreeLinksLayer"></g>
                </svg>
                <div id="mqTreeNodesLayer"></div>
            </div>

            <!-- Floating Member Details Drawer -->
            <div class="mq-detail-drawer" id="mqDetailDrawer">
                <div class="mq-drawer-head">
                    <button type="button"
                            id="mqDrawerClose"
                            class="btn btn-sm btn-link text-white position-absolute top-0 start-0 m-2 p-1"
                            title="إغلاق">
                        <i class="bx bx-x fs-4"></i>
                    </button>
                    <div class="d-flex align-items-center gap-3 pe-1">
                        <div id="mqDrawerAvatar"
                             class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                             style="width:52px;height:52px;background:rgba(212,175,55,0.22);color:#ffe599;border:2px solid #d4af37;font-size:18px;overflow:hidden;">
                        </div>
                        <div class="min-w-0">
                            <span id="mqDrawerGenBadge" class="badge rounded-pill mb-1" style="background:rgba(212,175,55,0.22);color:#ffe599;font-size:10.5px;"></span>
                            <h6 id="mqDrawerName" class="mb-0 text-white fw-bold" style="font-size:14.5px;line-height:1.35;"></h6>
                        </div>
                    </div>
                </div>
                <div class="mq-drawer-body">
                    <div id="mqDrawerBadges" class="d-flex flex-wrap gap-1 mb-3"></div>

                    <div class="row g-2 text-center mb-3">
                        <div class="col-6">
                            <div class="p-2 rounded-3" style="background:#f3f8f8;border:1px solid #e1eded;">
                                <div class="text-muted" style="font-size:11px;">الأبناء المباشرون</div>
                                <div id="mqDrawerDirectKids" class="fw-bold fs-5" style="color:#0f292e;">0</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded-3" style="background:#fdf9ee;border:1px solid #f0e1b5;">
                                <div class="text-muted" style="font-size:11px;">إجمالي الفرع</div>
                                <div id="mqDrawerSubtree" class="fw-bold fs-5" style="color:#9e7319;">0</div>
                            </div>
                        </div>
                    </div>

                    <div id="mqDrawerDatesBox" class="mb-3 small text-secondary"></div>

                    <div id="mqDrawerTombBox" class="mb-3"></div>

                    <div class="mb-3">
                        <div class="fw-bold mb-1" style="font-size:12px;color:#0f292e;">
                            <i class="bx bx-git-commit text-warning"></i> سلسلة النسب حتى الجد المؤسس:
                        </div>
                        <div id="mqDrawerLineage" class="d-flex flex-wrap"></div>
                    </div>

                    <div class="d-grid gap-2 mt-auto pt-2 border-top">
                        <div class="d-flex gap-2">
                            <a id="mqDrawerEditBtn" href="#" class="btn btn-sm btn-primary flex-fill">
                                <i class="bx bx-edit-alt"></i> تعديل البيانات
                            </a>
                            <a id="mqDrawerAddChildBtn" href="#" class="btn btn-sm btn-success flex-fill">
                                <i class="bx bx-user-plus"></i> إضافة ابن
                            </a>
                        </div>
                        <button type="button" id="mqDrawerKinshipBtn" class="btn btn-sm mq-btn-gold fw-bold">
                            <i class="bx bx-git-compare"></i> قارن قرابته مع فرد آخر
                        </button>
                        <button type="button" id="mqDrawerToggleBranchBtn" class="btn btn-sm btn-outline-dark">
                            <i class="bx bx-expand"></i> توسيع / طي هذا الفرع
                        </button>
                    </div>
                </div>
            </div>

            <!-- Legend & Helper Chips -->
            <div class="mq-tree-hud-bottom">
                <span class="mq-hud-chip">
                    <span class="d-inline-block rounded-circle" style="width:9px;height:9px;background:#22c55e;"></span> حي
                </span>
                <span class="mq-hud-chip">
                    <span class="d-inline-block rounded-circle" style="width:9px;height:9px;background:#d4af37;"></span> متوفى (رحمه الله)
                </span>
                <span class="mq-hud-chip d-none d-md-inline-flex">
                    <i class="bx bx-move text-warning"></i> اسحب للتحريك • Ctrl + العجلة للتكبير
                </span>
            </div>
        @endif
    </div>
</div>

<!-- 4. Heritage & Spatial Row: Live Cemetery Map + Remembrance Digest («ذكرى الوفاء») -->
<div class="row g-3 mb-4">
    <!-- Live Interactive Cemetery Map & Missing GPS Audit -->
    <div class="col-12 col-xl-7">
        <div class="card mq-panel-card overflow-hidden mb-0">
            <div class="mq-map-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                          style="width:36px;height:36px;background:rgba(212,175,55,0.18);color:#f6d87d;border:1px solid rgba(212,175,55,0.4);">
                        <i class="bx bx-map-pin fs-5"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold text-white" style="font-size:15.5px;">الخريطة التفاعلية للمقبرة والبلوكات</h6>
                        <small style="color:rgba(255,255,255,0.78);font-size:11.5px;">
                            عرض مباشر للمراقد والبلوكات مع تدقيق الإحداثيات الناقصة والخاطئة
                        </small>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="badge rounded-pill px-2 py-1" style="background:rgba(34,197,94,0.22);color:#bbf7d0;border:1px solid rgba(34,197,94,0.4);font-size:11.5px;">
                        موثّق: <strong>{{ number_format($mapStats['mapped_tombs']) }}</strong> / {{ number_format($mapStats['total_tombs']) }} ({{ $mapStats['gps_percent'] }}%)
                    </span>
                    @if($mapStats['suspect_gps_tombs'] > 0)
                        <button type="button" id="mqJumpSuspectGpsBtn" class="btn btn-xs py-1 px-2 rounded-pill border-0 fw-bold"
                                style="background:#ef4444;color:#ffffff;font-size:11.5px;"
                                title="مراقد لها إحداثيات لا تطابق موقعها المسجّل">
                            <i class="bx bx-error"></i> تحتاج تصحيح: {{ number_format($mapStats['suspect_gps_tombs']) }}
                        </button>
                    @endif
                    @if($mapStats['missing_gps_tombs'] > 0)
                        <button type="button" id="mqJumpMissingGpsBtn" class="btn btn-xs py-1 px-2 rounded-pill border-0 fw-bold"
                                style="background:#f59e0b;color:#111827;font-size:11.5px;">
                            <i class="bx bx-location-plus"></i> ناقصة: {{ number_format($mapStats['missing_gps_tombs']) }}
                        </button>
                    @endif
                </div>
            </div>

            <!-- Map Toolbar -->
            <div class="px-3 py-2 bg-light border-bottom d-flex flex-column gap-2">
                <!-- Row 1: Mode Tabs + Geographic Scope Pills -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-dark active" id="mqMapTabLive">
                            <i class="bx bx-map-alt"></i> الخريطة الحية
                        </button>
                        <button type="button" class="btn btn-outline-dark" id="mqMapTabMissing">
                            <i class="bx bx-location-plus"></i> بدون إحداثيات ({{ number_format($mapStats['missing_gps_tombs']) }})
                        </button>
                    </div>

                    <div id="mqMapScopeGroup" class="d-flex flex-wrap align-items-center gap-1">
                        <button type="button" class="mq-scope-pill active" data-map-scope="kuwait">
                            مقبرة الكويت ({{ number_format($mapStats['kuwait_tombs']) }})
                        </button>
                        @if($mapStats['abroad_tombs'] > 0)
                            <button type="button" class="mq-scope-pill" data-map-scope="abroad">
                                خارج الكويت ({{ number_format($mapStats['abroad_tombs']) }})
                            </button>
                        @endif
                        <button type="button" class="mq-scope-pill" data-map-scope="all">
                            الكل ({{ number_format($mapStats['mapped_tombs']) }})
                        </button>
                    </div>
                </div>

                <!-- Row 2: Block Filter + Map Style + Reset Zoom -->
                <div id="mqMapControlsGroup" class="d-flex align-items-center gap-1">
                    <select id="mqMapBlockFilter" class="form-select form-select-sm flex-grow-1" style="min-width:0;font-size:12px;">
                        <option value="all">كل البلوكات والمرافق ({{ $mapStats['mapped_blocks'] }} بلوك • {{ $mapStats['mapped_facilities'] }} مرافق)</option>
                        <optgroup label="بلوكات المقبرة ({{ $mapStats['mapped_blocks'] }})">
                            @foreach($mapBlocks as $mb)
                                @if(!$mb['is_facility'])
                                    <option value="{{ $mb['block_number'] }}">
                                        {{ $mb['short_label'] }} — {{ $mb['mapped_tombs_count'] }} موثّق من {{ $mb['tombs_count'] }}
                                    </option>
                                @endif
                            @endforeach
                        </optgroup>
                        @if(!empty($extraTombBlocks))
                            <optgroup label="بلوكات إضافية من جدول المراقد">
                                @foreach($extraTombBlocks as $eb)
                                    <option value="{{ $eb['block_number'] }}">
                                        {{ $eb['label'] }} — {{ $eb['mapped_tombs_count'] }} موثّق من {{ $eb['tombs_count'] }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($mapStats['mapped_facilities'] > 0)
                            <optgroup label="مرافق المقبرة ({{ $mapStats['mapped_facilities'] }})">
                                @foreach($mapBlocks as $mb)
                                    @if($mb['is_facility'])
                                        <option value="facility:{{ $mb['id'] }}">
                                            {{ $mb['name'] }}
                                        </option>
                                    @endif
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0" id="mqMapLayerToggle" title="تبديل القمر الصناعي / الشوارع">
                        <i class="bx bx-layer"></i> <span>قمر صناعي</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark flex-shrink-0" id="mqMapFitBtn" title="إعادة ضبط التكبير على النطاق الحالي">
                        <i class="bx bx-target-lock"></i>
                    </button>
                </div>
            </div>

            <!-- Pane A: Live Leaflet Map -->
            <div id="mqMapLivePane">
                <div id="mqCemeteryMap"></div>
                <div class="px-3 py-2 bg-white border-top d-flex flex-wrap align-items-center justify-content-between gap-2 small text-muted">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#10b981;border:2px solid #065f46;"></span>
                            مرقد ظاهر (<strong id="mqMapShownTombsCount">{{ number_format($mapStats['kuwait_tombs']) }}</strong>)
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="d-inline-block rounded-pill" style="width:15px;height:10px;background:#0f292e;border:1.5px solid #d4af37;"></span>
                            بلوك ({{ number_format($mapStats['mapped_blocks']) }})
                        </span>
                        @if($mapStats['mapped_facilities'] > 0)
                            <span class="d-inline-flex align-items-center gap-1">
                                <span class="d-inline-block rounded-pill" style="width:15px;height:10px;background:#0284c7;border:1.5px solid #bae6fd;"></span>
                                مرافق ({{ number_format($mapStats['mapped_facilities']) }})
                            </span>
                        @endif
                        @if($mapStats['suspect_gps_tombs'] > 0)
                            <span class="d-inline-flex align-items-center gap-1 text-danger">
                                <span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#f59e0b;border:2px solid #b91c1c;"></span>
                                تحتاج مراجعة ({{ number_format($mapStats['suspect_gps_tombs']) }})
                            </span>
                        @endif
                    </div>
                    <a href="{{ route('all.tomb') }}" class="text-decoration-none fw-semibold">إدارة كل المراقد <i class="bx bx-left-arrow-alt"></i></a>
                </div>
            </div>

            <!-- Pane B: Missing & Suspect GPS Audit -->
            <div id="mqMapMissingPane" class="p-3 d-none">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <button type="button" class="mq-scope-pill active" data-audit-filter="missing">
                            بدون إحداثيات ({{ number_format($mapStats['missing_gps_tombs']) }})
                        </button>
                        @if($mapStats['suspect_gps_tombs'] > 0)
                            <button type="button" class="mq-scope-pill" data-audit-filter="suspect" style="border-color:#fca5a5;color:#b91c1c;">
                                <i class="bx bx-error"></i> إحداثيات تحتاج تصحيح ({{ number_format($mapStats['suspect_gps_tombs']) }})
                            </button>
                        @endif
                    </div>
                    <small class="text-muted" style="font-size:11.5px;">
                        فارغة: {{ number_format($mapStats['empty_gps_tombs']) }} • صفرية (0,0): {{ number_format($mapStats['zero_gps_tombs']) }}
                    </small>
                </div>

                <div class="input-group input-group-sm mb-3">
                    <span class="input-group-text bg-white"><i class="bx bx-search"></i></span>
                    <input type="text" id="mqMissingGpsSearch" class="form-control" placeholder="ابحث بالاسم أو رقم البلوك أو المكان...">
                </div>

                @if(empty($missingGpsTombs) && empty($suspectGpsTombs))
                    <div class="text-center py-5">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                             style="width:52px;height:52px;background:#e8f8ef;color:#198754;font-size:26px;">
                            <i class="bx bx-check-shield"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">ممتاز! جميع المراقد موثّقة بإحداثيات سليمة</h6>
                        <small class="text-muted">لا يوجد أي مرقد ينقصه خط الطول أو خط العرض.</small>
                    </div>
                @else
                    <div class="mq-missing-gps-list" id="mqMissingGpsList">
                        @foreach($suspectGpsTombs as $st)
                            <div class="mq-feed-item d-flex align-items-center justify-content-between gap-2 mq-missing-gps-row d-none"
                                 data-audit-type="suspect"
                                 data-search="{{ mb_strtolower($st['name'] . ' بلوك ' . $st['block'] . ' ' . $st['tomb_no'] . ' ' . $st['place']) }}">
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate" style="font-size:13.5px;color:#991b1b;">
                                        <i class="bx bx-error-circle text-danger"></i> {{ $st['name'] }}
                                    </div>
                                    <div class="text-muted" style="font-size:12px;">
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 me-1">{{ $st['suspect_reason'] }}</span>
                                        @if($st['block'] !== '')
                                            <span class="badge bg-light text-dark border me-1">بلوك {{ $st['block'] }}</span>
                                        @endif
                                        @if($st['place'] !== '')
                                            <span class="me-1">{{ $st['place'] }}</span>
                                        @endif
                                        <span dir="ltr" class="text-secondary">({{ $st['lat'] }}, {{ $st['lng'] }})</span>
                                    </div>
                                </div>
                                <a href="{{ $st['edit_url'] }}" class="btn btn-sm btn-danger fw-bold flex-shrink-0" style="font-size:12px;border-radius:8px;">
                                    <i class="bx bx-edit"></i> تصحيح
                                </a>
                            </div>
                        @endforeach

                        @foreach($missingGpsTombs as $mt)
                            <div class="mq-feed-item d-flex align-items-center justify-content-between gap-2 mq-missing-gps-row"
                                 data-audit-type="missing"
                                 data-search="{{ mb_strtolower($mt['name'] . ' بلوك ' . $mt['block'] . ' ' . $mt['tomb_no'] . ' ' . $mt['place']) }}">
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate" style="font-size:13.5px;color:#0f292e;">
                                        {{ $mt['name'] }}
                                    </div>
                                    <div class="text-muted" style="font-size:12px;">
                                        @if($mt['block'] !== '')
                                            <span class="badge bg-light text-dark border me-1">بلوك {{ $mt['block'] }}</span>
                                        @endif
                                        @if($mt['tomb_no'] !== '')
                                            <span class="me-1">قبر {{ $mt['tomb_no'] }}</span>
                                        @endif
                                        @if($mt['place'] !== '')
                                            <span class="me-1">• {{ $mt['place'] }}</span>
                                        @endif
                                        @if($mt['death_date'] !== '')
                                            <span class="me-1">• الوفاة: {{ $mt['death_date'] }}</span>
                                        @endif
                                        <span class="badge bg-warning bg-opacity-15 text-dark" style="font-size:10.5px;">{{ $mt['reason'] }}</span>
                                    </div>
                                </div>
                                <a href="{{ $mt['edit_url'] }}" class="btn btn-sm btn-warning fw-bold flex-shrink-0" style="font-size:12px;border-radius:8px;">
                                    <i class="bx bx-map-pin"></i> تكميل الإحداثيات
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Remembrance Digest Card («ذكرى الوفاء — رحلوا في مثل هذا اليوم / الأسبوع») -->
    <div class="col-12 col-xl-5">
        <div class="card mq-panel-card overflow-hidden mb-0 d-flex flex-column">
            <div class="mq-remembrance-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                          style="width:36px;height:36px;background:rgba(212,175,55,0.2);color:#f6d87d;border:1px solid rgba(212,175,55,0.45);">
                        <i class="bx bx-book-heart fs-5"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold text-white" style="font-size:15.5px;">ذكرى الوفاء</h6>
                        <small style="color:rgba(255,255,255,0.8);font-size:11.5px;">
                            رحلوا في مثل هذا اليوم والأسبوع — نسألكم لهم الدعاء
                        </small>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <a href="{{ route('remembrance.calendar') }}"
                       class="badge rounded-pill text-decoration-none px-2 py-1"
                       style="background:linear-gradient(135deg,#dfc05a,#c4982a);color:#091a1e;font-size:11.5px;font-weight:800;">
                        <i class="bx bx-calendar-heart"></i> الرزنامة السنوية
                    </a>
                    <span class="badge rounded-pill px-2 py-1" style="background:rgba(212,175,55,0.2);color:#ffe599;border:1px solid rgba(212,175,55,0.38);font-size:11.5px;">
                        <i class="bx bx-calendar"></i> {{ $remembranceDigest['today_label'] }}
                    </span>
                </div>
            </div>

            <!-- Tabs: Today / This Week / This Month -->
            <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap align-items-center gap-2">
                <button type="button"
                        class="mq-rem-tab {{ $remembranceDigest['default_tab'] === 'today' ? 'active' : '' }}"
                        data-rem-tab="today">
                    اليوم ({{ count($remembranceDigest['today']) }})
                </button>
                <button type="button"
                        class="mq-rem-tab {{ $remembranceDigest['default_tab'] === 'week' ? 'active' : '' }}"
                        data-rem-tab="week">
                    هذا الأسبوع ({{ count($remembranceDigest['week']) }})
                </button>
                <button type="button"
                        class="mq-rem-tab {{ $remembranceDigest['default_tab'] === 'month' ? 'active' : '' }}"
                        data-rem-tab="month">
                    شهر {{ $remembranceDigest['month_name'] }} ({{ count($remembranceDigest['month']) }})
                </button>
            </div>

            <div class="card-body p-3 flex-fill d-flex flex-column">
                @foreach(['today' => $remembranceDigest['today'], 'week' => $remembranceDigest['week'], 'month' => $remembranceDigest['month']] as $tabKey => $entries)
                    <div class="mq-rem-pane {{ $remembranceDigest['default_tab'] === $tabKey ? '' : 'd-none' }} flex-fill"
                         id="mqRemPane_{{ $tabKey }}">
                        @if(empty($entries))
                            <div class="text-center py-5 my-auto">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                                     style="width:50px;height:50px;background:#fdf8e8;color:#b88a28;font-size:24px;">
                                    <i class="bx bx-moon"></i>
                                </div>
                                <div class="fw-bold text-dark" style="font-size:13.5px;">لا توجد ذكريات وفاة مسجّلة في هذا النطاق</div>
                                <small class="text-muted">اللهم اغفر لجميع أموات العائلة والمسلمين أجمعين</small>
                            </div>
                        @else
                            <div class="mq-rem-list pe-1">
                                @foreach($entries as $item)
                                    <div class="mq-rem-item {{ $item['days_until'] === 0 ? 'mq-rem-today' : '' }}">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                @if(!empty($item['photo_url']))
                                                    <img src="{{ $item['photo_url'] }}"
                                                         alt="photo"
                                                         style="width:40px;height:40px;border-radius:10px;object-fit:cover;border:1.5px solid #d4af37;flex-shrink:0;"
                                                         onerror="this.style.display='none';">
                                                @endif
                                                <div class="min-w-0">
                                                    <div class="fw-bold" style="font-size:13.5px;color:#0f292e;">
                                                        {{ $item['name'] }}
                                                    </div>
                                                    <div class="text-muted mt-1 d-flex flex-wrap align-items-center gap-1" style="font-size:11.5px;">
                                                        <span class="badge {{ $item['days_until'] === 0 ? 'bg-warning text-dark' : 'bg-light text-dark border' }}">
                                                            {{ $item['timing_label'] }}
                                                        </span>
                                                        <span>{{ $item['formatted_date'] }}</span>
                                                        <span>• {{ $item['years_label'] }}</span>
                                                        @if($item['block'] !== '')
                                                            <span class="badge bg-light text-secondary border">بلوك {{ $item['block'] }}</span>
                                                        @endif
                                                        @if(!empty($item['is_scheduled']))
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle">✓ مجدول</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="badge bg-light text-muted border flex-shrink-0" style="font-size:10.5px;">
                                                {{ $item['source_label'] }}
                                            </span>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 pt-2 border-top">
                                            <div class="d-flex flex-wrap align-items-center gap-1">
                                                <a href="{{ $item['prayer_url'] }}"
                                                   class="btn btn-sm mq-btn-gold fw-bold py-1 px-2"
                                                   style="font-size:11.5px;border-radius:8px;">
                                                    <i class="bx bx-bell-plus"></i> تجهيز إشعار دعاء
                                                </a>
                                                @if(!empty($item['schedule_url']))
                                                    <a href="{{ $item['schedule_url'] }}"
                                                       class="btn btn-sm btn-outline-dark fw-bold py-1 px-2"
                                                       style="font-size:11.5px;border-radius:8px;"
                                                       title="جدولة إشعار الدعاء ليُرسل تلقائياً في وقت محدد">
                                                        <i class="bx bx-time-five"></i> جدولة
                                                    </a>
                                                @endif
                                            </div>
                                            <a href="{{ $item['edit_url'] }}"
                                               class="btn btn-sm btn-outline-secondary py-1 px-2"
                                               style="font-size:11.5px;border-radius:8px;"
                                               title="عرض أو تعديل السجل">
                                                <i class="bx bx-edit-alt"></i> السجل
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- 4B. Scheduled Notifications Live Countdown & Full Control Panel -->
<div class="row g-3 mb-4">
    <div class="col-12">
        @include('admin.notification.partials.scheduled_panel', [
            'scheduledNotifications' => $scheduledNotifications ?? collect(),
            'isDashboardWidget' => true,
        ])
    </div>
</div>

<!-- 5. Generation Distribution Chart Row -->
<div class="row g-3 mb-4">
    <!-- Generation Distribution Chart (Full Width, Large Executive View) -->
    <div class="col-12">
        <div class="card mq-panel-card mb-0">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                    <div>
                        <div class="mq-panel-title" style="font-size:17.5px;">
                            <i class="bx bx-bar-chart-alt-2 text-primary fs-4"></i>
                            <span>توزيع أفراد العائلة عبر الأجيال</span>
                        </div>
                        <small class="text-muted" style="font-size:13px;">مقارنة الأحياء والمتوفين عبر {{ $familyStats['generations'] }} {{ $genWordVerified }}</small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge rounded-pill px-3 py-2" style="background:#e9f7f4;color:#115e59;border:1px solid #bde5dc;font-size:12.5px;">
                            الأحياء: <strong>{{ number_format($familyStats['living']) }}</strong>
                        </span>
                        <span class="badge rounded-pill px-3 py-2" style="background:#fdf6e3;color:#926814;border:1px solid #edd79c;font-size:12.5px;">
                            المتوفون: <strong>{{ number_format($familyStats['deceased']) }}</strong>
                        </span>
                        @if($peakGen)
                            <span class="badge rounded-pill px-3 py-2" style="background:#0f292e;color:#f6d87d;font-size:12.5px;">
                                أكبر جيل: <strong>{{ $peakGen['label'] }}</strong> ({{ number_format($peakGen['total']) }} فرد)
                            </span>
                        @endif
                    </div>
                </div>
                <div id="mqGenChartWrap" style="position:relative; width:100%; height:420px; display:block;">
                    <canvas id="mqGenerationsChart" style="display:block; width:100%; height:100%;"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 5. Operational Action Row (3 Live Activity Panels) -->
<div class="row g-3 mb-2">
    <!-- Pending Family Tree Requests -->
    <div class="col-12 col-lg-4">
        <div class="card mq-panel-card mb-0">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="mq-panel-title">
                        <i class="bx bx-git-pull-request text-warning fs-5"></i>
                        <span>طلبات الشجرة والمواليد</span>
                    </div>
                    <a href="{{ route('requests.family.tree') }}" class="btn btn-sm btn-light border" style="font-size:12px;">
                        الكل
                        @if($familyStats['pending_requests'] > 0)
                            <span class="badge bg-danger ms-1">{{ $familyStats['pending_requests'] }}</span>
                        @endif
                    </a>
                </div>

                @if($pendingRequests->isEmpty())
                    <div class="my-auto text-center py-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                             style="width:48px;height:48px;background:#e8f8ef;color:#198754;font-size:24px;">
                            <i class="bx bx-check-double"></i>
                        </div>
                        <div class="fw-bold text-dark" style="font-size:13.5px;">لا توجد طلبات معلّقة حالياً</div>
                        <small class="text-muted">جميع طلبات التحديث والمواليد تمت مراجعتها</small>
                    </div>
                @else
                    @foreach($pendingRequests as $req)
                        <div class="mq-feed-item d-flex align-items-start justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="fw-bold text-truncate" style="font-size:13.5px;color:#0f292e;">
                                    {{ $req->proposed_full_name ?: ($req->targetMember?->full_name ?? 'طلب تحديث') }}
                                </div>
                                <div class="text-muted" style="font-size:12px;">
                                    مقدم الطلب: {{ $req->requester_name }}
                                    @if($req->targetMember)
                                        • تابع لـ: {{ $req->targetMember->full_name }}
                                    @endif
                                </div>
                            </div>
                            <span class="badge {{ $req->request_type === 'new_child' ? 'bg-success' : 'bg-info text-dark' }} flex-shrink-0">
                                {{ $req->request_type === 'new_child' ? 'مولود جديد' : 'تحديث' }}
                            </span>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <!-- Latest Tombs -->
    <div class="col-12 col-lg-4">
        <div class="card mq-panel-card mb-0">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="mq-panel-title">
                        <i class="bx bx-map-alt text-dark fs-5"></i>
                        <span>أحدث المراقد المسجلة</span>
                    </div>
                    <a href="{{ route('all.tomb') }}" class="btn btn-sm btn-light border" style="font-size:12px;">عرض الكل</a>
                </div>

                @forelse($recentTombs as $t)
                    <div class="mq-feed-item d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="fw-bold text-truncate" style="font-size:13.5px;color:#0f292e;">
                                {{ $t->Name ?: 'بدون اسم' }}
                            </div>
                            <div class="text-muted" style="font-size:12px;">
                                @if($t->BlockNumber)
                                    <span class="badge bg-light text-dark border me-1">بلوك {{ $t->BlockNumber }}</span>
                                @endif
                                @if($t->DeathDate)
                                    <span>الوفاة: {{ $t->DeathDate }}</span>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('edit.tomb', $t->id) }}" class="btn btn-sm btn-outline-secondary py-0 px-2 flex-shrink-0" title="تعديل المرقد">
                            <i class="bx bx-edit-alt"></i>
                        </a>
                    </div>
                @empty
                    <p class="text-muted small my-auto text-center py-4">لا توجد مراقد مسجلة بعد.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Notification Broadcasts & Users Tabs -->
    <div class="col-12 col-lg-4">
        <div class="card mq-panel-card mb-0">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="mq-panel-title">
                        <i class="bx bx-broadcast text-primary fs-5"></i>
                        <span>النشاط الأخير</span>
                    </div>
                    <ul class="nav nav-pills nav-pills-sm gap-1" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active py-1 px-2" style="font-size:11.5px;" data-bs-toggle="tab" data-bs-target="#mqTabNotifs" type="button">الإشعارات</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link py-1 px-2" style="font-size:11.5px;" data-bs-toggle="tab" data-bs-target="#mqTabUsers" type="button">المستخدمون</button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content flex-fill d-flex flex-column">
                    <div class="tab-pane fade show active flex-fill" id="mqTabNotifs">
                        @forelse($recentNotificationCampaigns as $camp)
                            <div class="mq-feed-item d-flex align-items-start justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate" style="font-size:13px;color:#0f292e;" title="{{ $camp['title'] }}">
                                        {{ $camp['title'] }}
                                    </div>
                                    <div class="text-muted" style="font-size:11.5px;">
                                        <i class="bx bx-time-five"></i> {{ $camp['time_ago'] }}
                                        • قُرئ: {{ $camp['read_count'] }}/{{ $camp['recipients'] }}
                                    </div>
                                </div>
                                <span class="badge bg-primary bg-opacity-10 text-primary flex-shrink-0">
                                    {{ $camp['recipients'] }} مستخدم
                                </span>
                            </div>
                        @empty
                            <div class="text-center text-muted small py-4">لا توجد إشعارات مرسلة مؤخراً.</div>
                        @endforelse
                    </div>

                    <div class="tab-pane fade flex-fill" id="mqTabUsers">
                        @forelse($recentUsers as $u)
                            <div class="mq-feed-item d-flex align-items-center justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate" style="font-size:13px;color:#0f292e;">
                                        {{ $u->Name ?: 'مستخدم' }}
                                    </div>
                                    <div class="text-muted" style="font-size:11.5px;direction:ltr;text-align:right;">
                                        {{ $u->Tel ?: '—' }}
                                    </div>
                                </div>
                                <span class="badge {{ ($u->status ?? 'active') === 'active' ? 'bg-success' : 'bg-warning text-dark' }} flex-shrink-0">
                                    {{ ($u->status ?? 'active') === 'active' ? 'مفعّل' : 'غير مفعّل' }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center text-muted small py-4">لا يوجد مستخدمون مسجلون بعد.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet JS for Live Cemetery Map -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<script>
(function () {
    'use strict';

    const TREE_NODES = {!! json_encode($treeNodesPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!};
    const GEN_DIST = {!! json_encode($generationDistribution, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!};
    const MAP_BLOCKS = {!! json_encode($mapBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!};
    const MAP_TOMBS = {!! json_encode($mapTombs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!};
    const TOMB_MATCH_URL = @json(route('tomb.matching.family.tree'));
    const EDIT_MEMBER_URL_TPL = @json(route('edit.family.member', ['id' => '__ID__']));
    const ADD_CHILD_BASE_URL = @json(route('add.family.member'));
    const EDIT_TOMB_URL_TPL = @json(route('edit.tomb', ['id' => '__ID__']));
    const PHOTO_BASE_URL = @json(url('family_tree_photos') . '/');

    document.addEventListener('DOMContentLoaded', function () {
        initGenerationsChart();
        initRemembranceTabs();
        if (Array.isArray(TREE_NODES) && TREE_NODES.length > 0) {
            initInteractiveFamilyTree();
        }

        // Start satellite map tiles right after window.load so external tiles never keep browser tab spinner active
        if (document.readyState === 'complete') {
            setTimeout(initLiveCemeteryMap, 20);
        } else {
            window.addEventListener('load', function () {
                setTimeout(initLiveCemeteryMap, 20);
            }, { once: true });
        }
    });

    /* ================= 1. Chart.js Generations Distribution (Full-Width Executive Bar Chart) ================= */
    function initGenerationsChart() {
        const canvas = document.getElementById('mqGenerationsChart');
        const wrap = document.getElementById('mqGenChartWrap');
        if (!canvas || !wrap || typeof Chart === 'undefined' || !Array.isArray(GEN_DIST) || GEN_DIST.length === 0) {
            return;
        }

        const labels = GEN_DIST.map(g => g.label);
        const livingData = GEN_DIST.map(g => g.living);
        const deceasedData = GEN_DIST.map(g => g.deceased);
        const totalsData = GEN_DIST.map(g => g.total);
        const maxTotal = Math.max(10, ...totalsData);

        // Plugin to draw crisp total count above every stacked generation bar
        const barTotalsPlugin = {
            id: 'mqBarTotals',
            afterDatasetsDraw(chart) {
                const { ctx } = chart;
                const livingMeta = chart.getDatasetMeta(0);
                const deceasedMeta = chart.getDatasetMeta(1);
                if (!livingMeta || !deceasedMeta) return;

                ctx.save();
                ctx.font = '700 13px Cairo, sans-serif';
                ctx.fillStyle = '#0f292e';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'bottom';

                totalsData.forEach((total, i) => {
                    if (!total) return;
                    const lBar = livingMeta.data[i];
                    const dBar = deceasedMeta.data[i];
                    const yTop = Math.min(
                        (dBar && deceasedData[i] > 0) ? dBar.y : Infinity,
                        (lBar && livingData[i] > 0) ? lBar.y : Infinity
                    );
                    const xCenter = (lBar || dBar).x;
                    if (isFinite(yTop) && isFinite(xCenter)) {
                        ctx.fillText(String(total), xCenter, yTop - 6);
                    }
                });
                ctx.restore();
            }
        };

        // Ensure canvas matches full container width before initializing Chart.js (fixes Safari 300px width)
        const initWidth = wrap.clientWidth || 900;
        canvas.width = initWidth;
        canvas.height = 420;

        const chartInstance = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            plugins: [barTotalsPlugin],
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'الأحياء (حفظهم الله)',
                        data: livingData,
                        backgroundColor: 'rgba(27, 127, 121, 0.90)',
                        hoverBackgroundColor: '#115e59',
                        borderSkipped: 'bottom',
                        borderRadius: function (ctx) {
                            // Round top corners ONLY when no deceased bar sits on top, so gold sits 100% flush on green
                            return (deceasedData[ctx.dataIndex] > 0)
                                ? 0
                                : { topLeft: 8, topRight: 8, bottomLeft: 0, bottomRight: 0 };
                        },
                        barPercentage: 0.74,
                        categoryPercentage: 0.78,
                        maxBarThickness: 64,
                    },
                    {
                        label: 'المتوفون (رحمهم الله)',
                        data: deceasedData,
                        backgroundColor: 'rgba(212, 164, 56, 0.92)',
                        hoverBackgroundColor: '#b88a28',
                        borderSkipped: 'bottom',
                        borderRadius: { topLeft: 8, topRight: 8, bottomLeft: 0, bottomRight: 0 },
                        barPercentage: 0.74,
                        categoryPercentage: 0.78,
                        maxBarThickness: 64,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { top: 26, right: 12, left: 12, bottom: 4 }
                },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'center',
                        rtl: true,
                        labels: {
                            font: { family: 'Cairo', size: 14, weight: '700' },
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 22
                        }
                    },
                    tooltip: {
                        rtl: true,
                        titleFont: { family: 'Cairo', size: 14, weight: '700' },
                        bodyFont: { family: 'Cairo', size: 13 },
                        padding: 12,
                        callbacks: {
                            afterBody: function (items) {
                                const sum = items.reduce((acc, it) => acc + (it.parsed.y || 0), 0);
                                return 'الإجمالي في الجيل: ' + sum + ' فرد';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        ticks: {
                            font: { family: 'Cairo', size: 13, weight: '700' },
                            color: '#1e3a3f',
                            maxRotation: 0,
                            autoSkip: false
                        }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        suggestedMax: Math.ceil((maxTotal * 1.14) / 20) * 20,
                        grid: { color: 'rgba(15, 41, 46, 0.08)' },
                        ticks: {
                            font: { family: 'Cairo', size: 12.5, weight: '600' },
                            color: '#475569'
                        }
                    }
                }
            }
        });

        // Re-sync chart width when layout settles or sidebar toggles
        requestAnimationFrame(() => chartInstance.resize());
        setTimeout(() => chartInstance.resize(), 250);
        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(() => chartInstance.resize()).observe(wrap);
        }
    }

    /* ================= 1B. Remembrance Digest Tabs («ذكرى الوفاء») ================= */
    function initRemembranceTabs() {
        document.querySelectorAll('.mq-rem-tab').forEach(btn => {
            btn.addEventListener('click', function () {
                const targetKey = this.getAttribute('data-rem-tab');
                document.querySelectorAll('.mq-rem-tab').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                document.querySelectorAll('.mq-rem-pane').forEach(pane => {
                    pane.classList.toggle('d-none', pane.id !== ('mqRemPane_' + targetKey));
                });
            });
        });
    }

    /* ================= 1C. Live Interactive Cemetery Map (Leaflet + Missing/Suspect GPS Audit) ================= */
    function initLiveCemeteryMap() {
        const mapEl = document.getElementById('mqCemeteryMap');
        const tabLive = document.getElementById('mqMapTabLive');
        const tabMissing = document.getElementById('mqMapTabMissing');
        const livePane = document.getElementById('mqMapLivePane');
        const missingPane = document.getElementById('mqMapMissingPane');
        const controlsGroup = document.getElementById('mqMapControlsGroup');
        const scopeGroup = document.getElementById('mqMapScopeGroup');
        const jumpMissingBtn = document.getElementById('mqJumpMissingGpsBtn');
        const jumpSuspectBtn = document.getElementById('mqJumpSuspectGpsBtn');
        const missingSearch = document.getElementById('mqMissingGpsSearch');
        const shownCountEl = document.getElementById('mqMapShownTombsCount');
        const blockFilterEl = document.getElementById('mqMapBlockFilter');
        const layerToggleBtn = document.getElementById('mqMapLayerToggle');
        const fitBtn = document.getElementById('mqMapFitBtn');

        function esc(s) {
            return String(s ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function normAr(s) {
            return String(s || '')
                .toLowerCase()
                .replace(/[\u064B-\u065F\u0670ـ]/g, '')
                .replace(/[أإآ]/g, 'ا')
                .replace(/ة/g, 'ه')
                .replace(/ى/g, 'ي')
                .trim();
        }

        let map = null;
        let currentScope = 'kuwait';
        let currentAuditFilter = 'missing';

        function applyAuditListFilter() {
            const q = normAr(missingSearch ? missingSearch.value : '');
            document.querySelectorAll('.mq-missing-gps-row').forEach(row => {
                const rowType = row.getAttribute('data-audit-type') || 'missing';
                const matchesType = rowType === currentAuditFilter;
                const hay = normAr(row.getAttribute('data-search') || row.textContent || '');
                const matchesSearch = !q || hay.includes(q);
                row.classList.toggle('d-none', !(matchesType && matchesSearch));
            });
        }

        function setAuditFilter(filterType, prefillSearch) {
            currentAuditFilter = filterType;
            document.querySelectorAll('[data-audit-filter]').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-audit-filter') === filterType);
            });
            if (missingSearch && typeof prefillSearch === 'string') {
                missingSearch.value = prefillSearch;
            }
            applyAuditListFilter();
        }

        function switchMapTab(mode, auditType, prefillSearch) {
            const isLive = mode === 'live';
            if (livePane) livePane.classList.toggle('d-none', !isLive);
            if (missingPane) missingPane.classList.toggle('d-none', isLive);
            if (controlsGroup) controlsGroup.classList.toggle('d-none', !isLive);
            if (scopeGroup) scopeGroup.classList.toggle('d-none', !isLive);
            if (tabLive) {
                tabLive.classList.toggle('btn-dark', isLive);
                tabLive.classList.toggle('btn-outline-dark', !isLive);
                tabLive.classList.toggle('active', isLive);
            }
            if (tabMissing) {
                tabMissing.classList.toggle('btn-dark', !isLive);
                tabMissing.classList.toggle('btn-outline-dark', isLive);
                tabMissing.classList.toggle('active', !isLive);
            }
            if (!isLive) {
                setAuditFilter(auditType || currentAuditFilter || 'missing', prefillSearch);
            }
            if (isLive && map) {
                setTimeout(() => map.invalidateSize(), 60);
            }
        }

        if (tabLive) tabLive.addEventListener('click', () => switchMapTab('live'));
        if (tabMissing) tabMissing.addEventListener('click', () => switchMapTab('missing', 'missing', ''));
        if (jumpMissingBtn) jumpMissingBtn.addEventListener('click', () => switchMapTab('missing', 'missing', ''));
        if (jumpSuspectBtn) jumpSuspectBtn.addEventListener('click', () => switchMapTab('missing', 'suspect', ''));

        document.querySelectorAll('[data-audit-filter]').forEach(btn => {
            btn.addEventListener('click', function () {
                setAuditFilter(this.getAttribute('data-audit-filter') || 'missing');
            });
        });

        if (missingSearch) {
            missingSearch.addEventListener('input', applyAuditListFilter);
        }

        // Expose helper so popup links inside Leaflet can filter the map or jump to missing GPS by block
        window.__mqMapFilterBlock = function (blockNum) {
            currentScope = 'kuwait';
            document.querySelectorAll('[data-map-scope]').forEach(b => {
                b.classList.toggle('active', b.getAttribute('data-map-scope') === 'kuwait');
            });
            if (blockFilterEl) blockFilterEl.value = String(blockNum);
            renderMapFeatures(String(blockNum));
        };
        window.__mqMapJumpMissingBlock = function (blockNum) {
            switchMapTab('missing', 'missing', 'بلوك ' + String(blockNum));
        };

        if (!mapEl) return;
        if (typeof L === 'undefined') {
            mapEl.innerHTML = '<div class="d-flex flex-column align-items-center justify-content-center h-100 text-white p-4 text-center"><i class="bx bx-wifi-off fs-1 text-warning mb-2"></i><div>تعذّر تحميل مكتبة الخريطة التفاعلية — تأكد من اتصال الإنترنت</div></div>';
            return;
        }

        const DEFAULT_CENTER = [29.3026, 47.8299];
        map = L.map(mapEl, {
            center: DEFAULT_CENTER,
            zoom: 16,
            zoomControl: true,
            preferCanvas: true,
        });

        const satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 20,
            maxNativeZoom: 19,
            attribution: 'Esri Satellite',
        });
        const streetLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 20,
            maxNativeZoom: 19,
            attribution: 'Esri Street Map',
        });

        let isSatellite = true;
        satLayer.addTo(map);

        const blocksGroup = L.layerGroup().addTo(map);
        const tombsGroup = L.layerGroup().addTo(map);
        const canvasRenderer = L.canvas({ padding: 0.4 });

        function facilityIconClass(blockType) {
            if (blockType === '2') return 'bx-building-house';
            if (blockType === '3') return 'bx-home-heart';
            if (blockType === '4') return 'bx-droplet';
            return 'bx-map-pin';
        }

        function buildSingleTombPopup(t) {
            const editUrl = t.edit_url || EDIT_TOMB_URL_TPL.replace('__ID__', t.id);
            const gmapsUrl = `https://www.google.com/maps?q=${encodeURIComponent(t.lat + ',' + t.lng)}`;
            const metaParts = [];
            if (t.block) metaParts.push('بلوك ' + esc(t.block));
            if (t.tomb_no) metaParts.push('قبر ' + esc(t.tomb_no));
            if (t.place) metaParts.push(esc(t.place));

            return `
                <div style="min-width:205px;">
                    <div class="fw-bold mb-1" style="color:#0f292e;font-size:13.5px;">${esc(t.name)}</div>
                    ${t.suspect_reason ? `<div class="alert alert-danger py-1 px-2 mb-2" style="font-size:11px;"><i class="bx bx-error-circle"></i> ${esc(t.suspect_reason)}</div>` : ''}
                    <div class="small text-muted mb-2">
                        ${metaParts.join(' • ')}
                        ${t.death_date ? '<br>تاريخ الوفاة: ' + esc(t.death_date) : ''}
                    </div>
                    <div class="d-flex gap-1">
                        <a href="${esc(editUrl)}" class="btn btn-xs ${t.suspect_reason ? 'btn-danger' : 'btn-primary'} py-1 px-2 flex-fill text-white" style="font-size:11px;">
                            ${t.suspect_reason ? 'تصحيح الإحداثيات' : 'تعديل المرقد'}
                        </a>
                        <a href="${esc(gmapsUrl)}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-success py-1 px-2" style="font-size:11px;">خرائط جوجل</a>
                    </div>
                </div>
            `;
        }

        function buildMultiTombPopup(items) {
            const first = items[0];
            const gmapsUrl = `https://www.google.com/maps?q=${encodeURIComponent(first.lat + ',' + first.lng)}`;
            const rowsHtml = items.map(t => {
                const editUrl = t.edit_url || EDIT_TOMB_URL_TPL.replace('__ID__', t.id);
                return `
                    <div class="d-flex align-items-center justify-content-between gap-2 py-1 border-bottom">
                        <div class="min-w-0">
                            <div class="fw-bold" style="font-size:12px;color:#0f292e;">${esc(t.name)}</div>
                            <div class="text-muted" style="font-size:10.5px;">
                                ${t.death_date ? 'الوفاة: ' + esc(t.death_date) : (t.place ? esc(t.place) : '')}
                            </div>
                        </div>
                        <a href="${esc(editUrl)}" class="btn btn-xs btn-outline-primary py-0 px-2 flex-shrink-0" style="font-size:10.5px;">تعديل</a>
                    </div>
                `;
            }).join('');

            return `
                <div style="min-width:230px;">
                    <div class="fw-bold mb-1" style="color:#0f292e;font-size:13px;">
                        ${items.length} مراقد في هذا الموقع ${first.place ? '(' + esc(first.place) + ')' : ''}
                    </div>
                    <div style="max-height:175px;overflow-y:auto;" class="mb-2">${rowsHtml}</div>
                    <a href="${esc(gmapsUrl)}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-success py-1 px-2 w-100" style="font-size:11px;">فتح الموقع في خرائط جوجل</a>
                </div>
            `;
        }

        function renderMapFeatures(selectedFilter) {
            blocksGroup.clearLayers();
            tombsGroup.clearLayers();

            const filterVal = selectedFilter || 'all';
            const isFacilityFilter = filterVal.startsWith('facility:');
            const facilityId = isFacilityFilter ? Number(filterVal.split(':')[1]) : null;
            const isSpecificBlock = filterVal !== 'all' && !isFacilityFilter;

            // Filter blocks/facilities (blocks are in Kuwait cemetery)
            let blocksToDraw = [];
            if (isFacilityFilter) {
                blocksToDraw = (MAP_BLOCKS || []).filter(b => Number(b.id) === facilityId);
            } else if (isSpecificBlock) {
                blocksToDraw = (MAP_BLOCKS || []).filter(b => !b.is_facility && String(b.block_number) === String(filterVal));
            } else if (currentScope !== 'abroad') {
                blocksToDraw = (MAP_BLOCKS || []);
            }

            // Filter tombs by scope & selected block
            let tombsToDraw = [];
            if (isFacilityFilter) {
                tombsToDraw = [];
            } else if (isSpecificBlock) {
                tombsToDraw = (MAP_TOMBS || []).filter(t => String(t.block) === String(filterVal));
            } else {
                tombsToDraw = (MAP_TOMBS || []).filter(t => currentScope === 'all' || t.scope === currentScope);
            }

            if (shownCountEl) {
                shownCountEl.textContent = Number(tombsToDraw.length).toLocaleString('en-US');
            }

            const fitPoints = [];
            const cleanFitPoints = [];
            const cemeteryFitPoints = [];

            // Group exact-coordinate tombs so overlapping family plots remain 100% clickable
            const groupedByCoord = new Map();
            tombsToDraw.forEach(t => {
                const key = `${Number(t.lat).toFixed(6)},${Number(t.lng).toFixed(6)}`;
                if (!groupedByCoord.has(key)) groupedByCoord.set(key, []);
                groupedByCoord.get(key).push(t);
            });

            groupedByCoord.forEach(items => {
                const lead = items[0];
                const pt = [lead.lat, lead.lng];
                fitPoints.push(pt);
                if (!lead.suspect_reason) cleanFitPoints.push(pt);
                if (lead.in_cemetery) cemeteryFitPoints.push(pt);

                if (items.length > 1) {
                    const clusterIcon = L.divIcon({
                        className: '',
                        html: `<div class="mq-cluster-pin" title="${items.length} مراقد في هذا الموقع">${items.length}</div>`,
                        iconSize: [0, 0],
                        iconAnchor: [0, 0],
                    });
                    const m = L.marker(pt, { icon: clusterIcon, zIndexOffset: 120 });
                    m.bindPopup(buildMultiTombPopup(items));
                    m.addTo(tombsGroup);
                } else {
                    const isSuspect = Boolean(lead.suspect_reason);
                    const marker = L.circleMarker(pt, {
                        renderer: canvasRenderer,
                        radius: isSuspect ? 7.5 : 6.2,
                        fillColor: isSuspect ? '#f59e0b' : '#10b981',
                        color: isSuspect ? '#b91c1c' : '#ffffff',
                        weight: isSuspect ? 2.4 : 1.8,
                        opacity: 1,
                        fillOpacity: 0.94,
                    });
                    marker.bindPopup(buildSingleTombPopup(lead));
                    marker.addTo(tombsGroup);
                }
            });

            // Draw block & facility markers on top
            blocksToDraw.forEach(b => {
                const pt = [b.lat, b.lng];
                fitPoints.push(pt);
                cleanFitPoints.push(pt);
                cemeteryFitPoints.push(pt);

                const isFac = Boolean(b.is_facility);
                let pinHtml = '';
                if (isFac) {
                    pinHtml = `<div class="mq-facility-pin" title="${esc(b.name)}"><i class="bx ${facilityIconClass(b.block_type)}" style="font-size:11px;"></i><span>${esc(b.short_label)}</span></div>`;
                } else {
                    const badgeCount = b.tombs_count > 0 ? `<span style="opacity:0.88;">(${b.tombs_count})</span>` : '';
                    pinHtml = `<div class="mq-block-pin" title="${esc(b.name)}"><i class="bx bx-grid-alt" style="font-size:11px;"></i><span>${esc(b.short_label)}</span>${badgeCount}</div>`;
                }

                const icon = L.divIcon({
                    className: '',
                    html: pinHtml,
                    iconSize: [0, 0],
                    iconAnchor: [0, 0],
                });
                const bMarker = L.marker(pt, { icon: icon, zIndexOffset: isFac ? 160 : 200 });
                const gmapsUrl = `https://www.google.com/maps?q=${encodeURIComponent(b.lat + ',' + b.lng)}`;

                if (isFac) {
                    bMarker.bindPopup(`
                        <div style="min-width:205px;">
                            <span class="badge bg-info bg-opacity-15 text-primary mb-1" style="font-size:10.5px;">${esc(b.type_label)}</span>
                            <div class="fw-bold mb-2" style="color:#0f292e;font-size:13px;line-height:1.45;">${esc(b.name)}</div>
                            <div class="d-flex gap-1">
                                <a href="${esc(b.edit_url)}" class="btn btn-xs btn-dark py-1 px-2 flex-fill text-white" style="font-size:11px;">تعديل المرفق</a>
                                <a href="${esc(gmapsUrl)}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-success py-1 px-2" style="font-size:11px;">خرائط جوجل</a>
                            </div>
                        </div>
                    `);
                } else {
                    bMarker.bindPopup(`
                        <div style="min-width:215px;">
                            <div class="fw-bold mb-1" style="color:#0f292e;font-size:13.5px;">${esc(b.name)}</div>
                            <div class="small text-muted mb-2">
                                إجمالي المراقد بالبلوك: <strong>${b.tombs_count}</strong><br>
                                موثّق على الخريطة: <strong class="text-success">${b.mapped_tombs_count}</strong>
                                • بدون إحداثيات: <strong class="text-warning">${b.missing_tombs_count}</strong>
                            </div>
                            <div class="d-grid gap-1">
                                <div class="d-flex gap-1">
                                    ${b.mapped_tombs_count > 0 ? `<button type="button" onclick="window.__mqMapFilterBlock('${esc(b.block_number)}')" class="btn btn-xs btn-success py-1 px-2 flex-fill text-white" style="font-size:11px;">عرض مراقد البلوك</button>` : ''}
                                    ${b.missing_tombs_count > 0 ? `<button type="button" onclick="window.__mqMapJumpMissingBlock('${esc(b.block_number)}')" class="btn btn-xs btn-warning py-1 px-2 flex-fill fw-bold" style="font-size:11px;">الناقصة (${b.missing_tombs_count})</button>` : ''}
                                </div>
                                <div class="d-flex gap-1">
                                    <a href="${esc(b.edit_url)}" class="btn btn-xs btn-dark py-1 px-2 flex-fill text-white" style="font-size:11px;">تعديل البلوك</a>
                                    <a href="${esc(gmapsUrl)}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-success py-1 px-2" style="font-size:11px;">خرائط جوجل</a>
                                </div>
                            </div>
                        </div>
                    `);
                }
                bMarker.addTo(blocksGroup);
            });

            // Smart Camera Framing:
            // In default Kuwait view, zoom crisply onto the main cemetery cluster so all blocks & graves are immediately clear
            let targetPoints = fitPoints;
            let maxZoom = 17;
            let padRatio = 0.14;

            if (isFacilityFilter || isSpecificBlock) {
                if (cleanFitPoints.length > 0) targetPoints = cleanFitPoints;
                maxZoom = 18;
                padRatio = 0.22;
            } else if (currentScope === 'kuwait' && cemeteryFitPoints.length > 0) {
                targetPoints = cemeteryFitPoints;
                maxZoom = 17;
                padRatio = 0.10;
            } else if (currentScope === 'abroad') {
                maxZoom = 15;
                padRatio = 0.22;
            }

            if (targetPoints.length === 1) {
                map.setView(targetPoints[0], isFacilityFilter ? 18 : 16);
            } else if (targetPoints.length > 1) {
                map.fitBounds(L.latLngBounds(targetPoints).pad(padRatio), { maxZoom: maxZoom });
            } else {
                map.setView(DEFAULT_CENTER, 16);
            }
        }

        // Scope pill buttons («مقبرة الكويت» | «خارج الكويت» | «الكل»)
        document.querySelectorAll('[data-map-scope]').forEach(btn => {
            btn.addEventListener('click', function () {
                currentScope = this.getAttribute('data-map-scope') || 'kuwait';
                document.querySelectorAll('[data-map-scope]').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                if (blockFilterEl) blockFilterEl.value = 'all';
                renderMapFeatures('all');
            });
        });

        if (blockFilterEl) {
            blockFilterEl.addEventListener('change', function () {
                const val = this.value || 'all';
                if (val !== 'all' && currentScope === 'abroad') {
                    currentScope = 'kuwait';
                    document.querySelectorAll('[data-map-scope]').forEach(b => {
                        b.classList.toggle('active', b.getAttribute('data-map-scope') === 'kuwait');
                    });
                }
                renderMapFeatures(val);
            });
        }
        if (layerToggleBtn) {
            layerToggleBtn.addEventListener('click', function () {
                isSatellite = !isSatellite;
                if (isSatellite) {
                    map.removeLayer(streetLayer);
                    satLayer.addTo(map);
                    this.querySelector('span').textContent = 'قمر صناعي';
                } else {
                    map.removeLayer(satLayer);
                    streetLayer.addTo(map);
                    this.querySelector('span').textContent = 'شوارع';
                }
            });
        }
        if (fitBtn) {
            fitBtn.addEventListener('click', function () {
                if (blockFilterEl) blockFilterEl.value = 'all';
                renderMapFeatures('all');
            });
        }

        renderMapFeatures('all');
        setTimeout(() => map.invalidateSize(), 260);
    }

    /* ================= 2. Interactive Visual Family Tree (SVG Links + Native RTL HTML Cards) ================= */
    function initInteractiveFamilyTree() {
        const SVG_NS = 'http://www.w3.org/2000/svg';
        const NODE_W = 218;
        const NODE_H = 82;
        const GAP_X = 24;
        const GAP_Y = 70;

        const world = document.getElementById('mqTreeWorld');
        const linksLayer = document.getElementById('mqTreeLinksLayer');
        const nodesLayer = document.getElementById('mqTreeNodesLayer');
        const stage = document.getElementById('mqTreeStage');
        const card = document.getElementById('mqFamilyTreeCard');
        const visibleCountEl = document.getElementById('mqVisibleNodesCount');

        // Indexing nodes
        const byId = new Map();
        const childrenMap = new Map();
        const roots = [];

        TREE_NODES.forEach(n => {
            byId.set(n.id, n);
            childrenMap.set(n.id, []);
        });
        TREE_NODES.forEach(n => {
            if (n.parent_id && byId.has(n.parent_id)) {
                childrenMap.get(n.parent_id).push(n);
            } else {
                roots.push(n);
            }
        });

        // State
        let expandedIds = new Set();
        let preKinshipExpandedIds = null;
        let selectedId = null;
        let activeFilter = 'all';
        let activeKinship = null;
        let kinPersonA = null;
        let kinPersonB = null;
        let kinPickSlot = null; // 'A' | 'B' | null
        let isLightStage = false;
        let layoutPositions = new Map();
        let tx = 0, ty = 0, scale = 0.85;

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function normalizeArabic(str) {
            return String(str || '')
                .toLowerCase()
                .replace(/[\u064B-\u065F\u0670ـ]/g, '')
                .replace(/[أإآ]/g, 'ا')
                .replace(/ة/g, 'ه')
                .replace(/ى/g, 'ي')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function getInitials(name) {
            const firstWord = String(name || '').trim().split(/\s+/).filter(Boolean)[0] || '';
            return firstWord ? Array.from(firstWord)[0] : 'م';
        }

        function getAncestorsSet(id) {
            const set = new Set();
            let cur = byId.get(id);
            let guard = 0;
            while (cur && guard < 30) {
                set.add(cur.id);
                cur = cur.parent_id ? byId.get(cur.parent_id) : null;
                guard++;
            }
            return set;
        }

        function getLineageChain(id) {
            const chain = [];
            let cur = byId.get(id);
            let guard = 0;
            while (cur && guard < 30) {
                chain.unshift(cur);
                cur = cur.parent_id ? byId.get(cur.parent_id) : null;
                guard++;
            }
            return chain;
        }

        function setPresetDepth(maxDepth) {
            expandedIds.clear();
            TREE_NODES.forEach(n => {
                if (n.generation < maxDepth && (childrenMap.get(n.id) || []).length > 0) {
                    expandedIds.add(n.id);
                }
            });
            renderTree(true);
        }

        function matchesFilter(node) {
            if (activeFilter === 'all') return true;
            if (activeFilter === 'living') return !node.is_deceased;
            if (activeFilter === 'deceased') return !!node.is_deceased;
            if (activeFilter === 'tomb') return !!node.linked_tomb_id;
            return true;
        }

        function computeLayout() {
            layoutPositions.clear();
            const widths = new Map();

            function measure(node) {
                const kids = expandedIds.has(node.id) ? (childrenMap.get(node.id) || []) : [];
                if (kids.length === 0) {
                    widths.set(node.id, NODE_W);
                    return NODE_W;
                }
                let sum = 0;
                kids.forEach((k, idx) => {
                    sum += measure(k);
                    if (idx > 0) sum += GAP_X;
                });
                const w = Math.max(NODE_W, sum);
                widths.set(node.id, w);
                return w;
            }

            function place(node, leftX, depth) {
                const myW = widths.get(node.id) || NODE_W;
                const cx = leftX + myW / 2;
                const y = depth * (NODE_H + GAP_Y);
                layoutPositions.set(node.id, { x: cx, y: y, node: node });

                const kids = expandedIds.has(node.id) ? (childrenMap.get(node.id) || []) : [];
                if (kids.length === 0) return;

                let kidsTotalW = 0;
                kids.forEach((k, idx) => {
                    kidsTotalW += widths.get(k.id) || NODE_W;
                    if (idx > 0) kidsTotalW += GAP_X;
                });

                // Place children right-to-left (eldest sort_order=1 on the right for Arabic RTL)
                let rightCursor = leftX + (myW + kidsTotalW) / 2;
                kids.forEach(k => {
                    const kw = widths.get(k.id) || NODE_W;
                    const childLeft = rightCursor - kw;
                    place(k, childLeft, depth + 1);
                    rightCursor = childLeft - GAP_X;
                });
            }

            let cursorX = 0;
            roots.forEach(r => {
                const rw = measure(r);
                place(r, cursorX, 0);
                cursorX += rw + GAP_X * 2;
            });
        }

        function svgEl(tag, attrs) {
            const node = document.createElementNS(SVG_NS, tag);
            for (const [k, v] of Object.entries(attrs || {})) {
                node.setAttribute(k, String(v));
            }
            return node;
        }

        function applyTransform() {
            world.style.transform = `translate3d(${tx.toFixed(1)}px, ${ty.toFixed(1)}px, 0) scale(${scale.toFixed(3)})`;
        }

        function fitToCanvas() {
            if (layoutPositions.size === 0) return;
            let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
            layoutPositions.forEach(pos => {
                minX = Math.min(minX, pos.x - NODE_W / 2);
                maxX = Math.max(maxX, pos.x + NODE_W / 2);
                minY = Math.min(minY, pos.y);
                maxY = Math.max(maxY, pos.y + NODE_H + 24);
            });

            const stageW = stage.clientWidth || 900;
            const stageH = stage.clientHeight || 540;
            const padX = 44;
            const padY = 40;
            const contentW = Math.max(1, maxX - minX);
            const contentH = Math.max(1, maxY - minY);

            scale = Math.min(1.0, Math.max(0.22, Math.min((stageW - padX * 2) / contentW, (stageH - padY * 2) / contentH)));
            const centerX = (minX + maxX) / 2;
            const centerY = (minY + maxY) / 2;
            tx = stageW / 2 - centerX * scale;
            ty = Math.max(28, stageH / 2 - centerY * scale);
            applyTransform();
        }

        function focusNode(id) {
            const pos = layoutPositions.get(id);
            if (!pos) return;
            const stageW = stage.clientWidth || 900;
            const stageH = stage.clientHeight || 540;
            const drawerOpen = document.getElementById('mqDetailDrawer').classList.contains('open');
            const drawerOffset = (drawerOpen && stageW > 760) ? 165 : 0;

            scale = Math.min(1.04, Math.max(scale, 0.88));
            tx = (stageW / 2 + drawerOffset) - pos.x * scale;
            ty = stageH * 0.44 - (pos.y + NODE_H / 2) * scale;
            applyTransform();
        }

        function buildSubtitle(n) {
            const isFem = n.gender === 'female';
            const isSp = n.relation_type === 'spouse';
            let sub = '';
            if (n.birth_date || n.death_date) {
                const b = n.birth_date ? String(n.birth_date).slice(0, 4) : '';
                const d = n.death_date ? String(n.death_date).slice(0, 4) : '';
                if (b && d) sub = `${b} – ${d} • الجيل ${n.generation}`;
                else if (b) sub = `م ${b} • الجيل ${n.generation}`;
                else if (d) sub = `ت ${d} • الجيل ${n.generation}`;
            } else {
                const vitalLabel = n.is_deceased
                    ? (isFem ? 'رحمها الله' : 'رحمه الله')
                    : (isFem ? 'حية' : 'حي');
                sub = vitalLabel + ' • الجيل ' + n.generation;
            }
            if (isSp) {
                sub += isFem ? ' • زوجة' : ' • صهر';
            }
            if (n.linked_tomb_id) {
                sub += ' • مرقد';
            }
            return sub;
        }

        function fitToSubset(idSet) {
            if (!idSet || idSet.size === 0) {
                fitToCanvas();
                return;
            }
            let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
            let found = 0;
            idSet.forEach(id => {
                const pos = layoutPositions.get(id);
                if (!pos) return;
                found++;
                minX = Math.min(minX, pos.x - NODE_W / 2);
                maxX = Math.max(maxX, pos.x + NODE_W / 2);
                minY = Math.min(minY, pos.y - 16);
                maxY = Math.max(maxY, pos.y + NODE_H + 24);
            });
            if (found === 0) {
                fitToCanvas();
                return;
            }

            const stageW = stage.clientWidth || 900;
            const stageH = stage.clientHeight || 540;
            const padX = 56;
            const padY = 48;
            const contentW = Math.max(1, maxX - minX);
            const contentH = Math.max(1, maxY - minY);

            scale = Math.min(1.0, Math.max(0.24, Math.min((stageW - padX * 2) / contentW, (stageH - padY * 2) / contentH)));
            const centerX = (minX + maxX) / 2;
            const centerY = (minY + maxY) / 2;
            tx = stageW / 2 - centerX * scale;
            ty = Math.max(30, stageH / 2 - centerY * scale);
            applyTransform();
        }

        function renderTree(shouldFit) {
            computeLayout();
            linksLayer.innerHTML = '';
            nodesLayer.innerHTML = '';

            if (visibleCountEl) {
                visibleCountEl.textContent = layoutPositions.size;
            }

            const highlightSet = activeKinship
                ? activeKinship.bridgeSet
                : (selectedId
                    ? getAncestorsSet(selectedId)
                    : (kinPersonA && kinPickSlot ? getAncestorsSet(kinPersonA.id) : new Set()));

            // 1. Draw smooth curved Bezier connectors in SVG
            layoutPositions.forEach(pos => {
                const n = pos.node;
                if (!n.parent_id || !layoutPositions.has(n.parent_id)) return;
                const parentPos = layoutPositions.get(n.parent_id);

                const x1 = parentPos.x;
                const y1 = parentPos.y + NODE_H + 10;
                const x2 = pos.x;
                const y2 = pos.y;
                const midY = y1 + (y2 - y1) * 0.52;

                const isHighlighted = highlightSet.has(n.id) && highlightSet.has(n.parent_id);
                const baseStroke = isLightStage ? 'rgba(15, 41, 46, 0.26)' : 'rgba(212, 175, 55, 0.38)';

                const path = svgEl('path', {
                    d: `M ${x1} ${y1} C ${x1} ${midY}, ${x2} ${midY}, ${x2} ${y2}`,
                    fill: 'none',
                    stroke: isHighlighted ? '#f6d87d' : baseStroke,
                    'stroke-width': isHighlighted ? (activeKinship ? '4.0' : '3.4') : '1.9',
                    'stroke-linecap': 'round',
                    opacity: (activeKinship && !isHighlighted) ? '0.20' : '1',
                });
                if (isHighlighted) {
                    path.setAttribute('filter', 'url(#mqGoldGlow)');
                }
                linksLayer.appendChild(path);
            });

            // 2. Draw crisp native-RTL HTML Member Cards (100% perfect Arabic shaping across all browsers)
            const frag = document.createDocumentFragment();
            layoutPositions.forEach(pos => {
                const n = pos.node;
                const left = pos.x - NODE_W / 2;
                const top = pos.y;
                const kids = childrenMap.get(n.id) || [];
                const hasKids = kids.length > 0;
                const isExpanded = expandedIds.has(n.id);
                const isSelected = selectedId === n.id;
                const isInPath = highlightSet.has(n.id);
                const isRoot = n.generation === 1;
                const isMatched = matchesFilter(n);
                const isKinMode = Boolean(activeKinship);
                const isKinLca = isKinMode && (activeKinship.lca.id === n.id || activeKinship.secondaryLcaId === n.id);
                const isKinA = isKinMode && activeKinship.personA.id === n.id;
                const isKinB = isKinMode && activeKinship.personB.id === n.id;
                const isPendingA = !isKinMode && Boolean(kinPersonA && kinPersonA.id === n.id);
                const isPendingB = !isKinMode && Boolean(kinPersonB && kinPersonB.id === n.id);
                const isPickableA = kinPickSlot === 'A' && !isPendingA;
                const isPickableB = kinPickSlot === 'B' && !isPendingA && !isPendingB;
                const isDimmed = isKinMode ? !isInPath : !isMatched;

                const cardEl = document.createElement('div');
                cardEl.className = 'mq-node-card'
                    + (isRoot ? ' mq-is-root' : '')
                    + (n.is_deceased ? ' mq-is-deceased' : '')
                    + (isInPath ? ' mq-in-path' : '')
                    + (isKinMode && isInPath ? ' mq-kin-bridge' : '')
                    + (isKinLca ? ' mq-kin-lca-card' : '')
                    + (isPendingA ? ' mq-kin-pending-a' : '')
                    + (isPendingB ? ' mq-kin-pending-b' : '')
                    + (isPickableA ? ' mq-kin-pickable-a' : '')
                    + (isPickableB ? ' mq-kin-pickable-b' : '')
                    + (isSelected ? ' mq-is-selected' : '')
                    + (isDimmed ? ' mq-dimmed' : '');
                cardEl.style.left = left.toFixed(1) + 'px';
                cardEl.style.top = top.toFixed(1) + 'px';
                cardEl.setAttribute('dir', 'rtl');

                // Kinship badges floating cleanly on top edge of LCA / Person A / Person B (including pending pick state)
                if (isKinLca && !activeKinship.isDirectMarriage) {
                    const tag = document.createElement('span');
                    tag.className = 'mq-node-kin-tag mq-node-kin-lca';
                    if (activeKinship.secondaryLcaId && activeKinship.secondaryLcaId === n.id) {
                        tag.textContent = (n.gender === 'female') ? '★ الأصل المشترك (الأم/الجدة)' : '★ الأصل المشترك';
                    } else {
                        tag.textContent = isKinA ? '★ الجد المشترك • الطرف 1' : (isKinB ? '★ الجد المشترك • الطرف 2' : '★ الجد المشترك');
                    }
                    cardEl.appendChild(tag);
                } else if (isKinA || isPendingA) {
                    const tag = document.createElement('span');
                    tag.className = 'mq-node-kin-tag mq-node-kin-a';
                    tag.textContent = isKinB ? 'الطرف 1 و 2' : (isPendingA ? 'الطرف 1 ✓' : 'الطرف 1');
                    cardEl.appendChild(tag);
                } else if (isKinB || isPendingB) {
                    const tag = document.createElement('span');
                    tag.className = 'mq-node-kin-tag mq-node-kin-b';
                    tag.textContent = isPendingB ? 'الطرف 2 ✓' : 'الطرف 2';
                    cardEl.appendChild(tag);
                }

                // Colored branch ribbon
                const ribbon = document.createElement('span');
                ribbon.className = 'mq-node-ribbon';
                ribbon.style.background = n.color || '#2B6466';
                cardEl.appendChild(ribbon);

                // Avatar medallion (real photo / crown for root / crisp single Arabic initial)
                const av = document.createElement('div');
                av.className = 'mq-node-avatar';
                if (n.photo) {
                    const img = document.createElement('img');
                    img.src = PHOTO_BASE_URL + encodeURIComponent(n.photo);
                    img.alt = '';
                    img.onerror = function () {
                        av.textContent = getInitials(n.short_name || n.full_name);
                        av.appendChild(dot);
                    };
                    av.appendChild(img);
                } else if (isRoot) {
                    av.innerHTML = '<i class="bx bxs-crown" style="font-size:18px;"></i>';
                } else {
                    av.textContent = getInitials(n.short_name || n.full_name);
                }
                const dot = document.createElement('span');
                dot.className = 'mq-node-dot';
                av.appendChild(dot);
                cardEl.appendChild(av);

                // Name + subtitle
                const info = document.createElement('div');
                info.className = 'mq-node-info';

                const nameDiv = document.createElement('div');
                nameDiv.className = 'mq-node-name';
                nameDiv.textContent = n.full_name;
                nameDiv.title = n.full_name;
                info.appendChild(nameDiv);

                const metaDiv = document.createElement('div');
                metaDiv.className = 'mq-node-meta';
                metaDiv.textContent = buildSubtitle(n);
                info.appendChild(metaDiv);

                cardEl.appendChild(info);

                // Honor star if present
                if (n.honor_badge) {
                    const star = document.createElement('span');
                    star.className = 'mq-node-star';
                    star.textContent = '★';
                    star.title = n.honor_badge;
                    cardEl.appendChild(star);
                }

                // Interactive expand / collapse pill
                if (hasKids) {
                    const descendantsBelow = Math.max(kids.length, (n.subtree_count || 1) - 1);
                    const toggleBtn = document.createElement('button');
                    toggleBtn.type = 'button';
                    toggleBtn.className = 'mq-node-toggle' + (isExpanded ? ' mq-expanded' : '');
                    toggleBtn.textContent = isExpanded ? '−' : ('+' + descendantsBelow);
                    toggleBtn.title = isExpanded ? 'طي هذا الفرع' : ('توسيع ' + descendantsBelow + ' فرداً');
                    toggleBtn.addEventListener('click', function (ev) {
                        ev.stopPropagation();
                        toggleExpand(n.id);
                    });
                    cardEl.appendChild(toggleBtn);
                }

                // Click node card -> either pick directly for Kinship Comparison OR select + open drawer
                cardEl.addEventListener('click', function (ev) {
                    ev.stopPropagation();
                    if (dragMoved) return;
                    if (handleNodeClickForKinship(n)) {
                        return;
                    }
                    selectedId = n.id;
                    openMemberDrawer(n);
                    renderTree(false);
                });

                // Double click -> toggle expand
                cardEl.addEventListener('dblclick', function (ev) {
                    ev.stopPropagation();
                    if (hasKids) {
                        toggleExpand(n.id);
                    }
                });

                frag.appendChild(cardEl);
            });
            nodesLayer.appendChild(frag);

            if (shouldFit) {
                fitToCanvas();
            } else {
                applyTransform();
            }
        }

        function toggleExpand(id) {
            if (expandedIds.has(id)) {
                expandedIds.delete(id);
            } else {
                expandedIds.add(id);
            }
            renderTree(false);
            focusNode(id);
        }

        function expandPathAndFocus(id) {
            const chain = getLineageChain(id);
            chain.forEach((ancestor, idx) => {
                if (idx < chain.length - 1) {
                    expandedIds.add(ancestor.id);
                }
            });
            // Also expand target's direct children if it's a major branch
            const target = byId.get(id);
            if (target && (childrenMap.get(id) || []).length > 0 && target.generation <= 3) {
                expandedIds.add(id);
            }
            selectedId = id;
            if (target) {
                openMemberDrawer(target);
            }
            renderTree(false);
            focusNode(id);
        }

        function openMemberDrawer(n) {
            const drawer = document.getElementById('mqDetailDrawer');
            const avatarEl = document.getElementById('mqDrawerAvatar');
            const nameEl = document.getElementById('mqDrawerName');
            const genEl = document.getElementById('mqDrawerGenBadge');
            const badgesEl = document.getElementById('mqDrawerBadges');
            const kidsEl = document.getElementById('mqDrawerDirectKids');
            const subEl = document.getElementById('mqDrawerSubtree');
            const datesEl = document.getElementById('mqDrawerDatesBox');
            const tombEl = document.getElementById('mqDrawerTombBox');
            const lineageEl = document.getElementById('mqDrawerLineage');
            const editBtn = document.getElementById('mqDrawerEditBtn');
            const addChildBtn = document.getElementById('mqDrawerAddChildBtn');
            const toggleBtn = document.getElementById('mqDrawerToggleBranchBtn');

            if (n.photo) {
                avatarEl.innerHTML = '';
                const img = document.createElement('img');
                img.src = PHOTO_BASE_URL + encodeURIComponent(n.photo);
                img.alt = '';
                img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
                img.onerror = function () {
                    avatarEl.textContent = getInitials(n.short_name || n.full_name);
                };
                avatarEl.appendChild(img);
            } else {
                avatarEl.textContent = getInitials(n.short_name || n.full_name);
            }

            const isFem = n.gender === 'female';
            genEl.textContent = 'الجيل ' + n.generation
                + (n.relation_type === 'root' ? ' • الجد المؤسس' : '')
                + (n.relation_type === 'spouse' ? (isFem ? ' • زوجة في العائلة' : ' • صهر العائلة') : '');
            nameEl.textContent = n.full_name;

            badgesEl.innerHTML = '';
            const statusSpan = document.createElement('span');
            statusSpan.className = 'badge ' + (n.is_deceased ? 'bg-secondary' : 'bg-success');
            statusSpan.textContent = n.is_deceased
                ? (isFem ? 'رحمها الله (متوفاة)' : 'رحمه الله (متوفى)')
                : (isFem ? 'حية (حفظها الله)' : 'حي (حفظه الله)');
            badgesEl.appendChild(statusSpan);

            if (n.honor_badge) {
                const h = document.createElement('span');
                h.className = 'badge bg-warning text-dark';
                h.textContent = '★ ' + n.honor_badge;
                badgesEl.appendChild(h);
            }
            if (n.occupation) {
                const occ = document.createElement('span');
                occ.className = 'badge bg-light text-dark border';
                occ.textContent = n.occupation;
                badgesEl.appendChild(occ);
            }

            kidsEl.textContent = n.direct_children;
            subEl.textContent = n.subtree_count;

            let datesHtml = '';
            if (n.birth_date) {
                datesHtml += `<div><i class="bx bx-calendar text-primary"></i> الميلاد: <strong>${escapeHtml(n.birth_date)}</strong></div>`;
            }
            if (n.death_date) {
                datesHtml += `<div><i class="bx bx-calendar-x text-secondary"></i> الوفاة: <strong>${escapeHtml(n.death_date)}</strong></div>`;
            }
            if (n.death_note) {
                datesHtml += `<div class="mt-1 p-2 rounded bg-light border small">${escapeHtml(n.death_note)}</div>`;
            }
            datesEl.innerHTML = datesHtml || '<span class="text-muted">لا توجد تواريخ مسجلة</span>';

            if (n.linked_tomb_id) {
                const tombEditUrl = EDIT_TOMB_URL_TPL.replace('__ID__', n.linked_tomb_id);
                tombEl.innerHTML = `
                    <div class="p-2 rounded-3 d-flex align-items-center justify-content-between gap-2" style="background:#fdf8e8;border:1px solid #ecd693;">
                        <div class="small">
                            <div class="fw-bold text-dark"><i class="bx bx-map-pin text-warning"></i> مرتبط بمرقد موثّق</div>
                            <div class="text-muted">${escapeHtml(n.tomb_name || ('مرقد #' + n.linked_tomb_id))}${n.tomb_block ? ' • بلوك ' + escapeHtml(n.tomb_block) : ''}</div>
                        </div>
                        <a href="${escapeHtml(tombEditUrl)}" class="btn btn-xs btn-warning py-1 px-2" style="font-size:11px;">المرقد</a>
                    </div>`;
            } else if (n.is_deceased) {
                tombEl.innerHTML = `
                    <div class="p-2 rounded-3 d-flex align-items-center justify-content-between gap-2 bg-light border">
                        <span class="small text-muted">غير مرتبط بمرقد بعد</span>
                        <a href="${escapeHtml(TOMB_MATCH_URL)}" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px;">مطابقة ذكية</a>
                    </div>`;
            } else {
                tombEl.innerHTML = '';
            }

            lineageEl.innerHTML = '';
            const chain = getLineageChain(n.id);
            chain.forEach((anc, idx) => {
                const pill = document.createElement('span');
                pill.className = 'mq-lineage-pill';
                pill.textContent = (idx + 1) + '. ' + (anc.short_name || anc.full_name);
                pill.title = anc.full_name;
                pill.addEventListener('click', () => expandPathAndFocus(anc.id));
                lineageEl.appendChild(pill);
            });

            editBtn.href = EDIT_MEMBER_URL_TPL.replace('__ID__', n.id);
            addChildBtn.href = ADD_CHILD_BASE_URL + '?parent_id=' + n.id;

            const kinDrawerBtn = document.getElementById('mqDrawerKinshipBtn');
            if (kinDrawerBtn) {
                kinDrawerBtn.innerHTML = `<i class="bx bx-git-compare"></i> ${isFem ? 'قارن قرابتها مع فرد آخر' : 'قارن قرابته مع فرد آخر'}`;
                kinDrawerBtn.onclick = () => {
                    drawer.classList.remove('open');
                    openKinshipWithPersonA(n);
                };
            }

            const hasKids = (childrenMap.get(n.id) || []).length > 0;
            toggleBtn.classList.toggle('d-none', !hasKids);
            toggleBtn.onclick = () => toggleExpand(n.id);

            drawer.classList.add('open');
        }

        // Pan & Zoom interactions
        let isDragging = false;
        let dragMoved = false;
        let dragStartX = 0, dragStartY = 0, startTx = 0, startTy = 0;

        stage.addEventListener('pointerdown', function (e) {
            if (e.target.closest('.mq-detail-drawer') || e.target.closest('.mq-node-toggle')) return;
            isDragging = true;
            dragMoved = false;
            dragStartX = e.clientX;
            dragStartY = e.clientY;
            startTx = tx;
            startTy = ty;
        });

        window.addEventListener('pointermove', function (e) {
            if (!isDragging) return;
            const dx = e.clientX - dragStartX;
            const dy = e.clientY - dragStartY;
            if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
                dragMoved = true;
            }
            tx = startTx + dx;
            ty = startTy + dy;
            applyTransform();
        });

        window.addEventListener('pointerup', function () {
            isDragging = false;
        });

        // Only zoom on wheel when holding Ctrl/Meta or in Fullscreen (never hijacks page scroll!)
        stage.addEventListener('wheel', function (e) {
            const isFs = card.classList.contains('mq-fullscreen');
            if (!e.ctrlKey && !e.metaKey && !isFs) return;
            e.preventDefault();
            const factor = e.deltaY < 0 ? 1.12 : 0.89;
            const rect = stage.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            const my = e.clientY - rect.top;
            const newScale = Math.min(1.8, Math.max(0.18, scale * factor));
            tx = mx - (mx - tx) * (newScale / scale);
            ty = my - (my - ty) * (newScale / scale);
            scale = newScale;
            applyTransform();
        }, { passive: false });

        // Clicking empty canvas background closes drawer
        stage.addEventListener('click', function (e) {
            if (dragMoved) return;
            if (e.target.closest('.mq-node-card') || e.target.closest('.mq-detail-drawer')) return;
            document.getElementById('mqDetailDrawer').classList.remove('open');
            selectedId = null;
            renderTree(false);
        });

        document.getElementById('mqDrawerClose').addEventListener('click', function () {
            document.getElementById('mqDetailDrawer').classList.remove('open');
            selectedId = null;
            renderTree(false);
        });

        // Toolbar Buttons
        document.getElementById('mqBtnPreset3').addEventListener('click', () => {
            if (activeKinship) {
                activeKinship = null;
                if (kinResultBox) kinResultBox.classList.remove('show');
            }
            setPresetDepth(3);
        });
        document.getElementById('mqBtnPreset4').addEventListener('click', () => {
            if (activeKinship) {
                activeKinship = null;
                if (kinResultBox) kinResultBox.classList.remove('show');
            }
            setPresetDepth(4);
        });
        document.getElementById('mqBtnFit').addEventListener('click', fitToCanvas);
        document.getElementById('mqBtnZoomIn').addEventListener('click', () => {
            const rect = stage.getBoundingClientRect();
            const cx = rect.width / 2, cy = rect.height / 2;
            const ns = Math.min(1.8, scale * 1.2);
            tx = cx - (cx - tx) * (ns / scale);
            ty = cy - (cy - ty) * (ns / scale);
            scale = ns;
            applyTransform();
        });
        document.getElementById('mqBtnZoomOut').addEventListener('click', () => {
            const rect = stage.getBoundingClientRect();
            const cx = rect.width / 2, cy = rect.height / 2;
            const ns = Math.max(0.18, scale * 0.82);
            tx = cx - (cx - tx) * (ns / scale);
            ty = cy - (cy - ty) * (ns / scale);
            scale = ns;
            applyTransform();
        });

        // Light / Royal Dark Canvas Toggle
        document.getElementById('mqBtnTheme').addEventListener('click', function () {
            isLightStage = !isLightStage;
            stage.classList.toggle('mq-stage-light', isLightStage);
            this.querySelector('i').className = isLightStage ? 'bx bx-moon' : 'bx bx-sun';
            renderTree(false);
        });

        // Fullscreen Toggle
        const fsBtn = document.getElementById('mqBtnFullscreen');
        function toggleFullscreen(forceExit) {
            const shouldEnter = forceExit ? false : !card.classList.contains('mq-fullscreen');
            card.classList.toggle('mq-fullscreen', shouldEnter);
            document.body.style.overflow = shouldEnter ? 'hidden' : '';
            fsBtn.querySelector('i').className = shouldEnter ? 'bx bx-exit-fullscreen' : 'bx bx-fullscreen';
            setTimeout(fitToCanvas, 60);
        }
        fsBtn.addEventListener('click', () => toggleFullscreen(false));
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && card.classList.contains('mq-fullscreen')) {
                toggleFullscreen(true);
            }
        });

        // Export high-resolution 2x PNG snapshot with native RTL Arabic Canvas rendering
        document.getElementById('mqBtnExportPng').addEventListener('click', function () {
            if (layoutPositions.size === 0) return;
            let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
            layoutPositions.forEach(pos => {
                minX = Math.min(minX, pos.x - NODE_W / 2);
                maxX = Math.max(maxX, pos.x + NODE_W / 2);
                minY = Math.min(minY, pos.y);
                maxY = Math.max(maxY, pos.y + NODE_H + 26);
            });

            const pad = 48;
            const width = Math.max(600, (maxX - minX) + pad * 2);
            const height = Math.max(400, (maxY - minY) + pad * 2);
            const dpr = Math.min(2, Math.max(1, 3200 / Math.max(width, height)));

            const canvas = document.createElement('canvas');
            canvas.width = Math.round(width * dpr);
            canvas.height = Math.round(height * dpr);
            const ctx = canvas.getContext('2d');
            ctx.scale(dpr, dpr);

            // Background
            ctx.fillStyle = isLightStage ? '#f4f8f8' : '#0d262b';
            ctx.fillRect(0, 0, width, height);

            const ox = pad - minX;
            const oy = pad - minY;
            const highlightSet = activeKinship ? activeKinship.bridgeSet : (selectedId ? getAncestorsSet(selectedId) : new Set());

            // Draw links
            layoutPositions.forEach(pos => {
                const n = pos.node;
                if (!n.parent_id || !layoutPositions.has(n.parent_id)) return;
                const pPos = layoutPositions.get(n.parent_id);
                const x1 = pPos.x + ox;
                const y1 = pPos.y + NODE_H + 10 + oy;
                const x2 = pos.x + ox;
                const y2 = pos.y + oy;
                const midY = y1 + (y2 - y1) * 0.52;
                const isHl = highlightSet.has(n.id) && highlightSet.has(n.parent_id);

                ctx.beginPath();
                ctx.moveTo(x1, y1);
                ctx.bezierCurveTo(x1, midY, x2, midY, x2, y2);
                ctx.strokeStyle = isHl ? '#f6d87d' : (isLightStage ? 'rgba(15,41,46,0.28)' : 'rgba(212,175,55,0.45)');
                ctx.lineWidth = isHl ? 3.2 : 1.8;
                ctx.stroke();
            });

            // Rounded rect helper
            function roundRect(x, y, w, h, r) {
                ctx.beginPath();
                ctx.moveTo(x + r, y);
                ctx.arcTo(x + w, y, x + w, y + h, r);
                ctx.arcTo(x + w, y + h, x, y + h, r);
                ctx.arcTo(x, y + h, x, y, r);
                ctx.arcTo(x, y, x + w, y, r);
                ctx.closePath();
            }

            // Draw cards
            layoutPositions.forEach(pos => {
                const n = pos.node;
                const x = pos.x - NODE_W / 2 + ox;
                const y = pos.y + oy;
                const isRoot = n.generation === 1;

                roundRect(x, y, NODE_W, NODE_H, 13);
                ctx.fillStyle = isRoot ? '#15373c' : (isLightStage ? '#ffffff' : '#122f35');
                ctx.fill();
                ctx.lineWidth = isRoot ? 2.2 : 1.2;
                ctx.strokeStyle = isRoot ? '#d4af37' : (isLightStage ? '#cfdce0' : 'rgba(255,255,255,0.22)');
                ctx.stroke();

                // Color ribbon
                roundRect(x + NODE_W - 5, y + 8, 5, NODE_H - 16, 2.5);
                ctx.fillStyle = n.color || '#2B6466';
                ctx.fill();

                // Avatar circle
                const avX = x + NODE_W - 31;
                const avY = y + NODE_H / 2;
                ctx.beginPath();
                ctx.arc(avX, avY, 17, 0, Math.PI * 2);
                ctx.fillStyle = isRoot ? 'rgba(212,175,55,0.22)' : (isLightStage ? '#eef6f6' : 'rgba(255,255,255,0.09)');
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = n.is_deceased ? '#d4af37' : '#22c55e';
                ctx.stroke();

                ctx.direction = 'rtl';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.font = '700 14px Cairo, sans-serif';
                ctx.fillStyle = isRoot ? '#ffe599' : (isLightStage ? '#0f292e' : '#eaf6f5');
                ctx.fillText(getInitials(n.short_name || n.full_name), avX, avY + 1);

                // Arabic Name & Subtitle (native RTL Canvas shaping)
                ctx.textAlign = 'right';
                ctx.font = '700 12.5px Cairo, sans-serif';
                ctx.fillStyle = isRoot ? '#fff8e1' : (isLightStage ? '#0f292e' : '#f4faf9');
                const dispName = n.full_name.length > 22 ? n.full_name.slice(0, 21) + '…' : n.full_name;
                ctx.fillText(dispName, x + NODE_W - 56, y + 30);

                ctx.font = '600 10.5px Cairo, sans-serif';
                ctx.fillStyle = isRoot ? '#f0cf71' : (isLightStage ? '#5b7277' : '#9ac0c2');
                ctx.fillText(buildSubtitle(n), x + NODE_W - 56, y + 54);
            });

            const a = document.createElement('a');
            a.href = canvas.toDataURL('image/png');
            a.download = 'maraqed-family-tree.png';
            a.click();
        });

        // Filter Pills
        document.querySelectorAll('.mq-filter-pill').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.mq-filter-pill').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                activeFilter = this.getAttribute('data-filter') || 'all';
                renderTree(false);
            });
        });

        // Arabic-Normalized Instant Search
        const searchInput = document.getElementById('mqTreeSearchInput');
        const searchResults = document.getElementById('mqTreeSearchResults');
        const searchClear = document.getElementById('mqTreeSearchClear');

        const indexedSearch = TREE_NODES.map(n => ({
            node: n,
            norm: normalizeArabic(n.full_name + ' ' + (n.short_name || '') + ' ' + (n.occupation || '') + ' ' + (n.honor_badge || '')),
        }));

        searchInput.addEventListener('input', function () {
            const q = normalizeArabic(this.value);
            searchClear.classList.toggle('d-none', !q);
            if (!q) {
                searchResults.style.display = 'none';
                searchResults.innerHTML = '';
                return;
            }

            const matches = indexedSearch.filter(item => item.norm.includes(q)).slice(0, 14);
            if (matches.length === 0) {
                searchResults.innerHTML = '<div class="p-3 text-center text-muted small">لا توجد نتائج مطابقة لهذا الاسم</div>';
                searchResults.style.display = 'block';
                return;
            }

            searchResults.innerHTML = '';
            matches.forEach(({ node }) => {
                const row = document.createElement('div');
                row.className = 'mq-search-item';
                row.innerHTML = `
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="rounded-circle flex-shrink-0" style="width:10px;height:10px;background:${escapeHtml(node.color)};"></span>
                        <div class="min-w-0">
                            <div class="fw-bold text-truncate" style="font-size:13px;color:#0f292e;">${escapeHtml(node.full_name)}</div>
                            <small class="text-muted">الجيل ${escapeHtml(node.generation)} • الأبناء: ${escapeHtml(node.direct_children)}</small>
                        </div>
                    </div>
                    <span class="badge ${node.is_deceased ? 'bg-secondary' : 'bg-success'} flex-shrink-0">
                        ${node.is_deceased ? 'متوفى' : 'حي'}
                    </span>`;
                row.addEventListener('click', function () {
                    searchInput.value = node.full_name;
                    searchResults.style.display = 'none';
                    expandPathAndFocus(node.id);
                });
                searchResults.appendChild(row);
            });
            searchResults.style.display = 'block';
        });

        searchClear.addEventListener('click', function () {
            searchInput.value = '';
            searchClear.classList.add('d-none');
            searchResults.style.display = 'none';
            selectedId = null;
            document.getElementById('mqDetailDrawer').classList.remove('open');
            setPresetDepth(3);
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.mq-search-wrap')) {
                searchResults.style.display = 'none';
            }
            if (!e.target.closest('.mq-kin-input-wrap')) {
                const dA = document.getElementById('mqKinDropA');
                const dB = document.getElementById('mqKinDropB');
                if (dA) dA.style.display = 'none';
                if (dB) dB.style.display = 'none';
            }
        });

        /* ================= 2B. Audited Arabic Kinship Calculator («كاشف صلة القرابة») ================= */
        const kinshipPanel = document.getElementById('mqKinshipPanel');
        const toggleKinBtn = document.getElementById('mqToggleKinshipBtn');
        const closeKinBtn = document.getElementById('mqCloseKinshipBtn');
        const kinInputA = document.getElementById('mqKinInputA');
        const kinInputB = document.getElementById('mqKinInputB');
        const kinPickTreeABtn = document.getElementById('mqKinPickTreeA');
        const kinPickTreeBBtn = document.getElementById('mqKinPickTreeB');
        const kinRepickBBtn = document.getElementById('mqKinRepickBBtn');
        const kinDropA = document.getElementById('mqKinDropA');
        const kinDropB = document.getElementById('mqKinDropB');
        const kinSwapBtn = document.getElementById('mqKinSwapBtn');
        const kinClearBtn = document.getElementById('mqKinClearBtn');
        const kinResultBox = document.getElementById('mqKinResultBox');
        const pickBanner = document.getElementById('mqTreePickBanner');
        const pickBannerText = document.getElementById('mqTreePickBannerText');
        const pickCancelBtn = document.getElementById('mqTreePickCancelBtn');

        function isSpouseNode(node) {
            return Boolean(node && node.relation_type === 'spouse');
        }
        function isFemaleNode(node) {
            return Boolean(node && node.gender === 'female');
        }
        function formatGenCount(steps) {
            if (steps <= 0) return 'نفس الجيل';
            if (steps === 1) return 'جيل واحد';
            if (steps === 2) return 'جيلين';
            if (steps <= 10) return `${steps} أجيال`;
            return `${steps} جيلاً`;
        }
        function ancestorTitle(steps, female, throughMotherAtChild) {
            if (steps === 1) return female ? 'والدة' : 'والد';
            if (steps === 2) {
                if (female) return throughMotherAtChild ? 'جدّة لأم (والدة الأم)' : 'جدّة لأب (والدة الأب)';
                return throughMotherAtChild ? 'جدّ لأم (والد الأم)' : 'جدّ مباشر (والد الأب)';
            }
            if (steps === 3) return female ? 'جدّة ثانية' : 'الجد الثاني (والد الجد)';
            if (steps === 4) return female ? 'جدّة ثالثة' : 'الجد الثالث';
            return female ? `جدّة عليا (${formatGenCount(steps)})` : `الجد الأعلى (${formatGenCount(steps)})`;
        }
        function descendantTitle(steps, female) {
            if (steps === 1) return female ? 'ابنة' : 'ابن';
            if (steps === 2) return female ? 'حفيدة مباشرة' : 'حفيد مباشر';
            if (steps === 3) return female ? 'ابنة الحفيد (الجيل 3)' : 'ابن الحفيد (الجيل 3)';
            return female
                ? `من الحفيدات (بفارق ${formatGenCount(steps)})`
                : `من الأحفاد والذرية (بفارق ${formatGenCount(steps)})`;
        }
        function arabicOrdinalDegree(deg) {
            const map = {
                1: 'الأولى', 2: 'الثانية', 3: 'الثالثة', 4: 'الرابعة', 5: 'الخامسة',
                6: 'السادسة', 7: 'السابعة', 8: 'الثامنة', 9: 'التاسعة', 10: 'العاشرة'
            };
            return map[deg] || String(deg);
        }
        // Exact classical Arabic first-cousin title for person X (gender femX) whose parent is sibX, relative to person Y whose parent is sibY
        function firstCousinTitle(femX, femSibX, femSibY) {
            if (!femSibY && !femSibX) return femX ? 'ابنة عمّ' : 'ابن عمّ';
            if (!femSibY && femSibX) return femX ? 'ابنة عمّة' : 'ابن عمّة';
            if (femSibY && !femSibX) return femX ? 'ابنة خال' : 'ابن خال';
            return femX ? 'ابنة خالة' : 'ابن خالة';
        }
        // Extracts true generational blood nodes strictly below lcaIdx (skipping 0-step spouse connectors)
        function extractBloodSteps(path, lcaIdx) {
            const arr = [];
            for (let i = lcaIdx + 1; i < path.length; i++) {
                if (!isSpouseNode(path[i])) arr.push(path[i]);
            }
            return arr;
        }
        function hasFemaleIntermediate(bloodArr) {
            for (let i = 0; i < bloodArr.length - 1; i++) {
                if (isFemaleNode(bloodArr[i])) return true;
            }
            return false;
        }

        function analyzeKinship(personA, personB) {
            const pathA = getLineageChain(personA.id);
            const pathB = getLineageChain(personB.id);
            if (!pathA.length || !pathB.length) return null;

            let lcaIdx = -1;
            const minLen = Math.min(pathA.length, pathB.length);
            for (let i = 0; i < minLen; i++) {
                if (pathA[i].id === pathB[i].id) lcaIdx = i;
                else break;
            }
            if (lcaIdx < 0) return null;

            const lca = pathA[lcaIdx];
            const bloodA = extractBloodSteps(pathA, lcaIdx);
            const bloodB = extractBloodSteps(pathB, lcaIdx);
            const stepsA = bloodA.length;
            const stepsB = bloodB.length;
            const genDiff = Math.abs(stepsA - stepsB);
            const hasFemA = hasFemaleIntermediate(bloodA);
            const hasFemB = hasFemaleIntermediate(bloodB);

            const bridgeSet = new Set();
            for (let i = lcaIdx; i < pathA.length; i++) bridgeSet.add(pathA[i].id);
            for (let i = lcaIdx; i < pathB.length; i++) bridgeSet.add(pathB[i].id);

            const directSpouses =
                (pathA.length === lcaIdx + 1 && pathB.length === lcaIdx + 2 && isSpouseNode(pathB[pathB.length - 1])) ||
                (pathB.length === lcaIdx + 1 && pathA.length === lcaIdx + 2 && isSpouseNode(pathA[pathA.length - 1]));

            // Detect external spouse endpoints (excluding direct spouses AND excluding when the spouse IS a direct ancestor of the other person!)
            const inLawA = (!directSpouses && personA.id !== personB.id && isSpouseNode(personA) && lcaIdx < pathA.length - 1 && pathA.length >= 2)
                ? pathA[pathA.length - 2] : null;
            const inLawB = (!directSpouses && personA.id !== personB.id && isSpouseNode(personB) && lcaIdx < pathB.length - 1 && pathB.length >= 2)
                ? pathB[pathB.length - 2] : null;

            // Resolve couple ancestor cleanly when LCA is a spouse connector (e.g. husband of a daughter in the tree)
            let effectiveLca = lca;
            let secondaryLcaId = null;
            let ancestorName = lca.full_name;
            if (!directSpouses && personA.id !== personB.id) {
                if (isSpouseNode(lca) && lcaIdx >= 1 && stepsA > 0 && stepsB > 0) {
                    const memberSpouse = pathA[lcaIdx - 1];
                    bridgeSet.add(memberSpouse.id);
                    secondaryLcaId = memberSpouse.id;
                    ancestorName = isFemaleNode(memberSpouse)
                        ? `${lca.full_name} وزوجته ${memberSpouse.full_name}`
                        : `${memberSpouse.full_name} وزوجته ${lca.full_name}`;
                } else if (isFemaleNode(lca) && pathA[lcaIdx + 1] && isSpouseNode(pathA[lcaIdx + 1]) && pathB[lcaIdx + 1] && pathA[lcaIdx + 1].id === pathB[lcaIdx + 1].id) {
                    effectiveLca = pathA[lcaIdx + 1];
                    secondaryLcaId = lca.id;
                    ancestorName = `${pathA[lcaIdx + 1].full_name} وزوجته ${lca.full_name}`;
                }
            }

            const nameA = personA.full_name;
            const nameB = personB.full_name;
            const femA = isFemaleNode(personA);
            const femB = isFemaleNode(personB);

            let badgeTitle = '', relAB = '', relBA = '', explanation = '';

            if (personA.id === personB.id) {
                badgeTitle = 'نفس الفرد';
                relAB = `تم اختيار «${nameA}» في كلا الطرفين`;
                relBA = 'اختر اسماً آخر في الطرف الثاني للمقارنة';
                explanation = 'اختر فردين مختلفين من الشجرة لمعرفة الجد المشترك وصلة القرابة الدقيقة بينهما.';
            } else if (directSpouses) {
                badgeTitle = 'زوجان (مصاهرة مباشرة)';
                relAB = femA ? `«${nameA}» هي زوجة «${nameB}»` : `«${nameA}» هو زوج «${nameB}»`;
                relBA = femB ? `«${nameB}» هي زوجة «${nameA}»` : `«${nameB}» هو زوج «${nameA}»`;
                explanation = 'علاقة زواج ومصاهرة موثّقة في شجرة العائلة تتفرع منها ذريتهما.';
            } else if (inLawA || inLawB) {
                if (inLawA && inLawB) {
                    badgeTitle = 'قرابة مصاهرة في العائلة';
                    relAB = `«${nameA}» (${femA ? 'زوجة' : 'زوج'} «${inLawA.full_name}»)`;
                    relBA = `«${nameB}» (${femB ? 'زوجة' : 'زوج'} «${inLawB.full_name}»)`;
                    explanation = `يرتبط الطرفان بالمصاهرة مع العائلة، ويلتقي نسب شريكيهما في الجد المشترك «${ancestorName}».`;
                } else {
                    const isASpouse = Boolean(inLawA);
                    const sp = isASpouse ? personA : personB;
                    const partner = isASpouse ? inLawA : inLawB;
                    const rel = isASpouse ? personB : personA;
                    const stepsPartner = isASpouse ? stepsA : stepsB;
                    const stepsRel = isASpouse ? stepsB : stepsA;
                    const bloodPartner = isASpouse ? bloodA : bloodB;
                    const bloodRel = isASpouse ? bloodB : bloodA;

                    const sFem = isFemaleNode(sp);
                    const pFem = isFemaleNode(partner);
                    const rFem = isFemaleNode(rel);
                    const sw = sFem ? 'زوجة' : 'زوج';
                    const pw = sFem ? 'زوج' : 'زوجة';

                    let lineSp = '', lineRel = '';

                    if (stepsRel === 0 && stepsPartner === 1) {
                        badgeTitle = sFem
                            ? `كنّة و${rFem ? 'حماتها' : 'حموها'} (مصاهرة مباشرة)`
                            : `صهر و${rFem ? 'حماته' : 'حموه'} (مصاهرة مباشرة)`;
                        lineSp = `«${sp.full_name}» ${sFem ? 'هي كنّة' : 'هو صهر'} «${rel.full_name}» (${sw} ${pFem ? 'ابنته' : 'ابنه'} «${partner.full_name}»)`;
                        lineRel = `«${rel.full_name}» ${rFem ? 'هي والدة' : 'هو والد'} ${pw} «${sp.full_name}» («${partner.full_name}»)`;
                        explanation = `علاقة مصاهرة مباشرة؛ حيث يرتبط «${sp.full_name}» بالزواج من «${partner.full_name}» ${pFem ? 'ابنة' : 'ابن'} «${rel.full_name}».`;
                    } else if (stepsRel === 0 && stepsPartner >= 2) {
                        const pParentFem = bloodPartner.length >= 2 ? isFemaleNode(bloodPartner[bloodPartner.length - 2]) : false;
                        const descW = descendantTitle(stepsPartner, pFem);
                        const ancW = ancestorTitle(stepsPartner, rFem, pParentFem);
                        badgeTitle = 'مصاهرة مع أصول العائلة';
                        lineSp = `«${sp.full_name}» ${sFem ? 'هي' : 'هو'} ${sw} ${descW} لـ «${rel.full_name}» («${partner.full_name}»)`;
                        lineRel = `«${rel.full_name}» ${rFem ? 'هي' : 'هو'} ${ancW} لـ ${pw} «${sp.full_name}»`;
                        explanation = `يمتد نسب «${partner.full_name}» إلى «${rel.full_name}» عبر ${formatGenCount(stepsPartner)}، ويرتبط «${sp.full_name}» بها بالمصاهرة.`;
                    } else if (stepsRel === 1 && stepsPartner === 1) {
                        badgeTitle = `مصاهرة (${sw} ${pFem ? 'الأخت' : 'الأخ'})`;
                        lineSp = `«${sp.full_name}» ${sFem ? 'هي' : 'هو'} ${sw} ${pFem ? 'أخت' : 'أخ'} «${rel.full_name}» («${partner.full_name}»)`;
                        lineRel = `«${rel.full_name}» ${rFem ? 'هي أخت' : 'هو أخو'} ${pw} «${sp.full_name}» («${partner.full_name}»)`;
                        explanation = `علاقة مصاهرة؛ حيث يجتمع «${partner.full_name}» و«${rel.full_name}» في والدهما المشترك «${ancestorName}».`;
                    } else if (stepsPartner === 1 && stepsRel === 2) {
                        const sibOnRel = bloodRel[0];
                        const uw = isFemaleNode(sibOnRel) ? (pFem ? 'خالة' : 'خال') : (pFem ? 'عمّة' : 'عمّ');
                        const nw = isFemaleNode(sibOnRel) ? (rFem ? 'ابنة أخت' : 'ابن أخت') : (rFem ? 'ابنة أخ' : 'ابن أخ');
                        badgeTitle = `مصاهرة (${sw} ال${uw})`;
                        lineSp = `«${sp.full_name}» ${sFem ? 'هي' : 'هو'} ${sw} ${uw} «${rel.full_name}» («${partner.full_name}»)`;
                        lineRel = `«${rel.full_name}» ${rFem ? 'هي' : 'هو'} ${nw} ${pw} «${sp.full_name}» («${partner.full_name}»)`;
                        explanation = `علاقة مصاهرة عبر «${partner.full_name}» التي تلتقي مع «${rel.full_name}» في الجد المشترك «${ancestorName}».`;
                    } else if (stepsPartner === 2 && stepsRel === 1) {
                        const sibOnPartner = bloodPartner[0];
                        const uw = isFemaleNode(sibOnPartner) ? (rFem ? 'خالة' : 'خال') : (rFem ? 'عمّة' : 'عمّ');
                        const nw = isFemaleNode(sibOnPartner) ? (pFem ? 'ابنة أخت' : 'ابن أخت') : (pFem ? 'ابنة أخ' : 'ابن أخ');
                        badgeTitle = `مصاهرة (${sw} ${nw})`;
                        lineSp = `«${sp.full_name}» ${sFem ? 'هي' : 'هو'} ${sw} ${nw} «${rel.full_name}» («${partner.full_name}»)`;
                        lineRel = `«${rel.full_name}» ${rFem ? 'هي' : 'هو'} ${uw} ${pw} «${sp.full_name}» («${partner.full_name}»)`;
                        explanation = `علاقة مصاهرة عبر «${partner.full_name}» التي تلتقي مع «${rel.full_name}» في الجد المشترك «${ancestorName}».`;
                    } else {
                        badgeTitle = sFem ? 'مصاهرة (زوجة في العائلة)' : 'مصاهرة (صهر العائلة)';
                        lineSp = `«${sp.full_name}» ${sFem ? 'هي' : 'هو'} ${sw} «${partner.full_name}»`;
                        lineRel = `يلتقي نسب «${rel.full_name}» مع «${partner.full_name}» في الجد المشترك «${ancestorName}»`;
                        explanation = `علاقة مصاهرة عبر «${partner.full_name}»؛ حيث يلتقي النسب مع «${rel.full_name}» في الجد المشترك «${ancestorName}».`;
                    }

                    relAB = isASpouse ? lineSp : lineRel;
                    relBA = isASpouse ? lineRel : lineSp;
                }
            } else if (stepsA === 0 && stepsB >= 1) {
                const parentOfB = bloodB.length >= 2 ? bloodB[bloodB.length - 2] : null;
                const anc = ancestorTitle(stepsB, femA, isFemaleNode(parentOfB));
                const desc = descendantTitle(stepsB, femB);
                const prep = stepsB === 1 ? '' : 'لـ ';
                badgeTitle = stepsB === 1
                    ? (femA ? (femB ? 'أمّ وابنتها' : 'أمّ وابنها') : (femB ? 'أبٌ وابنته' : 'أبٌ وابنه'))
                    : `${femA ? 'جدّة' : 'جدٌّ'} و${femB ? 'حفيدة' : 'حفيد'} (${formatGenCount(stepsB)})`;
                relAB = `«${nameA}» ${femA ? 'هي' : 'هو'} ${anc} ${prep}«${nameB}»`;
                relBA = `«${nameB}» ${femB ? 'هي' : 'هو'} ${desc} ${prep}«${nameA}»`;
                explanation = `يمتد النسب المباشر من «${nameA}» نزولاً عبر ${formatGenCount(stepsB)} إلى «${nameB}».`;
            } else if (stepsB === 0 && stepsA >= 1) {
                const parentOfA = bloodA.length >= 2 ? bloodA[bloodA.length - 2] : null;
                const anc = ancestorTitle(stepsA, femB, isFemaleNode(parentOfA));
                const desc = descendantTitle(stepsA, femA);
                const prep = stepsA === 1 ? '' : 'لـ ';
                badgeTitle = stepsA === 1
                    ? (femA ? (femB ? 'ابنة ووالدتها' : 'ابنة ووالدها') : (femB ? 'ابنٌ ووالدته' : 'ابنٌ ووالده'))
                    : `${femA ? 'حفيدة' : 'حفيدٌ'} و${femB ? 'جدّته' : 'جدّه'} (${formatGenCount(stepsA)})`;
                relAB = `«${nameA}» ${femA ? 'هي' : 'هو'} ${desc} ${prep}«${nameB}»`;
                relBA = `«${nameB}» ${femB ? 'هي' : 'هو'} ${anc} ${prep}«${nameA}»`;
                explanation = `يرتفع نسب «${nameA}» مباشرةً عبر ${formatGenCount(stepsA)} إلى «${nameB}».`;
            } else if (stepsA === 1 && stepsB === 1) {
                badgeTitle = (!femA && !femB) ? 'أخوان' : (femA && femB ? 'أختان' : 'أخ وأخت');
                relAB = `«${nameA}» ${femA ? 'هي أخت' : 'هو أخ'} «${nameB}»`;
                relBA = `«${nameB}» ${femB ? 'هي أخت' : 'هو أخ'} «${nameA}»`;
                explanation = `يجتمعان مباشرةً في أصلهما المشترك «${ancestorName}» في نفس الجيل.`;
            } else if (stepsA === 1 && stepsB === 2) {
                // Exact parent of B is bloodB[0] (sibling of A!)
                const parentBIsFem = isFemaleNode(bloodB[0]);
                const uw = parentBIsFem ? (femA ? 'خالة' : 'خال') : (femA ? 'عمّة' : 'عمّ');
                const nw = parentBIsFem ? (femB ? 'ابنة أخت' : 'ابن أخت') : (femB ? 'ابنة أخ' : 'ابن أخ');
                badgeTitle = `${uw} و${nw}`;
                relAB = `«${nameA}» ${femA ? 'هي' : 'هو'} ${uw} «${nameB}»`;
                relBA = `«${nameB}» ${femB ? 'هي' : 'هو'} ${nw} «${nameA}»`;
                explanation = `يلتقيان في «${ancestorName}»؛ حيث يفصل الطرف الأول جيلٌ واحد ويفصل الطرف الثاني جيلان عبر «${bloodB[0].full_name}».`;
            } else if (stepsA === 2 && stepsB === 1) {
                // Exact parent of A is bloodA[0] (sibling of B!)
                const parentAIsFem = isFemaleNode(bloodA[0]);
                const uw = parentAIsFem ? (femB ? 'خالة' : 'خال') : (femB ? 'عمّة' : 'عمّ');
                const nw = parentAIsFem ? (femA ? 'ابنة أخت' : 'ابن أخت') : (femA ? 'ابنة أخ' : 'ابن أخ');
                badgeTitle = `${nw} و${uw}`;
                relAB = `«${nameA}» ${femA ? 'هي' : 'هو'} ${nw} «${nameB}»`;
                relBA = `«${nameB}» ${femB ? 'هي' : 'هو'} ${uw} «${nameA}»`;
                explanation = `يلتقيان في «${ancestorName}»؛ حيث يفصل الطرف الثاني جيلٌ واحد ويفصل الطرف الأول جيلان عبر «${bloodA[0].full_name}».`;
            } else if (stepsA === 1 && stepsB >= 3) {
                // bloodB[0] is sibling of A; bloodB[1] is child of that sibling (stepsB - 2 generations above B)
                const sibOnB = bloodB[0];
                const childOfSib = bloodB[1];
                const sibIsFem = isFemaleNode(sibOnB);
                const uw = sibIsFem ? (femA ? 'خالة' : 'خال') : (femA ? 'عمّة' : 'عمّ');
                const remSteps = stepsB - 2;
                const ancOfBWord = remSteps === 1
                    ? (isFemaleNode(childOfSib) ? 'والدة' : 'والد')
                    : (remSteps === 2 ? (isFemaleNode(childOfSib) ? 'جدّة' : 'جدّ') : ancestorTitle(remSteps, isFemaleNode(childOfSib), false));
                badgeTitle = `${uw} الأصول (فارق ${formatGenCount(stepsB - 1)})`;
                relAB = `«${nameA}» ${femA ? 'هي' : 'هو'} ${uw} ${ancOfBWord} «${nameB}»`;
                relBA = `«${nameB}» من ذرية ${sibIsFem ? 'أخت' : 'أخ'} «${nameA}» («${sibOnB.full_name}»)`;
                explanation = `يجتمعان في الجد المشترك «${ancestorName}»؛ يفصل الأول جيلٌ واحد ويفصل الثاني ${formatGenCount(stepsB)}.`;
            } else if (stepsB === 1 && stepsA >= 3) {
                const sibOnA = bloodA[0];
                const childOfSib = bloodA[1];
                const sibIsFem = isFemaleNode(sibOnA);
                const uw = sibIsFem ? (femB ? 'خالة' : 'خال') : (femB ? 'عمّة' : 'عمّ');
                const remSteps = stepsA - 2;
                const ancOfAWord = remSteps === 1
                    ? (isFemaleNode(childOfSib) ? 'والدة' : 'والد')
                    : (remSteps === 2 ? (isFemaleNode(childOfSib) ? 'جدّة' : 'جدّ') : ancestorTitle(remSteps, isFemaleNode(childOfSib), false));
                badgeTitle = `${uw} الأصول (فارق ${formatGenCount(stepsA - 1)})`;
                relAB = `«${nameA}» من ذرية ${sibIsFem ? 'أخت' : 'أخ'} «${nameB}» («${sibOnA.full_name}»)`;
                relBA = `«${nameB}» ${femB ? 'هي' : 'هو'} ${uw} ${ancOfAWord} «${nameA}»`;
                explanation = `يجتمعان في الجد المشترك «${ancestorName}»؛ يفصل الثاني جيلٌ واحد ويفصل الأول ${formatGenCount(stepsA)}.`;
            } else if (stepsA === stepsB) {
                if (stepsA === 2) {
                    const sibAIsFem = isFemaleNode(bloodA[0]);
                    const sibBIsFem = isFemaleNode(bloodB[0]);
                    const titleAB = firstCousinTitle(femA, sibAIsFem, sibBIsFem);
                    const titleBA = firstCousinTitle(femB, sibBIsFem, sibAIsFem);
                    if (!sibAIsFem && !sibBIsFem) {
                        badgeTitle = (!femA && !femB) ? 'ابنا عمّ مباشرين (الدرجة الأولى)' : 'أبناء عمّ مباشرين (الدرجة الأولى)';
                    } else {
                        badgeTitle = `${titleAB} و${titleBA} (الدرجة الأولى)`;
                    }
                    relAB = `«${nameA}» ${femA ? 'هي' : 'هو'} ${titleAB} «${nameB}»`;
                    relBA = `«${nameB}» ${femB ? 'هي' : 'هو'} ${titleBA} «${nameA}»`;
                    explanation = `كلاهما في نفس الجيل تماماً، ويجتمعان في جدّهما المشترك «${ancestorName}».`;
                } else {
                    const ord = arabicOrdinalDegree(stepsA - 1);
                    const mixedMaternal = hasFemA || hasFemB;
                    const kindWord = mixedMaternal ? 'عمومة وخؤولة' : 'عمومة';
                    badgeTitle = `أبناء ${kindWord} من الدرجة ${ord}`;
                    relAB = `«${nameA}» ${femA ? 'ابنة' : 'ابن'} ${kindWord} من الدرجة ${ord} لـ «${nameB}»`;
                    relBA = `«${nameB}» ${femB ? 'ابنة' : 'ابن'} ${kindWord} من الدرجة ${ord} لـ «${nameA}»`;
                    explanation = `كلاهما في نفس المرتبة الجيلية، ويلتقي نسبهما في الجد المشترك «${ancestorName}» على بُعد ${formatGenCount(stepsA)} لكل منهما.`;
                }
            } else if (stepsA < stepsB) {
                const peerOnB = bloodB[stepsA - 1];
                const peerFem = isFemaleNode(peerOnB);
                const targetAnc = genDiff === 1
                    ? (peerFem ? 'والدة' : 'والد')
                    : (genDiff === 2 ? (peerFem ? 'جدّة' : 'جدّ') : ancestorTitle(genDiff, peerFem, false));
                const mixedMaternal = hasFemA || hasFemB;
                badgeTitle = `${mixedMaternal ? 'قرابة' : 'عمومة'} متداخلة (فارق ${formatGenCount(genDiff)})`;
                if (stepsA === 2) {
                    const cTitle = firstCousinTitle(femA, isFemaleNode(bloodA[0]), isFemaleNode(bloodB[0]));
                    relAB = `«${nameA}» ${femA ? 'هي' : 'هو'} ${cTitle} ${targetAnc} «${nameB}»`;
                } else {
                    const ord = arabicOrdinalDegree(stepsA - 1);
                    relAB = `«${nameA}» في مرتبة ${mixedMaternal ? 'قرابة' : 'عمومة'} (الدرجة ${ord}) مع ${targetAnc} «${nameB}»`;
                }
                relBA = `«${nameB}» ${femB ? 'تصغر' : 'يصغر'} «${nameA}» بـ ${formatGenCount(genDiff)} في التفرع العائلي`;
                explanation = `يلتقي نسبهما في الجد المشترك «${ancestorName}»؛ يبعد الأول عنه ${formatGenCount(stepsA)} ويبعد الثاني عنه ${formatGenCount(stepsB)}.`;
            } else {
                const peerOnA = bloodA[stepsB - 1];
                const peerFem = isFemaleNode(peerOnA);
                const targetAnc = genDiff === 1
                    ? (peerFem ? 'والدة' : 'والد')
                    : (genDiff === 2 ? (peerFem ? 'جدّة' : 'جدّ') : ancestorTitle(genDiff, peerFem, false));
                const mixedMaternal = hasFemA || hasFemB;
                badgeTitle = `${mixedMaternal ? 'قرابة' : 'عمومة'} متداخلة (فارق ${formatGenCount(genDiff)})`;
                relAB = `«${nameA}» ${femA ? 'تصغر' : 'يصغر'} «${nameB}» بـ ${formatGenCount(genDiff)} في التفرع العائلي`;
                if (stepsB === 2) {
                    const cTitle = firstCousinTitle(femB, isFemaleNode(bloodB[0]), isFemaleNode(bloodA[0]));
                    relBA = `«${nameB}» ${femB ? 'هي' : 'هو'} ${cTitle} ${targetAnc} «${nameA}»`;
                } else {
                    const ord = arabicOrdinalDegree(stepsB - 1);
                    relBA = `«${nameB}» في مرتبة ${mixedMaternal ? 'قرابة' : 'عمومة'} (الدرجة ${ord}) مع ${targetAnc} «${nameA}»`;
                }
                explanation = `يلتقي نسبهما في الجد المشترك «${ancestorName}»؛ يبعد الثاني عنه ${formatGenCount(stepsB)} ويبعد الأول عنه ${formatGenCount(stepsA)}.`;
            }

            return {
                personA,
                personB,
                lca: effectiveLca,
                secondaryLcaId,
                isDirectMarriage: directSpouses,
                ancestorName,
                pathA,
                pathB,
                bridgeSet,
                stepsA,
                stepsB,
                genDiff,
                badgeTitle,
                relAB,
                relBA,
                explanation,
            };
        }

        function updateKinshipPickUI() {
            const isOpen = kinshipPanel && kinshipPanel.classList.contains('open');
            if (kinPickTreeABtn) kinPickTreeABtn.classList.toggle('active', Boolean(isOpen && kinPickSlot === 'A'));
            if (kinPickTreeBBtn) kinPickTreeBBtn.classList.toggle('active', Boolean(isOpen && kinPickSlot === 'B'));

            if (!pickBanner || !pickBannerText) return;
            if (!isOpen || !kinPickSlot) {
                pickBanner.classList.remove('show');
                return;
            }
            if (kinPickSlot === 'A') {
                pickBannerText.textContent = 'اضغط مباشرةً على أي فرد في الشجرة لاختياره كـ «الطرف 1» (أو ابحث بالاسم أعلاه)';
            } else if (kinPersonA) {
                pickBannerText.textContent = `الطرف 1: «${kinPersonA.full_name}» — اضغط الآن على أي فرد آخر في الشجرة لكشف صلة القرابة فوراً`;
            } else {
                pickBannerText.textContent = 'اضغط مباشرةً على أي فرد في الشجرة لاختياره كـ «الطرف 2»';
            }
            pickBanner.classList.add('show');
        }

        function handleNodeClickForKinship(node) {
            const isOpen = kinshipPanel && kinshipPanel.classList.contains('open');
            if (!isOpen) return false;

            // 1. Explicit pick mode ('A' or 'B') -> 1-click immediate selection from tree!
            if (kinPickSlot === 'A') {
                kinPersonA = node;
                if (kinInputA) kinInputA.value = node.full_name;
                if (kinDropA) kinDropA.style.display = 'none';
                if (kinPersonB && kinPersonB.id !== node.id) {
                    kinPickSlot = null;
                    updateKinshipPickUI();
                    runKinshipComparison();
                } else {
                    if (kinPersonB && kinPersonB.id === node.id) {
                        kinPersonB = null;
                        if (kinInputB) kinInputB.value = '';
                    }
                    kinPickSlot = 'B';
                    updateKinshipPickUI();
                    renderTree(false);
                }
                return true;
            }

            if (kinPickSlot === 'B') {
                if (kinPersonA && kinPersonA.id === node.id) {
                    if (pickBannerText && pickBanner) {
                        pickBannerText.textContent = `«${node.full_name}» مُختار بالفعل كطرف 1 — اضغط على فرد آخر في الشجرة للمقارنة معه`;
                        pickBanner.classList.add('show');
                    }
                    return true;
                }
                kinPersonB = node;
                if (kinInputB) kinInputB.value = node.full_name;
                if (kinDropB) kinDropB.style.display = 'none';
                kinPickSlot = null;
                updateKinshipPickUI();
                runKinshipComparison();
                return true;
            }

            // 2. If a comparison is already displayed and admin clicks a DIFFERENT node on the tree, compare Person A with it immediately!
            if (activeKinship && kinPersonA) {
                const isEndpointOrLca = (node.id === activeKinship.personA.id)
                    || (node.id === activeKinship.personB.id)
                    || (node.id === activeKinship.lca.id)
                    || (activeKinship.secondaryLcaId && node.id === activeKinship.secondaryLcaId);
                if (!isEndpointOrLca) {
                    kinPersonB = node;
                    if (kinInputB) kinInputB.value = node.full_name;
                    runKinshipComparison();
                    return true;
                }
            }

            return false;
        }

        function runKinshipComparison() {
            if (!kinPersonA || !kinPersonB) return;
            const res = analyzeKinship(kinPersonA, kinPersonB);
            if (!res) return;

            if (!activeKinship && !preKinshipExpandedIds) {
                preKinshipExpandedIds = new Set(expandedIds);
            }

            activeKinship = res;
            kinPickSlot = null;
            selectedId = null;
            document.getElementById('mqDetailDrawer').classList.remove('open');
            updateKinshipPickUI();

            // Expand exact paths from root down to BOTH Person A and Person B so the full golden bridge is visible
            expandedIds.clear();
            for (let i = 0; i < res.pathA.length - 1; i++) expandedIds.add(res.pathA[i].id);
            for (let i = 0; i < res.pathB.length - 1; i++) expandedIds.add(res.pathB[i].id);

            // Populate Kinship Result Banner
            document.getElementById('mqKinBadgeTitle').textContent = res.badgeTitle;
            const lcaChip = document.getElementById('mqKinLcaChip');
            if (res.isDirectMarriage) {
                lcaChip.innerHTML = `<i class="bx bx-heart me-1"></i> رابطة مصاهرة وزواج مباشرة`;
                lcaChip.onclick = () => focusNode(res.personA.id);
            } else {
                lcaChip.innerHTML = `<i class="bx bxs-crown me-1"></i> الجد المشترك الأقرب: <strong>${escapeHtml(res.ancestorName)}</strong>`;
                lcaChip.onclick = () => focusNode(res.lca.id);
            }
            document.getElementById('mqKinMetrics').textContent = `الأول ← الأصل: ${res.stepsA} | الثاني ← الأصل: ${res.stepsB} | الفارق: ${res.genDiff}`;
            document.getElementById('mqKinRelAB').textContent = res.relAB;
            document.getElementById('mqKinRelBA').textContent = res.relBA;
            document.getElementById('mqKinExplanation').textContent = res.explanation;
            kinResultBox.classList.add('show');

            renderTree(false);
            fitToSubset(res.bridgeSet);
        }

        function restorePreKinshipExpansion(ensureVisibleNodeId) {
            if (preKinshipExpandedIds && preKinshipExpandedIds.size > 0) {
                expandedIds = new Set(preKinshipExpandedIds);
            } else {
                expandedIds.clear();
                TREE_NODES.forEach(n => {
                    if (n.generation < 3 && (childrenMap.get(n.id) || []).length > 0) {
                        expandedIds.add(n.id);
                    }
                });
            }
            if (ensureVisibleNodeId) {
                const chain = getLineageChain(ensureVisibleNodeId);
                for (let i = 0; i < chain.length - 1; i++) expandedIds.add(chain[i].id);
            }
        }

        function clearKinshipComparison(resetTreeView) {
            activeKinship = null;
            kinPersonA = null;
            kinPersonB = null;
            kinPickSlot = (kinshipPanel && kinshipPanel.classList.contains('open')) ? 'A' : null;
            if (kinInputA) kinInputA.value = '';
            if (kinInputB) kinInputB.value = '';
            if (kinResultBox) kinResultBox.classList.remove('show');
            updateKinshipPickUI();
            if (resetTreeView) {
                restorePreKinshipExpansion(null);
                preKinshipExpandedIds = null;
                renderTree(true);
            } else {
                renderTree(false);
            }
        }

        function openKinshipWithPersonA(node) {
            if (!kinshipPanel) return;
            // Save or restore expanded branches so neighbors of `node` stay visible for immediate 1-click comparison!
            if (activeKinship) {
                activeKinship = null;
                if (kinResultBox) kinResultBox.classList.remove('show');
                restorePreKinshipExpansion(node.id);
            } else {
                preKinshipExpandedIds = new Set(expandedIds);
                const chain = getLineageChain(node.id);
                for (let i = 0; i < chain.length - 1; i++) expandedIds.add(chain[i].id);
            }

            kinshipPanel.classList.add('open');
            kinPersonA = node;
            kinPersonB = null;
            selectedId = null;
            if (kinInputA) kinInputA.value = node.full_name;
            if (kinInputB) kinInputB.value = '';
            kinPickSlot = 'B';
            updateKinshipPickUI();
            renderTree(false);
        }

        function activateTreePickSlot(slot) {
            if (!kinshipPanel) return;
            kinshipPanel.classList.add('open');
            if (activeKinship) {
                activeKinship = null;
                if (kinResultBox) kinResultBox.classList.remove('show');
                if (slot === 'B') {
                    kinPersonB = null;
                    if (kinInputB) kinInputB.value = '';
                }
                restorePreKinshipExpansion(kinPersonA ? kinPersonA.id : null);
            }
            kinPickSlot = slot;
            selectedId = null;
            document.getElementById('mqDetailDrawer').classList.remove('open');
            updateKinshipPickUI();
            renderTree(false);
        }

        function bindKinshipAutocomplete(inputEl, dropEl, slot) {
            if (!inputEl || !dropEl) return;
            inputEl.addEventListener('focus', function () {
                if (!activeKinship) {
                    kinPickSlot = slot;
                    updateKinshipPickUI();
                    renderTree(false);
                }
            });
            inputEl.addEventListener('input', function () {
                const q = normalizeArabic(this.value);
                if (!q) {
                    dropEl.style.display = 'none';
                    dropEl.innerHTML = '';
                    if (slot === 'A') kinPersonA = null;
                    else kinPersonB = null;
                    if (activeKinship) {
                        activeKinship = null;
                        if (kinResultBox) kinResultBox.classList.remove('show');
                        restorePreKinshipExpansion(kinPersonA ? kinPersonA.id : (kinPersonB ? kinPersonB.id : null));
                    }
                    kinPickSlot = slot;
                    updateKinshipPickUI();
                    renderTree(false);
                    return;
                }
                const matches = indexedSearch.filter(item => item.norm.includes(q)).slice(0, 12);
                if (!matches.length) {
                    dropEl.innerHTML = '<div class="p-2 text-center text-muted small">لا توجد نتائج مطابقة</div>';
                    dropEl.style.display = 'block';
                    return;
                }
                dropEl.innerHTML = '';
                matches.forEach(({ node }) => {
                    const row = document.createElement('div');
                    row.className = 'mq-search-item';
                    row.innerHTML = `
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="rounded-circle flex-shrink-0" style="width:9px;height:9px;background:${escapeHtml(node.color)};"></span>
                            <div class="min-w-0">
                                <div class="fw-bold text-truncate" style="font-size:12.5px;color:#0f292e;">${escapeHtml(node.full_name)}</div>
                                <small class="text-muted">الجيل ${escapeHtml(node.generation)}</small>
                            </div>
                        </div>`;
                    row.addEventListener('click', function () {
                        inputEl.value = node.full_name;
                        dropEl.style.display = 'none';
                        if (slot === 'A') kinPersonA = node;
                        else kinPersonB = node;
                        if (kinPersonA && kinPersonB) {
                            runKinshipComparison();
                        } else {
                            kinPickSlot = kinPersonA ? 'B' : 'A';
                            updateKinshipPickUI();
                            renderTree(false);
                        }
                    });
                    dropEl.appendChild(row);
                });
                dropEl.style.display = 'block';
            });
        }

        bindKinshipAutocomplete(kinInputA, kinDropA, 'A');
        bindKinshipAutocomplete(kinInputB, kinDropB, 'B');

        if (kinPickTreeABtn) {
            kinPickTreeABtn.addEventListener('click', () => activateTreePickSlot('A'));
        }
        if (kinPickTreeBBtn) {
            kinPickTreeBBtn.addEventListener('click', () => activateTreePickSlot('B'));
        }
        if (kinRepickBBtn) {
            kinRepickBBtn.addEventListener('click', () => activateTreePickSlot('B'));
        }
        if (pickCancelBtn) {
            pickCancelBtn.addEventListener('click', () => {
                kinPickSlot = null;
                updateKinshipPickUI();
                renderTree(false);
            });
        }

        if (toggleKinBtn && kinshipPanel) {
            toggleKinBtn.addEventListener('click', () => {
                const willOpen = !kinshipPanel.classList.contains('open');
                kinshipPanel.classList.toggle('open', willOpen);
                if (willOpen) {
                    if (!activeKinship) {
                        preKinshipExpandedIds = new Set(expandedIds);
                        kinPickSlot = kinPersonA ? 'B' : 'A';
                    }
                    updateKinshipPickUI();
                    renderTree(false);
                } else {
                    kinPickSlot = null;
                    updateKinshipPickUI();
                    if (activeKinship) {
                        clearKinshipComparison(true);
                    } else {
                        kinPersonA = null;
                        kinPersonB = null;
                        if (kinInputA) kinInputA.value = '';
                        if (kinInputB) kinInputB.value = '';
                        renderTree(false);
                    }
                }
            });
        }
        if (closeKinBtn && kinshipPanel) {
            closeKinBtn.addEventListener('click', () => {
                kinshipPanel.classList.remove('open');
                kinPickSlot = null;
                updateKinshipPickUI();
                if (activeKinship) {
                    clearKinshipComparison(true);
                } else {
                    kinPersonA = null;
                    kinPersonB = null;
                    if (kinInputA) kinInputA.value = '';
                    if (kinInputB) kinInputB.value = '';
                    renderTree(false);
                }
            });
        }
        if (kinSwapBtn) {
            kinSwapBtn.addEventListener('click', () => {
                const tmp = kinPersonA;
                kinPersonA = kinPersonB;
                kinPersonB = tmp;
                if (kinInputA) kinInputA.value = kinPersonA ? kinPersonA.full_name : '';
                if (kinInputB) kinInputB.value = kinPersonB ? kinPersonB.full_name : '';
                if (kinPersonA && kinPersonB) {
                    runKinshipComparison();
                } else {
                    kinPickSlot = kinPersonA ? 'B' : 'A';
                    updateKinshipPickUI();
                    renderTree(false);
                }
            });
        }
        if (kinClearBtn) {
            kinClearBtn.addEventListener('click', () => clearKinshipComparison(true));
        }

        // Initial majestic view: Root -> Gen 2 -> Gen 3 (10 clean major pillars)
        setPresetDepth(3);
        window.addEventListener('resize', fitToCanvas);
    }
})();
</script>

@endsection
