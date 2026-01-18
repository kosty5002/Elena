 document.addEventListener('DOMContentLoaded', function() {
            const bookingForm = document.getElementById('bookingForm');
            const dateInput = document.getElementById('date');
            const masterSelect = document.getElementById('master');
            const timeSlotsContainer = document.getElementById('timeSlots');
            const selectedTimeInput = document.getElementById('selectedTime');
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const formMessage = document.getElementById('formMessage');
            const timeError = document.getElementById('timeError');
            const confirmationModal = document.getElementById('confirmationModal');
            const closeModalBtn = document.getElementById('closeModal');
            const modalCloseBtn = document.getElementById('modalCloseBtn');
            
            // Устанавливаем минимальную дату (сегодня)
            const today = new Date().toISOString().split('T')[0];
            dateInput.min = today;
            
            // Устанавливаем ближайшую доступную дату (завтра)
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            dateInput.value = tomorrow.toISOString().split('T')[0];
            
            // Генерация временных слотов
            function generateTimeSlots() {
                const masterId = masterSelect.value;
                const date = dateInput.value;
                
                console.log('Generating slots for:', { masterId, date });
                
                if (!masterId || !date) {
                    timeSlotsContainer.innerHTML = '<p class="no-slots">Выберите дату и мастера для отображения доступного времени</p>';
                    selectedTimeInput.value = '';
                    timeError.style.display = 'none';
                    return;
                }
                
                // Показываем загрузку
                timeSlotsContainer.innerHTML = '<p class="no-slots"><i class="fas fa-spinner fa-spin"></i> Загрузка доступного времени...</p>';
                timeError.style.display = 'none';
                
                // Запрашиваем доступные слоты с сервера
                fetch('get_available_slots.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `master_id=${masterId}&date=${date}`
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Response data:', data);
                    
                    if (data.success && data.slots && data.slots.length > 0) {
                        timeSlotsContainer.innerHTML = '';
                        data.slots.forEach(slot => {
                            const timeSlot = document.createElement('div');
                            timeSlot.className = 'time-slot';
                            timeSlot.textContent = slot.time;
                            timeSlot.dataset.time = slot.time;
                            timeSlot.title = 'Нажмите для выбора';
                            
                            timeSlot.addEventListener('click', function() {
                                // Снимаем выделение со всех слотов
                                document.querySelectorAll('.time-slot').forEach(s => {
                                    s.classList.remove('selected');
                                });
                                // Выделяем выбранный слот
                                this.classList.add('selected');
                                selectedTimeInput.value = this.dataset.time;
                                timeError.style.display = 'none';
                                
                                console.log('Selected time:', this.dataset.time);
                            });
                            
                            timeSlotsContainer.appendChild(timeSlot);
                        });
                        
                        // Добавляем сообщение если слотов много
                        if (data.slots.length > 6) {
                            const info = document.createElement('p');
                            info.className = 'no-slots';
                            info.style.fontSize = '0.9rem';
                            info.style.marginTop = '10px';
                            info.textContent = `Доступно ${data.slots.length} временных слотов`;
                            timeSlotsContainer.appendChild(info);
                        }
                    } else {
                        let message = 'Нет доступного времени на выбранную дату';
                        if (data.message) {
                            message = data.message;
                        }
                        timeSlotsContainer.innerHTML = `<p class="no-slots">${message}</p>`;
                        selectedTimeInput.value = '';
                    }
                })
                .catch(error => {
                    console.error('Error loading time slots:', error);
                    timeSlotsContainer.innerHTML = '<p class="no-slots">Ошибка загрузки времени. Попробуйте обновить страницу.</p>';
                });
            }
            
            // Обработчики изменения даты и мастера
            dateInput.addEventListener('change', generateTimeSlots);
            masterSelect.addEventListener('change', generateTimeSlots);
            
            // Инициализация при загрузке (если выбран мастер)
            if (masterSelect.value) {
                generateTimeSlots();
            }
            
            // Обработка отправки формы
            bookingForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                console.log('Form submission started');
                
                // Проверяем, выбрано ли время
                if (!selectedTimeInput.value) {
                    timeError.textContent = 'Пожалуйста, выберите время для записи';
                    timeError.style.display = 'block';
                    return;
                }
                
                // Проверяем, что все обязательные поля заполнены
                const requiredFields = ['name', 'phone', 'master_id', 'service_id', 'date'];
                let isValid = true;
                requiredFields.forEach(field => {
                    const element = bookingForm.querySelector(`[name="${field}"]`);
                    if (!element || !element.value.trim()) {
                        isValid = false;
                        element.style.borderColor = '#e74c3c';
                    } else {
                        element.style.borderColor = '';
                    }
                });
                
                if (!isValid) {
                    showFormMessage('Пожалуйста, заполните все обязательные поля', 'error');
                    return;
                }
                
                // Показываем загрузку
                submitText.style.display = 'none';
                loadingSpinner.style.display = 'inline-block';
                submitBtn.disabled = true;
                formMessage.style.display = 'none';
                timeError.style.display = 'none';
                
                try {
                    // Собираем данные формы
                    const formData = new FormData(bookingForm);
                    
                    console.log('Sending data:', Object.fromEntries(formData));
                    
                    // Отправляем данные на сервер
                    const response = await fetch('process_booking.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    console.log('Response from server:', data);
                    
                    if (data.success) {
                        // Показываем модальное окно с подтверждением
                        showConfirmationModal(data.booking);
                        
                        // Очищаем форму
                        bookingForm.reset();
                        selectedTimeInput.value = '';
                        
                        // Сбрасываем выделение времени
                        document.querySelectorAll('.time-slot').forEach(s => {
                            s.classList.remove('selected');
                        });
                        
                        // Сбрасываем дату на завтра
                        const newTomorrow = new Date();
                        newTomorrow.setDate(newTomorrow.getDate() + 1);
                        dateInput.value = newTomorrow.toISOString().split('T')[0];
                        
                        // Генерируем слоты заново
                        generateTimeSlots();
                        
                        // Показываем успешное сообщение
                        showFormMessage('Запись успешно отправлена!', 'success');
                        
                    } else {
                        showFormMessage(data.message || 'Ошибка при отправке формы', 'error');
                        
                        // Подсвечиваем проблемные поля
                        if (data.field) {
                            const fieldElement = bookingForm.querySelector(`[name="${data.field}"]`);
                            if (fieldElement) {
                                fieldElement.style.borderColor = '#e74c3c';
                                fieldElement.focus();
                            }
                        }
                    }
                } catch (error) {
                    console.error('Error submitting form:', error);
                    showFormMessage('Произошла ошибка при отправке формы. Попробуйте еще раз.', 'error');
                } finally {
                    // Скрываем загрузку
                    submitText.style.display = 'inline-block';
                    loadingSpinner.style.display = 'none';
                    submitBtn.disabled = false;
                }
            });
            
            // Функция для отображения сообщений формы
            function showFormMessage(message, type) {
                formMessage.textContent = message;
                formMessage.style.display = 'block';
                formMessage.style.backgroundColor = type === 'error' ? '#ffebee' : '#e8f5e9';
                formMessage.style.color = type === 'error' ? '#c62828' : '#2e7d32';
                formMessage.style.border = type === 'error' ? '1px solid #ffcdd2' : '1px solid #c8e6c9';
                formMessage.style.padding = '15px';
                formMessage.style.borderRadius = '8px';
                formMessage.style.marginTop = '20px';
                formMessage.style.textAlign = 'center';
                
                // Автоматическое скрытие сообщения через 5 секунд
                setTimeout(() => {
                    formMessage.style.display = 'none';
                }, 5000);
            }
            
            // Функция для показа модального окна подтверждения
            function showConfirmationModal(booking) {
                const details = document.getElementById('confirmationDetails');
                
                const formattedDate = new Date(booking.date).toLocaleDateString('ru-RU', {
                    day: 'numeric',
                    month: 'long',
                    weekday: 'long',
                    year: 'numeric'
                });
                
                details.innerHTML = `
                    <div style="text-align: left; background: #f9f9f9; padding: 20px; border-radius: 10px; margin: 20px 0;">
                        <p><strong>Код записи:</strong> <span style="color: #b76e94; font-weight: bold;">${booking.code || 'BK000001'}</span></p>
                        <p><strong>Имя:</strong> ${booking.name}</p>
                        <p><strong>Телефон:</strong> ${booking.phone}</p>
                        ${booking.email ? `<p><strong>Email:</strong> ${booking.email}</p>` : ''}
                        <p><strong>Дата:</strong> ${formattedDate}</p>
                        <p><strong>Время:</strong> ${booking.time}</p>
                        <p><strong>Услуга:</strong> ${booking.service} (${booking.price || '0'} руб.)</p>
                        ${booking.notes ? `<p><strong>Пожелания:</strong> ${booking.notes}</p>` : ''}
                    </div>
                `;
                
                confirmationModal.style.display = 'flex';
            }
            
            // Закрытие модального окна
            closeModalBtn.addEventListener('click', function() {
                confirmationModal.style.display = 'none';
            });
            
            modalCloseBtn.addEventListener('click', function() {
                confirmationModal.style.display = 'none';
            });
            
            // Закрытие модального окна при клике вне его
            window.addEventListener('click', function(e) {
                if (e.target === confirmationModal) {
                    confirmationModal.style.display = 'none';
                }
            });
            
            // Маска для телефона
            const phoneInput = document.getElementById('phone');
            phoneInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                
                if (value.length > 0) {
                    // Формат: +7 (999) 123-45-67
                    let formatted = '+7 ';
                    
                    if (value.length > 1) {
                        formatted += '(' + value.substring(1, 4);
                    }
                    
                    if (value.length >= 4) {
                        formatted += ') ' + value.substring(4, 7);
                    }
                    
                    if (value.length >= 7) {
                        formatted += '-' + value.substring(7, 9);
                    }
                    
                    if (value.length >= 9) {
                        formatted += '-' + value.substring(9, 11);
                    }
                    
                    e.target.value = formatted;
                }
            });
            
            // Проверка валидности даты при вводе
            dateInput.addEventListener('blur', function() {
                const selectedDate = new Date(this.value);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (selectedDate < today) {
                    this.value = today.toISOString().split('T')[0];
                    showFormMessage('Нельзя записаться на прошедшую дату', 'error');
                }
            });
            
            // Удаляем красную обводку при исправлении ошибок
            const formInputs = bookingForm.querySelectorAll('input, select, textarea');
            formInputs.forEach(input => {
                input.addEventListener('input', function() {
                    this.style.borderColor = '';
                });
            });
        });

        // Слайдер мастеров
        document.addEventListener('DOMContentLoaded', function() {
            const slider = document.getElementById('mastersSlider');
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const dots = document.querySelectorAll('.slider-dot');
            const slides = document.querySelectorAll('.master-slide');
            
            let currentPosition = 0;
            const slideWidth = slides[0].offsetWidth + 30; // ширина слайда + gap
            const visibleSlides = window.innerWidth < 768 ? 1 : window.innerWidth < 992 ? 2 : 3;
            const maxPosition = (slides.length - visibleSlides) * slideWidth;
            
            function updateSlider() {
                slider.style.transform = `translateX(-${currentPosition}px)`;
                
                // Обновляем состояние кнопок
                prevBtn.disabled = currentPosition === 0;
                nextBtn.disabled = currentPosition >= maxPosition;
                
                // Обновляем активные точки
                const activeDot = Math.floor(currentPosition / (slideWidth * visibleSlides));
                dots.forEach((dot, index) => {
                    dot.classList.toggle('active', index === activeDot);
                });
                
                // Обновляем активный слайд
                slides.forEach((slide, index) => {
                    const slideStart = index * slideWidth;
                    const slideEnd = slideStart + slideWidth;
                    slide.classList.toggle('active', 
                        slideStart >= currentPosition && slideEnd <= currentPosition + (slideWidth * visibleSlides));
                });
            }
            
            // Кнопка "назад"
            prevBtn.addEventListener('click', () => {
                if (currentPosition > 0) {
                    currentPosition -= slideWidth * visibleSlides;
                    if (currentPosition < 0) currentPosition = 0;
                    updateSlider();
                }
            });
            
            // Кнопка "вперед"
            nextBtn.addEventListener('click', () => {
                if (currentPosition < maxPosition) {
                    currentPosition += slideWidth * visibleSlides;
                    if (currentPosition > maxPosition) currentPosition = maxPosition;
                    updateSlider();
                }
            });
            
            // Точки навигации
            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => {
                    currentPosition = index * slideWidth * visibleSlides;
                    if (currentPosition > maxPosition) currentPosition = maxPosition;
                    updateSlider();
                });
            });
            
            // Адаптация при изменении размера окна
            window.addEventListener('resize', () => {
                const newVisibleSlides = window.innerWidth < 768 ? 1 : window.innerWidth < 992 ? 2 : 3;
                if (newVisibleSlides !== visibleSlides) {
                    location.reload(); // Перезагрузка для пересчета позиций
                }
            });
            
            // Инициализация слайдера
            updateSlider();
            
            // Автопрокрутка слайдера каждые 5 секунд
            setInterval(() => {
                if (currentPosition < maxPosition) {
                    currentPosition += slideWidth * visibleSlides;
                    if (currentPosition > maxPosition) currentPosition = 0;
                    updateSlider();
                } else {
                    currentPosition = 0;
                    updateSlider();
                }
            }, 5000);
        });
        
        // Функция выбора мастера
        function selectMaster(masterId) {
            // Прокрутка к профилю мастера
            document.getElementById('master').scrollIntoView({ behavior: 'smooth' });
            
            // Обновление выбора в форме
            document.querySelector('select[name="master_id"]').value = masterId;
            
            // Загрузка данных мастера через AJAX
            fetch('get_master_info.php?id=' + masterId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Обновление профиля мастера
                        document.getElementById('masterAvatar').src = data.avatar;
                        document.getElementById('masterName').textContent = data.name;
                        document.getElementById('masterDescription').innerHTML = data.description.replace(/\n/g, '<br>');
                        document.getElementById('masterExperience').textContent = data.experience_years + '+';
                        document.getElementById('masterClients').textContent = data.clients_count + '+';
                        document.getElementById('masterRating').textContent = data.rating;
                        
                        // Обновление навыков
                        const skillsContainer = document.getElementById('masterSkills');
                        skillsContainer.innerHTML = '';
                        data.skills.forEach(skill => {
                            const skillTag = document.createElement('div');
                            skillTag.className = 'skill-tag';
                            skillTag.textContent = skill;
                            skillsContainer.appendChild(skillTag);
                        });
                        
                        // Обновление активного слайда
                        document.querySelectorAll('.master-slide').forEach(slide => {
                            slide.classList.remove('active');
                            if (parseInt(slide.dataset.id) === masterId) {
                                slide.classList.add('active');
                            }
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
        }
        
        // Обработчик изменения выбора мастера в форме
        document.querySelector('select[name="master_id"]').addEventListener('change', function() {
            selectMaster(this.value);
        });

        // Глобальная переменная для хранения выбранной техники
        let currentSelectedSkill = null;
        
        // Данные о техниках наращивания ресниц
        const skillData = {
            'Классическое наращивание': {
                title: 'Классическое наращивание ресниц',
                description: 'Классическая техника наращивания ресниц - это основа основ в искусстве лашмейкера. На каждую натуральную ресничку приклеивается по одной искусственной, что создает естественный, но в то же время выразительный взгляд.',
                details: {
                    'Длительность процедуры': '2-3 часа',
                    'Срок носки': '3-4 недели',
                    'Рекомендуемый изгиб': 'C или D',
                    'Подходящая длина': '8-12 мм',
                    'Цена': 'от 2 500 ₽'
                },
                benefits: [
                    'Естественный и аккуратный вид',
                    'Идеально для повседневного макияжа',
                    'Подходит для первого наращивания',
                    'Не утяжеляет натуральные ресницы',
                    'Быстрая коррекция'
                ],
                images: [
                    {
                        url: 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Естественный классический объем'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Классика для ежедневного образа'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1593702275686-4b8e9be41d8a?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Аккуратный и натуральный результат'
                    }
                ],
                serviceId: 1, // ID услуги для выпадающего списка
                serviceName: 'Классическое наращивание ресниц',
                price: '2 500 ₽'
            },
            '2D-3D объем': {
                title: '2D-3D объем наращивание ресниц',
                description: '2D и 3D объемы создают более густой и выразительный взгляд. При 2D объеме на одну натуральную ресничку приклеивается 2 искусственные, при 3D - 3 реснички. Идеально подходит для особых мероприятий и фотосессий.',
                details: {
                    'Длительность процедуры': '3-4 часа',
                    'Срок носки': '2-3 недели',
                    'Рекомендуемый изгиб': 'D или L',
                    'Подходящая длина': '10-14 мм',
                    'Цена': 'от 3 500 ₽'
                },
                benefits: [
                    'Густой и выразительный взгляд',
                    'Идеально для вечернего макияжа',
                    'Эффект накладных ресниц',
                    'Подчеркивает форму глаз',
                    'Драматичный и запоминающийся образ'
                ],
                images: [
                    {
                        url: 'https://images.unsplash.com/photo-1515378791036-0648a3ef77b2?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Выразительный 2D объем'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1591073113125-e46713c829ed?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Драматичный 3D объем'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Идеально для фотосессий'
                    }
                ],
                serviceId: 2,
                serviceName: '2D-3D объем наращивание',
                price: '3 500 ₽'
            },
            'Голливудский объем': {
                title: 'Голливудский объем ресниц',
                description: 'Голливудский объем - это роскошный и максимально густой эффект, при котором на одну натуральную ресничку приклеивается 4-6 искусственных. Создает эффект "вау" и идеально подходит для особых случаев.',
                details: {
                    'Длительность процедуры': '4-5 часов',
                    'Срок носки': '2-3 недели',
                    'Рекомендуемый изгиб': 'L или M',
                    'Подходящая длина': '12-16 мм',
                    'Цена': 'от 4 500 ₽'
                },
                benefits: [
                    'Максимально густой и роскошный вид',
                    'Эффект "звезды Голливуда"',
                    'Не требует дополнительного макияжа',
                    'Идеально для свадеб и торжеств',
                    'Запоминающийся и эффектный образ'
                ],
                images: [
                    {
                        url: 'https://images.unsplash.com/photo-1593702275686-4b8e9be41d8a?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Роскошный голливудский объем'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Эффект для особых случаев'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1515378791036-0648a3ef77b2?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Идеально для фото и видео'
                    }
                ],
                serviceId: 3,
                serviceName: 'Голливудский объем',
                price: '4 500 ₽'
            },
            'Эффект "лисьего глаза"': {
                title: 'Эффект "лисьего глаза"',
                description: 'Техника "лисьего глаза" создает завораживающий и сексуальный взгляд. Ресницы становятся длиннее к внешнему уголку глаза, что визуально приподнимает и удлиняет разрез глаз.',
                details: {
                    'Длительность процедуры': '2.5-3.5 часа',
                    'Срок носки': '3-4 недели',
                    'Рекомендуемый изгиб': 'C или L',
                    'Подходящая длина': '8-15 мм',
                    'Цена': 'от 3 000 ₽'
                },
                benefits: [
                    'Визуально приподнимает внешний уголок глаз',
                    'Создает эффект "кошачьего" взгляда',
                    'Идеально для миндалевидных и круглых глаз',
                    'Делает взгляд более выразительным',
                    'Подчеркивает макияж в стиле smoky eyes'
                ],
                images: [
                    {
                        url: 'https://images.unsplash.com/photo-1591073113125-e46713c829ed?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Сексуальный "лисьий" взгляд'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Идеально для вечернего образа'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1515378791036-0648a3ef77b2?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Приподнимает разрез глаз'
                    }
                ],
                serviceId: 4,
                serviceName: 'Эффект "лисьего глаза"',
                price: '3 000 ₽'
            },
            'Корейская техника': {
                title: 'Корейская техника наращивания',
                description: 'Корейская техника наращивания ресниц - это ультратонкие и легкие ресницы, которые создают эффект "кукольных" глаз. Техника предполагает использование самых тонких ресниц (0.03-0.05 мм) для максимально натурального вида.',
                details: {
                    'Длительность процедуры': '3-4 часа',
                    'Срок носки': '4-5 недели',
                    'Рекомендуемый изгиб': 'J или C',
                    'Подходящая длина': '6-10 мм',
                    'Цена': 'от 3 200 ₽'
                },
                benefits: [
                    'Максимально натуральный и невесомый эффект',
                    'Ультратонкие ресницы (0.03-0.05 мм)',
                    'Долгий срок носки',
                    'Идеально для азиатского типа глаз',
                    'Не ощущаются на веках'
                ],
                images: [
                    {
                        url: 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Натуральный корейский стиль'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Эффект "кукольных" глаз'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1593702275686-4b8e9be41d8a?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Ультратонкие и легкие ресницы'
                    }
                ],
                serviceId: 5,
                serviceName: 'Корейская техника наращивания',
                price: '3 200 ₽'
            },
            'Ламинирование ресниц': {
                title: 'Ламинирование ресниц',
                description: 'Ламинирование - это процедура по уходу за натуральными ресницами, которая придает им идеальную форму, завиток и насыщенный цвет. Ресницы выглядят более густыми, длинными и ухоженными без наращивания.',
                details: {
                    'Длительность процедуры': '1-1.5 часа',
                    'Срок эффекта': '6-8 недель',
                    'Процедура': 'Без наращивания',
                    'Уход': 'Специальный состав для питания',
                    'Цена': 'от 2 000 ₽'
                },
                benefits: [
                    'Уход за натуральными ресницами',
                    'Долговременный завиток (до 2 месяцев)',
                    'Безопасная процедура',
                    'Подходит для чувствительных глаз',
                    'Естественный и ухоженный вид'
                ],
                images: [
                    {
                        url: 'https://images.unsplash.com/photo-1515378791036-0648a3ef77b2?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Идеальный завиток после ламинирования'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Ухоженные натуральные ресницы'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Безопасная альтернатива наращиванию'
                    }
                ],
                serviceId: 6,
                serviceName: 'Ламинирование ресниц',
                price: '2 000 ₽'
            },
            'Ботокс для ресниц': {
                title: 'Ботокс для ресниц',
                description: 'Ботокс для ресниц - это инновационная процедура по восстановлению и укреплению натуральных ресниц. Специальный состав питает, увлажняет и восстанавливает структуру ресниц, делая их более густыми, длинными и сильными.',
                details: {
                    'Длительность процедуры': '1-1.5 часа',
                    'Курс процедур': '3-5 сеансов',
                    'Эффект': 'Накопительный',
                    'Уход': 'Питание и восстановление',
                    'Цена': 'от 1 800 ₽'
                },
                benefits: [
                    'Восстановление и укрепление ресниц',
                    'Ускорение роста',
                    'Увеличение густоты',
                    'Защита от выпадения',
                    'Натуральный и здоровый вид'
                ],
                images: [
                    {
                        url: 'https://images.unsplash.com/photo-1593702275686-4b8e9be41d8a?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Восстановленные и укрепленные ресницы'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1515378791036-0648a3ef77b2?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Здоровый блеск и густота'
                    },
                    {
                        url: 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Идеально после снятия нарощенных ресниц'
                    }
                ],
                serviceId: 7,
                serviceName: 'Ботокс для ресниц',
                price: '1 800 ₽'
            }
        };

        // Функция открытия модального окна
        function openSkillModal(skillName) {
            const modal = document.getElementById('skillModal');
            const skill = skillData[skillName] || {
                title: skillName,
                description: 'Подробное описание техники будет добавлено в ближайшее время.',
                details: {},
                benefits: ['Индивидуальный подход', 'Качественные материалы', 'Профессиональное выполнение'],
                images: [
                    {
                        url: 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                        caption: 'Пример работы мастера'
                    }
                ],
                serviceId: null,
                serviceName: skillName,
                price: 'Уточняйте у мастера'
            };

            // Сохраняем текущую выбранную технику
            currentSelectedSkill = skill;
            
            // Заполняем заголовок
            document.getElementById('skillModalTitle').textContent = skill.title;
            
            // Заполняем контент
            const modalBody = document.getElementById('skillModalBody');
            modalBody.innerHTML = `
                <div class="skill-info">
                    <h3>Описание техники</h3>
                    <p>${skill.description}</p>
                    
                    <div class="skill-details">
                        <h4>Характеристики процедуры:</h4>
                        <ul>
                            ${Object.entries(skill.details).map(([key, value]) => 
                                `<li><i class="fas fa-check"></i><strong>${key}:</strong> ${value}</li>`
                            ).join('')}
                        </ul>
                    </div>
                    
                    <div class="skill-details">
                        <h4>Преимущества:</h4>
                        <ul>
                            ${skill.benefits.map(benefit => 
                                `<li><i class="fas fa-star"></i>${benefit}</li>`
                            ).join('')}
                        </ul>
                    </div>
                </div>
                
                <div class="skill-examples">
                    <h3 style="margin-bottom: 15px;">Примеры работ</h3>
                    <div class="skill-examples-grid">
                        ${skill.images.map((img, index) => `
                            <div class="skill-example">
                                <img src="${img.url}" alt="Пример ${skill.title} ${index + 1}">
                                <div class="skill-example-caption">${img.caption}</div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;

            // Обновляем текст кнопки записи
            const bookingBtn = document.getElementById('modalBookingBtn');
            bookingBtn.textContent = skill.serviceId ? 'Записаться на эту процедуру' : 'Выбрать мастера';
            
            // Показываем модальное окно
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden'; // Запрещаем скролл страницы
        }

        // Функция закрытия модального окна
        function closeSkillModal() {
            const modal = document.getElementById('skillModal');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto'; // Возвращаем скролл
            currentSelectedSkill = null; // Сбрасываем выбранную технику
        }

        // Закрытие модального окна при клике вне его
        window.onclick = function(event) {
            const modal = document.getElementById('skillModal');
            if (event.target === modal) {
                closeSkillModal();
            }
        }

        // Закрытие модального окна при нажатии Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeSkillModal();
            }
        });

        // Функция выбора услуги из модального окна
        function selectServiceFromModal() {
            if (!currentSelectedSkill) return;
            
            closeSkillModal(); // Закрываем модальное окно
            
            // Прокручиваем к форме записи
            document.getElementById('booking').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
            
            // Показываем блок с выбранной услугой
            const selectedInfo = document.getElementById('selectedServiceInfo');
            const serviceName = document.getElementById('selectedServiceName');
            const servicePrice = document.getElementById('selectedServicePrice');
            
            serviceName.textContent = currentSelectedSkill.serviceName;
            servicePrice.textContent = currentSelectedSkill.price;
            selectedInfo.style.display = 'block';
            
            // Автоматически выбираем услугу в выпадающем списке
            const serviceSelect = document.getElementById('service');
            if (currentSelectedSkill.serviceId && serviceSelect) {
                // Ищем опцию с соответствующим serviceId
                for (let i = 0; i < serviceSelect.options.length; i++) {
                    const option = serviceSelect.options[i];
                    if (option.value == currentSelectedSkill.serviceId) {
                        serviceSelect.value = option.value;
                        break;
                    }
                }
                
                // Если не нашли точного совпадения, ищем по названию
                if (!serviceSelect.value) {
                    const searchName = currentSelectedSkill.serviceName.toLowerCase();
                    for (let i = 0; i < serviceSelect.options.length; i++) {
                        const option = serviceSelect.options[i];
                        if (option.text.toLowerCase().includes(searchName)) {
                            serviceSelect.value = option.value;
                            break;
                        }
                    }
                }
            }
            
            // Добавляем класс анимации
            selectedInfo.style.animation = 'fadeIn 0.5s ease';
            
            // Через 10 секунд скрываем информационный блок (опционально)
            setTimeout(() => {
                selectedInfo.style.display = 'none';
            }, 10000);
        }

        // Привязываем функцию к кнопке в модальном окне
        document.addEventListener('DOMContentLoaded', function() {
            const modalBookingBtn = document.getElementById('modalBookingBtn');
            if (modalBookingBtn) {
                modalBookingBtn.addEventListener('click', selectServiceFromModal);
            }
            
            // Обработчики для кликабельных скиллов в слайдере
            const skillTags = document.querySelectorAll('.skill-clickable');
            skillTags.forEach(tag => {
                tag.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const skillName = this.getAttribute('data-skill');
                    openSkillModal(skillName);
                });
            });
            
            // Обработчики для тегов навыков в профиле мастера
            const masterSkillTags = document.querySelectorAll('.skill-tag');
            masterSkillTags.forEach(tag => {
                tag.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const skillName = this.textContent.trim();
                    openSkillModal(skillName);
                });
            });
            
            // Скрываем информационный блок при ручном выборе услуги
            const serviceSelect = document.getElementById('service');
            if (serviceSelect) {
                serviceSelect.addEventListener('change', function() {
                    const selectedInfo = document.getElementById('selectedServiceInfo');
                    selectedInfo.style.display = 'none';
                });
            }
            
            // Скрытие информационного блока при клике на него
            const selectedInfo = document.getElementById('selectedServiceInfo');
            if (selectedInfo) {
                selectedInfo.addEventListener('click', function() {
                    this.style.display = 'none';
                });
            }
        });