<?php
/**
 * Zero One ERP - Helper Functions
 * دوال مساعدة عامة للنظام
 */

/**
 * تنظيف المدخلات ومنع XSS
 * @param string $data
 * @return string
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * تنسيق الأرقام المالية
 * @param float $amount
 * @param string $currency
 * @return string
 */
function formatMoney($amount, $currency = 'ر.س') {
    return number_format((float)$amount, 2) . ' ' . $currency;
}

/**
 * التحقق من أن المستخدم مسجل دخول
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * التحقق من صلاحية المستخدم
 * @param string|array $roles
 * @return bool
 */
function hasRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    return in_array($_SESSION['role'], $roles);
}

/**
 * إعادة التوجيه إذا لم يكن المستخدم لديه الصلاحية
 * @param string|array $roles
 */
function requireRole($roles) {
    if (!hasRole($roles)) {
        header("HTTP/1.0 403 Forbidden");
        die("ليس لديك صلاحية للوصول إلى هذه الصفحة.");
    }
}

/**
 * توليد رقم عشوائي آمن
 * @param int $length
 * @return string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * توليد رقم أمر شراء فريد
 * @return string
 */
function generateOrderNumber() {
    return 'PO-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * تسجيل حدث في ملف السجلات
 * @param string $message
 * @param string $level
 */
function logEvent($message, $level = 'INFO') {
    $logFile = __DIR__ . '/../storage/logs/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] [$level] $message" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * الحصول على تاريخ هجري (مبسط)
 * @return string
 */
function getHijriDate() {
    // يمكن استخدام مكتبة متخصصة للتحويل الدقيق
    return date('Y-m-d');
}

/**
 * التحقق من توكن CSRF
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && $_SESSION['csrf_token'] === $token;
}

/**
 * توليد توكن CSRF جديد
 * @return string
 */
function generateCSRFToken() {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

/**
 * حساب الفرق بين تاريخين بالأيام
 * @param string $date1
 * @param string $date2
 * @return int
 */
function daysBetween($date1, $date2) {
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}

/**
 * التحقق من أن التاريخ صالح
 * @param string $date
 * @param string $format
 * @return bool
 */
function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}
?>
