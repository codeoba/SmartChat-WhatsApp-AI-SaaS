<style>
    .smartchat-footer {
        border-top: 1px solid var(--border-glass);
        padding: 40px 0;
        margin-top: 80px;
        background: var(--bg-surface);
        text-align: center;
        color: var(--text-muted);
        font-size: 14px;
    }
    .smartchat-footer p {
        margin: 0;
    }
</style>

<footer class="smartchat-footer">
    <div class="smartchat-container">
        <p>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. Haki zote zimehifadhiwa. Imejengwa kwa nguvu ya AI.</p>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
