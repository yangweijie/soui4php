<?php
declare(strict_types=1);

namespace SOUI4PHP\Core\Interfaces;

/**
 * 应用程序接口定义
 */
interface ApplicationInterface
{
    /**
     * 初始化应用程序
     */
    public function initialize(): void;
    
    /**
     * 运行应用程序主循环
     */
    public function run(): void;
    
    /**
     * 退出应用程序
     */
    public function quit(): void;
    
    /**
     * 检查应用程序是否正在运行
     */
    public function isRunning(): bool;
    
    /**
     * 获取应用程序实例
     */
    public function getInstance(): ?object;
    
    /**
     * 设置应用程序配置
     */
    public function setConfig(array $config): void;
    
    /**
     * 获取应用程序配置
     */
    public function getConfig(): array;
}