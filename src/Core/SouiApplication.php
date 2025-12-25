<?php
declare(strict_types=1);

namespace SOUI4PHP\Core;

use SOUI4PHP\Core\Interfaces\ApplicationInterface;
use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\FFI\SouiFFIDefinition;
use SOUI4PHP\Exceptions\LibraryLoadException;

/**
 * SOUI 应用程序类
 */
class SouiApplication implements ApplicationInterface
{
    private ?object $handle = null;
    private SouiFFI $ffi;
    private array $config = [];
    private bool $initialized = false;
    private bool $running = false;
    
    public function __construct()
    {
        $this->ffi = SouiFFI::getInstance();
    }
    
    /**
     * 检查是否在模拟模式下运行
     */
    public function isMockMode(): bool
    {
        return $this->ffi->isMockMode();
    }
    
    /**
     * 初始化应用程序
     */
    public function initialize(): void
    {
        if ($this->initialized) {
            return;
        }
        
        try {
            // 初始化 SOUI 库
            $this->ffi->getFFI()->soui_initialize();
            
            // 创建应用程序实例
            $this->handle = $this->ffi->getFFI()->soui_app_create();
            
            if ($this->handle === null && !$this->ffi->isMockMode()) {
                throw new LibraryLoadException("Failed to create SOUI application instance");
            }
            
            // 初始化应用程序
            if ($this->ffi->isMockMode()) {
                // 模拟模式下直接设置成功
                $this->initialized = true;
                return;
            }
            
            // 初始化应用程序（简化版）
            $result = $this->ffi->getFFI()->soui_app_initialize($this->handle, 0, null);
            $this->ffi->checkResult($result);
            
            $this->initialized = true;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to initialize application: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 运行应用程序主循环
     */
    public function run(): void
    {
        if (!$this->initialized) {
            $this->initialize();
        }
        
        if ($this->running) {
            return;
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_app_run($this->handle);
            $this->ffi->checkResult($result);
            $this->running = true;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to run application: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 退出应用程序
     */
    public function quit(): void
    {
        if (!$this->running) {
            return;
        }
        
        try {
            $result = $this->ffi->getFFI()->soui_app_quit($this->handle);
            $this->ffi->checkResult($result);
            $this->running = false;
        } catch (\Throwable $e) {
            throw new LibraryLoadException("Failed to quit application: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 检查应用程序是否正在运行
     */
    public function isRunning(): bool
    {
        if (!$this->initialized || $this->handle === null) {
            return false;
        }
        
        try {
            $isRunningPtr = $this->ffi->createBoolPointer();
            $result = $this->ffi->getFFI()->soui_app_is_running($this->handle, $isRunningPtr);
            $this->ffi->checkResult($result);
            
            return $this->ffi->readBool($isRunningPtr);
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 获取应用程序实例
     */
    public function getInstance(): ?object
    {
        return $this->handle;
    }
    
    /**
     * 设置应用程序配置
     */
    public function setConfig(array $config): void
    {
        if (!$this->initialized) {
            throw new LibraryLoadException("Application not initialized");
        }
        
        // 在模拟模式下，直接设置本地配置
        if ($this->ffi->isMockMode()) {
            foreach ($config as $key => $value) {
                $this->config[$key] = $value;
            }
            return;
        }
        
        if ($this->handle === null) {
            throw new LibraryLoadException("Application handle is null");
        }
        
        foreach ($config as $key => $value) {
            try {
                $result = $this->ffi->getFFI()->soui_app_set_config(
                    $this->handle,
                    $this->ffi->createCString((string)$key),
                    $this->ffi->createCString((string)$value)
                );
                $this->ffi->checkResult($result);
                
                $this->config[$key] = $value;
            } catch (\Throwable $e) {
                throw new LibraryLoadException("Failed to set config '{$key}': " . $e->getMessage(), 0, $e);
            }
        }
    }
    
    /**
     * 获取应用程序配置
     */
    public function getConfig(): array
    {
        return $this->config;
    }
    
    /**
     * 获取特定配置项
     */
    public function getConfigValue(string $key, mixed $default = null): mixed
    {
        if (!$this->initialized || $this->handle === null) {
            return $default;
        }
        
        try {
            $buffer = $this->ffi->getFFI()->new("char[256]");
            $result = $this->ffi->getFFI()->soui_app_get_config(
                $this->handle,
                $this->ffi->createCString($key),
                $buffer,
                256
            );
            
            if ($result === SouiFFIDefinition::getErrorCodes()['SOUI_SUCCESS']) {
                return $this->ffi->readCString($buffer);
            }
        } catch (\Throwable $e) {
            // 忽略错误，返回默认值
        }
        
        return $default;
    }
    
    /**
     * 创建窗口
     */
    public function createWindow(int $width, int $height, string $title): SouiWindow
    {
        if (!$this->initialized) {
            throw new LibraryLoadException("Application not initialized");
        }
        
        // 在模拟模式下，允许创建窗口
        if (!$this->ffi->isMockMode() && $this->handle === null) {
            throw new LibraryLoadException("Application handle is null");
        }
        
        return new SouiWindow($this, $width, $height, $title);
    }
    
    /**
     * 获取 FFI 实例
     */
    public function getFFI(): SouiFFI
    {
        return $this->ffi;
    }
    
    /**
     * 获取应用程序句柄
     */
    public function getHandle(): ?object
    {
        return $this->handle;
    }
    
    /**
     * 检查是否已初始化
     */
    public function isInitialized(): bool
    {
        return $this->initialized;
    }
    
    /**
     * 清理资源
     */
    public function cleanup(): void
    {
        if ($this->running) {
            $this->quit();
        }
        
        if ($this->handle !== null) {
            try {
                $this->ffi->getFFI()->soui_app_destroy($this->handle);
            } catch (\Throwable $e) {
                // 忽略清理错误
            }
            
            $this->handle = null;
        }
        
        $this->initialized = false;
    }
    
    /**
     * 析构函数
     */
    public function __destruct()
    {
        $this->cleanup();
    }
}