import 'package:flutter/material.dart';

import '../constants.dart';
import '../providers/exam_catalogue.dart';
import '../providers/handoff.dart';
import 'exam_results_screen.dart';
import 'exam_web_screen.dart';

String _skill(String s) => s.isEmpty ? '' : s == 'full' ? 'Full test' : s[0].toUpperCase() + s.substring(1);

IconData _skillIcon(String s) {
  switch (s) {
    case 'listening':
      return Icons.headphones;
    case 'reading':
      return Icons.menu_book;
    case 'writing':
      return Icons.edit_note;
    case 'speaking':
      return Icons.mic;
    default:
      return Icons.assignment;
  }
}

/// IELTS / OET / PTE mock tests: browse tests and series natively. The runner and checkout open in the website view.
class MockTestsScreen extends StatefulWidget {
  const MockTestsScreen({super.key});

  @override
  State<MockTestsScreen> createState() => _MockTestsScreenState();
}

class _MockTestsScreenState extends State<MockTestsScreen> {
  late Future<ExamCatalogue> _future;
  int? _typeId; // null = all
  String? _skillFilter; // null = all

  @override
  void initState() {
    super.initState();
    _future = fetchExamCatalogue();
  }

  Future<void> _refresh() async {
    final f = fetchExamCatalogue();
    setState(() => _future = f);
    try {
      await f;
    } catch (_) {}
  }

  Future<void> _openWeb(String title, String type, int id) async {
    await Navigator.of(context).push(MaterialPageRoute(
      builder: (_) => ExamWebScreen(title: title, urlProvider: () => getHandoffUrl(type, id)),
    ));
    if (mounted) _refresh(); // attempts / unlocks may have changed
  }

  void _showTest(ExamTestInfo t, ExamCatalogue c) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (ctx) => _TestSheet(
        test: t,
        catalogue: c,
        onStart: () {
          Navigator.of(ctx).pop();
          _openWeb(t.title, 'exam_test', t.id);
        },
        onResume: () {
          Navigator.of(ctx).pop();
          _openWeb(t.title, 'exam_attempt', t.inProgressAttemptId!);
        },
        onBuy: (ExamSeriesInfo s) {
          Navigator.of(ctx).pop();
          _openWeb(s.title, 'exam_series', s.id);
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<ExamCatalogue>(
      future: _future,
      builder: (context, snap) {
        if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
        if (snap.hasError) {
          return _Message(icon: Icons.wifi_off, text: snap.error.toString(), action: 'Try again', onAction: _refresh);
        }
        final c = snap.data!;
        final tests = c.tests.where((t) => (_typeId == null || t.examTypeId == _typeId) && (_skillFilter == null || t.skill == _skillFilter)).toList();
        final series = c.series.where((s) => _typeId == null || s.examTypeId == _typeId).toList();
        final resume = c.tests.where((t) => t.inProgressAttemptId != null).toList();
        final skills = c.tests.map((t) => t.skill).toSet().toList()..sort();

        return RefreshIndicator(
          onRefresh: _refresh,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
            children: [
              Row(children: [
                const Expanded(child: Text('Mock Tests', style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold))),
                TextButton.icon(
                  onPressed: () => Navigator.of(context).pushNamed(ExamResultsScreen.routeName),
                  icon: const Icon(Icons.bar_chart, size: 18),
                  label: const Text('My results'),
                ),
              ]),
              if (c.types.length > 1)
                _Chips(
                  options: {for (final t in c.types) t.id.toString(): t.name},
                  selected: _typeId?.toString(),
                  onChanged: (v) => setState(() => _typeId = v == null ? null : int.parse(v)),
                ),
              if (skills.length > 1)
                _Chips(
                  options: {for (final s in skills) s: _skill(s)},
                  selected: _skillFilter,
                  onChanged: (v) => setState(() => _skillFilter = v),
                ),
              if (resume.isNotEmpty) ...[
                const _Heading('Continue'),
                for (final t in resume)
                  Card(
                    color: kPrimaryColor.withOpacity(0.08),
                    elevation: 0,
                    child: ListTile(
                      leading: const Icon(Icons.play_circle_fill, color: kPrimaryColor),
                      title: Text(t.title, maxLines: 1, overflow: TextOverflow.ellipsis),
                      subtitle: const Text('Attempt in progress'),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => _openWeb(t.title, 'exam_attempt', t.inProgressAttemptId!),
                    ),
                  ),
              ],
              if (series.isNotEmpty) ...[
                const _Heading('Test series'),
                SizedBox(
                  height: 168,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: series.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 10),
                    itemBuilder: (_, i) => _SeriesCard(s: series[i], onBuy: () => _openWeb(series[i].title, 'exam_series', series[i].id)),
                  ),
                ),
              ],
              const _Heading('Tests'),
              if (tests.isEmpty)
                const Padding(padding: EdgeInsets.all(24), child: Center(child: Text('No tests match these filters.', style: TextStyle(color: kSecondaryColor)))),
              for (final t in tests) _TestTile(t: t, onTap: () => _showTest(t, c)),
            ],
          ),
        );
      },
    );
  }
}

class _Heading extends StatelessWidget {
  final String text;
  const _Heading(this.text);
  @override
  Widget build(BuildContext context) =>
      Padding(padding: const EdgeInsets.only(top: 16, bottom: 6), child: Text(text, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)));
}

class _Chips extends StatelessWidget {
  final Map<String, String> options;
  final String? selected;
  final ValueChanged<String?> onChanged;
  const _Chips({required this.options, required this.selected, required this.onChanged});

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(children: [
          Padding(padding: const EdgeInsets.only(right: 6), child: ChoiceChip(label: const Text('All'), selected: selected == null, onSelected: (_) => onChanged(null))),
          for (final e in options.entries)
            Padding(
              padding: const EdgeInsets.only(right: 6),
              child: ChoiceChip(label: Text(e.value), selected: selected == e.key, onSelected: (_) => onChanged(selected == e.key ? null : e.key)),
            ),
        ]),
      );
}

class _SeriesCard extends StatelessWidget {
  final ExamSeriesInfo s;
  final VoidCallback onBuy;
  const _SeriesCard({required this.s, required this.onBuy});

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 220,
      child: Card(
        elevation: 0.5,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(s.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 4),
            Text('${s.testsCount} tests · ${s.validityDays > 0 ? '${s.validityDays} days' : 'lifetime'}', style: const TextStyle(fontSize: 12, color: kSecondaryColor)),
            const Spacer(),
            if (s.owned)
              Row(children: const [Icon(Icons.verified, size: 18, color: Colors.green), SizedBox(width: 4), Text('Unlocked', style: TextStyle(color: Colors.green, fontWeight: FontWeight.w600))])
            else
              Row(children: [
                Text(s.priceLabel, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                if (s.originalPriceLabel != null)
                  Padding(padding: const EdgeInsets.only(left: 6), child: Text(s.originalPriceLabel!, style: const TextStyle(decoration: TextDecoration.lineThrough, color: kSecondaryColor, fontSize: 12))),
                const Spacer(),
                ElevatedButton(onPressed: onBuy, style: ElevatedButton.styleFrom(padding: const EdgeInsets.symmetric(horizontal: 14)), child: const Text('Buy')),
              ]),
          ]),
        ),
      ),
    );
  }
}

class _TestTile extends StatelessWidget {
  final ExamTestInfo t;
  final VoidCallback onTap;
  const _TestTile({required this.t, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 0.3,
      margin: const EdgeInsets.only(bottom: 6),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: ListTile(
        onTap: onTap,
        leading: CircleAvatar(backgroundColor: kPrimaryColor.withOpacity(0.1), child: Icon(_skillIcon(t.skill), color: kPrimaryColor)),
        title: Text(t.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
        subtitle: Text(
          [_skill(t.skill), '${t.durationMinutes} min', if (t.bestBand != null) 'Best band ${t.bestBand!.toStringAsFixed(1)}'].join(' · '),
          style: const TextStyle(fontSize: 12),
        ),
        trailing: t.unlocked
            ? (t.isFree ? const _Badge('Free', Colors.green) : const _Badge('Unlocked', Colors.green))
            : const Icon(Icons.lock_outline, color: kSecondaryColor),
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  final String text;
  final Color color;
  const _Badge(this.text, this.color);
  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(color: color.withOpacity(0.12), borderRadius: BorderRadius.circular(12)),
        child: Text(text, style: TextStyle(color: color, fontSize: 11, fontWeight: FontWeight.w600)),
      );
}

class _TestSheet extends StatelessWidget {
  final ExamTestInfo test;
  final ExamCatalogue catalogue;
  final VoidCallback onStart;
  final VoidCallback onResume;
  final ValueChanged<ExamSeriesInfo> onBuy;
  const _TestSheet({required this.test, required this.catalogue, required this.onStart, required this.onResume, required this.onBuy});

  @override
  Widget build(BuildContext context) {
    final sellers = test.seriesIds.map(catalogue.seriesById).whereType<ExamSeriesInfo>().where((s) => !s.owned).toList();
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.fromLTRB(18, 18, 18, 18 + MediaQuery.of(context).viewInsets.bottom),
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(test.title, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
          const SizedBox(height: 6),
          Text('${_skill(test.skill)} · ${test.durationMinutes} minutes · ${test.attempts} attempt${test.attempts == 1 ? '' : 's'}', style: const TextStyle(color: kSecondaryColor)),
          if (test.description.isNotEmpty) ...[const SizedBox(height: 10), Text(test.description, maxLines: 6, overflow: TextOverflow.ellipsis)],
          const SizedBox(height: 14),
          if (test.skill == 'speaking' || test.skill == 'full')
            const Padding(
              padding: EdgeInsets.only(bottom: 10),
              child: Text('Speaking sections use your microphone. Find a quiet place before you start.', style: TextStyle(fontSize: 12, color: kSecondaryColor)),
            ),
          if (test.inProgressAttemptId != null)
            SizedBox(width: double.infinity, child: ElevatedButton.icon(onPressed: onResume, icon: const Icon(Icons.play_arrow), label: const Text('Resume attempt')))
          else if (test.unlocked)
            SizedBox(width: double.infinity, child: ElevatedButton.icon(onPressed: onStart, icon: const Icon(Icons.play_arrow), label: const Text('Start test')))
          else if (sellers.isNotEmpty) ...[
            const Text('This test is part of:', style: TextStyle(fontWeight: FontWeight.w600)),
            for (final s in sellers)
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(s.title),
                subtitle: Text('${s.testsCount} tests'),
                trailing: ElevatedButton(onPressed: () => onBuy(s), child: Text('Buy ${s.priceLabel}')),
              ),
          ] else
            const Text('This test is not available right now.', style: TextStyle(color: kSecondaryColor)),
        ]),
      ),
    );
  }
}

class _Message extends StatelessWidget {
  final IconData icon;
  final String text;
  final String? action;
  final VoidCallback? onAction;
  const _Message({required this.icon, required this.text, this.action, this.onAction});

  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Icon(icon, size: 40, color: kSecondaryColor),
            const SizedBox(height: 12),
            Text(text, textAlign: TextAlign.center),
            if (action != null) ...[const SizedBox(height: 14), ElevatedButton(onPressed: onAction, child: Text(action!))],
          ]),
        ),
      );
}
