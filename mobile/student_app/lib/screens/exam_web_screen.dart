import 'package:flutter/material.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../constants.dart';

/// Full-screen website view for the parts that stay on the web: the test runner (timer, autosave, speaking
/// recorder) and the Razorpay checkout. The app signs the student in with a one-time handoff link.
class ExamWebScreen extends StatefulWidget {
  final String title;
  final Future<String?> Function() urlProvider;
  const ExamWebScreen({super.key, required this.title, required this.urlProvider});

  @override
  State<ExamWebScreen> createState() => _ExamWebScreenState();
}

class _ExamWebScreenState extends State<ExamWebScreen> {
  WebViewController? _controller;
  bool _loading = true;
  String? _error;
  late final String _host = Uri.parse(BASE_URL).host;

  @override
  void initState() {
    super.initState();
    _open();
  }

  Future<void> _open() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final url = await widget.urlProvider();
    if (!mounted) return;
    if (url == null) {
      setState(() {
        _loading = false;
        _error = 'Could not open Mock Tests. Check your connection and sign in again if this keeps happening.';
      });
      return;
    }

    final controller = WebViewController(
      // The speaking section records from the microphone: the navigation delegate below keeps this view on our own site.
      onPermissionRequest: (request) async {
        final status = await Permission.microphone.request();
        if (status.isGranted) {
          await request.grant();
        } else {
          await request.deny();
        }
      },
    )
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(Colors.white)
      ..setNavigationDelegate(NavigationDelegate(
        onPageStarted: (_) => mounted ? setState(() => _loading = true) : null,
        onPageFinished: (_) => mounted ? setState(() => _loading = false) : null,
        onWebResourceError: (e) {
          if (e.isForMainFrame ?? false) {
            if (mounted) setState(() => _error = 'Could not load this page. Pull to retry.');
          }
        },
        onNavigationRequest: (req) {
          final uri = Uri.tryParse(req.url);
          if (uri == null) return NavigationDecision.prevent;
          // Stay on our own site (payment popups load from the Razorpay checkout script inside the page).
          if (uri.host == _host || uri.scheme == 'about' || uri.scheme == 'blob' || uri.scheme == 'data') {
            return NavigationDecision.navigate;
          }
          if (uri.scheme == 'https' && (uri.host.endsWith('razorpay.com') || uri.host.endsWith('.razorpay.com'))) {
            return NavigationDecision.navigate;
          }
          if (uri.scheme == 'https' || uri.scheme == 'mailto' || uri.scheme == 'tel') {
            launchUrl(uri, mode: LaunchMode.externalApplication);
          }
          return NavigationDecision.prevent;
        },
      ))
      ..loadRequest(Uri.parse(url));

    setState(() {
      _controller = controller;
    });
  }

  Future<bool> _goBack() async {
    final c = _controller;
    if (c != null && await c.canGoBack()) {
      await c.goBack();
      return false;
    }
    return true;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title, style: const TextStyle(fontSize: 16)),
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0.5,
      ),
      body: PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        if (await _goBack() && context.mounted) Navigator.of(context).pop();
      },
      child: Stack(
        children: [
          if (_controller != null && _error == null) WebViewWidget(controller: _controller!),
          if (_error != null)
            Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.wifi_off, size: 40, color: kSecondaryColor),
                    const SizedBox(height: 12),
                    Text(_error!, textAlign: TextAlign.center),
                    const SizedBox(height: 16),
                    ElevatedButton(onPressed: _open, child: const Text('Try again')),
                  ],
                ),
              ),
            ),
          if (_loading && _error == null) const LinearProgressIndicator(minHeight: 3),
        ],
      ),
    ),
    );
  }
}
