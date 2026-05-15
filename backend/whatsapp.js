const { default: makeWASocket, useMultiFileAuthState, downloadMediaMessage } = require('@whiskeysockets/baileys');
const { handleMessage } = require('./gemini');
const http = require('http');
const https = require('https');
require('dotenv').config();

// Store sessions: Map<userId, { sock, qr, status, prompt }>
const sessions = new Map();

function getSession(userId) {
    return sessions.get(userId.toString());
}

function updateSession(userId, data) {
    const id = userId.toString();
    const existing = sessions.get(id) || { status: 'disconnected', qr: '', prompt: 'You are a helpful assistant.', sock: null };
    sessions.set(id, { ...existing, ...data });
}

async function sendLogToWordPress(userId, sender, message, reply) {
    const wpUrl = process.env.WP_URL || 'https://semligo.co';
    const postData = JSON.stringify({
        user_id: userId,
        sender: sender,
        message: message,
        reply: reply
    });

    try {
        const url = new URL(`${wpUrl}/?rest_route=/smartchat/v1/log`);
        const client = url.protocol === 'https:' ? https : http;
        
        const options = {
            hostname: url.hostname,
            port: url.port || (url.protocol === 'https:' ? 443 : 80),
            path: url.pathname + url.search,
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Content-Length': Buffer.byteLength(postData)
            }
        };

        return new Promise((resolve) => {
            const req = client.request(options, (res) => {
                res.on('data', () => {});
                res.on('end', resolve);
            });

            req.on('error', (e) => {
                console.error(`Failed to send log to WP for user ${userId}:`, e.message);
                resolve();
            });

            req.write(postData);
            req.end();
        });
    } catch (err) {
        console.error(`Failed to parse URL or send log:`, err.message);
    }
}

async function initializeUserSession(userId, force = false) {
    const id = userId.toString();
    let session = sessions.get(id);

    if (session && session.sock && !force) {
        return session; // Already running
    }

    if (!session) {
        session = { status: 'starting', qr: '', prompt: 'You are a helpful assistant.', sock: null };
        sessions.set(id, session);
    } else {
        updateSession(id, { status: 'starting', qr: '' });
    }

    // Isolate auth info per user
    const { state, saveCreds } = await useMultiFileAuthState(`./sessions/user_${id}`);
    
    const sock = makeWASocket({
        auth: state,
        printQRInTerminal: false
    });

    updateSession(id, { sock: sock });

    sock.ev.on('connection.update', (update) => {
        const { connection, lastDisconnect, qr } = update;
        
        if (qr) {
            console.log(`New QR code generated for User ${id}.`);
            updateSession(id, { qr: qr, status: 'qr_ready' });
        }
        
        if (connection === 'close') {
            console.log(`Connection closed for User ${id}.`);
            updateSession(id, { status: 'disconnected', sock: null });
        } else if (connection === 'open') {
            console.log(`WhatsApp connection opened for User ${id}!`);
            updateSession(id, { qr: '', status: 'connected' });
        }
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('messages.upsert', async (m) => {
        const msg = m.messages[0];
        if (!msg.message || msg.key.fromMe) return;

        const remoteJid = msg.key.remoteJid;
        const text = msg.message.conversation || msg.message.extendedTextMessage?.text;
        const audio = msg.message.audioMessage;

        if (text || audio) {
            console.log(`Received input from ${remoteJid} (User ${id}): ${text || '[Audio Note]'}`);
            
            const sessionData = sessions.get(id) || {};
            const currentPrompt = sessionData.prompt || 'You are a helpful assistant.';
            const currentCatalog = sessionData.catalog || [];
            
            let audioBuffer = null;
            if (audio) {
                try {
                    audioBuffer = await downloadMediaMessage(msg, 'buffer', {});
                } catch (err) {
                    console.error("Failed to download audio message:", err.message);
                }
            }

            // Send to Gemini
            const reply = await handleMessage(text, currentPrompt, currentCatalog, audioBuffer);
            if (reply) {
                let finalReply = reply;
                let extractedImage = null;
                const imgMatch = reply.match(/\[IMAGE:\s*(https?:\/\/[^\]]+)\]/i);
                if (imgMatch) {
                    extractedImage = imgMatch[1].trim();
                    finalReply = finalReply.replace(imgMatch[0], '').trim();
                }

                if (finalReply.includes('[ORDER_DETECTED]')) {
                    finalReply = finalReply.replace('[ORDER_DETECTED]', '').trim();
                }

                if (extractedImage) {
                    try {
                        console.log(`Dispatching native product photo attachment to ${remoteJid}: ${extractedImage}`);
                        await sock.sendMessage(remoteJid, { image: { url: extractedImage }, caption: finalReply });
                    } catch (mediaErr) {
                        console.error("Failed to send media image, falling back to pure text link:", mediaErr);
                        await sock.sendMessage(remoteJid, { text: finalReply + `\n\nKiungo cha Picha Rasmi: ${extractedImage}` });
                    }
                } else {
                    await sock.sendMessage(remoteJid, { text: finalReply });
                }
                
                // Log to WordPress
                await sendLogToWordPress(id, remoteJid, text, reply);
            }
        }
    });

async function broadcastMessages(userId, phones, message) {
    const session = getSession(userId);
    if (!session || !session.sock) return;

    console.log(`Starting broadcast for User ${userId} to ${phones.length} contacts.`);

    for (const phone of phones) {
        try {
            const jid = phone.includes('@') ? phone : `${phone.replace('+', '')}@s.whatsapp.net`;
            await session.sock.sendMessage(jid, { text: message });
            console.log(`Broadcast sent to ${jid}`);
            // Add a small delay between messages to avoid spam detection (2-4 seconds)
            await new Promise(resolve => setTimeout(resolve, 2000 + Math.random() * 2000));
        } catch (err) {
            console.error(`Failed to send broadcast to ${phone}:`, err.message);
        }
    }
    console.log(`Broadcast completed for User ${userId}`);
}

module.exports = { getSession, updateSession, initializeUserSession, broadcastMessages };
