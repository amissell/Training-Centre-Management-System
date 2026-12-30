@props(['name', 'label', 'options', 'value' => null, 'placeholder' => 'Choisir une option', 'required' => false, 'id' => null])

@php($fieldId = $id ?? $name)

<div {{ $attributes->only('class') }}>
    <label for="{{ $fieldId }}" class="mb-1.5 block text-sm font-medium text-slate-700">
        {{ $label }}
        @if ($required)
            <span class="text-rose-600" aria-hidden="true">*</span>
            <span class="sr-only">Obligatoire</span>
        @endif
    </label>
    <select
        id="{{ $fieldId }}"
        name="{{ $name }}"
        @if ($required) required @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror
        {{ $attributes->except('class')->class(['block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10', 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/10' => $errors->has($name)]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="mt-1.5 text-sm text-rose-700" id="{{ $fieldId }}-error">{{ $message }}</p>
    @enderror
</div>
