<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>سياسة الخصوصية — تطبيق مراقد | Maraqed Privacy Policy</title>
    <link rel="icon" href="{{ url('brand-media/favicon-2-0') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --emerald-deep: #0f2029;
            --emerald-mid: #1d4a4c;
            --emerald-accent: #2c6e70;
            --gold: #d4af37;
            --gold-soft: #ffe89e;
            --bg-page: #f3f7f6;
            --text-dark: #10242c;
            --text-muted: #4b6166;
            --card-bg: #ffffff;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-page);
            color: var(--text-dark);
            line-height: 1.85;
        }
        .hero {
            background: linear-gradient(135deg, var(--emerald-deep) 0%, var(--emerald-mid) 58%, var(--emerald-accent) 100%);
            color: #fff;
            padding: 36px 20px 64px;
            text-align: center;
            position: relative;
        }
        .hero-inner {
            max-width: 860px;
            margin: 0 auto;
        }
        .hero-logo {
            width: 82px;
            height: 82px;
            object-fit: contain;
            filter: drop-shadow(0 12px 24px rgba(0, 0, 0, 0.32));
            margin-bottom: 12px;
        }
        .hero h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: 0.2px;
        }
        .hero p {
            margin: 8px 0 18px;
            color: var(--gold-soft);
            font-size: 14.5px;
        }
        .lang-switch {
            display: inline-flex;
            gap: 6px;
            background: rgba(0, 0, 0, 0.25);
            padding: 4px;
            border-radius: 14px;
            border: 1px solid rgba(212, 175, 55, 0.45);
        }
        .lang-btn {
            border: none;
            background: transparent;
            color: #e2e8f0;
            font-family: inherit;
            font-weight: 700;
            font-size: 13px;
            padding: 7px 18px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .lang-btn.active {
            background: linear-gradient(135deg, #e5bf4d, #bd8f26);
            color: var(--emerald-deep);
        }
        .container {
            max-width: 860px;
            margin: -36px auto 48px;
            padding: 0 16px;
        }
        .card {
            background: var(--card-bg);
            border-radius: 24px;
            border: 1px solid rgba(212, 175, 55, 0.35);
            box-shadow: 0 14px 36px rgba(15, 32, 41, 0.08);
            padding: 28px 26px;
        }
        .meta-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 16px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(29, 74, 76, 0.12);
            font-size: 13px;
            color: var(--text-muted);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fdf8e7;
            color: #7c5808;
            border: 1px solid rgba(212, 175, 55, 0.55);
            padding: 4px 12px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 12px;
        }
        .section {
            margin-bottom: 22px;
            padding-bottom: 18px;
            border-bottom: 1px solid rgba(29, 74, 76, 0.08);
        }
        .section:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .section h2 {
            margin: 0 0 8px;
            font-size: 17.5px;
            font-weight: 800;
            color: var(--emerald-mid);
        }
        .section p {
            margin: 0 0 10px;
            font-size: 14.5px;
            color: #263d44;
        }
        .section ul {
            margin: 6px 0 0;
            padding-inline-start: 22px;
            color: #263d44;
            font-size: 14px;
        }
        .section li {
            margin-bottom: 6px;
        }
        .contact-box {
            margin-top: 12px;
            background: linear-gradient(135deg, #f3f9f8, #fdf9eb);
            border: 1px solid rgba(212, 175, 55, 0.45);
            border-radius: 16px;
            padding: 16px 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .contact-link {
            display: inline-block;
            background: var(--emerald-deep);
            color: var(--gold-soft);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 13.5px;
            border: 1px solid rgba(212, 175, 55, 0.65);
        }
        .footer {
            text-align: center;
            color: var(--text-muted);
            font-size: 12.5px;
            margin-top: 22px;
        }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
    <header class="hero">
        <div class="hero-inner">
            <img src="{{ url('brand-media/hero-2-0') }}"
                 onerror="this.style.display='none'"
                 class="hero-logo"
                 alt="مراقد">
            <h1 id="page-title">سياسة الخصوصية والشروط — تطبيق مراقد</h1>
            <p id="page-subtitle">نلتزم بحماية خصوصية مستخدمي تطبيق «مراقد» وشجرة عائلة آل معرفي</p>
            <div class="lang-switch" role="tablist">
                <button type="button" id="btn-ar" class="lang-btn active" onclick="setLang('ar')">العربية</button>
                <button type="button" id="btn-en" class="lang-btn" onclick="setLang('en')">English</button>
            </div>
        </div>
    </header>

    <main class="container">
        <!-- ARABIC CONTENT -->
        <article id="content-ar" class="card" dir="rtl">
            <div class="meta-bar">
                <span class="badge">تطبيق مراقد — الإصدار 2.0</span>
                <span>تاريخ السريان: 25 مايو 2025 • آخر تحديث: ديسمبر 2026</span>
            </div>

            <div class="section">
                <h2>1. نظرة عامة</h2>
                <p>تنطبق سياسة الخصوصية هذه على تطبيق الهاتف المحمول <strong>«مراقد» (Maraqed)</strong> المقدّم كخدمة مجانية من قِبل <strong>نادر معرفي</strong> («مقدّم الخدمة») لخدمة أفراد العائلة والزوار في البحث عن المراقد، تصفح دليل البلوكات، واستعراض شجرة عائلة آل معرفي.</p>
            </div>

            <div class="section">
                <h2>2. المعلومات التي نجمعها وكيفية استخدامها</h2>
                <p>يجمع التطبيق الحد الأدنى اللازم من البيانات لتشغيل الخدمات وتوثيق الطلبات، ويشمل ذلك:</p>
                <ul>
                    <li><strong>بيانات الحساب:</strong> الاسم ورقم الهاتف والبريد الإلكتروني عند تسجيل الدخول أو إنشاء حساب، بالإضافة إلى رمز الإشعارات (FCM Token) لإرسال إشعارات النعي والتنبيهات الهامة.</li>
                    <li><strong>طلبات تحديث شجرة العائلة:</strong> عند تقديم طلب إضافة مولود أو تحديث بيانات/صورة في الشجرة، يتم حفظ البيانات والوثيقة المرفقة ورقم التواصل لمراجعتها واعتمادها من إدارة الشجرة فقط.</li>
                    <li><strong>معلومات تقنية أساسية:</strong> نوع نظام التشغيل وبعض بيانات التشخيص الأساسية لضمان استقرار التطبيق وتحسين أدائه.</li>
                </ul>
            </div>

            <div class="section">
                <h2>3. أذونات الجهاز المستخدمة</h2>
                <ul>
                    <li><strong>الموقع الجغرافي (GPS):</strong> يُستخدم حصرياً أثناء استخدامك لميزة «بوصلة التوجيه للمرقد» وخريطة البلوكات داخل المقبرة لحساب الاتجاه والمسافة بالأمتار، ولا يتم تتبع موقعك في الخلفية أو مشاركته مع أطراف تسويقية.</li>
                    <li><strong>الكاميرا ومعرض الصور والملفات:</strong> تُستخدم فقط عندما تختار تشغيل وضع «الواقع المعزز AR» لشجرة العائلة أو عند إرفاق صورة شخصية أو وثيقة رسمية في طلبات التحديث أو الملف الشخصي.</li>
                    <li><strong>الإشعارات:</strong> لإرسال تنبيهات النعي، الإعلانات العائلية، وتذكيرات زيارة يوم الجمعة والذكرى السنوية الاختيارية.</li>
                </ul>
            </div>

            <div class="section">
                <h2>4. التخزين المحلي والوضع بدون إنترنت</h2>
                <p>يحفظ التطبيق نسخة محلية على جهازك من قائمة «مراقد أحبتي»، خريطة البلوكات، وملاحظاتك الشخصية حول معالم المراقد لتمكينك من الوصول إليها بسهولة داخل المقبرة عند ضعف أو انقطاع شبكة الإنترنت.</p>
            </div>

            <div class="section">
                <h2>5. مشاركة البيانات والأطراف الثالثة</h2>
                <p>لا نقوم ببيع أو تأجير بياناتك الشخصية لأي جهة كانت. وقد يتم استخدام خدمات موثوقة (مثل خدمات Firebase للإشعارات وخرائط Google Maps) ضمن الحدود التقنية الضرورية لتشغيل وظائف التطبيق فقط، أو الإفصاح عن البيانات عند الضرورة القانونية الملزمة.</p>
            </div>

            <div class="section">
                <h2>6. الاحتفاظ بالبيانات وحقوق المستخدم وحذف الحساب</h2>
                <p>نحتفظ بالبيانات المقدّمة منك طوال فترة استخدامك للتطبيق ولمدة معقولة بعدها لأغراض التوثيق. يمكنك في أي وقت إيقاف جمع البيانات بإلغاء تثبيت التطبيق، أو طلب حذف بياناتك الشخصية بالكامل عبر مراسلتنا وسنستجيب خلال وقت مناسب.</p>
            </div>

            <div class="section">
                <h2>7. خصوصية الأطفال والأمان</h2>
                <p>لا يوجّه التطبيق خدماته لجمع بيانات شخصية من الأطفال دون سن 13 عاماً عن عمد. كما نطبّق إجراءات تقنية وإدارية مناسبة لحماية سرية وسلامة البيانات المحفوظة، ويجوز تحديث هذه السياسة من وقت لآخر ونشر التحديث على هذه الصفحة.</p>
            </div>

            <div class="section">
                <h2>8. التواصل معنا</h2>
                <p>إذا كانت لديك أي استفسارات حول سياسة الخصوصية أو رغبت في طلب حذف بياناتك، يسعدنا تواصلك معنا عبر البريد الإلكتروني الرسمي:</p>
                <div class="contact-box">
                    <div>
                        <strong>نادر معرفي — إدارة تطبيق مراقد</strong><br>
                        <span style="font-size:13px;color:#4b6166;">الدعم الفني وطلبات الخصوصية وحذف البيانات</span>
                    </div>
                    <a class="contact-link" href="mailto:nadermarafie.dev@gmail.com" dir="ltr">nadermarafie.dev@gmail.com</a>
                </div>
            </div>
        </article>

        <!-- ENGLISH CONTENT -->
        <article id="content-en" class="card" dir="ltr" hidden>
            <div class="meta-bar">
                <span class="badge">Maraqed App — Version 2.0</span>
                <span>Effective Date: 2025-05-25 • Updated: Dec 2026</span>
            </div>

            <div class="section">
                <h2>1. Privacy Policy Overview</h2>
                <p>This privacy policy applies to the <strong>Maraqed (مراقد)</strong> mobile application (referred to as "Application") created by <strong>Nader Marafie</strong> ("Service Provider") as a free service for family members and visitors to locate graves, browse cemetery block guides, and explore the Marafie Family Tree. This service is intended for use "AS IS".</p>
            </div>

            <div class="section">
                <h2>2. Information Collection and Use</h2>
                <p>The Application collects only the information necessary to provide its features and process requests:</p>
                <ul>
                    <li><strong>Account &amp; Notification Details:</strong> Name, phone number, email address, and push notification device token (FCM) used to deliver important family announcements and obituary alerts.</li>
                    <li><strong>Family Tree Proposals:</strong> Information, contact phone number, and supporting photos/documents submitted voluntarily when proposing a newborn addition or member update for administrative review.</li>
                    <li><strong>Basic Technical Diagnostics:</strong> Operating system version, device IP address, and app usage diagnostics needed to maintain stability and performance.</li>
                </ul>
            </div>

            <div class="section">
                <h2>3. Device Permissions</h2>
                <ul>
                    <li><strong>Location (GPS):</strong> Used strictly when you open the Walking Compass or Cemetery Map to calculate live distance and direction toward a grave or block. Location is never sold or shared for advertising.</li>
                    <li><strong>Camera, Photos &amp; Files:</strong> Used only when you launch the AR Family Tree view or choose to attach a photo or official document to a profile or tree update request.</li>
                    <li><strong>Notifications:</strong> Used for obituary notices, family updates, and optional Friday visit or anniversary reminders.</li>
                </ul>
            </div>

            <div class="section">
                <h2>4. Local Offline Storage</h2>
                <p>Saved Beloved Graves, personal landmark notes, and cemetery block maps are stored locally on your device so you can access them reliably inside cemeteries with weak or no internet connectivity.</p>
            </div>

            <div class="section">
                <h2>5. Third-Party Services &amp; Disclosures</h2>
                <p>We do not sell personal data. Essential third-party services (such as Firebase Cloud Messaging for push notifications and Google Maps) process data solely to deliver core app functionality. Information may also be disclosed if required by law or to protect user safety and prevent fraud.</p>
            </div>

            <div class="section">
                <h2>6. Opt-Out Rights &amp; Data Retention</h2>
                <p>You can stop all collection of information easily by uninstalling the Application. User-provided data is retained while you use the Application and for a reasonable time thereafter. To request deletion of your personal data, please contact us at <strong>nadermarafie.dev@gmail.com</strong> and we will respond in a reasonable time.</p>
            </div>

            <div class="section">
                <h2>7. Children, Security &amp; Changes</h2>
                <p>The Application does not knowingly solicit data from or market to children under the age of 13. We provide physical, electronic, and procedural safeguards to protect information we process and maintain. This Privacy Policy may be updated from time to time on this page, and continued use of the Application constitutes approval of any changes.</p>
            </div>

            <div class="section">
                <h2>8. Contact Us</h2>
                <p>If you have any questions regarding privacy while using the Application, or wish to request data deletion, please contact the Service Provider:</p>
                <div class="contact-box">
                    <div>
                        <strong>Nader Marafie — Maraqed App</strong><br>
                        <span style="font-size:13px;color:#4b6166;">Privacy &amp; Data Deletion Inquiries</span>
                    </div>
                    <a class="contact-link" href="mailto:nadermarafie.dev@gmail.com">nadermarafie.dev@gmail.com</a>
                </div>
            </div>
        </article>

        <div class="footer">
            &copy; {{ date('Y') }} تطبيق مراقد (Maraqed) — جميع الحقوق محفوظة
        </div>
    </main>

    <script>
        function setLang(lang) {
            const isAr = lang === 'ar';
            document.documentElement.lang = isAr ? 'ar' : 'en';
            document.documentElement.dir = isAr ? 'rtl' : 'ltr';
            document.getElementById('content-ar').hidden = !isAr;
            document.getElementById('content-en').hidden = isAr;
            document.getElementById('btn-ar').classList.toggle('active', isAr);
            document.getElementById('btn-en').classList.toggle('active', !isAr);
            document.getElementById('page-title').textContent = isAr
                ? 'سياسة الخصوصية والشروط — تطبيق مراقد'
                : 'Privacy Policy & Terms — Maraqed App';
            document.getElementById('page-subtitle').textContent = isAr
                ? 'نلتزم بحماية خصوصية مستخدمي تطبيق «مراقد» وشجرة عائلة آل معرفي'
                : 'Committed to protecting the privacy of Maraqed & Marafie Family Tree users';
        }
    </script>
</body>
</html>
