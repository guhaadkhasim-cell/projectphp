        </main>
    </div>
    <footer class="site-footer">
        <div>
            <strong><?= e(setting('site_name')) ?></strong>
            <p><?= e(setting('footer_text')) ?></p>
        </div>
        <div>
            <p><?= e(setting('address')) ?></p>
            <p>
                <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a>
                · <?= e(setting('contact_phone')) ?>
            </p>
        </div>
    </footer>
</div>
<script src="<?= e(asset('js/main.js')) ?>"></script>
</body>
</html>
