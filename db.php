<?php
/*
 * إعداد اتصال قاعدة بيانات منظومة جيلان على الاستضافة.
 *
 * مهم:
 * 1) احتفظي بنسخة احتياطية من ملف الاتصال القديم قبل استبداله.
 * 2) هذا الملف يستخدم MySQLi والمتغير $conn.
 * 3) إذا كان مشروعك يستخدم PDO أو اسم متغير مختلف، فلا تستبدلي ملفه القديم بهذا الملف قبل مراجعة كود المشروع.
 * 4) غيّري كلمة مرور قاعدة البيانات من لوحة الاستضافة لأن بيانات الدخول ظهرت في المحادثة،
 *    ثم حدّثي قيمة DB_PASSWORD أدناه.
 */

define('DB_HOST', '185.27.134.128');
define('DB_NAME', 'if0_43790741_jilan_7856');
define('DB_USER', 'if0_43790741');
define('DB_PASSWORD', 'BdXdVHofTj');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    error_log('Gilan database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('تعذر الاتصال بقاعدة البيانات. راجعي إعدادات الاتصال.');
}

if (!$conn->set_charset('utf8mb4')) {
    error_log('Gilan database charset setup failed: ' . $conn->error);
}
?>
