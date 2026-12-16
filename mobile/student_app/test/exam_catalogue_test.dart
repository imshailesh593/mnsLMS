import 'package:academy_app/providers/exam_catalogue.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('parses catalogue: lock state, resume attempt, series ownership', () {
    final c = ExamCatalogue.fromJson({
      'exam_types': [ {'id': 1, 'code': 'ielts_academic', 'name': 'IELTS Academic'} ],
      'tests': [
        {'id': 5, 'title': 'Reading 1', 'exam_type_id': 1, 'skill': 'reading', 'description': '', 'duration_minutes': 60, 'is_free': false,
         'unlocked': false, 'in_progress_attempt_id': null, 'attempts': 0, 'best_band': null, 'series_ids': [3]},
        {'id': 6, 'title': 'Writing 1', 'exam_type_id': 1, 'skill': 'writing', 'duration_minutes': 60, 'is_free': true,
         'unlocked': true, 'in_progress_attempt_id': 12, 'attempts': 2, 'best_band': '6.5', 'series_ids': []},
      ],
      'series': [ {'id': 3, 'title': 'Pack', 'exam_type_id': 1, 'tests_count': 1, 'price_label': '₹400', 'original_price_label': '₹500', 'validity_days': 30, 'owned': false} ],
    });
    expect(c.tests.first.unlocked, isFalse);
    expect(c.tests.first.seriesIds, [3]);
    expect(c.tests.last.inProgressAttemptId, 12);
    expect(c.tests.last.bestBand, 6.5);
    expect(c.seriesById(3)!.originalPriceLabel, '₹500');
    expect(c.seriesById(99), isNull);
  });

  test('tolerates an empty payload', () {
    final c = ExamCatalogue.fromJson({});
    expect(c.tests, isEmpty);
    expect(c.series, isEmpty);
    expect(c.types, isEmpty);
  });
}
