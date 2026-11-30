{{-- The AI agent "speaking" a short line for the scene, set as plain text. $text comes from stored rental data. --}}
<div class="narrator" data-narrator data-key="{{ $key }}" data-lang="{{ ['id' => 'id-ID', 'en' => 'en-US', 'ja' => 'ja-JP', 'th' => 'th-TH', 'zh' => 'zh-TW'][$locale] }}" data-voice-preference="male" data-stop-label="{{ $narration['stop'] }}" data-listen-label="{{ $narration['listen'] }}">
    <div class="narrator-bubble">
        <p class="narrator-name">
            {{ $labels['chat_heading'] }}
            <span class="narrator-wave" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </p>
        <p class="sr-only" data-narrator-sr>{{ $text }}</p>
        <p class="narrator-text" data-narrator-text data-text="{{ $text }}" aria-hidden="true">{{ $text }}</p>
        <div class="narrator-actions">
            <button type="button" data-narrator-listen hidden>{{ $narration['listen'] }}</button>
            <button type="button" data-narrator-skip>{{ $narration['skip'] }}</button>
        </div>
    </div>
</div>
