import 'package:flutter/material.dart';

/// Colours and shapes of the fida-sarafi template, so the app looks like sadeq.fida.af.
class AppColors {
  static const primary = Color(0xFF2160D8);
  static const primaryDeep = Color(0xFF5B3FD6);
  static const primarySoft = Color(0xFFE8EFFC);
  static const background = Color(0xFFF4F6FA);
  static const card = Colors.white;
  static const border = Color(0xFFE6E9F0);
  static const heading = Color(0xFF1B2332);
  static const text = Color(0xFF3D4656);
  static const muted = Color(0xFF7A8496);
  static const credit = Color(0xFF16A34A);
  static const creditSoft = Color(0xFFE7F6EC);
  static const debit = Color(0xFFDC2626);
  static const debitSoft = Color(0xFFFDECEC);
  static const warning = Color(0xFFD97706);
  static const warningSoft = Color(0xFFFFF4E0);

  static const gradient = LinearGradient(
    colors: [primary, primaryDeep],
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
  );

  /// The avatar colours the website gives accounts (profile_bg).
  static Color fromHex(String? hex, {Color fallback = primary}) {
    if (hex == null || !hex.startsWith('#') || hex.length != 7) return fallback;
    return Color(int.parse('FF${hex.substring(1)}', radix: 16));
  }
}

ThemeData buildTheme() {
  final base = ThemeData(
    useMaterial3: true,
    colorScheme: ColorScheme.fromSeed(seedColor: AppColors.primary, primary: AppColors.primary, surface: AppColors.card),
    scaffoldBackgroundColor: AppColors.background,
    fontFamily: 'NotoKufi',
    // Latin letters and digits come from the system font
    fontFamilyFallback: const ['Roboto'],
  );
  const radius = BorderRadius.all(Radius.circular(12));
  return base.copyWith(
    textTheme: base.textTheme.apply(bodyColor: AppColors.text, displayColor: AppColors.heading),
    appBarTheme: const AppBarTheme(
      backgroundColor: AppColors.background,
      foregroundColor: AppColors.heading,
      elevation: 0,
      scrolledUnderElevation: 0.5,
      centerTitle: false,
      titleTextStyle: TextStyle(fontFamily: 'NotoKufi', fontSize: 18, fontWeight: FontWeight.w700, color: AppColors.heading),
    ),
    cardTheme: const CardTheme(
      color: AppColors.card,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.all(Radius.circular(16)), side: BorderSide(color: AppColors.border)),
    ),
    inputDecorationTheme: const InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      contentPadding: EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(borderRadius: radius, borderSide: BorderSide(color: AppColors.border)),
      enabledBorder: OutlineInputBorder(borderRadius: radius, borderSide: BorderSide(color: AppColors.border)),
      focusedBorder: OutlineInputBorder(borderRadius: radius, borderSide: BorderSide(color: AppColors.primary, width: 1.6)),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size.fromHeight(50),
        shape: const RoundedRectangleBorder(borderRadius: radius),
        textStyle: const TextStyle(fontFamily: 'NotoKufi', fontSize: 15, fontWeight: FontWeight.w700),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size.fromHeight(46),
        shape: const RoundedRectangleBorder(borderRadius: radius),
        side: const BorderSide(color: AppColors.border),
      ),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: Colors.white,
      indicatorColor: AppColors.primarySoft,
      elevation: 0,
      height: 68,
      labelTextStyle: WidgetStateProperty.resolveWith((s) => TextStyle(
            fontFamily: 'NotoKufi',
            // one weight for both states, so a long label never wraps when it is selected
            fontSize: 11,
            fontWeight: FontWeight.w600,
            color: s.contains(WidgetState.selected) ? AppColors.primary : AppColors.muted,
          )),
    ),
    chipTheme: base.chipTheme.copyWith(
      side: const BorderSide(color: AppColors.border),
      shape: const StadiumBorder(),
      labelStyle: const TextStyle(fontFamily: 'NotoKufi', fontSize: 13, color: AppColors.text),
      backgroundColor: Colors.white,
      selectedColor: AppColors.primarySoft,
      checkmarkColor: AppColors.primary,
    ),
    dividerTheme: const DividerThemeData(color: AppColors.border, space: 1),
    floatingActionButtonTheme: const FloatingActionButtonThemeData(backgroundColor: AppColors.primary, foregroundColor: Colors.white),
    snackBarTheme: const SnackBarThemeData(behavior: SnackBarBehavior.floating),
  );
}
