<?php
declare(strict_types=1);

namespace SOUI4PHP\Utils;

use SOUI4PHP\Exceptions\PlatformNotSupportedException;
use SOUI4PHP\Exceptions\LibraryLoadException;

/**
 * 平台管理器 - 处理跨平台库加载和检测
 */
class SouiPlatformManager
{
    private const SUPPORTED_PLATFORMS = ['windows', 'linux', 'darwin'];
    
    private static ?self $instance = null;
    private string $platform;
    private string $platformDir;
    private string $architecture;
    private array $libraryPaths;
    
    private function __construct()
    {
        $this->detectPlatform();
        $this->detectArchitecture();
        $this->initializeLibraryPaths();
    }
    
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }
    
    /**
     * 检测当前平台
     */
    private function detectPlatform(): void
    {
        $this->platform = strtolower(PHP_OS);
        
        // 标准化平台名称 - 注意顺序很重要！
        if (str_contains($this->platform, 'darwin')) {
            $this->platform = 'darwin';
            $this->platformDir = 'Darwin';
        } elseif (str_contains($this->platform, 'linux')) {
            $this->platform = 'linux';
            $this->platformDir = 'Linux';
        } elseif (str_contains($this->platform, 'win')) {
            $this->platform = 'windows';
            $this->platformDir = 'Windows';
        }
        
        if (!in_array($this->platform, self::SUPPORTED_PLATFORMS, true)) {
            throw new PlatformNotSupportedException("Platform '{$this->platform}' is not supported");
        }
    }
    
    /**
     * 检测系统架构
     */
    private function detectArchitecture(): void
    {
        $arch = php_uname('m');
        $this->architecture = match (true) {
            str_contains($arch, 'x86_64') || str_contains($arch, 'amd64') => 'x64',
            str_contains($arch, 'i386') || str_contains($arch, 'i686') => 'x86',
            str_contains($arch, 'arm64') || str_contains($arch, 'aarch64') => 'arm64',
            str_contains($arch, 'arm') => 'arm',
            default => $arch
        };
    }
    
    /**
     * 初始化库搜索路径
     */
    private function initializeLibraryPaths(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $platformDir = $this->platformDir ?? ucfirst($this->platform);
        $archDir = $this->architecture;
        
        $this->libraryPaths = [
            $baseDir . "/lib/{$platformDir}/{$archDir}",
            $baseDir . "/lib/{$platformDir}",
            $baseDir . "/lib",
            $baseDir . "/vendor/soui4php/lib/{$platformDir}/{$archDir}",
            $baseDir . "/vendor/soui4php/lib/{$platformDir}",
        ];
        
        // 添加系统库路径
        match ($this->platform) {
            'windows' => $this->addWindowsLibraryPaths(),
            'linux' => $this->addLinuxLibraryPaths(),
            'darwin' => $this->addMacosLibraryPaths(),
            default => null
        };
    }
    
    /**
     * 添加 Windows 库路径
     */
    private function addWindowsLibraryPaths(): void
    {
        $systemPaths = [
            getenv('SystemRoot') . '\\System32',
            getenv('SystemRoot') . '\\SysWOW64',
        ];
        
        foreach ($systemPaths as $path) {
            if ($path !== false && is_dir($path)) {
                $this->libraryPaths[] = $path;
            }
        }
    }
    
    /**
     * 添加 Linux 库路径
     */
    private function addLinuxLibraryPaths(): void
    {
        $systemPaths = [
            '/usr/lib',
            '/usr/lib64',
            '/usr/local/lib',
            '/usr/local/lib64',
            '/lib',
            '/lib64',
        ];
        
        foreach ($systemPaths as $path) {
            if (is_dir($path)) {
                $this->libraryPaths[] = $path;
            }
        }
    }
    
    /**
     * 添加 macOS 库路径
     */
    private function addMacosLibraryPaths(): void
    {
        $systemPaths = [
            '/usr/lib',
            '/usr/local/lib',
            '/opt/homebrew/lib',
            getenv('HOME') . '/lib',
            getenv('HOME') . '/.local/lib',
        ];
        
        foreach ($systemPaths as $path) {
            if ($path !== false && is_dir($path)) {
                $this->libraryPaths[] = $path;
            }
        }
    }
    
    /**
     * 获取平台名称
     */
    public function getPlatform(): string
    {
        return $this->platform;
    }
    
    /**
     * 获取架构名称
     */
    public function getArchitecture(): string
    {
        return $this->architecture;
    }
    
    /**
     * 获取库文件名
     */
    public function getLibraryFileName(string $baseName): string
    {
        return match ($this->platform) {
            'windows' => "{$baseName}.dll",
            'linux' => "lib{$baseName}.so",
            'darwin' => "lib{$baseName}.dylib",
            default => throw new PlatformNotSupportedException("Unsupported platform for library naming")
        };
    }
    
    /**
     * 查找库文件
     */
    public function findLibrary(string $libraryName): ?string
    {
        $fileName = $this->getLibraryFileName($libraryName);
        
        foreach ($this->libraryPaths as $path) {
            $fullPath = $path . DIRECTORY_SEPARATOR . $fileName;
            if (file_exists($fullPath) && is_readable($fullPath)) {
                return realpath($fullPath);
            }
        }
        
        return null;
    }
    
    /**
     * 获取所有库搜索路径
     */
    public function getLibraryPaths(): array
    {
        return $this->libraryPaths;
    }
    
    /**
     * 添加自定义库路径
     */
    public function addLibraryPath(string $path): void
    {
        if (is_dir($path) && !in_array($path, $this->libraryPaths, true)) {
            $this->libraryPaths[] = realpath($path);
        }
    }
    
    /**
     * 检查库是否可用
     */
    public function isLibraryAvailable(string $libraryName): bool
    {
        return $this->findLibrary($libraryName) !== null;
    }
    
    /**
     * 获取平台特定的环境变量
     */
    public function getPlatformEnvironment(): array
    {
        $env = [
            'SOUI_PLATFORM' => $this->platform,
            'SOUI_ARCH' => $this->architecture,
            'SOUI_LIB_PATHS' => implode(PATH_SEPARATOR, $this->libraryPaths),
        ];
        
        match ($this->platform) {
            'windows' => $env = array_merge($env, [
                'SOUI_DISPLAY_SERVER' => 'windows',
                'SOUI_GRAPHICS_BACKEND' => 'direct2d',
            ]),
            'linux' => $env = array_merge($env, [
                'SOUI_DISPLAY_SERVER' => getenv('XDG_SESSION_TYPE') ?: 'x11',
                'SOUI_GRAPHICS_BACKEND' => 'cairo',
            ]),
            'darwin' => $env = array_merge($env, [
                'SOUI_DISPLAY_SERVER' => 'cocoa',
                'SOUI_GRAPHICS_BACKEND' => 'coregraphics',
            ]),
            default => null
        };
        
        return $env;
    }
    
    /**
     * 验证平台兼容性
     */
    public function validatePlatformCompatibility(): array
    {
        $issues = [];
        
        // 检查 PHP 版本
        if (version_compare(PHP_VERSION, '8.1.0', '<')) {
            $issues[] = 'PHP version 8.1.0 or higher is required';
        }
        
        // 检查 FFI 扩展
        if (!extension_loaded('ffi')) {
            $issues[] = 'FFI extension is required';
        }
        
        // 检查平台支持
        if (!in_array($this->platform, self::SUPPORTED_PLATFORMS, true)) {
            $issues[] = "Platform '{$this->platform}' is not supported";
        }
        
        // 平台特定检查
        match ($this->platform) {
            'windows' => $this->validateWindowsPlatform($issues),
            'linux' => $this->validateLinuxPlatform($issues),
            'darwin' => $this->validateMacosPlatform($issues),
            default => null
        };
        
        return $issues;
    }
    
    /**
     * 验证 Windows 平台
     */
    private function validateWindowsPlatform(array &$issues): void
    {
        if (!function_exists('php_uname')) {
            $issues[] = 'php_uname() function is required for platform detection';
        }
    }
    
    /**
     * 验证 Linux 平台
     */
    private function validateLinuxPlatform(array &$issues): void
    {
        // 检查 X11 或 Wayland
        $display = getenv('DISPLAY');
        $waylandDisplay = getenv('WAYLAND_DISPLAY');
        
        if (!$display && !$waylandDisplay) {
            $issues[] = 'Neither X11 nor Wayland display detected';
        }
    }
    
    /**
     * 验证 macOS 平台
     */
    private function validateMacosPlatform(array &$issues): void
    {
        // macOS 特定验证
        if (!is_dir('/Applications')) {
            $issues[] = 'Standard macOS directories not found';
        }
    }
}