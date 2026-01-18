        function toggleDayTime(checkbox, dayNum) {
            const timeInputs = document.getElementById(`time-inputs-${dayNum}`);
            const inputs = timeInputs.querySelectorAll('input');
            
            if (checkbox.checked) {
                timeInputs.style.opacity = '1';
                timeInputs.style.pointerEvents = 'auto';
                inputs.forEach(input => input.disabled = false);
            } else {
                timeInputs.style.opacity = '0.5';
                timeInputs.style.pointerEvents = 'none';
                inputs.forEach(input => input.disabled = true);
            }
        }
        
        // Инициализация состояния при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.day-card').forEach(card => {
                const checkbox = card.querySelector('input[type="checkbox"]');
                const dayNum = checkbox.closest('.day-card').querySelector('input[name="day_of_week"]').value;
                toggleDayTime(checkbox, dayNum);
            });
        });