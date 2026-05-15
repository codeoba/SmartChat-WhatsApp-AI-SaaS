const express = require('express');
const cors = require('cors');
const { getSession, initializeUserSession, updateSession } = require('./whatsapp');
require('dotenv').config();

const app = express();
app.use(cors());
app.use(express.json());

// Endpoint to get the current QR code and update prompt
app.post('/api/status', async (req, res) => {
    const userId = req.body.user_id;
    let prompt = req.body.prompt;
    let catalog = req.body.catalog || [];
    if (!prompt) {
        prompt = { general: { prompt: 'You are a helpful assistant.', contact: '' } };
    }
    
    if (!userId) return res.status(400).json({ error: "user_id required" });

    let session = getSession(userId);
    if (!session) {
        // Automatically initialize session with the correct prompt
        updateSession(userId, { prompt: prompt, catalog: catalog });
        session = await initializeUserSession(userId);
    } else {
        // Always sync prompt on status check
        updateSession(userId, { prompt: prompt, catalog: catalog });
    }
    
    res.json({ status: session.status, qr: session.qr });
});

// Prompt Management
app.post('/api/prompt', (req, res) => {
    const userId = req.body.user_id;
    const prompt = req.body.prompt;
    const catalog = req.body.catalog || [];
    if (!userId || !prompt) return res.status(400).json({ error: "user_id and prompt required." });

    let session = getSession(userId);
    if (!session) {
        // If no session exists yet, initialize it
        updateSession(userId, { prompt, catalog });
        initializeUserSession(userId);
    } else {
        updateSession(userId, { prompt, catalog });
    }
    
    console.log(`Prompt & Catalog updated for User ${userId}`);
    res.json({ success: true });
});

app.post('/api/reconnect', async (req, res) => {
    const userId = req.body.user_id;
    if (!userId) return res.status(400).json({ error: "user_id required" });
    await initializeUserSession(userId, true);
    res.json({ success: true });
});

app.post('/api/broadcast', async (req, res) => {
    const { user_id, message, phones } = req.body;
    if (!user_id || !message || !phones) return res.status(400).json({ error: "Missing parameters" });

    const session = getSession(user_id);
    if (!session || session.status !== 'connected') {
        return res.status(400).json({ error: "WhatsApp not connected for this user" });
    }

    // Trigger broadcast in background to avoid timeout
    const { broadcastMessages } = require('./whatsapp');
    broadcastMessages(user_id, phones, message);
    
    res.json({ success: true });
});

// Start Server
const PORT = process.env.PORT || 5000;
app.listen(PORT, () => {
    console.log(`SmartChat Multi-Tenant Server running on port ${PORT}`);
});
