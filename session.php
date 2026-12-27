<?php
// بدء الجلسة بإعدادات آمنة + انتهاء الجلسة تلقائيًا.
// كل صفحة تستدعي هذا الملف بدل session_start().

const IDLE_LIMIT = 900;     // 15 دقيقة (900 ثانية) بدون نشاط = خروج تلقائي
const ABS_LIMIT  = 28800;    // 8 ساعات كحد أقصى للجلسة مهما كان النشاط

if (session_status() === PHP_SESSION_NONE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');     // يرفض أرقام جلسات مخترعة
    ini_set('session.use_only_cookies', '1');    // لا يقبل رقم الجلسة في الرابط
    ini_set('session.cookie_httponly', '1');     // الجافاسكربت لا تقرأ كوكي الجلسة
    ini_set('session.cookie_samesite', 'Strict');
    session_set_cookie_params(0, '/', '', $https, true);
    session_start();
}

// اللغة (عربي/English) — يجب قبل أي مخرجات
require_once __DIR__ . '/lang.php';
langInit();

// رؤوس حماية للمتصفح
header('X-Frame-Options: SAMEORIGIN');           // منع عرض النظام داخل صفحة أخرى
header('X-Content-Type-Options: nosniff');
header('X-Permitted-Cross-Domain-Policies: none');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
// سياسة المحتوى: لا سكربتات ولا اتصالات إلا من المنظومة نفسها (الخطوط فقط من Google Fonts)
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') { header('Strict-Transport-Security: max-age=31536000'); }
header('Cache-Control: no-store, no-cache, must-revalidate');   // لا تُحفظ الصفحات في المتصفح
header('Pragma: no-cache');

// فحص الجلسة للمستخدم المسجل دخوله
if (isset($_SESSION['user_id'])) {
    $now = time();
    $ua  = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $why = 0;

    if (!isset($_SESSION['born'])) { $_SESSION['born'] = $now; }
    // لو وقت الجلسة غير صالح نعتبرها منتهية
    if (!is_numeric($_SESSION['born']) || (int)$_SESSION['born'] > $now) { $_SESSION['born'] = $now; }
    if (!isset($_SESSION['ua']))   { $_SESSION['ua'] = $ua; }

    if ($_SESSION['ua'] !== $ua) {
        $why = 2;                                              // الجلسة انتقلت لمتصفح آخر
    } elseif ($now - $_SESSION['born'] > ABS_LIMIT) {
        $why = 1;
    } elseif (isset($_SESSION['last']) && (!is_numeric($_SESSION['last']) || $now - (int)$_SESSION['last'] > IDLE_LIMIT)) {
        $why = 1;
    }

    if ($why > 0) {
        $_SESSION = array();
        // نحذف الكوكي من المتصفح ونمسح الجلسة من الخادم
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Strict',
            ]);
        }
        session_destroy();
        header("Location: login.php?timeout=" . $why);
        exit;
    }
    $_SESSION['last'] = $now;
}