#ifndef SOUI_WRAPPER_H
#define SOUI_WRAPPER_H

#ifdef __cplusplus
extern "C" {
#endif

#include <stdint.h>
#include <stdbool.h>
#include <stddef.h>

// 平台导出宏定义
#ifdef _WIN32
    #ifdef SOUI_WRAPPER_EXPORTS
        #define SOUI_API __declspec(dllexport)
    #else
        #define SOUI_API __declspec(dllimport)
    #endif
#else
    #define SOUI_API __attribute__((visibility("default")))
#endif

// 错误代码定义
typedef enum {
    SOUI_SUCCESS = 0,
    SOUI_ERROR_INVALID_PARAM = -1,
    SOUI_ERROR_NULL_POINTER = -2,
    SOUI_ERROR_OUT_OF_MEMORY = -3,
    SOUI_ERROR_OPERATION_FAILED = -4,
    SOUI_ERROR_NOT_INITIALIZED = -5,
    SOUI_ERROR_ALREADY_INITIALIZED = -6,
    SOUI_ERROR_RESOURCE_NOT_FOUND = -7,
    SOUI_ERROR_PLATFORM_NOT_SUPPORTED = -8,
    SOUI_ERROR_NOT_IMPLEMENTED = -9
} soui_error_t;

// 句柄类型定义（不透明指针）
typedef void* soui_app_handle_t;
typedef void* soui_window_handle_t;
typedef void* soui_widget_handle_t;
typedef void* soui_event_handle_t;
typedef void* soui_resource_handle_t;

// 事件回调函数类型定义
typedef void (*soui_event_callback_t)(soui_event_handle_t event, void* user_data);

// 矩形结构体
typedef struct {
    int32_t x;
    int32_t y;
    int32_t width;
    int32_t height;
} soui_rect_t;

// 大小结构体
typedef struct {
    int32_t width;
    int32_t height;
} soui_size_t;

// 点结构体
typedef struct {
    int32_t x;
    int32_t y;
} soui_point_t;

// 颜色结构体
typedef struct {
    uint8_t red;
    uint8_t green;
    uint8_t blue;
    uint8_t alpha;
} soui_color_t;

// 事件类型枚举
typedef enum {
    SOUI_EVENT_NONE = 0,
    SOUI_EVENT_WINDOW_CREATE,
    SOUI_EVENT_WINDOW_DESTROY,
    SOUI_EVENT_WINDOW_SHOW,
    SOUI_EVENT_WINDOW_HIDE,
    SOUI_EVENT_WINDOW_RESIZE,
    SOUI_EVENT_WINDOW_MOVE,
    SOUI_EVENT_MOUSE_CLICK,
    SOUI_EVENT_MOUSE_DOUBLE_CLICK,
    SOUI_EVENT_MOUSE_MOVE,
    SOUI_EVENT_KEY_DOWN,
    SOUI_EVENT_KEY_UP,
    SOUI_EVENT_WIDGET_CLICK,
    SOUI_EVENT_WIDGET_CHANGE,
    SOUI_EVENT_CUSTOM
} soui_event_type_t;

// =========================
// 应用程序相关函数
// =========================

/**
 * 创建应用程序实例
 * @return 应用程序句柄，失败返回 NULL
 */
SOUI_API soui_app_handle_t soui_app_create(void);

/**
 * 初始化应用程序
 * @param app 应用程序句柄
 * @param argc 命令行参数数量
 * @param argv 命令行参数数组
 * @return 错误代码
 */
SOUI_API soui_error_t soui_app_initialize(soui_app_handle_t app, int argc, char** argv);

/**
 * 运行应用程序主循环
 * @param app 应用程序句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_app_run(soui_app_handle_t app);

/**
 * 退出应用程序
 * @param app 应用程序句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_app_quit(soui_app_handle_t app);

/**
 * 检查应用程序是否正在运行
 * @param app 应用程序句柄
 * @param is_running 输出参数，是否正在运行
 * @return 错误代码
 */
SOUI_API soui_error_t soui_app_is_running(soui_app_handle_t app, bool* is_running);

/**
 * 销毁应用程序实例
 * @param app 应用程序句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_app_destroy(soui_app_handle_t app);

/**
 * 设置应用程序配置
 * @param app 应用程序句柄
 * @param key 配置键
 * @param value 配置值
 * @return 错误代码
 */
SOUI_API soui_error_t soui_app_set_config(soui_app_handle_t app, const char* key, const char* value);

/**
 * 获取应用程序配置
 * @param app 应用程序句柄
 * @param key 配置键
 * @param value 输出参数，配置值
 * @param buffer_size 缓冲区大小
 * @return 错误代码
 */
SOUI_API soui_error_t soui_app_get_config(soui_app_handle_t app, const char* key, char* value, size_t buffer_size);

// =========================
// 窗口相关函数
// =========================

/**
 * 创建窗口
 * @param app 应用程序句柄
 * @param width 窗口宽度
 * @param height 窗口高度
 * @param title 窗口标题
 * @return 窗口句柄，失败返回 NULL
 */
SOUI_API soui_window_handle_t soui_window_create(soui_app_handle_t app, int32_t width, int32_t height, const char* title);

/**
 * 显示窗口
 * @param window 窗口句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_show(soui_window_handle_t window);

/**
 * 隐藏窗口
 * @param window 窗口句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_hide(soui_window_handle_t window);

/**
 * 关闭窗口
 * @param window 窗口句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_close(soui_window_handle_t window);

/**
 * 检查窗口是否可见
 * @param window 窗口句柄
 * @param is_visible 输出参数，是否可见
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_is_visible(soui_window_handle_t window, bool* is_visible);

/**
 * 设置窗口标题
 * @param window 窗口句柄
 * @param title 窗口标题
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_set_title(soui_window_handle_t window, const char* title);

/**
 * 获取窗口标题
 * @param window 窗口句柄
 * @param title 输出参数，窗口标题
 * @param buffer_size 缓冲区大小
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_get_title(soui_window_handle_t window, char* title, size_t buffer_size);

/**
 * 设置窗口大小
 * @param window 窗口句柄
 * @param width 宽度
 * @param height 高度
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_set_size(soui_window_handle_t window, int32_t width, int32_t height);

/**
 * 获取窗口大小
 * @param window 窗口句柄
 * @param size 输出参数，窗口大小
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_get_size(soui_window_handle_t window, soui_size_t* size);

/**
 * 设置窗口位置
 * @param window 窗口句柄
 * @param x X 坐标
 * @param y Y 坐标
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_set_position(soui_window_handle_t window, int32_t x, int32_t y);

/**
 * 获取窗口位置
 * @param window 窗口句柄
 * @param position 输出参数，窗口位置
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_get_position(soui_window_handle_t window, soui_point_t* position);

/**
 * 从 XML 布局加载窗口
 * @param window 窗口句柄
 * @param xml_path XML 文件路径
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_load_from_xml(soui_window_handle_t window, const char* xml_path);

/**
 * 销毁窗口
 * @param window 窗口句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_window_destroy(soui_window_handle_t window);

// =========================
// 组件相关函数
// =========================

/**
 * 创建组件
 * @param window 窗口句柄
 * @param class_name 组件类名
 * @param name 组件名称
 * @return 组件句柄，失败返回 NULL
 */
SOUI_API soui_widget_handle_t soui_widget_create(soui_window_handle_t window, const char* class_name, const char* name);

/**
 * 根据名称查找组件
 * @param window 窗口句柄
 * @param name 组件名称
 * @return 组件句柄，失败返回 NULL
 */
SOUI_API soui_widget_handle_t soui_widget_find(soui_window_handle_t window, const char* name);

/**
 * 设置组件属性
 * @param widget 组件句柄
 * @param property_name 属性名
 * @param value 属性值
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_set_property(soui_widget_handle_t widget, const char* property_name, const char* value);

/**
 * 获取组件属性
 * @param widget 组件句柄
 * @param property_name 属性名
 * @param value 输出参数，属性值
 * @param buffer_size 缓冲区大小
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_get_property(soui_widget_handle_t widget, const char* property_name, char* value, size_t buffer_size);

/**
 * 显示组件
 * @param widget 组件句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_show(soui_widget_handle_t widget);

/**
 * 隐藏组件
 * @param widget 组件句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_hide(soui_widget_handle_t widget);

/**
 * 检查组件是否可见
 * @param widget 组件句柄
 * @param is_visible 输出参数，是否可见
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_is_visible(soui_widget_handle_t widget, bool* is_visible);

/**
 * 设置组件大小
 * @param widget 组件句柄
 * @param width 宽度
 * @param height 高度
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_set_size(soui_widget_handle_t widget, int32_t width, int32_t height);

/**
 * 获取组件大小
 * @param widget 组件句柄
 * @param size 输出参数，组件大小
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_get_size(soui_widget_handle_t widget, soui_size_t* size);

/**
 * 设置组件位置
 * @param widget 组件句柄
 * @param x X 坐标
 * @param y Y 坐标
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_set_position(soui_widget_handle_t widget, int32_t x, int32_t y);

/**
 * 获取组件位置
 * @param widget 组件句柄
 * @param position 输出参数，组件位置
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_get_position(soui_widget_handle_t widget, soui_point_t* position);

/**
 * 销毁组件
 * @param widget 组件句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_widget_destroy(soui_widget_handle_t widget);

// =========================
// 事件相关函数
// =========================

/**
 * 注册事件回调
 * @param window 窗口句柄
 * @param event_type 事件类型
 * @param callback 回调函数
 * @param user_data 用户数据
 * @return 事件句柄，失败返回 NULL
 */
SOUI_API soui_event_handle_t soui_event_register_handler(soui_window_handle_t window, soui_event_type_t event_type, soui_event_callback_t callback, void* user_data);

/**
 * 移除事件回调
 * @param event 事件句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_event_remove_handler(soui_event_handle_t event);

/**
 * 触发事件
 * @param window 窗口句柄
 * @param event_type 事件类型
 * @param event_data 事件数据
 * @return 错误代码
 */
SOUI_API soui_error_t soui_event_trigger(soui_window_handle_t window, soui_event_type_t event_type, void* event_data);

/**
 * 获取事件类型
 * @param event 事件句柄
 * @param event_type 输出参数，事件类型
 * @return 错误代码
 */
SOUI_API soui_error_t soui_event_get_type(soui_event_handle_t event, soui_event_type_t* event_type);

/**
 * 获取事件用户数据
 * @param event 事件句柄
 * @param user_data 输出参数，用户数据
 * @return 错误代码
 */
SOUI_API soui_error_t soui_event_get_user_data(soui_event_handle_t event, void** user_data);

// =========================
// 资源相关函数
// =========================

/**
 * 加载图片资源
 * @param app 应用程序句柄
 * @param resource_path 资源路径
 * @return 资源句柄，失败返回 NULL
 */
SOUI_API soui_resource_handle_t soui_resource_load_image(soui_app_handle_t app, const char* resource_path);

/**
 * 加载字体资源
 * @param app 应用程序句柄
 * @param font_path 字体路径
 * @param font_name 字体名称
 * @return 资源句柄，失败返回 NULL
 */
SOUI_API soui_resource_handle_t soui_resource_load_font(soui_app_handle_t app, const char* font_path, const char* font_name);

/**
 * 加载样式资源
 * @param app 应用程序句柄
 * @param style_path 样式文件路径
 * @return 资源句柄，失败返回 NULL
 */
SOUI_API soui_resource_handle_t soui_resource_load_style(soui_app_handle_t app, const char* style_path);

/**
 * 释放资源
 * @param resource 资源句柄
 * @return 错误代码
 */
SOUI_API soui_error_t soui_resource_release(soui_resource_handle_t resource);

/**
 * 获取资源路径
 * @param resource 资源句柄
 * @param path 输出参数，资源路径
 * @param buffer_size 缓冲区大小
 * @return 错误代码
 */
SOUI_API soui_error_t soui_resource_get_path(soui_resource_handle_t resource, char* path, size_t buffer_size);

// =========================
// 工具函数
// =========================

/**
 * 获取最后错误代码
 * @return 错误代码
 */
SOUI_API soui_error_t soui_get_last_error(void);

/**
 * 获取错误描述
 * @param error_code 错误代码
 * @param description 输出参数，错误描述
 * @param buffer_size 缓冲区大小
 * @return 错误代码
 */
SOUI_API soui_error_t soui_get_error_description(soui_error_t error_code, char* description, size_t buffer_size);

/**
 * 初始化 SOUI 库
 * @return 错误代码
 */
SOUI_API soui_error_t soui_initialize(void);

/**
 * 清理 SOUI 库
 * @return 错误代码
 */
SOUI_API soui_error_t soui_cleanup(void);

/**
 * 获取库版本信息
 * @param major 输出参数，主版本号
 * @param minor 输出参数，次版本号
 * @param patch 输出参数，补丁版本号
 * @return 错误代码
 */
SOUI_API soui_error_t soui_get_version(int32_t* major, int32_t* minor, int32_t* patch);

#ifdef __cplusplus
}
#endif

#endif // SOUI_WRAPPER_H