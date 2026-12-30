@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'autocomplete' => null, 'id' => null])

@php($fieldId = $id ?? $name)

<div {{ $attributes->only('class') }}>
    <label for="{{ $fieldId }}" class="mb-1.5 block text-sm font-medium text-slate-700">
        {{ $label }}
        @if ($required)
            <span class="text-rose-600" aria-hidden="true">*</span>
            <span class="sr-only">Obligatoire</span>
        @endif
    </label>
    <input
        id="{{ $fieldId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if ($required) required @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror
        {{ $attributes->except('class')->class(['block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10', 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/10' => $errors->has($name)]) }}
    >
    @error($name)
        <p class="mt-1.5 text-sm text-rose-700" id="{{ $fieldId }}-error">{{ $message }}</p>
    @enderror
</div>
