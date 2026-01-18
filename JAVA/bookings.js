        // Глобальная переменная для хранения текущего ID записи
        let currentBookingId = null;
        
        function viewBooking(id) {
            currentBookingId = id;
            fetch('get_booking_details.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('bookingDetails').innerHTML = `
                            <div class="booking-details-grid">
                                <div class="detail-group">
                                    <span class="detail-label">ID записи:</span>
                                    <div class="detail-value">#${data.booking.id_padded}</div>
                                </div>
                                ${data.isAdmin ? `
                                <div class="detail-group">
                                    <span class="detail-label">Мастер:</span>
                                    <div class="detail-value">${data.booking.master_name}</div>
                                </div>
                                ` : ''}
                                <div class="detail-group">
                                    <span class="detail-label">Клиент:</span>
                                    <div class="detail-value">${data.booking.client_name}</div>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Телефон:</span>
                                    <div class="detail-value">${data.booking.client_phone}</div>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Email:</span>
                                    <div class="detail-value">${data.booking.client_email || 'Не указан'}</div>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Услуга:</span>
                                    <div class="detail-value">${data.booking.service_name}</div>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Цена:</span>
                                    <div class="detail-value">${data.booking.price_formatted} ₽</div>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Дата:</span>
                                    <div class="detail-value">${data.booking.date_formatted}</div>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Время:</span>
                                    <div class="detail-value">${data.booking.time_formatted}</div>
                                </div>
                                <div class="detail-group full-width">
                                    <span class="detail-label">Статус:</span>
                                    <div class="detail-value">
                                        <span class="status-badge status-${data.booking.status}">
                                            ${data.booking.status_text}
                                        </span>
                                    </div>
                                </div>
                                ${data.booking.notes ? `
                                <div class="detail-group full-width">
                                    <span class="detail-label">Примечания:</span>
                                    <div class="detail-value">${data.booking.notes}</div>
                                </div>
                                ` : ''}
                                ${data.booking.created_at ? `
                                <div class="detail-group">
                                    <span class="detail-label">Создана:</span>
                                    <div class="detail-value">${data.booking.created_at_formatted}</div>
                                </div>
                                ` : ''}
                            </div>
                            ${data.history && data.history.length > 0 ? `
                            <div class="status-history">
                                <h3><i class="fas fa-history"></i> История статусов</h3>
                                <div class="timeline">
                                    ${data.history.map(item => `
                                        <div class="timeline-item">
                                            <div>
                                                <span class="timeline-date">${item.date_formatted}</span>
                                                <span class="timeline-status status-${item.status}">${item.status_text}</span>
                                            </div>
                                            ${item.changed_by ? `<div>Изменено: ${item.changed_by}</div>` : ''}
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                            ` : ''}
                            <div class="modal-buttons">
                                <button type="button" class="btn" onclick="editBooking(${id})">
                                    <i class="fas fa-edit"></i> Редактировать
                                </button>
                                ${data.booking.status !== 'cancelled' ? `
                                <button type="button" class="btn btn-danger" onclick="cancelBookingFromModal(${id})">
                                    <i class="fas fa-times"></i> Отменить запись
                                </button>
                                ` : ''}
                            </div>
                        `;
                        document.getElementById('viewBookingModal').style.display = 'flex';
                    } else {
                        alert('Ошибка загрузки данных: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ошибка загрузки деталей записи');
                });
        }
        
        function editBooking(id) {
            currentBookingId = id;
            
            // Закрываем окно просмотра если оно открыто
            closeModal('viewBookingModal');
            
            fetch('get_booking_for_edit.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const isAdmin = data.isAdmin;
                        const booking = data.booking;
                        
                        let mastersOptions = '';
                        if (isAdmin) {
                            mastersOptions = data.masters.map(master => 
                                `<option value="${master.id}" ${booking.master_id == master.id ? 'selected' : ''}>${master.name}</option>`
                            ).join('');
                        }
                        
                        const servicesOptions = data.services.map(service => 
                            `<option value="${service.id}" data-price="${service.price}" ${booking.service_id == service.id ? 'selected' : ''}>${service.name} (${service.price} ₽)</option>`
                        ).join('');
                        
                        document.getElementById('editBookingFormContent').innerHTML = `
                            ${isAdmin ? `
                            <div class="form-group">
                                <label for="master_id">Мастер *</label>
                                <select id="master_id" name="master_id" required>
                                    <option value="">Выберите мастера</option>
                                    ${mastersOptions}
                                </select>
                            </div>
                            ` : ''}
                            
                            <div class="form-group">
                                <label for="client_name">Имя клиента *</label>
                                <input type="text" id="client_name" name="client_name" value="${booking.client_name}" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="client_phone">Телефон *</label>
                                <input type="tel" id="client_phone" name="client_phone" value="${booking.client_phone}" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="client_email">Email</label>
                                <input type="email" id="client_email" name="client_email" value="${booking.client_email || ''}">
                            </div>
                            
                            <div class="form-group">
                                <label for="service_id">Услуга *</label>
                                <select id="service_id" name="service_id" required onchange="updatePrice()">
                                    <option value="">Выберите услугу</option>
                                    ${servicesOptions}
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="price">Цена, ₽ *</label>
                                <input type="number" id="price" name="price" value="${booking.price}" required min="0" step="100">
                            </div>
                            
                            <div class="form-group">
                                <label for="booking_date">Дата *</label>
                                <input type="date" id="booking_date" name="booking_date" value="${booking.booking_date}" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="booking_time">Время *</label>
                                <input type="time" id="booking_time" name="booking_time" value="${booking.booking_time}" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="status">Статус *</label>
                                <select id="status" name="status" required>
                                    <option value="pending" ${booking.status === 'pending' ? 'selected' : ''}>Ожидает</option>
                                    <option value="confirmed" ${booking.status === 'confirmed' ? 'selected' : ''}>Подтверждена</option>
                                    <option value="completed" ${booking.status === 'completed' ? 'selected' : ''}>Выполнена</option>
                                    <option value="cancelled" ${booking.status === 'cancelled' ? 'selected' : ''}>Отменена</option>
                                </select>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="notes">Примечания</label>
                                <textarea id="notes" name="notes" rows="3">${booking.notes || ''}</textarea>
                            </div>
                            
                            <input type="hidden" name="id" value="${id}">
                        `;
                        
                        document.getElementById('editBookingModal').style.display = 'flex';
                    } else {
                        alert('Ошибка загрузки данных: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ошибка загрузки формы редактирования');
                });
        }
        
        function updatePrice() {
            const serviceSelect = document.getElementById('service_id');
            const priceInput = document.getElementById('price');
            const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
            
            if (selectedOption.value && selectedOption.dataset.price) {
                priceInput.value = selectedOption.dataset.price;
            }
        }
        
        function updateBooking(event) {
            event.preventDefault();
            
            if (!currentBookingId) return;
            
            const formData = new FormData(document.getElementById('editBookingForm'));
            
            fetch('update_booking.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Запись успешно обновлена!');
                    closeModal('editBookingModal');
                    location.reload();
                } else {
                    alert('Ошибка: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка при обновлении записи');
            });
        }
        
        function cancelBooking(id) {
            if (confirm('Вы уверены, что хотите отменить эту запись?')) {
                updateBookingStatus(id, 'cancelled');
            }
        }
        
        function cancelBookingFromModal(id) {
            if (confirm('Вы уверены, что хотите отменить эту запись?')) {
                updateBookingStatus(id, 'cancelled');
                closeModal('viewBookingModal');
            }
        }
        
        function updateBookingStatus(id, status) {
            fetch('update_booking_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${id}&status=${status}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Статус записи обновлен!');
                    location.reload();
                } else {
                    alert('Ошибка: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка при изменении статуса');
            });
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            currentBookingId = null;
        }
        
        function exportToExcel() {
            const params = new URLSearchParams({
                status: '<?php echo $filter_status; ?>',
                date_from: '<?php echo $filter_date_from; ?>',
                date_to: '<?php echo $filter_date_to; ?>',
                export: 'excel'
            });
            
            window.location.href = 'export_bookings.php?' + params.toString();
        }
        
        // Закрытие модальных окон при клике вне их
        window.addEventListener('click', function(e) {
            if (e.target === document.getElementById('viewBookingModal')) {
                closeModal('viewBookingModal');
            }
            if (e.target === document.getElementById('editBookingModal')) {
                closeModal('editBookingModal');
            }
        });
        
        // Закрытие модальных окон по Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal('viewBookingModal');
                closeModal('editBookingModal');
            }
        });