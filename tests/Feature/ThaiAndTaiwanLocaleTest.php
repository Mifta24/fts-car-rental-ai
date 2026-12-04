<?php

namespace Tests\Feature;

use App\Models\Rental;
use App\Models\Vehicle;
use App\Services\Agent\ContentGuard;
use App\Services\Reservation\ReservationHandover;
use Database\Seeders\DemoRentalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThaiAndTaiwanLocaleTest extends TestCase
{
    use RefreshDatabase;

    private Rental $rental;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.local_llm' => ['base_url' => 'http://llm.test', 'api_key' => 'test-key', 'model' => 'test-model']]);

        $this->rental = Rental::create([
            'name' => 'Demo', 'slug' => 'demo', 'public_status' => 'published', 'default_locale' => 'id',
            'city' => 'Bali', 'country' => 'Indonesia', 'currency' => 'IDR', 'whatsapp' => '6281234567890', 'email' => 'hi@demo.test',
            'translations' => ['th' => ['description' => 'รถเช่าในบาหลี'], 'zh' => ['description' => '峇里島租車']],
        ]);
        $this->vehicle = $this->rental->vehicles()->create([
            'name' => 'City Car', 'slug' => 'city-car', 'base_price' => 1850000, 'seats' => 4, 'is_active' => true,
            'translations' => ['th' => ['name' => 'ซิตี้คาร์'], 'zh' => ['name' => '城市小車']],
        ]);
        $this->rental->knowledgeItems()->create([
            'category' => 'policy', 'title' => 'Deposit', 'body' => 'IDR 1.000.000.', 'is_active' => true,
            'translations' => ['th' => ['title' => 'เงินมัดจำ', 'body' => 'ร่มรื่น'], 'zh' => ['title' => '押金', 'body' => '退還']],
        ]);
    }

    public function test_every_page_renders_in_thai_and_taiwan_chinese_with_the_right_html_lang(): void
    {
        $paths = ['/demo', '/demo/vehicles', '/demo/vehicles/city-car', '/demo/services', '/demo/info', '/demo/reservation', '/demo/staff'];

        foreach ($paths as $path) {
            $this->get("{$path}?lang=th")->assertOk()->assertSee('<html lang="th">', false);
            $this->get("{$path}?lang=zh")->assertOk()->assertSee('<html lang="zh-TW">', false);
        }

        $this->get('/?lang=th')->assertOk()->assertSee('<html lang="th">', false)->assertSee(__('stage.opening.welcome', [], 'th'));
        $this->get('/?lang=zh')->assertOk()->assertSee('<html lang="zh-TW">', false)->assertSee(__('stage.opening.welcome', [], 'zh'));
    }

    public function test_admin_translations_are_shown_and_prices_are_identical_in_every_language(): void
    {
        $this->get('/demo/vehicles?lang=th')->assertSee('ซิตี้คาร์');
        $this->get('/demo/vehicles?lang=zh')->assertSee('城市小車');

        foreach (['id', 'en', 'ja', 'th', 'zh'] as $lang) {
            $this->get("/demo/vehicles/city-car?lang={$lang}")->assertOk()->assertSee('IDR 1.850.000', false);
        }
    }

    public function test_the_language_switcher_lists_all_five_languages(): void
    {
        $this->get('/demo/vehicles?lang=en')->assertOk()
            ->assertSee('?lang=th', false)->assertSee('?lang=zh', false)
            ->assertSee('ภาษาไทย')->assertSee('繁體中文');
        $this->get('/?lang=en')->assertOk()->assertSee('ภาษาไทย')->assertSee('繁體中文');
    }

    public function test_th_and_zh_language_files_mirror_the_english_keys_and_placeholders(): void
    {
        foreach (['admin', 'agent', 'booking', 'notifications', 'reservation', 'stage'] as $file) {
            $english = Arr::dot(require lang_path("en/{$file}.php"));

            foreach (['th', 'zh'] as $locale) {
                $other = Arr::dot(require lang_path("{$locale}/{$file}.php"));

                $this->assertEqualsCanonicalizing(array_keys($english), array_keys($other), "{$locale}/{$file} keys");

                foreach ($english as $key => $text) {
                    preg_match_all('/:[a-z_]+/', (string) $text, $en);
                    preg_match_all('/:[a-z_]+/', (string) $other[$key], $translated);
                    $this->assertEqualsCanonicalizing($en[0], $translated[0], "{$locale}/{$file}.{$key} placeholders");
                }
            }
        }
    }

    public function test_numbers_in_the_copy_are_the_same_in_every_language(): void
    {
        $numbers = fn (string $value) => collect(preg_match_all('/\d+(?:[.,]\d+)*/', $value, $m) ? $m[0] : [])->sort()->values()->all();

        foreach (['admin', 'agent', 'booking', 'notifications', 'reservation', 'stage'] as $file) {
            $english = Arr::dot(require lang_path("en/{$file}.php"));

            foreach (['th', 'zh'] as $locale) {
                $other = Arr::dot(require lang_path("{$locale}/{$file}.php"));

                foreach ($english as $key => $text) {
                    $this->assertSame([], array_values(array_diff($numbers((string) $text), $numbers((string) $other[$key]))), "{$locale} {$file}.{$key} numbers");
                }
            }
        }
    }

    public function test_the_seeded_rental_terms_keep_every_number_in_thai_and_chinese(): void
    {
        $this->seed(DemoRentalSeeder::class);
        $numbers = fn (string $value) => collect(preg_match_all('/\d+(?:[.,:]\d+)*/', $value, $m) ? $m[0] : [])->unique()->sort()->values()->all();

        $items = Rental::where('name', 'FTS Car Rental AI')->firstOrFail()->knowledgeItems;
        $this->assertGreaterThan(10, $items->count());

        foreach ($items as $item) {
            $this->assertNotEmpty($item->translations['th']['body'] ?? null, "{$item->title} th");
            $this->assertNotEmpty($item->translations['zh']['body'] ?? null, "{$item->title} zh");

            $en = $numbers($item->translations['en']['body']);
            // The Thai copy writes the 24-hour clock (21:00) where English says 9:00 PM; every other figure must match.
            $th = $numbers($item->translations['th']['body']);
            $zh = $numbers($item->translations['zh']['body']);

            $this->assertSame([], array_values(array_diff(array_diff($en, ['9:00']), $th)), "{$item->title} th numbers");
            $this->assertSame([], array_values(array_diff($en, $zh)), "{$item->title} zh numbers");
        }
    }

    public function test_the_ai_replies_in_the_language_the_customer_writes_in(): void
    {
        $guard = new ContentGuard;

        $this->assertSame('th', $guard->detectLocale('มีรถ 7 ที่นั่งไหมคะ', 'en'));
        $this->assertSame('zh', $guard->detectLocale('請問有七人座的車嗎', 'en'));
        $this->assertSame('zh', $guard->detectLocale('請問有哪些選擇？請告訴我名稱。', 'en'), 'Taiwanese text ending in 。 is not Japanese.');
        $this->assertSame('ja', $guard->detectLocale('部屋はありますか。', 'en'));
        $this->assertSame('ja', $guard->detectLocale('7人乗りはありますか', 'en'));
        $this->assertStringContainsString('ขออภัย', $guard->refusal('th'));
        $this->assertStringContainsString('很抱歉', $guard->refusal('zh'));
    }

    public function test_conversations_start_in_thai_and_taiwan_chinese_and_the_prompt_names_the_language(): void
    {
        $this->postJson('/demo/agent/start', ['locale' => 'th'])->assertOk()->assertJsonPath('locale', 'th');
        $token = $this->postJson('/demo/agent/start', ['locale' => 'zh'])->assertOk()->assertJsonPath('locale', 'zh')->json('customer_token');

        Http::fake(['llm.test/*' => Http::response(['choices' => [['message' => ['content' => '您好'], 'finish_reason' => 'stop']]])]);

        $this->postJson('/demo/agent/message', ['customer_token' => $token, 'message' => '你好'])->assertOk();

        Http::assertSent(function ($request) {
            $system = $request['messages'][0]['content'];
            $messages = $request['messages'];
            $last = $messages[array_key_last($messages)]['content'];

            return str_contains($system, 'Traditional Chinese for Taiwan') && str_contains($last, 'Traditional Chinese for Taiwan (繁體中文)');
        });
    }

    public function test_reservation_validation_accepts_thai_and_chinese_locales(): void
    {
        foreach (['th', 'zh'] as $locale) {
            $this->postJson('/demo/reservation/quote', ['locale' => $locale])
                ->assertStatus(422)
                ->assertJsonMissingValidationErrors('locale');
            $this->get("/demo/booking?lang={$locale}")->assertOk();
        }
    }

    public function test_handover_messages_are_localised(): void
    {
        $handover = app(ReservationHandover::class);

        $this->assertStringContainsString(rawurlencode('您好，我想與租車團隊聯繫。'), $handover->forStaff($this->rental, 'zh')['whatsapp_url']);
        $this->assertStringContainsString(rawurlencode('สวัสดีค่ะ ดิฉันต้องการพูดคุยกับทีมงานให้เช่ารถ'), $handover->forStaff($this->rental, 'th')['whatsapp_url']);
    }
}
