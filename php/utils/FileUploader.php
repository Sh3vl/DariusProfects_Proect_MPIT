<?php

class FileUploader {
    private $uploadPath;
    private $allowedTypes;
    private $maxFileSize;
    private $errors = [];
    
    public function __construct($config = []) {
        $defaultConfig = require __DIR__ . '/../config/config.php';
        $uploadConfig = $defaultConfig['upload'] ?? [];
        
        $this->uploadPath = $config['upload_path'] ?? $uploadConfig['path'] ?? 'uploads/';
        $this->allowedTypes = $config['allowed_types'] ?? $uploadConfig['allowed_types'] ?? ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
        $this->maxFileSize = $config['max_file_size'] ?? $uploadConfig['max_file_size'] ?? 5242880; // 5MB
        
        // Создаем директорию если не существует
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
        }
    }
    
    public function upload($fileInput, $options = []) {
        if (!isset($_FILES[$fileInput])) {
            $this->addError('Файл не найден');
            return false;
        }
        
        $file = $_FILES[$fileInput];
        
        // Проверка на ошибки загрузки
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->addError($this->getUploadErrorMessage($file['error']));
            return false;
        }
        
        // Валидация файла
        if (!$this->validateFile($file, $options)) {
            return false;
        }
        
        // Генерация уникального имени файла
        $filename = $this->generateFilename($file['name'], $options);
        $filepath = $this->uploadPath . $filename;
        
        // Создание подпапки по дате если нужно
        if ($options['organize_by_date'] ?? false) {
            $datePath = date('Y/m/');
            $fullPath = $this->uploadPath . $datePath;
            
            if (!is_dir($fullPath)) {
                mkdir($fullPath, 0755, true);
            }
            
            $filepath = $fullPath . $filename;
        }
        
        // Перемещение файла
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Обработка изображений
            if ($this->isImage($file['type']) && ($options['resize'] ?? false)) {
                $this->resizeImage($filepath, $options['resize']);
            }
            
            return [
                'filename' => $filename,
                'filepath' => $filepath,
                'original_name' => $file['name'],
                'size' => $file['size'],
                'type' => $file['type'],
                'url' => $this->getFileUrl($filepath)
            ];
        }
        
        $this->addError('Ошибка при сохранении файла');
        return false;
    }
    
    public function uploadMultiple($fileInput, $options = []) {
        if (!isset($_FILES[$fileInput]) || !is_array($_FILES[$fileInput]['name'])) {
            $this->addError('Файлы не найдены');
            return false;
        }
        
        $files = $this->reArrayFiles($_FILES[$fileInput]);
        $uploadedFiles = [];
        
        foreach ($files as $file) {
            // Создаем временный массив для каждого файла
            $_FILES['temp_file'] = $file;
            $result = $this->upload('temp_file', $options);
            
            if ($result) {
                $uploadedFiles[] = $result;
            }
        }
        
        unset($_FILES['temp_file']);
        
        return !empty($uploadedFiles) ? $uploadedFiles : false;
    }
    
    private function validateFile($file, $options = []) {
        // Проверка размера файла
        if ($file['size'] > $this->maxFileSize) {
            $this->addError('Файл слишком большой. Максимальный размер: ' . $this->formatBytes($this->maxFileSize));
            return false;
        }
        
        // Проверка типа файла
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedTypes = $options['allowed_types'] ?? $this->allowedTypes;
        
        if (!in_array($extension, $allowedTypes)) {
            $this->addError('Недопустимый тип файла. Разрешены: ' . implode(', ', $allowedTypes));
            return false;
        }
        
        // Проверка MIME типа
        if (!$this->isValidMimeType($file['type'], $extension)) {
            $this->addError('Недопустимый MIME тип файла');
            return false;
        }
        
        // Проверка на вредоносный код в изображениях
        if ($this->isImage($file['type']) && !$this->isValidImage($file['tmp_name'])) {
            $this->addError('Файл содержит недопустимые данные');
            return false;
        }
        
        return true;
    }
    
    private function generateFilename($originalName, $options = []) {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $basename = pathinfo($originalName, PATHINFO_FILENAME);
        
        if ($options['keep_original_name'] ?? false) {
            $filename = $this->sanitizeFilename($basename);
        } else {
            $filename = uniqid() . '_' . time();
        }
        
        // Добавляем префикс если указан
        if (!empty($options['prefix'])) {
            $filename = $options['prefix'] . '_' . $filename;
        }
        
        return $filename . '.' . $extension;
    }
    
    private function sanitizeFilename($filename) {
        // Удаляем опасные символы
        $filename = preg_replace('/[^a-zA-Z0-9а-яА-Я\-_\.]/', '_', $filename);
        $filename = preg_replace('/_{2,}/', '_', $filename);
        return trim($filename, '_');
    }
    
    private function isValidMimeType($mimeType, $extension) {
        $mimeTypes = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'txt' => ['text/plain'],
            'csv' => ['text/csv', 'application/csv'],
            'zip' => ['application/zip'],
            'mp4' => ['video/mp4'],
            'mp3' => ['audio/mpeg']
        ];
        
        return isset($mimeTypes[$extension]) && in_array($mimeType, $mimeTypes[$extension]);
    }
    
    private function isImage($mimeType) {
        return strpos($mimeType, 'image/') === 0;
    }
    
    private function isValidImage($filepath) {
        $imageInfo = @getimagesize($filepath);
        return $imageInfo !== false;
    }
    
    private function resizeImage($filepath, $options) {
        $maxWidth = $options['width'] ?? 800;
        $maxHeight = $options['height'] ?? 600;
        $quality = $options['quality'] ?? 90;
        
        $imageInfo = getimagesize($filepath);
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $type = $imageInfo[2];
        
        // Проверяем, нужно ли изменять размер
        if ($width <= $maxWidth && $height <= $maxHeight) {
            return;
        }
        
        // Вычисляем новые размеры с сохранением пропорций
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newWidth = intval($width * $ratio);
        $newHeight = intval($height * $ratio);
        
        // Создаем изображение из файла
        switch ($type) {
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($filepath);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($filepath);
                break;
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($filepath);
                break;
            default:
                return;
        }
        
        // Создаем новое изображение
        $destination = imagecreatetruecolor($newWidth, $newHeight);
        
        // Сохраняем прозрачность для PNG и GIF
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
            imagealphablending($destination, false);
            imagesavealpha($destination, true);
            $transparent = imagecolorallocatealpha($destination, 255, 255, 255, 127);
            imagefilledrectangle($destination, 0, 0, $newWidth, $newHeight, $transparent);
        }
        
        // Изменяем размер
        imagecopyresampled($destination, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // Сохраняем файл
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($destination, $filepath, $quality);
                break;
            case IMAGETYPE_PNG:
                imagepng($destination, $filepath, 9 - intval($quality / 10));
                break;
            case IMAGETYPE_GIF:
                imagegif($destination, $filepath);
                break;
        }
        
        // Освобождаем память
        imagedestroy($source);
        imagedestroy($destination);
    }
    
    private function reArrayFiles($filePost) {
        $fileArray = [];
        $fileCount = count($filePost['name']);
        $fileKeys = array_keys($filePost);
        
        for ($i = 0; $i < $fileCount; $i++) {
            foreach ($fileKeys as $key) {
                $fileArray[$i][$key] = $filePost[$key][$i];
            }
        }
        
        return $fileArray;
    }
    
    private function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                return 'Файл превышает максимально допустимый размер';
            case UPLOAD_ERR_FORM_SIZE:
                return 'Файл превышает размер, указанный в форме';
            case UPLOAD_ERR_PARTIAL:
                return 'Файл был загружен частично';
            case UPLOAD_ERR_NO_FILE:
                return 'Файл не был загружен';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Отсутствует временная папка';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Ошибка записи файла на диск';
            case UPLOAD_ERR_EXTENSION:
                return 'Загрузка остановлена расширением';
            default:
                return 'Неизвестная ошибка загрузки';
        }
    }
    
    private function getFileUrl($filepath) {
        // Преобразуем путь к файлу в URL
        $relativePath = str_replace($_SERVER['DOCUMENT_ROOT'], '', $filepath);
        return rtrim($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'], '/') . '/' . ltrim($relativePath, '/');
    }
    
    private function formatBytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    private function addError($message) {
        $this->errors[] = $message;
    }
    
    public function getErrors() {
        return $this->errors;
    }
    
    public function hasErrors() {
        return !empty($this->errors);
    }
    
    public function deleteFile($filepath) {
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    }
    
    public function getFileInfo($filepath) {
        if (!file_exists($filepath)) {
            return false;
        }
        
        return [
            'size' => filesize($filepath),
            'type' => mime_content_type($filepath),
            'modified' => filemtime($filepath),
            'url' => $this->getFileUrl($filepath)
        ];
    }
    
    // Создание миниатюр
    public function createThumbnail($sourceFile, $thumbnailPath, $width = 150, $height = 150) {
        $imageInfo = getimagesize($sourceFile);
        
        if (!$imageInfo) {
            return false;
        }
        
        $sourceWidth = $imageInfo[0];
        $sourceHeight = $imageInfo[1];
        $type = $imageInfo[2];
        
        // Создаем исходное изображение
        switch ($type) {
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($sourceFile);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($sourceFile);
                break;
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($sourceFile);
                break;
            default:
                return false;
        }
        
        // Вычисляем размеры для центрированного кадрирования
        $sourceRatio = $sourceWidth / $sourceHeight;
        $thumbRatio = $width / $height;
        
        if ($sourceRatio > $thumbRatio) {
            // Исходное изображение шире
            $tempHeight = $sourceHeight;
            $tempWidth = $sourceHeight * $thumbRatio;
            $sourceX = ($sourceWidth - $tempWidth) / 2;
            $sourceY = 0;
        } else {
            // Исходное изображение выше
            $tempWidth = $sourceWidth;
            $tempHeight = $sourceWidth / $thumbRatio;
            $sourceX = 0;
            $sourceY = ($sourceHeight - $tempHeight) / 2;
        }
        
        // Создаем миниатюру
        $thumbnail = imagecreatetruecolor($width, $height);
        
        // Сохраняем прозрачность
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            $transparent = imagecolorallocatealpha($thumbnail, 255, 255, 255, 127);
            imagefilledrectangle($thumbnail, 0, 0, $width, $height, $transparent);
        }
        
        // Копируем и изменяем размер
        imagecopyresampled($thumbnail, $source, 0, 0, $sourceX, $sourceY, $width, $height, $tempWidth, $tempHeight);
        
        // Создаем директорию для миниатюры
        $thumbnailDir = dirname($thumbnailPath);
        if (!is_dir($thumbnailDir)) {
            mkdir($thumbnailDir, 0755, true);
        }
        
        // Сохраняем миниатюру
        $success = false;
        switch ($type) {
            case IMAGETYPE_JPEG:
                $success = imagejpeg($thumbnail, $thumbnailPath, 90);
                break;
            case IMAGETYPE_PNG:
                $success = imagepng($thumbnail, $thumbnailPath);
                break;
            case IMAGETYPE_GIF:
                $success = imagegif($thumbnail, $thumbnailPath);
                break;
        }
        
        // Освобождаем память
        imagedestroy($source);
        imagedestroy($thumbnail);
        
        return $success;
    }
    
    // Водяной знак
    public function addWatermark($sourceFile, $watermarkFile, $position = 'bottom-right', $opacity = 50) {
        $sourceInfo = getimagesize($sourceFile);
        $watermarkInfo = getimagesize($watermarkFile);
        
        if (!$sourceInfo || !$watermarkInfo) {
            return false;
        }
        
        // Создаем исходное изображение
        $source = $this->createImageFromFile($sourceFile, $sourceInfo[2]);
        $watermark = $this->createImageFromFile($watermarkFile, $watermarkInfo[2]);
        
        if (!$source || !$watermark) {
            return false;
        }
        
        $sourceWidth = $sourceInfo[0];
        $sourceHeight = $sourceInfo[1];
        $watermarkWidth = $watermarkInfo[0];
        $watermarkHeight = $watermarkInfo[1];
        
        // Определяем позицию водяного знака
        switch ($position) {
            case 'top-left':
                $x = 10;
                $y = 10;
                break;
            case 'top-right':
                $x = $sourceWidth - $watermarkWidth - 10;
                $y = 10;
                break;
            case 'bottom-left':
                $x = 10;
                $y = $sourceHeight - $watermarkHeight - 10;
                break;
            case 'bottom-right':
            default:
                $x = $sourceWidth - $watermarkWidth - 10;
                $y = $sourceHeight - $watermarkHeight - 10;
                break;
            case 'center':
                $x = ($sourceWidth - $watermarkWidth) / 2;
                $y = ($sourceHeight - $watermarkHeight) / 2;
                break;
        }
        
        // Применяем водяной знак
        imagecopymerge($source, $watermark, $x, $y, 0, 0, $watermarkWidth, $watermarkHeight, $opacity);
        
        // Сохраняем результат
        $success = $this->saveImage($source, $sourceFile, $sourceInfo[2]);
        
        // Освобождаем память
        imagedestroy($source);
        imagedestroy($watermark);
        
        return $success;
    }
    
    private function createImageFromFile($filepath, $type) {
        switch ($type) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($filepath);
            case IMAGETYPE_PNG:
                return imagecreatefrompng($filepath);
            case IMAGETYPE_GIF:
                return imagecreatefromgif($filepath);
            default:
                return false;
        }
    }
    
    private function saveImage($image, $filepath, $type, $quality = 90) {
        switch ($type) {
            case IMAGETYPE_JPEG:
                return imagejpeg($image, $filepath, $quality);
            case IMAGETYPE_PNG:
                return imagepng($image, $filepath);
            case IMAGETYPE_GIF:
                return imagegif($image, $filepath);
            default:
                return false;
        }
    }
}
?>