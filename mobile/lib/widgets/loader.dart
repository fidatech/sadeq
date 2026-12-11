import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/sync.dart';

/// Loads data from the phone's database and loads it again when [deps] change or a sync brings
/// something new. The last data stays on screen while it reloads, so nothing flickers.
class Loader<T> extends StatefulWidget {
  const Loader({super.key, required this.load, required this.builder, this.deps = const []});

  final Future<T> Function() load;
  final Widget Function(BuildContext context, T data) builder;
  final List<Object?> deps;

  @override
  State<Loader<T>> createState() => _LoaderState<T>();
}

class _LoaderState<T> extends State<Loader<T>> {
  T? _data;
  int _rev = -1;
  List<Object?> _deps = const [];
  int _ticket = 0;

  Future<void> _reload() async {
    final ticket = ++_ticket;
    final data = await widget.load();
    if (mounted && ticket == _ticket) setState(() => _data = data);
  }

  static bool _same(List<Object?> a, List<Object?> b) {
    if (a.length != b.length) return false;
    for (var i = 0; i < a.length; i++) {
      if (a[i] != b[i]) return false;
    }
    return true;
  }

  @override
  Widget build(BuildContext context) {
    // only the revision is listened to, so other sync news does not rebuild every list
    final rev = context.select<SyncService, int>((s) => s.revision);
    if (rev != _rev || !_same(widget.deps, _deps)) {
      _rev = rev;
      _deps = List.of(widget.deps);
      Future.microtask(_reload);
    }
    final data = _data;
    if (data == null) return const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()));
    return widget.builder(context, data);
  }
}
