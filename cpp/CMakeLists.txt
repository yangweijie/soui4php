cmake_minimum_required(VERSION 3.15)
project(SouiWrapper VERSION 1.0.0 LANGUAGES CXX)

# 设置 C++ 标准
set(CMAKE_CXX_STANDARD 17)
set(CMAKE_CXX_STANDARD_REQUIRED ON)

# SOUI4 框架路径
set(SOUI_ROOT_DIR "${CMAKE_CURRENT_SOURCE_DIR}/../soui-master")
set(SOUI_INCLUDE_DIR "${SOUI_ROOT_DIR}/SOUI/include")
set(SOUI_SRC_DIR "${SOUI_ROOT_DIR}/SOUI/src")

# 检查 SOUI4 框架是否存在
if(NOT EXISTS "${SOUI_ROOT_DIR}")
    message(FATAL_ERROR "SOUI4 framework not found at ${SOUI_ROOT_DIR}")
endif()

if(NOT EXISTS "${SOUI_INCLUDE_DIR}")
    message(FATAL_ERROR "SOUI4 include directory not found at ${SOUI_INCLUDE_DIR}")
endif()

# 设置构建类型
if(NOT CMAKE_BUILD_TYPE)
    set(CMAKE_BUILD_TYPE Release)
endif()

# 编译选项
if(CMAKE_BUILD_TYPE STREQUAL "Debug")
    set(CMAKE_CXX_FLAGS "${CMAKE_CXX_FLAGS} -g -O0 -DDEBUG")
else()
    set(CMAKE_CXX_FLAGS "${CMAKE_CXX_FLAGS} -O3 -DNDEBUG")
endif()

# 平台特定设置
if(WIN32)
    add_definitions(-DWIN32_LEAN_AND_MEAN)
    add_definitions(-DNOMINMAX)
    set(CMAKE_WINDOWS_EXPORT_ALL_SYMBOLS ON)
elseif(APPLE)
    set(CMAKE_OSX_DEPLOYMENT_TARGET "10.15")
    # 设置 Objective-C++ 编译器
    set_source_files_properties(src/soui_app_wrapper.mm PROPERTIES LANGUAGE CXX)
    enable_language(OBJCXX)
elseif(UNIX)
    set(CMAKE_POSITION_INDEPENDENT_CODE ON)
endif()

# 包含目录
include_directories(${CMAKE_CURRENT_SOURCE_DIR}/include)

# 源文件
set(SOURCES
    src/soui_app_wrapper.mm
    src/soui_window_wrapper.cpp
    src/soui_widget_wrapper.cpp
    src/soui_event_wrapper.cpp
    src/soui_resource_wrapper.cpp
)

# 头文件
set(HEADERS
    include/soui_wrapper.h
)

# 添加 SOUI4 包含目录
include_directories(${SOUI_INCLUDE_DIR})
include_directories(${CMAKE_CURRENT_SOURCE_DIR}/include)

# 创建共享库
add_library(soui_wrapper SHARED ${SOURCES} ${HEADERS})

# 设置输出目录
set_target_properties(soui_wrapper PROPERTIES
    LIBRARY_OUTPUT_DIRECTORY ${CMAKE_CURRENT_SOURCE_DIR}/../lib/${CMAKE_SYSTEM_NAME}/${CMAKE_SYSTEM_PROCESSOR}
    RUNTIME_OUTPUT_DIRECTORY ${CMAKE_CURRENT_SOURCE_DIR}/../lib/${CMAKE_SYSTEM_NAME}/${CMAKE_SYSTEM_PROCESSOR}
    ARCHIVE_OUTPUT_DIRECTORY ${CMAKE_CURRENT_SOURCE_DIR}/../lib/${CMAKE_SYSTEM_NAME}/${CMAKE_SYSTEM_PROCESSOR}
)

# 链接库
if(WIN32)
    target_link_libraries(soui_wrapper 
        kernel32
        user32
        gdi32
        shell32
        ole32
        oleaut32
    )
elseif(APPLE)
    target_link_libraries(soui_wrapper 
        "-framework Cocoa"
        "-framework CoreGraphics"
        "-framework CoreFoundation"
        "-framework QuartzCore"
        "-framework AppKit"
    )
elseif(UNIX)
    target_link_libraries(soui_wrapper 
        pthread
        X11
        Xext
    )
endif()

# 添加 SOUI4 库依赖（如果存在）
set(SOUI_LIB_DIR "${SOUI_ROOT_DIR}/build/${CMAKE_BUILD_TYPE}")
if(EXISTS "${SOUI_LIB_DIR}")
    target_link_directories(soui_wrapper ${SOUI_LIB_DIR})
    if(APPLE)
        target_link_libraries(soui_wrapper soui)
    elseif(WIN32)
        target_link_libraries(soui_wrapper soui)
    elseif(UNIX)
        target_link_libraries(soui_wrapper soui)
    endif()
endif()

# 编译定义
target_compile_definitions(soui_wrapper PRIVATE SOUI_WRAPPER_EXPORTS)

# 安装规则
install(TARGETS soui_wrapper
    LIBRARY DESTINATION lib
    RUNTIME DESTINATION bin
    ARCHIVE DESTINATION lib
)

install(FILES ${HEADERS} DESTINATION include)

# 创建符号链接（用于不同平台）
if(UNIX)
    add_custom_command(TARGET soui_wrapper POST_BUILD
        COMMAND ${CMAKE_COMMAND} -E create_symlink
        "$<TARGET_FILE:soui_wrapper>"
        "${CMAKE_CURRENT_SOURCE_DIR}/../lib/libsoui_wrapper${CMAKE_SHARED_LIBRARY_SUFFIX}"
    )
endif()

# 测试目标
enable_testing()
# add_subdirectory(tests OPTIONAL)  # 暂时注释掉，因为 tests 目录不存在