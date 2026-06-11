<?php
/**
 * Zero One ERP - Database Configuration
 * اتصال آمن بقاعدة البيانات باستخدام PDO
 */

// تعريف متغيرات الاتصال (يفضل قراءتها من ملف .env في بيئة الإنتاج)
define('DB_HOST', 'localhost');
define('DB_NAME', 'zero_one_erp');
define('DB_USER', 'root'); // غيّر هذا القيمة في بيئة الإنتاج
define('DB_PASS', '');     // غيّر هذا القيمة في بيئة الإنتاج
define('DB_CHARSET', 'utf8mb4');

/**
 * Class Database
 * Singleton pattern لضمان اتصال واحد فقط خلال دورة حياة الطلب
 */
class Database {
    private static $instance = null;
    private $conn;

    /**
     * Constructor - إنشاء اتصال PDO آمن
     */
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $options = [
                // تفعيل وضع الاستثناءات للتعامل مع الأخطاء بشكل آمن
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // جلب النتائج كمصفوفة ترابطية افتراضياً
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // تعطيل المحاكاة لاستخدام Prepared Statements حقيقي (أمان ضد SQL Injection)
                PDO::ATTR_EMULATE_PREPARES   => false,
                // خيارات إضافية للأمان والأداء
                PDO::ATTR_PERSISTENT         => false,
            ];

            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            // تسجيل الخطأ في ملف السجلات بدلاً من عرضه للمستخدم
            error_log("Database Connection Error: " . $e->getMessage());
            die("خطأ في الاتصال بقاعدة البيانات. يرجى التواصل مع الدعم الفني.");
        }
    }

    /**
     * الحصول على نسخة واحدة من الكلاس (Singleton Pattern)
     * @return Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * الحصول على كائن الاتصال PDO
     * @return PDO
     */
    public function getConnection() {
        return $this->conn;
    }

    // منع استنساخ الكائن
    private function __clone() {}
    
    // منع إعادة التسلسل
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
?>
