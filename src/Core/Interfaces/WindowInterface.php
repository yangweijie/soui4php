<?php
declare(strict_types=1);

namespace SOUI4PHP\Core\Interfaces;

/**
 * 窗口接口定义
 */
interface WindowInterface
{
    /**
     * 创建窗口
     */
    public function create(int $width, int $height, string $title): void;
    
    /**
     * 显示窗口
     */
    public function show(): void;
    
    /**
     * 隐藏窗口
     */
    public function hide(): void;
    
    /**
     * 关闭窗口
     */
    public function close(): void;
    
    /**
     * 检查窗口是否可见
     */
    public function isVisible(): bool;
    
    /**
     * 设置窗口标题
     */
    public function setTitle(string $title): void;
    
    /**
     * 获取窗口标题
     */
    public function getTitle(): string;
    
    /**
     * 设置窗口大小
     */
    public function setSize(int $width, int $height): void;
    
    /**
     * 获取窗口大小
     */
    public function getSize(): array;
    
    /**
     * 设置窗口位置
     */
    public function setPosition(int $x, int $y): void;
    
    /**
     * 获取窗口位置
     */
    public function getPosition(): array;
    
    /**
     * 从 XML 布局加载
     */
    public function loadFromXml(string $xmlPath): bool;
    
    /**
     * 获取窗口句柄
     */
    public function getHandle(): ?object;
}