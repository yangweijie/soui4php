<?php

declare(strict_types=1);

namespace SOUI4PHP\Resources;

use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Exceptions\SouiException;

/**
 * SOUI 资源管理器
 * 
 * 负责管理图片、字体、样式等资源的加载、缓存和清理
 */
class SouiResourceManager
{
    private static ?self $instance = null;
    private SouiFFI $ffi;
    
    /**
     * 资源缓存
     * @var array<string, mixed>
     */
    private array $resources = [];
    
    /**
     * 资源引用计数
     * @var array<string, int>
     */
    private array $refCounts = [];
    
    /**
     * 资源类型定义
     */
    public const TYPE_IMAGE = 'image';
    public const TYPE_FONT = 'font';
    public const TYPE_STYLE = 'style';
    public const TYPE_LAYOUT = 'layout';
    public const TYPE_STRING = 'string';
    public const TYPE_ICON = 'icon';
    public const TYPE_CURSOR = 'cursor';
    public const TYPE_BITMAP = 'bitmap';
    
    /**
     * 支持的图片格式
     */
    public const SUPPORTED_IMAGE_FORMATS = ['png', 'jpg', 'jpeg', 'gif', 'bmp', 'ico', 'webp'];
    
    /**
     * 支持的字体格式
     */
    public const SUPPORTED_FONT_FORMATS = ['ttf', 'otf', 'woff', 'woff2'];
    
    private function __construct()
    {
        $this->ffi = SouiFFI::getInstance();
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
     * 加载图片资源
     * 
     * @param string $path 图片路径
     * @param string $name 资源名称
     * @return mixed 资源句柄
     */
    public function loadImage(string $path, string $name = null)
    {
        $name = $name ?? $path;
        
        if (isset($this->resources[$name])) {
            $this->refCounts[$name]++;
            return $this->resources[$name];
        }
        
        if (!file_exists($path)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("图片文件不存在: {$path}");
        }
        
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, self::SUPPORTED_IMAGE_FORMATS)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("不支持的图片格式: {$extension}");
        }
        
        try {
            if (method_exists($this->ffi, 'isLoaded') && $this->ffi->isLoaded()) {
                // 在真实环境中调用 C++ 函数加载图片
                $resource = $this->ffi->soui_load_image($path);
                if ($resource === null) {
                    throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载图片失败: {$path}");
                }
            } else {
                // 模拟模式下创建简单的图片资源对象
                $resource = [
                    'type' => self::TYPE_IMAGE,
                    'path' => $path,
                    'width' => 100,
                    'height' => 100,
                    'format' => $extension
                ];
            }
            
            $this->resources[$name] = $resource;
            $this->refCounts[$name] = 1;
            
            return $resource;
        } catch (\Exception $e) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载图片异常: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 加载字体资源
     * 
     * @param string $path 字体文件路径
     * @param string $name 资源名称
     * @param int $size 字体大小
     * @return mixed 资源句柄
     */
    public function loadFont(string $path, string $name = null, int $size = 12)
    {
        $name = $name ?? $path;
        
        if (isset($this->resources[$name])) {
            $this->refCounts[$name]++;
            return $this->resources[$name];
        }
        
        if (!file_exists($path)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("字体文件不存在: {$path}");
        }
        
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, self::SUPPORTED_FONT_FORMATS)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("不支持的字体格式: {$extension}");
        }
        
        try {
            if (method_exists($this->ffi, 'isLoaded') && $this->ffi->isLoaded()) {
                // 在真实环境中调用 C++ 函数加载字体
                $resource = $this->ffi->soui_load_font($path, $size);
                if ($resource === null) {
                    throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载字体失败: {$path}");
                }
            } else {
                // 模拟模式下创建简单的字体资源对象
                $resource = [
                    'type' => self::TYPE_FONT,
                    'path' => $path,
                    'size' => $size,
                    'family' => pathinfo($path, PATHINFO_FILENAME)
                ];
            }
            
            $this->resources[$name] = $resource;
            $this->refCounts[$name] = 1;
            
            return $resource;
        } catch (\Exception $e) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载字体异常: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 加载样式资源
     * 
     * @param string $path 样式文件路径
     * @param string $name 资源名称
     * @return mixed 资源句柄
     */
    public function loadStyle(string $path, string $name = null)
    {
        $name = $name ?? $path;
        
        if (isset($this->resources[$name])) {
            $this->refCounts[$name]++;
            return $this->resources[$name];
        }
        
        if (!file_exists($path)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("样式文件不存在: {$path}");
        }
        
        try {
            $content = file_get_contents($path);
            if ($content === false) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("读取样式文件失败: {$path}");
            }
            
            if (method_exists($this->ffi, 'isLoaded') && $this->ffi->isLoaded()) {
                // 在真实环境中调用 C++ 函数加载样式
                $resource = $this->ffi->soui_load_style($content);
                if ($resource === null) {
                    throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载样式失败: {$path}");
                }
            } else {
                // 模拟模式下创建简单的样式资源对象
                $resource = [
                    'type' => self::TYPE_STYLE,
                    'path' => $path,
                    'content' => $content,
                    'size' => strlen($content)
                ];
            }
            
            $this->resources[$name] = $resource;
            $this->refCounts[$name] = 1;
            
            return $resource;
        } catch (\Exception $e) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载样式异常: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 加载 XML 布局资源
     * 
     * @param string $path XML 文件路径
     * @param string $name 资源名称
     * @return mixed 资源句柄
     */
    public function loadLayout(string $path, string $name = null)
    {
        $name = $name ?? $path;
        
        if (isset($this->resources[$name])) {
            $this->refCounts[$name]++;
            return $this->resources[$name];
        }
        
        if (!file_exists($path)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("布局文件不存在: {$path}");
        }
        
        try {
            $content = file_get_contents($path);
            if ($content === false) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("读取布局文件失败: {$path}");
            }
            
            // 验证 XML 格式
            $xml = simplexml_load_string($content);
            if ($xml === false) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("无效的 XML 格式: {$path}");
            }
            
            if (method_exists($this->ffi, 'isLoaded') && $this->ffi->isLoaded()) {
                // 在真实环境中调用 C++ 函数加载布局
                $resource = $this->ffi->soui_load_layout($content);
                if ($resource === null) {
                    throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载布局失败: {$path}");
                }
            } else {
                // 模拟模式下创建简单的布局资源对象
                $resource = [
                    'type' => self::TYPE_LAYOUT,
                    'path' => $path,
                    'content' => $content,
                    'size' => strlen($content),
                    'elements' => count($xml->xpath('//*'))
                ];
            }
            
            $this->resources[$name] = $resource;
            $this->refCounts[$name] = 1;
            
            return $resource;
        } catch (\Exception $e) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载布局异常: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 加载字符串资源
     * 
     * @param string $content 字符串内容
     * @param string $name 资源名称
     * @return mixed 资源句柄
     */
    public function loadString(string $content, string $name)
    {
        if (isset($this->resources[$name])) {
            $this->refCounts[$name]++;
            return $this->resources[$name];
        }
        
        try {
            if (method_exists($this->ffi, 'isLoaded') && $this->ffi->isLoaded()) {
                // 在真实环境中调用 C++ 函数加载字符串
                $resource = $this->ffi->soui_load_string($content);
                if ($resource === null) {
                    throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载字符串失败: {$name}");
                }
            } else {
                // 模拟模式下创建简单的字符串资源对象
                $resource = [
                    'type' => self::TYPE_STRING,
                    'name' => $name,
                    'content' => $content,
                    'length' => strlen($content)
                ];
            }
            
            $this->resources[$name] = $resource;
            $this->refCounts[$name] = 1;
            
            return $resource;
        } catch (\Exception $e) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("加载字符串异常: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 获取资源
     * 
     * @param string $name 资源名称
     * @return mixed 资源句柄
     */
    public function getResource(string $name)
    {
        if (!isset($this->resources[$name])) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("资源不存在: {$name}");
        }
        
        return $this->resources[$name];
    }
    
    /**
     * 检查资源是否存在
     * 
     * @param string $name 资源名称
     * @return bool
     */
    public function hasResource(string $name): bool
    {
        return isset($this->resources[$name]);
    }
    
    /**
     * 释放资源
     * 
     * @param string $name 资源名称
     * @return bool 是否成功释放
     */
    public function releaseResource(string $name): bool
    {
        if (!isset($this->resources[$name])) {
            return false;
        }
        
        $this->refCounts[$name]--;
        
        if ($this->refCounts[$name] <= 0) {
            try {
                $resource = $this->resources[$name];
                
                if (method_exists($this->ffi, 'isLoaded') && $this->ffi->isLoaded()) {
                    // 在真实环境中调用 C++ 函数释放资源
                    switch ($resource['type']) {
                        case self::TYPE_IMAGE:
                            $this->ffi->soui_release_image($resource);
                            break;
                        case self::TYPE_FONT:
                            $this->ffi->soui_release_font($resource);
                            break;
                        case self::TYPE_STYLE:
                            $this->ffi->soui_release_style($resource);
                            break;
                        case self::TYPE_LAYOUT:
                            $this->ffi->soui_release_layout($resource);
                            break;
                        case self::TYPE_STRING:
                            $this->ffi->soui_release_string($resource);
                            break;
                    }
                }
                
                unset($this->resources[$name]);
                unset($this->refCounts[$name]);
                
                return true;
            } catch (\Exception $e) {
                throw new \SOUI4PHP\Exceptions\SouiRuntimeException("释放资源异常: " . $e->getMessage(), 0, $e);
            }
        }
        
        return true;
    }
    
    /**
     * 添加资源引用
     * 
     * @param string $name 资源名称
     * @return bool 是否成功添加
     */
    public function addReference(string $name): bool
    {
        if (!isset($this->resources[$name])) {
            return false;
        }
        
        $this->refCounts[$name]++;
        return true;
    }
    
    /**
     * 获取资源引用计数
     * 
     * @param string $name 资源名称
     * @return int 引用计数
     */
    public function getRefCount(string $name): int
    {
        return $this->refCounts[$name] ?? 0;
    }
    
    /**
     * 清理所有资源
     */
    public function clearAllResources(): void
    {
        $names = array_keys($this->resources);
        
        foreach ($names as $name) {
            try {
                $this->releaseResource($name);
            } catch (\Exception $e) {
                // 忽略清理过程中的错误，继续清理其他资源
                error_log("清理资源 {$name} 时出错: " . $e->getMessage());
            }
        }
        
        $this->resources = [];
        $this->refCounts = [];
    }
    
    /**
     * 获取资源统计信息
     * 
     * @return array<string, mixed> 统计信息
     */
    public function getStatistics(): array
    {
        $stats = [
            'total_resources' => count($this->resources),
            'total_references' => array_sum($this->refCounts),
            'resource_types' => [],
            'resource_details' => []
        ];
        
        foreach ($this->resources as $name => $resource) {
            $type = $resource['type'] ?? 'unknown';
            
            if (!isset($stats['resource_types'][$type])) {
                $stats['resource_types'][$type] = 0;
            }
            $stats['resource_types'][$type]++;
            
            $stats['resource_details'][$name] = [
                'type' => $type,
                'ref_count' => $this->refCounts[$name] ?? 0
            ];
        }
        
        return $stats;
    }
    
    /**
     * 预加载资源目录
     * 
     * @param string $directory 目录路径
     * @param bool $recursive 是否递归加载
     * @return array<string> 加载的资源名称列表
     */
    public function preloadDirectory(string $directory, bool $recursive = false): array
    {
        if (!is_dir($directory)) {
            throw new \SOUI4PHP\Exceptions\SouiRuntimeException("目录不存在: {$directory}");
        }
        
        $loadedResources = [];
        $iterator = $recursive ? 
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory)) :
            new \DirectoryIterator($directory);
        
        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isDot() || !$fileInfo->isFile()) {
                continue;
            }
            
            $path = $fileInfo->getPathname();
            $extension = strtolower($fileInfo->getExtension());
            $name = $fileInfo->getBasename('.' . $extension);
            
            try {
                if (in_array($extension, self::SUPPORTED_IMAGE_FORMATS)) {
                    $this->loadImage($path, $name);
                    $loadedResources[] = $name;
                } elseif (in_array($extension, self::SUPPORTED_FONT_FORMATS)) {
                    $this->loadFont($path, $name);
                    $loadedResources[] = $name;
                } elseif ($extension === 'xml') {
                    $this->loadLayout($path, $name);
                    $loadedResources[] = $name;
                } elseif ($extension === 'css') {
                    $this->loadStyle($path, $name);
                    $loadedResources[] = $name;
                }
            } catch (\Exception $e) {
                // 忽略单个文件的加载错误，继续加载其他文件
                error_log("预加载文件 {$path} 时出错: " . $e->getMessage());
            }
        }
        
        return $loadedResources;
    }
    
    /**
     * 设置资源缓存限制
     * 
     * @param int $maxCount 最大资源数量
     * @param int $maxMemory 最大内存使用量 (字节)
     */
    public function setCacheLimits(int $maxCount, int $maxMemory): void
    {
        // 在真实环境中，这里会设置缓存限制
        // 目前仅记录设置
        $this->cacheLimits = [
            'max_count' => $maxCount,
            'max_memory' => $maxMemory
        ];
    }
    
    /**
     * 清理未使用的资源
     * 
     * @return int 清理的资源数量
     */
    public function cleanupUnusedResources(): int
    {
        $cleanedCount = 0;
        $names = array_keys($this->resources);
        
        foreach ($names as $name) {
            if ($this->refCounts[$name] <= 1) {
                try {
                    $this->releaseResource($name);
                    $cleanedCount++;
                } catch (\Exception $e) {
                    // 忽略清理错误
                    error_log("清理资源 {$name} 时出错: " . $e->getMessage());
                }
            }
        }
        
        return $cleanedCount;
    }
    
    /**
     * 获取支持的资源类型
     * 
     * @return array<string>
     */
    public function getSupportedTypes(): array
    {
        return [
            self::TYPE_IMAGE,
            self::TYPE_FONT,
            self::TYPE_STYLE,
            self::TYPE_LAYOUT,
            self::TYPE_STRING,
            self::TYPE_ICON,
            self::TYPE_CURSOR,
            self::TYPE_BITMAP
        ];
    }
}