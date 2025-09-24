/**
 * =====================================================
 * WaSys - Main JavaScript File
 * =====================================================
 * الملف الرئيسي للـ JavaScript في نظام إدارة التسويق عبر الواتساب
 * 
 * @version 1.0.0
 * @author WaSys Development Team
 * @license MIT
 * =====================================================
 */

(function() {
    'use strict';
    
    // ===== المتغيرات العامة =====
    let sidebar = null;
    let mainContent = null;
    let sidebarToggle = null;
    let notifications = [];
    let loadingOverlay = null;
    
    // إعدادات النظام
    const settings = {
        debug: false,
        apiUrl: '/api',
        uploadUrl: '/api/files.php',
        maxFileSize: 10 * 1024 * 1024, // 10MB
        allowedFileTypes: ['image/*', 'audio/*', 'video/*', 'application/pdf', '.doc', '.docx'],
        notificationDuration: 5000,
        autoSaveInterval: 30000, // 30 seconds
        maxRetries: 3,
        retryDelay: 1000
    };
    
    // ===== تهيئة النظام =====
    document.addEventListener('DOMContentLoaded', function() {
        initializeSystem();
        setupEventListeners();
        checkConnection();
        startAutoSave();
        
        if (settings.debug) {
            console.log('WaSys system initialized successfully');
        }
    });
    
    /**
     * تهيئة النظام الأساسية
     */
    function initializeSystem() {
        // تهيئة العناصر الأساسية
        sidebar = document.querySelector('.sidebar');
        mainContent = document.querySelector('.main-content');
        sidebarToggle = document.querySelector('.sidebar-toggle');
        
        // إنشاء overlay التحميل
        createLoadingOverlay();
        
        // تهيئة المكونات
        initializeTabs();
        initializeAccordions();
        initializeModals();
        initializeTooltips();
        initializeForms();
        initializeCharts();
        
        // تحميل الإعدادات المحفوظة
        loadUserSettings();
        
        // تحديث الوقت كل ثانية
        updateClock();
        setInterval(updateClock, 1000);
    }
    
    /**
     * إعداد مستمعي الأحداث
     */
    function setupEventListeners() {
        // تبديل الشريط الجانبي
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', toggleSidebar);
        }
        
        // إغلاق الشريط الجانبي في الشاشات الصغيرة
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768 && 
                !sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target)) {
                closeSidebar();
            }
        });
        
        // تغيير حجم النافذة
        window.addEventListener('resize', handleResize);
        
        // منع إرسال النماذج الفارغة
        document.addEventListener('submit', handleFormSubmit);
        
        // معالجة رفع الملفات
        document.addEventListener('change', handleFileUpload);
        
        // اختصارات لوحة المفاتيح
        document.addEventListener('keydown', handleKeyboardShortcuts);
        
        // إغلاق الإشعارات
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('notification-close')) {
                closeNotification(e.target.closest('.notification'));
            }
        });
        
        // منع النقر بالزر الأيمن في الوضع الإنتاجي
        if (!settings.debug) {
            document.addEventListener('contextmenu', function(e) {
                e.preventDefault();
            });
        }
    }
    
    // ===== إدارة الشريط الجانبي =====
    
    /**
     * تبديل حالة الشريط الجانبي
     */
    function toggleSidebar() {
        if (window.innerWidth <= 768) {
            sidebar.classList.toggle('show');
        } else {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        }
        
        // تحديث المخططات بعد تغيير العرض
        setTimeout(updateCharts, 300);
    }
    
    /**
     * إغلاق الشريط الجانبي
     */
    function closeSidebar() {
        if (window.innerWidth <= 768) {
            sidebar.classList.remove('show');
        }
    }
    
    /**
     * معالجة تغيير حجم النافذة
     */
    function handleResize() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('show');
        }
        
        // تحديث المخططات
        updateCharts();
    }
    
    // ===== نظام الإشعارات =====
    
    /**
     * عرض إشعار
     * @param {string} message - نص الرسالة
     * @param {string} type - نوع الإشعار (success, error, warning, info)
     * @param {number} duration - مدة العرض بالميللي ثانية
     */
    function showNotification(message, type = 'info', duration = settings.notificationDuration) {
        const notification = createNotificationElement(message, type);
        document.body.appendChild(notification);
        
        // عرض الإشعار
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        // إخفاء الإشعار تلقائياً
        if (duration > 0) {
            setTimeout(() => {
                closeNotification(notification);
            }, duration);
        }
        
        // إضافة للقائمة
        notifications.push(notification);
        
        // تحديد عدد الإشعارات القصوى
        if (notifications.length > 5) {
            closeNotification(notifications[0]);
        }
    }
    
    /**
     * إنشاء عنصر الإشعار
     */
    function createNotificationElement(message, type) {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };
        
        notification.innerHTML = `
            <div class="notification-content">
                <i class="${icons[type] || icons.info}"></i>
                <span class="notification-message">${message}</span>
                <button class="notification-close" type="button">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        return notification;
    }
    
    /**
     * إغلاق إشعار
     */
    function closeNotification(notification) {
        if (!notification) return;
        
        notification.classList.remove('show');
        
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
            
            const index = notifications.indexOf(notification);
            if (index > -1) {
                notifications.splice(index, 1);
            }
        }, 300);
    }
    
    // ===== إدارة النماذج =====
    
    /**
     * تهيئة النماذج
     */
    function initializeForms() {
        // التحقق من صحة النماذج
        const forms = document.querySelectorAll('form[data-validate]');
        forms.forEach(form => {
            form.addEventListener('submit', validateForm);
            
            // التحقق المباشر أثناء الكتابة
            const inputs = form.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                input.addEventListener('blur', () => validateField(input));
                input.addEventListener('input', () => clearFieldError(input));
            });
        });
        
        // النماذج التلقائية (AJAX)
        const ajaxForms = document.querySelectorAll('form[data-ajax]');
        ajaxForms.forEach(form => {
            form.addEventListener('submit', handleAjaxForm);
        });
    }
    
    /**
     * معالجة إرسال النماذج
     */
    function handleFormSubmit(e) {
        const form = e.target;
        
        if (form.tagName !== 'FORM') return;
        
        // منع الإرسال إذا كان النموذج قيد المعالجة
        if (form.classList.contains('processing')) {
            e.preventDefault();
            return;
        }
        
        // التحقق من وجود بيانات
        if (form.dataset.requireData && !hasFormData(form)) {
            e.preventDefault();
            showNotification('يرجى ملء البيانات المطلوبة', 'warning');
            return;
        }
    }
    
    /**
     * معالجة النماذج عبر AJAX
     */
    async function handleAjaxForm(e) {
        e.preventDefault();
        
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn ? submitBtn.innerHTML : '';
        
        try {
            // تعطيل النموذج
            form.classList.add('processing');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري المعالجة...';
            }
            
            // إرسال البيانات
            const formData = new FormData(form);
            const response = await fetch(form.action || window.location.href, {
                method: form.method || 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                showNotification(result.message || 'تم الحفظ بنجاح', 'success');
                
                // إعادة تعيين النموذج إذا طُلب ذلك
                if (form.dataset.reset === 'true') {
                    form.reset();
                }
                
                // إعادة توجيه إذا طُلب ذلك
                if (result.redirect) {
                    setTimeout(() => {
                        window.location.href = result.redirect;
                    }, 1000);
                }
                
                // تحديث البيانات
                if (result.data) {
                    updatePageData(result.data);
                }
                
            } else {
                showNotification(result.message || 'حدث خطأ أثناء المعالجة', 'error');
                
                // عرض أخطاء الحقول
                if (result.errors) {
                    showFieldErrors(form, result.errors);
                }
            }
            
        } catch (error) {
            console.error('Form submission error:', error);
            showNotification('حدث خطأ في الشبكة', 'error');
            
        } finally {
            // إعادة تفعيل النموذج
            form.classList.remove('processing');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        }
    }
    
    /**
     * التحقق من صحة النموذج
     */
    function validateForm(e) {
        const form = e.target;
        let isValid = true;
        
        // مسح الأخطاء السابقة
        clearFormErrors(form);
        
        // التحقق من الحقول المطلوبة
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (!validateField(field)) {
                isValid = false;
            }
        });
        
        // التحقق المخصص
        const customValidation = form.dataset.customValidation;
        if (customValidation && window[customValidation]) {
            if (!window[customValidation](form)) {
                isValid = false;
            }
        }
        
        if (!isValid) {
            e.preventDefault();
            showNotification('يرجى تصحيح الأخطاء المعروضة', 'warning');
        }
        
        return isValid;
    }
    
    /**
     * التحقق من صحة حقل واحد
     */
    function validateField(field) {
        const value = field.value.trim();
        const type = field.type;
        let isValid = true;
        let errorMessage = '';
        
        // التحقق من الحقول المطلوبة
        if (field.required && !value) {
            isValid = false;
            errorMessage = 'هذا الحقل مطلوب';
        }
        
        // التحقق من أنواع البيانات
        else if (value) {
            switch (type) {
                case 'email':
                    if (!isValidEmail(value)) {
                        isValid = false;
                        errorMessage = 'يرجى إدخال بريد إلكتروني صحيح';
                    }
                    break;
                    
                case 'tel':
                    if (!isValidPhone(value)) {
                        isValid = false;
                        errorMessage = 'يرجى إدخال رقم هاتف صحيح';
                    }
                    break;
                    
                case 'url':
                    if (!isValidUrl(value)) {
                        isValid = false;
                        errorMessage = 'يرجى إدخال رابط صحيح';
                    }
                    break;
                    
                case 'number':
                    const min = field.min ? parseFloat(field.min) : null;
                    const max = field.max ? parseFloat(field.max) : null;
                    const numValue = parseFloat(value);
                    
                    if (isNaN(numValue)) {
                        isValid = false;
                        errorMessage = 'يرجى إدخال رقم صحيح';
                    } else if (min !== null && numValue < min) {
                        isValid = false;
                        errorMessage = `القيمة يجب أن تكون ${min} أو أكثر`;
                    } else if (max !== null && numValue > max) {
                        isValid = false;
                        errorMessage = `القيمة يجب أن تكون ${max} أو أقل`;
                    }
                    break;
            }
        }
        
        // التحقق من طول النص
        if (isValid && value) {
            const minLength = field.minLength;
            const maxLength = field.maxLength;
            
            if (minLength && value.length < minLength) {
                isValid = false;
                errorMessage = `يجب أن يكون النص ${minLength} أحرف على الأقل`;
            } else if (maxLength && value.length > maxLength) {
                isValid = false;
                errorMessage = `يجب أن يكون النص ${maxLength} أحرف على الأكثر`;
            }
        }
        
        // عرض الخطأ
        if (!isValid) {
            showFieldError(field, errorMessage);
        } else {
            clearFieldError(field);
        }
        
        return isValid;
    }
    
    /**
     * عرض خطأ حقل
     */
    function showFieldError(field, message) {
        field.classList.add('is-invalid');
        
        let errorElement = field.parentNode.querySelector('.invalid-feedback');
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'invalid-feedback';
            field.parentNode.appendChild(errorElement);
        }
        
        errorElement.textContent = message;
    }
    
    /**
     * مسح خطأ حقل
     */
    function clearFieldError(field) {
        field.classList.remove('is-invalid');
        
        const errorElement = field.parentNode.querySelector('.invalid-feedback');
        if (errorElement) {
            errorElement.remove();
        }
    }
    
    /**
     * مسح جميع أخطاء النموذج
     */
    function clearFormErrors(form) {
        const invalidFields = form.querySelectorAll('.is-invalid');
        invalidFields.forEach(field => clearFieldError(field));
    }
    
    /**
     * عرض أخطاء الحقول من الخادم
     */
    function showFieldErrors(form, errors) {
        Object.keys(errors).forEach(fieldName => {
            const field = form.querySelector(`[name="${fieldName}"]`);
            if (field) {
                showFieldError(field, errors[fieldName]);
            }
        });
    }
    
    // ===== إدارة الملفات =====
    
    /**
     * معالجة رفع الملفات
     */
    function handleFileUpload(e) {
        const input = e.target;
        
        if (input.type !== 'file' || !input.files.length) return;
        
        const files = Array.from(input.files);
        
        // التحقق من حجم الملفات
        for (let file of files) {
            if (file.size > settings.maxFileSize) {
                showNotification(`حجم الملف ${file.name} كبير جداً. الحد الأقصى ${formatFileSize(settings.maxFileSize)}`, 'warning');
                input.value = '';
                return;
            }
        }
        
        // معاينة الملفات
        if (input.dataset.preview) {
            previewFiles(files, input.dataset.preview);
        }
        
        // رفع تلقائي
        if (input.dataset.autoUpload === 'true') {
            uploadFiles(files, input);
        }
    }
    
    /**
     * رفع الملفات
     */
    async function uploadFiles(files, input) {
        const progressContainer = document.getElementById(input.dataset.progress || 'upload-progress');
        
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            
            try {
                // إنشاء شريط التقدم
                let progressBar = null;
                if (progressContainer) {
                    progressBar = createProgressBar(file.name);
                    progressContainer.appendChild(progressBar);
                }
                
                // رفع الملف
                const result = await uploadFile(file, progressBar);
                
                if (result.success) {
                    showNotification(`تم رفع ${file.name} بنجاح`, 'success');
                    
                    // استدعاء callback إذا وُجد
                    if (input.dataset.callback && window[input.dataset.callback]) {
                        window[input.dataset.callback](result.data);
                    }
                } else {
                    showNotification(`فشل في رفع ${file.name}: ${result.message}`, 'error');
                }
                
            } catch (error) {
                console.error('Upload error:', error);
                showNotification(`حدث خطأ أثناء رفع ${file.name}`, 'error');
                
            } finally {
                // إزالة شريط التقدم
                if (progressBar && progressBar.parentNode) {
                    setTimeout(() => {
                        progressBar.parentNode.removeChild(progressBar);
                    }, 2000);
                }
            }
        }
    }
    
    /**
     * رفع ملف واحد
     */
    function uploadFile(file, progressBar) {
        return new Promise((resolve, reject) => {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('action', 'upload');
            
            const xhr = new XMLHttpRequest();
            
            // تحديث التقدم
            xhr.upload.addEventListener('progress', (e) => {
                if (e.lengthComputable && progressBar) {
                    const percentComplete = (e.loaded / e.total) * 100;
                    updateProgressBar(progressBar, percentComplete);
                }
            });
            
            // اكتمال الرفع
            xhr.addEventListener('load', () => {
                try {
                    const response = JSON.parse(xhr.responseText);
                    resolve(response);
                } catch (error) {
                    reject(error);
                }
            });
            
            // خطأ في الرفع
            xhr.addEventListener('error', () => {
                reject(new Error('Network error'));
            });
            
            // إرسال الطلب
            xhr.open('POST', settings.uploadUrl);
            xhr.send(formData);
        });
    }
    
    /**
     * إنشاء شريط التقدم
     */
    function createProgressBar(fileName) {
        const progressBar = document.createElement('div');
        progressBar.className = 'upload-progress-item';
        progressBar.innerHTML = `
            <div class="progress-info">
                <span class="file-name">${fileName}</span>
                <span class="progress-percent">0%</span>
            </div>
            <div class="progress">
                <div class="progress-bar" style="width: 0%"></div>
            </div>
        `;
        
        return progressBar;
    }
    
    /**
     * تحديث شريط التقدم
     */
    function updateProgressBar(progressBarContainer, percent) {
        const progressBar = progressBarContainer.querySelector('.progress-bar');
        const progressPercent = progressBarContainer.querySelector('.progress-percent');
        
        if (progressBar) {
            progressBar.style.width = percent + '%';
        }
        
        if (progressPercent) {
            progressPercent.textContent = Math.round(percent) + '%';
        }
    }
    
    /**
     * معاينة الملفات
     */
    function previewFiles(files, previewContainerId) {
        const container = document.getElementById(previewContainerId);
        if (!container) return;
        
        files.forEach(file => {
            const preview = createFilePreview(file);
            container.appendChild(preview);
        });
    }
    
    /**
     * إنشاء معاينة ملف
     */
    function createFilePreview(file) {
        const preview = document.createElement('div');
        preview.className = 'file-preview';
        
        const reader = new FileReader();
        
        if (file.type.startsWith('image/')) {
            reader.onload = function(e) {
                preview.innerHTML = `
                    <img src="${e.target.result}" alt="${file.name}">
                    <div class="file-info">
                        <span class="file-name">${file.name}</span>
                        <span class="file-size">${formatFileSize(file.size)}</span>
                    </div>
                `;
            };
            reader.readAsDataURL(file);
        } else {
            preview.innerHTML = `
                <div class="file-icon">
                    <i class="fas fa-file"></i>
                </div>
                <div class="file-info">
                    <span class="file-name">${file.name}</span>
                    <span class="file-size">${formatFileSize(file.size)}</span>
                </div>
            `;
        }
        
        return preview;
    }
    
    // ===== المكونات التفاعلية =====
    
    /**
     * تهيئة التبويبات
     */
    function initializeTabs() {
        const tabContainers = document.querySelectorAll('.tabs');
        
        tabContainers.forEach(container => {
            const tabs = container.querySelectorAll('.tab');
            const contents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', (e) => {
                    e.preventDefault();
                    
                    // إزالة الفئة النشطة
                    tabs.forEach(t => t.classList.remove('active'));
                    contents.forEach(c => c.classList.remove('active'));
                    
                    // إضافة الفئة النشطة
                    tab.classList.add('active');
                    const targetId = tab.dataset.target;
                    const targetContent = document.getElementById(targetId);
                    
                    if (targetContent) {
                        targetContent.classList.add('active');
                    }
                });
            });
        });
    }
    
    /**
     * تهيئة الأكورديون
     */
    function initializeAccordions() {
        const accordions = document.querySelectorAll('.accordion');
        
        accordions.forEach(accordion => {
            const headers = accordion.querySelectorAll('.accordion-header');
            
            headers.forEach(header => {
                header.addEventListener('click', () => {
                    const item = header.parentNode;
                    const isActive = item.classList.contains('active');
                    
                    // إغلاق جميع العناصر
                    accordion.querySelectorAll('.accordion-item').forEach(i => {
                        i.classList.remove('active');
                    });
                    
                    // فتح العنصر المحدد
                    if (!isActive) {
                        item.classList.add('active');
                    }
                });
            });
        });
    }
    
    /**
     * تهيئة النوافذ المنبثقة
     */
    function initializeModals() {
        // أزرار فتح النوافذ
        const modalTriggers = document.querySelectorAll('[data-modal]');
        modalTriggers.forEach(trigger => {
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                const modalId = trigger.dataset.modal;
                openModal(modalId);
            });
        });
        
        // أزرار إغلاق النوافذ
        const modalCloses = document.querySelectorAll('.modal-close, [data-dismiss="modal"]');
        modalCloses.forEach(close => {
            close.addEventListener('click', (e) => {
                e.preventDefault();
                const modal = close.closest('.modal');
                if (modal) {
                    closeModal(modal);
                }
            });
        });
        
        // إغلاق بالنقر خارج النافذة
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                closeModal(e.target);
            }
        });
        
        // إغلاق بمفتاح Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const openModal = document.querySelector('.modal.show');
                if (openModal) {
                    closeModal(openModal);
                }
            }
        });
    }
    
    /**
     * فتح نافذة منبثقة
     */
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
        
        // تركيز على أول حقل إدخال
        const firstInput = modal.querySelector('input, textarea, select');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    }
    
    /**
     * إغلاق نافذة منبثقة
     */
    function closeModal(modal) {
        if (!modal) return;
        
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
    
    /**
     * تهيئة التلميحات
     */
    function initializeTooltips() {
        const tooltipElements = document.querySelectorAll('[data-tooltip]');
        
        tooltipElements.forEach(element => {
            element.addEventListener('mouseenter', showTooltip);
            element.addEventListener('mouseleave', hideTooltip);
        });
    }
    
    /**
     * عرض تلميح
     */
    function showTooltip(e) {
        const element = e.target;
        const text = element.dataset.tooltip;
        
        if (!text) return;
        
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        document.body.appendChild(tooltip);
        
        // تحديد الموقع
        const rect = element.getBoundingClientRect();
        tooltip.style.left = rect.left + (rect.width / 2) + 'px';
        tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
        
        element._tooltip = tooltip;
    }
    
    /**
     * إخفاء تلميح
     */
    function hideTooltip(e) {
        const element = e.target;
        
        if (element._tooltip) {
            element._tooltip.remove();
            delete element._tooltip;
        }
    }
    
    // ===== المخططات والرسوم البيانية =====
    
    /**
     * تهيئة المخططات
     */
    function initializeCharts() {
        // تحديث المخططات عند تحميل الصفحة
        updateCharts();
        
        // تحديث دوري للمخططات
        setInterval(updateCharts, 30000); // كل 30 ثانية
    }
    
    /**
     * تحديث المخططات
     */
    function updateCharts() {
        const chartContainers = document.querySelectorAll('.chart-container');
        
        chartContainers.forEach(container => {
            const chartType = container.dataset.chart;
            const chartData = container.dataset.data;
            
            if (chartType && window[`render${chartType}Chart`]) {
                window[`render${chartType}Chart`](container, chartData);
            }
        });
    }
    
    // ===== المساعدات والأدوات =====
    
    /**
     * إنشاء overlay التحميل
     */
    function createLoadingOverlay() {
        loadingOverlay = document.createElement('div');
        loadingOverlay.className = 'loading-overlay';
        loadingOverlay.innerHTML = `
            <div class="spinner"></div>
            <p>جاري التحميل...</p>
        `;
        document.body.appendChild(loadingOverlay);
    }
    
    /**
     * عرض شاشة التحميل
     */
    function showLoading(message = 'جاري التحميل...') {
        if (loadingOverlay) {
            const messageElement = loadingOverlay.querySelector('p');
            if (messageElement) {
                messageElement.textContent = message;
            }
            loadingOverlay.classList.add('show');
        }
    }
    
    /**
     * إخفاء شاشة التحميل
     */
    function hideLoading() {
        if (loadingOverlay) {
            loadingOverlay.classList.remove('show');
        }
    }
    
    /**
     * تنسيق حجم الملف
     */
    function formatFileSize(bytes) {
        const sizes = ['بايت', 'كب', 'مب', 'جب'];
        if (bytes === 0) return '0 بايت';
        const i = Math.floor(Math.log(bytes) / Math.log(1024));
        return Math.round(bytes / Math.pow(1024, i) * 100) / 100 + ' ' + sizes[i];
    }
    
    /**
     * التحقق من صحة البريد الإلكتروني
     */
    function isValidEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }
    
    /**
     * التحقق من صحة رقم الهاتف
     */
    function isValidPhone(phone) {
        const regex = /^[\+]?[1-9][\d]{0,15}$/;
        return regex.test(phone.replace(/\s/g, ''));
    }
    
    /**
     * التحقق من صحة الرابط
     */
    function isValidUrl(url) {
        try {
            new URL(url);
            return true;
        } catch (e) {
            return false;
        }
    }
    
    /**
     * التحقق من وجود بيانات في النموذج
     */
    function hasFormData(form) {
        const formData = new FormData(form);
        for (let [key, value] of formData.entries()) {
            if (value.toString().trim()) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * تحديث بيانات الصفحة
     */
    function updatePageData(data) {
        // تحديث العناصر بناءً على البيانات المستلمة
        Object.keys(data).forEach(key => {
            const elements = document.querySelectorAll(`[data-update="${key}"]`);
            elements.forEach(element => {
                if (element.tagName === 'INPUT' || element.tagName === 'TEXTAREA') {
                    element.value = data[key];
                } else {
                    element.textContent = data[key];
                }
            });
        });
    }
    
    /**
     * تحديث الساعة
     */
    function updateClock() {
        const clockElements = document.querySelectorAll('.current-time');
        if (clockElements.length === 0) return;
        
        const now = new Date();
        const timeString = now.toLocaleTimeString('ar-SA', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        clockElements.forEach(element => {
            element.textContent = timeString;
        });
    }
    
    /**
     * حفظ إعدادات المستخدم
     */
    function saveUserSettings() {
        const settings = {
            sidebarCollapsed: sidebar.classList.contains('collapsed'),
            theme: document.body.classList.contains('dark-theme') ? 'dark' : 'light'
        };
        
        localStorage.setItem('wasysSettings', JSON.stringify(settings));
    }
    
    /**
     * تحميل إعدادات المستخدم
     */
    function loadUserSettings() {
        const savedSettings = localStorage.getItem('wasysSettings');
        if (!savedSettings) return;
        
        try {
            const settings = JSON.parse(savedSettings);
            
            if (settings.sidebarCollapsed && window.innerWidth > 768) {
                sidebar.classList.add('collapsed');
            }
            
            if (settings.theme === 'dark') {
                document.body.classList.add('dark-theme');
            }
        } catch (e) {
            console.error('Error loading user settings:', e);
        }
    }
    
    /**
     * فحص الاتصال
     */
    async function checkConnection() {
        try {
            const response = await fetch('/api/ping.php', {
                method: 'GET',
                cache: 'no-cache'
            });
            
            if (response.ok) {
                document.body.classList.add('connected');
                document.body.classList.remove('disconnected');
            } else {
                throw new Error('Connection failed');
            }
        } catch (error) {
            document.body.classList.add('disconnected');
            document.body.classList.remove('connected');
            console.warn('Connection check failed:', error);
        }
    }
    
    /**
     * بدء الحفظ التلقائي
     */
    function startAutoSave() {
        setInterval(() => {
            const autoSaveForms = document.querySelectorAll('form[data-autosave]');
            autoSaveForms.forEach(form => {
                if (hasFormData(form)) {
                    saveFormData(form);
                }
            });
        }, settings.autoSaveInterval);
    }
    
    /**
     * حفظ بيانات النموذج محلياً
     */
    function saveFormData(form) {
        const formData = new FormData(form);
        const data = {};
        
        for (let [key, value] of formData.entries()) {
            data[key] = value;
        }
        
        const formId = form.id || form.dataset.autosave;
        localStorage.setItem(`autosave_${formId}`, JSON.stringify(data));
    }
    
    /**
     * استعادة بيانات النموذج
     */
    function restoreFormData(form) {
        const formId = form.id || form.dataset.autosave;
        const savedData = localStorage.getItem(`autosave_${formId}`);
        
        if (!savedData) return;
        
        try {
            const data = JSON.parse(savedData);
            
            Object.keys(data).forEach(key => {
                const field = form.querySelector(`[name="${key}"]`);
                if (field && field.type !== 'file') {
                    field.value = data[key];
                }
            });
        } catch (e) {
            console.error('Error restoring form data:', e);
        }
    }
    
    /**
     * معالجة اختصارات لوحة المفاتيح
     */
    function handleKeyboardShortcuts(e) {
        // Ctrl/Cmd + S للحفظ
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            const activeForm = document.querySelector('form:focus-within');
            if (activeForm) {
                activeForm.dispatchEvent(new Event('submit'));
            }
        }
        
        // Ctrl/Cmd + / للبحث
        if ((e.ctrlKey || e.metaKey) && e.key === '/') {
            e.preventDefault();
            const searchInput = document.querySelector('input[type="search"], input[name="search"]');
            if (searchInput) {
                searchInput.focus();
            }
        }
        
        // ESC لإغلاق النوافذ
        if (e.key === 'Escape') {
            const openNotifications = document.querySelectorAll('.notification.show');
            openNotifications.forEach(notification => {
                closeNotification(notification);
            });
        }
    }
    
    // ===== تصدير الدوال العامة =====
    
    // جعل الدوال المهمة متاحة عالمياً
    window.WaSys = {
        // إدارة الإشعارات
        showNotification,
        closeNotification,
        
        // إدارة التحميل
        showLoading,
        hideLoading,
        
        // إدارة النوافذ المنبثقة
        openModal,
        closeModal,
        
        // إدارة الملفات
        uploadFiles,
        formatFileSize,
        
        // إدارة النماذج
        validateForm,
        validateField,
        clearFormErrors,
        
        // المساعدات
        isValidEmail,
        isValidPhone,
        isValidUrl,
        updatePageData,
        
        // إدارة الإعدادات
        saveUserSettings,
        loadUserSettings,
        
        // إدارة الاتصال
        checkConnection,
        
        // إدارة المخططات
        updateCharts,
        
        // الإعدادات
        settings
    };
    
    /**
     * API للتفاعل مع الخادم
     */
    window.WaSys.api = {
        /**
         * إرسال طلب GET
         */
        get: async function(url, params = {}) {
            const queryString = new URLSearchParams(params).toString();
            const fullUrl = url + (queryString ? '?' + queryString : '');
            
            return this.request(fullUrl, {
                method: 'GET'
            });
        },
        
        /**
         * إرسال طلب POST
         */
        post: async function(url, data = {}) {
            const body = data instanceof FormData ? data : JSON.stringify(data);
            const headers = data instanceof FormData ? {} : {
                'Content-Type': 'application/json'
            };
            
            return this.request(url, {
                method: 'POST',
                body,
                headers
            });
        },
        
        /**
         * إرسال طلب PUT
         */
        put: async function(url, data = {}) {
            return this.request(url, {
                method: 'PUT',
                body: JSON.stringify(data),
                headers: {
                    'Content-Type': 'application/json'
                }
            });
        },
        
        /**
         * إرسال طلب DELETE
         */
        delete: async function(url) {
            return this.request(url, {
                method: 'DELETE'
            });
        },
        
        /**
         * إرسال طلب HTTP عام
         */
        request: async function(url, options = {}) {
            const defaultOptions = {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    ...options.headers
                }
            };
            
            const finalOptions = { ...defaultOptions, ...options };
            
            try {
                const response = await fetch(url, finalOptions);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const contentType = response.headers.get('content-type');
                
                if (contentType && contentType.includes('application/json')) {
                    return await response.json();
                } else {
                    return await response.text();
                }
                
            } catch (error) {
                console.error('API request failed:', error);
                throw error;
            }
        }
    };
    
    /**
     * مساعدات لمعالجة البيانات
     */
    window.WaSys.utils = {
        /**
         * تنسيق التاريخ
         */
        formatDate: function(date, format = 'YYYY-MM-DD') {
            if (!(date instanceof Date)) {
                date = new Date(date);
            }
            
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            const hours = String(date.getHours()).padStart(2, '0');
            const minutes = String(date.getMinutes()).padStart(2, '0');
            const seconds = String(date.getSeconds()).padStart(2, '0');
            
            return format
                .replace('YYYY', year)
                .replace('MM', month)
                .replace('DD', day)
                .replace('HH', hours)
                .replace('mm', minutes)
                .replace('ss', seconds);
        },
        
        /**
         * تنسيق الأرقام
         */
        formatNumber: function(number, decimals = 0) {
            return new Intl.NumberFormat('ar-SA', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            }).format(number);
        },
        
        /**
         * تنسيق العملة
         */
        formatCurrency: function(amount, currency = 'SAR') {
            return new Intl.NumberFormat('ar-SA', {
                style: 'currency',
                currency: currency
            }).format(amount);
        },
        
        /**
         * إنشاء معرف فريد
         */
        generateId: function(prefix = 'id') {
            return prefix + '_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        },
        
        /**
         * تأخير التنفيذ
         */
        debounce: function(func, wait, immediate) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    timeout = null;
                    if (!immediate) func(...args);
                };
                const callNow = immediate && !timeout;
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
                if (callNow) func(...args);
            };
        },
        
        /**
         * تحديد معدل التنفيذ
         */
        throttle: function(func, limit) {
            let inThrottle;
            return function() {
                const args = arguments;
                const context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        },
        
        /**
         * نسخ النص للحافظة
         */
        copyToClipboard: async function(text) {
            try {
                await navigator.clipboard.writeText(text);
                showNotification('تم نسخ النص', 'success');
                return true;
            } catch (error) {
                console.error('Failed to copy text:', error);
                showNotification('فشل في نسخ النص', 'error');
                return false;
            }
        },
        
        /**
         * تحويل البيانات إلى CSV
         */
        arrayToCSV: function(data, headers = null) {
            if (!data || !data.length) return '';
            
            const csvHeaders = headers || Object.keys(data[0]);
            const csvRows = [csvHeaders.join(',')];
            
            data.forEach(row => {
                const values = csvHeaders.map(header => {
                    const value = row[header] || '';
                    return `"${String(value).replace(/"/g, '""')}"`;
                });
                csvRows.push(values.join(','));
            });
            
            return csvRows.join('\n');
        },
        
        /**
         * تنزيل ملف
         */
        downloadFile: function(content, filename, type = 'text/plain') {
            const blob = new Blob([content], { type });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        },
        
        /**
         * تحويل FormData إلى كائن
         */
        formDataToObject: function(formData) {
            const obj = {};
            for (let [key, value] of formData.entries()) {
                if (obj[key]) {
                    if (Array.isArray(obj[key])) {
                        obj[key].push(value);
                    } else {
                        obj[key] = [obj[key], value];
                    }
                } else {
                    obj[key] = value;
                }
            }
            return obj;
        },
        
        /**
         * التحقق من كون الجهاز محمول
         */
        isMobile: function() {
            return window.innerWidth <= 768;
        },
        
        /**
         * التحقق من دعم ميزة معينة
         */
        supportsFeature: function(feature) {
            switch (feature) {
                case 'notifications':
                    return 'Notification' in window;
                case 'geolocation':
                    return 'geolocation' in navigator;
                case 'camera':
                    return 'mediaDevices' in navigator && 'getUserMedia' in navigator.mediaDevices;
                case 'clipboard':
                    return 'clipboard' in navigator;
                case 'serviceWorker':
                    return 'serviceWorker' in navigator;
                default:
                    return false;
            }
        }
    };
    
    /**
     * مخزن البيانات المحلي
     */
    window.WaSys.storage = {
        /**
         * حفظ البيانات
         */
        set: function(key, value, expiry = null) {
            const data = {
                value: value,
                expiry: expiry ? Date.now() + expiry : null
            };
            
            try {
                localStorage.setItem('wasys_' + key, JSON.stringify(data));
                return true;
            } catch (error) {
                console.error('Storage set error:', error);
                return false;
            }
        },
        
        /**
         * استرجاع البيانات
         */
        get: function(key, defaultValue = null) {
            try {
                const item = localStorage.getItem('wasys_' + key);
                if (!item) return defaultValue;
                
                const data = JSON.parse(item);
                
                // التحقق من انتهاء الصلاحية
                if (data.expiry && Date.now() > data.expiry) {
                    this.remove(key);
                    return defaultValue;
                }
                
                return data.value;
            } catch (error) {
                console.error('Storage get error:', error);
                return defaultValue;
            }
        },
        
        /**
         * حذف البيانات
         */
        remove: function(key) {
            try {
                localStorage.removeItem('wasys_' + key);
                return true;
            } catch (error) {
                console.error('Storage remove error:', error);
                return false;
            }
        },
        
        /**
         * مسح جميع البيانات
         */
        clear: function() {
            try {
                const keys = Object.keys(localStorage);
                keys.forEach(key => {
                    if (key.startsWith('wasys_')) {
                        localStorage.removeItem(key);
                    }
                });
                return true;
            } catch (error) {
                console.error('Storage clear error:', error);
                return false;
            }
        }
    };
    
    /**
     * إدارة الأحداث المخصصة
     */
    window.WaSys.events = {
        listeners: {},
        
        /**
         * إضافة مستمع حدث
         */
        on: function(event, callback) {
            if (!this.listeners[event]) {
                this.listeners[event] = [];
            }
            this.listeners[event].push(callback);
        },
        
        /**
         * إزالة مستمع حدث
         */
        off: function(event, callback) {
            if (!this.listeners[event]) return;
            
            const index = this.listeners[event].indexOf(callback);
            if (index > -1) {
                this.listeners[event].splice(index, 1);
            }
        },
        
        /**
         * إطلاق حدث
         */
        emit: function(event, data = null) {
            if (!this.listeners[event]) return;
            
            this.listeners[event].forEach(callback => {
                try {
                    callback(data);
                } catch (error) {
                    console.error('Event callback error:', error);
                }
            });
        },
        
        /**
         * إضافة مستمع حدث لمرة واحدة
         */
        once: function(event, callback) {
            const onceCallback = (data) => {
                callback(data);
                this.off(event, onceCallback);
            };
            this.on(event, onceCallback);
        }
    };
    
    // ===== تهيئة الأحداث المخصصة =====
    
    // حدث تحديث البيانات
    window.WaSys.events.on('dataUpdated', function(data) {
        updatePageData(data);
        updateCharts();
    });
    
    // حدث تغيير الاتصال
    window.WaSys.events.on('connectionChanged', function(isConnected) {
        if (isConnected) {
            showNotification('تم استعادة الاتصال', 'success');
        } else {
            showNotification('انقطع الاتصال', 'warning');
        }
    });
    
    // حدث حفظ النموذج
    window.WaSys.events.on('formSaved', function(formData) {
        showNotification('تم حفظ البيانات بنجاح', 'success');
    });
    
    // حدث رفع الملف
    window.WaSys.events.on('fileUploaded', function(fileData) {
        showNotification(`تم رفع الملف ${fileData.name} بنجاح`, 'success');
    });
    
    // ===== معالجة الأخطاء العامة =====
    
    window.addEventListener('error', function(e) {
        if (settings.debug) {
            console.error('Global error:', e.error);
        }
        
        // تسجيل الخطأ (يمكن إرساله للخادم)
        const errorData = {
            message: e.message,
            filename: e.filename,
            lineno: e.lineno,
            colno: e.colno,
            stack: e.error ? e.error.stack : null,
            userAgent: navigator.userAgent,
            url: window.location.href,
            timestamp: new Date().toISOString()
        };
        
        // يمكن إرسال بيانات الخطأ للخادم هنا
        // WaSys.api.post('/api/log-error.php', errorData);
    });
    
    window.addEventListener('unhandledrejection', function(e) {
        if (settings.debug) {
            console.error('Unhandled promise rejection:', e.reason);
        }
        
        // معالجة الوعود المرفوضة
        e.preventDefault();
    });
    
    // ===== تحسينات الأداء =====
    
    // تحسين التمرير
    let ticking = false;
    window.addEventListener('scroll', function() {
        if (!ticking) {
            requestAnimationFrame(function() {
                // معالجة أحداث التمرير هنا
                ticking = false;
            });
            ticking = true;
        }
    });
    
    // تحسين تغيير حجم النافذة
    const debouncedResize = window.WaSys.utils.debounce(handleResize, 250);
    window.removeEventListener('resize', handleResize);
    window.addEventListener('resize', debouncedResize);
    
    // ===== إعدادات Service Worker (اختيارية) =====
    
    if (window.WaSys.utils.supportsFeature('serviceWorker')) {
        navigator.serviceWorker.register('/sw.js')
            .then(registration => {
                if (settings.debug) {
                    console.log('Service Worker registered:', registration);
                }
            })
            .catch(error => {
                if (settings.debug) {
                    console.log('Service Worker registration failed:', error);
                }
            });
    }
    
    // ===== إشعارات المتصفح =====
    
    if (window.WaSys.utils.supportsFeature('notifications')) {
        // طلب إذن الإشعارات
        if (Notification.permission === 'default') {
            Notification.requestPermission();
        }
        
        // دالة إرسال إشعار المتصفح
        window.WaSys.sendBrowserNotification = function(title, options = {}) {
            if (Notification.permission === 'granted') {
                const notification = new Notification(title, {
                    icon: '/assets/images/logo.png',
                    badge: '/assets/images/badge.png',
                    ...options
                });
                
                notification.onclick = function() {
                    window.focus();
                    notification.close();
                };
                
                // إغلاق تلقائي بعد 5 ثوان
                setTimeout(() => {
                    notification.close();
                }, 5000);
                
                return notification;
            }
            return null;
        };
    }
    
    // ===== إشارة جاهزية النظام =====
    
    window.WaSys.events.emit('systemReady');
    
    if (settings.debug) {
        console.log('WaSys system fully loaded and ready');
        console.log('Available methods:', Object.keys(window.WaSys));
    }
    
})();