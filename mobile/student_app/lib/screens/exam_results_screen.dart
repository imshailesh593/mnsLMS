import 'package:flutter/material.dart';

import '../constants.dart';
import '../providers/exam_results.dart';
import '../providers/handoff.dart';
import 'webview_screen.dart';

String _fmtBand(double? b) => b == null ? '—' : (b == b.roundToDouble() ? b.toStringAsFixed(1) : b.toStringAsFixed(1));

String _fmtDate(String? iso) {
  final d = DateTime.tryParse(iso ?? '')?.toLocal();
  if (d == null) return '';
  const m = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  return '${d.day} ${m[d.month - 1]} ${d.year}';
}

String _skillLabel(String s) => s.isEmpty ? '' : s[0].toUpperCase() + s.substring(1);

/// Past mock-test attempts with score / band and marking status.
class ExamResultsScreen extends StatefulWidget {
  static const routeName = '/exam-results';
  const ExamResultsScreen({super.key});

  @override
  State<ExamResultsScreen> createState() => _ExamResultsScreenState();
}

class _ExamResultsScreenState extends State<ExamResultsScreen> {
  late Future<List<ExamAttemptSummary>> _future;

  @override
  void initState() {
    super.initState();
    _future = ExamResultsApi.list();
  }

  Future<void> _refresh() async {
    final f = ExamResultsApi.list();
    setState(() => _future = f);
    try {
      await f;
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kBackgroundColor,
      appBar: AppBar(
        title: const Text('Mock test results'),
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0.5,
      ),
      body: FutureBuilder<List<ExamAttemptSummary>>(
        future: _future,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snap.hasError) {
            return _Message(icon: Icons.error_outline, text: snap.error.toString(), action: 'Try again', onAction: _refresh);
          }
          final items = snap.data ?? [];
          if (items.isEmpty) {
            return const _Message(icon: Icons.quiz_outlined, text: 'No results yet. Finish a mock test and it will appear here.');
          }
          return RefreshIndicator(
            onRefresh: _refresh,
            child: ListView.separated(
              padding: const EdgeInsets.all(12),
              itemCount: items.length,
              separatorBuilder: (_, __) => const SizedBox(height: 8),
              itemBuilder: (context, i) => _AttemptCard(a: items[i]),
            ),
          );
        },
      ),
    );
  }
}

class _AttemptCard extends StatelessWidget {
  final ExamAttemptSummary a;
  const _AttemptCard({required this.a});

  @override
  Widget build(BuildContext context) {
    final hasScore = a.maxScore != null && a.maxScore! > 0;
    return Card(
      elevation: 0.5,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: InkWell(
        borderRadius: BorderRadius.circular(10),
        onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => ExamResultDetailScreen(attemptId: a.id, title: a.title))),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              Container(
                width: 58,
                height: 58,
                alignment: Alignment.center,
                decoration: BoxDecoration(color: kPrimaryColor.withOpacity(0.1), borderRadius: BorderRadius.circular(10)),
                child: a.pendingMarking
                    ? const Icon(Icons.hourglass_top, color: kPrimaryColor)
                    : Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(_fmtBand(a.band), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: kPrimaryColor)),
                          const Text('band', style: TextStyle(fontSize: 10, color: kSecondaryColor)),
                        ],
                      ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(a.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
                    const SizedBox(height: 4),
                    Text('${a.exam} · ${_skillLabel(a.skill)}${a.mode == 'practice' ? ' · Practice' : ''}',
                        style: const TextStyle(fontSize: 12, color: kSecondaryColor)),
                    const SizedBox(height: 2),
                    Text(
                      [
                        if (hasScore) '${a.rawScore!.toStringAsFixed(a.rawScore! % 1 == 0 ? 0 : 1)} / ${a.maxScore!.toStringAsFixed(0)}',
                        _fmtDate(a.submittedAt),
                      ].where((s) => s.isNotEmpty).join(' · '),
                      style: const TextStyle(fontSize: 12, color: kSecondaryColor),
                    ),
                    if (a.pendingMarking)
                      const Padding(
                        padding: EdgeInsets.only(top: 4),
                        child: Text('Awaiting trainer marking', style: TextStyle(fontSize: 12, color: Colors.orange, fontWeight: FontWeight.w600)),
                      ),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right, color: kSecondaryColor),
            ],
          ),
        ),
      ),
    );
  }
}

class ExamResultDetailScreen extends StatefulWidget {
  final int attemptId;
  final String title;
  const ExamResultDetailScreen({super.key, required this.attemptId, required this.title});

  @override
  State<ExamResultDetailScreen> createState() => _ExamResultDetailScreenState();
}

class _ExamResultDetailScreenState extends State<ExamResultDetailScreen> {
  late Future<ExamAttemptDetail> _future;

  @override
  void initState() {
    super.initState();
    _future = ExamResultsApi.detail(widget.attemptId);
  }

  void _reload() => setState(() => _future = ExamResultsApi.detail(widget.attemptId));

  /// Re-mark requests are made on the website (one per task); open the result page there.
  Future<void> _openOnWeb() async {
    final url = await getHandoffUrl('exam_result', widget.attemptId);
    if (!mounted) return;
    if (url == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Could not open the website. Please try again.')));
      return;
    }
    await Navigator.of(context).push(MaterialPageRoute(builder: (_) => WebViewScreen(url: url)));
    if (mounted) _reload();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kBackgroundColor,
      appBar: AppBar(
        title: Text(widget.title, style: const TextStyle(fontSize: 16)),
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0.5,
      ),
      body: FutureBuilder<ExamAttemptDetail>(
        future: _future,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
          if (snap.hasError) {
            return _Message(icon: Icons.error_outline, text: snap.error.toString(), action: 'Try again', onAction: _reload);
          }
          final d = snap.data!;
          final s = d.summary;
          return ListView(
            padding: const EdgeInsets.all(12),
            children: [
              _ScoreCard(s: s),
              if (d.skillBands.isNotEmpty) _Section(title: 'Band by skill', children: [
                for (final e in d.skillBands.entries) _Row(_skillLabel(e.key), _fmtBand(e.value), bold: true),
              ]),
              if (d.sections.isNotEmpty && (s.maxScore ?? 0) > 0) _Section(title: 'Score by section', children: [
                for (final sec in d.sections.where((x) => x.max > 0))
                  _Bar(label: sec.title, value: sec.raw, max: sec.max),
              ]),
              for (final t in d.tasks) _TaskCard(task: t, onRemark: _openOnWeb),
              if (d.review.isNotEmpty) _Section(title: 'Answer review', children: [
                for (final r in d.review) _ReviewTile(r: r),
              ]),
              const SizedBox(height: 24),
            ],
          );
        },
      ),
    );
  }
}

class _ScoreCard extends StatelessWidget {
  final ExamAttemptSummary s;
  const _ScoreCard({required this.s});

  @override
  Widget build(BuildContext context) {
    final hasScore = s.maxScore != null && s.maxScore! > 0;
    return Card(
      elevation: 0.5,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          children: [
            Text('${s.exam} · ${_skillLabel(s.skill)}', style: const TextStyle(color: kSecondaryColor)),
            const SizedBox(height: 8),
            if (s.pendingMarking)
              const Text('Awaiting marking', style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: Colors.orange))
            else
              Text(_fmtBand(s.band), style: const TextStyle(fontSize: 44, fontWeight: FontWeight.bold, color: kPrimaryColor)),
            if (!s.pendingMarking && s.band != null) const Text('Overall band', style: TextStyle(color: kSecondaryColor)),
            if (hasScore) ...[
              const SizedBox(height: 8),
              Text('${s.rawScore!.toStringAsFixed(s.rawScore! % 1 == 0 ? 0 : 1)} / ${s.maxScore!.toStringAsFixed(0)} correct'),
            ],
            if (s.pendingMarking)
              const Padding(
                padding: EdgeInsets.only(top: 8),
                child: Text('A trainer is marking your writing / speaking. Your final band appears here when marking is done.',
                    textAlign: TextAlign.center, style: TextStyle(fontSize: 12, color: kSecondaryColor)),
              ),
            const SizedBox(height: 6),
            Text(_fmtDate(s.submittedAt), style: const TextStyle(fontSize: 12, color: kSecondaryColor)),
          ],
        ),
      ),
    );
  }
}

class _Section extends StatelessWidget {
  final String title;
  final List<Widget> children;
  const _Section({required this.title, required this.children});

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 0.5,
      margin: const EdgeInsets.only(top: 10),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
            const SizedBox(height: 8),
            ...children,
          ],
        ),
      ),
    );
  }
}

class _Row extends StatelessWidget {
  final String label;
  final String value;
  final bool bold;
  const _Row(this.label, this.value, {this.bold = false});

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
          Flexible(child: Text(label)),
          Text(value, style: TextStyle(fontWeight: bold ? FontWeight.bold : FontWeight.normal)),
        ]),
      );
}

class _Bar extends StatelessWidget {
  final String label;
  final double value;
  final double max;
  const _Bar({required this.label, required this.value, required this.max});

  @override
  Widget build(BuildContext context) {
    final frac = max <= 0 ? 0.0 : (value / max).clamp(0.0, 1.0);
    String n(double v) => v.toStringAsFixed(v % 1 == 0 ? 0 : 1);
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
          Flexible(child: Text(label, style: const TextStyle(fontSize: 13))),
          Text('${n(value)} / ${n(max)}', style: const TextStyle(fontSize: 12, color: kSecondaryColor)),
        ]),
        const SizedBox(height: 3),
        ClipRRect(
          borderRadius: BorderRadius.circular(4),
          child: LinearProgressIndicator(value: frac, minHeight: 7, backgroundColor: Colors.black12, color: kPrimaryColor),
        ),
      ]),
    );
  }
}

class _TaskCard extends StatelessWidget {
  final ExamTask task;
  final VoidCallback onRemark;
  const _TaskCard({required this.task, required this.onRemark});

  @override
  Widget build(BuildContext context) {
    final speaking = task.type == 'speaking_prompt';
    final title = '${speaking ? 'Speaking' : 'Writing'} task${task.number != null ? ' ${task.number}' : ''}';
    return _Section(title: title, children: [
      if (task.prompt.isNotEmpty)
        Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: Text(task.prompt, maxLines: 4, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: kSecondaryColor)),
        ),
      if (!task.marked)
        Row(children: [
          const Icon(Icons.hourglass_top, size: 18, color: Colors.orange),
          const SizedBox(width: 6),
          Expanded(
            child: Text(task.remarkStatus == 'requested' ? 'Re-mark requested. A trainer will review it again.' : 'Awaiting trainer marking.',
                style: const TextStyle(color: Colors.orange, fontWeight: FontWeight.w600)),
          ),
        ])
      else ...[
        _Row('Band', _fmtBand(task.band), bold: true),
        for (final c in task.criteria) if (c.score != null) _Bar(label: c.label, value: c.score!, max: c.max),
        if ((task.feedback ?? '').isNotEmpty) ...[
          const SizedBox(height: 8),
          const Text('Trainer feedback', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
          const SizedBox(height: 4),
          Text(task.feedback!),
        ],
        if (task.remarkStatus == 'requested')
          const Padding(padding: EdgeInsets.only(top: 8), child: Text('Re-mark requested.', style: TextStyle(color: Colors.orange)))
        else if (task.remarkStatus == 'completed')
          const Padding(padding: EdgeInsets.only(top: 8), child: Text('Re-marked by a second trainer.', style: TextStyle(color: kSecondaryColor, fontSize: 12)))
        else if (task.canRemark)
          Align(
            alignment: Alignment.centerLeft,
            child: TextButton.icon(onPressed: onRemark, icon: const Icon(Icons.rate_review_outlined, size: 18), label: const Text('Request re-mark')),
          ),
      ],
    ]);
  }
}

class _ReviewTile extends StatelessWidget {
  final ExamReviewItem r;
  const _ReviewTile({required this.r});

  @override
  Widget build(BuildContext context) {
    return Theme(
      data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
      child: ExpansionTile(
        tilePadding: EdgeInsets.zero,
        leading: Icon(r.isCorrect ? Icons.check_circle : Icons.cancel, color: r.isCorrect ? Colors.green : Colors.redAccent),
        title: Text('Question ${r.number}', style: const TextStyle(fontSize: 14)),
        subtitle: Text(r.isCorrect ? 'Correct' : 'Your answer: ${r.yourAnswer.isEmpty ? '(blank)' : r.yourAnswer}',
            maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12)),
        childrenPadding: const EdgeInsets.only(left: 40, bottom: 10),
        expandedCrossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (r.prompt.isNotEmpty) Padding(padding: const EdgeInsets.only(bottom: 6), child: Text(r.prompt, style: const TextStyle(fontSize: 12, color: kSecondaryColor))),
          Text('Your answer: ${r.yourAnswer.isEmpty ? '(blank)' : r.yourAnswer}'),
          Text('Correct answer: ${r.correct}', style: const TextStyle(fontWeight: FontWeight.w600)),
          if ((r.explanation ?? '').isNotEmpty) Padding(padding: const EdgeInsets.only(top: 6), child: Text(r.explanation!, style: const TextStyle(fontSize: 12, color: kSecondaryColor))),
        ],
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
            Icon(icon, size: 42, color: kSecondaryColor),
            const SizedBox(height: 12),
            Text(text, textAlign: TextAlign.center),
            if (action != null) ...[const SizedBox(height: 14), ElevatedButton(onPressed: onAction, child: Text(action!))],
          ]),
        ),
      );
}
