<ui-card class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <ui-heading size="xl" text="{{ $firstName ? __('Welcome, :name', ['name' => $firstName]) : __('Welcome') }}"></ui-heading>
            <ui-description class="mt-1" text="{{ $siteName }}"></ui-description>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <ui-button href="{{ $guideUrl }}" text="{{ __('Editor\'s guide') }}" icon="content-book-open"></ui-button>
            @if ($createUrl)
                <ui-button href="{{ $createUrl }}" text="{{ __('Write a post') }}" icon="plus" variant="primary"></ui-button>
            @endif
        </div>
    </div>

    <ol class="grid gap-4 sm:grid-cols-3">
        <li>
            <ui-heading size="sm" text="{{ __('1. Write a post') }}"></ui-heading>
            <ui-description class="mt-1" text="{{ __('Give it a title and a standfirst, then write. Pick a category in the sidebar.') }}"></ui-description>
        </li>
        <li>
            <ui-heading size="sm" text="{{ __('2. Add an image') }}"></ui-heading>
            <ui-description class="mt-1" text="{{ __('Add a featured image, and describe it for people who cannot see it.') }}"></ui-description>
        </li>
        <li>
            <ui-heading size="sm" text="{{ __('3. Publish or schedule it') }}"></ui-heading>
            <ui-description class="mt-1" text="{{ __('Set Publish on to a future date to schedule it, then save it as published.') }}"></ui-description>
        </li>
    </ol>
</ui-card>
