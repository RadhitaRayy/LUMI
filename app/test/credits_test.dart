import 'package:flutter_test/flutter_test.dart';
import 'package:lumi/features/settings/credits_screen.dart';
import 'package:lumi/features/settings/settings_screen.dart';
import 'package:lumi/state/session_controller.dart';
import 'package:lumi/theme/app_theme.dart';

import 'test_helpers.dart';

void main() {
  setUpAll(() => AppFonts.useGoogleFonts = false);

  testWidgets('SettingsScreen displays Credits card and opens monthly CreditsScreen ledger', (tester) async {
    setPhoneViewport(tester);
    final api = FakeApiClient();
    final storage = MemoryStorage(savedToken: 'tok-1', savedTokenId: 1, savedLocale: 'en');
    api.on('GET', 'me', (_) => {'user': userJson(verified: true, monthlyLimit: 500, usedThisMonth: 12.45)});
    api.on('GET', 'me/ai-key', (_) => {'data': null});
    api.on('GET', 'devices', (_) => {'data': []});
    api.on('GET', 'me/credits', (call) {
      final month = call.query?['month'] ?? '2026-11';
      return {
        'month': month,
        'period_start': '$month-01',
        'monthly_limit': 500,
        'used_in_month': 12.45,
        'remaining': 487.55,
        'uses_own_key': false,
        'entries': [
          {
            'id': 1,
            'at': '2026-11-28T04:38:59Z',
            'conversation_title': 'Bandung Trip Plan',
            'model': 'nvidia/nemotron:free',
            'input_tokens': 1897,
            'output_tokens': 511,
            'credits_used': 2.41,
          },
        ],
      };
    });

    await tester.pumpWidget(wrapTestApp(child: const SettingsScreen(), api: api, storage: storage));
    await containerOf(tester).read(sessionProvider.notifier).restore();
    await tester.pumpAndSettle();

    expect(find.text('Credits used'), findsOneWidget);
    expect(find.text('12.45 / 500'), findsOneWidget);
    expect(find.text('487.55 credits left'), findsOneWidget);

    await tester.tap(find.byType(CreditsProgressCard));
    await tester.pumpAndSettle();

    expect(find.byType(CreditsScreen), findsOneWidget);
    expect(find.text('Bandung Trip Plan'), findsOneWidget);
    expect(find.text('−2.41 credits'), findsOneWidget);

    // Navigating to previous month requests an earlier YYYY-MM query.
    await tester.tap(find.byTooltip('Previous month'));
    await tester.pumpAndSettle();
    expect(api.calls.where((c) => c.path == 'me/credits').length, 2);
  });
}
