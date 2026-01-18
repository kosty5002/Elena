 document.addEventListener('DOMContentLoaded', function() {
            // Предпросмотр аватара
            const avatarInput = document.getElementById('avatarInput');
            const avatarPreview = document.querySelector('.avatar-preview img');
            const defaultAvatar = document.querySelector('.avatar-preview div');
            
            avatarInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        if (avatarPreview) {
                            avatarPreview.src = e.target.result;
                        } else if (defaultAvatar) {
                            // Заменяем div на img
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.style.width = '100%';
                            img.style.height = '100%';
                            img.style.objectFit = 'cover';
                            defaultAvatar.parentNode.replaceChild(img, defaultAvatar);
                        }
                    };
                    
                    reader.readAsDataURL(file);
                }
            });
        });