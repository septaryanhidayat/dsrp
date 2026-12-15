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
