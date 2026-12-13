import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/sync.dart';
import '../data/updater.dart';
import '../l10n.dart';
import '../widgets/update_dialog.dart';
import 'accounts_screen.dart';
import 'dashboard_screen.dart';
import 'more_screen.dart';
import 'projects/projects_screen.dart';
import 'transactions_screen.dart';

/// The five tabs of the app.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  static void goTo(BuildContext context, int tab) => context.findAncestorStateOfType<_HomeShellState>()?._select(tab);

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> with WidgetsBindingObserver {
  int _tab = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    // a newer version on the website: offer it once per start
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      final rel = await context.read<Updater>().check();
      if (rel != null && mounted) await showUpdateDialog(context);
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  // back in the app: fetch what changed meanwhile
  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) context.read<SyncService>().refreshIfStale(const Duration(seconds: 5));
  }

  void _select(int i) {
    setState(() => _tab = i);
    context.read<SyncService>().refreshIfStale();
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: _tab == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _select(0);
      },
      child: Scaffold(
        body: IndexedStack(index: _tab, children: const [
          DashboardScreen(),
          ProjectsScreen(),
          AccountsScreen(),
          TransactionsScreen(),
          MoreScreen(),
        ]),
        bottomNavigationBar: NavigationBar(
          selectedIndex: _tab,
          onDestinationSelected: _select,
          destinations: [
            NavigationDestination(icon: const Icon(Icons.space_dashboard_outlined), selectedIcon: const Icon(Icons.space_dashboard), label: t(context, 'nav_home'), tooltip: t(context, 'dashboard')),
            NavigationDestination(icon: const Icon(Icons.apartment_outlined), selectedIcon: const Icon(Icons.apartment), label: t(context, 'projects')),
            NavigationDestination(icon: const Icon(Icons.people_alt_outlined), selectedIcon: const Icon(Icons.people_alt), label: t(context, 'accounts')),
            NavigationDestination(icon: const Icon(Icons.swap_horiz), selectedIcon: const Icon(Icons.swap_horiz), label: t(context, 'nav_txn'), tooltip: t(context, 'transactions')),
            NavigationDestination(icon: const Icon(Icons.menu), selectedIcon: const Icon(Icons.menu_open), label: t(context, 'more')),
          ],
        ),
      ),
    );
  }
}
