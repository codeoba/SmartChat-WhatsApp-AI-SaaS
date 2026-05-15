<?php
get_header();

// Fetch values from Customizer API with default fallbacks
$hero_title = get_theme_mod('smartchat_hero_title', 'Fanya WhatsApp Yako Iwe Agency ya AI Masaa 24');
$hero_subtitle = get_theme_mod('smartchat_hero_subtitle', 'Jibu wateja papo hapo, weka madawati tofauti ya Mauzo na Msaada, na uongeze mauzo yako kiotomatiki kupitia nguvu ya AI inayoongozwa na biashara yako.');
$cta_text = get_theme_mod('smartchat_cta_text', '🚀 Anza Kutumia Sasa Hivi');
?>

<style>
    /* Hero Banner Styling */
    .smartchat-hero {
        padding: 100px 0 60px 0;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .smartchat-hero-bg {
        position: absolute;
        top: -200px;
        left: 50%;
        transform: translateX(-50%);
        width: 1000px;
        height: 500px;
        background: radial-gradient(circle, rgba(79, 70, 229, 0.15) 0%, rgba(15, 23, 42, 0) 70%);
        z-index: -1;
    }
    .smartchat-badge-hero {
        background: rgba(79, 70, 229, 0.1);
        border: 1px solid rgba(79, 70, 229, 0.3);
        color: #a5b4fc;
        padding: 6px 18px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        display: inline-block;
        margin-bottom: 24px;
        animation: glowPulse 3s infinite;
    }
    .smartchat-hero h1 {
        font-size: 64px;
        font-weight: 800;
        line-height: 1.1;
        max-width: 900px;
        margin: 0 auto 24px auto;
        background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 50%, #94a3b8 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .smartchat-hero p {
        font-size: 20px;
        color: var(--text-muted);
        max-width: 700px;
        margin: 0 auto 40px auto;
        line-height: 1.6;
    }
    .smartchat-cta-group {
        display: flex;
        justify-content: center;
        gap: 16px;
    }
    .smartchat-btn-main {
        background: linear-gradient(135deg, var(--primary) 0%, #4338ca 100%);
        color: white;
        padding: 18px 36px;
        border-radius: 14px;
        font-size: 18px;
        font-weight: 700;
        box-shadow: 0 10px 25px -5px var(--primary-glow);
        transition: all 0.3s ease;
    }
    .smartchat-btn-main:hover {
        transform: translateY(-2px) scale(1.02);
        box-shadow: 0 15px 30px -5px rgba(79, 70, 229, 0.6);
    }
    
    @media (max-width: 768px) {
        .smartchat-hero { padding: 60px 0 30px 0; }
        .smartchat-hero h1 { font-size: 32px; margin-bottom: 16px; }
        .smartchat-hero p { font-size: 15px; margin-bottom: 24px; padding: 0 10px; }
        .smartchat-section-header h2 { font-size: 26px; }
        .smartchat-section-header p { font-size: 15px; }
        .smartchat-bento-section { padding: 40px 0; }
        .smartchat-bento-card { padding: 20px; border-radius: 18px; }
        .smartchat-bento-card h3 { font-size: 18px; }
    }

    /* Bento Grid Showcase */
    .smartchat-bento-section {
        padding: 80px 0;
    }
    .smartchat-section-header {
        text-align: center;
        margin-bottom: 60px;
    }
    .smartchat-section-header h2 {
        font-size: 36px;
        font-weight: 800;
        margin: 0 0 12px 0;
        color: white;
    }
    .smartchat-section-header p {
        color: var(--text-muted);
        font-size: 18px;
        margin: 0;
    }
    
    .smartchat-bento-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }
    
    .smartchat-bento-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-glass);
        border-radius: 24px;
        padding: 32px;
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    .smartchat-bento-card:hover {
        border-color: rgba(79, 70, 229, 0.4);
        transform: translateY(-4px);
    }
    
    /* Bento Variations */
    .bento-large {
        grid-column: span 2;
    }
    @media (max-width: 900px) {
        .smartchat-bento-grid { grid-template-columns: 1fr; }
        .bento-large { grid-column: span 1; }
    }
    
    .bento-icon {
        font-size: 32px;
        margin-bottom: 20px;
        display: inline-block;
        background: rgba(255, 255, 255, 0.05);
        width: 64px;
        height: 64px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--border-glass);
    }
    .smartchat-bento-card h3 {
        font-size: 22px;
        font-weight: 700;
        color: white;
        margin: 0 0 12px 0;
    }
    .smartchat-bento-card p {
        color: var(--text-muted);
        font-size: 15px;
        line-height: 1.6;
        margin: 0;
    }

    /* Live Badge component */
    .live-indicator-wrapper {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 20px;
        background: rgba(16, 185, 129, 0.1);
        padding: 8px 16px;
        border-radius: 50px;
        width: fit-content;
        border: 1px solid rgba(16, 185, 129, 0.2);
    }
    .live-dot {
        width: 8px;
        height: 8px;
        background: #10b981;
        border-radius: 50%;
        box-shadow: 0 0 8px #10b981;
        animation: glowPulse 1.5s infinite;
    }
    .live-text {
        color: #10b981;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Embedded Pricing Block */
    .smartchat-pricing-section {
        padding: 80px 0 120px 0;
        position: relative;
    }
</style>

<!-- Hero Section -->
<section class="smartchat-hero">
    <div class="smartchat-hero-bg"></div>
    <div class="smartchat-container">
        <div class="smartchat-badge-hero">🚀 Toleo la Kipekee la v5 Lipo Hewani</div>
        
        <h1><?php echo esc_html($hero_title); ?></h1>
        <p><?php echo esc_html($hero_subtitle); ?></p>
        
        <div class="smartchat-cta-group">
            <a href="#bei" class="smartchat-btn-main">
                <?php echo esc_html($cta_text); ?>
            </a>
        </div>
    </div>
</section>

<!-- Bento Grid Layout Section -->
<section class="smartchat-bento-section">
    <div class="smartchat-container">
        <div class="smartchat-section-header">
            <h2>Nguvu ya Agency Kwenye Simu Yako</h2>
            <p>Mfumo unachambua na kuelekeza maswali kiakili kwa idara husika.</p>
        </div>

        <div class="smartchat-bento-grid">
            <!-- Bento 1: Large Routing Card -->
            <div class="smartchat-bento-card bento-large">
                <div class="bento-icon">🧠</div>
                <h3>Smart Intent Routing (AI ya Madawati 4)</h3>
                <p>Mfumo una uwezo wa kutambua nia ya mteja (Intent) na kuelekeza ujumbe wake moja kwa moja kwenye sheria maalum za idara ya Mauzo, Msaada wa Kiufundi, au Malalamiko bila kuhitaji menyu ya namba inayochosha.</p>
                <div class="live-indicator-wrapper">
                    <span class="live-dot"></span>
                    <span class="live-text">Inachanganua Papo Hapo</span>
                </div>
            </div>

            <!-- Bento 2: Handover -->
            <div class="smartchat-bento-card">
                <div class="bento-icon">🤝</div>
                <h3>Human Handover</h3>
                <p>Kama mteja ana hasira sana au anauliza swali gumu lililo nje ya uwezo wa bot, mfumo unatoa namba ya simu ya mfanyakazi husika uliyoiweka kwenye Dashboard ili apigiwe simu.</p>
            </div>

            <!-- Bento 3: 24/7 Availability -->
            <div class="smartchat-bento-card">
                <div class="bento-icon">⚡</div>
                <h3>Masaa 24 Bila Kulala</h3>
                <p>Biashara yako inabaki wazi usiku na mchana. Jibu maswali ya wateja na upokee oda wakati umelala kupitia muunganiko imara wa kiwango cha juu.</p>
            </div>

            <!-- Bento 4: Secure Data Logs -->
            <div class="smartchat-bento-card bento-large">
                <div class="bento-icon">📊</div>
                <h3>Historia ya Meseji (Live Logs)</h3>
                <p>Kila mazungumzo yanayofanywa na bot yanahifadhiwa kwenye kanzidata yako salama. Unaweza kuingia ofisini kwako na kupitia kila swali na jibu lililotolewa ili kuboresha huduma zako.</p>
            </div>
        </div>
    </div>
</section>

<!-- Pricing Integration Block -->
<section class="smartchat-pricing-section" id="bei">
    <div class="smartchat-container">
        <div class="smartchat-section-header">
            <h2>Anza Kutengeneza Faida Leo</h2>
            <p>Wekeza kwenye akili bandia kuokoa muda na kuongeza wateja.</p>
        </div>

        <!-- Render Plugin Pricing Shortcode Native Injection -->
        <div class="smartchat-shortcode-render">
            <?php 
            if (shortcode_exists('smartchat_pricing')) {
                echo do_shortcode('[smartchat_pricing]'); 
            } else {
                echo '<div style="text-align:center; padding: 40px; background: rgba(255,255,255,0.05); border-radius: 20px; border: 1px solid var(--border-glass);">⚠️ Tafadhali washa plugin ya SmartChat WhatsApp AI ili kuona mfumo wa malipo hapa.</div>';
            }
            ?>
        </div>
    </div>
</section>

<?php
get_footer();
