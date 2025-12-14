<?php

class Logger {
    private $logPath;
    private $maxFileSize;
    private $maxFiles;
    
    public function __construct($logPath = null) {
        try {
            $config = require __DIR__ . '/../config/config.php';
            
            // Безопасное получение настроек логирования
            $loggingConfig = $config['logging'] ?? [];
            
            $this->logPath = $logPath ?: ($loggingConfig['path'] ?? __DIR__ . '/../logs');
            $this->maxFileSize = $loggingConfig['max_file_size'] ?? 10485760; // 10MB
            $this->maxFiles = $loggingConfig['max_files'] ?? 5;
            
            // Создаем директорию для логов если не существует
            if (!empty($this->logPath) && !is_dir($this->logPath)) {
                if (!mkdir($this->logPath, 0755, true)) {
                    // Fallback к временной папке
                    $this->logPath = sys_get_temp_dir() . '/ai_logs';
                    if (!is_dir($this->logPath)) {
                        mkdir($this->logPath, 0755, true);
                    }
                }
            }
        } catch (Exception $e) {
            // Fallback настройки
            $this->logPath = __DIR__ . '/../logs';
            $this->maxFileSize = 10485760;
            $this->maxFiles = 5;
            
            // Создаем папку логов как fallback
            if (!is_dir($this->logPath)) {
                @mkdir($this->logPath, 0755, true);
            }
            
            error_log("Logger initialization error: " . $e->getMessage());
        }
    }
    
    public function info($message, $context = []) {
        $this->log('INFO', $message, $context);
    }
    
    public function error($message, $context = []) {
        $this->log('ERROR', $message, $context);
    }
    
    public function warning($message, $context = []) {
        $this->log('WARNING', $message, $context);
    }
    
    public function debug($message, $context = []) {
        $this->log('DEBUG', $message, $context);
    }
    
    public function auth($message, $context = []) {
        $this->log('AUTH', $message, $context, 'auth.log');
    }
    
    public function security($message, $context = []) {
        $this->log('SECURITY', $message, $context, 'security.log');
    }
    
    public function api($message, $context = []) {
        $this->log('API', $message, $context, 'api.log');
    }
    
    private function log($level, $message, $context = [], $filename = 'app.log') {
        try {
            // Проверяем что путь к логам корректный
            if (empty($this->logPath) || !is_dir($this->logPath)) {
                error_log("[$level] $message " . json_encode($context));
                return;
            }
            
            $logFile = $this->logPath . DIRECTORY_SEPARATOR . $filename;
            
            // Ротация логов
            $this->rotateLogsIfNeeded($logFile);
            
            $timestamp = date('Y-m-d H:i:s');
            $contextString = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
            
            $logEntry = sprintf(
                "[%s] %s: %s %s\n",
                $timestamp,
                $level,
                $message,
                $contextString
            );
            
            // Пытаемся записать в файл
            if (!file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX)) {
                // Fallback к error_log
                error_log("[$level] $message " . $contextString);
            }
            
        } catch (Exception $e) {
            error_log("Logger error: " . $e->getMessage() . " | Original: [$level] $message");
        }
    }
    
    private function rotateLogsIfNeeded($logFile) {
        try {
            if (!file_exists($logFile) || filesize($logFile) < $this->maxFileSize) {
                return;
            }
            
            // Перемещаем старые файлы
            for ($i = $this->maxFiles - 1; $i > 0; $i--) {
                $oldFile = $logFile . '.' . $i;
                $newFile = $logFile . '.' . ($i + 1);
                
                if (file_exists($oldFile)) {
                    if ($i == $this->maxFiles - 1) {
                        @unlink($oldFile); // Удаляем самый старый файл
                    } else {
                        @rename($oldFile, $newFile);
                    }
                }
            }
            
            // Перемещаем текущий файл
            @rename($logFile, $logFile . '.1');
        } catch (Exception $e) {
            error_log("Log rotation error: " . $e->getMessage());
        }
    }
    
    public function cleanOldLogs($days = 30) {
        try {
            if (empty($this->logPath) || !is_dir($this->logPath)) {
                return;
            }
            
            $files = glob($this->logPath . DIRECTORY_SEPARATOR . '*.log*');
            $cutoff = time() - ($days * 24 * 60 * 60);
            
            foreach ($files as $file) {
                if (filemtime($file) < $cutoff) {
                    @unlink($file);
                }
            }
        } catch (Exception $e) {
            error_log("Clean old logs error: " . $e->getMessage());
        }
    }
    
    public function getLogFiles() {
        if (empty($this->logPath) || !is_dir($this->logPath)) {
            return [];
        }
        return glob($this->logPath . DIRECTORY_SEPARATOR . '*.log*');
    }
    
    public function readLog($filename, $lines = 100) {
        try {
            $logFile = $this->logPath . DIRECTORY_SEPARATOR . $filename;
            
            if (!file_exists($logFile)) {
                return [];
            }
            
            // Используем file() для чтения последних строк
            $allLines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            
            if (count($allLines) <= $lines) {
                return $allLines;
            }
            
            return array_slice($allLines, -$lines);
            
        } catch (Exception $e) {
            error_log("Read log error: " . $e->getMessage());
            return [];
        }
    }
}
?>