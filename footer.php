    <?php if (is_logged_in()): ?>
        </div> <!-- Close main-content -->
    </div> <!-- Close app-container -->
    <?php endif; ?>
    
    <footer class="main-footer">
        <div class="footer-content">
            <div class="footer-logo">
                <i class="fas fa-book-open"></i>
                <span>Zenith Canvas</span>
            </div>
            <div class="footer-links">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="#">Contact</a>
                <a href="#">Help</a>
            </div>
            <div class="footer-copyright">
                &copy; <?php echo date('Y'); ?> Zenith Canvas. All rights reserved.
            </div>
        </div>
    </footer>
    
    <script src="diary.js" defer></script>
    
    <?php if (isset($success_message)): ?>
    <div class="notification success" id="successNotification">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($success_message); ?></span>
        <button class="close-notification">&times;</button>
    </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
    <div class="notification error" id="errorNotification">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo htmlspecialchars($error_message); ?></span>
        <button class="close-notification">&times;</button>
    </div>
    <?php endif; ?>
    
    <script>
        // Hide loading screen
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('loadingScreen').classList.add('hidden');
            }, 300);
        });
        
        // Close notifications
        document.querySelectorAll('.close-notification').forEach(button => {
            button.addEventListener('click', function() {
                this.parentElement.style.animation = 'slideInRight 0.3s cubic-bezier(0.4, 0, 0.2, 1) reverse';
                setTimeout(() => {
                    this.parentElement.remove();
                }, 300);
            });
        });
        
        // Auto-hide notifications after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.notification').forEach(notification => {
                notification.style.animation = 'slideInRight 0.3s cubic-bezier(0.4, 0, 0.2, 1) reverse';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            });
        }, 5000);
    </script>
</body>
</html>