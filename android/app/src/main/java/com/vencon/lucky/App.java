package com.vencon.lucky;

import android.app.Application;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.content.Context;
import android.content.SharedPreferences;
import android.os.Build;
import com.google.firebase.FirebaseApp;
import com.google.firebase.FirebaseOptions;

/** অ্যাপ বন্ধ থাকা অবস্থায় নোটিফিকেশন এলে ফোন আগে এটাই চালায়, তাই Firebase-এর ঠিকানা এখানেই তৈরি থাকে। */
public class App extends Application {
    @Override
    public void onCreate() {
        super.onCreate();
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O)
            getSystemService(NotificationManager.class).createNotificationChannel(new NotificationChannel("main", "অর্ডার, অফার ও লাকি ড্র", NotificationManager.IMPORTANCE_HIGH));
        firebase(this);
    }

    static SharedPreferences prefs(Context c) { return c.getSharedPreferences("push", MODE_PRIVATE); }

    /** সাইট থেকে পাওয়া তথ্য দিয়ে Firebase চালু করে; তথ্য না থাকলে false */
    static synchronized boolean firebase(Context c) {
        SharedPreferences p = prefs(c);
        String app = p.getString("app", ""), key = p.getString("key", ""), project = p.getString("project", ""), sender = p.getString("sender", "");
        if (app.isEmpty() || key.isEmpty() || project.isEmpty() || sender.isEmpty()) return false;
        for (FirebaseApp f : FirebaseApp.getApps(c)) if (f.getName().equals(FirebaseApp.DEFAULT_APP_NAME)) {
            if (app.equals(f.getOptions().getApplicationId()) && key.equals(f.getOptions().getApiKey())) return true;
            f.delete();
            break;
        }
        FirebaseApp.initializeApp(c, new FirebaseOptions.Builder().setApplicationId(app).setApiKey(key).setProjectId(project).setGcmSenderId(sender).build());
        return true;
    }
}
