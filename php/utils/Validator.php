<?php

class Validator {
    private $errors = [];
    private $data = [];
    
    public function __construct($data = []) {
        $this->data = $data;
    }
    
    public function validate($field, $rules) {
        $value = $this->data[$field] ?? null;
        $rules = is_string($rules) ? explode('|', $rules) : $rules;
        
        foreach ($rules as $rule) {
            $this->applyRule($field, $value, $rule);
        }
        
        return $this;
    }
    
    private function applyRule($field, $value, $rule) {
        $ruleName = $rule;
        $parameter = null;
        
        if (strpos($rule, ':') !== false) {
            list($ruleName, $parameter) = explode(':', $rule, 2);
        }
        
        switch ($ruleName) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    $this->addError($field, 'Поле обязательно для заполнения');
                }
                break;
                
            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, 'Некорректный email адрес');
                }
                break;
                
            case 'min':
                if (!empty($value) && strlen($value) < intval($parameter)) {
                    $this->addError($field, "Минимальная длина: $parameter символов");
                }
                break;
                
            case 'max':
                if (!empty($value) && strlen($value) > intval($parameter)) {
                    $this->addError($field, "Максимальная длина: $parameter символов");
                }
                break;
                
            case 'numeric':
                if (!empty($value) && !is_numeric($value)) {
                    $this->addError($field, 'Поле должно быть числом');
                }
                break;
                
            case 'integer':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, 'Поле должно быть целым числом');
                }
                break;
                
            case 'alpha':
                if (!empty($value) && !preg_match('/^[a-zA-Zа-яА-Я]+$/u', $value)) {
                    $this->addError($field, 'Поле может содержать только буквы');
                }
                break;
                
            case 'alphanumeric':
                if (!empty($value) && !preg_match('/^[a-zA-Z0-9а-яА-Я]+$/u', $value)) {
                    $this->addError($field, 'Поле может содержать только буквы и цифры');
                }
                break;
                
            case 'url':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, 'Некорректный URL');
                }
                break;
                
            case 'date':
                if (!empty($value) && !strtotime($value)) {
                    $this->addError($field, 'Некорректная дата');
                }
                break;
                
            case 'regex':
                if (!empty($value) && !preg_match($parameter, $value)) {
                    $this->addError($field, 'Поле не соответствует формату');
                }
                break;
                
            case 'in':
                $allowedValues = explode(',', $parameter);
                if (!empty($value) && !in_array($value, $allowedValues)) {
                    $this->addError($field, 'Недопустимое значение');
                }
                break;
                
            case 'confirmed':
                $confirmField = $this->data[$field . '_confirmation'] ?? null;
                if ($value !== $confirmField) {
                    $this->addError($field, 'Поля не совпадают');
                }
                break;
                
            case 'unique':
                if (!empty($value) && !$this->isUnique($parameter, $field, $value)) {
                    $this->addError($field, 'Значение уже существует');
                }
                break;
                
            case 'exists':
                if (!empty($value) && !$this->exists($parameter, $field, $value)) {
                    $this->addError($field, 'Значение не найдено');
                }
                break;
                
            case 'password':
                if (!empty($value) && !$this->isValidPassword($value)) {
                    $this->addError($field, 'Пароль должен содержать минимум 8 символов, включая заглавные и строчные буквы, цифры');
                }
                break;
                
            case 'phone':
                if (!empty($value) && !$this->isValidPhone($value)) {
                    $this->addError($field, 'Некорректный номер телефона');
                }
                break;
                
            case 'json':
                if (!empty($value) && json_decode($value) === null && json_last_error() !== JSON_ERROR_NONE) {
                    $this->addError($field, 'Некорректный JSON');
                }
                break;
                
            case 'file':
                if (!empty($value) && !$this->isValidFile($value, $parameter)) {
                    $this->addError($field, 'Некорректный файл');
                }
                break;
                
            case 'image':
                if (!empty($value) && !$this->isValidImage($value)) {
                    $this->addError($field, 'Файл должен быть изображением');
                }
                break;
        }
    }
    
    private function addError($field, $message) {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
    
    private function isUnique($table, $field, $value) {
        try {
            $db = Database::getInstance();
            $result = $db->fetch("SELECT COUNT(*) as count FROM $table WHERE $field = :value", ['value' => $value]);
            return $result['count'] == 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function exists($table, $field, $value) {
        try {
            $db = Database::getInstance();
            $result = $db->fetch("SELECT COUNT(*) as count FROM $table WHERE $field = :value", ['value' => $value]);
            return $result['count'] > 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function isValidPassword($password) {
        // Минимум 8 символов, хотя бы одна заглавная, одна строчная буква и одна цифра
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/', $password);
    }
    
    private function isValidPhone($phone) {
        // Российский формат телефона
        return preg_match('/^(\+7|8)?[\s\-]?$?[489][0-9]{2}$?[\s\-]?[0-9]{3}[\s\-]?[0-9]{2}[\s\-]?[0-9]{2}$/', $phone);
    }
    
    private function isValidFile($file, $extensions = null) {
        if (!isset($_FILES[$file]) || $_FILES[$file]['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        if ($extensions) {
            $allowedExtensions = explode(',', $extensions);
            $fileExtension = strtolower(pathinfo($_FILES[$file]['name'], PATHINFO_EXTENSION));
            
            if (!in_array($fileExtension, $allowedExtensions)) {
                return false;
            }
        }
        
        return true;
    }
    
    private function isValidImage($file) {
        if (!isset($_FILES[$file]) || $_FILES[$file]['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        return in_array($_FILES[$file]['type'], $allowedTypes);
    }
    
    public function fails() {
        return !empty($this->errors);
    }
    
    public function passes() {
        return empty($this->errors);
    }
    
    public function getErrors() {
        return $this->errors;
    }
    
    public function getFirstError($field = null) {
        if ($field) {
            return isset($this->errors[$field]) ? $this->errors[$field][0] : null;
        }
        
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0];
        }
        
        return null;
    }
    
    public function getAllErrors() {
        $allErrors = [];
        foreach ($this->errors as $field => $fieldErrors) {
            $allErrors = array_merge($allErrors, $fieldErrors);
        }
        return $allErrors;
    }
    
    // Статические методы для быстрой валидации
    public static function email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public static function url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    public static function phone($phone) {
        return preg_match('/^(\+7|8)?[\s\-]?$?[489][0-9]{2}$?[\s\-]?[0-9]{3}[\s\-]?[0-9]{2}[\s\-]?[0-9]{2}$/', $phone);
    }
    
    public static function password($password) {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/', $password);
    }
    
    public static function required($value) {
        return !empty($value) || $value === '0';
    }
}
?>