@extends('layouts.admin')
@section('title', $title)
@section('heading', $title)
@section('content')
<form method="POST" action="{{ $item->exists ? route('admin.'.$resource.'.update',$item) : route('admin.'.$resource.'.store') }}" class="max-w-4xl">@csrf @if($item->exists) @method('PUT') @endif
<x-admin.card><div class="grid gap-5 p-5 sm:grid-cols-2">@foreach($fields as $field=>$label)<div class="{{ in_array($field,['address','notes','biography','description']) ? 'sm:col-span-2' : '' }}">
@if($field==='status') <x-admin.select :name="$field" :label="$label" :options="collect($statuses)->mapWithKeys(fn (string $status) => [$status => match ($status) { 'active' => 'Actif', 'inactive' => 'Inactif', 'archived' => 'Archivé', 'planned' => 'Prévu', 'completed' => 'Terminé', 'cancelled' => 'Annulé', default => ucfirst($status) }])->all()" :value="old($field,$item->$field ?: ($statuses[0] ?? ''))"/>
@elseif(isset($options[$field])) <x-admin.select :name="$field" :label="$label" :options="$options[$field]" :value="old($field,$item->$field)"/>
@elseif(in_array($field,['address','notes','biography','description'])) <label class="mb-1.5 block text-sm font-medium text-slate-700" for="{{ $field }}">{{ $label }}</label><textarea id="{{ $field }}" name="{{ $field }}" rows="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">{{ old($field,$item->$field) }}</textarea>@error($field)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
@else <x-admin.input :name="$field" :label="$label" :type="str_contains($field,'date') ? 'date' : (in_array($field,['capacity','duration_hours','default_price']) ? 'number' : 'text')" :step="$field==='default_price' ? '0.01' : null" :min="in_array($field,['capacity','duration_hours']) ? 1 : null" :value="old($field,$item->$field)"/> @endif</div>@endforeach</div><div class="flex justify-end gap-3 border-t border-slate-100 p-5"><a href="{{ route('admin.'.$resource.'.index') }}"><x-admin.button variant="secondary">Annuler</x-admin.button></a><x-admin.button type="submit">Enregistrer</x-admin.button></div></x-admin.card></form>
@endsection
