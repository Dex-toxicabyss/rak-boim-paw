@if ($errors->any())
    <div role="alert" tabindex="-1" data-validation-summary
        {{ $attributes->merge(['class' => 't-toast mb-5 rounded-2xl border border-danger/25 bg-red-50/85 px-4 py-3 text-sm text-danger-ink']) }}>
        <h2 class="font-semibold">Please check the following fields</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($errors->getMessages() as $field => $messages)
                @foreach ($messages as $message)
                    <li data-field-error="{{ $field }}"><span>{{ $message }}</span></li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
