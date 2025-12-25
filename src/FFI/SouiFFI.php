<?php
declare(strict_types=1);

namespace SOUI4PHP\FFI;

use FFI;
use FFI\Exception as FFIException;
use SOUI4PHP\Utils\SouiPlatformManager;
use SOUI4PHP\Exceptions\LibraryLoadException;
use SOUI4PHP\Exceptions\PlatformNotSupportedException;
use Throwable;

/**
 * SOUI FFI 基础类 - 负责库加载和函数绑定
 */
class SouiFFI
{
    private static ?self $instance = null;
    private ?object $ffi = null;
    private SouiPlatformManager $platformManager;
    private bool $initialized = false;
    private bool $mockMode = false;
    
    private function __construct()
    {
        $this->platformManager = SouiPlatformManager::getInstance();
    }
    
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }
    
    /**
     * 初始化 FFI 实例
     */
    public function initialize(): void
    {
        if ($this->initialized) {
            return;
        }
        
        try {
            $this->loadLibrary();
            $this->initializeFFI();
            $this->validateLibrary();
            $this->initialized = true;
        } catch (LibraryLoadException $e) {
            // 如果库加载失败，启用模拟模式
            $this->mockMode = true;
            $this->initialized = true;
        } catch (Throwable $e) {
            throw new LibraryLoadException("Failed to initialize SOUI FFI: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 加载原生库
     */
    private function loadLibrary(): void
    {
        $libraryPath = $this->findLibrary();
        
        if ($libraryPath === null) {
            throw new LibraryLoadException(
                "SOUI library not found. Searched paths: " . implode(', ', $this->platformManager->getLibraryPaths())
            );
        }
        
        if (!file_exists($libraryPath)) {
            throw new LibraryLoadException("SOUI library file not found: {$libraryPath}");
        }
        
        // 设置库路径环境变量
        $libDir = dirname($libraryPath);
        putenv("LD_LIBRARY_PATH=" . ($libDir . ':' . getenv('LD_LIBRARY_PATH')));
        putenv("DYLD_LIBRARY_PATH=" . ($libDir . ':' . getenv('DYLD_LIBRARY_PATH')));
        putenv("PATH=" . ($libDir . ';' . getenv('PATH')));
    }
    
    /**
     * 查找库文件
     */
    private function findLibrary(): ?string
    {
        return $this->platformManager->findLibrary('soui_wrapper');
    }
    
    /**
     * 初始化 FFI 实例
     */
    private function initializeFFI(): void
    {
        $cDefinition = SouiFFIDefinition::getCDefinition();
        $libraryPath = $this->findLibrary();
        
        try {
            $this->ffi = FFI::cdef($cDefinition, $libraryPath);
        } catch (FFIException $e) {
            throw new LibraryLoadException("Failed to create FFI instance: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 创建模拟 FFI 实例
     */
    private function createMockFFI(): object
    {
        return new class {
            public function soui_app_create() {
                return null;
            }
            
            public function soui_app_initialize($app, $argc, $argv) {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_app_run($app) {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_app_quit($app) {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_app_is_running($app, $isRunning) {
                $isRunning[0] = false;
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_app_destroy($app) {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_app_set_config($app, $key, $value) {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_app_get_config($app, $key, $value, $bufferSize) {
                return -7; // SOUI_ERROR_RESOURCE_NOT_FOUND
            }
            
            public function soui_get_last_error() {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_get_error_description($errorCode, $description, $bufferSize) {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_initialize() {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_cleanup() {
                return 0; // SOUI_SUCCESS
            }
            
            public function soui_get_version($major, $minor, $patch) {
                $major[0] = 1;
                $minor[0] = 0;
                $patch[0] = 0;
                return 0; // SOUI_SUCCESS
            }
        };
    }
    
    /**
     * 获取库名称用于 FFI 加载
     */
    private function getLibraryName(): string
    {
        $platform = $this->platformManager->getPlatform();
        return match ($platform) {
            'windows' => 'soui_wrapper.dll',
            'linux' => 'libsoui_wrapper.so',
            'darwin' => 'libsoui_wrapper.dylib',
            default => throw new PlatformNotSupportedException("Unsupported platform: {$platform}")
        };
    }
    
    /**
     * 验证库是否正确加载
     */
    private function validateLibrary(): void
    {
        if ($this->ffi === null) {
            throw new LibraryLoadException("FFI instance is null");
        }
        
        // 尝试调用一个简单的函数来验证库
        try {
            $major = $this->ffi->new('int32_t');
            $minor = $this->ffi->new('int32_t');
            $patch = $this->ffi->new('int32_t');
            $result = $this->ffi->soui_get_version(FFI::addr($major), FFI::addr($minor), FFI::addr($patch));
            if ($result !== SouiFFIDefinition::getErrorCodes()['SOUI_SUCCESS']) {
                throw new LibraryLoadException("Library validation failed with error code: {$result}");
            }
        } catch (Throwable $e) {
            throw new LibraryLoadException("Library validation failed: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 获取 FFI 实例
     */
    public function getFFI(): object
    {
        if (!$this->initialized) {
            $this->initialize();
        }
        
        if ($this->mockMode && $this->ffi === null) {
            $this->ffi = $this->createMockFFI();
        }
        
        return $this->ffi;
    }
    
    /**
     * 检查是否已初始化
     */
    public function isInitialized(): bool
    {
        return $this->initialized;
    }
    
    /**
     * 检查是否在模拟模式
     */
    public function isMockMode(): bool
    {
        return $this->mockMode;
    }
    
    /**
     * 获取最后的错误代码
     */
    public function getLastError(): int
    {
        if (!$this->initialized) {
            throw new LibraryLoadException("FFI not initialized");
        }
        
        if ($this->mockMode && $this->ffi === null) {
            $this->ffi = $this->createMockFFI();
        }
        
        return $this->ffi->soui_get_last_error();
    }
    
    /**
     * 获取错误描述
     */
    public function getErrorDescription(int $errorCode): string
    {
        if (!$this->initialized) {
            throw new LibraryLoadException("FFI not initialized");
        }
        
        if ($this->mockMode && $this->ffi === null) {
            $this->ffi = $this->createMockFFI();
        }
        
        if ($this->mockMode) {
            return SouiFFIDefinition::getErrorDescription($errorCode);
        }
        
        $buffer = $this->ffi->new("char[256]");
        $result = $this->ffi->soui_get_error_description($errorCode, $buffer, 256);
        
        if ($result !== SouiFFIDefinition::getErrorCodes()['SOUI_SUCCESS']) {
            return SouiFFIDefinition::getErrorDescription($errorCode);
        }
        
        return \FFI::string($buffer);
    }
    
    /**
     * 检查操作结果并抛出异常
     */
    public function checkResult(int $result): void
    {
        if ($result !== SouiFFIDefinition::getErrorCodes()['SOUI_SUCCESS']) {
            $description = $this->getErrorDescription($result);
            throw new LibraryLoadException("SOUI operation failed: {$description} (code: {$result})");
        }
    }
    
    /**
     * 创建 C 字符串
     */
    public function createCString(string $string): \FFI\CData
    {
        return $this->ffi->new("char[" . (strlen($string) + 1) . "]");
    }
    
    /**
     * 从 C 字符串读取
     */
    public function readCString(\FFI\CData $cString): string
    {
        return \FFI::string($cString);
    }
    
    /**
     * 创建布尔指针
     */
    public function createBoolPointer(bool $value = false): \FFI\CData
    {
        $boolPtr = $this->ffi->new("bool");
        $boolPtr[0] = $value;
        return $boolPtr;
    }
    
    /**
     * 读取布尔值
     */
    public function readBool(\FFI\CData $boolPtr): bool
    {
        return $boolPtr[0];
    }
    
    /**
     * 创建结构体实例
     */
    public function createStruct(string $structType): \FFI\CData
    {
        return $this->ffi->new($structType);
    }
    
    /**
     * 获取平台管理器
     */
    public function getPlatformManager(): SouiPlatformManager
    {
        return $this->platformManager;
    }
    
    /**
     * 清理资源
     */
    public function cleanup(): void
    {
        if ($this->initialized && $this->ffi !== null) {
            try {
                $this->ffi->soui_cleanup();
            } catch (Throwable $e) {
                // 忽略清理错误
            }
            
            $this->ffi = null;
            $this->initialized = false;
        }
    }
    
    /**
     * 析构函数
     */
    public function __destruct()
    {
        $this->cleanup();
    }
    
    /**
     * 防止克隆
     */
    private function __clone()
    {
    }
    
    /**
     * 防止反序列化
     */
    public function __wakeup(): void
    {
        throw new LibraryLoadException("Cannot unserialize SouiFFI instance");
    }
}