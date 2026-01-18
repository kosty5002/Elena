<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

if (!isAdmin()) {
    header("Location: login.php");
    exit();
}

$pdo = getDBConnection();

// Получаем список услуг
$services = $pdo->query("SELECT * FROM services ORDER BY price")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Услуги - LashPro Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/admin.css">
    <link rel="stylesheet" href="CSS/dashboard.css">
</head>
<body>
    
    <div class="admin-container">
        <?php include 'includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-spa"></i> Управление услугами</h1>
                <div class="header-actions">
                    <button class="btn" data-modal="addServiceModal">
                        <i class="fas fa-plus"></i> Добавить услугу
                    </button>
                </div>
            </header>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Название</th>
                            <th>Описание</th>
                            <th>Длительность</th>
                            <th>Цена</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $service): ?>
                        <tr>
                            <td>#<?php echo $service['id']; ?></td>
                            <td><?php echo htmlspecialchars($service['name']); ?></td>
                            <td><?php echo htmlspecialchars(substr($service['description'], 0, 50)) . '...'; ?></td>
                            <td><?php echo floor($service['duration']/60); ?> ч. <?php echo $service['duration']%60; ?> мин.</td>
                            <td><?php echo number_format($service['price'], 0, ',', ' '); ?> ₽</td>
                            <td>
                                <span class="status-badge <?php echo $service['is_active'] ? 'status-confirmed' : 'status-cancelled'; ?>">
                                    <?php echo $service['is_active'] ? 'Активна' : 'Неактивна'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action" onclick="editService(<?php echo $service['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action btn-danger" onclick="deleteService(<?php echo $service['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Модальное окно добавления услуги -->
    <div class="modal" id="addServiceModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Добавить услугу</h2>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="admin_add_service.php">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Название *</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Описание</label>
                        <textarea name="description" rows="3"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Длительность (минуты) *</label>
                            <input type="number" name="duration" min="30" max="300" required>
                        </div>
                        <div class="form-group">
                            <label>Цена (руб.) *</label>
                            <input type="number" name="price" min="0" step="100" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary cancel">Отмена</button>
                    <button type="submit" class="btn">Добавить</button>
                </div>
            </form>
        </div>
    </div>
    <script src="JAVA/admin_services.js"></script>
</body>
</html>