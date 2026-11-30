<?php

namespace App\Http\Controllers\Console;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\ToolPolicy;
use App\Services\Agent\ToolRegistry;
use App\Services\Agent\Tools\GenerateImageTool;
use App\Services\Agent\Tools\WebSearchTool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Manages per-role agent tool permissions and optional Web Search credentials. */
class ToolController extends Controller
{
    public function index(ToolRegistry $registry, GenerateImageTool $imageGenTool): Response
    {
        $settings = AppSetting::current();
        $savedKey = is_string($settings->web_search_api_key) ? trim($settings->web_search_api_key) : '';
        $savedImgKey = is_string($settings->image_gen_api_key) ? trim($settings->image_gen_api_key) : '';

        $policies = ToolPolicy::query()->get()->keyBy(fn (ToolPolicy $p): string => "{$p->tool_name}:{$p->role}");

        $tools = [];
        foreach ($registry->all() as $tool) {
            $name = $tool->name();
            $userPolicy = $policies->get("{$name}:".Role::User->value);
            $adminPolicy = $policies->get("{$name}:".Role::Superadmin->value);

            $userMode = $userPolicy !== null
                ? ($userPolicy->is_enabled ? $userPolicy->mode : ToolPolicy::MODE_DISABLED)
                : $tool->defaultMode(Role::User);
            $adminMode = $adminPolicy !== null
                ? ($adminPolicy->is_enabled ? $adminPolicy->mode : ToolPolicy::MODE_DISABLED)
                : $tool->defaultMode(Role::Superadmin);

            $tools[] = [
                'name' => $name,
                'label' => $tool->label(),
                'description' => $tool->description(),
                'available' => $tool->isAvailable(),
                'user_mode' => $userMode,
                'superadmin_mode' => $adminMode,
                'default_user_mode' => $tool->defaultMode(Role::User),
                'default_superadmin_mode' => $tool->defaultMode(Role::Superadmin),
            ];
        }

        return Inertia::render('console/tools', [
            'tools' => $tools,
            'webSearch' => [
                'enabled' => $settings->web_search_enabled,
                'driver' => $settings->web_search_driver ?: 'tavily',
                'has_key' => $savedKey !== '',
                'key_last4' => $savedKey !== '' ? substr($savedKey, -4) : null,
            ],
            'imageGen' => [
                'enabled' => $settings->image_gen_enabled,
                'driver' => $settings->image_gen_driver ?: GenerateImageTool::DRIVER_OPENROUTER,
                'model' => $settings->image_gen_model ?: 'google/gemini-2.5-flash-image-preview',
                'account_id' => $settings->image_gen_account_id ?: '',
                'credits' => $settings->image_gen_credits,
                'has_key' => $savedImgKey !== '',
                'key_last4' => $savedImgKey !== '' ? substr($savedImgKey, -4) : null,
                'has_openrouter_provider' => $imageGenTool->hasActiveOpenRouterProvider(),
            ],
        ]);
    }

    public function updatePolicy(Request $request, string $tool, ToolRegistry $registry): RedirectResponse
    {
        abort_if($registry->find($tool) === null, 404);

        $data = $request->validate([
            'user_mode' => ['required', 'string', Rule::in(ToolPolicy::MODES)],
            'superadmin_mode' => ['required', 'string', Rule::in(ToolPolicy::MODES)],
        ]);

        foreach ([
            Role::User->value => $data['user_mode'],
            Role::Superadmin->value => $data['superadmin_mode'],
        ] as $role => $mode) {
            ToolPolicy::query()->updateOrCreate(
                ['tool_name' => $tool, 'role' => $role],
                [
                    'mode' => $mode,
                    'is_enabled' => $mode !== ToolPolicy::MODE_DISABLED,
                ],
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Izin tool {$tool} disimpan."]);

        return back();
    }

    public function updateWebSearch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'driver' => ['required', 'string', Rule::in(['tavily', 'brave'])],
            'api_key' => ['nullable', 'string', 'max:300'],
            'clear_key' => ['sometimes', 'boolean'],
        ]);

        $settings = AppSetting::current();
        $clearKey = (bool) ($data['clear_key'] ?? false);
        $incomingKey = is_string($data['api_key'] ?? null) ? trim($data['api_key']) : '';
        $existingKey = is_string($settings->web_search_api_key) ? trim($settings->web_search_api_key) : '';

        $nextKey = $clearKey ? null : ($incomingKey !== '' ? $incomingKey : ($existingKey !== '' ? $existingKey : null));
        $enabled = $clearKey ? false : (bool) $data['enabled'];

        if ($enabled && $nextKey === null) {
            return back()->withErrors([
                'api_key' => 'Masukkan API key terlebih dahulu untuk mengaktifkan Web Search.',
            ]);
        }

        $settings->update([
            'web_search_driver' => $data['driver'],
            'web_search_api_key' => $nextKey,
            'web_search_enabled' => $enabled,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan Web Search disimpan.']);

        return back();
    }

    public function testWebSearch(Request $request, WebSearchTool $webSearch): RedirectResponse
    {
        $data = $request->validate([
            'driver' => ['nullable', 'string', Rule::in(['tavily', 'brave'])],
            'api_key' => ['nullable', 'string', 'max:300'],
        ]);

        $settings = AppSetting::current();
        $driver = $data['driver'] ?? ($settings->web_search_driver ?: 'tavily');
        $incomingKey = is_string($data['api_key'] ?? null) ? trim($data['api_key']) : '';
        $apiKey = $incomingKey !== '' ? $incomingKey : trim((string) $settings->web_search_api_key);

        $result = $webSearch->testConnection($driver, $apiKey);

        Inertia::flash('toast', [
            'type' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);

        return back();
    }

    public function updateImageGen(Request $request, GenerateImageTool $imageGenTool): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'driver' => ['required', 'string', Rule::in(GenerateImageTool::DRIVERS)],
            'model' => ['required', 'string', 'max:160'],
            'account_id' => ['nullable', 'string', 'max:120'],
            'api_key' => ['nullable', 'string', 'max:300'],
            'credits' => ['required', 'numeric', 'min:0', 'max:1000'],
            'clear_key' => ['sometimes', 'boolean'],
        ]);

        $settings = AppSetting::current();
        $clearKey = (bool) ($data['clear_key'] ?? false);
        $driver = (string) $data['driver'];
        $model = trim((string) $data['model']);
        $accountId = is_string($data['account_id'] ?? null) ? trim($data['account_id']) : '';
        $incomingKey = is_string($data['api_key'] ?? null) ? trim($data['api_key']) : '';
        $existingKey = is_string($settings->image_gen_api_key) ? trim($settings->image_gen_api_key) : '';

        $nextKey = $clearKey ? null : ($incomingKey !== '' ? $incomingKey : ($existingKey !== '' ? $existingKey : null));
        $enabled = $clearKey && ! ($driver === GenerateImageTool::DRIVER_OPENROUTER && $imageGenTool->hasActiveOpenRouterProvider())
            ? false
            : (bool) $data['enabled'];

        if ($enabled) {
            if ($driver === GenerateImageTool::DRIVER_CLOUDFLARE) {
                if ($accountId === '') {
                    return back()->withErrors([
                        'account_id' => 'Masukkan Cloudflare Account ID untuk mengaktifkan Workers AI.',
                    ]);
                }
                if ($nextKey === null) {
                    return back()->withErrors([
                        'api_key' => 'Masukkan API token Cloudflare terlebih dahulu.',
                    ]);
                }
            } elseif ($nextKey === null && ! $imageGenTool->hasActiveOpenRouterProvider()) {
                return back()->withErrors([
                    'api_key' => 'Masukkan API key OpenRouter atau aktifkan provider OpenRouter di menu Provider AI.',
                ]);
            }
        }

        $settings->update([
            'image_gen_enabled' => $enabled,
            'image_gen_driver' => $driver,
            'image_gen_model' => $model,
            'image_gen_account_id' => $accountId !== '' ? $accountId : null,
            'image_gen_api_key' => $nextKey,
            'image_gen_credits' => round((float) $data['credits'], 2),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan Generate Gambar disimpan.']);

        return back();
    }

    public function testImageGen(Request $request, GenerateImageTool $imageGenTool): RedirectResponse
    {
        $data = $request->validate([
            'driver' => ['nullable', 'string', Rule::in(GenerateImageTool::DRIVERS)],
            'model' => ['nullable', 'string', 'max:160'],
            'account_id' => ['nullable', 'string', 'max:120'],
            'api_key' => ['nullable', 'string', 'max:300'],
        ]);

        $settings = AppSetting::current();
        $driver = (string) ($data['driver'] ?? ($settings->image_gen_driver ?: GenerateImageTool::DRIVER_OPENROUTER));
        $model = trim((string) ($data['model'] ?? ($settings->image_gen_model ?: '')));
        $incomingAccount = is_string($data['account_id'] ?? null) ? trim($data['account_id']) : '';
        $accountId = $incomingAccount !== '' ? $incomingAccount : trim((string) ($settings->image_gen_account_id ?? ''));
        $incomingKey = is_string($data['api_key'] ?? null) ? trim($data['api_key']) : '';
        $apiKey = $incomingKey !== '' ? $incomingKey : trim((string) ($settings->image_gen_api_key ?? ''));

        $result = $imageGenTool->testConnection($driver, $model, $apiKey, $accountId);

        Inertia::flash('toast', [
            'type' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);

        return back();
    }
}
