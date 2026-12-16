import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../constants.dart';
import 'shared_pref_helper.dart';

/// Stable per-install device id (sent at login for new-device verification).
Future<String> getDeviceId() async {
  final prefs = await SharedPreferences.getInstance();
  var id = prefs.getString('device_id');
  if (id == null || id.isEmpty) {
    final now = DateTime.now().microsecondsSinceEpoch.toRadixString(36);
    final rnd = (DateTime.now().hashCode ^ now.hashCode).toRadixString(36);
    id = 'd$now$rnd${now.split('').reversed.join()}';
    await prefs.setString('device_id', id);
  }
  return id;
}

Future<Map<String, String>> _authHeaders() async {
  final token = await SharedPreferenceHelper().getAuthToken();
  return {'Accept': 'application/json', 'Authorization': 'Bearer ${token ?? ''}'};
}

/// One-time URL (90 s) that logs the user into the website for checkout / lesson / quiz / file.
/// type: course | lesson | quiz | file | exams (id is ignored for exams)
Future<String?> getHandoffUrl(String type, int id) async {
  try {
    final r = await http.post(Uri.parse('$BASE_URL/api/handoff'),
        headers: await _authHeaders(), body: {'type': type, 'id': id.toString()});
    if (r.statusCode != 200) return null;
    return json.decode(r.body)['url'] as String?;
  } catch (_) {
    return null;
  }
}

/// Short-lived signed URL for a system-hosted video (streaming or offline download).
Future<String?> getMediaUrl(int lessonId) async {
  try {
    final r = await http.post(Uri.parse('$BASE_URL/api/media_link'),
        headers: await _authHeaders(), body: {'lesson_id': lessonId.toString()});
    if (r.statusCode != 200) return null;
    return json.decode(r.body)['url'] as String?;
  } catch (_) {
    return null;
  }
}
