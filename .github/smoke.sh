#!/bin/bash
# আসল (release) অ্যাপ নকল ফোনে খুলে ছবি তোলে; মাঝপথে কিছু না মিললেও বাকিটা চলে
A=com.vencon.lucky
adb install r.apk; adb logcat -c; adb shell am start -W -n $A/.MainActivity
sleep 45; adb exec-out screencap -p > out/1.png
adb shell pm grant $A android.permission.POST_NOTIFICATIONS; adb shell am force-stop $A; adb shell am start -W -n $A/.MainActivity; sleep 25; adb exec-out screencap -p > out/2.png
adb shell svc wifi disable; adb shell svc data disable; sleep 3; adb shell am force-stop $A; adb shell am start -W -n $A/.MainActivity; sleep 15; adb exec-out screencap -p > out/3.png
adb logcat -d > out/full.txt; grep -E "AndroidRuntime|FATAL|vencon|Lucky|chromium|Firebase" out/full.txt | tail -150 > out/log.txt; rm out/full.txt
exit 0
