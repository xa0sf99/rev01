<?php
/**
 * Zero One ERP - Login Page
 * صفحة تسجيل الدخول الآمنة
 * 
 * المميزات:
 * - حماية من SQL Injection باستخدام Prepared Statements
 * - التحقق من كلمة المرور المشفرة باستخدام password_verify
 * - تجديد الجلسة لمنع Session Fixation
 * - تخزين بيانات المستخدم والصلاحيات في Session
 */

// بدء الجلسة بشكل آمن
session_start();

// إذا كان المستخدم مسجلاً دخوله مسبقاً، إعادة توجيهه للوحة التحكم
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// تضمين ملف اتصال قاعدة البيانات
require_once '../config/database.php';

$errors = [];
$success = '';

// معالجة طلب POST (تسجيل الدخول)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // تنظيف المدخلات
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // التحقق من أن الحقول غير فارغة
    if (empty($username) || empty($password)) {
        $errors[] = "يرجى ملء جميع الحقول المطلوبة.";
    } else {
        try {
            // الحصول على اتصال قاعدة البيانات
            $db = Database::getInstance()->getConnection();
            
            // استعلام آمن باستخدام Prepared Statement
            // نستخدم JOIN لجلب بيانات الصلاحية مع بيانات المستخدم
            $stmt = $db->prepare("
                SELECT 
                    u.id, 
                    u.username, 
                    u.password_hash, 
                    u.full_name, 
                    u.is_active,
                    r.name AS role_name,
                    r.description AS role_description
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE u.username = :username
            ");
            
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();
            
            // التحقق من وجود المستخدم وأن الحساب نشط
            if ($user && $user['is_active'] == 1) {
                // التحقق من كلمة المرور المشفرة
                if (password_verify($password, $user['password_hash'])) {
                    
                    // تجديد معرف الجلسة لمنع Session Fixation Attack
                    session_regenerate_id(true);
                    
                    // تخزين بيانات المستخدم في الجلسة
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role_name'];
                    $_SESSION['role_description'] = $user['role_description'];
                    $_SESSION['login_time'] = time();
                    
                    // إعادة التوجيه إلى لوحة التحكم
                    header("Location: index.php");
                    exit;
                    
                } else {
                    // كلمة مرور خاطئة
                    $errors[] = "اسم المستخدم أو كلمة المرور غير صحيحة.";
                }
            } else {
                // المستخدم غير موجود أو الحساب غير نشط
                $errors[] = "اسم المستخدم أو كلمة المرور غير صحيحة.";
            }
            
        } catch (PDOException $e) {
            // تسجيل الخطأ في ملف السجلات
            error_log("Login Error: " . $e->getMessage());
            $errors[] = "حدث خطأ داخلي في النظام. يرجى المحاولة لاحقاً.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - زيرو ون ERP</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .logo h1 {
            color: #667eea;
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .logo p {
            color: #666;
            font-size: 14px;
        }
        
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 1.5rem;
            font-size: 22px;
        }
        
        .form-group {
            margin-bottom: 1.2rem;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #444;
            font-weight: 600;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 15px;
            transition: border-color 0.3s ease;
        }
        
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }
        
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            margin-top: 10px;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
            border-right: 4px solid #c33;
        }
        
        .success-message {
            background: #efe;
            color: #3c3;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
            border-right: 4px solid #3c3;
        }
        
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #888;
            font-size: 12px;
        }
        
        .security-note {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 6px;
            margin-top: 15px;
            font-size: 12px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <h1>🚀 زيرو ون</h1>
            <p>نظام إدارة الموارد المؤسسية</p>
        </div>
        
        <h2>تسجيل الدخول</h2>
        
        <!-- عرض رسائل الأخطاء -->
        <?php foreach ($errors as $error): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endforeach; ?>
        
        <!-- عرض رسائل النجاح -->
        <?php if ($success): ?>
            <div class="success-message">
                <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        
        <!-- نموذج تسجيل الدخول -->
        <form method="POST" action="" autocomplete="off">
            <div class="form-group">
                <label for="username">اسم المستخدم</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    required 
                    autofocus
                    placeholder="أدخل اسم المستخدم"
                    value="<?php echo htmlspecialchars($username ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                >
            </div>
            
            <div class="form-group">
                <label for="password">كلمة المرور</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    required
                    placeholder="أدخل كلمة المرور"
                >
            </div>
            
            <button type="submit">دخول 🔐</button>
        </form>
        
        <div class="security-note">
            🔒 اتصال آمن ومشفّر | جميع البيانات محمية
        </div>
        
        <div class="footer">
            <p>Zero One ERP © <?php echo date('Y'); ?></p>
            <p>بيانات الدخول الافتراضية: admin / admin123</p>
        </div>
    </div>
    
    <script>
        // منع إعادة إرسال النموذج عند تحديث الصفحة
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>
