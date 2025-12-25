<?php

declare(strict_types=1);

namespace SOUI4PHP\Performance;

use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Exceptions\SouiException;

/**
 * SOUI 组件缓存系统
 * 
 * 提供组件缓存、批量操作和性能优化功能
 */
class SouiWidgetCache
{
    private SouiFFI $ffi;
    
    /**
     * 缓存配置
     * @var array<string, mixed>
     */
    private array $config = [
        'max_cache_size' => 1000,
        'cache_ttl' => 300, // 5 分钟
        'enable_lazy_loading' => true,
        'enable_batch_operations' => true,
        'batch_size' => 50,
        'memory_limit' => 50 * 1024 * 1024, // 50MB
        'enable_compression' => false,
        'compression_level' => 6
    ];
    
    /**
     * 组件缓存
     * @var array<string, mixed>
     */
    private array $cache = [];
    
    /**
     * 缓存访问统计
     * @var array<string, mixed>
     */
    private array $stats = [
        'hits' => 0,
        'misses' => 0,
        'sets' => 0,
        'deletes' => 0,
        'evictions' => 0,
        'memory_usage' => 0
    ];
    
    /**
     * 批量操作队列
     * @var array<string, mixed>
     */
    private array $batchQueue = [];
    
    /**
     * 延迟加载队列
     * @var array<string, mixed>
     */
    private array $lazyLoadQueue = [];
    
    /**
     * 对象池
     * @var array<string, array>
     */
    private array $objectPool = [];
    
    /**
     * 内存池
     * @var array<string, mixed>
     */
    private array $memoryPool = [];
    
    public function __construct()
    {
        $this->ffi = SouiFFI::getInstance();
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
     * 获取缓存项
     * 
     * @param string $key 缓存键
     * @return mixed 缓存值或 null
     */
    public function get(string $key)
    {
        if (!isset($this->cache[$key])) {
            $this->stats['misses']++;
            return null;
        }
        
        $item = $this->cache[$key];
        
        // 检查是否过期
        if ($this->isExpired($item)) {
            $this->delete($key);
            $this->stats['misses']++;
            return null;
        }
        
        // 更新访问时间和次数
        $item['last_access'] = microtime(true);
        $item['access_count']++;
        $this->cache[$key] = $item;
        
        $this->stats['hits']++;
        
        // 解压缩数据（如果启用）
        $data = $this->config['enable_compression'] ? 
            $this->decompress($item['data']) : $item['data'];
        
        return $data;
    }
    
    /**
     * 设置缓存项
     * 
     * @param string $key 缓存键
     * @param mixed $value 缓存值
     * @param int|null $ttl 生存时间（秒）
     * @return bool 是否成功
     */
    public function set(string $key, $value, ?int $ttl = null): bool
    {
        try {
            // 检查内存限制
            if (!$this->checkMemoryLimit()) {
                $this->evictLeastUsed();
            }
            
            // 检查缓存大小限制
            if (count($this->cache) >= $this->config['max_cache_size']) {
                $this->evictLeastUsed();
            }
            
            // 压缩数据（如果启用）
            $data = $this->config['enable_compression'] ? 
                $this->compress($value) : $value;
            
            $item = [
                'data' => $data,
                'created' => microtime(true),
                'last_access' => microtime(true),
                'access_count' => 0,
                'ttl' => $ttl ?? $this->config['cache_ttl'],
                'size' => $this->getDataSize($data)
            ];
            
            $this->cache[$key] = $item;
            $this->updateMemoryUsage();
            $this->stats['sets']++;
            
            return true;
            
        } catch (\Exception $e) {
            throw new SouiException("Failed to set cache item: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 删除缓存项
     * 
     * @param string $key 缓存键
     * @return bool 是否成功
     */
    public function delete(string $key): bool
    {
        if (!isset($this->cache[$key])) {
            return false;
        }
        
        unset($this->cache[$key]);
        $this->updateMemoryUsage();
        $this->stats['deletes']++;
        
        return true;
    }
    
    /**
     * 检查缓存项是否存在
     * 
     * @param string $key 缓存键
     * @return bool 是否存在
     */
    public function has(string $key): bool
    {
        if (!isset($this->cache[$key])) {
            return false;
        }
        
        $item = $this->cache[$key];
        return !$this->isExpired($item);
    }
    
    /**
     * 清空缓存
     */
    public function clear(): void
    {
        $this->cache = [];
        $this->updateMemoryUsage();
    }
    
    /**
     * 获取或设置缓存项（如果不存在则通过回调生成）
     * 
     * @param string $key 缓存键
     * @param callable $callback 生成值的回调函数
     * @param int|null $ttl 生存时间
     * @return mixed 缓存值
     */
    public function remember(string $key, callable $callback, ?int $ttl = null)
    {
        $value = $this->get($key);
        
        if ($value !== null) {
            return $value;
        }
        
        $value = $callback();
        $this->set($key, $value, $ttl);
        
        return $value;
    }
    
    /**
     * 批量获取缓存项
     * 
     * @param array<string> $keys 缓存键数组
     * @return array<string, mixed> 键值对数组
     */
    public function getMultiple(array $keys): array
    {
        $result = [];
        
        foreach ($keys as $key) {
            $value = $this->get($key);
            if ($value !== null) {
                $result[$key] = $value;
            }
        }
        
        return $result;
    }
    
    /**
     * 批量设置缓存项
     * 
     * @param array<string, mixed> $values 键值对数组
     * @param int|null $ttl 生存时间
     * @return bool 是否成功
     */
    public function setMultiple(array $values, ?int $ttl = null): bool
    {
        try {
            foreach ($values as $key => $value) {
                $this->set($key, $value, $ttl);
            }
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 批量删除缓存项
     * 
     * @param array<string> $keys 缓存键数组
     * @return bool 是否成功
     */
    public function deleteMultiple(array $keys): bool
    {
        $success = true;
        
        foreach ($keys as $key) {
            if (!$this->delete($key)) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * 添加批量操作
     * 
     * @param string $operation 操作类型
     * @param array<string, mixed> $data 操作数据
     */
    public function addBatchOperation(string $operation, array $data): void
    {
        if (!$this->config['enable_batch_operations']) {
            return;
        }
        
        $this->batchQueue[] = [
            'operation' => $operation,
            'data' => $data,
            'timestamp' => microtime(true)
        ];
        
        // 检查是否需要执行批量操作
        if (count($this->batchQueue) >= $this->config['batch_size']) {
            $this->executeBatchOperations();
        }
    }
    
    /**
     * 执行批量操作
     */
    public function executeBatchOperations(): void
    {
        if (empty($this->batchQueue)) {
            return;
        }
        
        $operations = $this->batchQueue;
        $this->batchQueue = [];
        
        foreach ($operations as $op) {
            try {
                $this->executeOperation($op['operation'], $op['data']);
            } catch (\Exception $e) {
                // 记录错误但继续执行其他操作
                error_log("Batch operation failed: " . $e->getMessage());
            }
        }
    }
    
    /**
     * 执行单个操作
     * 
     * @param string $operation 操作类型
     * @param array<string, mixed> $data 操作数据
     */
    private function executeOperation(string $operation, array $data): void
    {
        switch ($operation) {
            case 'set':
                $this->set($data['key'], $data['value'], $data['ttl'] ?? null);
                break;
                
            case 'delete':
                $this->delete($data['key']);
                break;
                
            case 'clear':
                $this->clear();
                break;
                
            default:
                throw new SouiException("Unknown batch operation: {$operation}");
        }
    }
    
    /**
     * 添加延迟加载项
     * 
     * @param string $key 缓存键
     * @param callable $loader 加载函数
     * @param int|null $ttl 生存时间
     */
    public function addLazyLoad(string $key, callable $loader, ?int $ttl = null): void
    {
        if (!$this->config['enable_lazy_loading']) {
            return;
        }
        
        $this->lazyLoadQueue[$key] = [
            'loader' => $loader,
            'ttl' => $ttl,
            'loaded' => false
        ];
    }
    
    /**
     * 触发延迟加载
     * 
     * @param string $key 缓存键
     * @return mixed 加载的值
     */
    public function loadLazy(string $key)
    {
        if (!isset($this->lazyLoadQueue[$key])) {
            return null;
        }
        
        $item = $this->lazyLoadQueue[$key];
        
        if ($item['loaded']) {
            return $this->get($key);
        }
        
        $value = ($item['loader'])();
        $this->set($key, $value, $item['ttl']);
        
        $item['loaded'] = true;
        $this->lazyLoadQueue[$key] = $item;
        
        return $value;
    }
    
    /**
     * 从对象池获取对象
     * 
     * @param string $className 类名
     * @return object|null 对象实例
     */
    public function getFromPool(string $className): ?object
    {
        if (!isset($this->objectPool[$className]) || empty($this->objectPool[$className])) {
            return null;
        }
        
        return array_pop($this->objectPool[$className]);
    }
    
    /**
     * 将对象返回到对象池
     * 
     * @param object $object 对象实例
     */
    public function returnToPool(object $object): void
    {
        $className = get_class($object);
        
        if (!isset($this->objectPool[$className])) {
            $this->objectPool[$className] = [];
        }
        
        // 限制池大小
        if (count($this->objectPool[$className]) < 10) {
            $this->objectPool[$className][] = $object;
        }
    }
    
    /**
     * 从内存池获取内存块
     * 
     * @param int $size 大小
     * @return string|null 内存块
     */
    public function getFromMemoryPool(int $size): ?string
    {
        $sizeKey = (string) $size;
        
        if (!isset($this->memoryPool[$sizeKey]) || empty($this->memoryPool[$sizeKey])) {
            return null;
        }
        
        return array_pop($this->memoryPool[$sizeKey]);
    }
    
    /**
     * 将内存块返回到内存池
     * 
     * @param string $memory 内存块
     */
    public function returnToMemoryPool(string $memory): void
    {
        $size = strlen($memory);
        $sizeKey = (string) $size;
        
        if (!isset($this->memoryPool[$sizeKey])) {
            $this->memoryPool[$sizeKey] = [];
        }
        
        // 限制池大小
        if (count($this->memoryPool[$sizeKey]) < 5) {
            $this->memoryPool[$sizeKey][] = $memory;
        }
    }
    
    /**
     * 检查缓存项是否过期
     * 
     * @param array<string, mixed> $item 缓存项
     * @return bool 是否过期
     */
    private function isExpired(array $item): bool
    {
        $age = microtime(true) - $item['created'];
        return $age > $item['ttl'];
    }
    
    /**
     * 驱逐最少使用的缓存项
     */
    private function evictLeastUsed(): void
    {
        if (empty($this->cache)) {
            return;
        }
        
        // 找到最少使用的项
        $leastUsedKey = null;
        $leastUsedScore = PHP_FLOAT_MAX;
        
        foreach ($this->cache as $key => $item) {
            // 计算使用分数（访问次数 / 年龄）
            $age = microtime(true) - $item['created'];
            $score = $item['access_count'] / max($age, 1);
            
            if ($score < $leastUsedScore) {
                $leastUsedScore = $score;
                $leastUsedKey = $key;
            }
        }
        
        if ($leastUsedKey !== null) {
            $this->delete($leastUsedKey);
            $this->stats['evictions']++;
        }
    }
    
    /**
     * 检查内存限制
     * 
     * @return bool 是否在限制内
     */
    private function checkMemoryLimit(): bool
    {
        return $this->stats['memory_usage'] < $this->config['memory_limit'];
    }
    
    /**
     * 更新内存使用统计
     */
    private function updateMemoryUsage(): void
    {
        $totalSize = 0;
        
        foreach ($this->cache as $item) {
            $totalSize += $item['size'];
        }
        
        $this->stats['memory_usage'] = $totalSize;
    }
    
    /**
     * 获取数据大小
     * 
     * @param mixed $data 数据
     * @return int 大小（字节）
     */
    private function getDataSize($data): int
    {
        return strlen(serialize($data));
    }
    
    /**
     * 压缩数据
     * 
     * @param mixed $data 数据
     * @return string 压缩后的数据
     */
    private function compress($data): string
    {
        $serialized = serialize($data);
        return gzcompress($serialized, $this->config['compression_level']);
    }
    
    /**
     * 解压缩数据
     * 
     * @param string $compressed 压缩的数据
     * @return mixed 解压缩后的数据
     */
    private function decompress(string $compressed)
    {
        $serialized = gzuncompress($compressed);
        return unserialize($serialized);
    }
    
    /**
     * 获取缓存统计信息
     * 
     * @return array<string, mixed> 统计信息
     */
    public function getStatistics(): array
    {
        $totalRequests = $this->stats['hits'] + $this->stats['misses'];
        $hitRate = $totalRequests > 0 ? ($this->stats['hits'] / $totalRequests) * 100 : 0;
        
        return [
            'cache_size' => count($this->cache),
            'memory_usage' => $this->stats['memory_usage'],
            'memory_limit' => $this->config['memory_limit'],
            'hit_rate' => $hitRate,
            'hits' => $this->stats['hits'],
            'misses' => $this->stats['misses'],
            'sets' => $this->stats['sets'],
            'deletes' => $this->stats['deletes'],
            'evictions' => $this->stats['evictions'],
            'batch_queue_size' => count($this->batchQueue),
            'lazy_load_queue_size' => count($this->lazyLoadQueue),
            'object_pool_sizes' => array_map('count', $this->objectPool),
            'memory_pool_sizes' => array_map('count', $this->memoryPool)
        ];
    }
    
    /**
     * 获取缓存项详细信息
     * 
     * @return array<string, mixed> 缓存项信息
     */
    public function getCacheInfo(): array
    {
        $info = [];
        
        foreach ($this->cache as $key => $item) {
            $info[$key] = [
                'created' => $item['created'],
                'last_access' => $item['last_access'],
                'access_count' => $item['access_count'],
                'ttl' => $item['ttl'],
                'size' => $item['size'],
                'age' => microtime(true) - $item['created'],
                'expired' => $this->isExpired($item)
            ];
        }
        
        return $info;
    }
    
    /**
     * 清理过期项
     * 
     * @return int 清理的项目数
     */
    public function cleanupExpired(): int
    {
        $expiredKeys = [];
        
        foreach ($this->cache as $key => $item) {
            if ($this->isExpired($item)) {
                $expiredKeys[] = $key;
            }
        }
        
        foreach ($expiredKeys as $key) {
            $this->delete($key);
        }
        
        return count($expiredKeys);
    }
    
    /**
     * 优化缓存
     */
    public function optimize(): void
    {
        // 清理过期项
        $this->cleanupExpired();
        
        // 执行批量操作
        $this->executeBatchOperations();
        
        // 驱逐最少使用的项以释放内存
        while (!$this->checkMemoryLimit() && !empty($this->cache)) {
            $this->evictLeastUsed();
        }
    }
    
    /**
     * 重置统计信息
     */
    public function resetStatistics(): void
    {
        $this->stats = [
            'hits' => 0,
            'misses' => 0,
            'sets' => 0,
            'deletes' => 0,
            'evictions' => 0,
            'memory_usage' => $this->stats['memory_usage']
        ];
    }
}