<?php

declare(strict_types=1);

namespace SOUI4PHP\Core;

/**
 * 标签组件类
 */
class SouiLabel extends SouiWidget
{
    protected string $alignment = 'left';
    protected bool $autoSize = false;
    
    public function __construct(SouiWindow $window, string $name, string $text = '', int $x = 0, int $y = 0, int $width = 100, int $height = 20)
    {
        parent::__construct($window, (string)\SOUI4PHP\Core\SouiWidgetType::LABEL, $name, $x, $y, $width, $height);
        
        // 设置标签特定属性
        $this->setProperty("alignment", "left");
        $this->setProperty("autosize", "false");
        
        if ($text) {
            $this->setText($text);
        }
    }
    
    /**
     * 设置对齐方式
     */
    public function setAlignment(string $alignment): bool
    {
        $validAlignments = ['left', 'center', 'right'];
        if (!in_array($alignment, $validAlignments)) {
            return false;
        }
        
        $this->alignment = $alignment;
        return $this->setProperty("alignment", $alignment);
    }
    
    /**
     * 获取对齐方式
     */
    public function getAlignment(): string
    {
        return $this->alignment;
    }
    
    /**
     * 设置自动大小
     */
    public function setAutoSize(bool $autoSize): bool
    {
        $this->autoSize = $autoSize;
        return $this->setProperty("autosize", $autoSize ? "true" : "false");
    }
    
    /**
     * 是否自动大小
     */
    public function isAutoSize(): bool
    {
        return $this->autoSize;
    }
}