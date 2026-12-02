<ui-widget title="{{ $title }}" icon="{{ $icon }}">
    @if ($posts->isEmpty())
        <ui-description class="px-4 py-6" text="{{ $empty }}"></ui-description>
    @else
        <ul class="divide-y divide-gray-200 dark:divide-gray-800">
            @foreach ($posts as $post)
                <li class="flex items-center justify-between gap-4 px-4 py-2 text-sm">
                    <a href="{{ $post->editUrl() }}" class="truncate hover:underline">{{ $post->value('title') }}</a>
                    @if ($post->date())
                        <time datetime="{{ $post->date()->toIso8601String() }}" class="shrink-0 text-gray-600 dark:text-gray-400">{{ $post->date()->format('j M Y') }}</time>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</ui-widget>
