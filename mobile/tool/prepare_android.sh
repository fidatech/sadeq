#!/usr/bin/env bash
# Makes the android/ folder on the build machine (it is not kept in git) and sets what the app needs.
# Run from mobile/: bash tool/prepare_android.sh
set -Eeuo pipefail
flutter create --platforms=android --org af.fida --project-name sadeq --no-pub . >/dev/null
rm -f test/widget_test.dart
manifest=android/app/src/main/AndroidManifest.xml
# the release build needs to be allowed to use the internet
grep -q 'android.permission.INTERNET' "$manifest" || sed -i 's|<application|<uses-permission android:name="android.permission.INTERNET"/>\n    <uses-permission android:name="android.permission.ACCESS_NETWORK_STATE"/>\n    <application|' "$manifest"
sed -i 's|android:label="[^"]*"|android:label="Sadeq"|' "$manifest"
grep -c 'INTERNET' "$manifest"
# the in-app update opens the downloaded APK in Android's installer
grep -q 'REQUEST_INSTALL_PACKAGES' "$manifest" || sed -i 's|<application|<uses-permission android:name="android.permission.REQUEST_INSTALL_PACKAGES"/>\n    <application|' "$manifest"
grep -c 'REQUEST_INSTALL_PACKAGES' "$manifest"
# flutter_secure_storage uses Tink, whose compile-time annotations are not in the app: R8 may ignore them
cat > android/app/proguard-rules.pro <<'RULES'
-dontwarn com.google.errorprone.annotations.**
-dontwarn javax.annotation.**
-dontwarn com.google.crypto.tink.**
RULES
