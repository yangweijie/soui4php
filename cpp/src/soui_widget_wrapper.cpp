#include "soui_wrapper.h"
#include <cstring>
#include <cstdlib>

// 简化的组件包装器实现
SOUI_API soui_widget_handle_t soui_widget_find(soui_window_handle_t window, const char* name) {
    return nullptr; // 简化实现
}

SOUI_API soui_widget_handle_t soui_widget_create(soui_window_handle_t window, const char* class_name, const char* name) {
    // 简化实现：返回一个非空指针模拟成功创建
    static int widget_counter = 1;
    return (soui_widget_handle_t)(intptr_t)widget_counter++; // 返回一个唯一的伪句柄
}

SOUI_API soui_error_t soui_widget_set_property(soui_widget_handle_t widget, const char* property_name, const char* value) {
    return SOUI_SUCCESS; // 简化实现：总是成功
}

SOUI_API soui_error_t soui_widget_get_property(soui_widget_handle_t widget, const char* property_name, char* value, size_t buffer_size) {
    if (value && buffer_size > 0) {
        // 简化实现：返回一些默认值
        if (strcmp(property_name, "text") == 0) {
            strncpy(value, "Default Text", buffer_size - 1);
            value[buffer_size - 1] = '\0';
        } else if (strcmp(property_name, "visible") == 0) {
            strncpy(value, "true", buffer_size - 1);
            value[buffer_size - 1] = '\0';
        } else {
            strncpy(value, "", buffer_size - 1);
            value[buffer_size - 1] = '\0';
        }
    }
    return SOUI_SUCCESS;
}

SOUI_API soui_error_t soui_widget_show(soui_widget_handle_t widget) {
    return SOUI_SUCCESS; // 简化实现：总是成功
}

SOUI_API soui_error_t soui_widget_hide(soui_widget_handle_t widget) {
    return SOUI_SUCCESS; // 简化实现：总是成功
}

SOUI_API soui_error_t soui_widget_is_visible(soui_widget_handle_t widget, bool* is_visible) {
    if (is_visible) {
        *is_visible = true; // 简化实现：默认可见
    }
    return SOUI_SUCCESS;
}

SOUI_API soui_error_t soui_widget_set_size(soui_widget_handle_t widget, int32_t width, int32_t height) {
    return SOUI_SUCCESS; // 简化实现：总是成功
}

SOUI_API soui_error_t soui_widget_get_size(soui_widget_handle_t widget, soui_size_t* size) {
    if (size) {
        size->width = 100; // 简化实现：返回默认大小
        size->height = 30;
    }
    return SOUI_SUCCESS;
}

SOUI_API soui_error_t soui_widget_set_position(soui_widget_handle_t widget, int32_t x, int32_t y) {
    return SOUI_SUCCESS; // 简化实现：总是成功
}

SOUI_API soui_error_t soui_widget_get_position(soui_widget_handle_t widget, soui_point_t* position) {
    if (position) {
        position->x = 0; // 简化实现：返回默认位置
        position->y = 0;
    }
    return SOUI_SUCCESS;
}

SOUI_API soui_error_t soui_widget_destroy(soui_widget_handle_t widget) {
    return SOUI_SUCCESS; // 简化实现：总是成功
}

// 添加一些额外的函数实现，供 PHP 代码调用
SOUI_API int32_t soui_widget_get_width(soui_widget_handle_t widget) {
    return 100; // 简化实现：返回默认宽度
}

SOUI_API int32_t soui_widget_get_height(soui_widget_handle_t widget) {
    return 30; // 简化实现：返回默认高度
}

SOUI_API int32_t soui_widget_get_x(soui_widget_handle_t widget) {
    return 0; // 简化实现：返回默认 X 坐标
}

SOUI_API int32_t soui_widget_get_y(soui_widget_handle_t widget) {
    return 0; // 简化实现：返回默认 Y 坐标
}