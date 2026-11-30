<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Rental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional cloud voice: turns one agent reply into speech (mp3) through an
 * OpenAI-compatible /audio/speech endpoint. Only for a real conversation of a
 * published rental, rate limited, capped per day and cached, so cost stays bounded.
 * When TTS is off or fails the page falls back to the customer's device voice.
 */
class AgentSpeechController extends Controller
{
    private const LOCALE_NAMES = ['id' => 'Indonesian', 'en' => 'English', 'ja' => 'Japanese', 'th' => 'Thai', 'zh' => 'Traditional Chinese (Taiwan)'];

    public function speak(Request $request, string $rentalSlug): Response
    {
        $config = config('services.tts');

        abort_unless($config['enabled'] && $config['api_key'], 404);

        $rental = Rental::where('slug', $rentalSlug)->first();
        abort_if(! $rental || ! $rental->isPublished(), 404);

        $data = $request->validate([
            'customer_token' => ['required', 'uuid'],
            'text' => ['required', 'string', 'max:4000'],
            'locale' => ['nullable', 'in:'.implode(',', array_keys(self::LOCALE_NAMES))],
        ]);

        abort_unless(Conversation::where('rental_id', $rental->id)->where('customer_token', $data['customer_token'])->exists(), 422);

        $text = $this->speakable($data['text'], (int) $config['max_chars']);
        abort_if($text === '', 422);

        $path = 'tts/'.hash('sha256', implode('|', [$config['model'], $config['voice'], $data['locale'] ?? '', $text])).'.mp3';
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            $limit = (int) $config['daily_limit'];
            $counter = 'tts-generated:'.now()->format('Y-m-d');

            if ($limit > 0 && Cache::get($counter, 0) >= $limit) {
                abort(429, 'Daily voice limit reached.');
            }

            $disk->put($path, $this->synthesize($text, $data['locale'] ?? null, $config));
            Cache::add($counter, 0, now()->endOfDay());
            Cache::increment($counter);
        }

        return response($disk->get($path), 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /** Strip markdown/links and cut at a sentence end so the voice never reads syntax or runs on. */
    private function speakable(string $text, int $max): string
    {
        $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', ' ', $text);
        $text = preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', $text);
        $text = preg_replace('~https?://\S+~u', ' ', $text);
        $text = trim(preg_replace('/\s+/u', ' ', preg_replace('/[*_`#>]+/u', '', $text)));

        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $cut = mb_substr($text, 0, $max);

        if (preg_match('/^(.*[.!?。！？])/us', $cut, $match) && mb_strlen($match[1]) > $max / 2) {
            return trim($match[1]);
        }

        return trim($cut);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function synthesize(string $text, ?string $locale, array $config): string
    {
        $payload = [
            'model' => $config['model'],
            'voice' => $config['voice'],
            'input' => $text,
            'response_format' => 'mp3',
        ];

        if (str_contains((string) $config['model'], 'gpt-4o')) {
            $payload['instructions'] = 'Speak as a warm, calm, polite car rental agent at a car rental company'.($locale ? ' in '.self::LOCALE_NAMES[$locale] : '').'.';
        }

        $response = Http::withToken($config['api_key'])
            ->timeout(20)
            ->post(rtrim($config['base_url'], '/').'/audio/speech', $payload);

        if (! $response->successful() || $response->body() === '') {
            Log::warning('Agent TTS failed', ['status' => $response->status()]);
            abort(502, 'Voice unavailable.');
        }

        return $response->body();
    }
}
