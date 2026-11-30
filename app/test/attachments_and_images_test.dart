import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:lumi/data/models.dart';
import 'package:lumi/features/chat/chat_screen.dart';
import 'package:lumi/features/chat/chat_widgets.dart';
import 'package:lumi/state/chat_controller.dart';
import 'package:lumi/state/session_controller.dart';
import 'package:lumi/theme/app_theme.dart';
import 'package:material_ui/material_ui.dart';

import 'test_helpers.dart';

final _tinyPng = Uint8List.fromList(
  base64Decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
);

void main() {
  setUpAll(() => AppFonts.useGoogleFonts = false);

  testWidgets('ChatController sends attachment_ids and attaches generated images from attachment.added SSE', (
    tester,
  ) async {
    setPhoneViewport(tester);
    final api = FakeApiClient();
    final storage = MemoryStorage(savedToken: 'tok-1', savedTokenId: 1, savedLocale: 'en');
    api.on('GET', 'me', (_) => {'user': userJson(verified: true)});
    api.on('GET', 'conversations', (_) => {'data': []});
    api.on('POST', 'conversations', (_) => {'data': {'id': 'conv-1', 'title': null}});

    Map<String, dynamic>? capturedBody;
    api.onStream = (path, body) {
      capturedBody = body;
      return http.StreamedResponse(
        Stream.fromIterable([
          sseChunk('message.start', {'message_id': 'bot-1', 'user_message_id': 'usr-1'}),
          sseChunk('attachment.added', {
            'id': 'att-gen-1',
            'kind': 'generated_image',
            'name': 'lumi-image-01.png',
            'mime_type': 'image/png',
            'size_bytes': 1234,
            'url': '/api/v1/attachments/att-gen-1',
            'prompt': 'Minimalist lime cat',
          }),
          sseChunk('delta', {'text': 'Here is your image!'}),
          sseChunk('message.end', {'message_id': 'bot-1'}),
        ]),
        200,
      );
    };

    await tester.pumpWidget(wrapTestApp(child: const ChatScreen(), api: api, storage: storage));
    await containerOf(tester).read(sessionProvider.notifier).restore();
    await tester.pumpAndSettle();

    final doc = const AttachmentItem(
      id: 'att-doc-1',
      kind: 'document',
      name: 'roadmap.pdf',
      mimeType: 'application/pdf',
      sizeBytes: 24576,
      url: '/api/v1/attachments/att-doc-1',
    );

    await containerOf(tester).read(chatProvider.notifier).send('Summarize and draw', attachments: [doc]);
    await tester.pumpAndSettle();

    expect(capturedBody?['attachment_ids'], ['att-doc-1']);
    final messages = containerOf(tester).read(chatProvider).messages;
    expect(messages, hasLength(2));
    expect(messages.first.attachments.single.name, 'roadmap.pdf');
    expect(messages.last.attachments.single.isGenerated, isTrue);
    expect(find.text('roadmap.pdf'), findsOneWidget);
    expect(find.text('Here is your image!'), findsOneWidget);
  });

  testWidgets('MessageView renders local image preview and opens full-screen InteractiveViewer on tap', (
    tester,
  ) async {
    setPhoneViewport(tester);
    final api = FakeApiClient();
    final msg = ChatMessage(
      id: 'm-1',
      role: Role.assistant,
      content: 'Done!',
      attachments: [
        AttachmentItem(
          id: 'att-img-1',
          kind: 'generated_image',
          name: 'cat.png',
          mimeType: 'image/png',
          sizeBytes: _tinyPng.length,
          url: '/api/v1/attachments/att-img-1',
          prompt: 'Warm dark minimalist cat',
          localBytes: _tinyPng,
        ),
      ],
    );

    await tester.pumpWidget(
      wrapTestApp(
        api: api,
        storage: MemoryStorage(),
        child: Scaffold(
          body: Padding(
            padding: const EdgeInsets.all(16),
            child: MessageView(message: msg),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(Image), findsOneWidget);
    await tester.tap(find.byType(Image));
    await tester.pumpAndSettle();

    expect(find.byType(InteractiveViewer), findsOneWidget);
    expect(find.text('Warm dark minimalist cat'), findsOneWidget);
  });
}
