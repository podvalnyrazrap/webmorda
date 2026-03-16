<?php
// ПРОСТОЙ ФАЙЛОВЫЙ МЕНЕДЖЕР для Orange Pi
// С поддержкой удаления

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Текущая папка
$current = isset($_GET['path']) ? $_GET['path'] : '/';
if (!file_exists($current)) $current = '/';

// Навигация вверх
if (isset($_GET['up'])) {
    $current = dirname($current);
    header("Location: ?path=" . urlencode($current));
    exit;
}

// Создание папки
if (isset($_POST['create_dir'])) {
    $new_dir = $current . '/' . $_POST['dir_name'];
    if (!file_exists($new_dir)) {
        mkdir($new_dir, 0777, true);
    }
    header("Location: ?path=" . urlencode($current));
    exit;
}

// Загрузка файла
if (isset($_FILES['upload_file']) && $_FILES['upload_file']['error'] == 0) {
    $target = $current . '/' . $_FILES['upload_file']['name'];
    move_uploaded_file($_FILES['upload_file']['tmp_name'], $target);
    chmod($target, 0666);
    header("Location: ?path=" . urlencode($current));
    exit;
}

// УДАЛЕНИЕ - ИСПРАВЛЕНО
if (isset($_POST['delete'])) {
    $target = $_POST['delete_path'];
    if (file_exists($target)) {
        if (is_file($target)) {
            unlink($target); // Удаление файла
        } else {
            // Рекурсивное удаление папки
            function deleteDir($dir) {
                if (!file_exists($dir)) return true;
                if (!is_dir($dir)) return unlink($dir);
                foreach (scandir($dir) as $item) {
                    if ($item == '.' || $item == '..') continue;
                    if (!deleteDir($dir . DIRECTORY_SEPARATOR . $item)) return false;
                }
                return rmdir($dir);
            }
            deleteDir($target); // Удаление папки со всем содержимым
        }
    }
    header("Location: ?path=" . urlencode($current));
    exit;
}

// Скачивание
if (isset($_GET['download'])) {
    $file = $_GET['download'];
    if (file_exists($file) && is_file($file)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}

// Получаем список файлов
$items = [];
if (is_dir($current)) {
    $files = scandir($current);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $full = $current . '/' . $file;
            $items[] = [
                'name' => $file,
                'path' => $full,
                'is_dir' => is_dir($full),
                'size' => is_file($full) ? round(filesize($full)/1024, 2) . ' KB' : '-',
                'writable' => is_writable($full)
            ];
        }
    }
}

// Сортируем: папки сверху
usort($items, function($a, $b) {
    if ($a['is_dir'] == $b['is_dir']) return strcasecmp($a['name'], $b['name']);
    return $a['is_dir'] ? -1 : 1;
});
?>
<!DOCTYPE html>
<html>
<head>
    <title>Orange Pi File Manager</title>
    <meta charset="utf-8">
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #1e1e2f;
            color: #fff;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #2d2d44;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 0 20px rgba(0,0,0,0.5);
        }
        h1 {
            margin: 0 0 20px 0;
            color: #ff6b6b;
            border-bottom: 2px solid #ff6b6b;
            padding-bottom: 10px;
        }
        .path-bar {
            background: #3d3d5c;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            word-break: break-all;
        }
        .path-bar a {
            color: #ff6b6b;
            text-decoration: none;
            padding: 5px 10px;
            background: #2d2d44;
            border-radius: 5px;
            margin-right: 10px;
        }
        .path-bar a:hover {
            background: #ff6b6b;
            color: #fff;
        }
        .tools {
            background: #3d3d5c;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .tools form {
            display: inline-block;
            margin-right: 20px;
        }
        input, button {
            padding: 10px;
            border: none;
            border-radius: 5px;
            margin: 5px;
        }
        button {
            background: #ff6b6b;
            color: white;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background: #ff5252;
        }
        input[type="file"] {
            background: #2d2d44;
            color: white;
            border: 1px solid #ff6b6b;
            padding: 8px;
            width: 200px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #ff6b6b;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #3d3d5c;
        }
        tr:hover {
            background: #3d3d5c;
        }
        .folder {
            color: #ffd93d;
        }
        .file {
            color: #6bcbff;
        }
        .folder a, .file a {
            color: inherit;
            text-decoration: none;
        }
        .folder a:hover {
            text-decoration: underline;
        }
        .actions {
            display: flex;
            gap: 5px;
        }
        .action-btn {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 3px;
            text-decoration: none;
            color: white;
            font-size: 12px;
            border: none;
            cursor: pointer;
        }
        .download {
            background: #4CAF50;
        }
        .delete {
            background: #f44336;
        }
        .delete-form {
            display: inline-block;
        }
        .info {
            color: #aaa;
            font-size: 12px;
            margin-top: 10px;
        }
        .warning {
            background: #ffd93d;
            color: #000;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .selected-file {
            color: #aaa;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📁 Orange Pi File Manager</h1>
        
        <!-- Панель пути -->
        <div class="path-bar">
            <a href="?path=/">🏠 Корень</a>
            <?php if ($current != '/'): ?>
                <a href="?up=1&path=<?php echo urlencode($current); ?>">⬆ Вверх</a>
            <?php endif; ?>
            <strong>📂 <?php echo htmlspecialchars($current); ?></strong>
        </div>
        
        <!-- Панель инструментов -->
        <div class="tools">
            <form method="post" style="display: inline-block;">
                <input type="text" name="dir_name" placeholder="Имя новой папки" required>
                <button type="submit" name="create_dir">➕ Создать папку</button>
            </form>
            
            <form method="post" enctype="multipart/form-data" style="display: inline-block;">
                <input type="file" name="upload_file" id="fileInput" style="display: none;">
                <button type="button" onclick="document.getElementById('fileInput').click();">📤 Выбрать файл</button>
                <button type="submit">📥 Загрузить</button>
                <span id="fileName" class="selected-file"></span>
            </form>
        </div>
        
        <!-- Информация о правах -->
        <div class="info">
            🔍 PHP работает от: <strong><?php echo exec('whoami'); ?></strong> | 
            📝 Права на текущую папку: <strong><?php echo is_writable($current) ? '✅ Можно писать' : '❌ Только чтение'; ?></strong>
            <?php if (!is_writable($current)): ?>
                <br><span style="color: #ff6b6b;">⚠️ Чтобы удалять/загружать файлы сюда, выполните: sudo chmod 777 <?php echo $current; ?></span>
            <?php endif; ?>
        </div>
        
        <!-- Таблица файлов -->
        <table>
            <tr>
                <th>Имя</th>
                <th>Размер</th>
                <th>Действия</th>
            </tr>
            
            <?php foreach ($items as $item): ?>
                <tr>
                    <td class="<?php echo $item['is_dir'] ? 'folder' : 'file'; ?>">
                        <?php if ($item['is_dir']): ?>
                            <a href="?path=<?php echo urlencode($item['path']); ?>">
                                📁 <?php echo htmlspecialchars($item['name']); ?>
                            </a>
                        <?php else: ?>
                            📄 <?php echo htmlspecialchars($item['name']); ?>
                        <?php endif; ?>
                        <?php if (!$item['writable']): ?>
                            <span style="color: #ff6b6b; margin-left: 5px;" title="Только чтение">🔒</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $item['size']; ?></td>
                    <td class="actions">
                        <?php if (!$item['is_dir']): ?>
                            <a href="?download=<?php echo urlencode($item['path']); ?>" class="action-btn download">⬇ Скачать</a>
                        <?php endif; ?>
                        
                        <?php if ($item['writable']): ?>
                            <!-- Форма удаления -->
                            <form method="post" class="delete-form" onsubmit="return confirm('Удалить <?php echo $item['is_dir'] ? 'папку' : 'файл'; ?> <?php echo addslashes($item['name']); ?>?');">
                                <input type="hidden" name="delete_path" value="<?php echo htmlspecialchars($item['path']); ?>">
                                <button type="submit" name="delete" class="action-btn delete">🗑 Удалить</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="3" style="text-align: center; color: #aaa; padding: 50px;">
                        📂 Папка пуста
                    </td>
                </tr>
            <?php endif; ?>
        </table>
        
        <div class="info">
            ⚡ Чтобы удалять файлы/папки, нужны права на запись<br>
            <code style="background: #000; padding: 5px; display: inline-block; margin-top: 5px;">
            sudo chmod 777 /путь/к/папке
            </code>
        </div>
    </div>
    
    <script>
    // Отображение имени выбранного файла
    document.getElementById('fileInput').addEventListener('change', function(e) {
        var fileName = e.target.files[0] ? e.target.files[0].name : '';
        document.getElementById('fileName').textContent = fileName ? '✅ ' + fileName : '';
    });
    </script>
</body>
</html>
