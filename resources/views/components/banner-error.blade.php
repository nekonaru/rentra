@if ($errors->any())
    <div {{ $attributes->merge(['class' => 'rounded-xl bg-red-50 border border-red-100 text-red-700 dark:text-red-400 text-sm px-4 py-3', 'role' => 'alert']) }}>
        <ul class="list-disc list-inside space-y-1">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
