package ir.rokh7.app;

import android.content.ClipData;
import android.content.ClipboardManager;
import android.content.Context;
import android.graphics.Color;
import android.graphics.drawable.ColorDrawable;
import android.app.DownloadManager;
import android.net.Uri;
import android.os.Bundle;
import android.os.Environment;
import android.os.Handler;
import android.os.Looper;
import android.print.CastingPrintBridge;
import android.view.WindowManager;
import android.webkit.CookieManager;
import android.webkit.JavascriptInterface;
import android.webkit.URLUtil;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.widget.Toast;
import androidx.activity.OnBackPressedCallback;
import androidx.core.splashscreen.SplashScreen;
import com.getcapacitor.Bridge;
import com.getcapacitor.BridgeActivity;
import com.getcapacitor.WebViewListener;
import java.io.File;
import java.io.FileInputStream;
import java.io.IOException;
import java.util.Locale;
import java.util.concurrent.CountDownLatch;
import java.util.concurrent.TimeUnit;

public class MainActivity extends BridgeActivity {
    private static final long SPLASH_TIMEOUT_MS = 12000L;
    private static final int APP_WINDOW_COLOR = Color.parseColor("#F3EEE4");
    private static final String PORTAL_HOME_URL = "https://7rokh.com/casting-portal/home.php";
    private static final String PORTAL_CART_URL = "https://7rokh.com/casting-portal/cart.php";
    private volatile boolean pageReady = false;
    private final Handler mainHandler = new Handler(Looper.getMainLooper());
    private final CastingPdfStore pdfStore = new CastingPdfStore();
    private int resumePrintToken = 0;

    @Override
    public void onCreate(Bundle savedInstanceState) {
        SplashScreen splash = SplashScreen.installSplashScreen(this);
        splash.setKeepOnScreenCondition(() -> !pageReady);
        splash.setOnExitAnimationListener(provider -> provider.remove());

        this.bridgeBuilder.addWebViewListener(new WebViewListener() {
            @Override
            public void onPageStarted(WebView webView) {
                styleWebView(webView);
            }

            @Override
            public void onPageLoaded(WebView webView) {
                styleWebView(webView);
                hideSplash();
            }

            @Override
            public void onReceivedError(WebView webView) {
                hideSplash();
            }

            @Override
            public void onReceivedHttpError(WebView webView) {
                hideSplash();
            }
        });

        super.onCreate(savedInstanceState);
        allowPasteCapture();
        clearSplashWindowBackground();
        Bridge bridge = getBridge();
        if (bridge != null) {
            attachAppBridge(bridge.getWebView());
        }
        mainHandler.postDelayed(this::hideSplash, SPLASH_TIMEOUT_MS);
        registerBackNavigationHandler();
    }

    @Override
    public void onResume() {
        super.onResume();
        allowPasteCapture();
        clearSplashWindowBackground();
    }

    @Override
    public void onWindowFocusChanged(boolean hasFocus) {
        super.onWindowFocusChanged(hasFocus);
        if (hasFocus) {
            allowPasteCapture();
            clearSplashWindowBackground();
        }
    }

    private void allowPasteCapture() {
        getWindow().clearFlags(WindowManager.LayoutParams.FLAG_SECURE);
    }

    private void clearSplashWindowBackground() {
        getWindow().clearFlags(WindowManager.LayoutParams.FLAG_SECURE);
        setTheme(R.style.AppTheme_NoActionBar);
        getWindow().setBackgroundDrawable(new ColorDrawable(APP_WINDOW_COLOR));
    }

    private void attachAppBridge(WebView webView) {
        if (webView == null) {
            return;
        }
        webView.addJavascriptInterface(new CastingAppBridge(), "CastingApp");
    }

    private boolean isPortalHost() {
        Bridge bridge = getBridge();
        WebView webView = bridge != null ? bridge.getWebView() : null;
        if (webView == null) {
            return false;
        }
        String url = webView.getUrl();
        if (url == null || url.isEmpty()) {
            return false;
        }
        String host;
        try {
            host = Uri.parse(url).getHost();
        } catch (Exception ex) {
            return false;
        }
        if (host == null) {
            return false;
        }
        host = host.toLowerCase(Locale.US);
        if (host.startsWith("www.")) {
            host = host.substring(4);
        }
        return "7rokh.com".equals(host)
            || host.endsWith(".7rokh.com")
            || "7rokh.ir".equals(host)
            || host.endsWith(".7rokh.ir")
            || "localhost".equals(host)
            || "127.0.0.1".equals(host);
    }

    private void notifyResumeSaved(boolean ok) {
        Bridge bridge = getBridge();
        WebView webView = bridge != null ? bridge.getWebView() : null;
        if (webView == null) {
            return;
        }
        String js = "window.__castingResumeSaved&&window.__castingResumeSaved(" + (ok ? "true" : "false") + ")";
        try {
            webView.evaluateJavascript(js, null);
        } catch (Exception ignored) {
            /* ignore */
        }
    }

    public class CastingAppBridge {
        @JavascriptInterface
        public void setSecureCapture(boolean secure) {
            runOnUiThread(() -> allowPasteCapture());
        }

        @JavascriptInterface
        public String getClipboardText() {
            if (Looper.myLooper() == Looper.getMainLooper()) {
                return readClipboardNow();
            }
            final String[] out = {""};
            final CountDownLatch latch = new CountDownLatch(1);
            mainHandler.post(() -> {
                try {
                    out[0] = readClipboardNow();
                } finally {
                    latch.countDown();
                }
            });
            try {
                latch.await(2000, TimeUnit.MILLISECONDS);
            } catch (InterruptedException ignored) {
                Thread.currentThread().interrupt();
            }
            return out[0] != null ? out[0] : "";
        }

        @JavascriptInterface
        public void beginSave(String id, String filename, String mime, int total) {
            pdfStore.begin(id, filename, mime, total);
        }

        @JavascriptInterface
        public void appendSave(String id, int index, String chunk) {
            pdfStore.append(id, index, chunk);
        }

        @JavascriptInterface
        public void downloadUrl(String url, String filename) {
            mainHandler.post(() -> enqueuePortalDownload(url, filename));
        }

        @JavascriptInterface
        public void finishSave(String id) {
            final CastingPdfStore.SavedPdf pdf = pdfStore.take(id);
            mainHandler.post(() -> {
                CastingPdfStore.Stored stored = null;
                if (pdf != null && isPortalHost()) {
                    try {
                        stored = pdfStore.store(MainActivity.this, pdf.bytes, pdf.filename);
                    } catch (Exception ignored) {
                        stored = null;
                    }
                }
                boolean ok = stored != null;
                notifyResumeSaved(ok);
                if (!ok || stored == null) {
                    return;
                }
                if (stored.inDownloads) {
                    Toast.makeText(
                        MainActivity.this,
                        "\u0631\u0632\u0648\u0645\u0647 \u062f\u0631 \u067e\u0648\u0634\u0647 \u062f\u0627\u0646\u0644\u0648\u062f \u0630\u062e\u06cc\u0631\u0647 \u0634\u062f",
                        Toast.LENGTH_LONG
                    ).show();
                }
                Uri savedUri = stored.uri;
                mainHandler.postDelayed(() -> pdfStore.present(MainActivity.this, savedUri), 350);
            });
        }
    }

    private volatile String lastClipCache = "";

    @SuppressWarnings("deprecation")
    private String readClipboardNow() {
        try {
            ClipboardManager clipboard = (ClipboardManager) getSystemService(Context.CLIPBOARD_SERVICE);
            if (clipboard == null) {
                return lastClipCache;
            }
            ClipData clip = clipboard.getPrimaryClip();
            if (clip != null && clip.getItemCount() > 0) {
                CharSequence text = clip.getItemAt(0).coerceToText(this);
                if (text != null && text.length() > 0) {
                    lastClipCache = text.toString();
                    return lastClipCache;
                }
            }
            CharSequence legacy = clipboard.getText();
            if (legacy != null && legacy.length() > 0) {
                lastClipCache = legacy.toString();
                return lastClipCache;
            }
        } catch (Exception ignored) {
            /* ignore */
        }
        return lastClipCache != null ? lastClipCache : "";
    }

    private void registerBackNavigationHandler() {
        getOnBackPressedDispatcher().addCallback(this, new OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                Bridge bridge = getBridge();
                WebView webView = bridge != null ? bridge.getWebView() : null;
                if (webView != null && webView.canGoBack()) {
                    webView.goBack();
                    return;
                }
                if (webView != null && !isPortalHomeUrl(webView.getUrl())) {
                    webView.loadUrl(resolveFallbackUrl(webView.getUrl()));
                    return;
                }
                setEnabled(false);
                getOnBackPressedDispatcher().onBackPressed();
            }
        });
    }

    private String resolveFallbackUrl(String url) {
        if (url == null || url.isEmpty()) {
            return PORTAL_HOME_URL;
        }
        String lower = url.toLowerCase();
        if (lower.contains("checkout")
            || lower.contains("cart.php")
            || lower.contains("membership")
            || lower.contains("shaparak")
            || lower.contains("behpardakht")) {
            return PORTAL_CART_URL;
        }
        return PORTAL_HOME_URL;
    }

    private boolean isPortalHomeUrl(String url) {
        if (url == null || url.isEmpty()) {
            return false;
        }
        return url.contains("/casting-portal/home.php")
            || url.endsWith("/casting-portal/")
            || url.endsWith("/casting-portal");
    }

    private void hideSplash() {
        pageReady = true;
        clearSplashWindowBackground();
    }

    private void hookResumeDownload(WebView webView) {
        if (webView == null) {
            return;
        }
        String url = webView.getUrl();
        if (url == null || !url.toLowerCase(Locale.US).contains("resume")) {
            return;
        }
        webView.evaluateJavascript(RESUME_DOWNLOAD_HOOK, null);
    }

    private void printResume(String filename) {
        if (!isPortalHost()) {
            notifyResumeSaved(false);
            return;
        }
        Bridge bridge = getBridge();
        WebView webView = bridge != null ? bridge.getWebView() : null;
        if (webView == null) {
            notifyResumeSaved(false);
            return;
        }
        final int token = ++resumePrintToken;
        final String safeName = filename == null ? "" : filename;
        File file = new File(getCacheDir(), "resume-print.pdf");
        try {
            CastingPrintBridge.write(webView, file, ok -> mainHandler.post(() -> {
                if (!ok) {
                    failResumePrint(token);
                    return;
                }
                finishResumePrint(token, file, safeName);
            }));
        } catch (Exception ex) {
            failResumePrint(token);
            return;
        }
        mainHandler.postDelayed(() -> failResumePrint(token), 30000L);
    }

    private void finishResumePrint(int token, File file, String filename) {
        if (token != resumePrintToken) {
            return;
        }
        resumePrintToken++;
        byte[] bytes = readFileBytes(file);
        if (!isPdf(bytes)) {
            notifyResumeSaved(false);
            return;
        }
        CastingPdfStore.Stored stored;
        try {
            stored = pdfStore.store(this, bytes, filename);
        } catch (Exception ex) {
            stored = null;
        }
        boolean ok = stored != null;
        notifyResumeSaved(ok);
        if (!ok || stored == null) {
            return;
        }
        if (stored.inDownloads) {
            Toast.makeText(
                this,
                "\u0631\u0632\u0648\u0645\u0647 \u062f\u0631 \u067e\u0648\u0634\u0647 \u062f\u0627\u0646\u0644\u0648\u062f \u0630\u062e\u06cc\u0631\u0647 \u0634\u062f",
                Toast.LENGTH_LONG
            ).show();
        }
        Uri savedUri = stored.uri;
        mainHandler.postDelayed(() -> pdfStore.present(this, savedUri), 350);
    }

    private void failResumePrint(int token) {
        mainHandler.post(() -> {
            if (token != resumePrintToken) {
                return;
            }
            resumePrintToken++;
            notifyResumeSaved(false);
        });
    }

    private static byte[] readFileBytes(File file) {
        if (file == null || !file.isFile()) {
            return null;
        }
        long length = file.length();
        if (length < 5 || length > 12L * 1024L * 1024L) {
            return null;
        }
        byte[] bytes = new byte[(int) length];
        try (FileInputStream in = new FileInputStream(file)) {
            int offset = 0;
            while (offset < bytes.length) {
                int read = in.read(bytes, offset, bytes.length - offset);
                if (read < 0) {
                    return null;
                }
                offset += read;
            }
            return bytes;
        } catch (IOException ex) {
            return null;
        }
    }

    private static boolean isPdf(byte[] bytes) {
        return bytes != null
            && bytes.length > 5
            && bytes[0] == '%'
            && bytes[1] == 'P'
            && bytes[2] == 'D'
            && bytes[3] == 'F';
    }

    private static final String RESUME_DOWNLOAD_HOOK = """
        (function () {
          if (window.__castingResumeHook) return;
          window.__castingResumeHook = true;
          document.addEventListener('click', function (event) {
            var node = event.target;
            var button = node && node.closest ? node.closest('#resume-save') : null;
            if (!button || !window.CastingApp) return;
            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
            if (button.disabled) return;
            var filename = button.getAttribute('data-filename') || 'resume.pdf';
            button.disabled = true;
            button.textContent = '\u062f\u0631 \u062d\u0627\u0644 \u0630\u062e\u06cc\u0631\u0647\u2026';
            var timer = setTimeout(function () {
              button.disabled = false;
              button.textContent = '\u0630\u062e\u06cc\u0631\u0647 \u0645\u0645\u06a9\u0646 \u0646\u0634\u062f';
            }, 30000);
            window.__castingResumeSaved = function (ok) {
              clearTimeout(timer);
              button.disabled = false;
              button.textContent = ok ? '\u0630\u062e\u06cc\u0631\u0647 \u0634\u062f' : '\u0630\u062e\u06cc\u0631\u0647 \u0645\u0645\u06a9\u0646 \u0646\u0634\u062f';
            };
            try {
              window.CastingApp.saveResume(filename);
            } catch (err) {
              window.__castingResumeSaved(false);
            }
          }, true);
        })();
        """;

    private void styleWebView(WebView webView) {
        if (webView == null) {
            return;
        }
        allowPasteCapture();
        attachAppBridge(webView);
        webView.setLongClickable(false);
        webView.setHapticFeedbackEnabled(false);
        webView.setBackgroundColor(APP_WINDOW_COLOR);
        WebView.setWebContentsDebuggingEnabled(false);
        WebSettings settings = webView.getSettings();
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(false);
        settings.setSupportZoom(false);
        settings.setBuiltInZoomControls(false);
        settings.setDisplayZoomControls(false);
        settings.setUseWideViewPort(true);
        settings.setLoadWithOverviewMode(true);
        settings.setTextZoom(100);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        attachDownloadHandler(webView);
    }

    private void enqueuePortalDownload(String url, String filename) {
        if (!isResumeExportUrl(url)) {
            Toast.makeText(this, "\u062f\u0627\u0646\u0644\u0648\u062f \u0645\u0645\u06a9\u0646 \u0646\u0634\u062f", Toast.LENGTH_SHORT).show();
            return;
        }
        try {
            String name = filename == null ? "" : filename.trim().replaceAll("[\\\\/:*?\"<>|]", "");
            if (name.isEmpty()) {
                name = "resume.pdf";
            }
            if (!name.toLowerCase(Locale.US).endsWith(".pdf")) {
                name = name + ".pdf";
            }
            DownloadManager.Request request = new DownloadManager.Request(Uri.parse(url));
            String cookie = CookieManager.getInstance().getCookie(url);
            if (cookie != null && !cookie.isEmpty()) {
                request.addRequestHeader("Cookie", cookie);
            }
            request.setMimeType("application/pdf");
            request.setTitle(name);
            request.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
            request.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, name);
            DownloadManager manager = (DownloadManager) getSystemService(DOWNLOAD_SERVICE);
            if (manager == null) {
                Toast.makeText(this, "\u062f\u0627\u0646\u0644\u0648\u062f \u0645\u0645\u06a9\u0646 \u0646\u0634\u062f", Toast.LENGTH_SHORT).show();
                return;
            }
            manager.enqueue(request);
            Toast.makeText(this, "\u062f\u0627\u0646\u0644\u0648\u062f \u0634\u0631\u0648\u0639 \u0634\u062f", Toast.LENGTH_SHORT).show();
        } catch (Exception ignored) {
            Toast.makeText(this, "\u062f\u0627\u0646\u0644\u0648\u062f \u0645\u0645\u06a9\u0646 \u0646\u0634\u062f", Toast.LENGTH_SHORT).show();
        }
    }

    private boolean isResumeExportUrl(String url) {
        if (url == null || url.isEmpty()) {
            return false;
        }
        Uri uri;
        try {
            uri = Uri.parse(url);
        } catch (Exception ex) {
            return false;
        }
        if (uri == null || !"https".equalsIgnoreCase(uri.getScheme())) {
            return false;
        }
        String host = uri.getHost();
        if (host == null) {
            return false;
        }
        host = host.toLowerCase(Locale.US);
        if (host.startsWith("www.")) {
            host = host.substring(4);
        }
        boolean portal = "7rokh.com".equals(host)
            || host.endsWith(".7rokh.com")
            || "7rokh.ir".equals(host)
            || host.endsWith(".7rokh.ir");
        String path = uri.getPath();
        return portal && path != null && path.contains("resume-export.php");
    }

    private void attachDownloadHandler(WebView webView) {
        CookieManager cookies = CookieManager.getInstance();
        cookies.setAcceptCookie(true);
        cookies.setAcceptThirdPartyCookies(webView, true);
        webView.setDownloadListener((url, userAgent, contentDisposition, mimeType, contentLength) -> {
            if (url == null || url.startsWith("blob:") || url.startsWith("data:")) {
                return;
            }
            try {
                String name = URLUtil.guessFileName(url, contentDisposition, mimeType);
                if (name == null || name.trim().isEmpty() || name.toLowerCase(Locale.US).endsWith(".php")) {
                    name = "resume.pdf";
                }
                DownloadManager.Request request = new DownloadManager.Request(Uri.parse(url));
                String cookie = cookies.getCookie(url);
                if (cookie != null && !cookie.isEmpty()) {
                    request.addRequestHeader("Cookie", cookie);
                }
                if (userAgent != null && !userAgent.isEmpty()) {
                    request.addRequestHeader("User-Agent", userAgent);
                }
                String type = (mimeType == null || mimeType.isEmpty()) ? "application/pdf" : mimeType;
                request.setMimeType(type);
                request.setTitle(name);
                request.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
                request.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, name);
                DownloadManager manager = (DownloadManager) getSystemService(DOWNLOAD_SERVICE);
                if (manager == null) {
                    return;
                }
                manager.enqueue(request);
                Toast.makeText(this, "\u062f\u0627\u0646\u0644\u0648\u062f \u0634\u0631\u0648\u0639 \u0634\u062f", Toast.LENGTH_SHORT).show();
            } catch (Exception ignored) {
                Toast.makeText(this, "\u062f\u0627\u0646\u0644\u0648\u062f \u0645\u0645\u06a9\u0646 \u0646\u0634\u062f", Toast.LENGTH_SHORT).show();
            }
        });
    }
}
