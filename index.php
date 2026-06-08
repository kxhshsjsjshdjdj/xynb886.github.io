<?php
// 白名单域名配置（格式：域名 => 到期时间戳）
$whitelist_domains = array(
    "输入你的域名" => strtotime("2035-12-31 00:00:00"), // 默认长期有效
);

// 获取URL参数
$encoded_url = isset($_GET['xy']) ? urldecode(trim($_GET['xy'])) : '';

// 如果没有参数，显示测试页面
if (empty($encoded_url)) {
    display_test_page();
    exit;
}

// 解码Base64 URL
$decoded_url = base64_decode(str_replace(' ', '+', $encoded_url), true);
if ($decoded_url === false || empty($decoded_url)) {
    show_error("无效的URL编码");
    exit;
}

// 再次解码URL编码的字符串，确保URL格式正确
$decoded_url = urldecode($decoded_url);

// 验证URL格式 - 优化处理带文件后缀的URL
if (!filter_var($decoded_url, FILTER_VALIDATE_URL)) {
    if (!preg_match('/^https?:\/\//i', $decoded_url)) {
        $test_url = 'https://' . ltrim($decoded_url, '/');
        $decoded_url = $test_url;
    }
}

// 强制将http转为https
if (preg_match('/^http:\/\//i', $decoded_url)) {
    $decoded_url = preg_replace('/^http:\/\//i', 'https://', $decoded_url);
}

// 解析域名
$domain = extract_domain($decoded_url);
if ($domain === false || empty($domain)) {
    show_error("无效的URL格式或无法解析域名");
    exit;
}

// 验证域名是否在白名单中且未过期
$check_result = check_domain_whitelisted($domain, $whitelist_domains);
if ($check_result !== true) {
    show_error($check_result);
    exit;
}

// 验证通过，显示iframe
display_iframe($decoded_url);
exit;

// ================ 功能函数 ================

/**
 * 从URL中提取域名
 */
function extract_domain($url) {
    // 先尝试解码URL编码的字符串
    $decoded_url = urldecode($url);
    
    // 解析URL
    $parsed = @parse_url($decoded_url);
    if ($parsed === false || !isset($parsed['host']) || empty($parsed['host'])) {
        // 如果解析失败，尝试直接从URL中提取域名
        if (preg_match('/^(https?:\/\/)?([a-zA-Z0-9\-\.]+)/i', $decoded_url, $matches)) {
            $host = $matches[2];
        } else {
            return false;
        }
    } else {
        $host = $parsed['host'];
    }
    
    $host = strtolower(trim($host));
    
    // 移除端口号
    $host = preg_replace('/:\d+$/', '', $host);
    
    return $host;
}

/**
 * 检查域名是否在白名单中且未过期
 */
function check_domain_whitelisted($domain, $whitelist) {
    if (empty($domain) || empty($whitelist)) {
        return "白名单为空或域名无效";
    }
    
    $current_time = time();
    
    // 修复：更严格的域名匹配
    foreach ($whitelist as $allowed_domain => $expire_time) {
        if (empty($allowed_domain)) {
            continue;
        }
        
        // 精确匹配
        if ($domain === $allowed_domain) {
            if ($current_time > $expire_time) {
                $expire_date = date("Y-m-d H:i:s", $expire_time);
                return "域名 [{$allowed_domain}] 已过期（到期时间: {$expire_date}）";
            }
            return true;
        }
        
        // 修复：更严格的子域名匹配
        if (strpos($domain, '.') !== false) {
            $allowed_domain_escaped = preg_quote($allowed_domain, '/');
            if (preg_match('/\.' . $allowed_domain_escaped . '$/', $domain)) {
                if ($current_time > $expire_time) {
                    $expire_date = date("Y-m-d H:i:s", $expire_time);
                    return "域名 [{$allowed_domain}] 已过期（到期时间: {$expire_date}）";
                }
                return true;
            }
        }
    }
    
    $safe_domain = htmlspecialchars($domain, ENT_QUOTES, 'UTF-8');
    return "域名 [{$safe_domain}] 不在白名单中";
}

/**
 * 显示错误页面
 */
function show_error($error_msg) {
    $display_msg = htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8');
    ?>
    <!DOCTYPE html>
    <html lang="zh-CN" style="height: 100%;">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="format-detection" content="telephone=no">
        <title>访问受限</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                -webkit-user-select: none;
                -moz-user-select: none;
                -ms-user-select: none;
                user-select: none;
                -webkit-tap-highlight-color: transparent;
            }
            html, body {
                height: 100%;
                width: 100%;
                overflow: hidden;
                background: #ffffff;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                -webkit-text-size-adjust: 100%;
                -webkit-font-smoothing: antialiased;
            }
            .error-container {
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
                text-align: center;
            }
            .error-icon {
                font-size: 50px;
                margin-bottom: 20px;
                color: #ff4757;
            }
            .error-title {
                font-size: 22px;
                color: #333;
                margin-bottom: 15px;
                font-weight: 600;
            }
            .error-message {
                font-size: 16px;
                color: #666;
                margin-bottom: 30px;
                line-height: 1.5;
                max-width: 90%;
                word-break: break-word;
            }
            .contact-info {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 12px;
                border: 1px solid #e9ecef;
                max-width: 90%;
            }
            .contact-info p {
                color: #333;
                margin: 8px 0;
                font-size: 15px;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon"></div>
            <h1 class="error-title">访问受限</h1>
            <div class="error-message"><?php echo $display_msg; ?></div>
            <div class="contact-info">
                <p>请联系客服续费或添加白名单</p>
                <p>TG: @wdzxwl</p>
            </div>
        </div>
        
        <script>
            // 简单的保护措施
            document.addEventListener('contextmenu', e => e.preventDefault());
            document.addEventListener('keydown', e => {
                if ([123, 73, 74, 67, 85].includes(e.keyCode) || 
                    (e.ctrlKey && e.shiftKey && [73, 74, 67].includes(e.keyCode)) ||
                    (e.ctrlKey && e.keyCode === 85)) {
                    e.preventDefault();
                }
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}

/**
 * 显示测试页面
 */
function display_test_page() {
    ?>
    <!DOCTYPE html>
    <html lang="zh-CN" style="height: 100%;">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="format-detection" content="telephone=no">
        <title>直开接口-@wdzxwl</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                -webkit-tap-highlight-color: transparent;
            }
            html, body {
                height: 100%;
                width: 100%;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: #ffffff;
                display: flex;
                justify-content: center;
                align-items: center;
                -webkit-text-size-adjust: 100%;
                -webkit-font-smoothing: antialiased;
            }
            .test-container {
                background: #ffffff;
                padding: 30px;
                border-radius: 16px;
                text-align: center;
                max-width: 90%;
            }
            h1 {
                font-size: 24px;
                color: #d7aad5;
                margin-bottom: 15px;
                font-weight: 600;
            }
            .status {
                color: #6bd9ef;
                font-weight: bold;
                font-size: 16px;
                margin: 10px 0;
            }
        </style>
    </head>
    <body>
        <div class="test-container">
            <h1>防红接口运行正常</h1>
            <div class="status">接口购买联系TG：@wdzxwl</div>
            <div class="status">价格私聊咨询</div>
        </div>
        
        <script>
            document.addEventListener('contextmenu', e => e.preventDefault());
            document.onkeydown = e => {
                if ([123, 73, 74, 67, 85].includes(e.keyCode) || 
                    (e.ctrlKey && e.shiftKey && [73, 74, 67].includes(e.keyCode)) ||
                    (e.ctrlKey && e.keyCode === 85)) {
                    e.preventDefault();
                }
            };
        </script>
    </body>
    </html>
    <?php
    exit;
}

/**
 * 显示iframe页面 - 修复全屏问题
 */
function display_iframe($url) {
    $safe_url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    ?>
    <!DOCTYPE html>
    <html lang="zh-CN" style="height: 100%;">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="format-detection" content="telephone=no">
        <meta http-equiv="Content-Security-Policy" content="default-src 'self' https: data: gap: https://ssl.gstatic.com 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; media-src *; frame-src 'self' <?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>">
        <title>在线咨询</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                -webkit-user-select: none;
                -moz-user-select: none;
                -ms-user-select: none;
                user-select: none;
                -webkit-tap-highlight-color: transparent;
            }
            html, body {
                height: 100%;
                width: 100%;
                overflow: hidden;
                background: #000;
                -webkit-text-size-adjust: 100%;
                -webkit-font-smoothing: antialiased;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
            }
            iframe {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                border: none;
                display: block;
                z-index: 1;
            }
            .loading {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: #fff;
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                z-index: 9999;
                transition: opacity 0.3s ease;
            }
            .loader {
                width: 40px;
                height: 40px;
                border: 4px solid #f3f3f3;
                border-top: 4px solid #667eea;
                border-radius: 50%;
                animation: spin 1s linear infinite;
                margin-bottom: 20px;
            }
            .loading-text {
                font-size: 16px;
                color: #666;
            }
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        </style>
    </head>
    <body>
        <div class="loading" id="loading">
            <div class="loader"></div>
            <div class="loading-text" id="loadingText">正在加载中...</div>
        </div>
        
        <iframe 
            id="embeddedPage" 
            sandbox="allow-same-origin allow-scripts allow-forms allow-popups allow-modals allow-top-navigation allow-presentation"
            allow="autoplay; camera; microphone; geolocation; payment; fullscreen"
            allowfullscreen
            webkitallowfullscreen
            mozallowfullscreen
            referrerpolicy="no-referrer-when-downgrade"
            src="<?php echo $safe_url; ?>"
            onload="hideLoading();"
            onerror="showLoadError();"
            style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; border: none;">
        </iframe>
        
        <script>
            // 页面元素
            var loading = document.getElementById('loading');
            var loadingText = document.getElementById('loadingText');
            var iframe = document.getElementById('embeddedPage');
            
            // 隐藏加载动画
            function hideLoading() {
                loading.style.opacity = '0';
                setTimeout(function() {
                    loading.style.display = 'none';
                }, 300);
            }
            
            // 显示加载错误
            function showLoadError() {
                loadingText.innerHTML = '加载失败，请检查网络或稍后重试';
                loadingText.style.color = '#ff4757';
                
                setTimeout(function() {
                    window.location.reload();
                }, 3000);
            }
            
            // 全屏优化
            function fullscreenOptimize() {
                var isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
                var isAndroid = /Android/.test(navigator.userAgent);
                
                // iOS全屏适配
                if (isIOS) {
                    // 修复iframe在iOS中的滚动
                    iframe.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; border: none; -webkit-overflow-scrolling: touch;';
                    
                    // 防止iOS下拉刷新
                    document.body.style.overflow = 'hidden';
                    document.documentElement.style.overflow = 'hidden';
                    
                    // 修复iOS点击延迟
                    document.addEventListener('touchstart', function() {}, {passive: true});
                    
                    // 防止iOS橡皮筋效果
                    document.body.addEventListener('touchmove', function(e) {
                        if (document.documentElement.scrollHeight <= window.innerHeight) {
                            e.preventDefault();
                        }
                    }, { passive: false });
                    
                    // 修复iOS底部安全区域
                    document.documentElement.style.height = 'calc(100% + env(safe-area-inset-bottom))';
                }
                
                // Android全屏适配
                if (isAndroid) {
                    // 修复Android全屏
                    if (window.AndroidFullScreen) {
                        AndroidFullScreen.immersiveMode();
                    }
                }
                
                // 强制全屏CSS
                document.documentElement.style.height = '100%';
                document.body.style.height = '100%';
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            }
            
            // 防调试保护
            document.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                return false;
            });
            
            document.addEventListener('keydown', function(e) {
                if (e.keyCode === 123 || 
                    (e.ctrlKey && e.shiftKey && [73, 74, 67].includes(e.keyCode)) || 
                    (e.ctrlKey && e.keyCode === 85)) {
                    e.preventDefault();
                    return false;
                }
            });
            
            // 初始化
            window.addEventListener('DOMContentLoaded', function() {
                fullscreenOptimize();
                
                // 设置加载超时
                setTimeout(function() {
                    if (loading.style.display !== 'none') {
                        showLoadError();
                    }
                }, 10000);
                
                // 页面加载完成后的优化
                window.addEventListener('load', function() {
                    // 确保全屏
                    iframe.style.height = '100%';
                    iframe.style.width = '100%';
                });
            });
            
            // 页面可见性变化时保持全屏
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden) {
                    fullscreenOptimize();
                }
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}