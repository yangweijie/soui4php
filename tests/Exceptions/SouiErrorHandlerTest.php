<?php

declare(strict_types=1);

namespace SOUI4PHP\Tests\Exceptions;

use PHPUnit\Framework\TestCase;
use SOUI4PHP\Exceptions\SouiErrorHandler;
use SOUI4PHP\Exceptions\SouiRuntimeException;
use SOUI4PHP\Exceptions\LibraryLoadException;
use SOUI4PHP\Exceptions\PlatformNotSupportedException;

/**
 * 错误处理器测试
 */
class SouiErrorHandlerTest extends TestCase
{
    private SouiErrorHandler $errorHandler;
    private string $tempDir;
    private string $logFile;
    
    protected function setUp(): void
    {
        $this->errorHandler = SouiErrorHandler::getInstance();
        $this->errorHandler->clearErrorLog();
        
        // 创建临时目录和日志文件
        $this->tempDir = sys_get_temp_dir() . '/soui_error_test_' . uniqid();
        mkdir($this->tempDir, 0755, true);
        $this->logFile = $this->tempDir . '/test.log';
        
        // 设置测试配置
        $this->errorHandler->setConfig([
            'debug_mode' => false,
            'log_file' => $this->logFile,
            'auto_recovery' => true,
            'strict_mode' => false
        ]);
    }
    
    protected function tearDown(): void
    {
        $this->errorHandler->clearErrorLog();
        
        // 清理临时文件
        if (file_exists($this->logFile)) {
            unlink($this->logFile);
        }
        if (is_dir($this->tempDir)) {
            rmdir($this->tempDir);
        }
    }
    
    public function testSingleton(): void
    {
        $instance1 = SouiErrorHandler::getInstance();
        $instance2 = SouiErrorHandler::getInstance();
        
        $this->assertSame($instance1, $instance2);
    }
    
    public function testSetDebugMode(): void
    {
        $this->errorHandler->setDebugMode(true);
        $this->assertTrue($this->errorHandler->isDebugMode());
        
        $this->errorHandler->setDebugMode(false);
        $this->assertFalse($this->errorHandler->isDebugMode());
    }
    
    public function testSetConfig(): void
    {
        $config = [
            'debug_mode' => true,
            'max_log_entries' => 500,
            'strict_mode' => true
        ];
        
        $this->errorHandler->setConfig($config);
        $this->assertTrue($this->errorHandler->isDebugMode());
    }
    
    public function testHandleError(): void
    {
        // 触发一个警告
        @trigger_error('Test warning', E_USER_WARNING);
        
        $errorLog = $this->errorHandler->getErrorLog();
        $this->assertNotEmpty($errorLog);
        
        $lastError = end($errorLog);
        $this->assertEquals('User Warning', $lastError['type']);
        $this->assertEquals('Test warning', $lastError['message']);
        $this->assertEquals(E_USER_WARNING, $lastError['severity']);
    }
    
    public function testHandleException(): void
    {
        $exception = new SouiRuntimeException('Test exception', 123);
        $this->errorHandler->handleException($exception);
        
        $errorLog = $this->errorHandler->getErrorLog();
        $this->assertNotEmpty($errorLog);
        
        $lastError = end($errorLog);
        $this->assertEquals(SouiRuntimeException::class, $lastError['type']);
        $this->assertEquals('Test exception', $lastError['message']);
        $this->assertEquals(123, $lastError['code']);
    }
    
    public function testLogToFile(): void
    {
        // 触发一个错误
        @trigger_error('Test log message', E_USER_NOTICE);
        
        // 检查日志文件是否创建
        $this->assertFileExists($this->logFile);
        
        // 检查日志内容
        $logContent = file_get_contents($this->logFile);
        $this->assertStringContainsString('Test log message', $logContent);
    }
    
    public function testCreateMemorySnapshot(): void
    {
        $label = 'test_snapshot';
        $this->errorHandler->createMemorySnapshot($label);
        
        $snapshot = $this->errorHandler->getMemorySnapshot($label);
        $this->assertNotNull($snapshot);
        $this->assertArrayHasKey('memory_usage', $snapshot);
        $this->assertArrayHasKey('peak_memory', $snapshot);
        $this->assertArrayHasKey('timestamp', $snapshot);
    }
    
    public function testGetAllMemorySnapshots(): void
    {
        $this->errorHandler->createMemorySnapshot('snapshot1');
        $this->errorHandler->createMemorySnapshot('snapshot2');
        
        $snapshots = $this->errorHandler->getAllMemorySnapshots();
        $this->assertCount(2, $snapshots);
        $this->assertArrayHasKey('snapshot1', $snapshots);
        $this->assertArrayHasKey('snapshot2', $snapshots);
    }
    
    public function testLogFunctionCall(): void
    {
        $functionName = 'test_function';
        $startTime = microtime(true);
        usleep(1000); // 1ms
        $endTime = microtime(true);
        
        $this->errorHandler->logFunctionCall($functionName, $startTime, $endTime);
        
        $metrics = $this->errorHandler->getPerformanceMetrics();
        $this->assertArrayHasKey('function_calls', $metrics);
        $this->assertArrayHasKey($functionName, $metrics['function_calls']);
        
        $functionMetrics = $metrics['function_calls'][$functionName];
        $this->assertEquals(1, $functionMetrics['count']);
        $this->assertGreaterThan(0, $functionMetrics['total_time']);
        $this->assertGreaterThan(0, $functionMetrics['avg_time']);
    }
    
    public function testLogMultipleFunctionCalls(): void
    {
        $functionName = 'repeated_function';
        
        // 记录多次调用
        for ($i = 0; $i < 3; $i++) {
            $startTime = microtime(true);
            usleep(1000);
            $endTime = microtime(true);
            $this->errorHandler->logFunctionCall($functionName, $startTime, $endTime);
        }
        
        $metrics = $this->errorHandler->getPerformanceMetrics();
        $functionMetrics = $metrics['function_calls'][$functionName];
        
        $this->assertEquals(3, $functionMetrics['count']);
        $this->assertEquals(3, $functionMetrics['total_time'] / $functionMetrics['avg_time']);
    }
    
    public function testGetErrorStatistics(): void
    {
        // 触发不同类型的错误
        @trigger_error('Test warning', E_USER_WARNING);
        @trigger_error('Test notice', E_USER_NOTICE);
        
        $exception = new SouiRuntimeException('Test exception');
        $this->errorHandler->handleException($exception);
        
        $stats = $this->errorHandler->getErrorStatistics();
        
        $this->assertArrayHasKey('total_errors', $stats);
        $this->assertArrayHasKey('error_types', $stats);
        $this->assertArrayHasKey('recent_errors', $stats);
        
        $this->assertEquals(3, $stats['total_errors']);
        $this->assertArrayHasKey('User Warning', $stats['error_types']);
        $this->assertArrayHasKey('User Notice', $stats['error_types']);
        $this->assertArrayHasKey(SouiRuntimeException::class, $stats['error_types']);
    }
    
    public function testClearErrorLog(): void
    {
        // 触发错误
        @trigger_error('Test error', E_USER_WARNING);
        
        $this->assertNotEmpty($this->errorHandler->getErrorLog());
        
        $this->errorHandler->clearErrorLog();
        $this->assertEmpty($this->errorHandler->getErrorLog());
    }
    
    public function testStrictMode(): void
    {
        // 启用严格模式
        $this->errorHandler->setConfig(['strict_mode' => true]);
        
        $this->expectException(SouiRuntimeException::class);
        
        // 在严格模式下，警告会转换为异常
        @trigger_error('Strict mode test', E_USER_WARNING);
    }
    
    public function testRecoveryFromLibraryLoadException(): void
    {
        $exception = new LibraryLoadException('Library not found');
        $this->errorHandler->handleException($exception);
        
        $errorLog = $this->errorHandler->getErrorLog();
        
        // 检查是否有恢复尝试记录
        $hasRecoveryAttempt = false;
        foreach ($errorLog as $entry) {
            if (isset($entry['type']) && $entry['type'] === 'Recovery Attempt') {
                $hasRecoveryAttempt = true;
                break;
            }
        }
        
        $this->assertTrue($hasRecoveryAttempt);
    }
    
    public function testRecoveryFromPlatformNotSupportedException(): void
    {
        $exception = new PlatformNotSupportedException('Platform not supported');
        $this->errorHandler->handleException($exception);
        
        $errorLog = $this->errorHandler->getErrorLog();
        
        // 检查是否有恢复尝试记录
        $hasRecoveryAttempt = false;
        foreach ($errorLog as $entry) {
            if (isset($entry['type']) && $entry['type'] === 'Recovery Attempt') {
                $hasRecoveryAttempt = true;
                break;
            }
        }
        
        $this->assertTrue($hasRecoveryAttempt);
    }
    
    public function testPerformanceMetrics(): void
    {
        $metrics = $this->errorHandler->getPerformanceMetrics();
        
        $this->assertArrayHasKey('start_time', $metrics);
        $this->assertArrayHasKey('peak_memory', $metrics);
        $this->assertArrayHasKey('function_calls', $metrics);
        $this->assertArrayHasKey('execution_times', $metrics);
        
        $this->assertIsFloat($metrics['start_time']);
        $this->assertIsInt($metrics['peak_memory']);
        $this->assertIsArray($metrics['function_calls']);
        $this->assertIsArray($metrics['execution_times']);
    }
    
    public function testMaxLogEntriesLimit(): void
    {
        // 设置较小的日志限制
        $this->errorHandler->setConfig(['max_log_entries' => 3]);
        
        // 触发超过限制的错误
        for ($i = 0; $i < 5; $i++) {
            @trigger_error("Test error {$i}", E_USER_NOTICE);
        }
        
        $errorLog = $this->errorHandler->getErrorLog();
        
        // 检查日志条目数量是否被限制
        $this->assertLessThanOrEqual(3, count($errorLog));
        
        // 检查是否保留最新的错误
        $lastError = end($errorLog);
        $this->assertStringContainsString('Test error 4', $lastError['message']);
    }
    
    public function testMemoryTrackingDisabled(): void
    {
        // 禁用内存跟踪
        $this->errorHandler->setConfig(['enable_memory_tracking' => false]);
        
        $this->errorHandler->createMemorySnapshot('test');
        
        $snapshot = $this->errorHandler->getMemorySnapshot('test');
        $this->assertNull($snapshot);
    }
    
    public function testPerformanceMonitoringDisabled(): void
    {
        // 禁用性能监控
        $this->errorHandler->setConfig(['enable_performance_monitoring' => false]);
        
        $startTime = microtime(true);
        $endTime = microtime(true);
        $this->errorHandler->logFunctionCall('test_function', $startTime, $endTime);
        
        $metrics = $this->errorHandler->getPerformanceMetrics();
        $this->assertEmpty($metrics['function_calls']);
    }
    
    public function testAutoRecoveryDisabled(): void
    {
        // 禁用自动恢复
        $this->errorHandler->setConfig(['auto_recovery' => false]);
        
        $exception = new LibraryLoadException('Library not found');
        $this->errorHandler->handleException($exception);
        
        $errorLog = $this->errorHandler->getErrorLog();
        
        // 检查是否没有恢复尝试记录
        $hasRecoveryAttempt = false;
        foreach ($errorLog as $entry) {
            if (isset($entry['type']) && $entry['type'] === 'Recovery Attempt') {
                $hasRecoveryAttempt = true;
                break;
            }
        }
        
        $this->assertFalse($hasRecoveryAttempt);
    }
    
    public function testErrorTypeMapping(): void
    {
        $errorTypes = [
            E_ERROR => 'Fatal Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parse Error',
            E_NOTICE => 'Notice',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_STRICT => 'Strict Notice',
            E_RECOVERABLE_ERROR => 'Recoverable Error',
            E_DEPRECATED => 'Deprecated',
            E_USER_DEPRECATED => 'User Deprecated'
        ];
        
        foreach ($errorTypes as $severity => $expectedType) {
            @trigger_error('Test message', $severity);
            
            $errorLog = $this->errorHandler->getErrorLog();
            $lastError = end($errorLog);
            
            $this->assertEquals($expectedType, $lastError['type']);
            
            // 清除日志以便下次测试
            $this->errorHandler->clearErrorLog();
        }
    }
}