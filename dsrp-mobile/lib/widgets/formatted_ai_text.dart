import 'dart:async';
import 'package:flutter/material.dart';
import '../widgets/mobile_frame.dart';

/// Renders Gemini AI responses into structured headings, bullet lists,
/// numbered lists, bold (`**...**`), and italic (`*...*`) without raw `#` / `*` symbols.
class FormattedAiText extends StatelessWidget {
  final String text;
  final TextStyle? baseStyle;

  const FormattedAiText({
    super.key,
    required this.text,
    this.baseStyle,
  });

  @override
  Widget build(BuildContext context) {
    final defaultStyle = baseStyle ??
        const TextStyle(
          fontSize: 13,
          height: 1.52,
          color: Color(0xFF1E293B),
        );

    final lines = text.replaceAll('\r\n', '\n').replaceAll('\r', '\n').split('\n');
    final widgets = <Widget>[];

    for (final rawLine in lines) {
      final line = rawLine.trim();
      if (line.isEmpty) {
        widgets.add(const SizedBox(height: 6));
        continue;
      }

      if (RegExp(r'^[-*_]{3,}$').hasMatch(line)) {
        widgets.add(const Divider(height: 16));
        continue;
      }

      // Markdown heading (#, ##, ###)
      final headingMatch = RegExp(r'^#{1,4}\s+(.+)$').firstMatch(line);
      if (headingMatch != null) {
        final headingText = _stripResidualSymbols(headingMatch.group(1)!);
        widgets.add(
          Padding(
            padding: const EdgeInsets.only(top: 6, bottom: 4),
            child: Text(
              headingText,
              style: defaultStyle.copyWith(
                fontSize: (defaultStyle.fontSize ?? 13) + 1.5,
                fontWeight: FontWeight.w800,
                color: DsrpColors.forest,
              ),
            ),
          ),
        );
        continue;
      }

      // Bullet point (* item or - item)
      final bulletMatch = RegExp(r'^[\*\-\•]\s+(.+)$').firstMatch(line);
      if (bulletMatch != null) {
        widgets.add(
          Padding(
            padding: const EdgeInsets.only(left: 4, bottom: 4),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Padding(
                  padding: EdgeInsets.only(top: 6, right: 8),
                  child: Icon(Icons.circle, size: 6, color: DsrpColors.green),
                ),
                Expanded(
                  child: RichText(
                    text: TextSpan(
                      style: defaultStyle,
                      children: _parseInlineSpans(bulletMatch.group(1)!, defaultStyle),
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
        continue;
      }

      // Numbered list (1. item or 1) item)
      final numMatch = RegExp(r'^(\d+[.)])\s+(.+)$').firstMatch(line);
      if (numMatch != null) {
        widgets.add(
          Padding(
            padding: const EdgeInsets.only(left: 2, bottom: 4),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.only(right: 7),
                  child: Text(
                    numMatch.group(1)!,
                    style: defaultStyle.copyWith(
                      fontWeight: FontWeight.w800,
                      color: DsrpColors.forest,
                    ),
                  ),
                ),
                Expanded(
                  child: RichText(
                    text: TextSpan(
                      style: defaultStyle,
                      children: _parseInlineSpans(numMatch.group(2)!, defaultStyle),
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
        continue;
      }

      // Normal paragraph line with inline formatting
      widgets.add(
        Padding(
          padding: const EdgeInsets.only(bottom: 4),
          child: RichText(
            text: TextSpan(
              style: defaultStyle,
              children: _parseInlineSpans(line, defaultStyle),
            ),
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: widgets,
    );
  }

  static String _stripResidualSymbols(String s) {
    return s
        .replaceAll('**', '')
        .replaceAll('__', '')
        .replaceAll('`', '')
        .replaceAll(RegExp(r'^#{1,6}\s*'), '')
        .replaceAll(RegExp(r'(?<!\S)\*([^*\n]+)\*(?!\S)'), r'$1')
        .trim();
  }

  static List<InlineSpan> _parseInlineSpans(String input, TextStyle base) {
    final cleaned = input.replaceAll('`', '');
    final regex = RegExp(r'(\*\*.+?\*\*|__.+?__|(?<!\*)\*[^*\n]+?\*(?!\*))');
    final spans = <InlineSpan>[];
    var cursor = 0;

    for (final match in regex.allMatches(cleaned)) {
      if (match.start > cursor) {
        spans.add(TextSpan(text: cleaned.substring(cursor, match.start).replaceAll('**', '').replaceAll('##', '')));
      }
      final token = match.group(0)!;
      if (token.startsWith('**') && token.endsWith('**')) {
        spans.add(
          TextSpan(
            text: token.substring(2, token.length - 2).replaceAll('*', ''),
            style: base.copyWith(fontWeight: FontWeight.w800, color: const Color(0xFF0F172A)),
          ),
        );
      } else if (token.startsWith('__') && token.endsWith('__')) {
        spans.add(
          TextSpan(
            text: token.substring(2, token.length - 2),
            style: base.copyWith(decoration: TextDecoration.underline),
          ),
        );
      } else if (token.startsWith('*') && token.endsWith('*')) {
        spans.add(
          TextSpan(
            text: token.substring(1, token.length - 1),
            style: base.copyWith(fontStyle: FontStyle.italic),
          ),
        );
      }
      cursor = match.end;
    }

    if (cursor < cleaned.length) {
      spans.add(TextSpan(text: cleaned.substring(cursor).replaceAll('**', '').replaceAll('##', '')));
    }

    return spans;
  }
}

/// Animated countdown & progress indicator shown while waiting for Gemini AI
/// analysis or transfer proof OCR so volunteers clearly know processing is underway.
class DsrpAiLoadingCard extends StatefulWidget {
  final String title;
  final String subtitle;
  final int estimatedSeconds;

  const DsrpAiLoadingCard({
    super.key,
    required this.title,
    this.subtitle = 'Mohon tunggu sebentar, proses ini membutuhkan beberapa detik.',
    this.estimatedSeconds = 15,
  });

  @override
  State<DsrpAiLoadingCard> createState() => _DsrpAiLoadingCardState();
}

class _DsrpAiLoadingCardState extends State<DsrpAiLoadingCard> {
  Timer? _timer;
  int _elapsed = 0;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) {
        setState(() => _elapsed++);
      }
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final total = widget.estimatedSeconds < 5 ? 5 : widget.estimatedSeconds;
    final remaining = total - _elapsed;
    final countdownText = remaining > 0
        ? 'Hitung mundur $remaining dtk'
        : 'Menyelesaikan (${_elapsed}s)';
    final progressValue = remaining > 0
        ? (((_elapsed + 1) / total) * 0.90).clamp(0.10, 0.92)
        : null;

    return Container(
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
        color: const Color(0xFFFFFBF2),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFFFCC80), width: 1.3),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              const SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(
                  strokeWidth: 2.3,
                  color: DsrpColors.orange,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  widget.title,
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: DsrpColors.forest,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFFFCC80)),
                ),
                child: Text(
                  countdownText,
                  style: const TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFFC75B00),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 9),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: progressValue,
              minHeight: 6,
              backgroundColor: const Color(0xFFFFECB3),
              valueColor: const AlwaysStoppedAnimation<Color>(DsrpColors.green),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            widget.subtitle,
            style: TextStyle(fontSize: 11, color: Colors.grey.shade700, height: 1.35),
          ),
        ],
      ),
    );
  }
}
