<?php

declare(strict_types=1);

namespace SOUI4PHP\Exceptions;

use SOUI4PHP\FFI\SouiFFI;
use Throwable;

/**
 * SOUI 错误处理器
 * 
 * 负责错误处理、恢复、日志记录和调试输出
 */
class SouiErrorHandler
{
    private static ?self $instance = null;
    private SouiFFI $ffi;
    
    /**
     * 错误日志
     * @var array<string, mixed>
     */
    private array $errorLog = [];
    
    /**
     * 调试模式
     */
    private bool $debugMode = false;
    
    /**
     * 错误处理配置
     * @var array<string, mixed>
     */
    private array $config = [
        'max_log_entries' => 1000,
        'log_file' => null,
        'enable_memory_tracking' => true,
        'enable_performance_monitoring' => true,
        'auto_recovery' => true,
        'strict_mode' => false
    ];
    
    /**
     * 内存使用快照
     * @var array<string, mixed>
     */
    private array $memorySnapshots = [];
    
    /**
     * 性能指标
     * @var array<string, mixed>
     */
    private array $performanceMetrics = [
        'start_time' => 0,
        'peak_memory' => 0,
        'function_calls' => [],
        'execution_times' => []
    ];
    
    private function __construct()
    {
        $this->ffi = SouiFFI::getInstance();
        $this->performanceMetrics['start_time'] = microtime(true);
        
        // 设置错误处理器
        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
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
        
        if (isset($config['debug_mode'])) {
            $this->debugMode = $config['debug_mode'];
        }
        
        if (isset($config['log_file']) && $config['log_file']) {
            $this->ensureLogDirectory($config['log_file']);
        }
    }
    
    /**
     * 设置调试模式
     * 
     * @param bool $enabled 是否启用调试模式
     */
    public function setDebugMode(bool $enabled): void
    {
        $this->debugMode = $enabled;
    }
    
    /**
     * 检查是否为调试模式
     * 
     * @return bool
     */
    public function isDebugMode(): bool
    {
        return $this->debugMode;
    }
    
    /**
     * 处理 PHP 错误
     * 
     * @param int $severity 错误级别
     * @param string $message 错误消息
     * @param string $file 错误文件
     * @param int $line 错误行号
     * @return bool 是否继续执行
     */
    public function handleError(int $severity, string $message, string $file, int $line): bool
    {
        // 检查错误报告级别
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $errorType = $this->getErrorType($severity);
        $errorData = [
            'type' => $errorType,
            'severity' => $severity,
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'timestamp' => microtime(true),
            'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)
        ];
        
        $this->logError($errorData);
        
        // 在严格模式下，所有错误都转换为异常
        if ($this->config['strict_mode']) {
            throw new SouiRuntimeException($message, $severity, null, $file, $line);
        }
        
        // 尝试错误恢复
        if ($this->config['auto_recovery']) {
            $this->attemptErrorRecovery($errorData);
        }
        
        return true;
    }
    
    /**
     * 处理异常
     * 
     * @param Throwable $exception 异常对象
     */
    public function handleException(Throwable $exception): void
    {
        $exceptionData = [
            'type' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'code' => $exception->getCode(),
            'timestamp' => microtime(true),
            'trace' => $exception->getTrace(),
            'previous' => $exception->getPrevious()
        ];
        
        $this->logError($exceptionData);
        
        // 在调试模式下显示详细错误信息
        if ($this->debugMode) {
            $this->displayDetailedError($exceptionData);
        } else {
            $this->displayUserFriendlyError($exceptionData);
        }
        
        // 尝试异常恢复
        if ($this->config['auto_recovery']) {
            $this->attemptExceptionRecovery($exceptionData);
        }
    }
    
    /**
     * 处理脚本终止
     */
    public function handleShutdown(): void
    {
        $error = error_get_last();
        
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $this->handleError(
                $error['type'],
                $error['message'],
                $error['file'],
                $error['line']
            );
        }
        
        // 记录最终统计信息
        $this->logFinalStatistics();
        
        // 检查内存泄漏
        if ($this->config['enable_memory_tracking']) {
            $this->checkMemoryLeaks();
        }
    }
    
    /**
     * 记录错误
     * 
     * @param array<string, mixed> $errorData 错误数据
     */
    private function logError(array $errorData): void
    {
        $this->errorLog[] = $errorData;
        
        // 限制日志条目数量
        if (count($this->errorLog) > $this->config['max_log_entries']) {
            array_shift($this->errorLog);
        }
        
        // 写入日志文件
        if ($this->config['log_file']) {
            $this->writeToLogFile($errorData);
        }
        
        // 在调试模式下输出到控制台
        if ($this->debugMode) {
            $this->outputToConsole($errorData);
        }
    }
    
    /**
     * 获取错误类型名称
     * 
     * @param int $severity 错误级别
     * @return string 错误类型
     */
    private function getErrorType(int $severity): string
    {
        return match ($severity) {
            E_ERROR => 'Fatal Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parse Error',
            E_NOTICE => 'Notice',
            E_CORE_ERROR => 'Core Error',
            E_CORE_WARNING => 'Core Warning',
            E_COMPILE_ERROR => 'Compile Error',
            E_COMPILE_WARNING => 'Compile Warning',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_STRICT => 'Strict Notice',
            E_RECOVERABLE_ERROR => 'Recoverable Error',
            E_DEPRECATED => 'Deprecated',
            E_USER_DEPRECATED => 'User Deprecated',
            default => 'Unknown Error'
        };
    }
    
    /**
     * 尝试错误恢复
     * 
     * @param array<string, mixed> $errorData 错误数据
     */
    private function attemptErrorRecovery(array $errorData): void
    {
        // 根据错误类型尝试不同的恢复策略
        switch ($errorData['type']) {
            case 'Warning':
            case 'Notice':
                // 警告和通知通常不需要恢复
                break;
                
            case 'Fatal Error':
            case 'Parse Error':
                // 致命错误无法恢复，记录并终止
                $this->logRecoveryAttempt($errorData, 'failed', 'Fatal error cannot be recovered');
                break;
                
            default:
                // 尝试通用恢复策略
                $this->logRecoveryAttempt($errorData, 'attempted', 'Generic recovery attempted');
                break;
        }
    }
    
    /**
     * 尝试异常恢复
     * 
     * @param array<string, mixed> $exceptionData 异常数据
     */
    private function attemptExceptionRecovery(array $exceptionData): void
    {
        $exceptionClass = $exceptionData['type'];
        
        // 根据异常类型尝试不同的恢复策略
        if (is_a($exceptionClass, SouiException::class, true)) {
            // SOUI 特定异常的恢复策略
            $this->recoverFromSouiException($exceptionData);
        } else {
            // 通用异常恢复策略
            $this->logRecoveryAttempt($exceptionData, 'attempted', 'Generic exception recovery attempted');
        }
    }
    
    /**
     * 从 SOUI 异常中恢复
     * 
     * @param array<string, mixed> $exceptionData 异常数据
     */
    private function recoverFromSouiException(array $exceptionData): void
    {
        $exceptionClass = $exceptionData['type'];
        
        switch ($exceptionClass) {
            case LibraryLoadException::class:
                $this->recoverFromLibraryLoadException($exceptionData);
                break;
                
            case PlatformNotSupportedException::class:
                $this->recoverFromPlatformNotSupportedException($exceptionData);
                break;
                
            case SouiRuntimeException::class:
                $this->recoverFromRuntimeException($exceptionData);
                break;
                
            default:
                $this->logRecoveryAttempt($exceptionData, 'failed', 'Unknown SOUI exception type');
                break;
        }
    }
    
    /**
     * 从库加载异常中恢复
     * 
     * @param array<string, mixed> $exceptionData 异常数据
     */
    private function recoverFromLibraryLoadException(array $exceptionData): void
    {
        // 尝试切换到模拟模式
        if ($this->ffi) {
            $this->ffi->setMockMode(true);
            $this->logRecoveryAttempt($exceptionData, 'success', 'Switched to mock mode');
        } else {
            $this->logRecoveryAttempt($exceptionData, 'failed', 'Cannot switch to mock mode');
        }
    }
    
    /**
     * 从平台不支持异常中恢复
     * 
     * @param array<string, mixed> $exceptionData 异常数据
     */
    private function recoverFromPlatformNotSupportedException(array $exceptionData): void
    {
        // 记录平台信息并尝试通用解决方案
        $platformInfo = [
            'os' => PHP_OS,
            'php_version' => PHP_VERSION,
            'architecture' => php_uname('m')
        ];
        
        $this->logRecoveryAttempt($exceptionData, 'attempted', 'Platform info: ' . json_encode($platformInfo));
    }
    
    /**
     * 从运行时异常中恢复
     * 
     * @param array<string, mixed> $exceptionData 异常数据
     */
    private function recoverFromRuntimeException(array $exceptionData): void
    {
        // 运行时异常通常需要清理状态
        $this->logRecoveryAttempt($exceptionData, 'attempted', 'Runtime exception recovery attempted');
    }
    
    /**
     * 记录恢复尝试
     * 
     * @param array<string, mixed> $errorData 错误数据
     * @param string $result 恢复结果
     * @param string $message 恢复消息
     */
    private function logRecoveryAttempt(array $errorData, string $result, string $message): void
    {
        $recoveryData = [
            'original_error' => $errorData,
            'recovery_result' => $result,
            'recovery_message' => $message,
            'timestamp' => microtime(true)
        ];
        
        $this->errorLog[] = [
            'type' => 'Recovery Attempt',
            'data' => $recoveryData,
            'timestamp' => microtime(true)
        ];
    }
    
    /**
     * 显示详细错误信息
     * 
     * @param array<string, mixed> $exceptionData 异常数据
     */
    private function displayDetailedError(array $exceptionData): void
    {
        echo "\n=== SOUI 错误详情 ===\n";
        echo "类型: {$exceptionData['type']}\n";
        echo "消息: {$exceptionData['message']}\n";
        echo "文件: {$exceptionData['file']}\n";
        echo "行号: {$exceptionData['line']}\n";
        echo "时间: " . date('Y-m-d H:i:s', (int) $exceptionData['timestamp']) . "\n";
        
        if (!empty($exceptionData['trace'])) {
            echo "\n调用栈:\n";
            foreach ($exceptionData['trace'] as $i => $trace) {
                echo "  #{$i} {$trace['function']}()";
                if (isset($trace['file'])) {
                    echo " at {$trace['file']}:{$trace['line']}";
                }
                echo "\n";
            }
        }
        
        echo "==================\n\n";
    }
    
    /**
     * 显示用户友好的错误信息
     * 
     * @param array<string, mixed> $exceptionData 异常数据
     */
    private function displayUserFriendlyError(array $exceptionData): void
    {
        echo "发生错误: {$exceptionData['message']}\n";
        echo "请查看日志文件获取详细信息。\n";
    }
    
    /**
     * 写入日志文件
     * 
     * @param array<string, mixed> $errorData 错误数据
     */
    private function writeToLogFile(array $errorData): void
    {
        $logFile = $this->config['log_file'];
        if (!$logFile) {
            return;
        }
        
        $logEntry = json_encode($errorData, JSON_UNESCAPED_UNICODE) . "\n";
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * 输出到控制台
     * 
     * @param array<string, mixed> $errorData 错误数据
     */
    private function outputToConsole(array $errorData): void
    {
        $timestamp = date('Y-m-d H:i:s', (int) $errorData['timestamp']);
        $message = "[{$timestamp}] {$errorData['type']}: {$errorData['message']}";
        
        if (isset($errorData['file'])) {
            $message .= " in {$errorData['file']}:{$errorData['line']}";
        }
        
        error_log($message);
    }
    
    /**
     * 确保日志目录存在
     * 
     * @param string $logFile 日志文件路径
     */
    private function ensureLogDirectory(string $logFile): void
    {
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * 记录最终统计信息
     */
    private function logFinalStatistics(): void
    {
        $endTime = microtime(true);
        $executionTime = $endTime - $this->performanceMetrics['start_time'];
        
        $stats = [
            'execution_time' => $executionTime,
            'peak_memory' => memory_get_peak_usage(true),
            'error_count' => count($this->errorLog),
            'final_memory' => memory_get_usage(true)
        ];
        
        $this->performanceMetrics['final_stats'] = $stats;
        
        if ($this->config['log_file']) {
            $logEntry = json_encode([
                'type' => 'Final Statistics',
                'data' => $stats,
                'timestamp' => microtime(true)
            ], JSON_UNESCAPED_UNICODE) . "\n";
            
            file_put_contents($this->config['log_file'], $logEntry, FILE_APPEND | LOCK_EX);
        }
    }
    
    /**
     * 检查内存泄漏
     */
    private function checkMemoryLeaks(): void
    {
        if (!$this->config['enable_memory_tracking']) {
            return;
        }
        
        $currentMemory = memory_get_usage(true);
        $peakMemory = memory_get_peak_usage(true);
        
        if ($currentMemory > $peakMemory * 0.9) {
            $this->logError([
                'type' => 'Memory Warning',
                'message' => 'High memory usage detected',
                'current_memory' => $currentMemory,
                'peak_memory' => $peakMemory,
                'timestamp' => microtime(true)
            ]);
        }
    }
    
    /**
     * 创建内存快照
     * 
     * @param string $label 快照标签
     */
    public function createMemorySnapshot(string $label): void
    {
        if (!$this->config['enable_memory_tracking']) {
            return;
        }
        
        $this->memorySnapshots[$label] = [
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'timestamp' => microtime(true)
        ];
    }
    
    /**
     * 获取内存快照
     * 
     * @param string $label 快照标签
     * @return array<string, mixed>|null 快照数据
     */
    public function getMemorySnapshot(string $label): ?array
    {
        return $this->memorySnapshots[$label] ?? null;
    }
    
    /**
     * 获取所有内存快照
     * 
     * @return array<string, array<string, mixed>>
     */
    public function getAllMemorySnapshots(): array
    {
        return $this->memorySnapshots;
    }
    
    /**
     * 记录函数调用
     * 
     * @param string $functionName 函数名
     * @param float $startTime 开始时间
     * @param float $endTime 结束时间
     */
    public function logFunctionCall(string $functionName, float $startTime, float $endTime): void
    {
        if (!$this->config['enable_performance_monitoring']) {
            return;
        }
        
        $executionTime = $endTime - $startTime;
        
        if (!isset($this->performanceMetrics['function_calls'][$functionName])) {
            $this->performanceMetrics['function_calls'][$functionName] = [
                'count' => 0,
                'total_time' => 0,
                'avg_time' => 0,
                'min_time' => PHP_FLOAT_MAX,
                'max_time' => 0
            ];
        }
        
        $metrics = &$this->performanceMetrics['function_calls'][$functionName];
        $metrics['count']++;
        $metrics['total_time'] += $executionTime;
        $metrics['avg_time'] = $metrics['total_time'] / $metrics['count'];
        $metrics['min_time'] = min($metrics['min_time'], $executionTime);
        $metrics['max_time'] = max($metrics['max_time'], $executionTime);
    }
    
    /**
     * 获取性能指标
     * 
     * @return array<string, mixed> 性能指标
     */
    public function getPerformanceMetrics(): array
    {
        return $this->performanceMetrics;
    }
    
    /**
     * 获取错误日志
     * 
     * @return array<string, mixed> 错误日志
     */
    public function getErrorLog(): array
    {
        return $this->errorLog;
    }
    
    /**
     * 清除错误日志
     */
    public function clearErrorLog(): void
    {
        $this->errorLog = [];
    }
    
    /**
     * 获取错误统计
     * 
     * @return array<string, mixed> 错误统计
     */
    public function getErrorStatistics(): array
    {
        $stats = [
            'total_errors' => count($this->errorLog),
            'error_types' => [],
            'recent_errors' => []
        ];
        
        foreach ($this->errorLog as $error) {
            $type = $error['type'] ?? 'Unknown';
            if (!isset($stats['error_types'][$type])) {
                $stats['error_types'][$type] = 0;
            }
            $stats['error_types'][$type]++;
        }
        
        // 获取最近的错误
        $recentCount = min(10, count($this->errorLog));
        $stats['recent_errors'] = array_slice($this->errorLog, -$recentCount);
        
        return $stats;
    }
}