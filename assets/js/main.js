// Генерация временных слотов
function generateTimeSlots() {
    const timeSlotsContainer = document.getElementById('timeSlots');
    if (!timeSlotsContainer) return;
    
    const timeSlots = ['10:00', '11:30', '13:00', '14:30', '16:00', '17:30', '19:00'];
    
    timeSlotsContainer.innerHTML = '';
    timeSlots.forEach(time => {
        const slot = document.createElement('div');
        slot.className = 'time-slot';
        slot.textContent = time;
        slot.addEventListener('click', function() {
            // Снимаем выделение со всех слотов
            document.querySelectorAll('.time-slot').forEach(s => {
                s.classList.remove('selected');
            });
            // Выделяем выбранный слот
            this.classList.add('selected');
            document.getElementById('selectedTime').value = time;
        });
        timeSlotsContainer.appendChild(slot);
    });
}

// Инициализация формы записи
function initBookingForm() {
    // Установка минимальной даты (сегодня)
    const today = new Date().toISOString().split('T')[0];
    const dateInput = document.getElementById('date');
    if (dateInput) {
        dateInput.min = today;
        
        // Если сегодня суббота или воскресенье, установить ближайший рабочий день
        const currentDate = new Date();
        const dayOfWeek = currentDate.getDay();
        
        if (dayOfWeek === 0) { // Воскресенье
            currentDate.setDate(currentDate.getDate() + 1);
        } else if (dayOfWeek === 6) { // Суббота
            currentDate.setDate(currentDate.getDate() + 2);
        }
        
        dateInput.value = currentDate.toISOString().split('T')[0];
    }
    
    // Генерация временных слотов
    generateTimeSlots();
    
    // Обновление временных слотов при выборе даты
    if (dateInput) {
        dateInput.addEventListener('change', function() {
            generateTimeSlots();
        });
    }
    
    // Обработка отправки формы
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Проверяем, выбрано ли время
            const selectedTime = document.getElementById('selectedTime').value;
            if (!selectedTime) {
                alert('Пожалуйста, выберите время для записи');
                return;
            }
            
            // Получаем данные формы
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            // Отправляем данные на сервер
            fetch('process_booking.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Показываем модальное окно с подтверждением
                    showConfirmationModal(result.booking);
                } else {
                    alert('Ошибка: ' + result.message);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при отправке формы');
            });
        });
    }
}

// Показ модального окна подтверждения
function showConfirmationModal(bookingData) {
    const modal = document.getElementById('confirmationModal');
    const details = document.getElementById('confirmationDetails');
    
    if (!modal || !details) return;
    
    const formattedDate = new Date(bookingData.date).toLocaleDateString('ru-RU', {
        day: 'numeric',
        month: 'long',
        weekday: 'long'
    });
    
    details.innerHTML = `
        <p><strong>Имя:</strong> ${bookingData.name}</p>
        <p><strong>Телефон:</strong> ${bookingData.phone}</p>
        <p><strong>Дата:</strong> ${formattedDate}</p>
        <p><strong>Время:</strong> ${bookingData.time}</p>
        <p><strong>Услуга:</strong> ${bookingData.service}</p>
        ${bookingData.notes ? `<p><strong>Пожелания:</strong> ${bookingData.notes}</p>` : ''}
    `;
    
    modal.style.display = 'flex';
}

// Закрытие модальных окон
function initModalClose() {
    const closeButtons = document.querySelectorAll('.close-modal, #modalCloseBtn');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.style.display = 'none';
            }
        });
    });
    
    // Закрытие при клике вне модального окна
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            e.target.style.display = 'none';
        }
    });
}

// Проверка доступности времени
function checkTimeAvailability(masterId, date, time) {
    return fetch(`check_availability.php?master=${masterId}&date=${date}&time=${time}`)
        .then(response => response.json())
        .then(data => data.available);
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    initBookingForm();
    initModalClose();
    
    // Инициализация выбора мастера
    const masterSelect = document.getElementById('master');
    if (masterSelect) {
        masterSelect.addEventListener('change', function() {
            // При смене мастера обновляем временные слоты
            generateTimeSlots();
        });
    }
    
    // Маска для телефона
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                value = '+7 (' + value.substring(1, 4) + ') ' + value.substring(4, 7) + '-' + value.substring(7, 9) + '-' + value.substring(9, 11);
            }
            e.target.value = value.substring(0, 18);
        });
    }
    
    // Проверка доступности при выборе времени
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('time-slot')) {
            const masterId = document.getElementById('master')?.value;
            const date = document.getElementById('date')?.value;
            const time = e.target.textContent;
            
            if (masterId && date) {
                checkTimeAvailability(masterId, date, time).then(available => {
                    if (!available) {
                        alert('Это время уже занято. Пожалуйста, выберите другое время.');
                        e.target.classList.remove('selected');
                        document.getElementById('selectedTime').value = '';
                    }
                });
            }
        }
    });
});
// Анимация при скролле
function revealOnScroll() {
    const reveals = document.querySelectorAll('.reveal, .animate-on-scroll');
    
    reveals.forEach(element => {
        const windowHeight = window.innerHeight;
        const elementTop = element.getBoundingClientRect().top;
        const elementVisible = 150;
        
        if (elementTop < windowHeight - elementVisible) {
            element.classList.add('active', 'animated');
        }
    });
}

window.addEventListener('scroll', revealOnScroll);
revealOnScroll(); // Инициализация при загрузке

// Эффект печатной машинки
function typeWriter(element, text, speed = 50) {
    let i = 0;
    element.innerHTML = '';
    
    function type() {
        if (i < text.length) {
            element.innerHTML += text.charAt(i);
            i++;
            setTimeout(type, speed);
        }
    }
    
    type();
}

// Эффект шапки при скролле
function handleHeaderScroll() {
    const header = document.querySelector('header');
    if (window.scrollY > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
}

window.addEventListener('scroll', handleHeaderScroll);

// Индикатор загрузки
function showLoading() {
    const loader = document.createElement('div');
    loader.className = 'loading-indicator';
    loader.style.display = 'block';
    document.body.appendChild(loader);
    
    return function() {
        loader.style.display = 'none';
        setTimeout(() => loader.remove(), 500);
    };
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    // Анимация заголовка
    const mainTitle = document.querySelector('.hero h1');
    if (mainTitle) {
        typeWriter(mainTitle, mainTitle.textContent);
    }
    
    // Инициализация всех анимаций
    revealOnScroll();
    handleHeaderScroll();
});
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