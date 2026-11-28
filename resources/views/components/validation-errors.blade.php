@if ($errors->any())
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-red-200 bg-red-50 p-3']) }} role="alert">
        <div class="flex items-center gap-2 text-sm font-semibold text-red-700">
            <i class="ri-error-warning-line"></i>
            {{ __('Whoops! Something went wrong.') }}
        </div>

        <ul class="mt-2 list-inside list-disc text-[13px] text-red-600">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
