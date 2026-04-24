<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $news->title }} | مراقد</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Cairo:wght@200;400;700;900&family=Reem+Kufi:wght@400;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --gold: #d4af37;
            --gold-bright: #f9e27d;
            --gold-dark: #aa841e;
            --shia-green: #004d26;
            --deep-emerald: #013220;
            --cream: #fff9e6;
            --border-width: 15px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--deep-emerald);
            color: var(--cream);
            overflow-x: hidden;
            background-image: 
                radial-gradient(circle at 50% 0%, var(--shia-green) 0%, transparent 70%),
                url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M50 0 L60 40 L100 50 L60 60 L50 100 L40 60 L0 50 L40 40 Z' fill='%23d4af37' fill-opacity='0.05'/%3E%3C/svg%3E");
        }

        /* ===== MAIN FRAME ===== */
        .islamic-frame {
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }

        /* Large Corner Ornaments */
        .frame-ornament {
            position: fixed;
            width: 250px;
            height: 250px;
            z-index: 1;
            opacity: 0.4;
            pointer-events: none;
            color: var(--gold);
        }
        .frame-ornament.top-right { top: -50px; right: -50px; }
        .frame-ornament.top-left { top: -50px; left: -50px; transform: scaleX(-1); }
        .frame-ornament.bottom-right { bottom: -50px; right: -50px; transform: scaleY(-1); }
        .frame-ornament.bottom-left { bottom: -50px; left: -50px; transform: scale(-1, -1); }

        @keyframes gold-shimmer {
            0% { border-color: var(--gold-dark); box-shadow: 0 0 20px rgba(212, 175, 55, 0.3); }
            50% { border-color: var(--gold-bright); box-shadow: 0 0 50px rgba(212, 175, 55, 0.7); }
            100% { border-color: var(--gold-dark); box-shadow: 0 0 20px rgba(212, 175, 55, 0.3); }
        }

        /* Calligraphic Header Outside */
        .top-calligraphy-wrap {
            text-align: center;
            margin-bottom: 25px;
            position: relative;
            z-index: 20;
            animation: fadeIn 1.5s ease-out;
        }

        .bismillah-calligraphy {
            font-family: 'Amiri', serif;
            font-size: 3rem;
            color: var(--gold-bright);
            text-shadow: 0 0 20px var(--gold);
            display: block;
        }

        /* ===== THE CARD ===== */
        .shrine-card {
            max-width: 950px;
            width: 100%;
            background: rgba(0, 50, 32, 0.95);
            border: 8px double var(--gold);
            border-radius: 40px; /* Uniform rounded rectangle */
            position: relative;
            z-index: 10;
            box-shadow: 0 0 120px rgba(0,0,0,0.9), inset 0 0 60px rgba(212, 175, 55, 0.25);
            padding: 3px; 
            animation: cardFadeIn 1.5s ease-out, gold-shimmer 4s infinite ease-in-out;
        }

        @keyframes cardFadeIn {
            from { opacity: 0; transform: scale(0.9) translateY(50px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .inner-border {
            border: 2px solid var(--gold-dark);
            border-radius: inherit;
            padding: 40px 20px;
            height: 100%;
            position: relative;
        }

        /* Calligraphic Header */
        .shrine-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .bismillah-calligraphy {
            font-family: 'Amiri', serif;
            font-size: 3rem;
            color: var(--gold-bright);
            text-shadow: 0 0 20px var(--gold);
            margin-bottom: 30px;
            display: block;
        }

        /* Profile Image with elaborate frame */
        .image-container {
            width: 220px;
            height: 220px;
            margin: 0 auto 30px;
            position: relative;
        }

        .detailed-ornament-ring {
            position: absolute;
            inset: -25px;
            background-image: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M50 5 L55 25 L75 30 L55 35 L50 55 L45 35 L25 30 L45 25 Z' fill='%23d4af37'/%3E%3C/svg%3E");
            background-size: 30px;
            animation: rotate 40s linear infinite;
            opacity: 0.6;
        }

        @keyframes rotate { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

        .profile-img-wrap {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 8px solid var(--gold);
            box-shadow: 0 0 30px rgba(212, 175, 55, 0.5);
            overflow: hidden;
            position: relative;
            background: var(--shia-green);
            animation: gold-shimmer 3s infinite ease-in-out;
        }

        .profile-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
            cursor: pointer;
        }
        .profile-img:hover { transform: scale(1.1); }

        /* Name and Titles */
        .shrine-title {
            text-align: center;
            font-family: 'Reem Kufi', sans-serif;
            margin-bottom: 20px;
        }

        .name-text {
            font-size: 3rem;
            color: var(--gold-bright);
            font-weight: 900;
            text-shadow: 2px 4px 6px rgba(0,0,0,0.8);
            letter-spacing: 1px;
        }

        .zakhrafa-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin: 30px 0;
            color: var(--gold);
        }

        .zakhrafa-divider svg { width: 150px; height: 30px; }

        /* Info Section */
        .info-content {
            padding: 20px;
            background: rgba(0,0,0,0.3);
            border-radius: 15px;
            border-top: 3px solid var(--gold);
            border-bottom: 3px solid var(--gold);
        }

        .bio-title {
            font-family: 'Amiri', serif;
            font-size: 2rem;
            color: var(--gold);
            display: block;
            margin-bottom: 20px;
            text-align: right;
            border-right: 5px solid var(--gold);
            padding-right: 15px;
        }

        .bio-text {
            text-align: justify;
            line-height: 2;
            font-size: 1.2rem;
            color: var(--cream);
            white-space: pre-line;
        }

        /* Footer Decoration */
        .shrine-footer {
            margin-top: 40px;
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .lamp-icon {
            width: 40px;
            height: 40px;
            color: var(--gold);
            filter: drop-shadow(0 0 10px var(--gold));
            animation: flicker 2s infinite;
        }

        @keyframes flicker {
            0%, 100% { opacity: 0.8; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.1); }
        }

        /* Responsive */
        @media (max-width: 600px) {
            .name-text { font-size: 2.2rem; }
            .shrine-card { border-radius: 25px; } /* Uniform rounded rectangle on mobile */
            .inner-border { padding: 40px 15px 30px; }
            .bismillah-calligraphy { font-size: 2.2rem; }
            .image-container { width: 160px; height: 160px; }
        }

        /* Download Section */
        .app-section {
            margin-top: 50px;
            text-align: center;
            padding: 30px;
            background: linear-gradient(to right, transparent, rgba(212, 175, 55, 0.1), transparent);
            border: 2px solid var(--gold);
            border-radius: 50px;
            animation: gold-shimmer 5s infinite ease-in-out;
        }

        .app-section h4 { color: var(--gold-bright); margin-bottom: 20px; font-size: 1.4rem; }
        
        .badge-grid { display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; }
        .badge-grid img { height: 55px; border: 1px solid var(--gold-dark); border-radius: 10px; }

    </style>
</head>
<body>

    <!-- Background Ornaments -->
    <svg class="frame-ornament top-right" viewBox="0 0 100 100">
        <path d="M0 0 L100 0 L100 100 C100 40 40 0 0 0" fill="currentColor" opacity="0.8"/>
        <path d="M100 10 C80 10 70 20 70 40" stroke="currentColor" fill="none" stroke-width="2"/>
    </svg>
    <svg class="frame-ornament top-left" viewBox="0 0 100 100">
        <path d="M0 0 L100 0 L100 100 C100 40 40 0 0 0" fill="currentColor" opacity="0.8"/>
    </svg>
    <svg class="frame-ornament bottom-right" viewBox="0 0 100 100">
        <path d="M0 0 L100 0 L100 100 C100 40 40 0 0 0" fill="currentColor" opacity="0.8"/>
    </svg>
    <svg class="frame-ornament bottom-left" viewBox="0 0 100 100">
        <path d="M0 0 L100 0 L100 100 C100 40 40 0 0 0" fill="currentColor" opacity="0.8"/>
    </svg>

    <div class="islamic-frame">
        <div class="shrine-card">
            <div class="inner-border">
                
                <header class="shrine-header">
                    <span class="bismillah-calligraphy">بسم الله الرحمن الرحيم</span>
                    
                    <div class="image-container">
                        <div class="detailed-ornament-ring"></div>
                        <div class="profile-img-wrap">
                            <img src="{{ !empty($news->photo) ? url('news/' . $news->photo) : url('no_image.jpg') }}" 
                                 alt="{{ $news->title }}" 
                                 class="profile-img"
                                 onclick="openLightbox(this.src)">
                        </div>
                    </div>

                    <div class="shrine-title">
                        <h1 class="name-text">{{ $news->title }}</h1>
                    </div>

                    <div class="zakhrafa-divider">
                        <svg viewBox="0 0 200 20" preserveAspectRatio="none">
                            <path d="M0 10 Q50 0 100 10 T200 10" fill="none" stroke="currentColor" stroke-width="2"/>
                            <circle cx="100" cy="10" r="5" fill="currentColor"/>
                            <path d="M80 10 L120 10" stroke="currentColor" stroke-width="4"/>
                        </svg>
                    </div>
                </header>

                <main class="info-content">
                    @if(!empty($news->des))
                        <span class="bio-title">السيرة العطرة</span>
                        <div class="bio-text">
                            {!! nl2br(e($news->des)) !!}
                        </div>
                    @endif

                    <div style="margin-top: 40px; display: flex; justify-content: center;">
                        <div style="border: 1px solid var(--gold-dark); padding: 10px 30px; text-align: center; border-radius: 10px; background: rgba(212, 175, 55, 0.05);">
                            <small style="color: var(--gold);">تاريخ الإدراج</small><br>
                            <strong style="color: var(--cream);">{{ $news->created_at ? $news->created_at->format('Y-m-d') : '—' }}</strong>
                        </div>
                    </div>
                </main>

                <footer class="shrine-footer">
                    <svg class="lamp-icon" viewBox="0 0 100 100" fill="currentColor">
                        <path d="M50 10 L60 30 L40 30 Z M50 30 L70 90 L30 90 Z M50 0 L50 10" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    <svg class="lamp-icon" viewBox="0 0 100 100" fill="currentColor">
                        <path d="M50 10 L60 30 L40 30 Z M50 30 L70 90 L30 90 Z M50 0 L50 10" stroke="currentColor" stroke-width="2"/>
                    </svg>
                </footer>
            </div>
        </div>
    </div>

    <!-- App Download -->
    <div class="app-section">
        <h4>للمزيد من المعلومات، حمل تطبيق مراقد</h4>
        <div class="badge-grid">
            <a href="https://play.google.com/store/apps/details?id=com.maraqed.app" target="_blank">
                <img src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg" alt="Google Play">
            </a>
            <a href="https://apps.apple.com/us/app/maraqed/id6746356557" target="_blank">
                <img src="https://developer.apple.com/assets/elements/badges/download-on-the-app-store.svg" alt="App Store">
            </a>
        </div>
    </div>

    <!-- Lightbox -->
    <div id="lightbox" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.95); z-index:9999; justify-content:center; align-items:center; cursor:zoom-out;" onclick="this.style.display='none'">
        <img id="lightbox-img" src="" style="max-width:90%; max-height:90%; border:5px solid var(--gold); border-radius:20px; box-shadow: 0 0 50px var(--gold);">
    </div>

    <script>
        function openLightbox(src) {
            document.getElementById('lightbox-img').src = src;
            document.getElementById('lightbox').style.display = 'flex';
        }
    </script>
</body>
</html>
