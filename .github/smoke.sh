#!/bin/bash
# আসল (release) অ্যাপ নকল ফোনে কয়েকবার খুলে দেখে: আটকে যায় কি না, ক্র্যাশ করে কি না। মাঝপথে কিছু না মিললেও বাকিটা চলে
A=com.vencon.lucky
adb root; sleep 5; adb wait-for-device; adb install r.apk
sleep 150; adb logcat -c; adb shell rm -f '/data/anr/*'; adb shell uptime > out/load.txt # ফোন চালু হওয়ার পরের ব্যস্ততা কাটুক
adb shell pm grant $A android.permission.POST_NOTIFICATIONS
for i in 1 2 3 4 5; do
  adb shell am force-stop $A; [ $i = 3 ] && adb shell pm clear $A && adb shell pm grant $A android.permission.POST_NOTIFICATIONS
  sleep 3; adb shell am start -W -n $A/.MainActivity | grep -E "TotalTime|Status" >> out/load.txt; sleep 18
  adb shell input swipe 500 1700 500 700 300; sleep 2; adb shell input swipe 500 700 500 1700 300; sleep 2
  echo "run $i pid=$(adb shell pidof $A) top=$(adb shell dumpsys activity activities | grep -m1 topResumedActivity)" >> out/load.txt; adb exec-out screencap -p > out/$i.png
done
adb logcat -d > out/full.txt; grep -cE "ANR in $A" out/full.txt | sed 's/^/anr /' >> out/load.txt; grep -cE "FATAL EXCEPTION" out/full.txt | sed 's/^/fatal /' >> out/load.txt
grep -E "ANR in|FATAL|Killing.*vencon|am_kill|Process.*vencon.*died| E AndroidRuntime| W Lucky" out/full.txt | tail -60 > out/log.txt; rm out/full.txt
adb shell 'for f in $(ls /data/anr 2>/dev/null); do grep -A45 "\"main\"" /data/anr/$f | head -50; done' > out/anr.txt
exit 0
