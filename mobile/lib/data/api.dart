import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

/// The server of this company. The app belongs to this one company only.
const serverUrl = String.fromEnvironment('SERVER', defaultValue: 'https://sadeq.fida.af');

class ApiException implements Exception {
  ApiException(this.status, this.message);

  /// 0 when the server could not be reached.
  final int status;
  final String message;

  bool get offline => status == 0;
  bool get unauthorized => status == 401;

  @override
  String toString() => message;
}

/// Talks to /api/v1 of sadeq.fida.af (see docs/mobile-api.md in the sadeq repo).
class Api {
  Api({http.Client? client}) : _client = client ?? http.Client();

  final http.Client _client;
  String? token;

  Uri _uri(String path, [Map<String, String>? query]) => Uri.parse('$serverUrl/api/v1/$path').replace(queryParameters: query);

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Future<Map<String, dynamic>> get(String path, {Map<String, String>? query, Duration timeout = const Duration(seconds: 40)}) =>
      _send(() => _client.get(_uri(path, query), headers: _headers).timeout(timeout));

  Future<Map<String, dynamic>> post(String path, Object body, {Duration timeout = const Duration(seconds: 30)}) =>
      _send(() => _client.post(_uri(path), headers: _headers, body: jsonEncode(body)).timeout(timeout));

  /// A file such as the company logo; null when it cannot be had now.
  Future<List<int>?> bytes(String url) async {
    try {
      final r = await _client.get(Uri.parse(url)).timeout(const Duration(seconds: 30));
      return r.statusCode == 200 && r.bodyBytes.isNotEmpty ? r.bodyBytes : null;
    } catch (_) {
      return null;
    }
  }

  Future<Map<String, dynamic>> _send(Future<http.Response> Function() request) async {
    http.Response r;
    try {
      r = await request();
    } on SocketException catch (e) {
      throw ApiException(0, e.message);
    } on TimeoutException {
      throw ApiException(0, 'timeout');
    } on http.ClientException catch (e) {
      throw ApiException(0, e.message);
    } on HandshakeException catch (e) {
      throw ApiException(0, e.message);
    }
    Map<String, dynamic> body;
    try {
      final decoded = jsonDecode(utf8.decode(r.bodyBytes));
      body = decoded is Map<String, dynamic> ? decoded : {'data': decoded};
    } catch (_) {
      body = {};
    }
    if (r.statusCode >= 200 && r.statusCode < 300) return body;
    // a proxy or captive portal page instead of the API counts as no connection
    if (r.statusCode >= 500 || (body.isEmpty && r.statusCode != 401)) {
      throw ApiException(r.statusCode >= 500 ? r.statusCode : 0, 'Server error ${r.statusCode}');
    }
    final message = body['message']?.toString() ?? 'Error ${r.statusCode}';
    throw ApiException(r.statusCode, message);
  }
}
