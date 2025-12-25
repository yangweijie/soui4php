<?php
declare(strict_types=1);

namespace SOUI4PHP\FFI;

/**
 * SOUI FFI 类型定义
 */
class SouiFFIDefinition
{
    /**
     * 获取完整的 FFI C 定义字符串
     */
    public static function getCDefinition(): string
    {
        return '
            // 错误代码枚举
            enum soui_error_t {
                SOUI_SUCCESS = 0,
                SOUI_ERROR_INVALID_PARAM = -1,
                SOUI_ERROR_NULL_POINTER = -2,
                SOUI_ERROR_OUT_OF_MEMORY = -3,
                SOUI_ERROR_OPERATION_FAILED = -4,
                SOUI_ERROR_NOT_INITIALIZED = -5,
                SOUI_ERROR_ALREADY_INITIALIZED = -6,
                SOUI_ERROR_RESOURCE_NOT_FOUND = -7,
                SOUI_ERROR_PLATFORM_NOT_SUPPORTED = -8
            };
            
            // 句柄类型（不透明指针）
            typedef void* soui_app_handle_t;
            typedef void* soui_window_handle_t;
            typedef void* soui_widget_handle_t;
            typedef void* soui_event_handle_t;
            typedef void* soui_resource_handle_t;
            
            // 事件回调函数类型
            typedef void (*soui_event_callback_t)(soui_event_handle_t event, void* user_data);
            
            // 结构体定义
            struct soui_rect_t {
                int32_t x;
                int32_t y;
                int32_t width;
                int32_t height;
            };
            
            struct soui_size_t {
                int32_t width;
                int32_t height;
            };
            
            struct soui_point_t {
                int32_t x;
                int32_t y;
            };
            
            struct soui_color_t {
                uint8_t red;
                uint8_t green;
                uint8_t blue;
                uint8_t alpha;
            };
            
            // 事件类型枚举
            enum soui_event_type_t {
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
            };
            
            // =========================
            // 应用程序函数声明
            // =========================
            soui_app_handle_t soui_app_create(void);
            int soui_app_initialize(soui_app_handle_t app, int argc, char** argv);
            int soui_app_run(soui_app_handle_t app);
            int soui_app_quit(soui_app_handle_t app);
            int soui_app_is_running(soui_app_handle_t app, bool* is_running);
            int soui_app_destroy(soui_app_handle_t app);
            int soui_app_set_config(soui_app_handle_t app, const char* key, const char* value);
            int soui_app_get_config(soui_app_handle_t app, const char* key, char* value, size_t buffer_size);
            
            // =========================
            // 窗口函数声明
            // =========================
            soui_window_handle_t soui_window_create(soui_app_handle_t app, int32_t width, int32_t height, const char* title);
            int soui_window_show(soui_window_handle_t window);
            int soui_window_hide(soui_window_handle_t window);
            int soui_window_close(soui_window_handle_t window);
            int soui_window_is_visible(soui_window_handle_t window, bool* is_visible);
            int soui_window_set_title(soui_window_handle_t window, const char* title);
            int soui_window_get_title(soui_window_handle_t window, char* title, size_t buffer_size);
            int soui_window_set_size(soui_window_handle_t window, int32_t width, int32_t height);
            int soui_window_get_size(soui_window_handle_t window, struct soui_size_t* size);
            int soui_window_set_position(soui_window_handle_t window, int32_t x, int32_t y);
            int soui_window_get_position(soui_window_handle_t window, struct soui_point_t* position);
            int soui_window_load_from_xml(soui_window_handle_t window, const char* xml_path);
            int soui_window_destroy(soui_window_handle_t window);
            
            // =========================
            // 组件函数声明
            // =========================
            soui_widget_handle_t soui_widget_create(soui_window_handle_t window, const char* class_name, const char* name);
            soui_widget_handle_t soui_widget_find(soui_window_handle_t window, const char* name);
            int soui_widget_set_property(soui_widget_handle_t widget, const char* property_name, const char* value);
            int soui_widget_get_property(soui_widget_handle_t widget, const char* property_name, char* value, size_t buffer_size);
            int soui_widget_show(soui_widget_handle_t widget);
            int soui_widget_hide(soui_widget_handle_t widget);
            int soui_widget_is_visible(soui_widget_handle_t widget, bool* is_visible);
            int soui_widget_set_size(soui_widget_handle_t widget, int32_t width, int32_t height);
            int soui_widget_get_size(soui_widget_handle_t widget, struct soui_size_t* size);
            int soui_widget_set_position(soui_widget_handle_t widget, int32_t x, int32_t y);
            int soui_widget_get_position(soui_widget_handle_t widget, struct soui_point_t* position);
            int soui_widget_destroy(soui_widget_handle_t widget);
            
            // =========================
            // 事件函数声明
            // =========================
            soui_event_handle_t soui_event_register_handler(soui_window_handle_t window, enum soui_event_type_t event_type, soui_event_callback_t callback, void* user_data);
            int soui_event_remove_handler(soui_event_handle_t event);
            int soui_event_trigger(soui_window_handle_t window, enum soui_event_type_t event_type, void* event_data);
            int soui_event_get_type(soui_event_handle_t event, enum soui_event_type_t* event_type);
            int soui_event_get_user_data(soui_event_handle_t event, void** user_data);
            
            // =========================
            // 资源函数声明
            // =========================
            soui_resource_handle_t soui_resource_load_image(soui_app_handle_t app, const char* resource_path);
            soui_resource_handle_t soui_resource_load_font(soui_app_handle_t app, const char* font_path, const char* font_name);
            soui_resource_handle_t soui_resource_load_style(soui_app_handle_t app, const char* style_path);
            int soui_resource_release(soui_resource_handle_t resource);
            int soui_resource_get_path(soui_resource_handle_t resource, char* path, size_t buffer_size);
            
            // =========================
            // 工具函数声明
            // =========================
            int soui_get_last_error(void);
            int soui_get_error_description(int error_code, char* description, size_t buffer_size);
            int soui_initialize(void);
            int soui_cleanup(void);
            int soui_get_version(int32_t* major, int32_t* minor, int32_t* patch);
        ';
    }
    
    /**
     * 获取错误代码映射
     */
    public static function getErrorCodes(): array
    {
        return [
            'SOUI_SUCCESS' => 0,
            'SOUI_ERROR_INVALID_PARAM' => -1,
            'SOUI_ERROR_NULL_POINTER' => -2,
            'SOUI_ERROR_OUT_OF_MEMORY' => -3,
            'SOUI_ERROR_OPERATION_FAILED' => -4,
            'SOUI_ERROR_NOT_INITIALIZED' => -5,
            'SOUI_ERROR_ALREADY_INITIALIZED' => -6,
            'SOUI_ERROR_RESOURCE_NOT_FOUND' => -7,
            'SOUI_ERROR_PLATFORM_NOT_SUPPORTED' => -8,
        ];
    }
    
    /**
     * 获取事件类型映射
     */
    public static function getEventTypes(): array
    {
        return [
            'SOUI_EVENT_NONE' => 0,
            'SOUI_EVENT_WINDOW_CREATE' => 1,
            'SOUI_EVENT_WINDOW_DESTROY' => 2,
            'SOUI_EVENT_WINDOW_SHOW' => 3,
            'SOUI_EVENT_WINDOW_HIDE' => 4,
            'SOUI_EVENT_WINDOW_RESIZE' => 5,
            'SOUI_EVENT_WINDOW_MOVE' => 6,
            'SOUI_EVENT_MOUSE_CLICK' => 7,
            'SOUI_EVENT_MOUSE_DOUBLE_CLICK' => 8,
            'SOUI_EVENT_MOUSE_MOVE' => 9,
            'SOUI_EVENT_KEY_DOWN' => 10,
            'SOUI_EVENT_KEY_UP' => 11,
            'SOUI_EVENT_WIDGET_CLICK' => 12,
            'SOUI_EVENT_WIDGET_CHANGE' => 13,
            'SOUI_EVENT_CUSTOM' => 14,
        ];
    }
    
    /**
     * 获取错误描述
     */
    public static function getErrorDescription(int $errorCode): string
    {
        $descriptions = [
            0 => 'Success',
            -1 => 'Invalid parameter',
            -2 => 'Null pointer',
            -3 => 'Out of memory',
            -4 => 'Operation failed',
            -5 => 'Not initialized',
            -6 => 'Already initialized',
            -7 => 'Resource not found',
            -8 => 'Platform not supported',
        ];
        
        return $descriptions[$errorCode] ?? 'Unknown error';
    }
}