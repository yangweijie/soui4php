<?php

declare(strict_types=1);

namespace SOUI4PHP\Core;

/**
 * 按钮组件类
 */
class SouiButton extends SouiWidget
{
    protected bool $default = false;
    protected string $action = '';
    
    public function __construct(SouiWindow $window, string $name, string $text = '', int $x = 0, int $y = 0, int $width = 100, int $height = 30, bool $default = false)
    {
        parent::__construct($window, (string)\SOUI4PHP\Core\SouiWidgetType::BUTTON, $name, $x, $y, $width, $height);
        $this->default = $default;
        $this->action = '';
        
        // 设置按钮特定属性
        $this->setProperty("default", $default ? "true" : "false");
        if ($text) {
            $this->setText($text);
        }
    }
    
    /**
     * 设置为默认按钮
     */
    public function setDefault(bool $default): bool
    {
        $this->default = $default;
        return $this->setProperty("default", $default ? "true" : "false");
    }
    
    /**
     * 是否为默认按钮
     */
    public function isDefault(): bool
    {
        return $this->default;
    }
    
    /**
     * 设置动作
     */
    public function setAction(string $action): bool
    {
        $this->action = $action;
        return $this->setProperty("action", $action);
    }
    
    /**
     * 获取动作
     */
    public function getAction(): string
    {
        return $this->action;
    }
    
    /**
     * 点击按钮
     */
    public function click(): void
    {
        // 触发点击事件
        $eventManager = SouiEventManager::getInstance();
        $eventManager->dispatchCustomEvent('widget_click', $this, [
            'widget_name' => $this->name,
            'widget_type' => $this->type,
            'action' => $this->action
        ]);
    }
}