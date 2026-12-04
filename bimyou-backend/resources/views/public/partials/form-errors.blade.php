@if ($errors->any())
    <div role="alert" class="mb-5 rounded-[14px] border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <p class="font-bold">{{ __('Please fix the following:') }}</p>
        <ul class="mt-1 list-disc space-y-0.5 ps-5">
            @foreach (array_unique($errors->all()) as $message)
                <li>{{ __($message) }}</li>
            @endforeach
        </ul>
    </div>
@endif
