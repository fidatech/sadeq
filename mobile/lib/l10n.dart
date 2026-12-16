import 'package:flutter/widgets.dart';
import 'package:provider/provider.dart';

import 'data/settings.dart';
import 'l10n_panel.dart';

/// The words of the app in Pashto, Dari and English (the website's own words where it has them).
const Map<String, Map<String, String>> _words = {
  'nav_home': {'en': 'Home', 'fa': 'خانه', 'ps': 'کور'},
  'nav_txn': {'en': 'Ledger', 'fa': 'دفتر', 'ps': 'دفتر'},
  'clear': {'en': 'Clear', 'fa': 'پاک کردن', 'ps': 'پاکول'},
  'previous_day': {'en': 'Previous day', 'fa': 'روز قبل', 'ps': 'تېره ورځ'},
  'next_day': {'en': 'Next day', 'fa': 'روز بعد', 'ps': 'بله ورځ'},
  'show_password': {'en': 'Show or hide password', 'fa': 'نمایش یا پنهان کردن رمز', 'ps': 'پټنوم ښکاره یا پټ کړئ'},
  'retry_all': {'en': 'Retry all refused changes', 'fa': 'ارسال دوبارهٔ همه تغییرات ردشده', 'ps': 'ټول رد شوي بدلونونه بیا ولېږئ'},
  'actions': {'en': 'Actions', 'fa': 'عملیات', 'ps': 'کړنې'},
  'delete_account_confirm': {'en': 'Delete this account? Its transactions are deleted with it.', 'fa': 'این حساب حذف شود؟ تراکنش‌های آن هم حذف می‌شوند.', 'ps': 'دا حساب ړنګ شي؟ د هغه راکړې ورکړې هم ورسره ړنګېږي.'},
  'ok': {'en': 'OK', 'fa': 'تأیید', 'ps': 'سمه ده'},
  'previous_month': {'en': 'Previous month', 'fa': 'ماه قبل', 'ps': 'تېره میاشت'},
  'next_month': {'en': 'Next month', 'fa': 'ماه بعد', 'ps': 'بله میاشت'},
  'location': {'en': 'Location', 'fa': 'موقعیت', 'ps': 'ځای'},
  'update_available': {'en': 'New version', 'fa': 'نسخهٔ جدید', 'ps': 'نوې نسخه'},
  'update_text': {'en': 'A new version of the app is ready. Your data stays on the phone.', 'fa': 'نسخهٔ جدید اپ آماده است. معلومات شما در گوشی می‌ماند.', 'ps': 'د اپ نوې نسخه چمتو ده. ستاسو معلومات په موبایل کې پاتې کېږي.'},
  'update_now': {'en': 'Update', 'fa': 'به‌روزرسانی', 'ps': 'تازه کول'},
  'update_failed': {'en': 'The download did not finish. Check the internet and try again.', 'fa': 'دانلود تمام نشد. انترنت را ببینید و دوباره کوشش کنید.', 'ps': 'ډاونلوډ بشپړ نه شو. انټرنېټ وګورئ او بیا هڅه وکړئ.'},
  'later': {'en': 'Later', 'fa': 'بعداً', 'ps': 'وروسته'},
  'check_updates': {'en': 'Check for updates', 'fa': 'بررسی به‌روزرسانی', 'ps': 'نوې نسخه وګورئ'},
  'up_to_date': {'en': 'You have the latest version', 'fa': 'آخرین نسخه را دارید', 'ps': 'وروستۍ نسخه لرئ'},
  'fin_contract_hint': {'en': 'agreed amount', 'fa': 'مبلغ قرارداد', 'ps': 'د تړون اندازه'},
  'fin_received_hint': {'en': 'paid by the client', 'fa': 'پرداخت مشتری', 'ps': 'مشتري ورکړې'},
  'fin_remaining_hint': {'en': 'still to receive', 'fa': 'هنوز دریافت نشده', 'ps': 'لا نه دي ترلاسه شوي'},
  'fin_profit_hint': {'en': 'contract − expenses', 'fa': 'قرارداد − مصارف', 'ps': 'تړون − لګښتونه'},
  'fin_cash_hint': {'en': 'received − expenses', 'fa': 'دریافتی − مصارف', 'ps': 'وصولي − لګښتونه'},
  'cash_in_hand': {'en': 'Cash in hand', 'fa': 'نقد در دست', 'ps': 'په لاس کې نغدې'},
  'other_expenses': {'en': 'Other expenses', 'fa': 'مصارف دیگر', 'ps': 'نور لګښتونه'},
  'received_in': {'en': 'Received in', 'fa': 'دریافت در', 'ps': 'ترلاسه په'},
  'website_error': {'en': 'The website could not save this. Tap Retry; if it happens again, tell the administrator.', 'fa': 'ویب‌سایت این را ذخیره نتوانست. «دوباره» را بزنید؛ اگر باز هم شد، به مدیر خبر دهید.', 'ps': 'ویب پاڼې دا خوندي نه کړای شو. «بیا هڅه» ووهئ؛ که بیا هم داسې شو، مدیر ته ووایاست.'},
  'app_name': {'en': 'Sadeq', 'fa': 'صادق', 'ps': 'صادق'},
  'dashboard': {'en': 'Dashboard', 'fa': 'داشبورد', 'ps': 'ډشبورډ'},
  'accounts': {'en': 'Accounts', 'fa': 'حساب‌ها', 'ps': 'حسابونه'},
  'transactions': {'en': 'Transactions', 'fa': 'تراکنش‌ها', 'ps': 'راکړې ورکړې'},
  'expenses': {'en': 'Expenses', 'fa': 'مصارف', 'ps': 'لګښتونه'},
  'more': {'en': 'More', 'fa': 'بیشتر', 'ps': 'نور'},
  'credit': {'en': 'Credit', 'fa': 'بستانکار', 'ps': 'کریډیټ'},
  'debit': {'en': 'Debit', 'fa': 'بدهکار', 'ps': 'ډیبیټ'},
  'balance': {'en': 'Balance', 'fa': 'بیلانس', 'ps': 'بیلانس'},
  'amount': {'en': 'Amount', 'fa': 'مبلغ', 'ps': 'اندازه'},
  'currency': {'en': 'Currency', 'fa': 'ارز', 'ps': 'اسعار'},
  'note': {'en': 'Note', 'fa': 'یادداشت', 'ps': 'یادښت'},
  'save': {'en': 'Save', 'fa': 'ذخیره', 'ps': 'ثبت'},
  'cancel': {'en': 'Cancel', 'fa': 'لغو', 'ps': 'لغوه'},
  'delete': {'en': 'Delete', 'fa': 'حذف', 'ps': 'ړنګول'},
  'edit': {'en': 'Edit', 'fa': 'ویرایش', 'ps': 'سمول'},
  'search': {'en': 'Search', 'fa': 'جستجو', 'ps': 'لټون'},
  'account': {'en': 'Account', 'fa': 'حساب', 'ps': 'حساب'},
  'account_name': {'en': 'Account Name', 'fa': 'نام حساب', 'ps': 'د حساب نوم'},
  'account_type': {'en': 'Account Type', 'fa': 'نوع حساب', 'ps': 'د حساب ډول'},
  'contact': {'en': 'Contact', 'fa': 'تماس', 'ps': 'اړیکه'},
  'address': {'en': 'Address', 'fa': 'آدرس', 'ps': 'پته'},
  'company': {'en': 'Company', 'fa': 'شرکت', 'ps': 'شرکت'},
  'date': {'en': 'Date', 'fa': 'تاریخ', 'ps': 'نېټه'},
  'type': {'en': 'Type', 'fa': 'نوع', 'ps': 'ډول'},
  'category': {'en': 'Category', 'fa': 'کتگوری', 'ps': 'کټګوري'},
  'description': {'en': 'Description', 'fa': 'تشریح', 'ps': 'تشریح'},
  'total': {'en': 'Total', 'fa': 'مجموع', 'ps': 'ټول'},
  'all': {'en': 'All', 'fa': 'همه', 'ps': 'ټول'},
  'today': {'en': 'Today', 'fa': 'امروز', 'ps': 'نن'},
  'last_7_days': {'en': '7 days', 'fa': '۷ روز', 'ps': '۷ ورځې'},
  'last_30_days': {'en': '30 days', 'fa': '۳۰ روز', 'ps': '۳۰ ورځې'},
  'this_month': {'en': 'This month', 'fa': 'این ماه', 'ps': 'دا میاشت'},
  'username': {'en': 'Username', 'fa': 'نام کاربری', 'ps': 'یوزرنیم'},
  'password': {'en': 'Password', 'fa': 'رمز عبور', 'ps': 'پاسورډ'},
  'sign_in': {'en': 'Sign in', 'fa': 'ورود', 'ps': 'ننوتل'},
  'sign_out': {'en': 'Sign out', 'fa': 'خروج', 'ps': 'وتل'},
  'welcome_back': {'en': 'Welcome back', 'fa': 'خوش آمدید', 'ps': 'ښه راغلاست'},
  'sign_in_text': {'en': 'Sign in to continue to your account', 'fa': 'برای ادامه وارد حساب خود شوید', 'ps': 'د دوام لپاره خپل حساب ته ننوځئ'},
  'sign_in_needs_internet': {'en': 'The first sign-in needs internet.', 'fa': 'اولین ورود به انترنت نیاز دارد.', 'ps': 'لومړی ننوتل انټرنېټ ته اړتیا لري.'},
  'language': {'en': 'Language', 'fa': 'زبان', 'ps': 'ژبه'},
  'customer': {'en': 'Customer', 'fa': 'مشتری', 'ps': 'پیرودونکی'},
  'total_credit': {'en': 'Total Credit', 'fa': 'مجموع بستانکاری', 'ps': 'ټول کریډیټ'},
  'total_debit': {'en': 'Total Debit', 'fa': 'مجموع بدهکاری', 'ps': 'ټول ډیبیټ'},
  'total_accounts': {'en': 'Total Accounts', 'fa': 'مجموع حساب‌ها', 'ps': 'ټول حسابونه'},
  'create_account': {'en': 'Create Account', 'fa': 'ایجاد حساب', 'ps': 'حساب جوړ کړئ'},
  'new_transaction': {'en': 'New transaction', 'fa': 'تراکنش جدید', 'ps': 'نوې راکړه ورکړه'},
  'edit_transaction': {'en': 'Edit transaction', 'fa': 'ویرایش تراکنش', 'ps': 'راکړه ورکړه سمول'},
  'add_expense': {'en': 'Add Expense', 'fa': 'افزودن مصرف', 'ps': 'لګښت اضافه کړئ'},
  'expense_type': {'en': 'Expense Type', 'fa': 'نوع مصرف', 'ps': 'د لګښت ډول'},
  'expense_category': {'en': 'Expense Category', 'fa': 'کتگوری مصرف', 'ps': 'د لګښت کټګوري'},
  'company_expense': {'en': 'Company', 'fa': 'شرکت', 'ps': 'شرکت'},
  'personal_expense': {'en': 'Personal', 'fa': 'شخصی', 'ps': 'شخصي'},
  'project_expense': {'en': 'Project', 'fa': 'پروژه', 'ps': 'پروژه'},
  'select_account': {'en': 'Select Account', 'fa': 'حساب را انتخاب کنید', 'ps': 'حساب وټاکئ'},
  'select_currency': {'en': 'Select Currency', 'fa': 'ارز را انتخاب کنید', 'ps': 'اسعار وټاکئ'},
  'cash': {'en': 'Cash', 'fa': 'نقد', 'ps': 'نغدي'},
  'is_cash': {'en': 'Paid in cash', 'fa': 'پرداخت نقدی', 'ps': 'نغدي ورکړه'},
  'safes': {'en': 'Safes', 'fa': 'صندوق‌ها', 'ps': 'صندوقونه'},
  'recent_transactions': {'en': 'Recent transactions', 'fa': 'تراکنش‌های اخیر', 'ps': 'وروستۍ راکړې ورکړې'},
  'see_all': {'en': 'See all', 'fa': 'دیدن همه', 'ps': 'ټول وګورئ'},
  'statement': {'en': 'Statement', 'fa': 'صورت حساب', 'ps': 'د حساب صورت'},
  'no_data': {'en': 'Nothing here yet', 'fa': 'هنوز چیزی نیست', 'ps': 'تر اوسه هېڅ نشته'},
  'no_results': {'en': 'No results', 'fa': 'نتیجه‌ای پیدا نشد', 'ps': 'هېڅ ونه موندل شو'},
  'required': {'en': 'Required', 'fa': 'ضروری است', 'ps': 'اړین دی'},
  'invalid_amount': {'en': 'Enter an amount above zero', 'fa': 'مبلغ بیشتر از صفر وارد کنید', 'ps': 'له صفر پورته اندازه ولیکئ'},
  'online': {'en': 'Online', 'fa': 'آنلاین', 'ps': 'آنلاین'},
  'offline': {'en': 'Offline', 'fa': 'آفلاین', 'ps': 'آفلاین'},
  'syncing': {'en': 'Syncing…', 'fa': 'همگام‌سازی…', 'ps': 'همغږي کېږي…'},
  'synced': {'en': 'Up to date', 'fa': 'به‌روز است', 'ps': 'تازه دی'},
  'sync': {'en': 'Sync', 'fa': 'همگام‌سازی', 'ps': 'همغږي'},
  'sync_now': {'en': 'Sync now', 'fa': 'اکنون همگام کن', 'ps': 'اوس همغږي کړئ'},
  'last_sync': {'en': 'Last sync', 'fa': 'آخرین همگام‌سازی', 'ps': 'وروستۍ همغږي'},
  'never': {'en': 'Never', 'fa': 'هرگز', 'ps': 'هېڅکله'},
  'pending_changes': {'en': 'Waiting to send', 'fa': 'در انتظار ارسال', 'ps': 'د لېږلو په تمه'},
  'pending_count': {'en': '{n} change(s) waiting for internet', 'fa': '{n} تغییر در انتظار انترنت', 'ps': '{n} بدلونونه د انټرنېټ په تمه'},
  'failed_changes': {'en': 'Not accepted by the server', 'fa': 'توسط سرور پذیرفته نشد', 'ps': 'سرور ونه منل'},
  'discard': {'en': 'Discard', 'fa': 'دور انداختن', 'ps': 'لرې کول'},
  'retry': {'en': 'Retry', 'fa': 'دوباره', 'ps': 'بیا هڅه'},
  'saved_online': {'en': 'Saved', 'fa': 'ذخیره شد', 'ps': 'ثبت شو'},
  'saved_offline': {'en': 'Saved on this phone; it will be sent when internet is back', 'fa': 'روی این موبایل ذخیره شد؛ با وصل شدن انترنت ارسال می‌شود', 'ps': 'په دې موبایل کې ثبت شو؛ د انټرنېټ په راتګ به ولېږل شي'},
  'not_sent': {'en': 'Not sent yet', 'fa': 'هنوز ارسال نشده', 'ps': 'تر اوسه نه دی لېږل شوی'},
  'rejected': {'en': 'Rejected', 'fa': 'رد شد', 'ps': 'رد شو'},
  'sign_out_pending': {'en': 'Some changes are not sent yet. Signing out deletes them from this phone. Sign out anyway?', 'fa': 'بعضی تغییرات هنوز ارسال نشده‌اند. با خروج از این موبایل حذف می‌شوند. باز هم خارج می‌شوید؟', 'ps': 'ځینې بدلونونه لا نه دي لېږل شوي. په وتلو سره له دې موبایل څخه ړنګېږي. بیا هم وځئ؟'},
  'sign_out_confirm': {'en': 'Sign out of this phone?', 'fa': 'از این موبایل خارج می‌شوید؟', 'ps': 'له دې موبایل څخه وځئ؟'},
  'delete_confirm': {'en': 'Delete this transaction?', 'fa': 'این تراکنش حذف شود؟', 'ps': 'دا راکړه ورکړه ړنګه شي؟'},
  'linked_transaction': {'en': 'This transaction belongs to another record; change it on the website.', 'fa': 'این تراکنش به ریکارد دیگری تعلق دارد؛ آن را در وبسایت تغییر دهید.', 'ps': 'دا راکړه ورکړه په بل ریکارډ پورې تړلې ده؛ په وېبسایټ کې یې بدله کړئ.'},
  'no_permission': {'en': 'You do not have permission for this.', 'fa': 'شما اجازه این کار را ندارید.', 'ps': 'تاسو د دې کار اجازه نه لرئ.'},
  'network_error': {'en': 'No connection to the server', 'fa': 'اتصال به سرور برقرار نشد', 'ps': 'له سرور سره اړیکه ونه شوه'},
  'session_expired': {'en': 'Please sign in again', 'fa': 'لطفاً دوباره وارد شوید', 'ps': 'مهرباني وکړئ بیا ننوځئ'},
  'first_sync': {'en': 'Getting your data…', 'fa': 'در حال دریافت معلومات…', 'ps': 'ستاسو معلومات راوړل کېږي…'},
  'pending_account': {'en': 'New, not sent yet', 'fa': 'جدید، هنوز ارسال نشده', 'ps': 'نوی، لا نه دی لېږل شوی'},
  'by_currency': {'en': 'By currency', 'fa': 'به تفکیک ارز', 'ps': 'د اسعارو له مخې'},
  'call': {'en': 'Call', 'fa': 'تماس', 'ps': 'زنګ'},
  'version': {'en': 'Version', 'fa': 'نسخه', 'ps': 'نسخه'},
  'signed_in_as': {'en': 'Signed in as', 'fa': 'وارد شده به عنوان', 'ps': 'ننوتلی د'},
  'quick_actions': {'en': 'Quick actions', 'fa': 'کارهای سریع', 'ps': 'چټک کارونه'},
  'money_in': {'en': 'Money in', 'fa': 'دریافت', 'ps': 'راتلونکې پیسې'},
  'money_out': {'en': 'Money out', 'fa': 'پرداخت', 'ps': 'وتلې پیسې'},
  'filters': {'en': 'Filters', 'fa': 'فلترها', 'ps': 'فلټرونه'},
  'made_offline_note': {'en': 'Works without internet: changes are kept on the phone and sent when it is back. With internet, everything is read from and saved to the server first.', 'fa': 'بدون انترنت کار می‌کند: تغییرات روی موبایل نگهداری و با وصل شدن انترنت ارسال می‌شوند. با انترنت، همه چیز اول از سرور خوانده و در آن ذخیره می‌شود.', 'ps': 'له انټرنېټ پرته کار کوي: بدلونونه په موبایل کې ساتل کېږي او د انټرنېټ په راتګ لېږل کېږي. له انټرنېټ سره، هر څه لومړی له سرور لوستل کېږي او هلته ثبتېږي.'},
};

/// The words in the language chosen in the app: `t(context, 'save')`.
/// Works in build methods (the page follows a change of language) and in button handlers.
String t(BuildContext context, String key, [Map<String, Object>? args]) {
  var listen = true;
  // outside a build (after a save, in a handler) watching is not allowed: just read
  assert(() {
    listen = context.owner?.debugBuilding ?? true;
    return true;
  }());
  final lang = Provider.of<AppSettings>(context, listen: listen).language;
  return tr(lang, key, args);
}

/// The same without watching (for code outside build methods).
String tr(String lang, String key, [Map<String, Object>? args]) {
  final w = _words[key] ?? panelWords[key];
  var text = w?[lang] ?? w?['en'] ?? key;
  args?.forEach((k, v) => text = text.replaceAll('{$k}', '$v'));
  return text;
}

const supportedLanguages = {'ps': 'پښتو', 'fa': 'دری', 'en': 'English'};
