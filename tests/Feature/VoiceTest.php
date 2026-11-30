<?php

namespace Tests\Feature;

use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VoiceTest extends TestCase
{
    use RefreshDatabase;

    private function enableTts(array $overrides = []): void
    {
        config(['services.tts' => array_merge([
            'enabled' => true, 'base_url' => 'http://tts.test/v1', 'api_key' => 'k', 'model' => 'gpt-4o-mini-tts',
            'voice' => 'nova', 'max_chars' => 600, 'daily_limit' => 400,
        ], $overrides)]);
        Storage::fake('local');
        Cache::flush();
    }

    private function token(string $locale = 'en'): string
    {
        config(['services.local_llm' => ['base_url' => 'http://llm.test', 'api_key' => 'k', 'model' => 'm']]);
        Rental::create(['name' => 'Demo', 'slug' => 'demo', 'public_status' => 'published', 'city' => 'Bali', 'country' => 'Indonesia', 'default_locale' => 'en']);

        return $this->postJson('/demo/agent/start', ['locale' => $locale])->assertOk()->json('customer_token');
    }

    public function test_chat_has_mic_voice_and_call_buttons_and_the_page_says_whether_cloud_voice_is_on(): void
    {
        $this->token();
        config(['services.tts.enabled' => false]);
        $this->get('/demo?lang=en')->assertSee('data-chat-mic', false)->assertSee('data-chat-voice', false)->assertSee('data-chat-call', false)->assertSee('data-tts-enabled="0"', false);

        config(['services.tts.enabled' => true, 'services.tts.api_key' => 'k']);
        $this->get('/demo?lang=en')->assertSee('data-tts-enabled="1"', false);
    }

    public function test_voice_labels_exist_in_every_language(): void
    {
        $this->token();
        $needles = [
            'id' => ['Bicara dengan Agen AI Rental', 'Bacakan balasan agen', 'Panggilan selesai.'],
            'en' => ['Speak to the AI Rental Agent', "Read the agent's replies", 'Call ended.'],
            'ja' => ['AIレンタルエージェントに話しかける', '音声で読み上げる', '通話を終了しました。'],
            'th' => ['พูดกับ', 'อ่านคำตอบ', 'จบการสนทนา'],
            'zh' => ['對 AI 租車助理說話', '用語音朗讀助理的回覆', '通話已結束。'],
        ];

        foreach ($needles as $lang => $list) {
            $response = $this->get("/demo?lang={$lang}")->assertOk();
            foreach ($list as $needle) {
                $this->assertTrue(
                    str_contains($response->getContent(), htmlspecialchars($needle, ENT_QUOTES)) || str_contains($response->getContent(), $needle),
                    "{$lang}: {$needle}"
                );
            }
        }
    }

    public function test_every_page_has_the_header_mic_and_voice_navigation_hooks_in_all_five_languages(): void
    {
        $this->token();
        $labels = ['en' => 'Voice navigation', 'id' => 'Navigasi suara', 'ja' => '音声ナビ', 'th' => 'นำทางด้วยเสียง', 'zh' => '語音導覽'];

        foreach ($labels as $lang => $label) {
            $response = $this->get("/demo?lang={$lang}")->assertOk()->assertSee('data-nav-mic', false)->assertSee($label);

            foreach (['home', 'vehicles', 'services', 'info', 'reservation', 'staff'] as $key) {
                $response->assertSee('data-menu-key="'.$key.'"', false);
            }
        }

        foreach (['vehicles', 'services', 'info', 'staff', 'reservation'] as $path) {
            $this->get("/demo/{$path}?lang=th")->assertOk()->assertSee('data-nav-mic', false)->assertSee('data-menu-key="vehicles"', false);
        }
    }

    public function test_the_header_mic_and_the_call_button_are_hidden_until_the_browser_proves_support(): void
    {
        $this->token();
        $html = $this->get('/demo?lang=zh')->getContent();

        $this->assertMatchesRegularExpression('/<button[^>]*data-nav-mic[^>]*\shidden/', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*data-chat-call[^>]*\shidden/', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*data-chat-voice[^>]*\shidden/', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*data-chat-mic[^>]*\shidden/', $html);
    }

    public function test_the_voice_scripts_are_part_of_the_bundle(): void
    {
        foreach (['voice', 'voice-nav', 'nav-mic'] as $file) {
            $this->assertFileExists(resource_path("js/{$file}.js"));
        }

        $this->assertStringContainsString("import './nav-mic';", file_get_contents(resource_path('js/app.js')));
    }

    public function test_voice_navigation_never_signs_submits_or_confirms_anything(): void
    {
        $navigation = file_get_contents(resource_path('js/voice-nav.js')).file_get_contents(resource_path('js/nav-mic.js'));

        // Navigation only: no spoken command may reach the booking submit, a confirmation, or the signature pad.
        foreach (['data-wizard-submit', 'data-signature', 'signature-pad', 'type="submit"', '.submit(', 'requestSubmit', 'fetch('] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $navigation, "voice navigation must not touch {$forbidden}");
        }

        $this->assertStringContainsString('[data-wizard-next]', $navigation);
    }

    public function test_cloud_voice_is_not_available_while_it_is_off(): void
    {
        $this->enableTts(['enabled' => false]);
        $token = $this->token();
        Http::fake();

        $this->postJson('/demo/agent/speech', ['customer_token' => $token, 'text' => 'Hello'])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_it_returns_mp3_strips_markdown_and_caches_the_audio(): void
    {
        $this->enableTts();
        $token = $this->token();
        Http::fake(['tts.test/*' => Http::response('MP3DATA', 200)]);

        $payload = ['customer_token' => $token, 'text' => 'Hello **dear customer**, see [the car](https://example.com/x) https://example.com/y', 'locale' => 'th'];
        $first = $this->postJson('/demo/agent/speech', $payload)->assertOk();
        $this->assertSame('audio/mpeg', $first->headers->get('Content-Type'));
        $this->assertSame('MP3DATA', $first->getContent());
        $this->postJson('/demo/agent/speech', $payload)->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'http://tts.test/v1/audio/speech'
                && $request['input'] === 'Hello dear customer, see the car'
                && $request['voice'] === 'nova'
                && str_contains($request['instructions'], 'Thai')
                && str_contains($request['instructions'], 'car rental');
        });
    }

    public function test_it_needs_a_real_conversation_of_a_published_rental(): void
    {
        $this->enableTts();
        $this->token();
        Rental::create(['name' => 'Draft', 'slug' => 'draft']);
        Http::fake();

        $this->postJson('/demo/agent/speech', ['customer_token' => (string) Str::uuid(), 'text' => 'Hi'])->assertStatus(422);
        $this->postJson('/demo/agent/speech', ['text' => 'Hi'])->assertStatus(422);
        $this->postJson('/draft/agent/speech', ['customer_token' => (string) Str::uuid(), 'text' => 'Hi'])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_long_text_is_cut_at_a_sentence_and_the_daily_cap_stops_new_audio(): void
    {
        $this->enableTts(['max_chars' => 60, 'daily_limit' => 1]);
        $token = $this->token();
        Http::fake(['tts.test/*' => Http::response('MP3', 200)]);

        $text = 'This is the first sentence of the answer. This second sentence is much longer and will be cut away.';
        $this->postJson('/demo/agent/speech', ['customer_token' => $token, 'text' => $text])->assertOk();
        Http::assertSent(fn (Request $r) => $r['input'] === 'This is the first sentence of the answer.');

        $this->postJson('/demo/agent/speech', ['customer_token' => $token, 'text' => 'Another reply today.'])->assertStatus(429);
        Http::assertSentCount(1);
    }

    public function test_a_provider_failure_is_a_502_so_the_page_falls_back_to_the_device_voice(): void
    {
        $this->enableTts();
        $token = $this->token();
        Http::fake(['tts.test/*' => Http::response('nope', 500)]);

        $this->postJson('/demo/agent/speech', ['customer_token' => $token, 'text' => 'Hello'])->assertStatus(502);
    }

    public function test_the_example_env_ships_cloud_voice_off_with_an_empty_key(): void
    {
        $env = file_get_contents(base_path('.env.example'));

        $this->assertMatchesRegularExpression('/^TTS_ENABLED=false$/m', $env);
        $this->assertMatchesRegularExpression('/^TTS_API_KEY=$/m', $env);
    }
}
