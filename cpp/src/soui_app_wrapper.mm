#include "soui_wrapper.h"
#include <memory>
#include <map>
#include <string>
#include <cstring>
#include <chrono>
#include <thread>

#ifdef __APPLE__
#include <Cocoa/Cocoa.h>
#include <AppKit/AppKit.h>
#elif _WIN32
#include <windows.h>
#elif __linux__
#include <X11/Xlib.h>
#include <X11/Xutil.h>
#endif

// 全局错误状态
static thread_local soui_error_t g_last_error = SOUI_SUCCESS;

// 应用程序类定义（简化版）
class SouiApplication {
private:
    bool initialized_;
    bool running_;
    std::map<std::string, std::string> config_;
    
#ifdef __APPLE__
    NSWindow* window_ = nullptr;
    NSApplication* app_ = nullptr;
#elif _WIN32
    HWND window_ = nullptr;
    HINSTANCE hInstance_ = nullptr;
#elif __linux__
    Display* display_ = nullptr;
    Window window_;
    int screen_;
    Atom wmDeleteMessage_;
#endif
    
public:
    SouiApplication() : initialized_(false), running_(false) {}
    ~SouiApplication() {
        if (window_) {
#ifdef __APPLE__
            [window_ release];
#elif _WIN32
            DestroyWindow(window_);
#elif __linux__
            XDestroyWindow(display_, window_);
            XCloseDisplay(display_);
#endif
        }
    }
    
    soui_error_t initialize(int argc, char** argv) {
        if (initialized_) {
            g_last_error = SOUI_ERROR_ALREADY_INITIALIZED;
            return g_last_error;
        }
        
        // 初始化逻辑
        initialized_ = true;
        g_last_error = SOUI_SUCCESS;
        return g_last_error;
    }
    
    soui_error_t run() {
        if (!initialized_) {
            g_last_error = SOUI_ERROR_NOT_INITIALIZED;
            return g_last_error;
        }
        
        running_ = true;
        
#ifdef __APPLE__
        // macOS GUI 实现
        @autoreleasepool {
            [NSApplication sharedApplication];
            app_ = [NSApplication sharedApplication];
            
            // 设置应用程序图标
            [app_ setActivationPolicy:NSApplicationActivationPolicyRegular];
            
            // 创建窗口
            NSRect frame = NSMakeRect(100, 100, 800, 600);
            NSUInteger styleMask = NSWindowStyleMaskTitled | NSWindowStyleMaskClosable | 
                                  NSWindowStyleMaskMiniaturizable | NSWindowStyleMaskResizable;
            
            window_ = [[NSWindow alloc] initWithContentRect:frame
                                                     styleMask:styleMask
                                                       backing:NSBackingStoreBuffered
                                                         defer:NO];
            
            if (window_) {
                [window_ setTitle:@"SOUI4PHP GUI Application"];
                [window_ center];
                [window_ makeKeyAndOrderFront:nil];
                [window_ setIsVisible:YES];
                
                // 确保应用程序在前台
                [app_ activateIgnoringOtherApps:YES];
                
                // 不使用阻塞调用，直接等待
                
                        std::this_thread::sleep_for(std::chrono::seconds(5));            } else {
                g_last_error = SOUI_ERROR_OPERATION_FAILED;
                running_ = false;
            }
        }
        
#elif _WIN32
        // Windows GUI 实现
        hInstance_ = GetModuleHandle(NULL);
        
        WNDCLASS wc = {};
        wc.lpfnWndProc = DefWindowProc;
        wc.hInstance = hInstance_;
        wc.lpszClassName = "SOUI4PHPWindow";
        wc.hbrBackground = (HBRUSH)(COLOR_WINDOW + 1);
        wc.hCursor = LoadCursor(NULL, IDC_ARROW);
        
        RegisterClass(&wc);
        
        window_ = CreateWindow("SOUI4PHPWindow", "SOUI4PHP GUI Application",
                              WS_OVERLAPPEDWINDOW,
                              100, 100, 800, 600,
                              NULL, NULL, hInstance_, NULL);
        
        if (window_) {
            ShowWindow(window_, SW_SHOW);
            UpdateWindow(window_);
            
            // 消息循环
            MSG msg;
            while (GetMessage(&msg, NULL, 0, 0) && running_) {
                TranslateMessage(&msg);
                DispatchMessage(&msg);
            }
        }
        
#elif __linux__
        // Linux X11 GUI 实现
        display_ = XOpenDisplay(NULL);
        if (!display_) {
            g_last_error = SOUI_ERROR_OPERATION_FAILED;
            return g_last_error;
        }
        
        screen_ = DefaultScreen(display_);
        
        window_ = XCreateSimpleWindow(display_, RootWindow(display_, screen_),
                                       100, 100, 800, 600,
                                       1, BlackPixel(display_, screen_),
                                       WhitePixel(display_, screen_));
        
        XSelectInput(display_, window_, ExposureMask | KeyPressMask | StructureNotifyMask);
        XMapWindow(display_, window_);
        
        wmDeleteMessage_ = XInternAtom(display_, "WM_DELETE_WINDOW", False);
        XSetWMProtocols(display_, window_, &wmDeleteMessage_, 1);
        
        // 消息循环
        XEvent event;
        while (running_) {
            XNextEvent(display_, &event);
            if (event.type == ClientMessage && 
                event.xclient.data.l[0] == wmDeleteMessage_) {
                break;
            }
        }
        
#endif
        
        g_last_error = SOUI_SUCCESS;
        return g_last_error;
    }
    
    soui_error_t quit() {
        if (!running_) {
            g_last_error = SOUI_ERROR_OPERATION_FAILED;
            return g_last_error;
        }
        
        running_ = false;
        g_last_error = SOUI_SUCCESS;
        return g_last_error;
    }
    
    bool is_running() const {
        return running_;
    }
    
    soui_error_t set_config(const char* key, const char* value) {
        if (!key || !value) {
            g_last_error = SOUI_ERROR_NULL_POINTER;
            return g_last_error;
        }
        
        config_[key] = value;
        g_last_error = SOUI_SUCCESS;
        return g_last_error;
    }
    
    soui_error_t get_config(const char* key, char* value, size_t buffer_size) {
        if (!key || !value) {
            g_last_error = SOUI_ERROR_NULL_POINTER;
            return g_last_error;
        }
        
        auto it = config_.find(key);
        if (it == config_.end()) {
            g_last_error = SOUI_ERROR_RESOURCE_NOT_FOUND;
            return g_last_error;
        }
        
        strncpy(value, it->second.c_str(), buffer_size - 1);
        value[buffer_size - 1] = '\0';
        g_last_error = SOUI_SUCCESS;
        return g_last_error;
    }
};

// 全局应用程序实例
static std::unique_ptr<SouiApplication> g_app = nullptr;

// =========================
// C 接口实现
// =========================

SOUI_API soui_app_handle_t soui_app_create(void) {
    g_app = std::make_unique<SouiApplication>();
    g_last_error = SOUI_SUCCESS;
    return g_app.get();
}

SOUI_API soui_error_t soui_app_initialize(soui_app_handle_t app, int argc, char** argv) {
    if (!app) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    SouiApplication* app_ptr = static_cast<SouiApplication*>(app);
    return app_ptr->initialize(argc, argv);
}

SOUI_API soui_error_t soui_app_run(soui_app_handle_t app) {
    if (!app) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    SouiApplication* app_ptr = static_cast<SouiApplication*>(app);
    return app_ptr->run();
}

SOUI_API soui_error_t soui_app_quit(soui_app_handle_t app) {
    if (!app) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    SouiApplication* app_ptr = static_cast<SouiApplication*>(app);
    return app_ptr->quit();
}

SOUI_API soui_error_t soui_app_is_running(soui_app_handle_t app, bool* is_running) {
    if (!app || !is_running) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    SouiApplication* app_ptr = static_cast<SouiApplication*>(app);
    *is_running = app_ptr->is_running();
    g_last_error = SOUI_SUCCESS;
    return g_last_error;
}

SOUI_API soui_error_t soui_app_destroy(soui_app_handle_t app) {
    if (!app) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    g_app.reset();
    g_last_error = SOUI_SUCCESS;
    return g_last_error;
}

SOUI_API soui_error_t soui_app_set_config(soui_app_handle_t app, const char* key, const char* value) {
    if (!app) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    SouiApplication* app_ptr = static_cast<SouiApplication*>(app);
    return app_ptr->set_config(key, value);
}

SOUI_API soui_error_t soui_app_get_config(soui_app_handle_t app, const char* key, char* value, size_t buffer_size) {
    if (!app) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    SouiApplication* app_ptr = static_cast<SouiApplication*>(app);
    return app_ptr->get_config(key, value, buffer_size);
}

// 工具函数实现
SOUI_API soui_error_t soui_get_last_error(void) {
    return g_last_error;
}

SOUI_API soui_error_t soui_get_error_description(soui_error_t error_code, char* description, size_t buffer_size) {
    if (!description) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    const char* desc = "Unknown error";
    switch (error_code) {
        case SOUI_SUCCESS: desc = "Success"; break;
        case SOUI_ERROR_INVALID_PARAM: desc = "Invalid parameter"; break;
        case SOUI_ERROR_NULL_POINTER: desc = "Null pointer"; break;
        case SOUI_ERROR_OUT_OF_MEMORY: desc = "Out of memory"; break;
        case SOUI_ERROR_OPERATION_FAILED: desc = "Operation failed"; break;
        case SOUI_ERROR_NOT_INITIALIZED: desc = "Not initialized"; break;
        case SOUI_ERROR_ALREADY_INITIALIZED: desc = "Already initialized"; break;
        case SOUI_ERROR_RESOURCE_NOT_FOUND: desc = "Resource not found"; break;
        case SOUI_ERROR_PLATFORM_NOT_SUPPORTED: desc = "Platform not supported"; break;
    }
    
    strncpy(description, desc, buffer_size - 1);
    description[buffer_size - 1] = '\0';
    g_last_error = SOUI_SUCCESS;
    return g_last_error;
}

SOUI_API soui_error_t soui_initialize(void) {
    g_last_error = SOUI_SUCCESS;
    return g_last_error;
}

SOUI_API soui_error_t soui_cleanup(void) {
    g_app.reset();
    g_last_error = SOUI_SUCCESS;
    return g_last_error;
}

SOUI_API soui_error_t soui_get_version(int32_t* major, int32_t* minor, int32_t* patch) {
    if (!major || !minor || !patch) {
        g_last_error = SOUI_ERROR_NULL_POINTER;
        return g_last_error;
    }
    
    *major = 1;
    *minor = 0;
    *patch = 0;
    g_last_error = SOUI_SUCCESS;
    return g_last_error;
}