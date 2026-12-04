@props(['title', 'icon' => 'inbox'])

<div {{ $attributes->class(['empty']) }}>
    <span class="empty-icon"><x-icon :name="$icon" /></span>
    <p class="section-title">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="text-sm text-muted">{{ $slot }}</div>
    @endif
</div>
