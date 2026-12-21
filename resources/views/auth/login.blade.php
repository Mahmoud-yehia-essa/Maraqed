<!doctype html>
<html lang="en" class="semi-dark" dir="rtl">

<head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&display=swap" rel="stylesheet">

	<!-- Required meta tags -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<!--favicon-->
	<link rel="icon" href="{{ asset('backend/assets/images/favicon-32x32.png') }}?v=2.0" type="image/png" />
	<!--plugins-->
	<link href="{{ asset('backend/assets/plugins/simplebar/css/simplebar.css') }}" rel="stylesheet" />
	<link href="{{ asset('backend/assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css') }}" rel="stylesheet" />
	<link href="{{ asset('backend/assets/plugins/metismenu/css/metisMenu.min.css') }}" rel="stylesheet" />
	<!-- loader-->
	<link href="{{ asset('backend/assets/css/pace.min.css') }}" rel="stylesheet" />
	<script src="{{ asset('backend/assets/js/pace.min.js') }}"></script>
	<!-- Bootstrap CSS -->
	<link href="{{ asset('backend/assets/css/bootstrap.min.css') }}" rel="stylesheet">
	<link href="{{ asset('backend/assets/css/bootstrap-extended.css') }}" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
	<link href="{{ asset('backend/assets/css/app.css') }}" rel="stylesheet">
	<link href="{{ asset('backend/assets/css/icons.css') }}" rel="stylesheet">
	<title>لوحة تحكم - تطبيق مراقد</title>
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.css" >

    <style>
		body {
			font-family: "Cairo", sans-serif;
		}

		.auth-cover-left {
			position: relative;
			overflow: hidden;
		}

		/* Ambient depth glows */
		.mq-ambient-glow {
			position: absolute;
			border-radius: 50%;
			pointer-events: none;
			filter: blur(55px);
			opacity: 0.45;
		}
		.mq-ambient-glow--gold {
			width: 360px;
			height: 360px;
			background: radial-gradient(circle, rgba(255, 216, 107, 0.42) 0%, rgba(212, 175, 55, 0) 72%);
			animation: mqAuraPulse 6s ease-in-out infinite;
		}
		.mq-ambient-glow--teal {
			width: 540px;
			height: 540px;
			background: radial-gradient(circle, rgba(16, 185, 129, 0.25) 0%, rgba(14, 42, 47, 0) 72%);
		}

		/* Main orbital stage */
		.mq-constellation-wrap {
			position: relative;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			width: 100%;
			height: 100%;
			padding: 16px;
			z-index: 2;
		}

		.mq-constellation-stage {
			position: relative;
			width: 660px;
			height: 660px;
			display: flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
		}

		@media (max-width: 1550px), (max-height: 820px) {
			.mq-constellation-stage {
				transform: scale(0.86);
			}
		}
		@media (max-width: 1366px), (max-height: 720px) {
			.mq-constellation-stage {
				transform: scale(0.76);
			}
		}

		/* Decorative concentric orbital tracks */
		.mq-orbit-track {
			position: absolute;
			top: 50%;
			left: 50%;
			border-radius: 50%;
			transform: translate(-50%, -50%);
			pointer-events: none;
		}
		.mq-orbit-track--halo {
			width: 262px;
			height: 262px;
			border: 1.5px solid rgba(255, 216, 107, 0.34);
			box-shadow: 0 0 38px rgba(255, 216, 107, 0.16), inset 0 0 28px rgba(255, 255, 255, 0.10);
			animation: mqHaloBreath 4.8s ease-in-out infinite;
		}
		.mq-orbit-track--inner {
			width: 380px;
			height: 380px;
			border: 1.2px dashed rgba(255, 226, 142, 0.38);
			box-shadow: 0 0 24px rgba(212, 175, 55, 0.08);
		}
		.mq-orbit-track--outer {
			width: 580px;
			height: 580px;
			border: 1px solid rgba(255, 255, 255, 0.22);
			box-shadow: inset 0 0 30px rgba(255, 255, 255, 0.05);
		}

		/* Center 3D MARAQED 2.0 Hero Logo */
		.mq-center-emblem {
			position: relative;
			z-index: 8;
			width: 214px;
			height: 214px;
			display: flex;
			align-items: center;
			justify-content: center;
			animation: mqHeroFloat 5.2s ease-in-out infinite;
		}
		.mq-center-emblem img {
			width: 100%;
			height: 100%;
			object-fit: contain;
			filter: drop-shadow(0 22px 36px rgba(5, 18, 26, 0.42));
			transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
		}
		.mq-center-emblem:hover img {
			transform: scale(1.05);
		}

		/* Rotating orbit containers */
		.mq-orbit-ring {
			position: absolute;
			inset: 0;
			z-index: 12;
			pointer-events: none;
			will-change: transform;
		}
		.mq-orbit-ring:hover,
		.mq-orbit-ring:has(.mq-feature-node:hover) {
			z-index: 40;
		}
		.mq-orbit-ring--cw {
			animation: mqSpinCw 38s linear infinite;
		}
		.mq-orbit-ring--ccw {
			animation: mqSpinCcw 54s linear infinite;
		}

		/* Glowing light sparks riding on the orbital rings */
		.mq-orbit-spark {
			position: absolute;
			top: 50%;
			left: 50%;
			width: 8px;
			height: 8px;
			margin: -4px 0 0 -4px;
			border-radius: 50%;
			background: #ffe58f;
			box-shadow: 0 0 12px 3px rgba(255, 216, 107, 0.85);
			transform: rotate(var(--spark-angle)) translateY(calc(-1 * var(--spark-radius)));
		}
		.mq-orbit-spark--pearl {
			width: 6px;
			height: 6px;
			margin: -3px 0 0 -3px;
			background: #a7f3d0;
			box-shadow: 0 0 10px 2px rgba(167, 243, 208, 0.8);
		}

		/* Polar positioner for each feature node */
		.mq-orbit-slot {
			position: absolute;
			top: 50%;
			left: 50%;
			width: 0;
			height: 0;
			z-index: 1;
			transform: rotate(var(--angle)) translateY(calc(-1 * var(--radius))) rotate(calc(-1 * var(--angle)));
		}
		.mq-orbit-slot:hover,
		.mq-orbit-slot:has(.mq-feature-node:hover) {
			z-index: 40;
		}

		/* Counter-rotator keeping every icon + Arabic label 100% upright at all times */
		.mq-orbit-counter {
			position: relative;
			display: flex;
			align-items: center;
			justify-content: center;
			transform: translate(-50%, -50%);
			pointer-events: auto;
			will-change: transform;
		}
		.mq-orbit-counter:hover {
			z-index: 40;
		}
		.mq-orbit-counter--cw {
			animation: mqCounterCw 38s linear infinite;
		}
		.mq-orbit-counter--ccw {
			animation: mqCounterCcw 54s linear infinite;
		}

		/* Smoothly pause orbits when user hovers to inspect any feature */
		.mq-constellation-stage:hover .mq-orbit-ring--cw,
		.mq-constellation-stage:hover .mq-orbit-counter--cw,
		.mq-constellation-stage:hover .mq-orbit-ring--ccw,
		.mq-constellation-stage:hover .mq-orbit-counter--ccw {
			animation-play-state: paused;
		}

		/* Glassmorphic Feature Node Card */
		.mq-feature-node {
			position: relative;
			display: flex;
			flex-direction: column;
			align-items: center;
			gap: 5px;
			cursor: default;
			transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
		}
		.mq-feature-node:hover {
			transform: scale(1.15);
			z-index: 45;
		}

		.mq-feature-orb {
			width: 54px;
			height: 54px;
			border-radius: 17px;
			background: linear-gradient(145deg, rgba(13, 35, 46, 0.88), rgba(26, 74, 78, 0.84));
			border: 1.4px solid rgba(255, 216, 107, 0.62);
			box-shadow: 0 10px 24px rgba(6, 20, 28, 0.34), inset 0 1px 1px rgba(255, 255, 255, 0.25);
			backdrop-filter: blur(10px);
			-webkit-backdrop-filter: blur(10px);
			display: flex;
			align-items: center;
			justify-content: center;
			color: #ffd86b;
			transition: all 0.28s ease;
		}
		.mq-feature-node--outer .mq-feature-orb {
			width: 48px;
			height: 48px;
			border-radius: 15px;
			background: linear-gradient(145deg, rgba(14, 39, 50, 0.84), rgba(29, 83, 86, 0.78));
			border-color: rgba(255, 255, 255, 0.42);
			color: #fef08a;
		}
		.mq-feature-node:hover .mq-feature-orb {
			border-color: #ffe58f;
			background: linear-gradient(145deg, rgba(17, 46, 58, 0.96), rgba(37, 101, 104, 0.95));
			box-shadow: 0 14px 30px rgba(6, 20, 28, 0.45), 0 0 20px rgba(255, 216, 107, 0.45);
			color: #ffe58f;
		}

		.mq-feature-orb svg {
			width: 25px;
			height: 25px;
			stroke-width: 1.85;
		}
		.mq-feature-node--outer .mq-feature-orb svg {
			width: 22px;
			height: 22px;
		}

		.mq-feature-label {
			padding: 2.5px 9px;
			border-radius: 999px;
			background: rgba(11, 29, 38, 0.84);
			border: 1px solid rgba(255, 216, 107, 0.38);
			color: #ffffff;
			font-size: 11px;
			font-weight: 700;
			white-space: nowrap;
			letter-spacing: 0.1px;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
			backdrop-filter: blur(8px);
			-webkit-backdrop-filter: blur(8px);
			transition: all 0.25s ease;
		}
		.mq-feature-node:hover .mq-feature-label {
			background: linear-gradient(135deg, #d4af37, #b88a28);
			color: #0e1f28;
			border-color: #fff3c4;
		}

		/* Hover subtitle tooltip (always layered above center Maraqed 2.0 emblem & sibling nodes) */
		.mq-feature-tip {
			position: absolute;
			top: calc(100% + 5px);
			left: 50%;
			z-index: 50;
			transform: translateX(-50%) translateY(4px);
			padding: 4px 11px;
			border-radius: 9px;
			background: rgba(9, 23, 31, 0.97);
			border: 1px solid rgba(255, 216, 107, 0.65);
			color: #ffe8a3;
			font-size: 10.5px;
			font-weight: 600;
			white-space: nowrap;
			opacity: 0;
			pointer-events: none;
			transition: all 0.22s ease;
			box-shadow: 0 10px 26px rgba(0, 0, 0, 0.48);
		}
		.mq-feature-node:hover .mq-feature-tip {
			opacity: 1;
			transform: translateX(-50%) translateY(0);
		}

		@keyframes mqSpinCw {
			from { transform: rotate(0deg); }
			to   { transform: rotate(360deg); }
		}
		@keyframes mqCounterCw {
			from { transform: translate(-50%, -50%) rotate(0deg); }
			to   { transform: translate(-50%, -50%) rotate(-360deg); }
		}
		@keyframes mqSpinCcw {
			from { transform: rotate(0deg); }
			to   { transform: rotate(-360deg); }
		}
		@keyframes mqCounterCcw {
			from { transform: translate(-50%, -50%) rotate(0deg); }
			to   { transform: translate(-50%, -50%) rotate(360deg); }
		}
		@keyframes mqHeroFloat {
			0%, 100% { transform: translateY(0px); }
			50%      { transform: translateY(-7px); }
		}
		@keyframes mqHaloBreath {
			0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.85; }
			50%      { transform: translate(-50%, -50%) scale(1.045); opacity: 1; }
		}
		@keyframes mqAuraPulse {
			0%, 100% { transform: scale(0.95); opacity: 0.38; }
			50%      { transform: scale(1.08); opacity: 0.56; }
		}
	</style>
</head>

<body class="">
	<!--wrapper-->
	<div class="wrapper">
		<div class="section-authentication-cover">
			<div class="">
				<div class="row g-0">

					<div class="col-12 col-xl-7 col-xxl-8 auth-cover-left bg-gradient-cosmic align-items-center justify-content-center d-none d-xl-flex">
						<div class="mq-ambient-glow mq-ambient-glow--teal"></div>
						<div class="mq-ambient-glow mq-ambient-glow--gold"></div>

						<div class="mq-constellation-wrap">
							<div class="mq-constellation-stage">
								<!-- Concentric Luminous Orbital Guides -->
								<div class="mq-orbit-track mq-orbit-track--outer"></div>
								<div class="mq-orbit-track mq-orbit-track--inner"></div>
								<div class="mq-orbit-track mq-orbit-track--halo"></div>

								<!-- INNER ORBIT (Clockwise 38s — 4 Core Pillars) -->
								<div class="mq-orbit-ring mq-orbit-ring--cw">
									<span class="mq-orbit-spark" style="--spark-angle: 45deg; --spark-radius: 190px;"></span>
									<span class="mq-orbit-spark" style="--spark-angle: 225deg; --spark-radius: 190px;"></span>

									<!-- 1. شجرة العائلة -->
									<div class="mq-orbit-slot" style="--angle: 0deg; --radius: 190px;">
										<div class="mq-orbit-counter mq-orbit-counter--cw">
											<div class="mq-feature-node">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<path d="M12 2.2a4.6 4.6 0 0 0-4.25 2.85A4.1 4.1 0 0 0 3.2 9.1c0 2.15 1.55 3.95 3.6 4.25.8.85 1.92 1.35 3.2 1.35h4c1.28 0 2.4-.5 3.2-1.35 2.05-.3 3.6-2.1 3.6-4.25a4.1 4.1 0 0 0-4.55-4.05A4.6 4.6 0 0 0 12 2.2z"/>
														<path d="M12 21.5V8.5"/>
														<path d="M12 13L8.6 10.1"/>
														<path d="M12 11.4l3.4-2.8"/>
														<path d="M7.5 21.5c2-.3 3.6-1.3 4.5-2.8.9 1.5 2.5 2.5 4.5 2.8"/>
													</svg>
												</div>
												<span class="mq-feature-label">شجرة العائلة</span>
												<span class="mq-feature-tip">إدارة وتوثيق أجيال وفروع العائلة</span>
											</div>
										</div>
									</div>

									<!-- 2. دليل البلوكات والمقبرة -->
									<div class="mq-orbit-slot" style="--angle: 90deg; --radius: 190px;">
										<div class="mq-orbit-counter mq-orbit-counter--cw">
											<div class="mq-feature-node">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/>
														<line x1="9" y1="3" x2="9" y2="18"/>
														<line x1="15" y1="6" x2="15" y2="21"/>
													</svg>
												</div>
												<span class="mq-feature-label">دليل البلوكات</span>
												<span class="mq-feature-tip">خرائط البلوكات ورموز QR للمقبرة</span>
											</div>
										</div>
									</div>

									<!-- 3. الاستعلام والبحث الذكي -->
									<div class="mq-orbit-slot" style="--angle: 180deg; --radius: 190px;">
										<div class="mq-orbit-counter mq-orbit-counter--cw">
											<div class="mq-feature-node">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<circle cx="11" cy="11" r="7"/>
														<line x1="21" y1="21" x2="16.35" y2="16.35"/>
														<path d="M11 8a2.5 2.5 0 0 1 2.5 2.5c0 1.9-2.5 3.8-2.5 3.8S8.5 12.4 8.5 10.5A2.5 2.5 0 0 1 11 8z"/>
													</svg>
												</div>
												<span class="mq-feature-label">الاستعلام الذكي</span>
												<span class="mq-feature-tip">بحث فوري عن المراقد والمواقع</span>
											</div>
										</div>
									</div>

									<!-- 4. بوصلة التوجيه للمرقد -->
									<div class="mq-orbit-slot" style="--angle: 270deg; --radius: 190px;">
										<div class="mq-orbit-counter mq-orbit-counter--cw">
											<div class="mq-feature-node">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<circle cx="12" cy="12" r="9"/>
														<polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>
													</svg>
												</div>
												<span class="mq-feature-label">بوصلة التوجيه</span>
												<span class="mq-feature-tip">توجيه مشي مباشر بالمسافة والاتجاه</span>
											</div>
										</div>
									</div>
								</div>

								<!-- OUTER ORBIT (Counter-Clockwise 54s — 6 Ecosystem Capabilities) -->
								<div class="mq-orbit-ring mq-orbit-ring--ccw">
									<span class="mq-orbit-spark mq-orbit-spark--pearl" style="--spark-angle: 0deg; --spark-radius: 290px;"></span>
									<span class="mq-orbit-spark mq-orbit-spark--pearl" style="--spark-angle: 120deg; --spark-radius: 290px;"></span>
									<span class="mq-orbit-spark mq-orbit-spark--pearl" style="--spark-angle: 240deg; --spark-radius: 290px;"></span>

									<!-- 5. الواقع المعزز AR -->
									<div class="mq-orbit-slot" style="--angle: 30deg; --radius: 290px;">
										<div class="mq-orbit-counter mq-orbit-counter--ccw">
											<div class="mq-feature-node mq-feature-node--outer">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<path d="M4 8V6a2 2 0 0 1 2-2h2"/>
														<path d="M4 16v2a2 2 0 0 0 2 2h2"/>
														<path d="M16 4h2a2 2 0 0 1 2 2v2"/>
														<path d="M16 20h2a2 2 0 0 0 2-2v-2"/>
														<path d="M12 7l4.5 2.6v5.2L12 17.4l-4.5-2.6V9.6L12 7z"/>
														<path d="M12 12.2v5.2"/>
														<path d="M7.5 9.6l4.5 2.6 4.5-2.6"/>
													</svg>
												</div>
												<span class="mq-feature-label">الواقع المعزز AR</span>
												<span class="mq-feature-tip">غرس واستعراض شجرة العائلة تفاعلياً</span>
											</div>
										</div>
									</div>

									<!-- 6. مراقد أحبتي وأوفلاين -->
									<div class="mq-orbit-slot" style="--angle: 90deg; --radius: 290px;">
										<div class="mq-orbit-counter mq-orbit-counter--ccw">
											<div class="mq-feature-node mq-feature-node--outer">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<path d="M19.5 12.57L12 20l-7.5-7.43A5 5 0 1 1 12 6.09a5 5 0 1 1 7.5 6.48z"/>
														<path d="M9.5 12.5l1.8 1.8 3.5-3.6"/>
													</svg>
												</div>
												<span class="mq-feature-label">مراقد أحبتي</span>
												<span class="mq-feature-tip">المفضلة والعمل الكامل بدون إنترنت</span>
											</div>
										</div>
									</div>

									<!-- 7. حاسبة صلة القرابة -->
									<div class="mq-orbit-slot" style="--angle: 150deg; --radius: 290px;">
										<div class="mq-orbit-counter mq-orbit-counter--ccw">
											<div class="mq-feature-node mq-feature-node--outer">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<circle cx="12" cy="5" r="2.5"/>
														<circle cx="6" cy="18" r="2.5"/>
														<circle cx="18" cy="18" r="2.5"/>
														<path d="M10.5 7.2L7.2 15.6"/>
														<path d="M13.5 7.2l3.3 8.4"/>
														<line x1="8.5" y1="18" x2="15.5" y2="18"/>
													</svg>
												</div>
												<span class="mq-feature-label">حاسبة القرابة</span>
												<span class="mq-feature-tip">تحليل النسب والجد المشترك ذكياً</span>
											</div>
										</div>
									</div>

									<!-- 8. ذكرى الوفاء ورزنامة الوفيات -->
									<div class="mq-orbit-slot" style="--angle: 210deg; --radius: 290px;">
										<div class="mq-orbit-counter mq-orbit-counter--ccw">
											<div class="mq-feature-node mq-feature-node--outer">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<rect x="3" y="4" width="18" height="17" rx="3"/>
														<line x1="16" y1="2" x2="16" y2="6"/>
														<line x1="8" y1="2" x2="8" y2="6"/>
														<line x1="3" y1="9" x2="21" y2="9"/>
														<path d="M12 17.5l-2.6-2.5a1.8 1.8 0 0 1 2.6-2.5 1.8 1.8 0 0 1 2.6 2.5L12 17.5z"/>
													</svg>
												</div>
												<span class="mq-feature-label">ذكرى الوفاء</span>
												<span class="mq-feature-tip">رزنامة الوفيات ومنبّه زيارة الجمعة</span>
											</div>
										</div>
									</div>

									<!-- 9. إدارة الإشعارات الفورية -->
									<div class="mq-orbit-slot" style="--angle: 270deg; --radius: 290px;">
										<div class="mq-orbit-counter mq-orbit-counter--ccw">
											<div class="mq-feature-node mq-feature-node--outer">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
														<path d="M13.73 21a2 2 0 0 1-3.46 0"/>
														<circle cx="18" cy="5" r="2.2" fill="#ef4444" stroke="none"/>
													</svg>
												</div>
												<span class="mq-feature-label">مركز الإشعارات</span>
												<span class="mq-feature-tip">إشعارات فورية ومجدولة لأفراد العائلة</span>
											</div>
										</div>
									</div>

									<!-- 10. المساعد الذكي وشخصيات العائلة -->
									<div class="mq-orbit-slot" style="--angle: 330deg; --radius: 290px;">
										<div class="mq-orbit-counter mq-orbit-counter--ccw">
											<div class="mq-feature-node mq-feature-node--outer">
												<div class="mq-feature-orb">
													<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
														<path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/>
														<path d="M19 16l.9 2.1L22 19l-2.1.9L19 22l-.9-2.1L16 19l2.1-.9L19 16z"/>
														<path d="M5 16l.7 1.6L7.3 18.3l-1.6.7L5 20.6l-.7-1.6-1.6-.7 1.6-.7L5 16z"/>
													</svg>
												</div>
												<span class="mq-feature-label">المساعد والشخصيات</span>
												<span class="mq-feature-tip">توثيق سير الشخصيات والمساعد الذكي</span>
											</div>
										</div>
									</div>
								</div>

								<!-- CENTER 3D MARAQED 2.0 EMBLEM -->
								<div class="mq-center-emblem">
									<img src="{{ asset('backend/assets/images/login-images/logo_m_new.png') }}?v=2.0"
									     alt="مراقد 2.0"/>
								</div>
							</div>
						</div>
					</div>

					<div class="col-12 col-xl-5 col-xxl-4 auth-cover-right align-items-center justify-content-center">
						<div class="card rounded-0 m-3 shadow-none bg-transparent mb-0">
							<div class="card-body p-sm-5">
								<div class="">
									<div class="mb-3 text-center">
										<img src="{{ asset('backend/assets/images/logo_mraqed.png') }}?v=2.0"
										     width="92"
										     style="filter: drop-shadow(0 8px 18px rgba(14, 42, 47, 0.18));"
										     alt="شعار مراقد">
									</div>
									<div class="text-center mb-4">
										<h5 class="">لوحة تحكم - تطبيق مراقد</h5>
										<p class="mb-0">الرجاء تسجيل الدخول</p>
									</div>
									<div class="form-body">

                                            <form class="row g-3" method="POST" action="{{ route('login') }}">
                                                @csrf



											<div class="col-12">
												<label for="inputEmailAddress" class="form-label">البريد الإلكتروني</label>
												<input type="email" id="email" name="email" :value="old('email')" required class="form-control" id="inputEmailAddress" placeholder="الرجاء ادخال البريد الإلكتروني">
											</div>
											<div class="col-12">
												<label for="inputChoosePassword" class="form-label">كلمة المرور</label>
												<div class="input-group" id="show_hide_password">
													<input required id="password" name="password" type="password" class="form-control border-end-0" id="inputChoosePassword"  placeholder="الرجاء ادخال كلمة المرور">
													<a href="javascript:;" class="input-group-text bg-transparent"><i class="bx bx-hide"></i></a>
												</div>
											</div>
											<div class="col-md-6">

											</div>
											<div class="col-md-6 text-end">
											</div>
											<div class="col-12">
												<div class="d-grid">
													<button type="submit" class="btn btn-primary">تسجيل الدخول</button>
												</div>
											</div>
											<div class="col-12">
												<div class="text-center">
												</div>
											</div>
										</form>
									</div>
									<div class="login-separater text-center mb-5">
										<hr>
									</div>

								</div>
							</div>
						</div>
					</div>

				</div>
				<!--end row-->
			</div>
		</div>
	</div>
	<!--end wrapper-->
	<!-- Bootstrap JS -->
	<script src="{{ asset('backend/assets/js/bootstrap.bundle.min.js') }}"></script>
	<!--plugins-->
	<script src="{{ asset('backend/assets/js/jquery.min.js') }}"></script>
	<script src="{{ asset('backend/assets/plugins/simplebar/js/simplebar.min.js') }}"></script>
	<script src="{{ asset('backend/assets/plugins/metismenu/js/metisMenu.min.js') }}"></script>
	<script src="{{ asset('backend/assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js') }}"></script>
	<!--Password show & hide js -->
	<script>
		$(document).ready(function () {
			$("#show_hide_password a").on('click', function (event) {
				event.preventDefault();
				if ($('#show_hide_password input').attr("type") == "text") {
					$('#show_hide_password input').attr('type', 'password');
					$('#show_hide_password i').addClass("bx-hide");
					$('#show_hide_password i').removeClass("bx-show");
				} else if ($('#show_hide_password input').attr("type") == "password") {
					$('#show_hide_password input').attr('type', 'text');
					$('#show_hide_password i').removeClass("bx-hide");
					$('#show_hide_password i').addClass("bx-show");
				}
			});
		});
	</script>
	<!--app JS-->
	<script src="{{ asset('backend/assets/js/app.js') }}"></script>



    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
 @if(Session::has('message'))
 var type = "{{ Session::get('alert-type','info') }}"
 switch(type){
    case 'info':
    toastr.info(" {{ Session::get('message') }} ");
    break;
    case 'success':
    toastr.success(" {{ Session::get('message') }} ");
    break;
    case 'warning':
    toastr.warning(" {{ Session::get('message') }} ");
    break;
    case 'error':
    toastr.error(" {{ Session::get('message') }} ");
    break;
 }
 @endif
</script>
</body>

</html>
