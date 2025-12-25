#include "soui_wrapper.h"

// 简化的资源包装器实现
SOUI_API soui_resource_handle_t soui_resource_load_image(soui_app_handle_t app, const char* resource_path) {
    return nullptr; // 简化实现
}

SOUI_API soui_resource_handle_t soui_resource_load_font(soui_app_handle_t app, const char* font_path, const char* font_name) {
    return nullptr; // 简化实现
}

SOUI_API soui_resource_handle_t soui_resource_load_style(soui_app_handle_t app, const char* style_path) {
    return nullptr; // 简化实现
}

SOUI_API soui_error_t soui_resource_release(soui_resource_handle_t resource) {
    return SOUI_ERROR_NOT_IMPLEMENTED;
}

SOUI_API soui_error_t soui_resource_get_path(soui_resource_handle_t resource, char* path, size_t buffer_size) {
    return SOUI_ERROR_NOT_IMPLEMENTED;
}