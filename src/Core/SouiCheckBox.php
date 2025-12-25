<?php

declare(strict_types=1);

namespace SOUI4PHP\Core;

/**
 * 复选框组件类
 */
class SouiCheckBox extends SouiWidget
{
    protected bool $checked = false;
    protected bool $threeState = false;
    
    public function __construct(SouiWindow $window, string $name, string $text = '', int $x = 0, int $y = 0, int $width = 100, int $height = 20)
    {
        parent::__construct($window, (string)\SOUI4PHP\Core\SouiWidgetType::CHECKBOX, $name, $x, $y, $width, $height);
        
        // 设置复选框特定属性
        $this->setProperty("checked", "false");
        $this->setProperty("threestate", "false");
        
        if ($text) {
            $this->setText($text);
        }
    }
    
    /**
     * 设置选中状态
     */
    public function setChecked(bool $checked): bool
    {
        $this->checked = $checked;
        return $this->setProperty("checked", $checked ? "true" : "false");
    }
    
    /**
     * 是否选中
     */
    public function isChecked(): bool
    {
        return $this->checked;
    }
    
    /**
     * 设置三态模式
     */
    public function setThreeState(bool $threeState): bool
    {
        $this->threeState = $threeState;
        return $this->setProperty("threestate", $threeState ? "true" : "false");
    }
    
    /**
     * 是否为三态模式
     */
    public function isThreeState(): bool
    {
        return $this->threeState;
    }
    
    /**
     * 切换选中状态
     */
    public function toggle(): bool
    {
        return $this->setChecked(!$this->checked);
    }
}