<?php
get_header();
?>

<style>
    .smartchat-page-wrapper {
        padding: 60px 0 120px 0;
        min-height: 70vh;
    }
    .smartchat-page-header {
        text-align: center;
        margin-bottom: 40px;
    }
    .smartchat-page-header h1 {
        font-size: 40px;
        font-weight: 800;
        margin: 0;
        background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
</style>

<div class="smartchat-page-wrapper">
    <div class="smartchat-container">
        <?php while (have_posts()) : the_post(); ?>
            
            <!-- Render Title only if it's not the dashboard custom design to avoid double titles -->
            <?php if (!has_shortcode(get_the_content(), 'smartchat_dashboard')): ?>
                <div class="smartchat-page-header">
                    <h1><?php the_title(); ?></h1>
                </div>
            <?php endif; ?>

            <!-- The Content automatically executes embedded shortcodes like [smartchat_dashboard] -->
            <div class="smartchat-page-content">
                <?php the_content(); ?>
            </div>

        <?php endwhile; ?>
    </div>
</div>

<?php
get_footer();
