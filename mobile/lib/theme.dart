import 'package:flutter/material.dart';

/// Colours of the fida-sarafi template (sadeq.fida.af), checked for contrast: text on white and on
/// the page background stays at 4.5:1 or more (WCAG AA), headings at 12:1.
class AppColors {
  static const primary = Color(0xFF2160D8);
  static const primaryDeep = Color(0xFF4F3BC9);
  static const primarySoft = Color(0xFFE9F0FD);
  static const background = Color(0xFFF5F7FB);
  static const card = Colors.white;
  static const border = Color(0xFFE3E7EE);
  static const heading = Color(0xFF111827);
  static const text = Color(0xFF2A3342);
  static const muted = Color(0xFF5B6577);
  static const credit = Color(0xFF15803D);
  static const creditSoft = Color(0xFFE8F6EE);
  static const debit = Color(0xFFC62828);
  static const debitSoft = Color(0xFFFDEDED);
  static const warning = Color(0xFFB45309);
  static const warningSoft = Color(0xFFFFF4E0);

  static const gradient = LinearGradient(
    colors: [primary, primaryDeep],
    begin: AlignmentDirectional.topStart,
    end: AlignmentDirectional.bottomEnd,
  );

  static const shadow = [BoxShadow(color: Color(0x0F101828), blurRadius: 12, offset: Offset(0, 3))];

  /// The avatar colours the website gives accounts (profile_bg).
  static Color fromHex(String? hex, {Color fallback = primary}) {
    if (hex == null || !hex.startsWith('#') || hex.length != 7) return fallback;
    return Color(int.parse('FF${hex.substring(1)}', radix: 16));
  }
}

const appFont = 'Vazirmatn';

ThemeData buildTheme() {
  final scheme = ColorScheme.fromSeed(
    seedColor: AppColors.primary,
    primary: AppColors.primary,
    surface: AppColors.card,
    onSurface: AppColors.text,
    error: AppColors.debit,
  );
  final base = ThemeData(useMaterial3: true, colorScheme: scheme, scaffoldBackgroundColor: AppColors.background, fontFamily: appFont);

  // one type scale for the whole app; Pashto and Dari letters need a little more line height
  TextStyle s(double size, FontWeight w, {Color color = AppColors.text, double height = 1.45}) =>
      TextStyle(fontFamily: appFont, fontSize: size, fontWeight: w, color: color, height: height);
  final text = TextTheme(
    headlineSmall: s(24, FontWeight.w700, color: AppColors.heading, height: 1.3),
    titleLarge: s(20, FontWeight.w700, color: AppColors.heading, height: 1.35),
    titleMedium: s(16, FontWeight.w600, color: AppColors.heading),
    titleSmall: s(14.5, FontWeight.w600, color: AppColors.heading),
    bodyLarge: s(16, FontWeight.w400),
    bodyMedium: s(14.5, FontWeight.w400),
    bodySmall: s(13, FontWeight.w400, color: AppColors.muted),
    labelLarge: s(15, FontWeight.w600),
    labelMedium: s(13, FontWeight.w500),
    labelSmall: s(12, FontWeight.w500, color: AppColors.muted),
  );
  const radius = BorderRadius.all(Radius.circular(14));
  OutlineInputBorder border(Color c, [double w = 1]) => OutlineInputBorder(borderRadius: radius, borderSide: BorderSide(color: c, width: w));

  return base.copyWith(
    textTheme: text,
    materialTapTargetSize: MaterialTapTargetSize.padded,
    appBarTheme: AppBarTheme(
      backgroundColor: AppColors.background,
      surfaceTintColor: Colors.transparent,
      foregroundColor: AppColors.heading,
      elevation: 0,
      scrolledUnderElevation: 0.6,
      centerTitle: false,
      titleSpacing: 16,
      titleTextStyle: s(20, FontWeight.w700, color: AppColors.heading, height: 1.3),
    ),
    cardTheme: const CardTheme(
      color: AppColors.card,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.all(Radius.circular(18)), side: BorderSide(color: AppColors.border)),
    ),
    listTileTheme: ListTileThemeData(
      minVerticalPadding: 10,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16),
      titleTextStyle: s(15, FontWeight.w600, color: AppColors.heading),
      subtitleTextStyle: s(13, FontWeight.w400, color: AppColors.muted),
      iconColor: AppColors.muted,
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      labelStyle: s(15, FontWeight.w400, color: AppColors.muted),
      floatingLabelStyle: s(14, FontWeight.w600, color: AppColors.primary),
      hintStyle: s(15, FontWeight.w400, color: AppColors.muted),
      errorStyle: s(13, FontWeight.w500, color: AppColors.debit),
      prefixIconColor: AppColors.muted,
      border: border(AppColors.border),
      enabledBorder: border(AppColors.border),
      focusedBorder: border(AppColors.primary, 1.8),
      errorBorder: border(AppColors.debit),
      focusedErrorBorder: border(AppColors.debit, 1.8),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size(64, 52),
        shape: const RoundedRectangleBorder(borderRadius: radius),
        textStyle: s(16, FontWeight.w700, height: 1.2),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(64, 48),
        shape: const RoundedRectangleBorder(borderRadius: radius),
        side: const BorderSide(color: AppColors.border),
        foregroundColor: AppColors.primary,
        textStyle: s(15, FontWeight.w600, height: 1.2),
      ),
    ),
    textButtonTheme: TextButtonThemeData(style: TextButton.styleFrom(minimumSize: const Size(48, 44), textStyle: s(14.5, FontWeight.w600, height: 1.2))),
    iconButtonTheme: IconButtonThemeData(style: IconButton.styleFrom(minimumSize: const Size(48, 48))),
    segmentedButtonTheme: SegmentedButtonThemeData(
      style: ButtonStyle(
        minimumSize: const WidgetStatePropertyAll(Size(48, 48)),
        textStyle: WidgetStatePropertyAll(s(14.5, FontWeight.w600, height: 1.2)),
      ),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
      indicatorColor: AppColors.primarySoft,
      elevation: 3,
      shadowColor: const Color(0x22000000),
      height: 72,
      labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
      iconTheme: WidgetStateProperty.resolveWith((st) => IconThemeData(color: st.contains(WidgetState.selected) ? AppColors.primary : AppColors.muted, size: 24)),
      // one weight for both states, so a long label never wraps when it is selected
      labelTextStyle: WidgetStateProperty.resolveWith((st) => s(12, FontWeight.w600, color: st.contains(WidgetState.selected) ? AppColors.primary : AppColors.muted, height: 1.2)),
    ),
    chipTheme: base.chipTheme.copyWith(
      side: const BorderSide(color: AppColors.border),
      shape: const StadiumBorder(),
      labelStyle: s(14, FontWeight.w500, color: AppColors.text, height: 1.2),
      secondaryLabelStyle: s(14, FontWeight.w600, color: AppColors.primary, height: 1.2),
      backgroundColor: Colors.white,
      selectedColor: AppColors.primarySoft,
      checkmarkColor: AppColors.primary,
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
    ),
    tabBarTheme: TabBarTheme(
      labelColor: AppColors.primary,
      unselectedLabelColor: AppColors.muted,
      indicatorColor: AppColors.primary,
      labelStyle: s(14.5, FontWeight.w700, height: 1.2),
      unselectedLabelStyle: s(14.5, FontWeight.w500, height: 1.2),
      dividerColor: AppColors.border,
    ),
    dividerTheme: const DividerThemeData(color: AppColors.border, space: 1, thickness: 1),
    floatingActionButtonTheme: FloatingActionButtonThemeData(
      backgroundColor: AppColors.primary,
      foregroundColor: Colors.white,
      elevation: 2,
      shape: const StadiumBorder(),
      extendedTextStyle: s(15, FontWeight.w700, height: 1.2),
    ),
    snackBarTheme: SnackBarThemeData(
      behavior: SnackBarBehavior.floating,
      contentTextStyle: s(14.5, FontWeight.w500, color: Colors.white),
      shape: const RoundedRectangleBorder(borderRadius: radius),
    ),
    bottomSheetTheme: const BottomSheetThemeData(backgroundColor: Colors.white, surfaceTintColor: Colors.transparent, showDragHandle: true),
    dialogTheme: DialogTheme(
      backgroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.all(Radius.circular(20))),
      contentTextStyle: s(15.5, FontWeight.w400),
    ),
    progressIndicatorTheme: const ProgressIndicatorThemeData(color: AppColors.primary),
  );
}
