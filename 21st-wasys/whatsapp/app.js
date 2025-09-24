/**
 * =====================================================
 * WaSys - WhatsApp Node.js Application
 * =====================================================
 * تطبيق Node.js للتواصل مع WhatsApp Web API
 * 
 * @version 1.0.0
 * @author WaSys Development Team
 * @license MIT
 * =====================================================
 */

const { Client, LocalAuth, MessageMedia } = require('whatsapp-web.js');
const express = require('express');
const cors = require('cors');
const fs = require('fs-extra');
const path = require('path');
const qrcode = require('qrcode');
const mysql = require('mysql2/promise');
const multer = require('multer');
const moment = require('moment');

// ===== الإعدادات =====

const config = {
    port: process.env.PORT || 3000,
    sessionPath: './session',
    uploadsPath: '../uploads',
    maxFileSize: 16 * 1024 * 1024, // 16MB
    allowedMimeTypes: [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'audio/mpeg', 'audio/wav', 'audio/ogg',
        'video/mp4', 'video/avi', 'video/mov',
        'application/pdf', 'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ],
    database: {
        host: process.env.DB_HOST || 'localhost',
        user: process.env.DB_USER || 'root',
        password: process.env.DB_PASSWORD || '',
        database: process.env.DB_NAME || 'wasys',
        waitForConnections: true,
        connectionLimit: 10,
        queueLimit: 0
    },
    retryAttempts: 3,
    retryDelay: 2000,
    messageDelay: 2000,
    qrCodeTimeout: 120000, // 2 minutes
    heartbeatInterval: 30000 // 30 seconds
};

// ===== المتغيرات العامة =====

let client = null;
let isClientReady = false;
let qrCodeData = null;
let connectionStatus = 'disconnected';
let dbPool = null;
let lastHeartbeat = Date.now();
let messageQueue = [];
let isProcessingQueue = false;

// ===== تطبيق Express =====

const app = express();

// إعداد Middleware
app.use(cors());
app.use(express.json({ limit: '50mb' }));
app.use(express.urlencoded({ extended: true, limit: '50mb' }));

// إعداد Multer لرفع الملفات
const storage = multer.diskStorage({
    destination: function (req, file, cb) {
        const uploadPath = path.join(__dirname, config.uploadsPath);
        fs.ensureDirSync(uploadPath);
        cb(null, uploadPath);
    },
    filename: function (req, file, cb) {
        const uniqueSuffix = Date.now() + '-' + Math.round(Math.random() * 1E9);
        cb(null, uniqueSuffix + path.extname(file.originalname));
    }
});

const upload = multer({
    storage: storage,
    limits: {
        fileSize: config.maxFileSize
    },
    fileFilter: function (req, file, cb) {
        if (config.allowedMimeTypes.includes(file.mimetype)) {
            cb(null, true);
        } else {
            cb(new Error('File type not allowed'), false);
        }
    }
});

// ===== قاعدة البيانات =====

async function initializeDatabase() {
    try {
        dbPool = mysql.createPool(config.database);
        
        // اختبار الاتصال
        const connection = await dbPool.getConnection();
        await connection.ping();
        connection.release();
        
        console.log('✅ Database connected successfully');
        return true;
    } catch (error) {
        console.error('❌ Database connection failed:', error.message);
        return false;
    }
}

async function logMessage(messageData) {
    if (!dbPool) return false;
    
    try {
        const query = `
            INSERT INTO messages (
                message_id, chat_id, from_number, to_number, 
                message_type, content, media_url, status, 
                timestamp, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        `;
        
        const values = [
            messageData.id,
            messageData.chatId,
            messageData.from,
            messageData.to,
            messageData.type || 'text',
            messageData.content || '',
            messageData.mediaUrl || null,
            messageData.status || 'received',
            new Date(messageData.timestamp * 1000)
        ];
        
        await dbPool.execute(query, values);
        return true;
    } catch (error) {
        console.error('Error logging message:', error);
        return false;
    }
}

async function logActivity(activity, details = null) {
    if (!dbPool) return false;
    
    try {
        const query = `
            INSERT INTO activity_logs (activity_type, details, created_at)
            VALUES (?, ?, NOW())
        `;
        
        await dbPool.execute(query, [activity, JSON.stringify(details)]);
        return true;
    } catch (error) {
        console.error('Error logging activity:', error);
        return false;
    }
}

async function updateContactLastSeen(phoneNumber) {
    if (!dbPool) return false;
    
    try {
        const query = `
            UPDATE contacts 
            SET last_seen = NOW(), updated_at = NOW()
            WHERE phone = ?
        `;
        
        await dbPool.execute(query, [phoneNumber]);
        return true;
    } catch (error) {
        console.error('Error updating contact:', error);
        return false;
    }
}

// ===== إعداد WhatsApp Client =====

function initializeWhatsAppClient() {
    console.log('🚀 Initializing WhatsApp client...');
    
    client = new Client({
        authStrategy: new LocalAuth({
            clientId: 'wasys_session',
            dataPath: config.sessionPath
        }),
        puppeteer: {
            headless: true,
            args: [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-accelerated-2d-canvas',
                '--no-first-run',
                '--no-zygote',
                '--single-process',
                '--disable-gpu'
            ]
        },
        webVersionCache: {
            type: 'remote',
            remotePath: 'https://raw.githubusercontent.com/wppconnect-team/wa-version/main/html/2.2412.54.html',
        }
    });
    
    // تهيئة مستمعي الأحداث
    setupEventListeners();
    
    // بدء الاتصال
    client.initialize();
}

function setupEventListeners() {
    // عند إنشاء QR Code
    client.on('qr', async (qr) => {
        console.log('📱 QR Code generated');
        
        try {
            qrCodeData = await qrcode.toDataURL(qr);
            connectionStatus = 'qr_ready';
            
            await logActivity('qr_generated', { timestamp: Date.now() });
            
            // إزالة QR Code بعد انتهاء المهلة
            setTimeout(() => {
                if (connectionStatus === 'qr_ready') {
                    qrCodeData = null;
                    connectionStatus = 'timeout';
                    console.log('⏰ QR Code timeout');
                }
            }, config.qrCodeTimeout);
            
        } catch (error) {
            console.error('Error generating QR code:', error);
        }
    });
    
    // عند نجاح المصادقة
    client.on('authenticated', () => {
        console.log('✅ WhatsApp authenticated');
        connectionStatus = 'authenticated';
        qrCodeData = null;
        
        logActivity('authenticated', { timestamp: Date.now() });
    });
    
    // عند فشل المصادقة
    client.on('auth_failure', (msg) => {
        console.error('❌ Authentication failed:', msg);
        connectionStatus = 'auth_failed';
        qrCodeData = null;
        
        logActivity('auth_failure', { message: msg, timestamp: Date.now() });
    });
    
    // عند جاهزية العميل
    client.on('ready', async () => {
        console.log('🟢 WhatsApp client is ready!');
        isClientReady = true;
        connectionStatus = 'ready';
        
        // الحصول على معلومات العميل
        const clientInfo = client.info;
        console.log(`📱 Connected as: ${clientInfo.pushname} (${clientInfo.wid._serialized})`);
        
        await logActivity('client_ready', {
            pushname: clientInfo.pushname,
            phone: clientInfo.wid._serialized,
            timestamp: Date.now()
        });
        
        // بدء معالجة طابور الرسائل
        startMessageQueueProcessor();
        
        // بدء مراقبة الحالة
        startHeartbeat();
    });
    
    // عند انقطاع الاتصال
    client.on('disconnected', (reason) => {
        console.log('🔴 WhatsApp disconnected:', reason);
        isClientReady = false;
        connectionStatus = 'disconnected';
        
        logActivity('disconnected', { reason, timestamp: Date.now() });
        
        // إعادة الاتصال بعد فترة
        setTimeout(() => {
            console.log('🔄 Attempting to reconnect...');
            initializeWhatsAppClient();
        }, 5000);
    });
    
    // عند استلام رسالة
    client.on('message', handleIncomingMessage);
    
    // عند تغيير حالة الرسالة
    client.on('message_ack', handleMessageAck);
    
    // عند انضمام/مغادرة مجموعة
    client.on('group_join', handleGroupJoin);
    client.on('group_leave', handleGroupLeave);
    
    // عند تغيير حالة العضو
    client.on('group_update', handleGroupUpdate);
}

// ===== معالجة الرسائل =====

async function handleIncomingMessage(message) {
    try {
        console.log(`📩 Incoming message from ${message.from}: ${message.body}`);
        
        // استخراج معلومات الرسالة
        const messageData = {
            id: message.id._serialized,
            chatId: message.from,
            from: message.author || message.from,
            to: message.to || client.info.wid._serialized,
            type: message.type,
            content: message.body || '',
            timestamp: message.timestamp,
            hasMedia: message.hasMedia,
            isForwarded: message.isForwarded,
            isGroup: message.from.includes('@g.us')
        };
        
        // معالجة الوسائط
        if (message.hasMedia) {
            try {
                const media = await message.downloadMedia();
                if (media) {
                    const fileName = await saveMediaFile(media, messageData.id);
                    messageData.mediaUrl = fileName;
                    messageData.content = media.filename || 'Media file';
                }
            } catch (error) {
                console.error('Error downloading media:', error);
            }
        }
        
        // حفظ الرسالة في قاعدة البيانات
        await logMessage(messageData);
        
        // تحديث آخر ظهور للمتصل
        await updateContactLastSeen(messageData.from);
        
        // معالجة الأوامر التلقائية
        await processAutoCommands(message, messageData);
        
        // إرسال webhook إذا كان مُعرّف
        await sendWebhook('message_received', messageData);
        
    } catch (error) {
        console.error('Error handling incoming message:', error);
    }
}

async function handleMessageAck(message, ack) {
    try {
        const ackTypes = {
            1: 'sent',
            2: 'received',
            3: 'read',
            4: 'played'
        };
        
        const status = ackTypes[ack] || 'unknown';
        
        // تحديث حالة الرسالة في قاعدة البيانات
        if (dbPool) {
            const query = `
                UPDATE messages 
                SET status = ?, updated_at = NOW()
                WHERE message_id = ?
            `;
            
            await dbPool.execute(query, [status, message.id._serialized]);
        }
        
    } catch (error) {
        console.error('Error handling message ACK:', error);
    }
}

async function processAutoCommands(message, messageData) {
    const body = message.body.toLowerCase().trim();
    
    // أوامر المساعدة
    if (body === '/help' || body === 'مساعدة') {
        const helpText = `
مرحباً! أنا بوت WaSys 🤖

الأوامر المتاحة:
• /help - عرض هذه الرسالة
• /status - حالة النظام
• /time - الوقت الحالي
• /info - معلومات الحساب

للمزيد من المساعدة، تواصل مع فريق الدعم.
        `;
        
        await sendMessage(message.from, helpText);
        return;
    }
    
    // حالة النظام
    if (body === '/status') {
        const statusText = `
📊 حالة النظام:
✅ الاتصال: نشط
🕒 وقت التشغيل: ${getUptime()}
📱 الجهاز: متصل
🔋 الحالة: جاهز
        `;
        
        await sendMessage(message.from, statusText);
        return;
    }
    
    // الوقت الحالي
    if (body === '/time') {
        const currentTime = moment().format('YYYY-MM-DD HH:mm:ss');
        await sendMessage(message.from, `🕒 الوقت الحالي: ${currentTime}`);
        return;
    }
    
    // معلومات الحساب
    if (body === '/info') {
        const chat = await message.getChat();
        const contact = await message.getContact();
        
        const infoText = `
👤 معلومات المحادثة:
📱 الرقم: ${contact.number}
👤 الاسم: ${contact.pushname || 'غير محدد'}
💬 نوع المحادثة: ${chat.isGroup ? 'مجموعة' : 'شخصية'}
📊 عدد الرسائل: ${chat.unreadCount}
        `;
        
        await sendMessage(message.from, infoText);
        return;
    }
}

// ===== إرسال الرسائل =====

async function sendMessage(chatId, content, options = {}) {
    if (!isClientReady) {
        console.error('Client is not ready');
        return { success: false, error: 'Client not ready' };
    }
    
    try {
        // إضافة الرسالة لطابور الانتظار
        const messageRequest = {
            chatId,
            content,
            options,
            timestamp: Date.now(),
            retries: 0
        };
        
        messageQueue.push(messageRequest);
        
        return { success: true, message: 'Message queued for sending' };
        
    } catch (error) {
        console.error('Error queuing message:', error);
        return { success: false, error: error.message };
    }
}

async function sendMediaMessage(chatId, mediaPath, caption = '', options = {}) {
    if (!isClientReady) {
        return { success: false, error: 'Client not ready' };
    }
    
    try {
        const media = MessageMedia.fromFilePath(mediaPath);
        media.caption = caption;
        
        const messageRequest = {
            chatId,
            media,
            caption,
            options,
            timestamp: Date.now(),
            retries: 0,
            type: 'media'
        };
        
        messageQueue.push(messageRequest);
        
        return { success: true, message: 'Media message queued for sending' };
        
    } catch (error) {
        console.error('Error queuing media message:', error);
        return { success: false, error: error.message };
    }
}

// ===== معالج طابور الرسائل =====

function startMessageQueueProcessor() {
    setInterval(async () => {
        if (isProcessingQueue || messageQueue.length === 0 || !isClientReady) {
            return;
        }
        
        isProcessingQueue = true;
        
        try {
            const messageRequest = messageQueue.shift();
            
            if (messageRequest.type === 'media') {
                await client.sendMessage(messageRequest.chatId, messageRequest.media, messageRequest.options);
            } else {
                await client.sendMessage(messageRequest.chatId, messageRequest.content, messageRequest.options);
            }
            
            // تسجيل الرسالة المرسلة
            const messageData = {
                id: Date.now().toString(),
                chatId: messageRequest.chatId,
                from: client.info.wid._serialized,
                to: messageRequest.chatId,
                type: messageRequest.type || 'text',
                content: messageRequest.content || messageRequest.caption || '',
                status: 'sent',
                timestamp: Date.now() / 1000
            };
            
            await logMessage(messageData);
            
            console.log(`✅ Message sent to ${messageRequest.chatId}`);
            
        } catch (error) {
            console.error('Error processing message queue:', error);
            
            // إعادة المحاولة
            const messageRequest = messageQueue[0];
            if (messageRequest && messageRequest.retries < config.retryAttempts) {
                messageRequest.retries++;
                messageQueue.push(messageRequest);
                console.log(`🔄 Retrying message (attempt ${messageRequest.retries})`);
            }
        }
        
        isProcessingQueue = false;
        
        // تأخير بين الرسائل
        await new Promise(resolve => setTimeout(resolve, config.messageDelay));
        
    }, 1000);
}

// ===== API Routes =====

// الحالة العامة
app.get('/status', (req, res) => {
    res.json({
        status: connectionStatus,
        ready: isClientReady,
        qrCode: qrCodeData,
        uptime: getUptime(),
        queueLength: messageQueue.length,
        lastHeartbeat: lastHeartbeat,
        timestamp: Date.now()
    });
});

// إرسال رسالة نصية
app.post('/send-message', async (req, res) => {
    try {
        const { chatId, message, options } = req.body;
        
        if (!chatId || !message) {
            return res.status(400).json({
                success: false,
                error: 'ChatId and message are required'
            });
        }
        
        const result = await sendMessage(chatId, message, options);
        res.json(result);
        
    } catch (error) {
        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// إرسال رسالة وسائط
app.post('/send-media', upload.single('media'), async (req, res) => {
    try {
        const { chatId, caption } = req.body;
        const file = req.file;
        
        if (!chatId || !file) {
            return res.status(400).json({
                success: false,
                error: 'ChatId and media file are required'
            });
        }
        
        const result = await sendMediaMessage(chatId, file.path, caption);
        res.json(result);
        
    } catch (error) {
        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// الحصول على معلومات المحادثة
app.get('/chat/:chatId', async (req, res) => {
    try {
        if (!isClientReady) {
            return res.status(503).json({
                success: false,
                error: 'Client not ready'
            });
        }
        
        const chat = await client.getChatById(req.params.chatId);
        const contact = await chat.getContact();
        
        res.json({
            success: true,
            data: {
                id: chat.id._serialized,
                name: chat.name,
                isGroup: chat.isGroup,
                unreadCount: chat.unreadCount,
                lastMessage: chat.lastMessage,
                contact: {
                    name: contact.pushname,
                    number: contact.number,
                    profilePicUrl: await contact.getProfilePicUrl()
                }
            }
        });
        
    } catch (error) {
        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// الحصول على قائمة المحادثات
app.get('/chats', async (req, res) => {
    try {
        if (!isClientReady) {
            return res.status(503).json({
                success: false,
                error: 'Client not ready'
            });
        }
        
        const chats = await client.getChats();
        const chatList = await Promise.all(chats.map(async (chat) => {
            const contact = await chat.getContact();
            
            return {
                id: chat.id._serialized,
                name: chat.name || contact.pushname,
                isGroup: chat.isGroup,
                unreadCount: chat.unreadCount,
                timestamp: chat.timestamp,
                lastMessage: chat.lastMessage ? {
                    body: chat.lastMessage.body,
                    timestamp: chat.lastMessage.timestamp,
                    fromMe: chat.lastMessage.fromMe
                } : null
            };
        }));
        
        res.json({
            success: true,
            data: chatList
        });
        
    } catch (error) {
        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// إعادة تشغيل العميل
app.post('/restart', async (req, res) => {
    try {
        console.log('🔄 Restarting WhatsApp client...');
        
        if (client) {
            await client.destroy();
        }
        
        isClientReady = false;
        connectionStatus = 'restarting';
        qrCodeData = null;
        
        setTimeout(() => {
            initializeWhatsAppClient();
        }, 2000);
        
        res.json({
            success: true,
            message: 'Client restart initiated'
        });
        
    } catch (error) {
        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// تسجيل الخروج
app.post('/logout', async (req, res) => {
    try {
        if (client) {
            await client.logout();
        }
        
        res.json({
            success: true,
            message: 'Logged out successfully'
        });
        
    } catch (error) {
        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// ===== المساعدات =====

async function saveMediaFile(media, messageId) {
    try {
        const buffer = Buffer.from(media.data, 'base64');
        const extension = media.mimetype.split('/')[1];
        const fileName = `${messageId}.${extension}`;
        const filePath = path.join(__dirname, config.uploadsPath, fileName);
        
        await fs.writeFile(filePath, buffer);
        return fileName;
        
    } catch (error) {
        console.error('Error saving media file:', error);
        return null;
    }
}

async function sendWebhook(event, data) {
    // TODO: إضافة إرسال webhook للتطبيق الرئيسي
    console.log(`📡 Webhook: ${event}`, data);
}

function getUptime() {
    const uptime = process.uptime();
    const hours = Math.floor(uptime / 3600);
    const minutes = Math.floor((uptime % 3600) / 60);
    const seconds = Math.floor(uptime % 60);
    
    return `${hours}h ${minutes}m ${seconds}s`;
}

function startHeartbeat() {
    setInterval(() => {
        lastHeartbeat = Date.now();
        
        if (isClientReady) {
            // إرسال ping للتحقق من الاتصال
            client.getState().then(state => {
                if (state !== 'CONNECTED') {
                    console.log('⚠️ WhatsApp connection unstable:', state);
                }
            }).catch(error => {
                console.error('❌ Heartbeat failed:', error);
            });
        }
    }, config.heartbeatInterval);
}

async function handleGroupJoin(notification) {
    console.log('👥 Group join:', notification);
    await logActivity('group_join', notification);
}

async function handleGroupLeave(notification) {
    console.log('👥 Group leave:', notification);
    await logActivity('group_leave', notification);
}

async function handleGroupUpdate(notification) {
    console.log('👥 Group update:', notification);
    await logActivity('group_update', notification);
}

// ===== بدء التطبيق =====

async function startApplication() {
    console.log('🚀 Starting WaSys WhatsApp Service...');
    
    // تهيئة قاعدة البيانات
    const dbConnected = await initializeDatabase();
    if (!dbConnected) {
        console.error('❌ Failed to connect to database. Exiting...');
        process.exit(1);
    }
    
    // تهيئة المجلدات
    await fs.ensureDir(config.sessionPath);
    await fs.ensureDir(path.join(__dirname, config.uploadsPath));
    
    // بدء خادم Express
    app.listen(config.port, () => {
        console.log(`🌐 API server listening on port ${config.port}`);
    });
    
    // تهيئة عميل WhatsApp
    initializeWhatsAppClient();
    
    console.log('✅ WaSys WhatsApp Service started successfully');
}

// معالجة إشارات النظام
process.on('SIGINT', async () => {
    console.log('🛑 Shutting down gracefully...');
    
    if (client) {
        await client.destroy();
    }
    
    if (dbPool) {
        await dbPool.end();
    }
    
    process.exit(0);
});

process.on('unhandledRejection', (reason, promise) => {
    console.error('Unhandled Rejection at:', promise, 'reason:', reason);
});

process.on('uncaughtException', (error) => {
    console.error('Uncaught Exception:', error);
    process.exit(1);
});

// بدء التطبيق
startApplication().catch(error => {
    console.error('❌ Failed to start application:', error);
    process.exit(1);
});