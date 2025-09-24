<?php
/**
 * WaSys Messages Management Page
 * 
 * صفحة إدارة الرسائل مع واجهة شات متقدمة
 * تدعم الإرسال والاستقبال والبحث والفلترة
 * 
 * @package WaSys
 * @author WaSys Team
 * @version 1.0
 */

define('WASYS_SECURE', true);

// تحميل الملفات المطلوبة
require_once 'config/config.php';
require_once 'includes/Database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول
requireLogin();

// التحقق من الصلاحيات
if (!checkPermission('view_messages', false)) {
    header('HTTP/1.0 403 Forbidden');
    include 'errors/403.php';
    exit;
}

$db = Database::getInstance();
$currentUser = getCurrentUser();

// معالجة الإجراءات
$action = $_GET['action'] ?? 'list';
$contactId = $_GET['contact'] ?? null;
$messageId = $_GET['id'] ?? null;

// جلب الإحصائيات
$stats = getMessagesStats();

// جلب جهات الاتصال للشات
$contacts = getContactsForChat();

// جلب الرسائل حسب الفلاتر
$filters = [
    'contact' => $contactId,
    'status' => $_GET['status'] ?? '',
    'type' => $_GET['type'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'search' => $_GET['search'] ?? ''
];

$messages = getFilteredMessages($filters);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الرسائل - WaSys</title>
    
    <!-- CSS Files -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/fontawesome.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/messages.css" rel="stylesheet">
    
    <style>
        .messages-container {
            display: flex;
            height: calc(100vh - 140px);
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .contacts-sidebar {
            width: 350px;
            border-left: 1px solid #e0e0e0;
            background: #f8f9fa;
        }
        
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .contacts-header {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            background: #fff;
        }
        
        .contacts-search {
            position: relative;
            margin-bottom: 10px;
        }
        
        .contacts-search input {
            width: 100%;
            padding: 8px 35px 8px 12px;
            border: 1px solid #ddd;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .contacts-search .search-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }
        
        .contacts-list {
            height: calc(100% - 120px);
            overflow-y: auto;
        }
        
        .contact-item {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .contact-item:hover {
            background: #e9ecef;
        }
        
        .contact-item.active {
            background: #007bff;
            color: #fff;
        }
        
        .contact-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #6c757d;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            float: right;
            margin-left: 12px;
            font-weight: bold;
        }
        
        .contact-info {
            overflow: hidden;
        }
        
        .contact-name {
            font-weight: 600;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .contact-last-message {
            font-size: 13px;
            color: #6c757d;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .contact-meta {
            float: left;
            text-align: center;
            margin-right: 8px;
        }
        
        .contact-time {
            font-size: 11px;
            color: #999;
            margin-bottom: 4px;
        }
        
        .unread-badge {
            background: #dc3545;
            color: #fff;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 11px;
            min-width: 18px;
            text-align: center;
        }
        
        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .chat-contact-info {
            display: flex;
            align-items: center;
        }
        
        .chat-contact-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #6c757d;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 12px;
            font-weight: bold;
        }
        
        .chat-contact-details h6 {
            margin: 0;
            font-weight: 600;
        }
        
        .chat-contact-details small {
            color: #6c757d;
        }
        
        .chat-actions {
            display: flex;
            gap: 8px;
        }
        
        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #f8f9fa;
        }
        
        .message-group {
            margin-bottom: 20px;
        }
        
        .message-date {
            text-align: center;
            margin-bottom: 15px;
        }
        
        .date-label {
            background: #fff;
            padding: 5px 15px;
            border-radius: 15px;
            font-size: 12px;
            color: #6c757d;
            border: 1px solid #e0e0e0;
        }
        
        .message-item {
            display: flex;
            margin-bottom: 10px;
            align-items: flex-end;
        }
        
        .message-item.sent {
            justify-content: flex-end;
        }
        
        .message-content {
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 18px;
            position: relative;
        }
        
        .message-item.received .message-content {
            background: #fff;
            border: 1px solid #e0e0e0;
            margin-right: 10px;
        }
        
        .message-item.sent .message-content {
            background: #007bff;
            color: #fff;
            margin-left: 10px;
        }
        
        .message-text {
            margin-bottom: 5px;
            line-height: 1.4;
        }
        
        .message-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11px;
            opacity: 0.7;
        }
        
        .message-time {
            margin-left: 8px;
        }
        
        .message-status {
            display: flex;
            align-items: center;
        }
        
        .status-icon {
            width: 16px;
            height: 16px;
            margin-right: 4px;
        }
        
        .message-attachment {
            margin-bottom: 8px;
        }
        
        .attachment-item {
            display: flex;
            align-items: center;
            padding: 8px;
            background: rgba(0,0,0,0.05);
            border-radius: 8px;
            margin-bottom: 5px;
        }
        
        .attachment-icon {
            width: 32px;
            height: 32px;
            margin-left: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }
        
        .chat-input-area {
            padding: 15px 20px;
            border-top: 1px solid #e0e0e0;
            background: #fff;
        }
        
        .message-input-container {
            display: flex;
            align-items: flex-end;
            gap: 10px;
        }
        
        .message-input {
            flex: 1;
            min-height: 40px;
            max-height: 120px;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 20px;
            resize: none;
            font-family: inherit;
        }
        
        .input-actions {
            display: flex;
            gap: 5px;
        }
        
        .action-btn {
            width: 40px;
            height: 40px;
            border: none;
            background: #f8f9fa;
            color: #6c757d;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            background: #e9ecef;
            color: #495057;
        }
        
        .send-btn {
            background: #007bff;
            color: #fff;
        }
        
        .send-btn:hover {
            background: #0056b3;
        }
        
        .send-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        
        .typing-indicator {
            padding: 10px 20px;
            color: #6c757d;
            font-style: italic;
            font-size: 14px;
        }
        
        .no-chat-selected {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #6c757d;
            text-align: center;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 8px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .messages-container {
                flex-direction: column;
            }
            
            .contacts-sidebar {
                width: 100%;
                height: 200px;
            }
            
            .contacts-list {
                height: 140px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0">
                <?php include 'includes/sidebar.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10">
                <!-- إحصائيات سريعة -->
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formatNumber($stats['total_messages']); ?></div>
                        <div class="stat-label">إجمالي الرسائل</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formatNumber($stats['today_messages']); ?></div>
                        <div class="stat-label">رسائل اليوم</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formatNumber($stats['unread_messages']); ?></div>
                        <div class="stat-label">غير مقروءة</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formatNumber($stats['active_chats']); ?></div>
                        <div class="stat-label">محادثات نشطة</div>
                    </div>
                </div>

                <!-- واجهة الرسائل -->
                <div class="messages-container">
                    <!-- قائمة جهات الاتصال -->
                    <div class="contacts-sidebar">
                        <div class="contacts-header">
                            <h6 class="mb-2">المحادثات</h6>
                            <div class="contacts-search">
                                <input type="text" id="contactSearch" placeholder="البحث في المحادثات...">
                                <i class="fas fa-search search-icon"></i>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button class="btn btn-sm btn-primary" id="newChatBtn">
                                    <i class="fas fa-plus"></i> محادثة جديدة
                                </button>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-toggle="dropdown">
                                        <i class="fas fa-filter"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="#" data-filter="all">جميع المحادثات</a>
                                        <a class="dropdown-item" href="#" data-filter="unread">غير مقروءة</a>
                                        <a class="dropdown-item" href="#" data-filter="today">اليوم</a>
                                        <a class="dropdown-item" href="#" data-filter="week">هذا الأسبوع</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="contacts-list" id="contactsList">
                            <?php foreach ($contacts as $contact): ?>
                            <div class="contact-item" data-contact-id="<?php echo $contact['id']; ?>">
                                <div class="contact-meta">
                                    <div class="contact-time"><?php echo timeAgo($contact['last_message_time']); ?></div>
                                    <?php if ($contact['unread_count'] > 0): ?>
                                    <div class="unread-badge"><?php echo $contact['unread_count']; ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="contact-avatar">
                                    <?php echo strtoupper(substr($contact['name'], 0, 1)); ?>
                                </div>
                                <div class="contact-info">
                                    <div class="contact-name"><?php echo htmlspecialchars($contact['name']); ?></div>
                                    <div class="contact-last-message">
                                        <?php if ($contact['last_message_type'] === 'text'): ?>
                                            <?php echo htmlspecialchars(truncateText($contact['last_message'], 40)); ?>
                                        <?php elseif ($contact['last_message_type'] === 'image'): ?>
                                            <i class="fas fa-image"></i> صورة
                                        <?php elseif ($contact['last_message_type'] === 'document'): ?>
                                            <i class="fas fa-file"></i> مستند
                                        <?php elseif ($contact['last_message_type'] === 'audio'): ?>
                                            <i class="fas fa-microphone"></i> تسجيل صوتي
                                        <?php else: ?>
                                            رسالة جديدة
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- منطقة الشات -->
                    <div class="chat-area">
                        <div class="chat-header" id="chatHeader" style="display: none;">
                            <div class="chat-contact-info">
                                <div class="chat-contact-avatar" id="chatAvatar">A</div>
                                <div class="chat-contact-details">
                                    <h6 id="chatContactName">اختر محادثة</h6>
                                    <small id="chatContactPhone"></small>
                                </div>
                            </div>
                            <div class="chat-actions">
                                <button class="btn btn-sm btn-outline-primary" id="searchInChatBtn">
                                    <i class="fas fa-search"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-primary" id="chatInfoBtn">
                                    <i class="fas fa-info-circle"></i>
                                </button>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="#" id="exportChatBtn">
                                            <i class="fas fa-download"></i> تصدير المحادثة
                                        </a>
                                        <a class="dropdown-item" href="#" id="clearChatBtn">
                                            <i class="fas fa-trash"></i> مسح المحادثة
                                        </a>
                                        <a class="dropdown-item" href="#" id="blockContactBtn">
                                            <i class="fas fa-ban"></i> حظر جهة الاتصال
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="chat-messages" id="chatMessages">
                            <div class="no-chat-selected">
                                <div>
                                    <i class="fas fa-comments fa-3x mb-3"></i>
                                    <h5>مرحباً بك في WaSys</h5>
                                    <p class="text-muted">اختر محادثة من القائمة لبدء المراسلة</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="typing-indicator" id="typingIndicator" style="display: none;">
                            <i class="fas fa-ellipsis-h"></i> يكتب الآن...
                        </div>
                        
                        <div class="chat-input-area" id="chatInputArea" style="display: none;">
                            <div class="message-input-container">
                                <div class="input-actions">
                                    <button class="action-btn" id="attachFileBtn" title="إرفاق ملف">
                                        <i class="fas fa-paperclip"></i>
                                    </button>
                                    <button class="action-btn" id="emojiBtn" title="رموز تعبيرية">
                                        <i class="fas fa-smile"></i>
                                    </button>
                                </div>
                                <textarea class="message-input" 
                                          id="messageInput" 
                                          placeholder="اكتب رسالتك هنا..."
                                          rows="1"></textarea>
                                <div class="input-actions">
                                    <button class="action-btn" id="voiceBtn" title="تسجيل صوتي">
                                        <i class="fas fa-microphone"></i>
                                    </button>
                                    <button class="action-btn send-btn" id="sendBtn" title="إرسال">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: محادثة جديدة -->
    <div class="modal fade" id="newChatModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">محادثة جديدة</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="newChatForm">
                        <div class="form-group">
                            <label>اختر جهة اتصال:</label>
                            <select class="form-control" id="selectContact" required>
                                <option value="">-- اختر جهة اتصال --</option>
                                <?php 
                                $allContacts = getAllContacts();
                                foreach ($allContacts as $contact): 
                                ?>
                                <option value="<?php echo $contact['id']; ?>">
                                    <?php echo htmlspecialchars($contact['name'] . ' - ' . $contact['phone']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>الرسالة الأولى:</label>
                            <textarea class="form-control" id="firstMessage" rows="3" placeholder="اكتب رسالتك هنا..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                    <button type="button" class="btn btn-primary" id="startChatBtn">بدء المحادثة</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Input file مخفي للمرفقات -->
    <input type="file" id="fileInput" style="display: none;" multiple 
           accept="image/*,application/pdf,.doc,.docx,.txt,.xlsx,.mp3,.wav,.mp4">

    <!-- JavaScript Files -->
    <script src="assets/js/jquery.min.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <script>
    let currentContactId = null;
    let isTyping = false;
    let typingTimeout = null;
    let messagePolling = null;

    $(document).ready(function() {
        // تفعيل الوظائف
        initializeChat();
        
        // تحديد محادثة من URL
        const urlContactId = new URLSearchParams(window.location.search).get('contact');
        if (urlContactId) {
            selectContact(urlContactId);
        }
    });

    function initializeChat() {
        // النقر على جهة اتصال
        $('.contact-item').click(function() {
            const contactId = $(this).data('contact-id');
            selectContact(contactId);
        });
        
        // البحث في جهات الاتصال
        $('#contactSearch').on('input', function() {
            const search = $(this).val().toLowerCase();
            $('.contact-item').each(function() {
                const name = $(this).find('.contact-name').text().toLowerCase();
                const lastMessage = $(this).find('.contact-last-message').text().toLowerCase();
                
                if (name.includes(search) || lastMessage.includes(search)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });
        
        // فلترة المحادثات
        $('.dropdown-item[data-filter]').click(function(e) {
            e.preventDefault();
            const filter = $(this).data('filter');
            filterContacts(filter);
        });
        
        // محادثة جديدة
        $('#newChatBtn').click(function() {
            $('#newChatModal').modal('show');
        });
        
        // بدء محادثة جديدة
        $('#startChatBtn').click(function() {
            startNewChat();
        });
        
        // إرسال رسالة
        $('#sendBtn').click(function() {
            sendMessage();
        });
        
        // إرسال بالـ Enter
        $('#messageInput').keypress(function(e) {
            if (e.which === 13 && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
        
        // تغيير حجم textarea
        $('#messageInput').on('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
            
            // إشعار الكتابة
            if (!isTyping) {
                isTyping = true;
                sendTypingIndicator(true);
            }
            
            clearTimeout(typingTimeout);
            typingTimeout = setTimeout(() => {
                isTyping = false;
                sendTypingIndicator(false);
            }, 1000);
        });
        
        // إرفاق ملف
        $('#attachFileBtn').click(function() {
            $('#fileInput').click();
        });
        
        // تحميل ملف
        $('#fileInput').change(function() {
            const files = this.files;
            if (files.length > 0) {
                uploadFiles(files);
            }
        });
        
        // تسجيل صوتي
        $('#voiceBtn').click(function() {
            toggleVoiceRecording();
        });
        
        // أيقونات تعبيرية
        $('#emojiBtn').click(function() {
            showEmojiPicker();
        });
    }

    function selectContact(contactId) {
        if (currentContactId === contactId) return;
        
        currentContactId = contactId;
        
        // تحديث UI
        $('.contact-item').removeClass('active');
        $(`.contact-item[data-contact-id="${contactId}"]`).addClass('active');
        
        // جلب معلومات جهة الاتصال
        $.get('/api/contacts.php', {
            action: 'get',
            id: contactId
        }, function(response) {
            if (response.success) {
                const contact = response.data;
                updateChatHeader(contact);
                loadMessages(contactId);
                
                // إظهار منطقة الشات
                $('#chatHeader, #chatInputArea').show();
                $('.no-chat-selected').hide();
                
                // تحديث URL
                const newUrl = new URL(window.location);
                newUrl.searchParams.set('contact', contactId);
                window.history.pushState({}, '', newUrl);
            }
        });
    }

    function updateChatHeader(contact) {
        $('#chatContactName').text(contact.name);
        $('#chatContactPhone').text(contact.phone);
        $('#chatAvatar').text(contact.name.charAt(0).toUpperCase());
    }

    function loadMessages(contactId) {
        $.get('/api/messages.php', {
            action: 'get_conversation',
            contact_id: contactId,
            limit: 50
        }, function(response) {
            if (response.success) {
                displayMessages(response.data.messages);
                
                // تحديد الرسائل كمقروءة
                markMessagesAsRead(contactId);
                
                // بدء polling للرسائل الجديدة
                startMessagePolling(contactId);
            }
        });
    }

    function displayMessages(messages) {
        const chatMessages = $('#chatMessages');
        chatMessages.empty();
        
        let currentDate = '';
        let messagesHtml = '';
        
        messages.forEach(message => {
            const messageDate = new Date(message.created_at).toDateString();
            
            // إضافة فاصل التاريخ
            if (messageDate !== currentDate) {
                currentDate = messageDate;
                messagesHtml += `
                    <div class="message-group">
                        <div class="message-date">
                            <span class="date-label">${formatDate(message.created_at)}</span>
                        </div>
                `;
            }
            
            const messageClass = message.direction === 'outgoing' ? 'sent' : 'received';
            const statusIcon = getMessageStatusIcon(message.status);
            
            messagesHtml += `
                <div class="message-item ${messageClass}">
                    <div class="message-content">
                        ${message.attachments ? renderAttachments(message.attachments) : ''}
                        <div class="message-text">${escapeHtml(message.content)}</div>
                        <div class="message-meta">
                            <span class="message-time">${formatTime(message.created_at)}</span>
                            ${message.direction === 'outgoing' ? `<span class="message-status">${statusIcon}</span>` : ''}
                        </div>
                    </div>
                </div>
            `;
        });
        
        chatMessages.html(messagesHtml);
        scrollToBottom();
    }

    function sendMessage() {
        const message = $('#messageInput').val().trim();
        if (!message || !currentContactId) return;
        
        const messageData = {
            action: 'send',
            contact_id: currentContactId,
            content: message,
            type: 'text'
        };
        
        // إضافة الرسالة محلياً أولاً
        appendMessage({
            content: message,
            direction: 'outgoing',
            status: 'sending',
            created_at: new Date().toISOString()
        });
        
        // مسح حقل الإدخال
        $('#messageInput').val('').css('height', 'auto');
        
        // إرسال للخادم
        $.post('/api/messages.php', messageData, function(response) {
            if (response.success) {
                // تحديث حالة الرسالة
                updateMessageStatus(response.data.message_id, 'sent');
            } else {
                // عرض خطأ
                showToast('فشل في إرسال الرسالة: ' + response.message, 'error');
                updateMessageStatus('temp', 'failed');
            }
        }).fail(function() {
            showToast('خطأ في الاتصال', 'error');
            updateMessageStatus('temp', 'failed');
        });
    }

    function appendMessage(message) {
        const chatMessages = $('#chatMessages');
        const messageClass = message.direction === 'outgoing' ? 'sent' : 'received';
        const statusIcon = getMessageStatusIcon(message.status);
        
        const messageHtml = `
            <div class="message-item ${messageClass}" data-temp-id="temp">
                <div class="message-content">
                    <div class="message-text">${escapeHtml(message.content)}</div>
                    <div class="message-meta">
                        <span class="message-time">${formatTime(message.created_at)}</span>
                        ${message.direction === 'outgoing' ? `<span class="message-status">${statusIcon}</span>` : ''}
                    </div>
                </div>
            </div>
        `;
        
        chatMessages.append(messageHtml);
        scrollToBottom();
    }

    function uploadFiles(files) {
        const formData = new FormData();
        
        for (let i = 0; i < files.length; i++) {
            formData.append('files[]', files[i]);
        }
        
        // إظهار مؤشر التحميل
        showToast('جاري رفع الملفات...', 'info');
        
        $.ajax({
            url: '/api/files.php?action=upload',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // إرسال رسائل للملفات المرفوعة
                    response.data.files.forEach(file => {
                        if (file.success) {
                            sendFileMessage(file);
                        }
                    });
                } else {
                    showToast('فشل في رفع الملفات: ' + response.message, 'error');
                }
            },
            error: function() {
                showToast('خطأ في رفع الملفات', 'error');
            }
        });
    }

    function sendFileMessage(file) {
        const messageData = {
            action: 'send',
            contact_id: currentContactId,
            content: file.filename,
            type: file.category,
            attachment_id: file.file_id
        };
        
        $.post('/api/messages.php', messageData, function(response) {
            if (response.success) {
                // إضافة رسالة الملف
                appendFileMessage(file, response.data.message_id);
            }
        });
    }

    function startMessagePolling(contactId) {
        // إيقاف polling السابق
        if (messagePolling) {
            clearInterval(messagePolling);
        }
        
        // بدء polling جديد
        messagePolling = setInterval(() => {
            if (currentContactId === contactId) {
                checkNewMessages(contactId);
            }
        }, 3000);
    }

    function checkNewMessages(contactId) {
        const lastMessageTime = getLastMessageTime();
        
        $.get('/api/messages.php', {
            action: 'get_new',
            contact_id: contactId,
            since: lastMessageTime
        }, function(response) {
            if (response.success && response.data.messages.length > 0) {
                response.data.messages.forEach(message => {
                    if (message.direction === 'incoming') {
                        appendMessage(message);
                        playNotificationSound();
                    }
                });
                
                // تحديد كمقروءة
                markMessagesAsRead(contactId);
            }
        });
    }

    function markMessagesAsRead(contactId) {
        $.post('/api/messages.php', {
            action: 'mark_read',
            contact_id: contactId
        }, function(response) {
            if (response.success) {
                // تحديث عداد غير المقروءة
                $(`.contact-item[data-contact-id="${contactId}"] .unread-badge`).hide();
            }
        });
    }

    function startNewChat() {
        const contactId = $('#selectContact').val();
        const message = $('#firstMessage').val().trim();
        
        if (!contactId) {
            showToast('يرجى اختيار جهة اتصال', 'warning');
            return;
        }
        
        $('#newChatModal').modal('hide');
        
        // اختيار جهة الاتصال
        selectContact(contactId);
        
        // إرسال الرسالة الأولى إذا وجدت
        if (message) {
            $('#messageInput').val(message);
            setTimeout(() => sendMessage(), 500);
        }
    }

    function filterContacts(filter) {
        $('.contact-item').each(function() {
            const $item = $(this);
            let show = true;
            
            switch(filter) {
                case 'unread':
                    show = $item.find('.unread-badge').length > 0;
                    break;
                case 'today':
                    const timeText = $item.find('.contact-time').text();
                    show = timeText.includes('دقيقة') || timeText.includes('ساعة');
                    break;
                case 'week':
                    show = !timeText.includes('شهر') && !timeText.includes('سنة');
                    break;
                default:
                    show = true;
            }
            
            $item.toggle(show);
        });
    }

    function scrollToBottom() {
        const chatMessages = document.getElementById('chatMessages');
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function getMessageStatusIcon(status) {
        const icons = {
            'sending': '<i class="fas fa-clock"></i>',
            'sent': '<i class="fas fa-check"></i>',
            'delivered': '<i class="fas fa-check-double"></i>',
            'read': '<i class="fas fa-check-double text-primary"></i>',
            'failed': '<i class="fas fa-exclamation-triangle text-danger"></i>'
        };
        
        return icons[status] || '';
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        const today = new Date();
        const yesterday = new Date(today);
        yesterday.setDate(yesterday.getDate() - 1);
        
        if (date.toDateString() === today.toDateString()) {
            return 'اليوم';
        } else if (date.toDateString() === yesterday.toDateString()) {
            return 'أمس';
        } else {
            return date.toLocaleDateString('ar-EG');
        }
    }

    function formatTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleTimeString('ar-EG', {
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function getLastMessageTime() {
        const messages = $('#chatMessages .message-item');
        if (messages.length > 0) {
            return $(messages.last()).find('.message-time').attr('data-timestamp') || '';
        }
        return '';
    }

    function playNotificationSound() {
        // تشغيل صوت الإشعار
        const audio = new Audio('/assets/sounds/notification.mp3');
        audio.play().catch(() => {
            // تجاهل أخطاء التشغيل
        });
    }

    function showToast(message, type = 'info') {
        // عرض رسالة toast
        console.log(`${type}: ${message}`);
        // يمكن استبدالها بمكتبة toast
    }

    // تنظيف الموارد عند مغادرة الصفحة
    $(window).on('beforeunload', function() {
        if (messagePolling) {
            clearInterval(messagePolling);
        }
        
        if (isTyping) {
            sendTypingIndicator(false);
        }
    });
    </script>
</body>
</html>

<?php
/**
 * جلب إحصائيات الرسائل
 */
function getMessagesStats() {
    try {
        $db = Database::getInstance();
        $userId = getUserId();
        
        // إجمالي الرسائل
        $totalQuery = "SELECT COUNT(*) as count FROM messages";
        if (!checkPermission('view_all_messages', false)) {
            $totalQuery .= " WHERE sent_by = $userId OR received_by = $userId";
        }
        $total = $db->selectOne($totalQuery)['count'] ?? 0;
        
        // رسائل اليوم
        $todayQuery = "SELECT COUNT(*) as count FROM messages WHERE DATE(created_at) = CURDATE()";
        if (!checkPermission('view_all_messages', false)) {
            $todayQuery .= " AND (sent_by = $userId OR received_by = $userId)";
        }
        $today = $db->selectOne($todayQuery)['count'] ?? 0;
        
        // غير مقروءة
        $unreadQuery = "SELECT COUNT(*) as count FROM messages WHERE is_read = 0 AND direction = 'incoming'";
        if (!checkPermission('view_all_messages', false)) {
            $unreadQuery .= " AND received_by = $userId";
        }
        $unread = $db->selectOne($unreadQuery)['count'] ?? 0;
        
        // محادثات نشطة
        $activeQuery = "SELECT COUNT(DISTINCT contact_id) as count FROM messages WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $active = $db->selectOne($activeQuery)['count'] ?? 0;
        
        return [
            'total_messages' => $total,
            'today_messages' => $today,
            'unread_messages' => $unread,
            'active_chats' => $active
        ];
        
    } catch (Exception $e) {
        logError('Messages stats error: ' . $e->getMessage());
        return [
            'total_messages' => 0,
            'today_messages' => 0,
            'unread_messages' => 0,
            'active_chats' => 0
        ];
    }
}

/**
 * جلب جهات الاتصال للشات
 */
function getContactsForChat() {
    try {
        $db = Database::getInstance();
        
        $query = "
            SELECT 
                c.id,
                c.name,
                c.phone,
                c.avatar,
                COALESCE(MAX(m.created_at), c.created_at) as last_message_time,
                COALESCE(
                    (SELECT content FROM messages m2 
                     WHERE m2.contact_id = c.id 
                     ORDER BY m2.created_at DESC LIMIT 1), 
                    'لا توجد رسائل'
                ) as last_message,
                COALESCE(
                    (SELECT type FROM messages m3 
                     WHERE m3.contact_id = c.id 
                     ORDER BY m3.created_at DESC LIMIT 1), 
                    'text'
                ) as last_message_type,
                COUNT(CASE WHEN m.is_read = 0 AND m.direction = 'incoming' THEN 1 END) as unread_count
            FROM contacts c
            LEFT JOIN messages m ON c.id = m.contact_id
            WHERE c.deleted_at IS NULL
            GROUP BY c.id, c.name, c.phone, c.avatar, c.created_at
            ORDER BY last_message_time DESC
            LIMIT 50
        ";
        
        return $db->select($query) ?: [];
        
    } catch (Exception $e) {
        logError('Get contacts for chat error: ' . $e->getMessage());
        return [];
    }
}

/**
 * جلب جميع جهات الاتصال
 */
function getAllContacts() {
    try {
        $db = Database::getInstance();
        
        return $db->select(
            "SELECT id, name, phone FROM contacts 
             WHERE deleted_at IS NULL 
             ORDER BY name ASC"
        ) ?: [];
        
    } catch (Exception $e) {
        logError('Get all contacts error: ' . $e->getMessage());
        return [];
    }
}

/**
 * جلب الرسائل مع الفلاتر
 */
function getFilteredMessages($filters) {
    try {
        $db = Database::getInstance();
        
        $whereConditions = [];
        $params = [];
        
        if (!empty($filters['contact'])) {
            $whereConditions[] = "contact_id = ?";
            $params[] = $filters['contact'];
        }
        
        if (!empty($filters['status'])) {
            $whereConditions[] = "status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['type'])) {
            $whereConditions[] = "type = ?";
            $params[] = $filters['type'];
        }
        
        if (!empty($filters['date_from'])) {
            $whereConditions[] = "DATE(created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $whereConditions[] = "DATE(created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        
        if (!empty($filters['search'])) {
            $whereConditions[] = "content LIKE ?";
            $params[] = '%' . $filters['search'] . '%';
        }
        
        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
        
        $query = "
            SELECT m.*, c.name as contact_name, c.phone as contact_phone
            FROM messages m
            LEFT JOIN contacts c ON m.contact_id = c.id
            $whereClause
            ORDER BY m.created_at DESC
            LIMIT 100
        ";
        
        return $db->select($query, $params) ?: [];
        
    } catch (Exception $e) {
        logError('Get filtered messages error: ' . $e->getMessage());
        return [];
    }
}
?>