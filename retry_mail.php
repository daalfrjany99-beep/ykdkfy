<?php
// يعيد إرسال رسائل البريد المعلّقة (التي فشلت بسبب انقطاع النت). يستدعيه الجافاسكربت في الخلفية كل دقيقة،
// وعند عودة الاتصال بالنت. لا يجدّد مهلة الجلسة (لا نستعمل session.php) حتى لا يمنع الخروج التلقائي عند الخمول.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// قراءة الجلسة ثم إغلاقها فورًا حتى لا تُقفل بقية صفحات المستخدم أثناء انتظار الشبكة
// إرسال الرسائل المعلّقة: لازم POST من نفس الموقع ومستخدم مسجل دخوله
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo '{}';
    exit;
}
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start(['read_and_close' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$now = time();
$ua = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
if (!isset($_SESSION['user_id'], $_SESSION['csrf'], $_SESSION['born'], $_SESSION['last'], $_SESSION['ua'])
    || $now - (int)$_SESSION['born'] > 28800
    || $now - (int)$_SESSION['last'] > 900
    || !hash_equals((string)$_SESSION['ua'], $ua)) {
    http_response_code(401);
    echo '{}';
    exit;
}
// التحقق من الرمز قبل إرسال أي رسالة (الكوكي وحده ما يكفيش)
$postedToken = $_POST['_csrf'] ?? null;
if (!is_string($postedToken) || !hash_equals((string)$_SESSION['csrf'], $postedToken)) {
    http_response_code(403);
    echo '{}';
    exit;
}

include "db.php";
include_once "functions.php";
set_time_limit(40);

$out = chRetryPending($c, 3);
$out['inbox'] = chInboxPoll($c);   // فحص البريد الوارد (إن كان مفعّلًا)
echo json_encode($out);
