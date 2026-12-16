import 'package:academy_app/providers/exam_results.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('parses a list item incl. pending marking and null band', () {
    final a = ExamAttemptSummary.fromJson({
      'id': 7, 'title': 'Writing 1', 'exam': 'IELTS Academic', 'skill': 'writing', 'mode': 'exam',
      'submitted_at': '2026-12-17T10:00:00.000000Z', 'raw_score': '0.00', 'max_score': 0, 'band': null, 'marking': 'pending',
    });
    expect(a.id, 7);
    expect(a.band, isNull);
    expect(a.pendingMarking, isTrue);
    expect(a.maxScore, 0);
  });

  test('parses detail with sections, skill bands, marked task and review', () {
    final d = ExamAttemptDetail.fromJson({
      'id': 9, 'title': 'Full mock', 'exam': 'IELTS Academic', 'skill': 'full', 'mode': 'exam', 'submitted_at': null,
      'raw_score': 31.5, 'max_score': 40, 'band': '7.0', 'marking': 'complete',
      'sections': [ {'title': 'Reading', 'raw': 31.5, 'max': 40} ],
      'skill_bands': {'reading': 7.0, 'writing': '6.5'},
      'tasks': [ {
        'id': 3, 'type': 'essay', 'number': 1, 'prompt': 'Describe the chart', 'status': 'marked', 'band': 6.5,
        'criteria': [ {'label': 'Task Response', 'max': 9, 'score': 6.5} ], 'feedback': 'Good.', 'remark_status': null, 'can_remark': true,
      } ],
      'review': [ {'number': 1, 'prompt': 'Q', 'your_answer': 'true', 'correct': 'false', 'is_correct': false, 'explanation': null} ],
    });
    expect(d.summary.band, 7.0);
    expect(d.skillBands['writing'], 6.5);
    expect(d.sections.single.raw, 31.5);
    expect(d.tasks.single.marked, isTrue);
    expect(d.tasks.single.criteria.single.score, 6.5);
    expect(d.tasks.single.canRemark, isTrue);
    expect(d.review.single.isCorrect, isFalse);
  });

  test('tolerates missing optional fields', () {
    final d = ExamAttemptDetail.fromJson({'id': 1, 'title': 'T'});
    expect(d.sections, isEmpty);
    expect(d.tasks, isEmpty);
    expect(d.skillBands, isEmpty);
  });
}
