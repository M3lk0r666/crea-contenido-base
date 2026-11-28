<div class="font-medium text-gray-900">{{ $usuario->name }}</div>
@if ($usuario->is(auth()->user()))
    <div class="text-xs text-blue-600">Eres tú</div>
@endif
