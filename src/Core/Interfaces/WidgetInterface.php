<?php
declare(strict_types=1);

namespace SOUI4PHP\Core\Interfaces;

/**
 * 组件接口定义
 */
interface WidgetInterface
{
    /**
     * 创建组件
     */
    public function create(string $className, string $name): void;
    
    /**
     * 获取组件名称
     */
    public function getName(): string;
    
    /**
     * 设置组件属性
     */
    public function setProperty(string $name, mixed $value): void;
    
    /**
     * 获取组件属性
     */
    public function getProperty(string $name): mixed;
    
    /**
     * 显示组件
     */
    public function show(): void;
    
    /**
     * 隐藏组件
     */
    public function hide(): void;
    
    /**
     * 检查组件是否可见
     */
    public function isVisible(): bool;
    
    /**
     * 设置组件大小
     */
    public function setSize(int $width, int $height): void;
    
    /**
     * 获取组件大小
     */
    public function getSize(): array;
    
    /**
     * 设置组件位置
     */
    public function setPosition(int $x, int $y): void;
    
    /**
     * 获取组件位置
     */
    public function getPosition(): array;
    
    /**
     * 设置父组件
     */
    public function setParent(?WidgetInterface $parent): void;
    
    /**
     * 获取父组件
     */
    public function getParent(): ?WidgetInterface;
    
    /**
     * 添加子组件
     */
    public function addChild(WidgetInterface $child): void;
    
    /**
     * 移除子组件
     */
    public function removeChild(WidgetInterface $child): void;
    
    /**
     * 获取组件句柄
     */
    public function getHandle(): ?object;
}