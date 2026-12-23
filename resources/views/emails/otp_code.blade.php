<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>رمز التحقق لتطبيق مراقد</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7f8;font-family:'Segoe UI',Tahoma,Arial,sans-serif;direction:rtl;text-align:right;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f7f8;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #dce6e8;box-shadow:0 8px 24px rgba(15,41,46,0.08);">
                    <tr>
                        <td style="background:linear-gradient(135deg,#0f292e 0%,#1d5357 100%);padding:24px 28px;text-align:center;border-bottom:3px solid #d4af37;">
                            <div style="font-size:22px;font-weight:800;color:#ffffff;letter-spacing:0.4px;">تطبيق مراقد</div>
                            <div style="font-size:12.5px;color:#ffe58f;margin-top:4px;">رمز التحقق لتسجيل الدخول</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 28px 20px 28px;color:#1e293b;font-size:15px;line-height:1.8;">
                            <p style="margin:0 0 12px 0;">مرحباً <strong>{{ $userName }}</strong>،</p>
                            <p style="margin:0 0 18px 0;color:#475569;">
                                لإتمام تسجيل الدخول إلى حسابك في تطبيق <strong>مراقد</strong>، يرجى إدخال رمز التحقق التالي داخل التطبيق:
                            </p>
                            <div style="text-align:center;margin:22px 0;">
                                <div dir="ltr" style="display:inline-block;background:#f4faf9;border:2px dashed #0f292e;border-radius:14px;padding:14px 32px;font-size:32px;font-weight:800;letter-spacing:10px;color:#0f292e;font-family:'Courier New',monospace;">
                                    {{ $code }}
                                </div>
                            </div>
                            <p style="margin:0 0 8px 0;font-size:13px;color:#64748b;">
                                • هذا الرمز صالح لمدة <strong>{{ $ttlMinutes }} دقائق</strong> فقط ويُستخدم لمرة واحدة.
                            </p>
                            <p style="margin:0;font-size:13px;color:#64748b;">
                                • إذا لم تطلب تسجيل الدخول، يرجى تجاهل هذه الرسالة وعدم مشاركة الرمز مع أي شخص.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f8fafc;padding:14px 24px;text-align:center;font-size:12px;color:#94a3b8;border-top:1px solid #e2e8f0;">
                            منظومة مراقد — عائلة آل معرفي
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
