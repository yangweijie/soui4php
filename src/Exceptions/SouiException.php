<?php

declare(strict_types=1);

namespace SOUI4PHP\Exceptions;

use Exception;

/**
 * SOUI 异常基类
 * 
 * 所有 SOUI4PHP 异常的基类
 */
class SouiException extends Exception
{
    /**
     * 错误上下文
     * @var array<string, mixed>
     */
    private array $context = [];

    /**
     * 错误代码
     * @var int
     */
    private int $errorCode = 0;

    /**
     * 构造函数
     * 
     * @param string $message 错误消息
     * @param int $code 错误代码
     * @param Exception|null $previous 前一个异常
     * @param array<string, mixed> $context 错误上下文
     */
    public function __construct(string $message = "", int $code = 0, ?Exception $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous);
        $this->errorCode = $code;
        $this->context = $context;
    }

    /**
     * 获取错误代码
     * 
     * @return int 错误代码
     */
    public function getErrorCode(): int
    {
        return $this->errorCode;
    }

    /**
     * 获取错误上下文
     * 
     * @return array<string, mixed> 错误上下文
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * 设置错误上下文
     * 
     * @param array<string, mixed> $context 错误上下文
     * @return self
     */
    public function setContext(array $context): self
    {
        $this->context = $context;
        return $this;
    }

    /**
     * 添加上下文信息
     * 
     * @param string $key 键
     * @param mixed $value 值
     * @return self
     */
    public function addContext(string $key, $value): self
    {
        $this->context[$key] = $value;
        return $this;
    }

    /**
     * 获取格式化的错误信息
     * 
     * @return string 格式化的错误信息
     */
    public function getFormattedMessage(): string
    {
        $message = $this->getMessage();
        
        if (!empty($this->context)) {
            $contextStr = json_encode($this->context, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $message .= "\n上下文: " . $contextStr;
        }
        
        if ($this->errorCode !== 0) {
            $message .= "\n错误代码: " . $this->errorCode;
        }
        
        return $message;
    }

    /**
     * 转换为字符串
     * 
     * @return string 字符串表示
     */
    public function __toString(): string
    {
        return __CLASS__ . ": " . $this->getFormattedMessage() . "\n" . $this->getTraceAsString();
    }
}
