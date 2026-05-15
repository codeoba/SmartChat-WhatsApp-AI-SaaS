const { GoogleGenerativeAI } = require("@google/generative-ai");
require('dotenv').config();

const genAI = new GoogleGenerativeAI(process.env.GEMINI_API_KEY);

async function handleMessage(userMessage, categorizedPrompts, currentCatalog = [], audioBuffer = null) {
    try {
        if (!process.env.GEMINI_API_KEY) {
            return "Samahani, mfumo wa AI haujawa na API Key. Tafadhali muulize mmiliki aweke GEMINI_API_KEY kwenye mfumo wake.";
        }

        // Fallback for legacy single-string prompts
        if (typeof categorizedPrompts === 'string') {
            categorizedPrompts = { general: { prompt: categorizedPrompts, contact: '' } };
        }

        // STEP 1: Categorize the message
        const categorizerModel = genAI.getGenerativeModel({ 
            model: "gemini-1.5-flash",
            systemInstruction: "You are a smart message router. Read the user's message and classify it into exactly ONE of the following categories: 'sales' (buying, pricing, products), 'support' (how to use, shipping, technical issues), 'complaint' (angry, broken product, refund), or 'general' (greetings, other). Reply with ONLY the category word in lowercase."
        });
        
        const contentParts = [];
        if (userMessage) contentParts.push(userMessage);
        if (audioBuffer) {
            contentParts.push({
                inlineData: {
                    data: audioBuffer.toString("base64"),
                    mimeType: "audio/ogg" // Baileys audio is usually ogg/opus
                }
            });
        }

        const catResult = await categorizerModel.generateContent(contentParts);
        const categoryRaw = catResult.response.text().trim().toLowerCase();
        
        let selectedCategory = 'general';
        if (categoryRaw.includes('sales')) selectedCategory = 'sales';
        else if (categoryRaw.includes('support')) selectedCategory = 'support';
        else if (categoryRaw.includes('complaint')) selectedCategory = 'complaint';

        const categoryData = categorizedPrompts[selectedCategory] || categorizedPrompts['general'] || { prompt: "You are a helpful assistant.", contact: "" };
        
        let systemInstruction = categoryData.prompt;
        if (categoryData.contact) {
            systemInstruction += `\n\nIMPORTANT INSTRUCTION: If you cannot help the user, or if they need to speak to a human for this department, tell them to call or WhatsApp this number: ${categoryData.contact}`;
        }

        if (currentCatalog && currentCatalog.length > 0) {
            systemInstruction += `\n\nOFFICIAL BUSINESS PRODUCT CATALOG & PRICING:\n`;
            currentCatalog.forEach(p => {
                systemInstruction += `- Product Name: ${p.product_name}, Price: ${p.price}\n  Description/Features: ${p.description}\n`;
                if (p.custom_fields) systemInstruction += `  Extras/Offers: ${p.custom_fields}\n`;
                if (p.image_url) systemInstruction += `  Official Image URL: ${p.image_url}\n`;
            });
            systemInstruction += `\nCRITICAL E-COMMERCE RULE: If the customer asks for available products, list them attractively with prices. If the customer expresses interest in viewing, buying, or seeing a picture of a specific product that has an Official Image URL, you MUST append its image trigger on a standalone line at the very end of your response exactly like this: [IMAGE: url] so the WhatsApp system automatically attaches the official binary photo to the message.

INVOICE & ORDER RULE: If the customer clearly says they want to BUY or ORDER a product, you must generate a professional textual invoice including:
1. "ORDER ID: #SC${Math.floor(Date.now()/1000)}"
2. List of Items and Prices.
3. Total Amount.
4. "Tafadhali fanya malipo kwa namba hii [WEKA NAMBA YAKO HAPA] ili tuweze kukutumia mzigo wako."
Then, append this trigger on a standalone line at the end: [ORDER_DETECTED]`;
        }

        // STEP 2: Generate the actual reply
        const model = genAI.getGenerativeModel({ 
            model: "gemini-1.5-flash",
            systemInstruction: systemInstruction
        });

        const result = await model.generateContent(contentParts);
        return result.response.text();
    } catch (error) {
        console.error("Gemini API Limit reached or Error occurred. Triggering Autonomous Offline Hybrid Engine...", error.message);
        
        // HYBRID OFFLINE ENGINE FALLBACK
        const msg = userMessage.toLowerCase();
        let selectedCategory = 'general';
        
        if (msg.includes('bei') || msg.includes('nunua') || msg.includes('shilingi') || msg.includes('pesa') || msg.includes('price') || msg.includes('cost') || msg.includes('bidhaa') || msg.includes('katalogi') || msg.includes('picha')) {
            selectedCategory = 'sales';
        } else if (msg.includes('shida') || msg.includes('msaada') || msg.includes('kiufundi') || msg.includes('support') || msg.includes('help') || msg.includes('fika') || msg.includes('mzigo')) {
            selectedCategory = 'support';
        } else if (msg.includes('mbovu') || msg.includes('hasira') || msg.includes('rudisha') || msg.includes('refund') || msg.includes('lalamiko') || msg.includes('kero')) {
            selectedCategory = 'complaint';
        }

        const categoryData = categorizedPrompts[selectedCategory] || categorizedPrompts['general'] || { prompt: "", contact: "" };
        
        let replyText = "";
        if (selectedCategory === 'sales') {
            replyText = "Habari! Karibu sana kwenye idara yetu ya mauzo. Tunashukuru kwa kuonyesha nia ya bidhaa zetu.";
        } else if (selectedCategory === 'support') {
            replyText = "Habari! Karibu kwenye kitengo cha msaada wa kiufundi na ufuatiliaji wa mizigo. Ujumbe wako umepokelewa na timu yetu inaufanyia kazi sasa hivi kuhakikisha unapata huduma stahiki.";
        } else if (selectedCategory === 'complaint') {
            replyText = "Pole sana kwa changamoto au usumbufu uliojitokeza, mteja wetu wa thamani. Sisi kama usimamizi tunalichukulia suala hili kwa uzito mkubwa sana na tunakuhakikishia ofisi yetu inaaminika asilimia mia moja. Pesa na haki yako viko salama kabisa mikononi mwetu.";
        } else {
            replyText = "Habari! Karibu sana kwenye ofisi yetu. Tunashukuru kwa kututafuta. Ujumbe wako umepokelewa.";
        }

        // If the offline engine selected sales and there's a catalog, build a rich list
        if (selectedCategory === 'sales' && currentCatalog && currentCatalog.length > 0) {
            replyText += "\n\n📦 *ORODHA YA BIDHAA ZETU NA BEI ZAKE RASMI:*\n";
            let matchedImage = null;
            
            currentCatalog.forEach(p => {
                replyText += `\n🔸 *${p.product_name}*\n💵 Bei: ${p.price}\n📝 ${p.description}\n`;
                if (p.custom_fields) replyText += `✨ Ofa: ${p.custom_fields}\n`;
                
                // If the user's message matches the product name closely, automatically attach its image trigger!
                if (p.image_url && msg.includes(p.product_name.toLowerCase().split(' ')[0])) {
                    matchedImage = p.image_url;
                }
            });

            // If no specific image was matched by word, let's append the image of the first product to wow them!
            if (!matchedImage && currentCatalog[0].image_url) {
                matchedImage = currentCatalog[0].image_url;
            }

            if (matchedImage) {
                replyText += `\n[IMAGE: ${matchedImage}]`;
            }
        }

        if (categoryData.contact) {
            replyText += `\n\n📞 Ili kuzungumza na kiongozi au kupata msaada wa haraka, tafadhali piga simu namba hii: ${categoryData.contact}`;
        }

        return replyText;
    }
}

module.exports = { handleMessage };
