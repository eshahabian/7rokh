package ir.rokh7.app;

import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.ClipData;
import android.content.ContentResolver;
import android.content.ContentValues;
import android.content.Intent;
import android.net.Uri;
import android.os.Build;
import android.os.Environment;
import android.provider.MediaStore;
import android.util.Base64;
import androidx.core.content.FileProvider;

import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.OutputStream;
import java.util.HashMap;
import java.util.Iterator;
import java.util.Locale;
import java.util.Map;

/**
 * رزومه داخل WebView با لینک blob دانلود نمی‌شود.
 * صفحهٔ رزومه PDF را تکه‌تکه می‌فرستد و اینجا در پوشهٔ دانلود ذخیره می‌شود.
 */
final class CastingPdfStore {
    private static final int MAX_CHUNKS = 80;
    private static final int MAX_CHUNK_CHARS = 200000;
    private static final int MAX_BYTES = 12 * 1024 * 1024;
    private static final long MAX_AGE_MS = 60000L;

    static final class SavedPdf {
        final byte[] bytes;
        final String filename;

        SavedPdf(byte[] bytes, String filename) {
            this.bytes = bytes;
            this.filename = filename;
        }
    }

    static final class Stored {
        final Uri uri;
        final boolean inDownloads;

        Stored(Uri uri, boolean inDownloads) {
            this.uri = uri;
            this.inDownloads = inDownloads;
        }
    }

    private static final class Session {
        final String filename;
        final String[] parts;
        int got;
        final long started = System.currentTimeMillis();

        Session(String filename, int total) {
            this.filename = filename;
            this.parts = new String[total];
        }
    }

    private final Map<String, Session> sessions = new HashMap<>();

    synchronized void begin(String id, String filename, String mime, int total) {
        prune();
        if (!validId(id) || total < 1 || total > MAX_CHUNKS) {
            return;
        }
        if (mime == null || !"application/pdf".equalsIgnoreCase(mime.trim())) {
            return;
        }
        sessions.put(id, new Session(safeName(filename), total));
    }

    synchronized void append(String id, int index, String chunk) {
        Session session = sessions.get(id);
        if (session == null || chunk == null) {
            return;
        }
        if (System.currentTimeMillis() - session.started > MAX_AGE_MS) {
            sessions.remove(id);
            return;
        }
        if (index < 0 || index >= session.parts.length || chunk.length() > MAX_CHUNK_CHARS) {
            return;
        }
        if (session.parts[index] == null) {
            session.got++;
        }
        session.parts[index] = chunk;
    }

    synchronized SavedPdf take(String id) {
        prune();
        Session session = sessions.remove(id);
        if (session == null || session.got != session.parts.length) {
            return null;
        }
        StringBuilder all = new StringBuilder();
        for (String part : session.parts) {
            if (part == null) {
                return null;
            }
            all.append(part);
        }
        byte[] bytes;
        try {
            bytes = Base64.decode(all.toString(), Base64.DEFAULT);
        } catch (IllegalArgumentException ex) {
            return null;
        }
        if (bytes.length < 5 || bytes.length > MAX_BYTES) {
            return null;
        }
        if (bytes[0] != '%' || bytes[1] != 'P' || bytes[2] != 'D' || bytes[3] != 'F') {
            return null;
        }
        return new SavedPdf(bytes, session.filename);
    }

    Stored store(Activity activity, byte[] pdf, String filename) {
        String name = safeName(filename);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            Uri uri = insertDownloads(activity, pdf, name);
            if (uri != null) {
                return new Stored(uri, true);
            }
        }
        Uri cached = writeCache(activity, pdf, name);
        if (cached == null) {
            return null;
        }
        return new Stored(cached, false);
    }

    void present(Activity activity, Uri uri) {
        if (uri == null) {
            return;
        }
        if (!openPdf(activity, uri)) {
            shareUri(activity, uri);
        }
    }

    private void prune() {
        long now = System.currentTimeMillis();
        Iterator<Map.Entry<String, Session>> it = sessions.entrySet().iterator();
        while (it.hasNext()) {
            if (now - it.next().getValue().started > MAX_AGE_MS) {
                it.remove();
            }
        }
    }

    private Uri insertDownloads(Activity activity, byte[] pdf, String name) {
        ContentResolver resolver = activity.getContentResolver();
        ContentValues values = new ContentValues();
        values.put(MediaStore.Downloads.DISPLAY_NAME, name);
        values.put(MediaStore.Downloads.MIME_TYPE, "application/pdf");
        values.put(MediaStore.Downloads.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS);
        values.put(MediaStore.Downloads.IS_PENDING, 1);
        Uri uri;
        try {
            uri = resolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values);
        } catch (Exception ex) {
            return null;
        }
        if (uri == null) {
            return null;
        }
        try (OutputStream out = resolver.openOutputStream(uri)) {
            if (out == null) {
                throw new IOException("no stream");
            }
            out.write(pdf);
        } catch (Exception ex) {
            try {
                resolver.delete(uri, null, null);
            } catch (Exception ignored) {
                /* ignore */
            }
            return null;
        }
        values.clear();
        values.put(MediaStore.Downloads.IS_PENDING, 0);
        try {
            resolver.update(uri, values, null, null);
        } catch (Exception ignored) {
            /* file is already written */
        }
        return uri;
    }

    private Uri writeCache(Activity activity, byte[] pdf, String name) {
        File dir = new File(activity.getCacheDir(), "resumes");
        if (!dir.exists() && !dir.mkdirs()) {
            return null;
        }
        File[] old = dir.listFiles();
        if (old != null) {
            long cutoff = System.currentTimeMillis() - 24L * 60L * 60L * 1000L;
            for (File file : old) {
                if (file.lastModified() < cutoff) {
                    file.delete();
                }
            }
        }
        File file = new File(dir, name);
        if (file.exists()) {
            int dot = name.lastIndexOf('.');
            String stamped = name.substring(0, dot) + "-" + System.currentTimeMillis() + name.substring(dot);
            file = new File(dir, stamped);
        }
        try (FileOutputStream out = new FileOutputStream(file)) {
            out.write(pdf);
        } catch (IOException ex) {
            return null;
        }
        try {
            return FileProvider.getUriForFile(activity, activity.getPackageName() + ".fileprovider", file);
        } catch (IllegalArgumentException ex) {
            return null;
        }
    }

    private boolean openPdf(Activity activity, Uri uri) {
        Intent view = new Intent(Intent.ACTION_VIEW);
        view.setDataAndType(uri, "application/pdf");
        view.addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION);
        view.setClipData(ClipData.newRawUri("resume", uri));
        try {
            activity.startActivity(view);
            return true;
        } catch (ActivityNotFoundException ex) {
            return false;
        } catch (Exception ex) {
            return false;
        }
    }

    private void shareUri(Activity activity, Uri uri) {
        Intent send = new Intent(Intent.ACTION_SEND);
        send.setType("application/pdf");
        send.putExtra(Intent.EXTRA_STREAM, uri);
        send.addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION);
        send.setClipData(ClipData.newRawUri("resume", uri));
        Intent chooser = Intent.createChooser(send, "\u0630\u062e\u06cc\u0631\u0647 \u0631\u0632\u0648\u0645\u0647");
        try {
            activity.startActivity(chooser);
        } catch (Exception ignored) {
            /* ignore */
        }
    }

    private static boolean validId(String id) {
        if (id == null || id.length() < 1 || id.length() > 40) {
            return false;
        }
        for (int i = 0; i < id.length(); i++) {
            char c = id.charAt(i);
            boolean digit = c >= '0' && c <= '9';
            boolean lower = c >= 'a' && c <= 'z';
            boolean upper = c >= 'A' && c <= 'Z';
            if (!digit && !lower && !upper) {
                return false;
            }
        }
        return true;
    }

    private static String safeName(String raw) {
        String name = raw == null ? "" : raw.trim().replaceAll("[\\\\/:*?\"<>|\\p{Cntrl}]", "");
        if (name.length() > 100) {
            name = name.substring(0, 100).trim();
        }
        if (!name.toLowerCase(Locale.US).endsWith(".pdf")) {
            name = (name.isEmpty() ? "resume" : name) + ".pdf";
        }
        if (".pdf".equals(name)) {
            name = "resume.pdf";
        }
        return name;
    }
}
