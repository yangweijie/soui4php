<?php

declare(strict_types=1);

namespace SOUI4PHP\Exceptions;

/**
 * SOUI 运行时异常
 * 
 * 用于表示运行时发生的错误
 */
class SouiRuntimeException extends SouiException
{
    /**
     * 错误代码常量
     */
    public const ERR_INVALID_OPERATION = 1001;
    public const ERR_RESOURCE_NOT_FOUND = 1002;
    public const ERR_INVALID_STATE = 1003;
    public const ERR_TIMEOUT = 1004;
    public const ERR_PERMISSION_DENIED = 1005;
    public const ERR_INVALID_PARAMETER = 1006;
    public const ERR_OPERATION_FAILED = 1007;
    public const ERR_RESOURCE_BUSY = 1008;
    public const ERR_QUOTA_EXCEEDED = 1009;
    public const ERR_PROTOCOL_ERROR = 1010;
    
    /**
     * @param string $message 错误消息
     * @param int $code 错误代码
     * @param \Throwable|null $previous 前一个异常
     * @param string|null $file 错误文件
     * @param int|null $line 错误行号
     */
    public function __construct(
        string $message = "",
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, $context);
    }
    
    /**
     * 创建无效操作异常
     * 
     * @param string $operation 操作名称
     * @param string $reason 原因
     * @return self
     */
    public static function invalidOperation(string $operation, string $reason = ''): self
    {
        $message = "Invalid operation: {$operation}";
        if ($reason) {
            $message .= " - {$reason}";
        }
        
        return new self($message, self::ERR_INVALID_OPERATION);
    }
    
    /**
     * 创建资源未找到异常
     * 
     * @param string $resourceType 资源类型
     * @param string $resourceName 资源名称
     * @return self
     */
    public static function resourceNotFound(string $resourceType, string $resourceName): self
    {
        $message = "Resource not found: {$resourceType} '{$resourceName}'";
        return new self($message, self::ERR_RESOURCE_NOT_FOUND);
    }
    
    /**
     * 创建无效状态异常
     * 
     * @param string $expectedState 期望状态
     * @param string $actualState 实际状态
     * @return self
     */
    public static function invalidState(string $expectedState, string $actualState): self
    {
        $message = "Invalid state: expected '{$expectedState}', got '{$actualState}'";
        return new self($message, self::ERR_INVALID_STATE);
    }
    
    /**
     * 创建超时异常
     * 
     * @param string $operation 操作名称
     * @param float $timeout 超时时间（秒）
     * @return self
     */
    public static function timeout(string $operation, float $timeout): self
    {
        $message = "Operation '{$operation}' timed out after {$timeout} seconds";
        return new self($message, self::ERR_TIMEOUT);
    }
    
    /**
     * 创建权限拒绝异常
     * 
     * @param string $resource 资源
     * @param string $action 操作
     * @return self
     */
    public static function permissionDenied(string $resource, string $action): self
    {
        $message = "Permission denied: {$action} on {$resource}";
        return new self($message, self::ERR_PERMISSION_DENIED);
    }
    
    /**
     * 创建无效参数异常
     * 
     * @param string $parameter 参数名
     * @param string $reason 原因
     * @return self
     */
    public static function invalidParameter(string $parameter, string $reason = ''): self
    {
        $message = "Invalid parameter: {$parameter}";
        if ($reason) {
            $message .= " - {$reason}";
        }
        
        return new self($message, self::ERR_INVALID_PARAMETER);
    }
    
    /**
     * 创建操作失败异常
     * 
     * @param string $operation 操作名称
     * @param string $reason 失败原因
     * @return self
     */
    public static function operationFailed(string $operation, string $reason = ''): self
    {
        $message = "Operation failed: {$operation}";
        if ($reason) {
            $message .= " - {$reason}";
        }
        
        return new self($message, self::ERR_OPERATION_FAILED);
    }
    
    /**
     * 创建资源忙异常
     * 
     * @param string $resource 资源名称
     * @return self
     */
    public static function resourceBusy(string $resource): self
    {
        $message = "Resource busy: {$resource}";
        return new self($message, self::ERR_RESOURCE_BUSY);
    }
    
    /**
     * 创建配额超限异常
     * 
     * @param string $resource 资源类型
     * @param int $limit 限制
     * @param int $current 当前值
     * @return self
     */
    public static function quotaExceeded(string $resource, int $limit, int $current): self
    {
        $message = "Quota exceeded for {$resource}: {$current}/{$limit}";
        return new self($message, self::ERR_QUOTA_EXCEEDED);
    }
    
    /**
     * 创建协议错误异常
     * 
     * @param string $protocol 协议名称
     * @param string $error 错误描述
     * @return self
     */
    public static function protocolError(string $protocol, string $error): self
    {
        $message = "Protocol error in {$protocol}: {$error}";
        return new self($message, self::ERR_PROTOCOL_ERROR);
    }
    
    /**
     * 获取错误代码描述
     * 
     * @param int $code 错误代码
     * @return string 描述
     */
    public static function getErrorCodeDescription(int $code): string
    {
        return match ($code) {
            self::ERR_INVALID_OPERATION => 'Invalid operation',
            self::ERR_RESOURCE_NOT_FOUND => 'Resource not found',
            self::ERR_INVALID_STATE => 'Invalid state',
            self::ERR_TIMEOUT => 'Operation timeout',
            self::ERR_PERMISSION_DENIED => 'Permission denied',
            self::ERR_INVALID_PARAMETER => 'Invalid parameter',
            self::ERR_OPERATION_FAILED => 'Operation failed',
            self::ERR_RESOURCE_BUSY => 'Resource busy',
            self::ERR_QUOTA_EXCEEDED => 'Quota exceeded',
            self::ERR_PROTOCOL_ERROR => 'Protocol error',
            default => 'Unknown error code'
        };
    }
    
    /**
     * 检查是否为系统错误
     * 
     * @return bool
     */
    public function isSystemError(): bool
    {
        return in_array($this->code, [
            self::ERR_PERMISSION_DENIED,
            self::ERR_RESOURCE_BUSY,
            self::ERR_QUOTA_EXCEEDED
        ]);
    }
    
    /**
     * 检查是否为可重试错误
     * 
     * @return bool
     */
    public function isRetryable(): bool
    {
        return in_array($this->code, [
            self::ERR_TIMEOUT,
            self::ERR_RESOURCE_BUSY,
            self::ERR_OPERATION_FAILED
        ]);
    }
    
    /**
     * 检查是否为用户错误
     * 
     * @return bool
     */
    public function isUserError(): bool
    {
        return in_array($this->code, [
            self::ERR_INVALID_PARAMETER,
            self::ERR_INVALID_OPERATION,
            self::ERR_PERMISSION_DENIED
        ]);
    }
    
    /**
     * 获取建议的重试延迟（秒）
     * 
     * @return float 延迟时间
     */
    public function getRetryDelay(): float
    {
        return match ($this->code) {
            self::ERR_TIMEOUT => 1.0,
            self::ERR_RESOURCE_BUSY => 0.5,
            self::ERR_OPERATION_FAILED => 2.0,
            default => 0.0
        };
    }
    
    /**
     * 获取错误严重程度
     * 
     * @return string 严重程度 (low, medium, high, critical)
     */
    public function getSeverity(): string
    {
        return match ($this->code) {
            self::ERR_INVALID_PARAMETER,
            self::ERR_INVALID_OPERATION => 'low',
            
            self::ERR_RESOURCE_NOT_FOUND,
            self::ERR_INVALID_STATE,
            self::ERR_OPERATION_FAILED => 'medium',
            
            self::ERR_TIMEOUT,
            self::ERR_RESOURCE_BUSY,
            self::ERR_QUOTA_EXCEEDED => 'high',
            
            self::ERR_PERMISSION_DENIED,
            self::ERR_PROTOCOL_ERROR => 'critical',
            
            default => 'medium'
        };
    }
    
    /**
     * 转换为数组表示
     * 
     * @return array<string, mixed> 数组表示
     */
    public function toArray(): array
    {
        return [
            'type' => static::class,
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'code_description' => self::getErrorCodeDescription($this->getCode()),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'severity' => $this->getSeverity(),
            'is_system_error' => $this->isSystemError(),
            'is_retryable' => $this->isRetryable(),
            'is_user_error' => $this->isUserError(),
            'retry_delay' => $this->getRetryDelay(),
            'trace' => $this->getTrace()
        ];
    }
    
    /**
     * 转换为 JSON 字符串
     * 
     * @return string JSON 字符串
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * 从数组创建异常
     * 
     * @param array<string, mixed> $data 数组数据
     * @return self 异常实例
     */
    public static function fromArray(array $data): self
    {
        $exception = new self(
            $data['message'] ?? '',
            $data['code'] ?? 0,
            null,
            $data['file'] ?? null,
            $data['line'] ?? null
        );
        
        return $exception;
    }
    
    /**
     * 从 JSON 字符串创建异常
     * 
     * @param string $json JSON 字符串
     * @return self 异常实例
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true);
        if ($data === null) {
            throw new self('Invalid JSON data');
        }
        
        return self::fromArray($data);
    }
    
    /**
     * 记录异常到日志
     * 
     * @param string $level 日志级别
     * @return void
     */
    public function log(string $level = 'error'): void
    {
        $message = sprintf(
            '[%s] %s: %s in %s:%d',
            $level,
            static::class,
            $this->getMessage(),
            $this->getFile(),
            $this->getLine()
        );
        
        error_log($message);
    }
    
    /**
     * 获取用户友好的错误消息
     * 
     * @return string 用户友好的消息
     */
    public function getUserFriendlyMessage(): string
    {
        return match ($this->code) {
            self::ERR_INVALID_PARAMETER => '提供的参数无效，请检查输入。',
            self::ERR_RESOURCE_NOT_FOUND => '请求的资源不存在。',
            self::ERR_TIMEOUT => '操作超时，请稍后重试。',
            self::ERR_PERMISSION_DENIED => '没有权限执行此操作。',
            self::ERR_RESOURCE_BUSY => '资源正忙，请稍后重试。',
            self::ERR_QUOTA_EXCEEDED => '已达到使用限制。',
            default => '发生了未知错误，请联系技术支持。'
        };
    }
}