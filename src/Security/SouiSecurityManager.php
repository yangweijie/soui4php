<?php

declare(strict_types=1);

namespace SOUI4PHP\Security;

use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Exceptions\SouiException;
use SOUI4PHP\Exceptions\SouiRuntimeException;

/**
 * SOUI 安全管理器
 * 
 * 负责输入验证、路径检查、资源限制和安全审计
 */
class SouiSecurityManager
{
    private static ?self $instance = null;
    private SouiFFI $ffi;
    
    /**
     * 安全配置
     * @var array<string, mixed>
     */
    private array $config = [
        'max_file_size' => 10 * 1024 * 1024, // 10MB
        'allowed_file_extensions' => ['png', 'jpg', 'jpeg', 'gif', 'bmp', 'ico', 'xml', 'css', 'ttf', 'otf'],
        'blocked_file_patterns' => ['*.exe', '*.dll', '*.so', '*.dylib', '*.bat', '*.cmd', '*.sh'],
        'max_path_length' => 260,
        'allowed_schemes' => ['file', 'http', 'https'],
        'enable_path_validation' => true,
        'enable_input_sanitization' => true,
        'enable_resource_limits' => true,
        'max_memory_usage' => 100 * 1024 * 1024, // 100MB
        'max_execution_time' => 30, // 秒
        'enable_security_audit' => true
    ];
    
    /**
     * 资源限制
     * @var array<string, mixed>
     */
    private array $resourceLimits = [
        'max_windows' => 10,
        'max_widgets_per_window' => 100,
        'max_timers' => 50,
        'max_event_handlers' => 200,
        'max_loaded_resources' => 100,
        'max_concurrent_operations' => 5
    ];
    
    /**
     * 当前资源使用情况
     * @var array<string, int>
     */
    private array $resourceUsage = [
        'windows' => 0,
        'widgets' => 0,
        'timers' => 0,
        'event_handlers' => 0,
        'loaded_resources' => 0,
        'concurrent_operations' => 0
    ];
    
    /**
     * 安全审计日志
     * @var array<string, mixed>
     */
    private array $auditLog = [];
    
    /**
     * 可信路径列表
     * @var array<string>
     */
    private array $trustedPaths = [];
    
    private function __construct()
    {
        $this->ffi = SouiFFI::getInstance();
        $this->initializeTrustedPaths();
    }
    
    /**
     * 获取单例实例
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }
    
    /**
     * 设置配置
     * 
     * @param array<string, mixed> $config 配置数组
     */
    public function setConfig(array $config): void
    {
        $this->config = array_merge($this->config, $config);
    }
    
    /**
     * 设置资源限制
     * 
     * @param array<string, mixed> $limits 限制数组
     */
    public function setResourceLimits(array $limits): void
    {
        $this->resourceLimits = array_merge($this->resourceLimits, $limits);
    }
    
    /**
     * 验证文件路径
     * 
     * @param string $path 文件路径
     * @return bool 是否有效
     */
    public function validateFilePath(string $path): bool
    {
        if (!$this->config['enable_path_validation']) {
            return true;
        }
        
        // 检查路径长度
        if (strlen($path) > $this->config['max_path_length']) {
            $this->logSecurityEvent('path_validation_failed', ['path' => $path, 'reason' => 'path_too_long']);
            return false;
        }
        
        // 检查路径遍历攻击
        if (str_contains($path, '..') || str_contains($path, '\\\\')) {
            $this->logSecurityEvent('path_validation_failed', ['path' => $path, 'reason' => 'path_traversal']);
            return false;
        }
        
        // 检查危险字符
        $dangerousChars = ['<', '>', ':', '"', '|', '?', '*'];
        foreach ($dangerousChars as $char) {
            if (str_contains($path, $char)) {
                $this->logSecurityEvent('path_validation_failed', ['path' => $path, 'reason' => 'dangerous_char', 'char' => $char]);
                return false;
            }
        }
        
        // 检查文件扩展名
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension && !in_array($extension, $this->config['allowed_file_extensions'])) {
            $this->logSecurityEvent('path_validation_failed', ['path' => $path, 'reason' => 'invalid_extension', 'extension' => $extension]);
            return false;
        }
        
        // 检查文件模式
        foreach ($this->config['blocked_file_patterns'] as $pattern) {
            if (fnmatch($pattern, basename($path))) {
                $this->logSecurityEvent('path_validation_failed', ['path' => $path, 'reason' => 'blocked_pattern', 'pattern' => $pattern]);
                return false;
            }
        }
        
        // 检查是否为可信路径
        if (!$this->isTrustedPath($path)) {
            $this->logSecurityEvent('path_validation_failed', ['path' => $path, 'reason' => 'untrusted_path']);
            return false;
        }
        
        return true;
    }
    
    /**
     * 验证输入数据
     * 
     * @param mixed $input 输入数据
     * @param array<string, mixed> $rules 验证规则
     * @return bool 是否有效
     */
    public function validateInput($input, array $rules): bool
    {
        if (!$this->config['enable_input_sanitization']) {
            return true;
        }
        
        try {
            // 检查数据类型
            if (isset($rules['type'])) {
                switch ($rules['type']) {
                    case 'string':
                        if (!is_string($input)) {
                            return false;
                        }
                        break;
                    case 'int':
                        if (!is_int($input)) {
                            return false;
                        }
                        break;
                    case 'float':
                        if (!is_float($input)) {
                            return false;
                        }
                        break;
                    case 'bool':
                        if (!is_bool($input)) {
                            return false;
                        }
                        break;
                    case 'array':
                        if (!is_array($input)) {
                            return false;
                        }
                        break;
                }
            }
            
            // 检查字符串长度
            if (is_string($input) && isset($rules['max_length'])) {
                if (strlen($input) > $rules['max_length']) {
                    $this->logSecurityEvent('input_validation_failed', ['reason' => 'string_too_long', 'length' => strlen($input)]);
                    return false;
                }
            }
            
            // 检查数值范围
            if (is_numeric($input)) {
                if (isset($rules['min']) && $input < $rules['min']) {
                    $this->logSecurityEvent('input_validation_failed', ['reason' => 'value_too_small', 'value' => $input]);
                    return false;
                }
                if (isset($rules['max']) && $input > $rules['max']) {
                    $this->logSecurityEvent('input_validation_failed', ['reason' => 'value_too_large', 'value' => $input]);
                    return false;
                }
            }
            
            // 检查正则表达式
            if (isset($rules['pattern']) && is_string($input)) {
                if (!preg_match($rules['pattern'], $input)) {
                    $this->logSecurityEvent('input_validation_failed', ['reason' => 'pattern_mismatch', 'input' => $input]);
                    return false;
                }
            }
            
            // 检查允许的值
            if (isset($rules['allowed_values']) && is_array($rules['allowed_values'])) {
                if (!in_array($input, $rules['allowed_values'], true)) {
                    $this->logSecurityEvent('input_validation_failed', ['reason' => 'value_not_allowed', 'value' => $input]);
                    return false;
                }
            }
            
            // 清理危险内容
            if (is_string($input)) {
                $input = $this->sanitizeInput($input);
            }
            
            return true;
            
        } catch (\Exception $e) {
            $this->logSecurityEvent('input_validation_error', ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * 清理输入数据
     * 
     * @param string $input 输入字符串
     * @return string 清理后的字符串
     */
    public function sanitizeInput(string $input): string
    {
        // 移除控制字符
        $input = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $input);
        
        // 转义 HTML 特殊字符
        $input = htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // 移除潜在的脚本标签
        $input = preg_replace('/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi', '', $input);
        
        return $input;
    }
    
    /**
     * 检查资源限制
     * 
     * @param string $resourceType 资源类型
     * @param int $count 请求数量
     * @return bool 是否允许
     */
    public function checkResourceLimit(string $resourceType, int $count = 1): bool
    {
        if (!$this->config['enable_resource_limits']) {
            return true;
        }
        
        if (!isset($this->resourceLimits[$resourceType])) {
            return false;
        }
        
        $currentUsage = $this->resourceUsage[$resourceType] ?? 0;
        $limit = $this->resourceLimits[$resourceType];
        
        if ($currentUsage + $count > $limit) {
            $this->logSecurityEvent('resource_limit_exceeded', [
                'resource_type' => $resourceType,
                'current_usage' => $currentUsage,
                'requested' => $count,
                'limit' => $limit
            ]);
            return false;
        }
        
        return true;
    }
    
    /**
     * 分配资源
     * 
     * @param string $resourceType 资源类型
     * @param int $count 数量
     * @return bool 是否成功
     */
    public function allocateResource(string $resourceType, int $count = 1): bool
    {
        if (!$this->checkResourceLimit($resourceType, $count)) {
            return false;
        }
        
        $this->resourceUsage[$resourceType] = ($this->resourceUsage[$resourceType] ?? 0) + $count;
        
        $this->logSecurityEvent('resource_allocated', [
            'resource_type' => $resourceType,
            'count' => $count,
            'total_usage' => $this->resourceUsage[$resourceType]
        ]);
        
        return true;
    }
    
    /**
     * 释放资源
     * 
     * @param string $resourceType 资源类型
     * @param int $count 数量
     * @return bool 是否成功
     */
    public function releaseResource(string $resourceType, int $count = 1): bool
    {
        if (!isset($this->resourceUsage[$resourceType])) {
            return false;
        }
        
        $this->resourceUsage[$resourceType] = max(0, $this->resourceUsage[$resourceType] - $count);
        
        $this->logSecurityEvent('resource_released', [
            'resource_type' => $resourceType,
            'count' => $count,
            'total_usage' => $this->resourceUsage[$resourceType]
        ]);
        
        return true;
    }
    
    /**
     * 获取资源使用情况
     * 
     * @return array<string, mixed> 资源使用情况
     */
    public function getResourceUsage(): array
    {
        return [
            'usage' => $this->resourceUsage,
            'limits' => $this->resourceLimits,
            'utilization' => array_map(function($usage, $limit) {
                return $limit > 0 ? ($usage / $limit) * 100 : 0;
            }, $this->resourceUsage, $this->resourceLimits)
        ];
    }
    
    /**
     * 检查内存使用
     * 
     * @return bool 是否在限制内
     */
    public function checkMemoryUsage(): bool
    {
        $currentMemory = memory_get_usage(true);
        
        if ($currentMemory > $this->config['max_memory_usage']) {
            $this->logSecurityEvent('memory_limit_exceeded', [
                'current_usage' => $currentMemory,
                'limit' => $this->config['max_memory_usage']
            ]);
            return false;
        }
        
        return true;
    }
    
    /**
     * 检查执行时间
     * 
     * @param float $startTime 开始时间
     * @return bool 是否在限制内
     */
    public function checkExecutionTime(float $startTime): bool
    {
        $elapsedTime = microtime(true) - $startTime;
        
        if ($elapsedTime > $this->config['max_execution_time']) {
            $this->logSecurityEvent('execution_time_exceeded', [
                'elapsed_time' => $elapsedTime,
                'limit' => $this->config['max_execution_time']
            ]);
            return false;
        }
        
        return true;
    }
    
    /**
     * 验证 URL
     * 
     * @param string $url URL 字符串
     * @return bool 是否有效
     */
    public function validateUrl(string $url): bool
    {
        $parsedUrl = parse_url($url);
        
        if ($parsedUrl === false) {
            $this->logSecurityEvent('url_validation_failed', ['url' => $url, 'reason' => 'invalid_format']);
            return false;
        }
        
        // 检查协议
        if (!isset($parsedUrl['scheme']) || !in_array($parsedUrl['scheme'], $this->config['allowed_schemes'])) {
            $this->logSecurityEvent('url_validation_failed', ['url' => $url, 'reason' => 'invalid_scheme']);
            return false;
        }
        
        // 检查主机名
        if (!isset($parsedUrl['host'])) {
            $this->logSecurityEvent('url_validation_failed', ['url' => $url, 'reason' => 'missing_host']);
            return false;
        }
        
        // 检查本地主机地址
        $host = $parsedUrl['host'];
        if (in_array($host, ['localhost', '127.0.0.1', '::1']) || str_starts_with($host, '192.168.') || str_starts_with($host, '10.')) {
            $this->logSecurityEvent('url_validation_failed', ['url' => $url, 'reason' => 'private_address']);
            return false;
        }
        
        return true;
    }
    
    /**
     * 初始化可信路径
     */
    private function initializeTrustedPaths(): void
    {
        // 添加当前工作目录
        $this->trustedPaths[] = getcwd();
        
        // 添加系统临时目录
        $this->trustedPaths[] = sys_get_temp_dir();
        
        // 添加用户主目录
        $homeDir = getenv('HOME') ?: getenv('USERPROFILE');
        if ($homeDir) {
            $this->trustedPaths[] = $homeDir;
        }
    }
    
    /**
     * 检查是否为可信路径
     * 
     * @param string $path 路径
     * @return bool 是否可信
     */
    private function isTrustedPath(string $path): bool
    {
        $realPath = realpath($path);
        
        if ($realPath === false) {
            return false;
        }
        
        foreach ($this->trustedPaths as $trustedPath) {
            if (str_starts_with($realPath, realpath($trustedPath))) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * 添加可信路径
     * 
     * @param string $path 路径
     * @return bool 是否成功添加
     */
    public function addTrustedPath(string $path): bool
    {
        $realPath = realpath($path);
        
        if ($realPath === false || !is_dir($realPath)) {
            return false;
        }
        
        if (!in_array($realPath, $this->trustedPaths)) {
            $this->trustedPaths[] = $realPath;
        }
        
        return true;
    }
    
    /**
     * 记录安全事件
     * 
     * @param string $eventType 事件类型
     * @param array<string, mixed> $data 事件数据
     */
    private function logSecurityEvent(string $eventType, array $data): void
    {
        if (!$this->config['enable_security_audit']) {
            return;
        }
        
        $event = [
            'type' => $eventType,
            'timestamp' => microtime(true),
            'data' => $data,
            'stack_trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
        ];
        
        $this->auditLog[] = $event;
        
        // 限制日志大小
        if (count($this->auditLog) > 1000) {
            array_shift($this->auditLog);
        }
        
        // 记录到系统日志
        error_log("SOUI Security Event: {$eventType} - " . json_encode($data));
    }
    
    /**
     * 获取安全审计日志
     * 
     * @param string|null $eventType 事件类型过滤
     * @param int $limit 限制数量
     * @return array<string, mixed> 审计日志
     */
    public function getAuditLog(?string $eventType = null, int $limit = 100): array
    {
        $log = $this->auditLog;
        
        if ($eventType) {
            $log = array_filter($log, function($event) use ($eventType) {
                return $event['type'] === $eventType;
            });
        }
        
        return array_slice($log, -$limit);
    }
    
    /**
     * 清除安全审计日志
     */
    public function clearAuditLog(): void
    {
        $this->auditLog = [];
    }
    
    /**
     * 获取安全统计信息
     * 
     * @return array<string, mixed> 统计信息
     */
    public function getSecurityStatistics(): array
    {
        $eventCounts = [];
        
        foreach ($this->auditLog as $event) {
            $type = $event['type'];
            $eventCounts[$type] = ($eventCounts[$type] ?? 0) + 1;
        }
        
        return [
            'total_events' => count($this->auditLog),
            'event_types' => $eventCounts,
            'resource_usage' => $this->getResourceUsage(),
            'trusted_paths' => $this->trustedPaths,
            'config' => $this->config
        ];
    }
    
    /**
     * 生成安全报告
     * 
     * @return string 安全报告
     */
    public function generateSecurityReport(): string
    {
        $stats = $this->getSecurityStatistics();
        
        $report = "=== SOUI 安全报告 ===\n";
        $report .= "生成时间: " . date('Y-m-d H:i:s') . "\n\n";
        
        $report .= "审计统计:\n";
        $report .= "- 总事件数: {$stats['total_events']}\n";
        $report .= "- 事件类型:\n";
        
        foreach ($stats['event_types'] as $type => $count) {
            $report .= "  - {$type}: {$count}\n";
        }
        
        $report .= "\n资源使用情况:\n";
        foreach ($stats['resource_usage']['usage'] as $type => $usage) {
            $limit = $stats['resource_usage']['limits'][$type];
            $utilization = $stats['resource_usage']['utilization'][$type];
            $report .= "- {$type}: {$usage}/{$limit} ({$utilization:.1f}%)\n";
        }
        
        $report .= "\n可信路径:\n";
        foreach ($stats['trusted_paths'] as $path) {
            $report .= "- {$path}\n";
        }
        
        $report .= "\n配置信息:\n";
        $report .= "- 路径验证: " . ($this->config['enable_path_validation'] ? '启用' : '禁用') . "\n";
        $report .= "- 输入清理: " . ($this->config['enable_input_sanitization'] ? '启用' : '禁用') . "\n";
        $report .= "- 资源限制: " . ($this->config['enable_resource_limits'] ? '启用' : '禁用') . "\n";
        $report .= "- 安全审计: " . ($this->config['enable_security_audit'] ? '启用' : '禁用') . "\n";
        
        return $report;
    }
}
