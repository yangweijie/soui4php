<?php
declare(strict_types=1);

namespace SOUI4PHP\Core\Interfaces;

/**
 * 事件管理器接口定义
 */
interface EventManagerInterface
{
    /**
     * 注册事件处理器
     */
    public function registerHandler(string $eventType, callable $handler): void;
    
    /**
     * 移除事件处理器
     */
    public function removeHandler(string $eventType, callable $handler): void;
    
    /**
     * 触发事件
     */
    public function triggerEvent(string $eventType, mixed $data = null): void;
    
    /**
     * 检查是否有事件处理器
     */
    public function hasHandlers(string $eventType): bool;
    
    /**
     * 获取事件处理器数量
     */
    public function getHandlerCount(string $eventType): int;
    
    /**
     * 清除所有事件处理器
     */
    public function clearHandlers(): void;
    
    /**
     * 清除特定类型的事件处理器
     */
    public function clearHandlersByType(string $eventType): void;
}