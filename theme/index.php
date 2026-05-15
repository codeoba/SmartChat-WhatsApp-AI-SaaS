<?php
get_header();
?>

<div class="smartchat-container" style="padding: 120px 0; min-height: 60vh;">
    <h1 style="font-size: 36px; font-weight: 800; margin-bottom: 40px;">Makala & Taarifa</h1>
    
    <?php if (have_posts()): ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 24px;">
            <?php while (have_posts()): the_post(); ?>
                <article style="background: var(--bg-surface); border: 1px solid var(--border-glass); padding: 24px; border-radius: 16px;">
                    <h2 style="font-size: 20px; font-weight: 700; margin: 0 0 12px 0;">
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    </h2>
                    <div style="color: var(--text-muted); font-size: 14px; margin-bottom: 16px;">
                        <?php the_excerpt(); ?>
                    </div>
                    <a href="<?php the_permalink(); ?>" style="color: var(--primary); font-weight: 600; font-size: 14px;">
                        Soma Zaidi &rarr;
                    </a>
                </article>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p style="color: var(--text-muted);">Hakuna makala yoyote iliyopatikana kwa sasa.</p>
    <?php endif; ?>
</div>

<?php
get_footer();
