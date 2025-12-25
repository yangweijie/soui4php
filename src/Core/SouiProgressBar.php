<?php

declare(strict_types=1);

namespace SOUI4PHP\Core;

/**
 * 进度条组件类
 */
class SouiProgressBar extends SouiWidget
{
    protected int $minimum = 0;
    protected int $maximum = 100;
    protected int $value = 0;
    protected bool $showText = false;
    
    public function __construct(SouiWindow $window, string $name, int $x = 0, int $y = 0, int $width = 200, int $height = 20)
    {
        parent::__construct($window, (string)\SOUI4PHP\Core\SouiWidgetType::PROGRESSBAR, $name, $x, $y, $width, $height);
        
        // 设置进度条特定属性
        $this->setProperty("minimum", "0");
        $this->setProperty("maximum", "100");
        $this->setProperty("value", "0");
        $this->setProperty("showtext", "false");
    }
    
    /**
     * 设置最小值
     */
    public function setMinimum(int $minimum): bool
    {
        $this->minimum = $minimum;
        $this->setProperty("minimum", (string)$minimum);
        return $this->setValue($this->value); // 确保当前值在范围内
    }
    
    /**
     * 获取最小值
     */
    public function getMinimum(): int
    {
        return $this->minimum;
    }
    
    /**
     * 设置最大值
     */
    public function setMaximum(int $maximum): bool
    {
        $this->maximum = $maximum;
        $this->setProperty("maximum", (string)$maximum);
        return $this->setValue($this->value); // 确保当前值在范围内
    }
    
    /**
     * 获取最大值
     */
    public function getMaximum(): int
    {
        return $this->maximum;
    }
    
    /**
     * 设置当前值
     */
    public function setValue(int $value): bool
    {
        // 确保值在范围内
        $value = max($this->minimum, min($this->maximum, $value));
        $this->value = $value;
        
        try {
            $result = $this->ffi->getFFI()->soui_progressbar_set_value($this->handle, $value);
            if ($result === 0) {
                $this->setProperty("value", (string)$value);
                return true;
            }
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }
    
    /**
     * 获取当前值
     */
    public function getValue(): int
    {
        try {
            $value = $this->ffi->getFFI()->soui_progressbar_get_value($this->handle);
            return $value;
        } catch (\Throwable $e) {
            return 0;
        }
    }
    
    /**
     * 增加进度
     */
    public function increment(int $amount = 1): bool
    {
        return $this->setValue($this->value + $amount);
    }
    
    /**
     * 设置是否显示文本
     */
    public function setShowText(bool $showText): bool
    {
        $this->showText = $showText;
        return $this->setProperty("showtext", $showText ? "true" : "false");
    }
    
    /**
     * 是否显示文本
     */
    public function isShowText(): bool
    {
        return $this->showText;
    }
    
    /**
     * 获取百分比
     */
    public function getPercentage(): float
    {
        $range = $this->maximum - $this->minimum;
        if ($range <= 0) {
            return 0.0;
        }
        return (($this->value - $this->minimum) / $range) * 100.0;
    }
}