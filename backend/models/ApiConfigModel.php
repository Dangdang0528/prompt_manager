<?php
/**
 * API配置模型类
 */

// 检查并加载依赖
if (!class_exists('BaseModel', false)) {
    require_once __DIR__ . '/BaseModel.php';
}

class ApiConfigModel extends BaseModel {
    protected $table = 'api_configs';
    
    public function getAllConfigs(): array {
        $configs = $this->getAll();
        $result = [];
        
        foreach ($configs as $config) {
            $value = $config['config_value'];
            $decoded = json_decode($value, true);
            
            if (json_last_error() === JSON_ERROR_NONE) {
                $result[$config['config_key']] = $decoded;
            } else {
                $result[$config['config_key']] = $value;
            }
        }
        
        return $result;
    }
    
    public function getConfig(string $key) {
        $sql = "SELECT config_value FROM {$this->table} WHERE config_key = ?";
        $result = $this->db->queryOne($sql, [$key]);
        
        if (!$result) {
            return null;
        }
        
        $value = $result['config_value'];
        $decoded = json_decode($value, true);
        
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }
    
    public function setConfig(string $key, $value): void {
        $encodedValue = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
        
        $existing = $this->getConfig($key);
        
        if ($existing !== null) {
            $this->db->execute(
                "UPDATE {$this->table} SET config_value = ?, updated_at = CURRENT_TIMESTAMP WHERE config_key = ?",
                [$encodedValue, $key]
            );
        } else {
            $data = [
                'id' => $this->db->generateId(),
                'config_key' => $key,
                'config_value' => $encodedValue
            ];
            $this->insert($data);
        }
    }
    
    public function setConfigs(array $configs): void {
        foreach ($configs as $key => $value) {
            $this->setConfig($key, $value);
        }
    }
    
    public function deleteConfig(string $key): bool {
        $sql = "DELETE FROM {$this->table} WHERE config_key = ?";
        return $this->db->execute($sql, [$key]) > 0;
    }
}
