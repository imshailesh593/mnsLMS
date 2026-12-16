import 'dart:convert';
import 'package:http/http.dart' as http;
import '../constants.dart';
import 'shared_pref_helper.dart';

double? _d(dynamic v) => v == null ? null : double.tryParse(v.toString());

class ExamAttemptSummary {
  final int id;
  final String title;
  final String exam;
  final String skill;
  final String mode;
  final String? submittedAt;
  final double? rawScore;
  final double? maxScore;
  final double? band;
  final String marking; // none | pending | complete

  ExamAttemptSummary.fromJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        title = (j['title'] ?? '').toString(),
        exam = (j['exam'] ?? '').toString(),
        skill = (j['skill'] ?? '').toString(),
        mode = (j['mode'] ?? '').toString(),
        submittedAt = j['submitted_at']?.toString(),
        rawScore = _d(j['raw_score']),
        maxScore = _d(j['max_score']),
        band = _d(j['band']),
        marking = (j['marking'] ?? 'none').toString();

  bool get pendingMarking => marking == 'pending';
}

class ExamSection {
  final String title;
  final double raw;
  final double max;
  ExamSection.fromJson(Map<String, dynamic> j)
      : title = (j['title'] ?? '').toString(),
        raw = _d(j['raw']) ?? 0,
        max = _d(j['max']) ?? 0;
}

class ExamCriterion {
  final String label;
  final double max;
  final double? score;
  ExamCriterion.fromJson(Map<String, dynamic> j)
      : label = (j['label'] ?? '').toString(),
        max = _d(j['max']) ?? 0,
        score = _d(j['score']);
}

class ExamTask {
  final int id;
  final String type; // essay | speaking_prompt
  final int? number;
  final String prompt;
  final String status; // pending | claimed | marked
  final double? band;
  final List<ExamCriterion> criteria;
  final String? feedback;
  final String? remarkStatus;
  final bool canRemark;

  ExamTask.fromJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        type = (j['type'] ?? 'essay').toString(),
        number = j['number'] as int?,
        prompt = (j['prompt'] ?? '').toString(),
        status = (j['status'] ?? 'pending').toString(),
        band = _d(j['band']),
        criteria = ((j['criteria'] ?? []) as List).map((c) => ExamCriterion.fromJson(c as Map<String, dynamic>)).toList(),
        feedback = j['feedback']?.toString(),
        remarkStatus = j['remark_status']?.toString(),
        canRemark = j['can_remark'] == true;

  bool get marked => status == 'marked';
}

class ExamReviewItem {
  final int number;
  final String prompt;
  final String yourAnswer;
  final String correct;
  final bool isCorrect;
  final String? explanation;
  ExamReviewItem.fromJson(Map<String, dynamic> j)
      : number = (j['number'] ?? 0) as int,
        prompt = (j['prompt'] ?? '').toString(),
        yourAnswer = (j['your_answer'] ?? '').toString(),
        correct = (j['correct'] ?? '').toString(),
        isCorrect = j['is_correct'] == true,
        explanation = j['explanation']?.toString();
}

class ExamAttemptDetail {
  final ExamAttemptSummary summary;
  final List<ExamSection> sections;
  final Map<String, double> skillBands;
  final List<ExamTask> tasks;
  final List<ExamReviewItem> review;

  ExamAttemptDetail.fromJson(Map<String, dynamic> j)
      : summary = ExamAttemptSummary.fromJson(j),
        sections = ((j['sections'] ?? []) as List).map((s) => ExamSection.fromJson(s as Map<String, dynamic>)).toList(),
        skillBands = {
          for (final e in ((j['skill_bands'] ?? {}) as Map).entries) e.key.toString(): _d(e.value) ?? 0,
        },
        tasks = ((j['tasks'] ?? []) as List).map((t) => ExamTask.fromJson(t as Map<String, dynamic>)).toList(),
        review = ((j['review'] ?? []) as List).map((r) => ExamReviewItem.fromJson(r as Map<String, dynamic>)).toList();
}

class ExamResultsException implements Exception {
  final String message;
  final bool unauthorized;
  ExamResultsException(this.message, {this.unauthorized = false});
  @override
  String toString() => message;
}

class ExamResultsApi {
  static Future<Map<String, String>> _headers() async {
    final token = await SharedPreferenceHelper().getAuthToken();
    return {'Accept': 'application/json', 'Authorization': 'Bearer ${token ?? ''}'};
  }

  static Future<dynamic> _get(String path) async {
    http.Response r;
    try {
      r = await http.get(Uri.parse('$BASE_URL/api/$path'), headers: await _headers()).timeout(const Duration(seconds: 20));
    } catch (_) {
      throw ExamResultsException('No connection. Please check your internet and try again.');
    }
    if (r.statusCode == 401) throw ExamResultsException('Please sign in again.', unauthorized: true);
    if (r.statusCode == 404) throw ExamResultsException('This result is not available.');
    if (r.statusCode != 200) throw ExamResultsException('Something went wrong (${r.statusCode}).');
    return json.decode(r.body);
  }

  static Future<List<ExamAttemptSummary>> list() async {
    final body = await _get('exam_results');
    return ((body['attempts'] ?? []) as List).map((a) => ExamAttemptSummary.fromJson(a as Map<String, dynamic>)).toList();
  }

  static Future<ExamAttemptDetail> detail(int id) async {
    final body = await _get('exam_results/$id');
    return ExamAttemptDetail.fromJson(body['attempt'] as Map<String, dynamic>);
  }
}
