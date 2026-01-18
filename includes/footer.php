    <!-- Подвал -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="logo" style="color: white; margin-bottom: 20px;">
                        <i class="fas fa-eye"></i>
                        <span>LashPro</span>
                    </div>
                    <p>Профессиональное наращивание ресниц с 2015 года</p>
                </div>
                
                <div class="footer-section">
                    <h4>Контакты</h4>
                    <p><i class="fas fa-map-marker-alt"></i> г. Москва, ул. Красивых ресниц, д. 15</p>
                    <p><i class="fas fa-phone"></i> +7 (999) 123-45-67</p>
                    <p><i class="fas fa-envelope"></i> info@lashpro.ru</p>
                    <p><i class="fas fa-clock"></i> Ежедневно с 10:00 до 20:00</p>
                </div>
                
                <div class="footer-section">
                    <h4>Быстрые ссылки</h4>
                    <ul class="footer-links">
                        <li><a href="index.php#home">Главная</a></li>
                        <li><a href="index.php#master">Наши мастера</a></li>
                        <li><a href="index.php#booking">Записаться</a></li>
                        <li><a href="index.php#reviews">Отзывы</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Мы в соцсетях</h4>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-vk"></i></a>
                        <a href="#"><i class="fab fa-telegram"></i></a>
                        <a href="#"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="copyright">
                © 2026 LashPro. Все права защищены.
            </div>
        </div>
    </footer>

    <!-- Модальное окно подтверждения -->
    <div class="modal" id="confirmationModal">
        <div class="modal-content">
            <button class="close-modal" id="closeModal">&times;</button>
            <div class="modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Запись успешно оформлена!</h2>
            <p id="confirmationDetails"></p>
            <p>Мы свяжемся с вами в течение часа для подтверждения записи.</p>
            <button class="btn" id="modalCloseBtn">Отлично</button>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Мобильное меню
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            document.querySelector('.nav-links').classList.toggle('active');
        });

        // Закрытие мобильного меню при клике на ссылку
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                document.querySelector('.nav-links').classList.remove('active');
            });
        });

        // Плавная прокрутка
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>