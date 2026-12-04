@props(['id', 'label', 'button' => 'Salin'])

<div {{ $attributes->class(['code-block']) }}>
    <div class="code-head">
        <span>{{ $label }}</span>
        <button type="button" class="btn btn-quiet btn-sm" data-copy="{{ $id }}"><x-icon name="copy" class="size-3.5" />{{ $button }}</button>
    </div>
    <pre class="code"><code id="{{ $id }}">{{ $slot }}</code></pre>
</div>
