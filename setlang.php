<?php
// تبديل لغة المنظومة (عربي / English) ثم الرجوع لنفس الصفحة.
// تُحفظ اللغة في الجلسة وفي كوكي jlang (سنة). لا تُعرض تفاصيل تشخيصية للمستخدمين
require_once __DIR__ . '/session.php';   // يبدأ الجلسة (ويحمّل lang.php)

$to    = (($_GET['to'] ?? '') === 'en') ? 'en' : 'ar';
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$_SESSION['jlang'] = $to;
$_SESSION['lang'] = $to;
header('Set-Cookie: jlang=' . $to . '; Expires=' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT; Max-Age=31536000; Path=/; SameSite=Lax' . ($https ? '; Secure' : ''), false);

// الرجوع فقط لصفحة .php داخل نفس المجلد (لا روابط خارجية)
$back = (string)($_GET['back'] ?? '');
if (!preg_match('~^[A-Za-z0-9_\-]+\.php(\?[A-Za-z0-9_\-=&%.+\[\]]*)?$~', $back)) { $back = 'dashboard.php'; }
header('Cache-Control: no-store');
header('Location: ' . $back);
exit;
