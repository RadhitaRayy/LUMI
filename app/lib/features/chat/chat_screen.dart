import 'dart:typed_data';

import 'package:file_selector/file_selector.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api_client.dart';
import '../../data/models.dart';
import '../../state/chat_controller.dart';
import '../../state/core_providers.dart';
import '../../state/session_controller.dart';
import '../../theme/app_theme.dart';
import '../../theme/motion.dart';
import '../../widgets/lumi_cat.dart';
import '../../widgets/ui.dart';
import '../history/history_drawer.dart';
import '../session_ended_dialog.dart';
import '../settings/ai_key_screen.dart';
import '../settings/settings_screen.dart';
import 'chat_widgets.dart';

class ChatScreen extends ConsumerStatefulWidget {
  const ChatScreen({super.key});

  @override
  ConsumerState<ChatScreen> createState() => _ChatScreenState();
}

class _ChatScreenState extends ConsumerState<ChatScreen> {
  static const _maxAttachments = 5;

  final _input = TextEditingController();
  final _scaffold = GlobalKey<ScaffoldState>();
  final _imagePicker = ImagePicker();
  final List<AttachmentItem> _pendingAttachments = [];
  var _uploading = false;

  @override
  void dispose() {
    _input.dispose();
    super.dispose();
  }

  Future<void> _send([String? text]) async {
    if (_uploading) return;
    final content = (text ?? _input.text).trim();
    final attachments = List<AttachmentItem>.from(_pendingAttachments);
    if (content.isEmpty && attachments.isEmpty) return;

    _input.clear();
    if (attachments.isNotEmpty) {
      setState(() => _pendingAttachments.clear());
    }

    try {
      await ref.read(chatProvider.notifier).send(content, attachments: attachments);
    } on ApiException catch (e) {
      if (!mounted) return;
      _input.text = content;
      if (attachments.isNotEmpty) {
        setState(() => _pendingAttachments.insertAll(0, attachments));
      }
      if (e.code == 'quota_exceeded') {
        if (await showQuotaDialog(context) && mounted) {
          Navigator.of(context).push(lumiRoute<void>(const AiKeyScreen()));
        }
      } else {
        showToast(context, apiErrorText(context.l10n, e), success: false);
      }
    }
  }

  Future<void> _openAttachSheet() async {
    final l = context.l10n;
    if (_pendingAttachments.length >= _maxAttachments) {
      showToast(context, l.attachLimitReached, success: false);
      return;
    }

    final choice = await showModalBottomSheet<String>(
      context: context,
      useSafeArea: true,
      sheetAnimationStyle: const AnimationStyle(duration: Motion.sheet),
      builder: (context) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(l.attachSheetTitle, style: AppText.heading(18)),
            const SizedBox(height: 14),
            Panel(
              padding: EdgeInsets.zero,
              child: Column(
                children: [
                  _AttachOption(
                    icon: Icons.photo_library_outlined,
                    title: l.attachGallery,
                    subtitle: l.attachGalleryHint,
                    onTap: () => Navigator.of(context).pop('gallery'),
                  ),
                  const Divider(height: 1, color: AppColors.divider),
                  _AttachOption(
                    icon: Icons.photo_camera_outlined,
                    title: l.attachCamera,
                    subtitle: l.attachCameraHint,
                    onTap: () => Navigator.of(context).pop('camera'),
                  ),
                  const Divider(height: 1, color: AppColors.divider),
                  _AttachOption(
                    icon: Icons.description_outlined,
                    title: l.attachDocument,
                    subtitle: l.attachDocumentHint,
                    onTap: () => Navigator.of(context).pop('document'),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );

    if (!mounted || choice == null) return;
    if (choice == 'gallery') {
      await _pickImage(ImageSource.gallery);
    } else if (choice == 'camera') {
      await _pickImage(ImageSource.camera);
    } else if (choice == 'document') {
      await _pickDocument();
    }
  }

  Future<void> _pickImage(ImageSource source) async {
    try {
      final picked = await _imagePicker.pickImage(
        source: source,
        imageQuality: 85,
        maxWidth: 2048,
      );
      if (picked == null || !mounted) return;
      final bytes = await picked.readAsBytes();
      await _uploadAttachment(filename: picked.name, bytes: bytes, isImage: true);
    } catch (e) {
      if (mounted) showToast(context, '$e', success: false);
    }
  }

  Future<void> _pickDocument() async {
    try {
      const group = XTypeGroup(
        label: 'Documents',
        extensions: <String>['pdf', 'txt', 'md', 'csv', 'json'],
        mimeTypes: <String>[
          'application/pdf',
          'text/plain',
          'text/markdown',
          'text/csv',
          'application/json',
        ],
      );
      final picked = await openFile(acceptedTypeGroups: const <XTypeGroup>[group]);
      if (picked == null || !mounted) return;
      final bytes = await picked.readAsBytes();
      await _uploadAttachment(filename: picked.name, bytes: bytes, isImage: false);
    } catch (e) {
      if (mounted) showToast(context, '$e', success: false);
    }
  }

  Future<void> _uploadAttachment({
    required String filename,
    required Uint8List bytes,
    required bool isImage,
  }) async {
    if (_pendingAttachments.length >= _maxAttachments) {
      showToast(context, context.l10n.attachLimitReached, success: false);
      return;
    }

    setState(() => _uploading = true);
    try {
      final res = await ref.read(apiClientProvider).uploadMultipart(
        'attachments',
        filename: filename,
        bytes: bytes,
      );
      final data = res['data'] as Map<String, dynamic>? ?? res;
      final item = AttachmentItem.fromJson(data, localBytes: isImage ? bytes : null);
      if (mounted) {
        setState(() => _pendingAttachments.add(item));
      }
    } on ApiException catch (e) {
      if (mounted) showToast(context, apiErrorText(context.l10n, e), success: false);
    } finally {
      if (mounted) setState(() => _uploading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    // Only what the frame needs; the message list watches the messages itself, so a streaming
    // answer repaints the list, not the whole screen.
    final title = ref.watch(chatProvider.select((s) => s.title));
    final loading = ref.watch(chatProvider.select((s) => s.loading));
    final streaming = ref.watch(chatProvider.select((s) => s.streaming));
    final hasMessages = ref.watch(chatProvider.select((s) => s.messages.isNotEmpty));
    final conversationId = ref.watch(chatProvider.select((s) => s.conversationId));
    final user = ref.watch(sessionProvider.select((s) => s.user));

    ref.listen(chatProvider.select((s) => s.gone), (_, gone) {
      if (gone) {
        showToast(context, l.chatGone, success: false);
        ref.read(chatProvider.notifier).startNew();
      }
    });

    ref.listen(chatProvider.select((s) => s.notice), (_, notice) {
      if (notice != null && notice.isNotEmpty) {
        showToast(context, notice);
        ref.read(chatProvider.notifier).clearNotice();
      }
    });

    final empty = !hasMessages && !loading;

    return Scaffold(
      key: _scaffold,
      drawer: const HistoryDrawer(),
      drawerScrimColor: const Color(0x99050608),
      body: SafeArea(
        child: Column(
          children: [
            _Header(
              title: title ?? l.newChatTitle,
              subtitle: user == null
                  ? ''
                  : user.usesOwnKey
                  ? l.usingOwnKey
                  : l.creditsLeft(formatCredits(user.credits.remaining)),
              initial: user?.initial ?? '?',
              onMenu: () => _scaffold.currentState?.openDrawer(),
              onSettings: () => Navigator.of(context).push(lumiRoute<void>(const SettingsScreen())),
            ),
            Expanded(
              child: AnimatedSwitcher(
                duration: Motion.of(context, const Duration(milliseconds: 250)),
                child: loading
                    ? const Center(child: CircularProgressIndicator(strokeWidth: 2.5))
                    : empty
                    ? _EmptyChat(key: const ValueKey('empty'), name: user?.name ?? '')
                    : _Messages(key: ValueKey(conversationId ?? 'new')),
              ),
            ),
            if (empty)
              _Suggestions(
                onPick: (prompt) => _send(prompt),
                items: [
                  (l.suggestionTrip, l.suggestionTripPrompt),
                  (l.suggestionEmail, l.suggestionEmailPrompt),
                  (l.suggestionExplain, l.suggestionExplainPrompt),
                ],
              ),
            if (_pendingAttachments.isNotEmpty || _uploading)
              _PendingAttachmentsBar(
                attachments: _pendingAttachments,
                uploading: _uploading,
                onRemove: (id) => setState(() => _pendingAttachments.removeWhere((a) => a.id == id)),
              ),
            _Composer(
              controller: _input,
              busy: streaming,
              uploading: _uploading,
              hasAttachments: _pendingAttachments.isNotEmpty,
              onAttach: _openAttachSheet,
              onSend: () => _send(),
              onStop: () => ref.read(chatProvider.notifier).stop(),
            ),
          ],
        ),
      ),
    );
  }
}

class _Header extends StatelessWidget {
  const _Header({
    required this.title,
    required this.subtitle,
    required this.initial,
    required this.onMenu,
    required this.onSettings,
  });

  final String title;
  final String subtitle;
  final String initial;
  final VoidCallback onMenu;
  final VoidCallback onSettings;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return Container(
      height: 64,
      padding: const EdgeInsets.symmetric(horizontal: 8),
      decoration: const BoxDecoration(border: Border(bottom: BorderSide(color: AppColors.divider))),
      child: Row(
        children: [
          IconButton(tooltip: l.openHistory, onPressed: onMenu, icon: const Icon(Icons.notes_rounded)),
          Expanded(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                AnimatedSwitcher(
                  duration: Motion.of(context, const Duration(milliseconds: 220)),
                  child: Text(
                    title,
                    key: ValueKey(title),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppText.heading(16),
                  ),
                ),
                const SizedBox(height: 3),
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 6,
                      height: 6,
                      decoration: const BoxDecoration(color: AppColors.accent, shape: BoxShape.circle),
                    ),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        subtitle,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 12, color: AppColors.muted),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          Semantics(
            button: true,
            label: l.openSettings,
            child: Pressable(
              onTap: onSettings,
              scale: 0.92,
              child: InkResponse(
                onTap: onSettings,
                radius: 24,
                child: SizedBox.square(
                  dimension: 44,
                  child: Center(
                    child: CircleAvatar(
                      radius: 16,
                      backgroundColor: AppColors.border,
                      child: Text(
                        initial,
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.text),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _Messages extends ConsumerWidget {
  const _Messages({super.key});

  Future<void> _resolve(BuildContext context, WidgetRef ref, PendingActionItem action, bool approve) async {
    try {
      await ref.read(chatProvider.notifier).resolveAction(action, approve: approve);
    } on ApiException catch (e) {
      if (context.mounted) {
        showToast(context, apiErrorText(context.l10n, e), success: false);
      }
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final messages = ref.watch(chatProvider.select((s) => s.messages));
    final api = ref.read(apiClientProvider);
    // Reversed so the newest message stays at the bottom while answers stream in.
    return ListView.separated(
      reverse: true,
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 12),
      itemCount: messages.length,
      separatorBuilder: (_, _) => const SizedBox(height: 16),
      itemBuilder: (context, index) {
        final position = messages.length - 1 - index;
        return FadeSlideIn(
          key: ValueKey('m$position'),
          duration: Motion.message,
          offset: const Offset(0, 14),
          child: MessageView(
            message: messages[position],
            resolveUrl: api.resolveUrl,
            authHeaders: api.authHeaders,
            onApproveAction: (action) => _resolve(context, ref, action, true),
            onRejectAction: (action) => _resolve(context, ref, action, false),
          ),
        );
      },
    );
  }
}

class _EmptyChat extends StatelessWidget {
  const _EmptyChat({super.key, required this.name});

  final String name;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            FadeSlideIn(
              offset: const Offset(0, 30),
              child: LumiCat(size: 150, semanticLabel: l.catWaving),
            ),
            const SizedBox(height: 16),
            FadeSlideIn.step(
              2,
              child: Text(
                l.emptyChatTitle(name),
                textAlign: TextAlign.center,
                style: AppText.heading(22),
              ),
            ),
            const SizedBox(height: 8),
            FadeSlideIn.step(
              3,
              child: Text(
                l.emptyChatBody,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 15, height: 1.5, color: AppColors.muted),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Suggestions extends StatelessWidget {
  const _Suggestions({required this.items, required this.onPick});

  final List<(String, String)> items;
  final ValueChanged<String> onPick;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 50,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 10),
        itemCount: items.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, i) => FadeSlideIn(
          delay: Motion.stagger * (i + 4),
          offset: const Offset(16, 0),
          child: Pressable(
            onTap: () => onPick(items[i].$2),
            child: ActionChip(
              onPressed: () => onPick(items[i].$2),
              label: Text(items[i].$1),
              backgroundColor: AppColors.surface,
              side: const BorderSide(color: AppColors.border),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
              labelStyle: const TextStyle(fontSize: 13, color: AppColors.text),
            ),
          ),
        ),
      ),
    );
  }
}

class _AttachOption extends StatelessWidget {
  const _AttachOption({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
        child: Row(
          children: [
            TintIcon(icon: icon, color: AppColors.accent, size: 40),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w500)),
                  Text(subtitle, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded, color: AppColors.muted, size: 20),
          ],
        ),
      ),
    );
  }
}

class _PendingAttachmentsBar extends StatelessWidget {
  const _PendingAttachmentsBar({
    required this.attachments,
    required this.uploading,
    required this.onRemove,
  });

  final List<AttachmentItem> attachments;
  final bool uploading;
  final ValueChanged<String> onRemove;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return SizedBox(
      height: 68,
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
        children: [
          for (final att in attachments)
            Padding(
              padding: const EdgeInsets.only(right: 8),
              child: att.isImage && att.localBytes != null
                  ? Stack(
                      clipBehavior: Clip.none,
                      children: [
                        Container(
                          width: 56,
                          height: 56,
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: AppColors.border),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: Image.memory(att.localBytes!, fit: BoxFit.cover),
                        ),
                        Positioned(
                          top: -6,
                          right: -6,
                          child: _RemoveBadge(
                            tooltip: l.attachRemove,
                            onTap: () => onRemove(att.id),
                          ),
                        ),
                      ],
                    )
                  : Container(
                      constraints: const BoxConstraints(maxWidth: 190),
                      padding: const EdgeInsets.fromLTRB(10, 8, 6, 8),
                      decoration: BoxDecoration(
                        color: AppColors.surface,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: AppColors.border),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            att.mimeType.contains('pdf')
                                ? Icons.picture_as_pdf_outlined
                                : Icons.description_outlined,
                            size: 18,
                            color: AppColors.accent,
                          ),
                          const SizedBox(width: 8),
                          Flexible(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  att.name,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500),
                                ),
                                Text(att.sizeLabel, style: const TextStyle(fontSize: 11, color: AppColors.muted)),
                              ],
                            ),
                          ),
                          const SizedBox(width: 4),
                          IconButton(
                            tooltip: l.attachRemove,
                            visualDensity: VisualDensity.compact,
                            padding: EdgeInsets.zero,
                            constraints: const BoxConstraints.tightFor(width: 28, height: 28),
                            icon: const Icon(Icons.close_rounded, size: 16, color: AppColors.muted),
                            onPressed: () => onRemove(att.id),
                          ),
                        ],
                      ),
                    ),
            ),
          if (uploading)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14),
              decoration: BoxDecoration(
                color: AppColors.surface,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: AppColors.border),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const SizedBox.square(
                    dimension: 14,
                    child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.accent),
                  ),
                  const SizedBox(width: 8),
                  Text(l.attachUploading, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

class _RemoveBadge extends StatelessWidget {
  const _RemoveBadge({required this.tooltip, required this.onTap});

  final String tooltip;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Tooltip(
      message: tooltip,
      child: Material(
        color: AppColors.bg,
        shape: const CircleBorder(side: BorderSide(color: AppColors.border)),
        child: InkWell(
          customBorder: const CircleBorder(),
          onTap: onTap,
          child: const SizedBox.square(
            dimension: 22,
            child: Icon(Icons.close_rounded, size: 13, color: AppColors.text),
          ),
        ),
      ),
    );
  }
}

class _Composer extends StatelessWidget {
  const _Composer({
    required this.controller,
    required this.busy,
    required this.uploading,
    required this.hasAttachments,
    required this.onAttach,
    required this.onSend,
    required this.onStop,
  });

  final TextEditingController controller;
  final bool busy;
  final bool uploading;
  final bool hasAttachments;
  final VoidCallback onAttach;
  final VoidCallback onSend;
  final VoidCallback onStop;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return Padding(
      padding: const EdgeInsets.fromLTRB(12, 4, 12, 16),
      child: Container(
        padding: const EdgeInsets.fromLTRB(4, 4, 4, 4),
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(26),
          border: Border.all(color: AppColors.border),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            IconButton(
              tooltip: l.attachFile,
              onPressed: (busy || uploading) ? null : onAttach,
              icon: const Icon(Icons.add_rounded, size: 24, color: AppColors.muted),
            ),
            Expanded(
              child: TextField(
                controller: controller,
                minLines: 1,
                maxLines: 5,
                textInputAction: TextInputAction.newline,
                textCapitalization: TextCapitalization.sentences,
                style: const TextStyle(fontSize: 15),
                decoration: InputDecoration(
                  hintText: l.messageHint,
                  semanticCounterText: l.messageFieldLabel,
                  filled: false,
                  isDense: true,
                  contentPadding: const EdgeInsets.symmetric(vertical: 12),
                  border: InputBorder.none,
                  enabledBorder: InputBorder.none,
                  focusedBorder: InputBorder.none,
                ),
              ),
            ),
            const SizedBox(width: 4),
            AnimatedSwitcher(
              duration: Motion.of(context, const Duration(milliseconds: 220)),
              transitionBuilder: (child, animation) => ScaleTransition(
                scale: CurvedAnimation(parent: animation, curve: Motion.pop),
                child: RotationTransition(
                  turns: Tween(begin: -0.25, end: 0.0).animate(animation),
                  child: child,
                ),
              ),
              child: busy
                  ? _RoundButton(
                      key: const ValueKey('stop'),
                      tooltip: l.stopAnswer,
                      color: AppColors.text,
                      onTap: onStop,
                      child: Container(
                        width: 14,
                        height: 14,
                        decoration: BoxDecoration(color: AppColors.bg, borderRadius: BorderRadius.circular(3)),
                      ),
                    )
                  // Only the send button listens to typing, not the whole screen.
                  : ValueListenableBuilder<TextEditingValue>(
                      key: const ValueKey('send'),
                      valueListenable: controller,
                      builder: (context, value, _) {
                        final canSend = !uploading && (value.text.trim().isNotEmpty || hasAttachments);
                        return _RoundButton(
                          tooltip: l.send,
                          color: canSend ? AppColors.accent : AppColors.lamp,
                          onTap: canSend ? onSend : null,
                          child: const Icon(Icons.arrow_upward_rounded, color: AppColors.bg, size: 22),
                        );
                      },
                    ),
            ),
          ],
        ),
      ),
    );
  }
}

class _RoundButton extends StatelessWidget {
  const _RoundButton({super.key, required this.tooltip, required this.color, required this.onTap, required this.child});

  final String tooltip;
  final Color color;
  final VoidCallback? onTap;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Tooltip(
      message: tooltip,
      child: Pressable(
        onTap: onTap,
        scale: 0.9,
        child: Material(
          color: color,
          shape: const CircleBorder(),
          child: InkWell(
            customBorder: const CircleBorder(),
            onTap: onTap,
            child: SizedBox.square(dimension: 44, child: Center(child: child)),
          ),
        ),
      ),
    );
  }
}
