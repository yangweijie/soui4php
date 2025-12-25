#include "soui_wrapper.h"
#include <memory>
#include <string>

// 窗口类定义（简化版）
class SouiWindow {
private:
    bool visible_;
    std::string title_;
    int32_t width_;
    int32_t height_;
    int32_t x_;
    int32_t y_;
    
public:
    SouiWindow(int32_t width, int32_t height, const char* title) 
        : visible_(false), width_(width), height_(height), x_(0), y_(0) {
        if (title) {
            title_ = title;
        }
    }
    
    void show() {
        visible_ = true;
    }
    
    void hide() {
        visible_ = false;
    }
    
    bool isVisible() const {
        return visible_;
    }
    
    void setTitle(const char* title) {
        if (title) {
            title_ = title;
        }
    }
    
    const char* getTitle() const {
        return title_.c_str();
    }
    
    void setSize(int32_t width, int32_t height) {
        width_ = width;
        height_ = height;
    }
    
    void getSize(int32_t* width, int32_t* height) const {
        if (width) *width = width_;
        if (height) *height = height_;
    }
    
    void setPosition(int32_t x, int32_t y) {
        x_ = x;
        y_ = y;
    }
    
    void getPosition(int32_t* x, int32_t* y) const {
        if (x) *x = x_;
        if (y) *y = y_;
    }
};

// =========================
// C 接口实现
// =========================

SOUI_API soui_window_handle_t soui_window_create(soui_app_handle_t app, int32_t width, int32_t height, const char* title) {
    if (!app || width <= 0 || height <= 0) {
        return nullptr;
    }
    
    try {
        auto window = new SouiWindow(width, height, title);
        return static_cast<soui_window_handle_t>(window);
    } catch (...) {
        return nullptr;
    }
}

SOUI_API soui_error_t soui_window_show(soui_window_handle_t window) {
    if (!window) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        windowPtr->show();
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_hide(soui_window_handle_t window) {
    if (!window) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        windowPtr->hide();
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_close(soui_window_handle_t window) {
    if (!window) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        windowPtr->hide();
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_is_visible(soui_window_handle_t window, bool* is_visible) {
    if (!window || !is_visible) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        *is_visible = windowPtr->isVisible();
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_set_title(soui_window_handle_t window, const char* title) {
    if (!window || !title) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        windowPtr->setTitle(title);
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_get_title(soui_window_handle_t window, char* title, size_t buffer_size) {
    if (!window || !title || buffer_size == 0) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        const char* windowTitle = windowPtr->getTitle();
        
        size_t len = strlen(windowTitle);
        if (len >= buffer_size) {
            len = buffer_size - 1;
        }
        
        memcpy(title, windowTitle, len);
        title[len] = '\0';
        
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_set_size(soui_window_handle_t window, int32_t width, int32_t height) {
    if (!window || width <= 0 || height <= 0) {
        return SOUI_ERROR_INVALID_PARAM;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        windowPtr->setSize(width, height);
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_get_size(soui_window_handle_t window, soui_size_t* size) {
    if (!window || !size) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        windowPtr->getSize(&size->width, &size->height);
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_set_position(soui_window_handle_t window, int32_t x, int32_t y) {
    if (!window) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        windowPtr->setPosition(x, y);
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_get_position(soui_window_handle_t window, soui_point_t* position) {
    if (!window || !position) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        windowPtr->getPosition(&position->x, &position->y);
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}

SOUI_API soui_error_t soui_window_load_from_xml(soui_window_handle_t window, const char* xml_path) {
    if (!window || !xml_path) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    // 简化实现 - 总是返回成功
    return SOUI_SUCCESS;
}

SOUI_API soui_error_t soui_window_destroy(soui_window_handle_t window) {
    if (!window) {
        return SOUI_ERROR_NULL_POINTER;
    }
    
    try {
        auto windowPtr = static_cast<SouiWindow*>(window);
        delete windowPtr;
        return SOUI_SUCCESS;
    } catch (...) {
        return SOUI_ERROR_OPERATION_FAILED;
    }
}