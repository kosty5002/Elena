// Функции для админ-панели
class AdminPanel {
    constructor() {
        this.init();
    }
    
    init() {
        this.initDataTables();
        this.initModals();
        this.initFilters();
        this.initActions();
    }
    
    // Инициализация таблиц с данными
    initDataTables() {
        const tables = document.querySelectorAll('.data-table');
        tables.forEach(table => {
            this.addSorting(table);
            this.addSearch(table);
        });
    }
    
    // Добавление сортировки к таблице
    addSorting(table) {
        const headers = table.querySelectorAll('th[data-sortable]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                const columnIndex = Array.from(header.parentNode.children).indexOf(header);
                const sortOrder = header.classList.contains('sorted-asc') ? 'desc' : 'asc';
                
                // Сбрасываем сортировку у других заголовков
                headers.forEach(h => {
                    h.classList.remove('sorted-asc', 'sorted-desc');
                });
                
                // Устанавливаем сортировку текущему заголовку
                header.classList.add(`sorted-${sortOrder}`);
                
                // Сортируем таблицу
                this.sortTable(table, columnIndex, sortOrder);
            });
        });
    }
    
    // Сортировка таблицы
    sortTable(table, columnIndex, order) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        rows.sort((a, b) => {
            const aValue = a.children[columnIndex].textContent.trim();
            const bValue = b.children[columnIndex].textContent.trim();
            
            // Пытаемся преобразовать в число
            const aNum = parseFloat(aValue.replace(/[^\d.-]/g, ''));
            const bNum = parseFloat(bValue.replace(/[^\d.-]/g, ''));
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return order === 'asc' ? aNum - bNum : bNum - aNum;
            }
            
            // Сравниваем как строки
            return order === 'asc' 
                ? aValue.localeCompare(bValue)
                : bValue.localeCompare(aValue);
        });
        
        // Очищаем и перезаполняем tbody
        tbody.innerHTML = '';
        rows.forEach(row => tbody.appendChild(row));
    }
    
    // Добавление поиска
    addSearch(table) {
        const headerRow = table.querySelector('thead tr');
        const searchRow = document.createElement('tr');
        searchRow.className = 'search-row';
        
        Array.from(headerRow.children).forEach((th, index) => {
            const td = document.createElement('td');
            const input = document.createElement('input');
            input.type = 'text';
            input.placeholder = 'Поиск...';
            input.className = 'search-input';
            input.dataset.column = index;
            
            input.addEventListener('input', (e) => {
                this.filterTable(table, index, e.target.value);
            });
            
            td.appendChild(input);
            searchRow.appendChild(td);
        });
        
        table.querySelector('thead').appendChild(searchRow);
    }
    
    // Фильтрация таблицы
    filterTable(table, columnIndex, searchText) {
        const rows = table.querySelectorAll('tbody tr');
        const searchLower = searchText.toLowerCase();
        
        rows.forEach(row => {
            const cell = row.children[columnIndex];
            const cellText = cell.textContent.toLowerCase();
            row.style.display = cellText.includes(searchLower) ? '' : 'none';
        });
    }
    
    // Инициализация модальных окон
    initModals() {
        // Открытие модальных окон
        document.querySelectorAll('[data-modal]').forEach(button => {
            button.addEventListener('click', (e) => {
                const modalId = button.dataset.modal;
                this.openModal(modalId);
            });
        });
        
        // Закрытие модальных окон
        document.querySelectorAll('.modal-close, .modal .cancel').forEach(button => {
            button.addEventListener('click', (e) => {
                const modal = button.closest('.modal');
                this.closeModal(modal);
            });
        });
        
        // Закрытие при клике вне модального окна
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.closeModal(modal);
                }
            });
        });
    }
    
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }
    
    closeModal(modal) {
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }
    
    // Инициализация фильтров
    initFilters() {
        document.querySelectorAll('.filter-form').forEach(form => {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.applyFilters(form);
            });
            
            form.querySelectorAll('.filter-reset').forEach(button => {
                button.addEventListener('click', () => {
                    form.reset();
                    this.applyFilters(form);
                });
            });
        });
    }
    
    applyFilters(form) {
        const formData = new FormData(form);
        const params = new URLSearchParams(formData);
        
        // В реальном приложении здесь была бы загрузка данных с сервера
        console.log('Применение фильтров:', params.toString());
        
        // Обновление URL без перезагрузки страницы
        history.pushState({}, '', `?${params.toString()}`);
    }
    
    // Инициализация действий
    initActions() {
        // Удаление записей
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                if (confirm('Вы уверены, что хотите удалить эту запись?')) {
                    const itemId = button.dataset.id;
                    this.deleteItem(button.dataset.type, itemId);
                }
            });
        });
        
        // Редактирование записей
        document.querySelectorAll('.edit-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                const itemId = button.dataset.id;
                this.editItem(button.dataset.type, itemId);
            });
        });
        
        // Экспорт данных
        document.querySelectorAll('.export-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                this.exportData(button.dataset.type);
            });
        });
    }
    
    // Удаление элемента
    deleteItem(type, id) {
        fetch(`admin_delete.php?type=${type}&id=${id}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    }
    
    // Редактирование элемента
    editItem(type, id) {
        window.location.href = `admin_edit.php?type=${type}&id=${id}`;
    }
    
    // Экспорт данных
    exportData(type) {
        fetch(`admin_export.php?type=${type}`)
        .then(response => response.blob())
        .then(blob => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${type}_export_${new Date().toISOString().split('T')[0]}.xlsx`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        });
    }
    
    // Обновление статуса
    updateStatus(itemId, newStatus) {
        fetch('admin_update_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: itemId, status: newStatus })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    }
    
    // Загрузка статистики
    loadStats() {
        fetch('admin_stats.php')
        .then(response => response.json())
        .then(data => {
            this.updateStatsDisplay(data);
        });
    }
    
    updateStatsDisplay(stats) {
        // Обновление элементов со статистикой
        Object.keys(stats).forEach(key => {
            const element = document.querySelector(`[data-stat="${key}"]`);
            if (element) {
                element.textContent = stats[key];
            }
        });
    }
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('.admin-container')) {
        window.adminPanel = new AdminPanel();
    }
});