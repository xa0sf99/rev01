-- =====================================================
-- Zero One ERP - Database Schema
-- نظام إدارة الموارد المبسط للشركات الصغيرة والمتوسطة
-- =====================================================

-- إنشاء قاعدة البيانات مع دعم UTF-8 الكامل
CREATE DATABASE IF NOT EXISTS zero_one_erp 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE zero_one_erp;

-- =====================================================
-- 1. جدول الصلاحيات (Roles)
-- =====================================================
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE COMMENT 'اسم الصلاحية: admin, accountant, employee',
    description VARCHAR(255) COMMENT 'وصف الصلاحية',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. جدول المستخدمين (Users)
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE COMMENT 'اسم المستخدم للدخول',
    email VARCHAR(100) NOT NULL UNIQUE COMMENT 'البريد الإلكتروني',
    password_hash VARCHAR(255) NOT NULL COMMENT 'كلمة المرور المشفرة',
    role_id INT NOT NULL COMMENT 'مرجع لجدول الصلاحيات',
    full_name VARCHAR(100) COMMENT 'الاسم الكامل للمستخدم',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'حالة الحساب: 1 نشط، 0 غير نشط',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- مفتاح أجنبي يربط المستخدم بالصلاحية
    CONSTRAINT fk_users_roles 
        FOREIGN KEY (role_id) REFERENCES roles(id) 
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. جدول الموردين (Suppliers)
-- =====================================================
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT 'اسم المورد/الشركة',
    contact_person VARCHAR(100) COMMENT 'شخص الاتصال',
    phone VARCHAR(20) COMMENT 'رقم الهاتف',
    email VARCHAR(100) COMMENT 'البريد الإلكتروني',
    address TEXT COMMENT 'العنوان',
    balance DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'الرصيد المستحق (موجب = لنا، سالب = علينا)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_suppliers_name (name),
    INDEX idx_suppliers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. جدول الإيرادات (Revenues)
-- =====================================================
CREATE TABLE revenues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL COMMENT 'عنوان العملية',
    amount DECIMAL(15, 2) NOT NULL COMMENT 'المبلغ',
    source_type ENUM('sales', 'services', 'investment') NOT NULL COMMENT 'نوع مصدر الدخل',
    transaction_date DATE NOT NULL COMMENT 'تاريخ العملية',
    notes TEXT COMMENT 'ملاحظات إضافية',
    created_by INT COMMENT 'المستخدم الذي سجل العملية',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- مفتاح أجنبي يربط الإيراد بالمستخدم الذي سجله
    CONSTRAINT fk_revenues_users 
        FOREIGN KEY (created_by) REFERENCES users(id) 
        ON DELETE SET NULL,
    
    INDEX idx_revenues_date (transaction_date),
    INDEX idx_revenues_type (source_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. جدول المصروفات (Expenses)
-- =====================================================
CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL COMMENT 'عنوان المصروف',
    amount DECIMAL(15, 2) NOT NULL COMMENT 'المبلغ',
    category ENUM('rent', 'utilities', 'maintenance', 'salaries', 'other') NOT NULL COMMENT 'تصنيف المصروف',
    expense_date DATE NOT NULL COMMENT 'تاريخ المصروف',
    supplier_id INT NULL COMMENT 'المورد المرتبط (إن وجد)',
    notes TEXT COMMENT 'ملاحظات إضافية',
    created_by INT COMMENT 'المستخدم الذي سجل المصروف',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- مفاتيح أجنبية
    CONSTRAINT fk_expenses_suppliers 
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) 
        ON DELETE SET NULL,
    CONSTRAINT fk_expenses_users 
        FOREIGN KEY (created_by) REFERENCES users(id) 
        ON DELETE SET NULL,
    
    INDEX idx_expenses_date (expense_date),
    INDEX idx_expenses_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. جدول المشتريات (Purchases)
-- =====================================================
CREATE TABLE purchases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL COMMENT 'رقم أمر الشراء',
    supplier_id INT NOT NULL COMMENT 'المورد',
    total_amount DECIMAL(15, 2) NOT NULL COMMENT 'إجمالي المبلغ',
    status ENUM('pending', 'received', 'cancelled') DEFAULT 'pending' COMMENT 'حالة الطلب',
    order_date DATE NOT NULL COMMENT 'تاريخ الطلب',
    expected_delivery_date DATE COMMENT 'تاريخ التسليم المتوقع',
    received_date DATE NULL COMMENT 'تاريخ الاستلام الفعلي',
    created_by INT COMMENT 'المستخدم الذي أنشأ الطلب',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- مفاتيح أجنبية
    CONSTRAINT fk_purchases_suppliers 
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) 
        ON DELETE CASCADE,
    CONSTRAINT fk_purchases_users 
        FOREIGN KEY (created_by) REFERENCES users(id) 
        ON DELETE SET NULL,
    
    INDEX idx_purchases_status (status),
    INDEX idx_purchases_supplier (supplier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. جدول الرواتب (Payroll)
-- =====================================================
CREATE TABLE payroll (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL COMMENT 'الموظف',
    month_year DATE NOT NULL COMMENT 'الشهر والسنة (أول يوم في الشهر)',
    basic_salary DECIMAL(15, 2) NOT NULL COMMENT 'الراتب الأساسي',
    allowances DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'البدلات والمكافآت',
    deductions DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'الخصومات',
    net_salary DECIMAL(15, 2) NOT NULL COMMENT 'صافي الراتب',
    payment_status ENUM('pending', 'paid') DEFAULT 'pending' COMMENT 'حالة الدفع',
    paid_at TIMESTAMP NULL COMMENT 'تاريخ الدفع الفعلي',
    notes TEXT COMMENT 'ملاحظات',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- مفتاح أجنبي
    CONSTRAINT fk_payroll_users 
        FOREIGN KEY (user_id) REFERENCES users(id) 
        ON DELETE CASCADE,
    
    -- منع تكرار راتب لنفس الموظف في نفس الشهر
    CONSTRAINT unique_month_user 
        UNIQUE (user_id, month_year),
    
    INDEX idx_payroll_month (month_year),
    INDEX idx_payroll_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. جدول إشعارات النظام (Notifications)
-- =====================================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL COMMENT 'المستلم',
    title VARCHAR(150) NOT NULL COMMENT 'عنوان الإشعار',
    message TEXT NOT NULL COMMENT 'نص الإشعار',
    type ENUM('info', 'warning', 'danger', 'success') DEFAULT 'info' COMMENT 'نوع الإشعار',
    is_read TINYINT(1) DEFAULT 0 COMMENT 'حالة القراءة: 0 غير مقروء، 1 مقروء',
    link VARCHAR(255) COMMENT 'رابط مرتبط بالإشعار',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- مفتاح أجنبي
    CONSTRAINT fk_notifications_users 
        FOREIGN KEY (user_id) REFERENCES users(id) 
        ON DELETE CASCADE,
    
    INDEX idx_notifications_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- بيانات أولية (Seed Data)
-- =====================================================

-- إدخال الصلاحيات الأساسية
INSERT INTO roles (name, description) VALUES 
('admin', 'مدير النظام - صلاحيات كاملة للوصول إلى جميع الوحدات'),
('accountant', 'محاسب - إدارة الإيرادات، المصروفات، والتقارير المالية'),
('employee', 'موظف - صلاحيات محدودة للاطلاع فقط');

-- إدخال مستخدم مدير افتراضي
-- ملاحظة: كلمة المرور الافتراضية هي "admin123" مشفرة بـ password_hash
-- hash لكلمة: admin123
INSERT INTO users (username, email, password_hash, role_id, full_name, is_active) VALUES 
('admin', 'admin@zeroone.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'مدير النظام', 1);

-- =====================================================
-- عرض ملخص الجداول المنشأة
-- =====================================================
SELECT 
    TABLE_NAME,
    TABLE_COMMENT,
    TABLE_ROWS
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'zero_one_erp'
ORDER BY TABLE_NAME;
