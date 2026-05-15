<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
    <style>
        .smartchat-navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(11, 15, 25, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-glass);
            padding: 16px 0;
        }
        .smartchat-nav-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .smartchat-logo {
            font-size: 22px;
            font-weight: 800;
            background: linear-gradient(135deg, #ffffff 0%, #a5b4fc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .smartchat-logo-icon {
            background: var(--primary);
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: white;
            box-shadow: 0 0 15px var(--primary-glow);
        }
        .smartchat-nav-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .smartchat-btn-nav {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-glass);
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            color: white;
            transition: all 0.2s ease;
        }
        .smartchat-btn-nav:hover {
            background: white;
            color: var(--bg-base);
            transform: translateY(-2px);
        }
        @media (max-width: 768px) {
            .smartchat-logo { font-size: 18px; }
            .smartchat-btn-nav { padding: 8px 12px; font-size: 12px; }
            .smartchat-nav-inner { gap: 8px; }
        }
    </style>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="smartchat-navbar">
    <div class="smartchat-container smartchat-nav-inner">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="smartchat-logo">
            <span class="smartchat-logo-icon">🤖</span>
            <?php bloginfo('name'); ?>
        </a>

        <div class="smartchat-nav-actions">
            <?php if (is_user_logged_in()): ?>
                <a href="<?php echo esc_url(site_url('/ofisi-yangu/')); ?>" class="smartchat-btn-nav" style="background: var(--primary); border-color: var(--primary);">
                    ⚡ Ofisi Yangu (Dashboard)
                </a>
            <?php else: ?>
                <a href="<?php echo esc_url(wp_login_url(site_url('/ofisi-yangu/'))); ?>" class="smartchat-btn-nav">
                    🔑 Ingia Ndani
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
