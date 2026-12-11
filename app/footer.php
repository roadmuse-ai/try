<footer class="site-footer">
    <div class="shell footer-grid">
        <div>
            <a class="brand brand--footer" href="<?php echo e(url('/')); ?>"><?php echo wordmark(); ?></a>
            <p>Plan the trip in language. Drive it in the navigator you already trust.</p>
        </div>
        <div>
            <p class="footer-label">On this site</p>
            <ul>
                <?php foreach (nav_items() as [$label, $href]) : ?>
                    <li><a href="<?php echo e($href); ?>"><?php echo e($label); ?></a></li>
                <?php endforeach; ?>
                <li><a href="<?php echo e(url('/privacy.php')); ?>">Privacy</a></li>
            </ul>
        </div>
        <div>
            <p class="footer-label">The product</p>
            <ul>
                <li><a href="<?php echo e(APP_URL); ?>" rel="noopener">roadmuse.ai</a></li>
            </ul>
        </div>
    </div>
    <div class="shell footer-base">
        <p>© <?php echo e(date('Y')); ?> RoadMuse</p>
        <p>This site introduces the product. The app runs at roadmuse.ai.</p>
    </div>
</footer>
<script src="<?php echo e(asset('js/site.js')); ?>"></script>
</body>
</html>
