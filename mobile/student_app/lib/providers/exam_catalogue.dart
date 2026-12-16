import 'dart:convert';
import 'package:http/http.dart' as http;
import '../constants.dart';
import 'exam_results.dart' show ExamResultsException;
import 'shared_pref_helper.dart';

double? _d(dynamic v) => v == null ? null : double.tryParse(v.toString());

class ExamTypeInfo {
  final int id;
  final String name;
  ExamTypeInfo.fromJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        name = (j['name'] ?? '').toString();
}

class ExamTestInfo {
  final int id;
  final String title;
  final int examTypeId;
  final String skill;
  final String description;
  final int durationMinutes;
  final bool isFree;
  final bool unlocked;
  final int? inProgressAttemptId;
  final int attempts;
  final double? bestBand;
  final List<int> seriesIds;

  ExamTestInfo.fromJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        title = (j['title'] ?? '').toString(),
        examTypeId = (j['exam_type_id'] ?? 0) as int,
        skill = (j['skill'] ?? '').toString(),
        description = (j['description'] ?? '').toString(),
        durationMinutes = (j['duration_minutes'] ?? 0) as int,
        isFree = j['is_free'] == true,
        unlocked = j['unlocked'] == true,
        inProgressAttemptId = j['in_progress_attempt_id'] as int?,
        attempts = (j['attempts'] ?? 0) as int,
        bestBand = _d(j['best_band']),
        seriesIds = ((j['series_ids'] ?? []) as List).map((e) => e as int).toList();
}

class ExamSeriesInfo {
  final int id;
  final String title;
  final int examTypeId;
  final String description;
  final int testsCount;
  final String priceLabel;
  final String? originalPriceLabel;
  final int validityDays;
  final bool owned;
  final String? validUntil;

  ExamSeriesInfo.fromJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        title = (j['title'] ?? '').toString(),
        examTypeId = (j['exam_type_id'] ?? 0) as int,
        description = (j['description'] ?? '').toString(),
        testsCount = (j['tests_count'] ?? 0) as int,
        priceLabel = (j['price_label'] ?? '').toString(),
        originalPriceLabel = j['original_price_label']?.toString(),
        validityDays = (j['validity_days'] ?? 0) as int,
        owned = j['owned'] == true,
        validUntil = j['valid_until']?.toString();
}

class ExamCatalogue {
  final List<ExamTypeInfo> types;
  final List<ExamTestInfo> tests;
  final List<ExamSeriesInfo> series;

  ExamCatalogue.fromJson(Map<String, dynamic> j)
      : types = ((j['exam_types'] ?? []) as List).map((e) => ExamTypeInfo.fromJson(e as Map<String, dynamic>)).toList(),
        tests = ((j['tests'] ?? []) as List).map((e) => ExamTestInfo.fromJson(e as Map<String, dynamic>)).toList(),
        series = ((j['series'] ?? []) as List).map((e) => ExamSeriesInfo.fromJson(e as Map<String, dynamic>)).toList();

  ExamSeriesInfo? seriesById(int id) {
    for (final s in series) {
      if (s.id == id) return s;
    }
    return null;
  }
}

Future<ExamCatalogue> fetchExamCatalogue() async {
  final token = await SharedPreferenceHelper().getAuthToken();
  http.Response r;
  try {
    r = await http
        .get(Uri.parse('$BASE_URL/api/exam_catalogue'), headers: {'Accept': 'application/json', 'Authorization': 'Bearer ${token ?? ''}'})
        .timeout(const Duration(seconds: 20));
  } catch (_) {
    throw ExamResultsException('No connection. Please check your internet and try again.');
  }
  if (r.statusCode == 401) throw ExamResultsException('Please sign in again.', unauthorized: true);
  if (r.statusCode != 200) throw ExamResultsException('Something went wrong (${r.statusCode}).');
  return ExamCatalogue.fromJson(json.decode(r.body) as Map<String, dynamic>);
}
