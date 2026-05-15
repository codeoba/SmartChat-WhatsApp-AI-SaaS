<?php
/**
 * Plugin Name: SmartChat WhatsApp AI SaaS
 * Description: Multi-tenant WhatsApp AI Bot na WooCommerce. Kuunganisha WhatsApp yako na Gemini AI kwa ajili ya kujibu wateja masaa 24.
 * Version: 2.0.0
 * Author: Antigravity AI
 */

if (!defined('ABSPATH')) exit;

// 1. Create DB Table on Activation
register_activation_hook(__FILE__, 'smartchat_activate_plugin');
function smartchat_activate_plugin() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'smartchat_logs';
    $table_products = $wpdb->prefix . 'smartchat_products';
    $table_contacts = $wpdb->prefix . 'smartchat_contacts';
    $table_orders = $wpdb->prefix . 'smartchat_orders';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        user_id mediumint(9) NOT NULL,
        sender varchar(50) NOT NULL,
        message text NOT NULL,
        reply text NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $sql_products = "CREATE TABLE $table_products (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        user_id mediumint(9) NOT NULL,
        product_name varchar(255) NOT NULL,
        price varchar(50) NOT NULL,
        description text NOT NULL,
        image_url varchar(500) NOT NULL,
        custom_fields text NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $sql_contacts = "CREATE TABLE $table_contacts (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        user_id mediumint(9) NOT NULL,
        phone varchar(50) NOT NULL,
        name varchar(100) DEFAULT '' NOT NULL,
        status varchar(50) DEFAULT 'lead' NOT NULL,
        interaction_count mediumint(9) DEFAULT 0 NOT NULL,
        last_seen datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY user_phone (user_id, phone)
    ) $charset_collate;";

    $sql_orders = "CREATE TABLE $table_orders (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        user_id mediumint(9) NOT NULL,
        customer_phone varchar(50) NOT NULL,
        items text NOT NULL,
        total_amount varchar(50) NOT NULL,
        status varchar(50) DEFAULT 'pending' NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
    dbDelta($sql_products);
    dbDelta($sql_contacts);
    dbDelta($sql_orders);
}

// 2. Admin Settings Page (Global Node URL)
add_action('admin_menu', 'smartchat_add_admin_menu');
function smartchat_add_admin_menu() {
    add_menu_page('SmartChat AI', 'SmartChat AI', 'manage_options', 'smartchat-ai', 'smartchat_admin_page', 'dashicons-format-chat', 30);
}

add_action('admin_init', 'smartchat_register_settings');
function smartchat_register_settings() {
    register_setting('smartchat_settings_group', 'smartchat_node_url');
}

function smartchat_admin_page() {
    if (isset($_POST['smartchat_node_url'])) {
        update_option('smartchat_node_url', sanitize_text_field($_POST['smartchat_node_url']));
        echo '<div class="notice notice-success"><p>Settings Saved.</p></div>';
    }
    $node_url = get_option('smartchat_node_url', 'http://127.0.0.1:5000');
    ?>
    <div class="wrap">
        <h1>SmartChat SaaS Global Settings</h1>
        <form method="post" action="">
            <?php settings_fields('smartchat_settings_group'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">Node.js Server URL</th>
                    <td><input type="text" name="smartchat_node_url" value="<?php echo esc_attr($node_url); ?>" class="regular-text" /></td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <h2>Recent Chat Logs (Global)</h2>
        <?php
        global $wpdb;
        $table_name = $wpdb->prefix . 'smartchat_logs';
        $logs = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC LIMIT 10");
        if($logs) {
            echo '<table class="widefat fixed" cellspacing="0"><thead><tr><th>User ID</th><th>Sender</th><th>Message</th><th>Reply</th><th>Time</th></tr></thead><tbody>';
            foreach($logs as $log) {
                echo '<tr>';
                echo '<td>' . esc_html($log->user_id) . '</td>';
                echo '<td>' . esc_html($log->sender) . '</td>';
                echo '<td>' . esc_html($log->message) . '</td>';
                echo '<td>' . esc_html($log->reply) . '</td>';
                echo '<td>' . esc_html($log->created_at) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>No logs found.</p>';
        }
        ?>
    </div>
    <?php
}

// 3. REST API Endpoint to Receive Logs
add_action('rest_api_init', function () {
    register_rest_route('smartchat/v1', '/log', array(
        'methods' => 'POST',
        'callback' => 'smartchat_receive_log',
        'permission_callback' => '__return_true'
    ));
});

function smartchat_receive_log(WP_REST_Request $request) {
    global $wpdb;
    $parameters = $request->get_json_params();
    
    $user_id = sanitize_text_field($parameters['user_id']);
    $sender = sanitize_text_field($parameters['sender']);
    $message = sanitize_textarea_field($parameters['message']);
    $reply = sanitize_textarea_field($parameters['reply']);

    $table_name = $wpdb->prefix . 'smartchat_logs';
    
    $wpdb->insert(
        $table_name,
        array(
            'user_id' => $user_id,
            'sender' => $sender,
            'message' => $message,
            'reply' => $reply
        )
    );

    // CRM AUTOMATION: Upsert Contact
    $table_contacts = $wpdb->prefix . 'smartchat_contacts';
    $existing_contact = $wpdb->get_row($wpdb->prepare("SELECT id, interaction_count FROM $table_contacts WHERE user_id = %d AND phone = %s", $user_id, $sender));
    if ($existing_contact) {
        $wpdb->update(
            $table_contacts,
            array('interaction_count' => $existing_contact->interaction_count + 1, 'last_seen' => current_time('mysql')),
            array('id' => $existing_contact->id)
        );
    } else {
        $wpdb->insert(
            $table_contacts,
            array('user_id' => $user_id, 'phone' => $sender, 'interaction_count' => 1, 'last_seen' => current_time('mysql'))
        );
    }
    
    return new WP_REST_Response('Log and Contact saved', 200);
}

// 4. WooCommerce Subscription Hook
add_action('woocommerce_order_status_completed', 'smartchat_activate_subscription');
function smartchat_activate_subscription($order_id) {
    $order = wc_get_order($order_id);
    $user_id = $order->get_user_id();
    
    if ($user_id) {
        // Simple activation logic: give them 30 days of access
        $expiry_date = date('Y-m-d H:i:s', strtotime('+30 days'));
        update_user_meta($user_id, 'smartchat_active_until', $expiry_date);
    }
}

// 5. User Dashboard Shortcode
add_shortcode('smartchat_dashboard', 'smartchat_dashboard_shortcode');
function smartchat_dashboard_shortcode() {
    if (!is_user_logged_in()) {
        return '<p>Tafadhali ingia (login) kuona dashboard yako.</p>';
    }

    $user_id = get_current_user_id();
    $active_until = get_user_meta($user_id, 'smartchat_active_until', true);
    $is_active = false;

    // For admins, bypass active check
    if (current_user_can('manage_options')) {
        $is_active = true;
        if (!$active_until) $active_until = date('Y-m-d H:i:s', strtotime('+30 years'));
    } else {
        if ($active_until && strtotime($active_until) > time()) {
            $is_active = true;
        }
    }

    if (!$is_active) {
        return '<div style="background: #ffebee; color: #c62828; padding: 20px; border-radius: 8px;">
            <h3>⚠️ Akaunti yako haijawa Active</h3>
            <p>Tafadhali lipia kifurushi cha SmartChat (M-Pesa/WooCommerce) ili uweze kutumia huduma hii.</p>
        </div>';
    }

    global $wpdb;
    $table_products = $wpdb->prefix . 'smartchat_products';
    $table_contacts = $wpdb->prefix . 'smartchat_contacts';
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_products'") != $table_products || $wpdb->get_var("SHOW TABLES LIKE '$table_contacts'") != $table_contacts) {
        smartchat_activate_plugin();
    }

    // Handle Product Insert
    if (isset($_POST['smartchat_add_product']) && wp_verify_nonce($_POST['smartchat_product_nonce'], 'smartchat_product_action')) {
        $final_img_url = sanitize_url($_POST['prod_img']);
        
        // Native local device file upload check
        if (!empty($_FILES['prod_img_file']['name'])) {
            if (!function_exists('wp_handle_upload')) {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
            }
            $upload_overrides = array('test_form' => false);
            $movefile = wp_handle_upload($_FILES['prod_img_file'], $upload_overrides);
            
            if ($movefile && !isset($movefile['error'])) {
                $final_img_url = $movefile['url']; // Automatically assigned standard HTTP absolute upload URL!
            }
        }

        $wpdb->insert($table_products, array(
            'user_id' => $user_id,
            'product_name' => sanitize_text_field($_POST['prod_name']),
            'price' => sanitize_text_field($_POST['prod_price']),
            'description' => sanitize_textarea_field($_POST['prod_desc']),
            'image_url' => $final_img_url,
            'custom_fields' => sanitize_text_field($_POST['prod_custom'])
        ));
        echo '<div style="color: #10b981; padding: 12px; background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.2); border-radius: 12px; margin-bottom: 20px;">📦 Bidhaa mpya imeongezwa kwenye Katalogi ya AI kikamilifu!</div>';
    }

    // Handle Product Delete
    if (isset($_GET['delete_product']) && isset($_GET['_wpnonce']) && wp_verify_nonce($_GET['_wpnonce'], 'delete_product_' . $_GET['delete_product'])) {
        $del_id = intval($_GET['delete_product']);
        $wpdb->delete($table_products, array('id' => $del_id, 'user_id' => $user_id));
        echo '<div style="color: #f59e0b; padding: 12px; background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.2); border-radius: 12px; margin-bottom: 20px;">🗑️ Bidhaa imeondolewa kutoka kwenye AI.</div>';
    }

    // Helper to extract tenant catalog array
    $catalog_arr = array();
    $prods = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_products WHERE user_id = %d", $user_id));
    if ($prods) {
        foreach ($prods as $p) {
            $catalog_arr[] = array(
                'product_name' => $p->product_name,
                'price' => $p->price,
                'description' => $p->description,
                'image_url' => $p->image_url,
                'custom_fields' => $p->custom_fields
            );
        }
    }

    // Handle Prompt Save
    if (isset($_POST['smartchat_update_prompt']) && wp_verify_nonce($_POST['smartchat_nonce'], 'smartchat_save')) {
        $prompt_data = array(
            'general' => array(
                'prompt' => sanitize_textarea_field($_POST['prompt_general']),
                'contact' => sanitize_text_field($_POST['contact_general'])
            ),
            'sales' => array(
                'prompt' => sanitize_textarea_field($_POST['prompt_sales']),
                'contact' => sanitize_text_field($_POST['contact_sales'])
            ),
            'support' => array(
                'prompt' => sanitize_textarea_field($_POST['prompt_support']),
                'contact' => sanitize_text_field($_POST['contact_support'])
            ),
            'complaint' => array(
                'prompt' => sanitize_textarea_field($_POST['prompt_complaint']),
                'contact' => sanitize_text_field($_POST['contact_complaint'])
            )
        );
        update_user_meta($user_id, 'smartchat_business_prompt_v2', $prompt_data);
        
        // Send to Node
        $node_url = get_option('smartchat_node_url', 'http://127.0.0.1:5000');
        wp_remote_post(rtrim($node_url, '/') . '/api/prompt', array(
            'body' => json_encode(array('user_id' => $user_id, 'prompt' => $prompt_data, 'catalog' => $catalog_arr)),
            'headers' => array('Content-Type' => 'application/json'),
            'timeout' => 5,
        ));
        echo '<div style="color: green; padding: 10px; border: 1px solid green; margin-bottom:15px; border-radius:5px;">Knowledge Base imehifadhiwa kikamilifu!</div>';
    }

    $saved_prompt = get_user_meta($user_id, 'smartchat_business_prompt_v2', true);
    if (!$saved_prompt || !is_array($saved_prompt)) {
        // Fallback or default
        $legacy = get_user_meta($user_id, 'smartchat_business_prompt', true);
        $saved_prompt = array(
            'general' => array('prompt' => $legacy ?: 'Wewe ni msaidizi wa biashara. Jibu maswali kwa ufupi.', 'contact' => ''),
            'sales' => array('prompt' => 'Wewe ni Afisa Mauzo. Lengo lako ni kuuza bidhaa.', 'contact' => ''),
            'support' => array('prompt' => 'Wewe ni Afisa Msaada. Lengo lako ni kutatua matatizo ya kiufundi au usafirishaji.', 'contact' => ''),
            'complaint' => array('prompt' => 'Wewe ni Afisa Mkuu wa Uhusiano na Malalamiko (Chief Customer Relations Officer). Lengo lako ni kutuliza hasira za wateja kwa utaalamu wa kisaikolojia na utatuzi wa haraka. Tumia sauti ya unyenyekevu, heshima, na uelewa (empathy) wa hali ya juu. Fuata miongozo hii: 1. Mzigo Kuchelewa: Omba msamaha, mwambie timu inafuatilia sasa hivi. 2. Bidhaa Mbovu: Mhakikishie tuna sera ya kubadilisha bila usumbufu. 3. Pesa au Uaminifu: Mhakikishie pesa yake iko salama na ofisi yetu inaaminika asilimia mia. Tumia misemo kama "Pole sana kwa usumbufu", "Tunalichukulia hili kwa uzito mkubwa".', 'contact' => '')
        );
    }

    ob_start();

    // Query Quick Metrics
    global $wpdb;
    $table_name = $wpdb->prefix . 'smartchat_logs';
    $total_routed = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d", $user_id));
    $last_active = $wpdb->get_var($wpdb->prepare("SELECT created_at FROM $table_name WHERE user_id = %d ORDER BY created_at DESC LIMIT 1", $user_id));
    
    // Sub-buffer CSS styles to strip linebreaks avoiding wpautop empty space generation
    ob_start();
    ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap');
        
        .smartchat-saas-portal {
            font-family: 'Outfit', sans-serif;
            background: #0b0f19; /* Premium dark mode base matching Semligo theme */
            padding: 40px;
            border-radius: 28px;
            color: #f3f4f6;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 0 rgba(255, 255, 255, 0.1);
            max-width: 1240px;
            margin: 0 auto;
            border: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            overflow: hidden;
        }
        .smartchat-portal-bg-glow {
            position: absolute !important;
            top: -150px;
            right: -150px;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.25) 0%, rgba(11, 15, 25, 0) 70%);
            z-index: 0;
            pointer-events: none;
        }
        .smartchat-saas-portal * {
            box-sizing: border-box;
            position: relative;
            z-index: 1;
        }

        /* Header Crest */
        .smartchat-portal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 24px;
            margin-bottom: 32px;
        }
        .smartchat-portal-header h2 {
            margin: 0;
            font-size: 32px;
            font-weight: 800;
            background: linear-gradient(135deg, #ffffff 0%, #a5b4fc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .portal-badge {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            padding: 8px 18px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid rgba(16, 185, 129, 0.2);
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        /* Top Metrics Summary Row */
        .smartchat-metrics-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }
        @media (max-width: 768px) {
            .smartchat-saas-portal { padding: 15px; border-radius: 20px; }
            .smartchat-glass-card { padding: 15px; }
            .smartchat-metrics-row { grid-template-columns: 1fr; gap: 12px; }
            .smartchat-portal-header { flex-direction: column; align-items: flex-start; gap: 12px; }
            .smartchat-portal-header h2 { font-size: 20px; }
            .smartchat-tabs-nav { 
                flex-wrap: nowrap; 
                overflow-x: auto; 
                -webkit-overflow-scrolling: touch; 
                padding: 10px 4px;
                scrollbar-width: none; 
            }
            .smartchat-tabs-nav::-webkit-scrollbar { display: none; }
            .smartchat-tab-btn { 
                padding: 10px 18px; 
                font-size: 13px; 
                flex: 0 0 auto; 
                white-space: nowrap; 
                background: rgba(255,255,255,0.02);
            }
            .metric-value { font-size: 24px; }
            
            /* Analytics Grid on Mobile */
            #tab-analytics > div {
                grid-template-columns: 1fr !important;
            }
            
            /* CRM Table to Cards on Mobile */
            .smartchat-tab-content table thead { display: none; }
            .smartchat-tab-content table tr { 
                display: flex; 
                flex-direction: column; 
                background: rgba(255,255,255,0.03); 
                margin-bottom: 12px; 
                border-radius: 12px; 
                padding: 12px;
                border: 1px solid rgba(255,255,255,0.05) !important;
            }
            .smartchat-tab-content table td { 
                padding: 6px 0 !important; 
                display: flex; 
                justify-content: space-between; 
                align-items: center;
                border: none !important;
            }
            .smartchat-tab-content table td::before {
                content: attr(data-label);
                font-weight: 700;
                color: #94a3b8;
                font-size: 11px;
                text-transform: uppercase;
            }
        }
        .smartchat-metric-card {
            background: rgba(17, 24, 39, 0.6);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .metric-value {
            font-size: 32px;
            font-weight: 800;
            color: white;
            line-height: 1.1;
            margin-bottom: 4px;
        }
        .metric-label {
            color: #9ca3af;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Subscription Progress Bar */
        .smartchat-sub-container {
            margin-bottom: 24px;
            background: rgba(11, 15, 25, 0.4);
            border-radius: 12px;
            padding: 12px 16px;
            border: 1px solid rgba(255,255,255,0.05);
        }
        .smartchat-sub-header {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #9ca3af;
            margin-bottom: 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .smartchat-progress-bg {
            height: 6px;
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
            overflow: hidden;
        }
        .smartchat-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4f46e5 0%, #10b981 100%);
            border-radius: 10px;
            transition: width 1s ease;
        }

        /* Main Workspace Grid */
        .smartchat-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 32px;
        }
        @media (max-width: 900px) {
            .smartchat-grid { grid-template-columns: 1fr; }
        }

        /* Glass Cards */
        .smartchat-glass-card {
            background: rgba(17, 24, 39, 0.4);
            backdrop-filter: blur(16px);
            border-radius: 24px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.2);
        }
        .smartchat-glass-card h3 {
            margin: 0 0 24px 0;
            font-size: 20px;
            font-weight: 700;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding-bottom: 16px;
        }

        /* Status & Radar Rings */
        .smartchat-radar-box {
            background: rgba(11, 15, 25, 0.6);
            border-radius: 18px;
            padding: 40px 20px;
            text-align: center;
            border: 1px inset rgba(255, 255, 255, 0.05);
            min-height: 240px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .radar-sweep-container {
            position: relative;
            width: 80px;
            height: 80px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .radar-core {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            z-index: 2;
        }
        .radar-core.connected {
            background: #10b981;
            box-shadow: 0 0 20px #10b981;
        }
        .radar-core.starting {
            background: #f59e0b;
            box-shadow: 0 0 20px #f59e0b;
        }
        .radar-core.disconnected {
            background: #ef4444;
            box-shadow: 0 0 20px #ef4444;
        }
        .radar-ring {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 2px solid #10b981;
            opacity: 0;
            animation: radarRipple 2.5s infinite cubic-bezier(0.1, 0.8, 0.3, 1);
        }
        @keyframes radarRipple {
            0% { transform: scale(0.3); opacity: 0.8; }
            100% { transform: scale(1.5); opacity: 0; }
        }

        /* Form Controls */
        .smartchat-tabs-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            background: rgba(11, 15, 25, 0.8);
            padding: 6px;
            border-radius: 14px;
            margin-bottom: 24px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .smartchat-tab-btn {
            flex: 1;
            border: none;
            background: transparent;
            padding: 12px 16px;
            border-radius: 10px;
            font-family: inherit;
            font-weight: 600;
            font-size: 14px;
            color: #9ca3af;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .smartchat-tab-btn.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 12px var(--primary-glow);
        }

        .smartchat-tab-content {
            display: none;
        }
        .smartchat-tab-content.active {
            display: block;
        }

        .smartchat-form-group {
            margin-bottom: 20px;
        }
        .smartchat-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #9ca3af;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .smartchat-textarea, .smartchat-input {
            width: 100%;
            background: rgba(11, 15, 25, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 14px 18px;
            font-family: inherit;
            font-size: 14px;
            color: white;
            transition: all 0.2s ease;
            outline: none;
        }
        .smartchat-textarea:focus, .smartchat-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-glow);
        }

        .smartchat-btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            font-family: inherit;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 10px 20px -5px var(--primary-glow);
        }
        .smartchat-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -5px rgba(79, 70, 229, 0.6);
        }
        .smartchat-btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 12px 24px;
            border-radius: 10px;
            font-family: inherit;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            width: 100%;
            margin-top: 16px;
            transition: all 0.2s ease;
        }
        .smartchat-btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.2);
        }

        /* Modern Chat Bubbles Layout */
        .smartchat-conversation-wrapper {
            margin-top: 32px;
        }
        .smartchat-scroll-container {
            max-height: 500px;
            overflow-y: auto;
            padding-right: 8px;
        }
        /* Custom Scrollbar for Portal */
        .smartchat-scroll-container::-webkit-scrollbar {
            width: 6px;
        }
        .smartchat-scroll-container::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.1);
        }
        .smartchat-scroll-container::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.15);
            border-radius: 10px;
        }

        .smartchat-msg-pair {
            margin-bottom: 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            padding-bottom: 20px;
        }
        .smartchat-msg-pair:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .bubble-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-size: 12px;
        }
        .phone-badge {
            background: rgba(255, 255, 255, 0.05);
            color: #9ca3af;
            padding: 4px 10px;
            border-radius: 6px;
            font-family: monospace;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .time-badge {
            color: #6b7280;
        }
        
        .customer-bubble {
            background: rgba(255, 255, 255, 0.03);
            border-left: 3px solid #6b7280;
            padding: 14px 18px;
            border-radius: 0 16px 16px 16px;
            margin-bottom: 12px;
        }
        .customer-bubble .bubble-label {
            font-size: 11px;
            color: #9ca3af;
            margin-bottom: 4px;
            font-weight: 600;
        }
        .customer-bubble .bubble-text {
            color: #e5e7eb;
            font-style: italic;
            font-size: 14px;
        }

        .ai-bubble {
            background: rgba(79, 70, 229, 0.08);
            border-left: 3px solid var(--primary);
            padding: 16px 20px;
            border-radius: 0 16px 16px 16px;
            border-top: 1px solid rgba(79, 70, 229, 0.15);
            border-right: 1px solid rgba(79, 70, 229, 0.05);
            border-bottom: 1px solid rgba(79, 70, 229, 0.05);
        }
        .ai-bubble .bubble-label {
            font-size: 11px;
            color: #a5b4fc;
            margin-bottom: 8px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        /* Rendered Markdown Styling Native inside Bubble */
        .md-rendered {
            color: #f3f4f6;
            font-size: 14px;
            line-height: 1.6;
        }
        .md-rendered strong {
            color: white;
            font-weight: 700;
        }
        .md-rendered .md-h3 {
            font-size: 16px;
            font-weight: 700;
            color: #a5b4fc;
            margin-top: 12px;
            margin-bottom: 6px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            padding-bottom: 4px;
        }
        .md-rendered .md-h4 {
            font-size: 15px;
            font-weight: 600;
            color: #cbd5e1;
            margin-top: 10px;
            margin-bottom: 4px;
        }
    </style>
    <?php
    $raw_style_content = ob_get_clean();
    echo str_replace(array("\r", "\n", "\t"), ' ', $raw_style_content);
    ?>

    <div class="smartchat-saas-portal">
        <div class="smartchat-portal-bg-glow"></div>
        
        <!-- Header Crest -->
        <div class="smartchat-portal-header">
            <h2>🤖 SmartChat AI Command Center</h2>
            <div class="portal-badge">
                Akaunti Active Hadi: <?php echo date('d M Y', strtotime($active_until)); ?>
            </div>
        </div>

        <!-- Metrics Block Row -->
        <div class="smartchat-metrics-row">
            <div class="smartchat-metric-card">
                <div class="metric-value"><?php echo number_format($total_routed ?: 0); ?></div>
                <div class="metric-label">Meseji Zilizochambuliwa</div>
            </div>
            <div class="smartchat-metric-card">
                <div class="metric-value" style="color: #10b981; font-size: 28px;">🟢 Ultra Stable</div>
                <div class="metric-label">Hali ya Utulivu wa Bot</div>
            </div>
            <div class="smartchat-metric-card">
                <div class="metric-value" style="font-size: 24px; color: #a5b4fc;">
                    <?php echo $last_active ? date('H:i:s', strtotime($last_active)) : 'Inasubiri Mteja'; ?>
                </div>
                <div class="metric-label">Muda wa Mwisho Kujibu</div>
            </div>
        </div>
        
        <!-- Main Workspace Grid -->
        <div class="smartchat-grid">
            <!-- Column 1: Connection Status -->
            <div class="smartchat-glass-card">
                <h3>🛰️ Muunganiko wa Bot</h3>
                <div class="smartchat-radar-box" id="smartchat-status-container">
                    <div class="radar-sweep-container">
                        <div class="radar-core starting"></div>
                    </div>
                    <div style="color: #f59e0b; font-weight: 600;">Inapakia Radar ya AI...</div>
                </div>
                <button class="smartchat-btn-secondary" id="smartchat-reconnect">
                    🔄 Washa Upya / Scan QR
                </button>
            </div>

            <!-- Column 2: Department AI Routing -->
            <div class="smartchat-glass-card">
                <h3>🧠 Weka Akili za Idara (AI Prompts)</h3>
                
                <!-- Tab Navigation -->
                <div class="smartchat-tabs-nav">
                    <button type="button" class="smartchat-tab-btn active" data-tab="tab-general">Jumla</button>
                    <button type="button" class="smartchat-tab-btn" data-tab="tab-sales">Mauzo</button>
                    <button type="button" class="smartchat-tab-btn" data-tab="tab-support">Msaada</button>
                    <button type="button" class="smartchat-tab-btn" data-tab="tab-complaint">Kero</button>
                    <button type="button" class="smartchat-tab-btn" data-tab="tab-catalog">📦 Katalogi</button>
                    <button type="button" class="smartchat-tab-btn" data-tab="tab-crm">👥 Wateja</button>
                    <button type="button" class="smartchat-tab-btn" data-tab="tab-marketing" style="color: #f59e0b;">📣 Masoko</button>
                    <button type="button" class="smartchat-tab-btn" data-tab="tab-analytics" style="color: #a5b4fc;">📈 Takwimu</button>
                </div>

                <?php
                // Subscription Calculation
                $days_left = 0;
                $percent = 0;
                if ($active_until) {
                    $diff = strtotime($active_until) - time();
                    $days_left = ceil($diff / (60 * 60 * 24));
                    $percent = ($days_left > 30) ? 100 : round(($days_left / 30) * 100);
                    if ($percent < 0) $percent = 0;
                }
                ?>
                <div class="smartchat-sub-container">
                    <div class="smartchat-sub-header">
                        <span>📅 Hali ya Kifurushi Chako</span>
                        <span><?php echo ($days_left > 3650) ? 'Lifetime Access' : $days_left . ' Siku Zimebaki'; ?></span>
                    </div>
                    <div class="smartchat-progress-bg">
                        <div class="smartchat-progress-fill" style="width: <?php echo $percent; ?>%;"></div>
                    </div>
                </div>

                <form method="post" action="">
                    <?php wp_nonce_field('smartchat_save', 'smartchat_nonce'); ?>
                    
                    <!-- Tab 1: General -->
                    <div class="smartchat-tab-content active" id="tab-general">
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Maelezo ya Kawaida (General Knowledge)</label>
                            <textarea class="smartchat-textarea" name="prompt_general" rows="4" placeholder="Wewe ni msaidizi wa biashara. Jibu kwa heshima."><?php echo esc_textarea($saved_prompt['general']['prompt']); ?></textarea>
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Namba ya Msaada wa Kawaida</label>
                            <input type="text" class="smartchat-input" name="contact_general" placeholder="Mf. 07XXXXXXXX" value="<?php echo esc_attr($saved_prompt['general']['contact']); ?>" />
                        </div>
                    </div>

                    <!-- Tab 2: Sales -->
                    <div class="smartchat-tab-content" id="tab-sales">
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Maelezo ya Mauzo (Sales Prompt)</label>
                            <textarea class="smartchat-textarea" name="prompt_sales" rows="4" placeholder="Wewe ni Afisa Mauzo. Lengo lako ni kuuza bidhaa na kutoa ofa."><?php echo esc_textarea($saved_prompt['sales']['prompt']); ?></textarea>
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Namba ya Wakala wa Mauzo</label>
                            <input type="text" class="smartchat-input" name="contact_sales" placeholder="Namba ya kupigiwa kwa mauzo" value="<?php echo esc_attr($saved_prompt['sales']['contact']); ?>" />
                        </div>
                    </div>

                    <!-- Tab 3: Support -->
                    <div class="smartchat-tab-content" id="tab-support">
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Maelezo ya Kiufundi (Support Prompt)</label>
                            <textarea class="smartchat-textarea" name="prompt_support" rows="4" placeholder="Wewe ni Afisa Msaada. Fuatilia mizigo na tatua kero za kiufundi."><?php echo esc_textarea($saved_prompt['support']['prompt']); ?></textarea>
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Namba ya Wakala wa Msaada</label>
                            <input type="text" class="smartchat-input" name="contact_support" placeholder="Namba ya usaidizi" value="<?php echo esc_attr($saved_prompt['support']['contact']); ?>" />
                        </div>
                    </div>

                    <!-- Tab 4: Complaints -->
                    <div class="smartchat-tab-content" id="tab-complaint">
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Maelezo ya Kutuliza (Complaints Prompt)</label>
                            <textarea class="smartchat-textarea" name="prompt_complaint" rows="4" placeholder="Wewe ni Afisa Malalamiko. Tuliza wateja wenye hasira, omba radhi."><?php echo esc_textarea($saved_prompt['complaint']['prompt']); ?></textarea>
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Namba ya Mkuu wa Malalamiko</label>
                            <input type="text" class="smartchat-input" name="contact_complaint" placeholder="Namba ya kutatua kero nzito" value="<?php echo esc_attr($saved_prompt['complaint']['contact']); ?>" />
                        </div>
                    </div>

                    <input type="hidden" name="smartchat_update_prompt" value="1">
                    <button type="submit" class="smartchat-btn-primary">✨ Hifadhi na Washa Akili</button>
                </form>

                <!-- Tab 5: Catalog Manager (Standalone) -->
                <div class="smartchat-tab-content" id="tab-catalog">
                    <form method="post" action="" enctype="multipart/form-data" style="background: rgba(0,0,0,0.25); padding: 24px; border-radius: 20px; margin-bottom: 24px; border: 1px solid rgba(255,255,255,0.05);">
                        <h4 style="margin: 0 0 16px 0; color: #10b981; font-size: 16px; display:flex; align-items:center; gap:8px;">
                            <span>📦</span> Sajili Bidhaa Mpya Kwenye AI
                        </h4>
                        
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Jina la Bidhaa</label>
                            <input type="text" class="smartchat-input" name="prod_name" placeholder="Mf. Smartwatch ya Kijeshi X1" required />
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Bei ya Bidhaa</label>
                            <input type="text" class="smartchat-input" name="prod_price" placeholder="Mf. TZS 85,000" required />
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Sifa na Maelezo (Features)</label>
                            <textarea class="smartchat-textarea" name="prod_desc" rows="3" placeholder="Inazuia maji, betri inadumu wiki 2, inapima mapigo ya moyo." required></textarea>
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">🖼️ Pakia Picha Kutoka Kwenye Simu / Kompyuta</label>
                            <input type="file" class="smartchat-input" name="prod_img_file" accept="image/*" style="padding: 10px 14px; background: rgba(255,255,255,0.03);" />
                            <div style="font-size: 11px; color: #9ca3af; margin-top: 6px;">
                                💡 Chagua picha moja kwa moja. Mfumo utaihifadhi na kuituma kiotomatiki kwa mteja anapoiomba WhatsApp.
                            </div>
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">🔗 AU Weka Kiungo (Image URL) Kama Unayo</label>
                            <input type="url" class="smartchat-input" name="prod_img" placeholder="https://domain.com/picha-ya-bidhaa.jpg" />
                        </div>
                        <div class="smartchat-form-group">
                            <label class="smartchat-label">Custom Fields / Ofa (Hiari)</label>
                            <input type="text" class="smartchat-input" name="prod_custom" placeholder="Mf. Rangi: Nyeusi, Usafiri: Bure Dar es Salaam" />
                        </div>

                        <?php wp_nonce_field('smartchat_product_action', 'smartchat_product_nonce'); ?>
                        <button type="submit" name="smartchat_add_product" value="1" class="smartchat-btn-primary" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); box-shadow: 0 10px 20px -5px rgba(16,185,129,0.4);">
                            ➕ Hifadhi Kwenye Katalogi ya Bot
                        </button>
                    </form>

                    <!-- Active products list -->
                    <h4 style="margin: 0 0 16px 0; color: white; font-size: 16px;">📋 Orodha ya Bidhaa Zilizopo Kwenye Akili ya AI</h4>
                    <?php
                    if (!empty($catalog_arr)) {
                        echo '<div style="display:grid; grid-template-columns:1fr; gap:16px;">';
                        foreach ($catalog_arr as $idx => $p) {
                            // retrieve raw id by matching records safely
                            $prod_id = 0;
                            $db_prods = $wpdb->get_results($wpdb->prepare("SELECT id FROM $table_products WHERE user_id = %d AND product_name = %s LIMIT 1", $user_id, $p['product_name']));
                            if (!empty($db_prods)) $prod_id = $db_prods[0]->id;
                            
                            $del_url = wp_nonce_url(add_query_arg('delete_product', $prod_id), 'delete_product_' . $prod_id);
                            ?>
                            <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06); padding: 18px 20px; border-radius: 16px; display:flex; justify-content:space-between; align-items:center;">
                                <div style="flex:1; padding-right:16px;">
                                    <div style="font-weight:700; color:white; font-size:16px; display:flex; align-items:center; gap:10px;">
                                        <?php echo esc_html($p['product_name']); ?> 
                                        <span style="background:rgba(16,185,129,0.1); color:#10b981; font-size:13px; padding:2px 8px; border-radius:4px; font-weight:600;">
                                            <?php echo esc_html($p['price']); ?>
                                        </span>
                                    </div>
                                    <div style="font-size:13px; color:#cbd5e1; margin-top:6px; line-height:1.4;">
                                        <?php echo esc_html($p['description']); ?>
                                    </div>
                                    <?php if (!empty($p['custom_fields'])): ?>
                                        <div style="font-size:12px; color:#94a3b8; margin-top:4px; font-style:italic;">
                                            🏷️ <?php echo esc_html($p['custom_fields']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($p['image_url'])): ?>
                                        <a href="<?php echo esc_url($p['image_url']); ?>" target="_blank" style="color:#a5b4fc; font-size:12px; display:inline-block; margin-top:8px; text-decoration:none; font-weight:600;">
                                            🖼️ Fungua Picha Rasmi
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <?php if ($prod_id): ?>
                                    <a href="<?php echo esc_url($del_url); ?>" onclick="return confirm('Una uhakika unataka kufuta bidhaa hii kwenye AI?');" style="color:#ef4444; font-size:13px; font-weight:600; padding:8px 14px; background:rgba(239,68,68,0.1); border-radius:10px; text-decoration:none; transition:all 0.2s;">Futa</a>
                                <?php endif; ?>
                            </div>
                            <?php
                        }
                        echo '</div>';
                    } else {
                        echo '<div style="background:rgba(0,0,0,0.1); border:1px dashed rgba(255,255,255,0.1); padding:30px; text-align:center; border-radius:16px; color:#94a3b8; font-size:14px;">
                            Bado hakuna bidhaa zilizosajiliwa. Jaza fomu hapo juu ili mfumo uweze kutuma picha na bei kwa wateja WhatsApp.
                        </div>';
                    }
                    ?>
                </div>

                <!-- Tab 6: CRM (Customer Management) -->
                <div class="smartchat-tab-content" id="tab-crm">
                    <h4 style="margin: 0 0 16px 0; color: white; font-size: 16px;">👥 Orodha ya Leads & Wateja Wako</h4>
                    <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; overflow: hidden;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                            <thead style="background: rgba(255,255,255,0.03); color: #94a3b8; text-align: left;">
                                <tr>
                                    <th style="padding: 14px 20px;">Namba ya Simu</th>
                                    <th style="padding: 14px 20px;">Meseji</th>
                                    <th style="padding: 14px 20px;">Hali (Status)</th>
                                    <th style="padding: 14px 20px;">Muda wa Mwisho</th>
                                </tr>
                            </thead>
                            <tbody style="color: #cbd5e1;">
                                <?php
                                $table_contacts = $wpdb->prefix . 'smartchat_contacts';
                                $contacts = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_contacts WHERE user_id = %d ORDER BY last_seen DESC LIMIT 20", $user_id));
                                if ($contacts) {
                                    foreach ($contacts as $c) {
                                        echo '<tr style="border-top: 1px solid rgba(255,255,255,0.05);">';
                                        echo '<td style="padding: 14px 20px; font-weight: 600;" data-label="Simu">' . esc_html($c->phone) . '</td>';
                                        echo '<td style="padding: 14px 20px;" data-label="Meseji">' . esc_html($c->interaction_count) . '</td>';
                                        echo '<td style="padding: 14px 20px;" data-label="Hali"><span style="background: rgba(16,185,129,0.1); color: #10b981; padding: 2px 8px; border-radius: 4px;">' . esc_html(ucfirst($c->status)) . '</span></td>';
                                        echo '<td style="padding: 14px 20px; color: #64748b;" data-label="Muda">' . esc_html(date('M d, H:i', strtotime($c->last_seen))) . '</td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="4" style="padding: 40px; text-align: center; color: #64748b;">Bado hakuna leads zilizokusanywa.</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 7: Marketing (Broadcast Engine) -->
                <div class="smartchat-tab-content" id="tab-marketing">
                    <h4 style="margin: 0 0 16px 0; color: white; font-size: 16px;">📣 Tuma Tangazo kwa Wateja Wote (Broadcast)</h4>
                    <div class="smartchat-glass-card" style="background: rgba(245,158,11,0.05); border-color: rgba(245,158,11,0.2);">
                        <p style="font-size: 13px; color: #fbbf24; margin-bottom: 20px;">
                            💡 Hapa unaweza kutuma ujumbe mmoja wa ofa au maelezo kwa wateja wako wote waliowahi kutumia bot. 
                            <strong>Tahadhari:</strong> Usitume meseji nyingi sana kwa mpigo ili kuepuka namba yako kufungiwa na WhatsApp.
                        </p>
                        <form id="broadcast-form">
                            <div class="smartchat-form-group">
                                <label class="smartchat-label">Ujumbe wa Tangazo</label>
                                <textarea class="smartchat-textarea" id="broadcast-message" rows="4" placeholder="Mf. Habari! Leo tuna ofa ya 20% kwa bidhaa zetu zote. Karibu!"></textarea>
                            </div>
                            <button type="button" id="btn-send-broadcast" class="smartchat-btn-primary" style="background: #f59e0b; box-shadow: 0 10px 20px -5px rgba(245,158,11,0.4);">
                                🚀 Tuma Tangazo Sasa
                            </button>
                            <div id="broadcast-status" style="margin-top: 15px; font-size: 13px;"></div>
                        </form>
                    </div>

                    <!-- Maintenance Area -->
                    <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.05);">
                        <h5 style="color: #94a3b8; font-size: 12px; text-transform: uppercase; margin-bottom: 15px;">🛠️ Usafishaji wa Database (Maintenance)</h5>
                        <button type="button" id="btn-clear-logs" class="smartchat-btn-primary" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); box-shadow: none; padding: 12px 24px; font-size: 13px; width: auto;">
                            🧹 Futa Chat Logs Zote
                        </button>
                        <p style="font-size: 11px; color: #64748b; margin-top: 8px;">💡 Hii itafuta meseji zote za zamani kwenye dashboard yako ili kuifanya iwe nyepesi zaidi.</p>
                    </div>
                </div>

                <!-- Tab 8: Analytics (Data Intelligence) -->
                <div class="smartchat-tab-content" id="tab-analytics">
                    <h4 style="margin: 0 0 20px 0; color: white; font-size: 16px;">📈 Mchanganuo wa Trafiki ya AI</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                        <div style="background: rgba(255,255,255,0.02); padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05);">
                            <h5 style="margin: 0 0 15px 0; color: #94a3b8; font-size: 14px;">Meseji Kwa Siku (Siku 7 Zilizopita)</h5>
                            <canvas id="trafficChart" height="200"></canvas>
                        </div>
                        <div style="background: rgba(255,255,255,0.02); padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05);">
                            <h5 style="margin: 0 0 15px 0; color: #94a3b8; font-size: 14px;">Idara Zinazotumika Zaidi</h5>
                            <canvas id="categoryChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chat History Conversation View replacing table -->
        <div class="smartchat-conversation-wrapper smartchat-glass-card">
            <h3>💬 Mchanganuo wa Majibu Papo Hapo (Live AI Agent Stream)</h3>
            <div class="smartchat-scroll-container">
                <?php
                $logs = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name WHERE user_id = %d ORDER BY created_at DESC LIMIT 50", $user_id));
                if($logs) {
                    foreach($logs as $log) {
                        ?>
                        <div class="smartchat-msg-pair">
                            <div class="bubble-meta">
                                <span class="phone-badge">📱 <?php echo esc_html($log->sender); ?></span>
                                <span class="time-badge"><?php echo esc_html(date('M d, H:i', strtotime($log->created_at))); ?></span>
                            </div>

                            <!-- Customer Input Bubble -->
                            <div class="customer-bubble">
                                <div class="bubble-label">Swali Alilouliza Mteja:</div>
                                <div class="bubble-text">"<?php echo esc_html($log->message); ?>"</div>
                            </div>

                            <!-- AI Output Rendered Bubble -->
                            <div class="ai-bubble">
                                <div class="bubble-label">✨ Jibu la Akili Bandia (Routed & Rendered):</div>
                                <div class="md-rendered">
                                    <?php
                                    // Parse raw markdown logic internally to eliminate ugly asterisk headers
                                    $reply = esc_html($log->reply);
                                    // Parse bold properties
                                    $reply = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $reply);
                                    // Parse subheadings
                                    $reply = preg_replace('/^####\s+(.*?)$/m', '<div class="md-h4">$1</div>', $reply);
                                    // Parse main headings
                                    $reply = preg_replace('/^###\s+(.*?)$/m', '<div class="md-h3">$1</div>', $reply);
                                    // Convert standard spaces
                                    $reply = nl2br($reply);
                                    echo $reply;
                                    ?>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo '<div style="padding: 40px; text-align: center; color: #6b7280;">Bado hakuna mazungumzo yoyote yaliyopokelewa. AI Agency inasubiri ujumbe hapa.</div>';
                }
                ?>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Tab switching logic
        const tabBtns = document.querySelectorAll('.smartchat-tab-btn');
        const tabContents = document.querySelectorAll('.smartchat-tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                btn.classList.add('active');
                const targetId = btn.getAttribute('data-tab');
                const targetEl = document.getElementById(targetId);
                if (targetEl) targetEl.classList.add('active');

                // Re-init charts if analytics tab is opened
                if (targetId === 'tab-analytics') {
                    initAnalyticsCharts();
                }
            });
        });

        // Broadcast Logic
        const btnBroadcast = document.getElementById('btn-send-broadcast');
        if (btnBroadcast) {
            btnBroadcast.addEventListener('click', function() {
                const msg = document.getElementById('broadcast-message').value;
                const statusDiv = document.getElementById('broadcast-status');
                
                if (!msg) {
                    alert('Tafadhali andika ujumbe kwanza.');
                    return;
                }

                statusDiv.innerHTML = '<span style="color: #f59e0b;">⏳ Inatuma tangazo kwa wateja... Tafadhali usifunge ukurasa huu.</span>';
                btnBroadcast.disabled = true;

                fetch(ajaxurl + '?action=smartchat_send_broadcast', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'message=' + encodeURIComponent(msg)
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        statusDiv.innerHTML = '<span style="color: #10b981;">✅ Tangazo limetumwa kwa wateja ' + data.count + ' kwa mafanikio!</span>';
                    } else {
                        statusDiv.innerHTML = '<span style="color: #ef4444;">❌ Hitilafu: ' + (data.message || 'Haikufanikiwa') + '</span>';
                    }
                    btnBroadcast.disabled = false;
                })
                .catch(e => {
                    statusDiv.innerHTML = '<span style="color: #ef4444;">❌ Seva ya Node.js haipatikani kwa sasa.</span>';
                    btnBroadcast.disabled = false;
                });
            });
        }

        // Clear Logs Logic
        const btnClear = document.getElementById('btn-clear-logs');
        if (btnClear) {
            btnClear.addEventListener('click', function() {
                if (!confirm('Una uhakika unataka kufuta chat logs zote? Hii haitaweza kurejeshwa.')) return;
                
                btnClear.disabled = true;
                btnClear.innerText = '⏳ Inasafisha...';
                
                fetch(ajaxurl + '?action=smartchat_clear_logs')
                .then(r => r.json())
                .then(data => {
                    alert('Chat logs zimefutwa kwa mafanikio!');
                    location.reload();
                });
            });
        }

        // Analytics Charts Logic
        function initAnalyticsCharts() {
            const trafficCtx = document.getElementById('trafficChart').getContext('2d');
            const categoryCtx = document.getElementById('categoryChart').getContext('2d');

            // Data passed from PHP (Static for now, but will be dynamic in next turn)
            const trafficData = <?php 
                $days = []; $counts = [];
                for($i=6; $i>=0; $i--) {
                    $date = date('Y-m-d', strtotime("-$i days"));
                    $days[] = date('D', strtotime($date));
                    $counts[] = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND DATE(created_at) = %s", $user_id, $date));
                }
                echo json_encode(['labels' => $days, 'data' => $counts]);
            ?>;

            new Chart(trafficCtx, {
                type: 'line',
                data: {
                    labels: trafficData.labels,
                    datasets: [{
                        label: 'Messages',
                        data: trafficData.data,
                        borderColor: '#a5b4fc',
                        backgroundColor: 'rgba(165, 180, 252, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' } }, x: { grid: { display: false } } }
                }
            });

            new Chart(categoryCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Mauzo', 'Support', 'Kero', 'General'],
                    datasets: [{
                        data: [
                            <?php 
                                echo (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND reply LIKE %s", $user_id, '%Afisa Mauzo%')); 
                            ?>,
                            <?php 
                                echo (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND reply LIKE %s", $user_id, '%Afisa Msaada%')); 
                            ?>,
                            <?php 
                                echo (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND reply LIKE %s", $user_id, '%Afisa Malalamiko%')); 
                            ?>,
                            <?php 
                                echo (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND reply NOT LIKE %s", $user_id, '%Afisa%')); 
                            ?>
                        ],
                        backgroundColor: ['#10b981', '#4f46e5', '#ef4444', '#94a3b8'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom', labels: { color: '#94a3b8', boxWidth: 12 } } }
                }
            });
        }

        // Live Radar connectivity logic
        var statusContainer = document.getElementById('smartchat-status-container');
        var ajaxurl = "<?php echo admin_url('admin-ajax.php'); ?>";
        
        function fetchStatus() {
            fetch(ajaxurl + '?action=smartchat_get_status_frontend')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'connected') {
                        statusContainer.innerHTML = '<div class="radar-sweep-container"><div class="radar-core connected"></div><div class="radar-ring"></div></div><h3 style="color: #10b981; margin: 0; font-size:18px;">Muunganiko Imara</h3><p style="color: #9ca3af; font-size:12px; margin-top:4px;">Radar inasoma wateja masaa 24.</p>';
                    } else if (data.status === 'qr_ready') {
                        statusContainer.innerHTML = '<h4 style="margin-top:0; color:#9ca3af; font-size:13px;">Scan QR Code Kuamsha Bot:</h4><div id="qrcode" style="display:inline-block; padding: 12px; background: white; border-radius: 16px;"></div>';
                        new QRCode(document.getElementById("qrcode"), { text: data.qr, width: 160, height: 160 });
                    } else if (data.status === 'starting') {
                        statusContainer.innerHTML = '<div class="radar-sweep-container"><div class="radar-core starting"></div></div><div style="color: #f59e0b; font-weight: 600; font-size:14px;">Inawasha Akili ya Bot...</div>';
                    } else {
                        statusContainer.innerHTML = '<div class="radar-sweep-container"><div class="radar-core disconnected"></div></div><h3 style="color: #ef4444; margin: 0; font-size:18px;">Imekatika</h3><p style="color: #9ca3af; font-size:12px; margin-top:4px;">Bofya Washa Upya hapo chini.</p>';
                    }
                })
                .catch(error => {
                    statusContainer.innerHTML = '<div class="radar-sweep-container"><div class="radar-core disconnected"></div></div><div style="color: #ef4444; font-size:14px;">Haipatikani</div>';
                });
        }

        fetchStatus();
        setInterval(fetchStatus, 3000);

        document.getElementById('smartchat-reconnect').addEventListener('click', function(e) {
            e.preventDefault();
            statusContainer.innerHTML = '<div class="radar-sweep-container"><div class="radar-core starting"></div></div><div style="color: #f59e0b; font-weight: 600; font-size:14px;">Inawasha Akili ya Bot...</div>';
            fetch(ajaxurl + '?action=smartchat_reconnect_frontend', {method: 'POST'});
        });
    });
    </script>
    <?php
    $final_portal_output = ob_get_clean();
    // Completely wipe out empty line breaks between HTML layout tags to prevent wpautop space injection
    $final_portal_output = preg_replace('/>\s+</', '><', $final_portal_output);
    return $final_portal_output;
}

// 6. Frontend AJAX Handlers
add_action('wp_ajax_smartchat_get_status_frontend', 'smartchat_get_status_frontend');
function smartchat_get_status_frontend() {
    if (!is_user_logged_in()) wp_die();
    $user_id = get_current_user_id();
    $prompt = get_user_meta($user_id, 'smartchat_business_prompt_v2', true);
    if (!$prompt || !is_array($prompt)) {
        $legacy = get_user_meta($user_id, 'smartchat_business_prompt', true);
        $prompt = array(
            'general' => array('prompt' => $legacy ?: 'Wewe ni msaidizi wa biashara.', 'contact' => '')
        );
    }
    
    global $wpdb;
    $table_products = $wpdb->prefix . 'smartchat_products';
    $catalog_arr = array();
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_products'") == $table_products) {
        $prods = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_products WHERE user_id = %d", $user_id));
        if ($prods) {
            foreach ($prods as $p) {
                $catalog_arr[] = array(
                    'product_name' => $p->product_name,
                    'price' => $p->price,
                    'description' => $p->description,
                    'image_url' => $p->image_url,
                    'custom_fields' => $p->custom_fields
                );
            }
        }
    }

    $node_url = get_option('smartchat_node_url', 'http://127.0.0.1:5000');
    $response = wp_remote_post(rtrim($node_url, '/') . '/api/status', array(
        'body' => json_encode(array('user_id' => $user_id, 'prompt' => $prompt, 'catalog' => $catalog_arr)),
        'headers' => array('Content-Type' => 'application/json'),
        'timeout' => 5,
    ));
    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => $response->get_error_message()));
    }
    echo wp_remote_retrieve_body($response);
    wp_die();
}

// 7. Pricing Table & WooCommerce Helper
add_shortcode('smartchat_pricing', 'smartchat_pricing_shortcode');
function smartchat_pricing_shortcode() {
    // Ensure WooCommerce is active
    if (!class_exists('WooCommerce')) {
        return '<p style="color:red;">Tafadhali install na activate plugin ya WooCommerce kwanza ili kuruhusu malipo.</p>';
    }

    // Check if our product exists, if not create it
    $product_id = get_option('smartchat_wc_product_id');
    if (!$product_id || get_post_status($product_id) !== 'publish') {
        $product = new WC_Product_Simple();
        $product->set_name('SmartChat Monthly Subscription');
        $product->set_status('publish');
        $product->set_catalog_visibility('visible');
        $product->set_price('15000'); // Default price 15,000 TZS
        $product->set_regular_price('15000');
        $product->set_virtual(true); // No shipping
        $product_id = $product->save();
        update_option('smartchat_wc_product_id', $product_id);
    }

    $checkout_url = wc_get_checkout_url() . '?add-to-cart=' . $product_id;

    ob_start();
    ?>
    <style>
        .smartchat-pricing-card {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 24px;
            padding: 40px 30px;
            max-width: 420px;
            margin: 0 auto;
            text-align: center;
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .smartchat-pricing-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 25px 50px -12px rgba(79, 70, 229, 0.15);
            border-color: #c7d2fe;
        }
        .smartchat-pricing-ribbon {
            position: absolute;
            top: 16px;
            right: -30px;
            background: #10b981;
            color: white;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 4px 30px;
            transform: rotate(45deg);
            letter-spacing: 1px;
        }
        .smartchat-pricing-header h3 {
            color: #4f46e5;
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 0 0 10px 0;
        }
        .smartchat-pricing-price {
            font-size: 48px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            line-height: 1;
        }
        .smartchat-pricing-period {
            font-size: 15px;
            color: #64748b;
            font-weight: 500;
        }
        .smartchat-pricing-desc {
            color: #475569;
            font-size: 14px;
            margin: 15px 0 30px 0;
        }
        .smartchat-pricing-features {
            list-style: none;
            padding: 0;
            margin: 0 0 35px 0;
            text-align: left;
        }
        .smartchat-pricing-features li {
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 15px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .smartchat-check {
            background: #e0e7ff;
            color: #4f46e5;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        .smartchat-pricing-btn {
            display: block;
            width: 100%;
            padding: 16px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 16px;
            text-decoration: none;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .smartchat-btn-register {
            background: #0f172a;
            color: white;
            box-shadow: 0 10px 20px -5px rgba(15, 23, 42, 0.2);
        }
        .smartchat-btn-register:hover {
            background: #1e293b;
            transform: translateY(-2px);
        }
        .smartchat-btn-checkout {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 10px 20px -5px rgba(16, 185, 129, 0.25);
        }
        .smartchat-btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -5px rgba(16, 185, 129, 0.4);
        }
    </style>

    <div class="smartchat-pricing-card">
        <div class="smartchat-pricing-ribbon">SaaS AI</div>
        <div class="smartchat-pricing-header">
            <h3>Kifurushi cha Kipekee</h3>
            <div class="smartchat-pricing-price">TZS 15,000</div>
            <div class="smartchat-pricing-period">kwa mwezi</div>
            <p class="smartchat-pricing-desc">Mpe mteja uzoefu wa kiwango cha juu kupitia AI inayowaka masaa 24.</p>
        </div>
        
        <ul class="smartchat-pricing-features">
            <li><span class="smartchat-check">✓</span> <strong>Masaa 24</strong> AI Agency Inajibu</li>
            <li><span class="smartchat-check">✓</span> <strong>Idara 4</strong> (Mauzo, Support, Kero)</li>
            <li><span class="smartchat-check">✓</span> <strong>Human Handover</strong> (Kutoa Namba)</li>
            <li><span class="smartchat-check">✓</span> Live Routing & Chat Logs</li>
        </ul>

        <?php if (!is_user_logged_in()): ?>
            <a href="<?php echo esc_url(wp_registration_url()); ?>" class="smartchat-pricing-btn smartchat-btn-register">Jisajili Kwanza Kuendelea</a>
        <?php else: ?>
            <a href="<?php echo esc_url($checkout_url); ?>" class="smartchat-pricing-btn smartchat-btn-checkout">🚀 Lipia Sasa Hivi</a>
        <?php endif; ?>
    </div>
    <?php
    $pricing_out = ob_get_clean();
    $pricing_out = preg_replace('/>\s+</', '><', $pricing_out);
    return $pricing_out;
}

add_action('wp_ajax_smartchat_send_broadcast', 'smartchat_send_broadcast');
function smartchat_send_broadcast() {
    if (!is_user_logged_in()) wp_die();
    $user_id = get_current_user_id();
    $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';

    if (empty($message)) {
        wp_send_json_error(array('message' => 'Ujumbe ni lazima.'));
    }

    global $wpdb;
    $table_contacts = $wpdb->prefix . 'smartchat_contacts';
    $phones = $wpdb->get_col($wpdb->prepare("SELECT phone FROM $table_contacts WHERE user_id = %d", $user_id));

    if (empty($phones)) {
        wp_send_json_error(array('message' => 'Huna wateja wowote wa kutuma tangazo kwa sasa.'));
    }

    $node_url = get_option('smartchat_node_url', 'http://127.0.0.1:5000');
    $response = wp_remote_post(rtrim($node_url, '/') . '/api/broadcast', array(
        'body' => json_encode(array(
            'user_id' => $user_id,
            'message' => $message,
            'phones' => $phones
        )),
        'headers' => array('Content-Type' => 'application/json'),
        'timeout' => 30,
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => 'Seva ya Node.js haikuweza kufikiwa.'));
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    if ($body && $body['success']) {
        wp_send_json_success(array('count' => count($phones)));
    } else {
        wp_send_json_error(array('message' => $body['error'] ?? 'Haikufanikiwa kutuma.'));
    }
    wp_die();
}

add_action('wp_ajax_smartchat_reconnect_frontend', 'smartchat_reconnect_frontend');
function smartchat_reconnect_frontend() {
    if (!is_user_logged_in()) wp_die();
    $user_id = get_current_user_id();
    $node_url = get_option('smartchat_node_url', 'http://127.0.0.1:5000');
    $response = wp_remote_post(rtrim($node_url, '/') . '/api/reconnect', array(
        'body' => json_encode(array('user_id' => $user_id)),
        'headers' => array('Content-Type' => 'application/json'),
        'timeout' => 5,
    ));
    echo wp_remote_retrieve_body($response);
    wp_die();
}

add_action('wp_ajax_smartchat_clear_logs', 'smartchat_clear_logs');
function smartchat_clear_logs() {
    if (!is_user_logged_in()) wp_die();
    global $wpdb;
    $wpdb->delete($wpdb->prefix . 'smartchat_logs', array('user_id' => get_current_user_id()));
    wp_send_json_success();
}
