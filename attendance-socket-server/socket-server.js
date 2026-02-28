/**
 * Attendance System Socket.IO Server with HTTPS
 * Handles real-time communication between teachers and students
 * Updated to work with course_schedules instead of attendance_sessions
 * Now includes email notification feature
 * 
 * [UPDATED] Now uses modular HTML email templates for notifications
 */
const express = require('express');
const https = require('https');
const { Server } = require('socket.io');
const cors = require('cors');
const fs = require('fs');
const path = require('path');
const nodemailer = require('nodemailer');

// Configuration
const config = {
    port: process.env.PORT || 3000,
    corsOrigins: process.env.CORS_ORIGINS || '*',
    apiKey: process.env.API_KEY || 'your_secure_random_api_key_here',
    debug: process.env.DEBUG || true,
    roomPrefix: 'schedule-', // Changed from 'session-' to 'schedule-'
    // SSL options
    ssl: {
        key: 'D:/xamp/apache/conf/ssl.key/server.key',
        cert: 'D:/xamp/apache/conf/ssl.crt/server.crt'
    },
    // Email configuration
    mail: {
        host: '192.168.100.36', // IP Address server Ubuntu Anda
        port: 587,             // Port submission
        secure: false,         // Wajib 'false' untuk STARTTLS di port 587
        auth: {
            user: 'admin@chillandbreak.com', // GANTI DENGAN AKUN EMAIL PENGIRIM
            pass: 'admin123'     // GANTI DENGAN PASSWORD AKUN TERSEBUT
        },
        tls: {
            rejectUnauthorized: false
        }
    }
};

/**
 * [DIMODIFIKASI] Mengirim email notifikasi absensi menggunakan template HTML.
 * @param {object} attendanceData - Data absensi dari event.
 * @returns {Promise<boolean>} - True jika berhasil, false jika gagal.
 */
async function kirimNotifikasiEmail(attendanceData) {
    // Validasi data yang dibutuhkan oleh template
    if (!attendanceData || !attendanceData.email || !attendanceData.full_name || !attendanceData.schedule) {
        log('Data absensi tidak lengkap untuk template email (membutuhkan email, full_name, dan schedule).', 'warn');
        return false;
    }

    try {
        // 1. Baca file template HTML
        const templatePath = path.join(__dirname, 'email', 'templates', 'attendance_notification.html');
        let htmlContent = fs.readFileSync(templatePath, 'utf-8');

        // 2. Siapkan data pengganti
        const replacements = {
            student_name: attendanceData.full_name,
            course_name: attendanceData.schedule.course || 'Informasi tidak tersedia',
            schedule_name: attendanceData.schedule.name || 'Informasi tidak tersedia',
            attendance_time: new Date(attendanceData.attendance_time).toLocaleString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                timeZone: 'Asia/Jakarta'
            }) + ' WIB',
            current_year: new Date().getFullYear()
        };

        // 3. Ganti semua placeholder di dalam template
        for (const key in replacements) {
            const regex = new RegExp(`{{${key}}}`, 'g');
            htmlContent = htmlContent.replace(regex, replacements[key]);
        }

        // 4. Konfigurasi transporter dan email
        const transporter = nodemailer.createTransport(config.mail);
        const mailOptions = {
            from: `"Sistem Absensi" <${config.mail.auth.user}>`,
            to: attendanceData.email,
            subject: `✅ Konfirmasi Absensi: ${replacements.course_name}`,
            html: htmlContent // Gunakan konten HTML yang sudah diisi
        };

        // 5. Kirim email
        log(`Mencoba mengirim email notifikasi ke: ${attendanceData.email}`);
        await transporter.sendMail(mailOptions);
        log(`Email notifikasi berhasil dikirim ke: ${attendanceData.email}`);
        return true;

    } catch (error) {
        log(`Gagal mengirim email: ${error}`, 'error');
        return false;
    }
}

// Create Express app
const app = express();

// Configure CORS
app.use(cors({
    origin: ['https://autovoid.cyou', 'https://myproject.local', 'http://localhost'],
    methods: ['GET', 'POST', 'OPTIONS'],
    credentials: true
}));

// Configure middleware for API routes
app.use(express.json());

// SSL configuration
const sslOptions = {
    key: fs.readFileSync(config.ssl.key),
    cert: fs.readFileSync(config.ssl.cert)
};

// Create HTTPS server
const server = https.createServer(sslOptions, app);

// Create Socket.IO server
const io = new Server(server, {
    cors: {
        origin: ['https://autovoid.cyou', 'https://myproject.local', 'http://localhost'],
        methods: ['GET', 'POST'],
        credentials: true,
        allowEIO3: true
    },
    transports: ['websocket', 'polling'],
    pingInterval: 25000,
    pingTimeout: 60000
});

// Connected clients tracking
const connectedClients = new Map();
const scheduleRooms = new Map(); // Changed from sessionRooms

// Middleware for authentication
io.use((socket, next) => {
    next();
});

// Socket.IO connection handler
io.on('connection', (socket) => {
    const clientId = socket.id;

    // Log new connection
    log(`New client connected: ${clientId}`);
    connectedClients.set(clientId, {
        joinedSchedules: new Set(), // Changed from joinedSessions
        role: 'unknown'
    });

    // Join a schedule room (renamed from session room)
    socket.on('join', (room) => {
        if (!room) return;

        log(`Client ${clientId} joining room: ${room}`);

        // Keep track of rooms joined by this client
        const clientData = connectedClients.get(clientId);
        if (clientData) {
            // Extract schedule ID from room name if it has the prefix
            if (room.startsWith(config.roomPrefix)) {
                const scheduleId = room.substring(config.roomPrefix.length);
                clientData.joinedSchedules.add(scheduleId);

                // Keep track of clients in this schedule
                if (!scheduleRooms.has(scheduleId)) {
                    scheduleRooms.set(scheduleId, new Set());
                }
                scheduleRooms.get(scheduleId).add(clientId);
            }
        }

        // Join the room
        socket.join(room);
    });

    // Leave a schedule room (renamed from session room)
    socket.on('leave', (room) => {
        if (!room) return;

        log(`Client ${clientId} leaving room: ${room}`);

        // Update tracking
        const clientData = connectedClients.get(clientId);
        if (clientData && room.startsWith(config.roomPrefix)) {
            const scheduleId = room.substring(config.roomPrefix.length);
            clientData.joinedSchedules.delete(scheduleId);

            if (scheduleRooms.has(scheduleId)) {
                scheduleRooms.get(scheduleId).delete(clientId);
            }
        }

        // Leave the room
        socket.leave(room);
    });

    // Handle attendance recording - now with email notification
    socket.on('attendance-recorded', async (data) => {
        if (!data || !data.schedule_id) { // Changed from session_id
            log(`Invalid attendance data received from ${clientId}`, 'warn');
            return;
        }

        const scheduleId = data.schedule_id; // Changed from sessionId
        log(`Attendance recorded for schedule ${scheduleId}: ${data.full_name || 'Unknown student'}`);

        // Send email notification
        await kirimNotifikasiEmail(data);

        // Broadcast to all clients in the schedule room
        const roomName = `${config.roomPrefix}${scheduleId}`;
        socket.to(roomName).emit('new-attendance', {
            ...data,
            timestamp: new Date().toISOString()
        });
    });

    // Handle schedule ended event (renamed from session ended)
    socket.on('schedule-ended', (data) => {
        if (!data || !data.schedule_id) { // Changed from session_id
            log(`Invalid schedule ended data received from ${clientId}`, 'warn');
            return;
        }

        const scheduleId = data.schedule_id; // Changed from sessionId
        log(`Schedule ended: ${scheduleId}, reason: ${data.reason || 'Unknown'}`);

        // Broadcast to all clients in the schedule room
        const roomName = `${config.roomPrefix}${scheduleId}`;
        io.to(roomName).emit('schedule-ended', {
            ...data,
            timestamp: data.timestamp || new Date().toISOString()
        });
    });

    // Handle schedule status changed (renamed from session status changed)
    socket.on('schedule-status-changed', (data) => {
        if (!data || !data.schedule_id || !data.status) { // Changed from session_id
            log(`Invalid schedule status data received from ${clientId}`, 'warn');
            return;
        }

        const scheduleId = data.schedule_id; // Changed from sessionId
        log(`Schedule ${scheduleId} status changed to: ${data.status}`);

        // Broadcast to all clients in the schedule room
        const roomName = `${config.roomPrefix}${scheduleId}`;
        io.to(roomName).emit('schedule-status-changed', {
            ...data,
            timestamp: data.timestamp || new Date().toISOString()
        });
    });

    // Heartbeat to keep connection alive
    socket.on('heartbeat', (data) => {
        socket.emit('heartbeat-response', {
            timestamp: new Date().toISOString(),
            received: data
        });
    });

    // Handle disconnect
    socket.on('disconnect', () => {
        log(`Client disconnected: ${clientId}`);

        // Clean up tracking
        const clientData = connectedClients.get(clientId);
        if (clientData) {
            // Remove client from all schedule rooms
            clientData.joinedSchedules.forEach(scheduleId => {
                if (scheduleRooms.has(scheduleId)) {
                    scheduleRooms.get(scheduleId).delete(clientId);
                }
            });
        }

        // Remove client from tracking
        connectedClients.delete(clientId);
    });
});

// API endpoint for emitting events
app.post('/api/emit', (req, res) => {
    // Validate API key
    const apiKey = req.headers['x-api-key'];
    if (apiKey !== config.apiKey) {
        log('Invalid API key used for emit endpoint', 'warn');
        return res.status(401).json({
            success: false,
            message: 'Unauthorized: Invalid API key'
        });
    }

    const { event, data } = req.body;

    // Validate request data
    if (!event || !data) {
        return res.status(400).json({
            success: false,
            message: 'Missing required fields: event and data'
        });
    }

    // Handle specific events
    if (event === 'attendance-recorded' || event === 'new-attendance') {
        // Make sure schedule_id is provided (changed from session_id)
        if (!data.schedule_id) {
            return res.status(400).json({
                success: false,
                message: 'Missing schedule_id in attendance data'
            });
        }

        const scheduleId = data.schedule_id; // Changed from sessionId
        const roomName = `${config.roomPrefix}${scheduleId}`;

        log(`API: Emitting ${event} to room ${roomName}`);

        // Add timestamp if not provided
        if (!data.timestamp) {
            data.timestamp = new Date().toISOString();
        }

        // Emit both events for consistency
        if (event === 'attendance-recorded') {
            io.to(roomName).emit('attendance-recorded', data); // emit as requested
            io.to(roomName).emit('new-attendance', data);      // also emit for teacher's attendance list
        } else {
            io.to(roomName).emit('new-attendance', data);
        }

        return res.json({
            success: true,
            message: `${event} emitted to room ${roomName}`
        });
    }
    else if (event === 'schedule-ended' || event === 'schedule-status-changed') { // Renamed from session-* events
        // Make sure schedule_id is provided (changed from session_id)
        if (!data.schedule_id) {
            return res.status(400).json({
                success: false,
                message: 'Missing schedule_id in schedule data'
            });
        }

        const scheduleId = data.schedule_id; // Changed from sessionId
        const roomName = `${config.roomPrefix}${scheduleId}`;

        log(`API: Emitting ${event} to room ${roomName}`);

        // Add timestamp if not provided
        if (!data.timestamp) {
            data.timestamp = new Date().toISOString();
        }

        // Emit to all clients in the schedule room
        io.to(roomName).emit(event, data);

        return res.json({
            success: true,
            message: `${event} emitted to room ${roomName}`
        });
    } else {
        // For other events, broadcast globally
        log(`API: Emitting ${event} globally`);
        io.emit(event, data);

        return res.json({
            success: true,
            message: `${event} emitted globally`
        });
    }
});

// Status route
app.get('/api/status', (req, res) => {
    res.json({
        status: 'ok',
        clients: connectedClients.size,
        schedules: scheduleRooms.size, // Changed from sessions
        uptime: process.uptime(),
        protocol: 'HTTPS'
    });
});

// Start server
server.listen(config.port, () => {
    log(`Socket.IO HTTPS server running on port ${config.port}`);
});

// Logging helper
function log(message, level = 'info') {
    if (!config.debug && level === 'debug') return;

    const timestamp = new Date().toISOString();
    const prefix = `[${timestamp}][${level.toUpperCase()}]`;

    switch (level) {
        case 'warn':
            console.warn(prefix, message);
            break;
        case 'error':
            console.error(prefix, message);
            break;
        default:
            console.log(prefix, message);
    }
}

// Export server for testing
module.exports = { app, server, io };