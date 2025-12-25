#include "soui_wrapper.h"

// 简化的事件包装器实现
SOUI_API soui_event_handle_t soui_event_register_handler(soui_window_handle_t window, soui_event_type_t event_type, soui_event_callback_t callback, void* user_data) {
    return nullptr; // 简化实现
}

SOUI_API soui_error_t soui_event_remove_handler(soui_event_handle_t event) {
    return SOUI_ERROR_NOT_IMPLEMENTED;
}

SOUI_API soui_error_t soui_event_trigger(soui_window_handle_t window, soui_event_type_t event_type, void* event_data) {
    return SOUI_ERROR_NOT_IMPLEMENTED;
}

SOUI_API soui_error_t soui_event_get_type(soui_event_handle_t event, soui_event_type_t* event_type) {
    return SOUI_ERROR_NOT_IMPLEMENTED;
}

SOUI_API soui_error_t soui_event_get_user_data(soui_event_handle_t event, void** user_data) {
    return SOUI_ERROR_NOT_IMPLEMENTED;
}