<?php
if (!defined('ABSPATH')) exit;

// 1. Theme Setup
add_action('after_setup_theme', 'smartchat_theme_setup');
function smartchat_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    register_nav_menus(array(
        'primary' => 'Menu Kuu ya Juu',
        'footer' => 'Menu ya Chini'
    ));
}

// 2. Enqueue Styles
add_action('wp_enqueue_scripts', 'smartchat_theme_scripts');
function smartchat_theme_scripts() {
    wp_enqueue_style('smartchat-theme-style', get_stylesheet_uri(), array(), '1.0.0');
}

// 3. WordPress Native Customizer API
add_action('customize_register', 'smartchat_customize_register');
function smartchat_customize_register($wp_customize) {
    // Hero Section Panel
    $wp_customize->add_section('smartchat_hero_section', array(
        'title' => '🌟 Maneno ya Mbele (Hero Section)',
        'priority' => 30,
        'description' => 'Badilisha maneno makubwa yanayomkaribisha mteja kwenye ukurasa wa mbele.'
    ));

    // Hero Title
    $wp_customize->add_setting('smartchat_hero_title', array(
        'default' => 'Fanya WhatsApp Yako Iwe Agency ya AI Masaa 24',
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh'
    ));
    $wp_customize->add_control('smartchat_hero_title', array(
        'label' => 'Kichwa cha Habari (Headline)',
        'section' => 'smartchat_hero_section',
        'type' => 'text'
    ));

    // Hero Subtitle
    $wp_customize->add_setting('smartchat_hero_subtitle', array(
        'default' => 'Jibu wateja papo hapo, weka madawati tofauti ya Mauzo na Msaada, na uongeze mauzo yako kiotomatiki kupitia nguvu ya AI inayoongozwa na biashara yako.',
        'sanitize_callback' => 'sanitize_textarea_field',
        'transport' => 'refresh'
    ));
    $wp_customize->add_control('smartchat_hero_subtitle', array(
        'label' => 'Maelezo ya Chini (Subtitle)',
        'section' => 'smartchat_hero_section',
        'type' => 'textarea'
    ));

    // CTA Text
    $wp_customize->add_setting('smartchat_cta_text', array(
        'default' => '🚀 Anza Kutumia Sasa Hivi',
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh'
    ));
    $wp_customize->add_control('smartchat_cta_text', array(
        'label' => 'Maneno ya Kitufe (CTA Button)',
        'section' => 'smartchat_hero_section',
        'type' => 'text'
    ));
}
