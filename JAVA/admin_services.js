 function editService(id) {
            window.location.href = 'admin_edit_service.php?id=' + id;
        }
        
        function deleteService(id) {
            if (confirm('Вы уверены, что хотите удалить эту услугу?')) {
                fetch('admin_delete_service.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: id })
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
        }