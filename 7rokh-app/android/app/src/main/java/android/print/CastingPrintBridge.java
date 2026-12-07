package android.print;

import android.os.Bundle;
import android.os.CancellationSignal;
import android.os.ParcelFileDescriptor;
import android.webkit.WebView;

import java.io.File;
import java.io.IOException;

/**
 * LayoutResultCallback's constructor is package-private in the SDK stub.
 * This class lives in android.print so it can receive the WebView print output.
 */
public final class CastingPrintBridge {
    public interface Callback {
        void onDone(boolean ok);
    }

    private CastingPrintBridge() {
    }

    public static void write(WebView webView, File file, Callback callback) {
        ParcelFileDescriptor descriptor;
        try {
            descriptor = ParcelFileDescriptor.open(
                file,
                ParcelFileDescriptor.MODE_CREATE
                    | ParcelFileDescriptor.MODE_TRUNCATE
                    | ParcelFileDescriptor.MODE_READ_WRITE
            );
        } catch (IOException ex) {
            callback.onDone(false);
            return;
        }
        PrintAttributes attributes = new PrintAttributes.Builder()
            .setMediaSize(PrintAttributes.MediaSize.ISO_A4)
            .setResolution(new PrintAttributes.Resolution("pdf", "pdf", 300, 300))
            .setMinMargins(PrintAttributes.Margins.NO_MARGINS)
            .build();
        PrintDocumentAdapter adapter = webView.createPrintDocumentAdapter("resume");
        adapter.onLayout(
            null,
            attributes,
            new CancellationSignal(),
            new PrintDocumentAdapter.LayoutResultCallback() {
                @Override
                public void onLayoutFinished(PrintDocumentInfo info, boolean changed) {
                    adapter.onWrite(
                        new PageRange[] {PageRange.ALL_PAGES},
                        descriptor,
                        new CancellationSignal(),
                        new PrintDocumentAdapter.WriteResultCallback() {
                            @Override
                            public void onWriteFinished(PageRange[] pages) {
                                close(descriptor);
                                callback.onDone(true);
                            }

                            @Override
                            public void onWriteFailed(CharSequence error) {
                                close(descriptor);
                                callback.onDone(false);
                            }

                            @Override
                            public void onWriteCancelled() {
                                close(descriptor);
                                callback.onDone(false);
                            }
                        }
                    );
                }

                @Override
                public void onLayoutFailed(CharSequence error) {
                    close(descriptor);
                    callback.onDone(false);
                }

                @Override
                public void onLayoutCancelled() {
                    close(descriptor);
                    callback.onDone(false);
                }
            },
            new Bundle()
        );
    }

    private static void close(ParcelFileDescriptor descriptor) {
        try {
            descriptor.close();
        } catch (IOException ignored) {
            /* ignore */
        }
    }
}
