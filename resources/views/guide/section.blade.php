<section id="{{ $id }}" aria-labelledby="{{ $id }}-heading" class="scroll-mt-20">
    <ui-card>
        <h2 id="{{ $id }}-heading" class="text-lg font-semibold">{{ $heading }}</h2>
        <div class="mt-3 flex flex-col gap-3 text-sm">
            @foreach ($paragraphs as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    </ui-card>
</section>
