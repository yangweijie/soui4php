<?php

declare(strict_types=1);

namespace SOUI4PHP\Core;

use SOUI4PHP\FFI\SouiFFI;
use SOUI4PHP\Events\SouiEventManager;
use SOUI4PHP\Events\SouiEvent;
use SOUI4PHP\Events\SouiEventTypes;
use SOUI4PHP\Exceptions\SouiException;
use SOUI4PHP\Exceptions\SouiRuntimeException;

/**
 * SOUI 消息循环管理器
 * 
 * 负责管理应用程序的消息循环、事件分发和生命周期
 */
class SouiMessageLoop
{
    private SouiFFI $ffi;
    private SouiEventManager $eventManager;
    
    /**
     * 消息循环状态
     */
    private bool $running = false;
    private bool $paused = false;
    
    /**
     * 消息队列
     * @var array<string, mixed>
     */
    private array $messageQueue = [];
    
    /**
     * 定时器列表
     * @var array<string, mixed>
     */
    private array $timers = [];
    
    /**
     * 异步任务列表
     * @var array<string, mixed>
     */
    private array $asyncTasks = [];
    
    /**
     * 循环配置
     * @var array<string, mixed>
     */
    private array $config = [
        'max_queue_size' => 1000,
        'message_timeout' => 30.0, // 秒
        'timer_precision' => 10, // 毫秒
        'enable_async_tasks' => true,
        'max_async_tasks' => 100
    ];
    
    /**
     * 性能统计
     * @var array<string, mixed>
     */
    private array $statistics = [
        'messages_processed' => 0,
        'timers_fired' => 0,
        'async_tasks_completed' => 0,
        'loop_iterations' => 0,
        'average_iteration_time' => 0,
        'start_time' => 0,
        'last_iteration_time' => 0
    ];
    
    public function __construct()
    {
        $this->ffi = SouiFFI::getInstance();
        $this->eventManager = SouiEventManager::getInstance();
    }
    
    /**
     * 设置配置
     * 
     * @param array<string, mixed> $config 配置数组
     */
    public function setConfig(array $config): void
    {
        $this->config = array_merge($this->config, $config);
    }
    
    /**
     * 启动消息循环
     * 
     * @param bool $block 是否阻塞运行
     * @throws SouiRuntimeException
     */
    public function start(bool $block = true): void
    {
        if ($this->running) {
            throw SouiRuntimeException::invalidState('stopped', 'running');
        }
        
        $this->running = true;
        $this->paused = false;
        $this->statistics['start_time'] = microtime(true);
        
        try {
            // 在真实环境中启动 C++ 消息循环
            if ($this->ffi->isLoaded()) {
                $result = $this->ffi->soui_start_message_loop();
                if ($result !== 0) {
                    throw new SouiRuntimeException('Failed to start native message loop');
                }
            }
            
            // 分发应用程序启动事件
            $this->eventManager->dispatchCustomEvent(
                SouiEventTypes::APP_START,
                $this,
                ['timestamp' => microtime(true)]
            );
            
            if ($block) {
                $this->runLoop();
            }
            
        } catch (\Exception $e) {
            $this->running = false;
            throw new SouiRuntimeException('Failed to start message loop', 0, $e);
        }
    }
    
    /**
     * 停止消息循环
     */
    public function stop(): void
    {
        if (!$this->running) {
            return;
        }
        
        $this->running = false;
        
        try {
            // 在真实环境中停止 C++ 消息循环
            if ($this->ffi->isLoaded()) {
                $this->ffi->soui_stop_message_loop();
            }
            
            // 分发应用程序停止事件
            $this->eventManager->dispatchCustomEvent(
                SouiEventTypes::APP_STOP,
                $this,
                [
                    'timestamp' => microtime(true),
                    'statistics' => $this->getStatistics()
                ]
            );
            
        } catch (\Exception $e) {
            throw new SouiRuntimeException('Failed to stop message loop', 0, $e);
        }
    }
    
    /**
     * 暂停消息循环
     */
    public function pause(): void
    {
        if (!$this->running || $this->paused) {
            return;
        }
        
        $this->paused = true;
        
        // 分发应用程序暂停事件
        $this->eventManager->dispatchCustomEvent(
            SouiEventTypes::APP_SUSPEND,
            $this,
            ['timestamp' => microtime(true)]
        );
    }
    
    /**
     * 恢复消息循环
     */
    public function resume(): void
    {
        if (!$this->running || !$this->paused) {
            return;
        }
        
        $this->paused = false;
        
        // 分发应用程序恢复事件
        $this->eventManager->dispatchCustomEvent(
            SouiEventTypes::APP_RESUME,
            $this,
            ['timestamp' => microtime(true)]
        );
    }
    
    /**
     * 检查循环是否运行中
     * 
     * @return bool
     */
    public function isRunning(): bool
    {
        return $this->running;
    }
    
    /**
     * 检查循环是否暂停
     * 
     * @return bool
     */
    public function isPaused(): bool
    {
        return $this->paused;
    }
    
    /**
     * 主消息循环
     */
    private function runLoop(): void
    {
        while ($this->running) {
            $iterationStartTime = microtime(true);
            
            try {
                if ($this->paused) {
                    usleep(100000); // 100ms
                    continue;
                }
                
                // 处理消息队列
                $this->processMessageQueue();
                
                // 处理定时器
                $this->processTimers();
                
                // 处理异步任务
                $this->processAsyncTasks();
                
                // 处理系统消息
                $this->processSystemMessages();
                
                // 更新统计信息
                $this->updateStatistics($iterationStartTime);
                
                // 短暂休眠以避免 CPU 占用过高
                usleep($this->config['timer_precision'] * 1000);
                
            } catch (\Exception $e) {
                // 捕获循环中的异常，记录并继续运行
                $this->handleLoopException($e);
            }
        }
    }
    
    /**
     * 处理消息队列
     */
    private function processMessageQueue(): void
    {
        if (empty($this->messageQueue)) {
            return;
        }
        
        $processedCount = 0;
        $maxProcess = min(50, count($this->messageQueue)); // 每次最多处理 50 条消息
        
        while (!empty($this->messageQueue) && $processedCount < $maxProcess) {
            $message = array_shift($this->messageQueue);
            $this->processMessage($message);
            $processedCount++;
            $this->statistics['messages_processed']++;
        }
        
        // 检查队列大小限制
        if (count($this->messageQueue) > $this->config['max_queue_size']) {
            // 移除最旧的消息
            $removeCount = count($this->messageQueue) - $this->config['max_queue_size'];
            $this->messageQueue = array_slice($this->messageQueue, $removeCount);
        }
    }
    
    /**
     * 处理单个消息
     * 
     * @param array<string, mixed> $message 消息数据
     */
    private function processMessage(array $message): void
    {
        try {
            $type = $message['type'] ?? 'unknown';
            $data = $message['data'] ?? [];
            
            // 创建事件并分发
            $event = new SouiEvent($type, $this, $data);
            $this->eventManager->dispatchEvent($event);
            
        } catch (\Exception $e) {
            throw new SouiRuntimeException("Failed to process message: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 处理定时器
     */
    private function processTimers(): void
    {
        if (empty($this->timers)) {
            return;
        }
        
        $currentTime = microtime(true);
        $timersToFire = [];
        
        foreach ($this->timers as $timerId => $timer) {
            if ($currentTime >= $timer['next_fire']) {
                $timersToFire[] = $timerId;
            }
        }
        
        foreach ($timersToFire as $timerId) {
            $this->fireTimer($timerId);
        }
    }
    
    /**
     * 触发定时器
     * 
     * @param string $timerId 定时器 ID
     */
    private function fireTimer(string $timerId): void
    {
        if (!isset($this->timers[$timerId])) {
            return;
        }
        
        $timer = $this->timers[$timerId];
        
        try {
            // 调用定时器回调
            $callback = $timer['callback'];
            $callback($timerId, $timer['data']);
            
            // 更新统计
            $this->statistics['timers_fired']++;
            
            // 如果是重复定时器，计算下次触发时间
            if ($timer['repeat']) {
                $timer['next_fire'] = microtime(true) + $timer['interval'];
                $timer['fire_count']++;
            } else {
                // 一次性定时器，移除
                unset($this->timers[$timerId]);
                return;
            }
            
        } catch (\Exception $e) {
            throw new SouiRuntimeException("Timer callback failed: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 处理异步任务
     */
    private function processAsyncTasks(): void
    {
        if (!$this->config['enable_async_tasks'] || empty($this->asyncTasks)) {
            return;
        }
        
        $completedTasks = [];
        
        foreach ($this->asyncTasks as $taskId => $task) {
            if ($task['status'] === 'completed') {
                $completedTasks[] = $taskId;
                
                // 调用完成回调
                if ($task['completion_callback']) {
                    try {
                        $callback = $task['completion_callback'];
                        $callback($task['result'], $task['error']);
                    } catch (\Exception $e) {
                        // 忽略回调错误
                    }
                }
                
                $this->statistics['async_tasks_completed']++;
            } elseif ($task['status'] === 'failed') {
                $completedTasks[] = $taskId;
                
                // 调用错误回调
                if ($task['error_callback']) {
                    try {
                        $callback = $task['error_callback'];
                        $callback($task['error']);
                    } catch (\Exception $e) {
                        // 忽略回调错误
                    }
                }
            }
        }
        
        // 移除已完成的任务
        foreach ($completedTasks as $taskId) {
            unset($this->asyncTasks[$taskId]);
        }
        
        // 检查任务数量限制
        if (count($this->asyncTasks) > $this->config['max_async_tasks']) {
            // 移除最旧的任务
            $removeCount = count($this->asyncTasks) - $this->config['max_async_tasks'];
            $this->asyncTasks = array_slice($this->asyncTasks, $removeCount, null, true);
        }
    }
    
    /**
     * 处理系统消息
     */
    private function processSystemMessages(): void
    {
        if (!$this->ffi->isLoaded()) {
            return;
        }
        
        try {
            // 在真实环境中处理系统消息
            $systemMessages = $this->ffi->soui_process_system_messages();
            
            if ($systemMessages && is_array($systemMessages)) {
                foreach ($systemMessages as $systemMessage) {
                    $this->postMessage('system', $systemMessage);
                }
            }
            
        } catch (\Exception $e) {
            throw new SouiRuntimeException("Failed to process system messages: " . $e->getMessage(), 0, $e);
        }
    }
    
    /**
     * 更新统计信息
     * 
     * @param float $iterationStartTime 迭代开始时间
     */
    private function updateStatistics(float $iterationStartTime): void
    {
        $iterationTime = microtime(true) - $iterationStartTime;
        
        $this->statistics['loop_iterations']++;
        $this->statistics['last_iteration_time'] = $iterationTime;
        
        // 计算平均迭代时间
        if ($this->statistics['loop_iterations'] > 0) {
            $totalTime = microtime(true) - $this->statistics['start_time'];
            $this->statistics['average_iteration_time'] = $totalTime / $this->statistics['loop_iterations'];
        }
    }
    
    /**
     * 处理循环异常
     * 
     * @param \Exception $e 异常
     */
    private function handleLoopException(\Exception $e): void
    {
        // 记录异常但继续运行
        error_log("Message loop exception: " . $e->getMessage());
        
        // 可以选择在严重错误时停止循环
        if ($e instanceof SouiRuntimeException && $e->getSeverity() === 'critical') {
            $this->stop();
        }
    }
    
    /**
     * 投递消息
     * 
     * @param string $type 消息类型
     * @param mixed $data 消息数据
     * @param float $priority 优先级
     * @return bool 是否成功投递
     */
    public function postMessage(string $type, $data, float $priority = 0.0): bool
    {
        if (!$this->running) {
            return false;
        }
        
        $message = [
            'type' => $type,
            'data' => $data,
            'priority' => $priority,
            'timestamp' => microtime(true)
        ];
        
        // 检查队列大小限制
        if (count($this->messageQueue) >= $this->config['max_queue_size']) {
            return false;
        }
        
        $this->messageQueue[] = $message;
        
        // 按优先级排序
        usort($this->messageQueue, function($a, $b) {
            return $b['priority'] <=> $a['priority'];
        });
        
        return true;
    }
    
    /**
     * 创建定时器
     * 
     * @param float $interval 间隔时间（秒）
     * @param callable $callback 回调函数
     * @param bool $repeat 是否重复
     * @param mixed $data 用户数据
     * @return string 定时器 ID
     */
    public function createTimer(float $interval, callable $callback, bool $repeat = false, $data = null): string
    {
        $timerId = uniqid('timer_', true);
        
        $this->timers[$timerId] = [
            'interval' => $interval,
            'callback' => $callback,
            'repeat' => $repeat,
            'data' => $data,
            'next_fire' => microtime(true) + $interval,
            'fire_count' => 0,
            'created_time' => microtime(true)
        ];
        
        return $timerId;
    }
    
    /**
     * 销毁定时器
     * 
     * @param string $timerId 定时器 ID
     * @return bool 是否成功销毁
     */
    public function destroyTimer(string $timerId): bool
    {
        if (isset($this->timers[$timerId])) {
            unset($this->timers[$timerId]);
            return true;
        }
        
        return false;
    }
    
    /**
     * 创建异步任务
     * 
     * @param callable $task 任务函数
     * @param callable|null $completionCallback 完成回调
     * @param callable|null $ errorCallback 错误回调
     * @return string 任务 ID
     */
    public function createAsyncTask(callable $task, ?callable $completionCallback = null, ?callable $errorCallback = null): string
    {
        if (!$this->config['enable_async_tasks']) {
            throw new SouiRuntimeException('Async tasks are disabled');
        }
        
        $taskId = uniqid('task_', true);
        
        $this->asyncTasks[$taskId] = [
            'task' => $task,
            'completion_callback' => $completionCallback,
            'error_callback' => $errorCallback,
            'status' => 'pending',
            'result' => null,
            'error' => null,
            'created_time' => microtime(true)
        ];
        
        // 在实际应用中，这里应该使用真正的异步机制
        // 这里为了简化，立即执行任务
        $this->executeAsyncTask($taskId);
        
        return $taskId;
    }
    
    /**
     * 执行异步任务
     * 
     * @param string $taskId 任务 ID
     */
    private function executeAsyncTask(string $taskId): void
    {
        if (!isset($this->asyncTasks[$taskId])) {
            return;
        }
        
        $task = &$this->asyncTasks[$taskId];
        
        try {
            $task['status'] = 'running';
            $result = ($task['task'])();
            $task['result'] = $result;
            $task['status'] = 'completed';
            
        } catch (\Exception $e) {
            $task['error'] = $e;
            $task['status'] = 'failed';
        }
    }
    
    /**
     * 获取统计信息
     * 
     * @return array<string, mixed> 统计信息
     */
    public function getStatistics(): array
    {
        $stats = $this->statistics;
        
        // 添加实时统计
        $stats['current_time'] = microtime(true);
        $stats['uptime'] = $stats['current_time'] - $stats['start_time'];
        $stats['queue_size'] = count($this->messageQueue);
        $stats['active_timers'] = count($this->timers);
        $stats['active_async_tasks'] = count($this->asyncTasks);
        $stats['memory_usage'] = memory_get_usage(true);
        $stats['peak_memory'] = memory_get_peak_usage(true);
        
        return $stats;
    }
    
    /**
     * 获取消息队列状态
     * 
     * @return array<string, mixed> 队列状态
     */
    public function getQueueStatus(): array
    {
        return [
            'size' => count($this->messageQueue),
            'max_size' => $this->config['max_queue_size'],
            'oldest_message' => !empty($this->messageQueue) ? $this->messageQueue[0]['timestamp'] : null,
            'newest_message' => !empty($this->messageQueue) ? end($this->messageQueue)['timestamp'] : null,
            'message_types' => array_count_values(array_column($this->messageQueue, 'type'))
        ];
    }
    
    /**
     * 获取定时器状态
     * 
     * @return array<string, mixed> 定时器状态
     */
    public function getTimerStatus(): array
    {
        $status = [
            'count' => count($this->timers),
            'next_fire' => null,
            'timer_types' => []
        ];
        
        if (!empty($this->timers)) {
            $nextFireTimes = array_column($this->timers, 'next_fire');
            $status['next_fire'] = min($nextFireTimes);
            
            foreach ($this->timers as $timer) {
                $type = $timer['repeat'] ? 'repeating' : 'single';
                $status['timer_types'][$type] = ($status['timer_types'][$type] ?? 0) + 1;
            }
        }
        
        return $status;
    }
    
    /**
     * 清空消息队列
     */
    public function clearQueue(): void
    {
        $this->messageQueue = [];
    }
    
    /**
     * 清除所有定时器
     */
    public function clearTimers(): void
    {
        $this->timers = [];
    }
    
    /**
     * 清除所有异步任务
     */
    public function clearAsyncTasks(): void
    {
        $this->asyncTasks = [];
    }
}