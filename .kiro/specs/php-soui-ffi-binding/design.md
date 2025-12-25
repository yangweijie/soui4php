# 设计文档

## 概述

本设计文档描述了使用 PHP FFI (Foreign Function Interface) 为 SOUI4 GUI 库创建 PHP 语言绑定的技术方案。该绑定将使 PHP 开发者能够使用 SOUI4 框架开发跨平台桌面 GUI 应用程序。

SOUI4 是一个轻量级的跨平台客户端开发框架，支持 Windows、Linux、MacOS 等平台。通过 PHP FFI，我们将创建一个中间层，将 SOUI4 的 C++ API 暴露给 PHP，同时提供类型安全、内存管理和错误处理。

## 架构

### 整体架构

```mermaid
graph TB
    A[PHP 应用程序] --> B[PHP SOUI 绑定层]
    B --> C[PHP FFI 接口]
    C --> D[SOUI4 C++ 包装器]
    D --> E[SOUI4 核心库]
    E --> F[操作系统 GUI API]
    
    subgraph "跨平台支持"
        G[Windows DLL]
        H[Linux SO]
        I[macOS dylib]
    end
    
    D --> G
    D --> H
    D --> I
```

### 分层架构

1. **PHP 应用层**: 用户的 PHP GUI 应用程序代码
2. **PHP 绑定层**: 提供面向对象的 PHP API，封装底层 FFI 调用
3. **FFI 接口层**: 使用 PHP FFI 与 C++ 库进行交互
4. **C++ 包装器层**: 简化的 C 风格接口，包装 SOUI4 的 C++ API
5. **SOUI4 核心层**: SOUI4 GUI 框架本身
6. **平台层**: 各操作系统的原生 GUI API

## 组件和接口

### 核心组件

#### 1. SouiApplication 类
负责应用程序的初始化和生命周期管理。

```php
class SouiApplication {
    private FFI $ffi;
    private CData $app_instance;
    
    public function __construct(string $config_path = null);
    public function initialize(): bool;
    public function run(): int;
    public function quit(int $exit_code = 0): void;
    public function cleanup(): void;
}
```

#### 2. SouiWindow 类
窗口管理和操作。

```php
class SouiWindow {
    private FFI $ffi;
    private CData $window_handle;
    
    public function __construct(string $title = "", int $width = 800, int $height = 600);
    public function show(): void;
    public function hide(): void;
    public function close(): void;
    public function setTitle(string $title): void;
    public function setSize(int $width, int $height): void;
    public function setPosition(int $x, int $y): void;
    public function loadLayout(string $xml_path): bool;
}
```

#### 3. SouiWidget 类
UI 组件的基类。

```php
abstract class SouiWidget {
    protected FFI $ffi;
    protected CData $widget_handle;
    protected string $widget_id;
    
    public function getId(): string;
    public function setVisible(bool $visible): void;
    public function isVisible(): bool;
    public function setText(string $text): void;
    public function getText(): string;
    public function setEnabled(bool $enabled): void;
    public function isEnabled(): bool;
}
```

#### 4. SouiEventManager 类
事件处理和回调管理。

```php
class SouiEventManager {
    private array $event_handlers = [];
    private FFI $ffi;
    
    public function addEventListener(string $widget_id, string $event_type, callable $handler): void;
    public function removeEventListener(string $widget_id, string $event_type): void;
    public function dispatchEvent(string $widget_id, string $event_type, array $data): void;
}
```

#### 5. SouiResourceManager 类
资源管理（图片、字体、样式等）。

```php
class SouiResourceManager {
    private FFI $ffi;
    private array $loaded_resources = [];
    
    public function loadImage(string $path, string $name): bool;
    public function loadFont(string $path, string $name): bool;
    public function loadStyleSheet(string $path): bool;
    public function getResource(string $name): ?CData;
}
```

### C++ 包装器接口

为了简化 PHP FFI 的使用，我们需要创建一个 C 风格的包装器库：

```c
// soui_wrapper.h
#ifdef __cplusplus
extern "C" {
#endif

typedef struct SouiApp SouiApp;
typedef struct SouiWindow SouiWindow;
typedef struct SouiWidget SouiWidget;

// 应用程序接口
SouiApp* soui_app_create(const char* config_path);
int soui_app_initialize(SouiApp* app);
int soui_app_run(SouiApp* app);
void soui_app_quit(SouiApp* app, int exit_code);
void soui_app_destroy(SouiApp* app);

// 窗口接口
SouiWindow* soui_window_create(SouiApp* app, const char* title, int width, int height);
void soui_window_show(SouiWindow* window);
void soui_window_hide(SouiWindow* window);
void soui_window_close(SouiWindow* window);
int soui_window_load_layout(SouiWindow* window, const char* xml_path);
void soui_window_destroy(SouiWindow* window);

// 组件接口
SouiWidget* soui_widget_find_by_id(SouiWindow* window, const char* id);
void soui_widget_set_text(SouiWidget* widget, const char* text);
char* soui_widget_get_text(SouiWidget* widget);
void soui_widget_set_visible(SouiWidget* widget, int visible);
int soui_widget_is_visible(SouiWidget* widget);

// 事件接口
typedef void (*EventCallback)(const char* widget_id, const char* event_type, void* data);
void soui_event_set_callback(SouiApp* app, EventCallback callback);

// 资源接口
int soui_resource_load_image(SouiApp* app, const char* path, const char* name);
int soui_resource_load_font(SouiApp* app, const char* path, const char* name);

#ifdef __cplusplus
}
#endif
```

## 数据模型

### FFI 类型定义

```php
// FFI 类型定义文件 soui_types.h
$ffi_definitions = '
typedef struct SouiApp SouiApp;
typedef struct SouiWindow SouiWindow;
typedef struct SouiWidget SouiWidget;

typedef struct {
    int x, y, width, height;
} SouiRect;

typedef struct {
    unsigned char r, g, b, a;
} SouiColor;

typedef struct {
    char* widget_id;
    char* event_type;
    void* data;
    int data_size;
} SouiEvent;

// 函数声明
SouiApp* soui_app_create(const char* config_path);
int soui_app_initialize(SouiApp* app);
int soui_app_run(SouiApp* app);
void soui_app_quit(SouiApp* app, int exit_code);
void soui_app_destroy(SouiApp* app);

SouiWindow* soui_window_create(SouiApp* app, const char* title, int width, int height);
void soui_window_show(SouiWindow* window);
void soui_window_hide(SouiWindow* window);
void soui_window_close(SouiWindow* window);
int soui_window_load_layout(SouiWindow* window, const char* xml_path);
void soui_window_destroy(SouiWindow* window);

SouiWidget* soui_widget_find_by_id(SouiWindow* window, const char* id);
void soui_widget_set_text(SouiWidget* widget, const char* text);
char* soui_widget_get_text(SouiWidget* widget);
void soui_widget_set_visible(SouiWidget* widget, int visible);
int soui_widget_is_visible(SouiWidget* widget);

typedef void (*EventCallback)(const char* widget_id, const char* event_type, void* data);
void soui_event_set_callback(SouiApp* app, EventCallback callback);

int soui_resource_load_image(SouiApp* app, const char* path, const char* name);
int soui_resource_load_font(SouiApp* app, const char* path, const char* name);
';
```

### 配置数据模型

```php
class SouiConfig {
    public string $library_path;
    public string $resource_path;
    public array $platform_specific = [];
    public bool $debug_mode = false;
    
    public static function fromArray(array $config): self;
    public function toArray(): array;
    public function validate(): bool;
}
```

## 正确性属性

*属性是一个特征或行为，应该在系统的所有有效执行中保持为真——本质上，是关于系统应该做什么的正式声明。属性作为人类可读规范和机器可验证正确性保证之间的桥梁。*

### 属性反思

在编写正确性属性之前，我对预工作分析中识别的可测试属性进行了反思，以消除冗余：

- **初始化和清理属性**：属性 1（初始化成功）和属性 4（资源清理）可以合并为一个综合的生命周期管理属性
- **窗口管理属性**：属性 5（窗口创建）和属性 6（窗口属性设置）可以合并为一个窗口操作属性
- **错误处理属性**：多个错误处理相关的属性（1.2, 3.2, 5.3, 9.1, 9.2）可以合并为一个统一的异常处理属性
- **资源管理属性**：属性 12（图片加载）、属性 14（字体加载）和属性 15（资源清理）可以合并为一个资源管理属性

### 核心正确性属性

**属性 1：应用程序生命周期管理**
*对于任何* 有效的配置参数，初始化应用程序应该成功返回可用实例，并且在退出时应该正确清理所有分配的资源
**验证：需求 1.1, 1.3, 1.4**

**属性 2：异常处理一致性**
*对于任何* 无效输入或错误条件，系统应该抛出明确的 PHP 异常而不是崩溃，并且异常信息应该包含足够的调试信息
**验证：需求 1.2, 3.2, 5.3, 9.1, 9.2**

**属性 3：窗口操作正确性**
*对于任何* 有效的窗口参数，创建窗口应该返回有效的窗口对象，并且设置窗口属性应该正确反映在窗口状态中
**验证：需求 2.1, 2.2, 2.4**

**属性 4：XML 布局解析一致性**
*对于任何* 有效的 XML 布局文件，解析应该成功创建对应的 UI 组件树，并且所有引用的资源应该被正确加载
**验证：需求 3.1, 3.4**

**属性 5：组件查找和操作**
*对于任何* 存在的组件 ID，查找应该返回有效的组件对象，并且对组件属性的修改应该在获取时反映正确的值
**验证：需求 4.1, 4.3, 4.4**

**属性 6：事件处理完整性**
*对于任何* 注册的事件处理器，当相应事件触发时应该调用正确的 PHP 回调函数，并且注销事件处理器应该停止后续调用
**验证：需求 5.1, 5.2, 5.4**

**属性 7：资源管理一致性**
*对于任何* 有效的资源文件（图片、字体），加载应该成功并使资源在系统中可用，应用程序退出时应该自动释放所有资源
**验证：需求 6.1, 6.3, 6.4**

**属性 8：消息循环稳定性**
*对于任何* 消息循环操作，启动应该开始处理系统消息，退出请求应该优雅地终止循环并清理资源，异常应该被捕获而不导致崩溃
**验证：需求 7.1, 7.3, 7.4**

**属性 9：跨平台一致性**
*对于任何* 支持的平台（Windows、Linux、MacOS），相同的 PHP 代码应该表现出一致的行为，并且系统应该自动加载对应平台的动态库
**验证：需求 8.4, 8.5**

**属性 10：调试和监控**
*对于任何* 启用调试模式的操作，系统应该输出详细的日志信息，并且内存分配失败时应该抛出适当的异常并尝试资源清理
**验证：需求 9.3, 9.4**

## 错误处理

### 异常层次结构

```php
abstract class SouiException extends Exception {
    protected array $context = [];
    
    public function getContext(): array;
    public function setContext(array $context): void;
}

class SouiInitializationException extends SouiException {}
class SouiWindowException extends SouiException {}
class SouiWidgetException extends SouiException {}
class SouiResourceException extends SouiException {}
class SouiEventException extends SouiException {}
class SouiFFIException extends SouiException {}
class SouiPlatformException extends SouiException {}
```

### 错误处理策略

1. **FFI 调用错误**：捕获 FFI 异常并转换为相应的 Soui 异常
2. **内存管理错误**：自动清理已分配的资源，防止内存泄漏
3. **平台特定错误**：提供平台相关的错误信息和解决建议
4. **调试支持**：在调试模式下提供详细的调用栈和上下文信息

### 错误恢复机制

```php
class SouiErrorHandler {
    private static array $error_handlers = [];
    
    public static function registerHandler(string $exception_type, callable $handler): void;
    public static function handleError(Throwable $error): bool;
    public static function attemptRecovery(SouiException $exception): bool;
}
```

## 测试策略

### 双重测试方法

本项目将采用单元测试和基于属性的测试相结合的方法：

- **单元测试**：验证特定示例、边缘情况和错误条件
- **基于属性的测试**：验证应该在所有输入中保持的通用属性
- 两者结合提供全面覆盖：单元测试捕获具体错误，属性测试验证通用正确性

### 单元测试要求

单元测试通常涵盖：
- 演示正确行为的特定示例
- 组件之间的集成点
- 单元测试很有用，但避免编写过多。基于属性的测试负责处理大量输入的覆盖。

### 基于属性的测试要求

- 必须为目标语言选择基于属性的测试库并在设计文档中指定：**PHPUnit with Eris** (PHP 的属性测试库)
- 每个基于属性的测试应该配置为运行最少 100 次迭代，因为属性测试过程是随机的
- 每个基于属性的测试必须用注释明确引用设计文档中的正确性属性
- 每个基于属性的测试必须使用以下确切格式标记：'**Feature: php-soui-ffi-binding, Property {number}: {property_text}**'
- 每个正确性属性必须由单个基于属性的测试实现
- 必须在测试策略部分明确说明这些要求

### 测试库选择

- **单元测试框架**：PHPUnit 9.x+
- **基于属性的测试库**：Eris (https://github.com/giorgiosironi/eris)
- **模拟框架**：PHPUnit 内置模拟功能
- **测试数据生成**：Faker + Eris 生成器

### 测试环境配置

```php
// phpunit.xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="tests/bootstrap.php"
         colors="true"
         convertErrorsToExceptions="true"
         convertNoticesToExceptions="true"
         convertWarningsToExceptions="true"
         processIsolation="false"
         stopOnFailure="false">
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">./tests/Unit</directory>
        </testsuite>
        <testsuite name="Property">
            <directory suffix="PropertyTest.php">./tests/Property</directory>
        </testsuite>
    </testsuites>
</phpunit>
```

### 属性测试示例

```php
use Eris\Generator;

class SouiApplicationPropertyTest extends \PHPUnit\Framework\TestCase {
    use \Eris\TestTrait;
    
    /**
     * **Feature: php-soui-ffi-binding, Property 1: 应用程序生命周期管理**
     */
    public function testApplicationLifecycleManagement() {
        $this->forAll(
            Generator\string(),
            Generator\bool()
        )->then(function ($config_path, $debug_mode) {
            // 测试应用程序初始化和清理
            $app = new SouiApplication($config_path);
            $app->setDebugMode($debug_mode);
            
            if ($app->initialize()) {
                $this->assertInstanceOf(SouiApplication::class, $app);
                $app->cleanup();
                // 验证资源已被清理
                $this->assertTrue($app->isCleanedUp());
            }
        });
    }
}
```

## 跨平台实现

### 平台检测和库加载

```php
class SouiPlatformManager {
    private const PLATFORM_WINDOWS = 'windows';
    private const PLATFORM_LINUX = 'linux';
    private const PLATFORM_MACOS = 'macos';
    
    private static ?string $current_platform = null;
    private static array $library_paths = [
        self::PLATFORM_WINDOWS => 'soui_wrapper.dll',
        self::PLATFORM_LINUX => 'libsoui_wrapper.so',
        self::PLATFORM_MACOS => 'libsoui_wrapper.dylib'
    ];
    
    public static function detectPlatform(): string {
        if (self::$current_platform === null) {
            if (PHP_OS_FAMILY === 'Windows') {
                self::$current_platform = self::PLATFORM_WINDOWS;
            } elseif (PHP_OS_FAMILY === 'Darwin') {
                self::$current_platform = self::PLATFORM_MACOS;
            } else {
                self::$current_platform = self::PLATFORM_LINUX;
            }
        }
        return self::$current_platform;
    }
    
    public static function getLibraryPath(): string {
        $platform = self::detectPlatform();
        return self::$library_paths[$platform] ?? throw new SouiPlatformException("Unsupported platform: $platform");
    }
}
```

### 构建系统

#### CMakeLists.txt (C++ 包装器)

```cmake
cmake_minimum_required(VERSION 3.16)
project(soui_wrapper)

set(CMAKE_CXX_STANDARD 17)
set(CMAKE_CXX_STANDARD_REQUIRED ON)

# 平台特定配置
if(WIN32)
    set(SOUI_LIB_NAME "soui4.dll")
    set(WRAPPER_OUTPUT_NAME "soui_wrapper.dll")
elseif(APPLE)
    set(SOUI_LIB_NAME "libsoui4.dylib")
    set(WRAPPER_OUTPUT_NAME "libsoui_wrapper.dylib")
else()
    set(SOUI_LIB_NAME "libsoui4.so")
    set(WRAPPER_OUTPUT_NAME "libsoui_wrapper.so")
endif()

# 查找 SOUI4 库
find_library(SOUI4_LIBRARY ${SOUI_LIB_NAME} PATHS ${SOUI4_ROOT}/lib)
find_path(SOUI4_INCLUDE_DIR soui.h PATHS ${SOUI4_ROOT}/include)

# 创建包装器库
add_library(soui_wrapper SHARED
    src/soui_wrapper.cpp
    src/soui_app_wrapper.cpp
    src/soui_window_wrapper.cpp
    src/soui_widget_wrapper.cpp
    src/soui_event_wrapper.cpp
    src/soui_resource_wrapper.cpp
)

target_include_directories(soui_wrapper PRIVATE ${SOUI4_INCLUDE_DIR})
target_link_libraries(soui_wrapper ${SOUI4_LIBRARY})

set_target_properties(soui_wrapper PROPERTIES OUTPUT_NAME ${WRAPPER_OUTPUT_NAME})
```

#### Composer 配置

```json
{
    "name": "php-soui/ffi-binding",
    "description": "PHP FFI binding for SOUI4 GUI library",
    "type": "library",
    "license": "MIT",
    "authors": [
        {
            "name": "PHP SOUI Team"
        }
    ],
    "require": {
        "php": ">=8.0",
        "ext-ffi": "*"
    },
    "require-dev": {
        "phpunit/phpunit": "^9.0",
        "giorgiosironi/eris": "^0.14",
        "fakerphp/faker": "^1.20"
    },
    "autoload": {
        "psr-4": {
            "PhpSoui\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "PhpSoui\\Tests\\": "tests/"
        }
    },
    "scripts": {
        "test": "phpunit",
        "test-property": "phpunit --testsuite=Property",
        "build-wrapper": "cmake --build build --target soui_wrapper"
    }
}
```

## 性能考虑

### 内存管理

1. **RAII 模式**：使用 PHP 的析构函数自动清理 C++ 资源
2. **引用计数**：跟踪 C++ 对象的 PHP 引用，防止过早释放
3. **内存池**：为频繁分配的小对象使用内存池

### FFI 调用优化

1. **批量操作**：将多个相关的 FFI 调用合并为单个调用
2. **缓存机制**：缓存频繁访问的属性值，减少 FFI 调用
3. **异步处理**：对于耗时操作，提供异步接口

### 示例优化实现

```php
class SouiWidgetCache {
    private array $property_cache = [];
    private int $cache_ttl = 100; // 毫秒
    
    public function getCachedProperty(string $widget_id, string $property): mixed {
        $key = "$widget_id:$property";
        $cached = $this->property_cache[$key] ?? null;
        
        if ($cached && (microtime(true) - $cached['timestamp']) * 1000 < $this->cache_ttl) {
            return $cached['value'];
        }
        
        return null;
    }
    
    public function setCachedProperty(string $widget_id, string $property, mixed $value): void {
        $key = "$widget_id:$property";
        $this->property_cache[$key] = [
            'value' => $value,
            'timestamp' => microtime(true)
        ];
    }
}
```

## 安全考虑

### 输入验证

1. **参数检查**：验证所有传递给 FFI 的参数
2. **路径验证**：确保文件路径在允许的目录范围内
3. **内存边界**：防止缓冲区溢出和内存访问违规

### 资源限制

```php
class SouiSecurityManager {
    private const MAX_WINDOWS = 100;
    private const MAX_WIDGETS_PER_WINDOW = 1000;
    private const MAX_RESOURCE_SIZE = 50 * 1024 * 1024; // 50MB
    
    private static int $window_count = 0;
    private static array $widget_counts = [];
    
    public static function checkWindowLimit(): void {
        if (self::$window_count >= self::MAX_WINDOWS) {
            throw new SouiSecurityException("Window limit exceeded");
        }
    }
    
    public static function checkResourceSize(string $path): void {
        if (filesize($path) > self::MAX_RESOURCE_SIZE) {
            throw new SouiSecurityException("Resource file too large");
        }
    }
    
    public static function validatePath(string $path): string {
        $realPath = realpath($path);
        if ($realPath === false || !str_starts_with($realPath, getcwd())) {
            throw new SouiSecurityException("Invalid file path");
        }
        return $realPath;
    }
}
```

## 部署和分发

### 包结构

```
php-soui-ffi-binding/
├── src/                    # PHP 源代码
│   ├── SouiApplication.php
│   ├── SouiWindow.php
│   ├── SouiWidget.php
│   └── ...
├── lib/                    # 预编译的包装器库
│   ├── windows/
│   │   └── soui_wrapper.dll
│   ├── linux/
│   │   └── libsoui_wrapper.so
│   └── macos/
│       └── libsoui_wrapper.dylib
├── include/                # C++ 头文件
│   └── soui_wrapper.h
├── examples/               # 示例代码
├── tests/                  # 测试代码
├── docs/                   # 文档
├── composer.json
├── CMakeLists.txt
└── README.md
```

### 安装脚本

```php
// install.php
<?php

class SouiInstaller {
    public function install(): void {
        $this->checkRequirements();
        $this->detectPlatform();
        $this->copyLibraries();
        $this->verifyInstallation();
        echo "SOUI PHP FFI binding installed successfully!\n";
    }
    
    private function checkRequirements(): void {
        if (!extension_loaded('ffi')) {
            throw new Exception("FFI extension is required");
        }
        
        if (version_compare(PHP_VERSION, '8.0.0', '<')) {
            throw new Exception("PHP 8.0 or higher is required");
        }
    }
    
    private function detectPlatform(): void {
        // 平台检测逻辑
    }
    
    private function copyLibraries(): void {
        // 复制对应平台的库文件
    }
    
    private function verifyInstallation(): void {
        // 验证安装是否成功
    }
}

(new SouiInstaller())->install();
```

## 文档和示例

### 快速开始示例

```php
<?php
require_once 'vendor/autoload.php';

use PhpSoui\SouiApplication;
use PhpSoui\SouiWindow;

// 创建应用程序
$app = new SouiApplication();
$app->initialize();

// 创建主窗口
$window = new SouiWindow("Hello SOUI", 800, 600);
$window->loadLayout(__DIR__ . '/layouts/main.xml');

// 添加事件处理
$window->addEventListener('btn_hello', 'click', function() {
    echo "Hello, SOUI!\n";
});

// 显示窗口并运行消息循环
$window->show();
$app->run();
```

### XML 布局示例

```xml
<?xml version="1.0" encoding="utf-8"?>
<SOUI name="MainWindow" width="800" height="600">
    <root>
        <window pos="0,0,-0,-0" colorBkgnd="#ffffff">
            <text pos="10,10,-10,50" text="Welcome to SOUI PHP!" />
            <button name="btn_hello" pos="10,60,120,90" text="Say Hello" />
            <edit name="edit_input" pos="10,100,-10,130" />
        </window>
    </root>
</SOUI>
```

这个设计文档提供了一个全面的技术方案，用于创建 PHP SOUI FFI 绑定。它涵盖了架构设计、组件接口、数据模型、正确性属性、错误处理、测试策略、跨平台支持、性能优化、安全考虑和部署方案。