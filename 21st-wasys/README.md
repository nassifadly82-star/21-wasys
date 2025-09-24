# WaSys - WhatsApp Marketing System v2.1

نظام إدارة WhatsApp متكامل لإدارة الرسائل والحملات التسويقية عبر WhatsApp Business.

## المميزات الأساسية

- ✅ إرسال رسائل WhatsApp مباشرة
- ✅ إدارة جهات الاتصال والمجموعات  
- ✅ إنشاء حملات تسويقية مجدولة
- ✅ رفع وإدارة الملفات والمرفقات
- ✅ تقارير مفصلة وإحصائيات
- ✅ واجهة عربية متجاوبة
- ✅ نظام مستخدمين متقدم
- ✅ API متكامل للتطوير

## متطلبات النظام

### خادم الويب
- PHP 7.4 أو أحدث
- MySQL 5.7 أو أحدث  
- Apache أو Nginx
- امتدادات PHP: PDO, PDO_MySQL, GD, CURL, JSON

### Node.js (لعميل WhatsApp)
- Node.js 16.0 أو أحدث
- NPM 8.0 أو أحدث

## التثبيت السريع

### 1. رفع الملفات
رفع جميع الملفات إلى مجلد الخادم

### 2. إعداد قاعدة البيانات
```sql
CREATE DATABASE wasys_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. تكوين الإعدادات
```bash
cp .env.example .env
```
ثم قم بتحديث الإعدادات في ملف `.env`

### 4. تثبيت التبعيات

**PHP:**
```bash
composer install
```

**Node.js:**
```bash
cd whatsapp-client
npm install
```

### 5. تعيين الصلاحيات
```bash
chmod 755 uploads/ temp/ logs/ storage/
chmod 644 .env
```

### 6. تشغيل عميل WhatsApp
```bash
cd whatsapp-client  
npm start
```

## الاستخدام

### تسجيل الدخول الافتراضي
- **اسم المستخدم:** admin
- **كلمة المرور:** admin123

### ربط WhatsApp
1. انتقل إلى http://localhost:3000/qr
2. امسح رمز QR بهاتفك
3. انتظر تأكيد الاتصال

### إرسال الرسائل
1. سجل دخولك للنظام
2. انتقل إلى صفحة "الرسائل"
3. اختر جهة الاتصال واكتب الرسالة
4. اضغط "إرسال"

## هيكل المشروع

```
wasys/
├── api/                    # واجهات برمجة التطبيقات
├── assets/                 # الملفات الثابتة (CSS, JS, صور)
├── config/                 # ملفات التكوين
├── includes/               # ملفات PHP الأساسية
├── whatsapp-client/        # تطبيق Node.js للـ WhatsApp
├── uploads/                # الملفات المرفوعة
├── temp/                   # الملفات المؤقتة
├── logs/                   # ملفات السجلات
├── storage/                # التخزين الداخلي
└── *.php                  # صفحات الويب الرئيسية
```

## التخصيص والتطوير

### إضافة ميزات جديدة
1. أنشئ ملف API في مجلد `api/`
2. أضف الواجهة في الملفات المناسبة
3. حدث JavaScript في `assets/js/`

### تخصيص التصميم  
- عدل ملفات CSS في `assets/css/`
- استخدم متغيرات CSS للألوان والخطوط
- الواجهة متجاوبة افتراضياً

## الأمان والحماية

- 🛡️ تشفير كلمات المرور
- 🔐 حماية CSRF
- 🚫 منع SQL Injection
- 📁 حماية الملفات الحساسة
- 🔒 تشفير الجلسات

## استكشاف الأخطاء

### مشاكل الاتصال بـ WhatsApp
1. تأكد من تشغيل خادم Node.js
2. تحقق من ملفات السجلات
3. امسح رمز QR مرة أخرى

### مشاكل رفع الملفات
1. تحقق من صلاحيات مجلد uploads/
2. راجع حدود رفع الملفات في PHP
3. تأكد من وجود مساحة كافية

## الدعم والمساعدة

- 📖 الوثائق: `docs/`
- 🐛 تقرير مشاكل: GitHub Issues  
- 💬 المجتمع: Telegram/WhatsApp Groups
- 📧 البريد الإلكتروني: support@wasys.com

## المساهمة

نرحب بمساهماتكم! يرجى:
1. عمل Fork للمشروع
2. إنشاء branch جديد للميزة
3. إرسال Pull Request

## الترخيص

مرخص تحت رخصة MIT - راجع ملف [LICENSE](LICENSE)

## شكر وتقدير

- [whatsapp-web.js](https://github.com/pedroslopez/whatsapp-web.js) - مكتبة WhatsApp Web
- [Font Awesome](https://fontawesome.com/) - الأيقونات
- [Cairo Font](https://fonts.google.com/specimen/Cairo) - الخط العربي

---

**تم التطوير بواسطة فريق WaSys**  
© 2024 جميع الحقوق محفوظة