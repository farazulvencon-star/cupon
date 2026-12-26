package com.vencon.lucky;

import android.content.ActivityNotFoundException;
import android.content.ClipData;
import android.content.ClipboardManager;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.CancellationSignal;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.RenderProcessGoneDetail;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.TextView;
import androidx.activity.ComponentActivity;
import androidx.activity.EdgeToEdge;
import androidx.activity.OnBackPressedCallback;
import androidx.activity.SystemBarStyle;
import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.annotation.NonNull;
import androidx.core.content.ContextCompat;
import androidx.core.graphics.Insets;
import androidx.core.splashscreen.SplashScreen;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowCompat;
import androidx.core.view.WindowInsetsCompat;
import androidx.core.view.WindowInsetsControllerCompat;
import androidx.credentials.Credential;
import androidx.credentials.CredentialManager;
import androidx.credentials.CredentialManagerCallback;
import androidx.credentials.GetCredentialRequest;
import androidx.credentials.GetCredentialResponse;
import androidx.credentials.exceptions.GetCredentialCancellationException;
import androidx.credentials.exceptions.GetCredentialException;
import androidx.webkit.JavaScriptReplyProxy;
import androidx.webkit.WebViewCompat;
import androidx.webkit.WebViewFeature;
import com.google.android.libraries.identity.googleid.GetSignInWithGoogleOption;
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential;
import com.google.firebase.messaging.FirebaseMessaging;
import java.util.Collections;
import org.json.JSONException;
import org.json.JSONObject;

/** সাইটটাই অ্যাপ: তাই সাইট বা প্যানেলে যা বদলাবে, অ্যাপেও নিজে নিজে বদলাবে। এখানে শুধু ফোনের কাজগুলো আছে। */
public class MainActivity extends ComponentActivity {
    private static final Uri SITE = Uri.parse(BuildConfig.SITE);
    private FrameLayout root;
    private WebView web;
    private View offline, video;
    private WebChromeClient.CustomViewCallback videoDone;
    private boolean ready, failed, webReady;
    private String tapped = "";
    private final ActivityResultLauncher<String> ask = registerForActivityResult(new ActivityResultContracts.RequestPermission(), ok -> { });

    @Override
    protected void onCreate(Bundle state) {
        SplashScreen splash = SplashScreen.installSplashScreen(this);
        SystemBarStyle light = SystemBarStyle.light(Color.WHITE, Color.WHITE);
        EdgeToEdge.enable(this, light, light);
        super.onCreate(state);
        splash.setKeepOnScreenCondition(() -> !ready);

        root = new FrameLayout(this);
        root.setBackgroundColor(Color.WHITE);
        setContentView(root);
        ViewCompat.setOnApplyWindowInsetsListener(root, (v, in) -> { // স্ট্যাটাস বার, নিচের বার আর কিবোর্ডের জায়গা ছেড়ে দেয়
            Insets b = video != null ? Insets.NONE : in.getInsets(WindowInsetsCompat.Type.systemBars() | WindowInsetsCompat.Type.displayCutout() | WindowInsetsCompat.Type.ime());
            v.setPadding(b.left, b.top, b.right, b.bottom);
            return WindowInsetsCompat.CONSUMED;
        });
        root.postDelayed(() -> ready = true, 4000); // নেট খুব ধীর হলেও ফাঁকা পর্দায় আটকে থাকে না
        if (state == null) takeTap(getIntent());
        startWeb();

        getOnBackPressedDispatcher().addCallback(this, new OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                if (video != null) { hideVideo(); return; }
                if (web == null || offline != null) { finish(); return; }
                web.evaluateJavascript("window.appBack ? appBack() : false", r -> { if (!"true".equals(r)) finish(); });
            }
        });
    }

    @Override
    protected void onNewIntent(@NonNull Intent i) {
        super.onNewIntent(i);
        takeTap(i);
        if (webReady && !tapped.isEmpty()) {
            web.evaluateJavascript("window.appOpen && appOpen(" + JSONObject.quote(tapped) + ")", null);
            tapped = "";
        }
    }

    /** ফোনের নোটিফিকেশনে চেপে ঢুকলে কোন খবর, সেটা মনে রাখে; কোথায় যাবে সাইট ঠিক করে */
    private void takeTap(Intent i) {
        String nid = i == null ? null : i.getStringExtra("nid"), link = i == null ? null : i.getStringExtra("link");
        if (nid == null) return;
        try { tapped = new JSONObject().put("nid", nid).put("link", link == null ? "" : link).toString(); } catch (JSONException e) { throw new IllegalStateException(e); }
    }

    private void startWeb() {
        webReady = false;
        web = new WebView(this);
        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setAllowFileAccess(false);
        s.setAllowContentAccess(false);
        s.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        s.setMediaPlaybackRequiresUserGesture(false);
        CookieManager.getInstance().setAcceptThirdPartyCookies(web, false);
        web.setOverScrollMode(View.OVER_SCROLL_NEVER);
        web.setWebViewClient(new Client());
        web.setWebChromeClient(new Chrome());
        // শুধু নিজের সাইট এই সেতু পায়; ভেতরে বসানো ইউটিউব বা অন্য পাতা পায় না
        if (WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER))
            WebViewCompat.addWebMessageListener(web, "LuckyApp", Collections.singleton(SITE.getScheme() + "://" + SITE.getHost()),
                (v, msg, origin, mainFrame, reply) -> { if (mainFrame && msg.getData() != null) onMessage(msg.getData(), reply); });
        root.addView(web, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        web.loadUrl(BuildConfig.SITE);
    }

    /* ---- সাইট থেকে আসা অনুরোধ ---- */
    private void onMessage(String data, JavaScriptReplyProxy reply) {
        try {
            JSONObject m = new JSONObject(data);
            int id = m.getInt("id");
            switch (m.getString("t")) {
                case "open": open(Uri.parse(m.getString("url"))); answer(reply, id, "1", null); break;
                case "copy":
                    ((ClipboardManager) getSystemService(CLIPBOARD_SERVICE)).setPrimaryClip(ClipData.newPlainText("Lucky", m.getString("text")));
                    answer(reply, id, "1", null); break;
                case "share":
                    startActivity(Intent.createChooser(new Intent(Intent.ACTION_SEND).setType("text/plain").putExtra(Intent.EXTRA_TEXT, m.getString("text")), null));
                    answer(reply, id, "1", null); break;
                case "ready": webReady = true; answer(reply, id, tapped, null); tapped = ""; break;
                case "push": push(new JSONObject(m.getString("conf")), reply, id); break;
                case "google": google(m.getString("client"), m.getString("nonce"), reply, id); break;
                default: answer(reply, id, null, "অ্যাপটা আপডেট করুন।");
            }
        } catch (JSONException e) { /* নিজের সাইট ছাড়া কেউ পাঠাতে পারে না; ভুল হলে উপেক্ষা */ }
    }

    private void answer(JavaScriptReplyProxy reply, int id, String ok, String err) {
        try {
            JSONObject o = new JSONObject().put("id", id);
            if (err != null) o.put("err", err); else o.put("ok", ok == null ? "" : ok);
            reply.postMessage(o.toString());
        } catch (JSONException e) { throw new IllegalStateException(e); }
    }

    /** ফোনের নোটিফিকেশনের ঠিকানা (টোকেন) এনে সাইটকে দেয়, আর প্রথমবার অনুমতি চায় */
    private void push(JSONObject c, JavaScriptReplyProxy reply, int id) throws JSONException {
        JSONObject a = c.getJSONObject("apps").optJSONObject(getPackageName());
        if (a == null) { answer(reply, id, null, "এই অ্যাপটা Firebase-এ যোগ করা নেই।"); return; }
        App.prefs(this).edit().putString("app", a.getString("app")).putString("key", a.getString("key")).putString("project", c.getString("project")).putString("sender", c.getString("sender")).apply();
        try {
            if (!App.firebase(this)) { answer(reply, id, null, "নোটিফিকেশন চালু করা যায়নি।"); return; }
            FirebaseMessaging f = FirebaseMessaging.getInstance();
            f.getToken().addOnCompleteListener(this, t -> {
                if (!t.isSuccessful()) { android.util.Log.w("Lucky", "push token", t.getException()); answer(reply, id, null, "নোটিফিকেশন চালু করা যায়নি।"); return; }
                f.subscribeToTopic("all");
                answer(reply, id, t.getResult(), null);
            });
        } catch (RuntimeException e) { android.util.Log.w("Lucky", "push", e); answer(reply, id, null, "নোটিফিকেশন চালু করা যায়নি।"); return; }
        if (Build.VERSION.SDK_INT >= 33 && !App.prefs(this).getBoolean("asked", false) && checkSelfPermission(android.Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) {
            App.prefs(this).edit().putBoolean("asked", true).apply();
            ask.launch(android.Manifest.permission.POST_NOTIFICATIONS);
        }
    }

    private void google(String client, String nonce, JavaScriptReplyProxy reply, int id) {
        GetCredentialRequest q = new GetCredentialRequest.Builder().addCredentialOption(new GetSignInWithGoogleOption.Builder(client).setNonce(nonce).build()).build();
        CredentialManager.create(this).getCredentialAsync(this, q, new CancellationSignal(), ContextCompat.getMainExecutor(this),
            new CredentialManagerCallback<GetCredentialResponse, GetCredentialException>() {
                @Override
                public void onResult(GetCredentialResponse r) {
                    try {
                        Credential c = r.getCredential();
                        answer(reply, id, GoogleIdTokenCredential.createFrom(c.getData()).getIdToken(), null);
                    } catch (RuntimeException e) { answer(reply, id, null, "গুগল দিয়ে ঢোকা যায়নি। আবার চেষ্টা করুন।"); }
                }

                @Override
                public void onError(@NonNull GetCredentialException e) {
                    // গুগলের কনসোলে এই অ্যাপের প্যাকেজ নাম আর SHA-1 যোগ করা না থাকলেও গুগল "বাতিল" বলে, সঙ্গে [16] বা [28444] নম্বর দেয়। তাই নম্বরটা দেখে আলাদা করা হয়
                    String why = String.valueOf(e.getMessage());
                    if (why.contains("[16]") || why.contains("[28444]") || why.contains("[10]")) { android.util.Log.w("Lucky", "google setup", e); answer(reply, id, null, "এই অ্যাপে গুগল লগইনের সেটআপ এখনো বাকি আছে। মোবাইল নম্বর দিয়ে ঢুকুন।"); }
                    else if (e instanceof GetCredentialCancellationException) answer(reply, id, "", null); // নিজে বন্ধ করেছে
                    else { android.util.Log.w("Lucky", "google sign-in", e); answer(reply, id, null, "এই ফোনে গুগল দিয়ে ঢোকা যাচ্ছে না। মোবাইল নম্বর দিয়ে চেষ্টা করুন।"); }
                }
            });
    }

    /** ফোন, হোয়াটসঅ্যাপ, ফেসবুক আর অন্য সাইট ফোনের নিজের অ্যাপে খোলে */
    private void open(Uri u) {
        String s = u.getScheme();
        if (s == null || !(s.equals("https") || s.equals("http") || s.equals("tel") || s.equals("mailto"))) return;
        try { startActivity(new Intent(s.equals("tel") ? Intent.ACTION_DIAL : Intent.ACTION_VIEW, u)); } catch (ActivityNotFoundException e) { /* খোলার মতো অ্যাপ নেই */ }
    }

    private static boolean ours(Uri u) {
        String p = u.getPath();
        return SITE.getScheme().equals(u.getScheme()) && SITE.getHost().equals(u.getHost()) && u.getPort() == -1 && (p == null || p.isEmpty() || p.equals("/") || p.equals("/index.html"));
    }

    private class Client extends WebViewClient {
        @Override
        public boolean shouldOverrideUrlLoading(WebView v, WebResourceRequest r) {
            if (!r.isForMainFrame() || ours(r.getUrl())) return false;
            open(r.getUrl());
            return true;
        }

        @Override
        public void onPageStarted(WebView v, String url, Bitmap icon) { failed = false; webReady = false; }

        @Override
        public void onPageCommitVisible(WebView v, String url) { ready = true; if (!failed) hideOffline(); }

        @Override
        public void onReceivedError(WebView v, WebResourceRequest r, WebResourceError e) {
            if (r.isForMainFrame()) { failed = true; ready = true; showOffline(); }
        }

        @Override
        public boolean onRenderProcessGone(WebView v, RenderProcessGoneDetail d) { // ফোনের মেমোরি কমে গেলে বন্ধ না হয়ে আবার খোলে
            root.removeView(web);
            web.destroy();
            startWeb();
            return true;
        }
    }

    /* ---- ইউটিউব ভিডিও বড় করে দেখা ---- */
    private class Chrome extends WebChromeClient {
        @Override
        public void onShowCustomView(View v, CustomViewCallback done) {
            if (video != null) { done.onCustomViewHidden(); return; }
            video = v; videoDone = done;
            v.setBackgroundColor(Color.BLACK);
            root.addView(v, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
            WindowInsetsControllerCompat c = WindowCompat.getInsetsController(getWindow(), root);
            c.setSystemBarsBehavior(WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
            c.hide(WindowInsetsCompat.Type.systemBars());
            ViewCompat.requestApplyInsets(root);
        }

        @Override
        public void onHideCustomView() { hideVideo(); }
    }

    private void hideVideo() {
        if (video == null) return;
        root.removeView(video);
        video = null;
        videoDone.onCustomViewHidden();
        WindowCompat.getInsetsController(getWindow(), root).show(WindowInsetsCompat.Type.systemBars());
        ViewCompat.requestApplyInsets(root);
    }

    /* ---- ইন্টারনেট না থাকলে ---- */
    private void showOffline() {
        web.setVisibility(View.INVISIBLE);
        if (offline != null) return;
        int p = Math.round(24 * getResources().getDisplayMetrics().density);
        LinearLayout l = new LinearLayout(this);
        l.setOrientation(LinearLayout.VERTICAL);
        l.setGravity(Gravity.CENTER);
        l.setPadding(p, p, p, p);
        l.setBackgroundColor(Color.WHITE);
        TextView t = new TextView(this);
        t.setText("ইন্টারনেট সংযোগ নেই।\nসংযোগ দেখে আবার চেষ্টা করুন।");
        t.setTextSize(18);
        t.setTextColor(0xFF151313);
        t.setGravity(Gravity.CENTER);
        l.addView(t);
        Button b = new Button(this);
        b.setText("আবার চেষ্টা করুন");
        b.setTextColor(Color.WHITE);
        b.setTextSize(17);
        b.setBackgroundTintList(ContextCompat.getColorStateList(this, R.color.brand));
        b.setOnClickListener(v -> web.loadUrl(BuildConfig.SITE));
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.topMargin = p;
        l.addView(b, lp);
        offline = l;
        root.addView(l, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
    }

    private void hideOffline() {
        web.setVisibility(View.VISIBLE);
        if (offline != null) { root.removeView(offline); offline = null; }
    }

    @Override
    protected void onDestroy() {
        if (web != null) { root.removeView(web); web.destroy(); web = null; }
        super.onDestroy();
    }
}
