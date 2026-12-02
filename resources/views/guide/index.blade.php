@extends('statamic::layout')
@section('title', $title)

@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <ui-heading size="2xl" text="{{ $title }}"></ui-heading>
                <ui-description class="mt-1" text="{{ __('How to write, publish and look after the blog.') }}"></ui-description>
            </div>
            @if ($createUrl)
                <ui-button href="{{ $createUrl }}" text="{{ __('Write a post') }}" icon="plus" variant="primary"></ui-button>
            @endif
        </header>

        <nav aria-label="{{ __('On this page') }}">
            <ui-card>
                <ui-heading size="sm" text="{{ __('On this page') }}"></ui-heading>
                <ul class="mt-2 flex flex-col gap-1 text-sm">
                    @foreach ($sections = [
                        'writing' => __('Writing a post'),
                        'images' => __('Images and descriptions'),
                        'headings' => __('Headings and the table of contents'),
                        'categories' => __('Categories and tags'),
                        'authors' => __('Authors'),
                        'scheduling' => __('Publishing and scheduling'),
                        'sharing' => __('Search and sharing'),
                    ] as $id => $heading)
                        <li><a class="underline" href="#{{ $id }}">{{ $heading }}</a></li>
                    @endforeach
                </ul>
            </ui-card>
        </nav>

        @include('alt-blog::guide.section', ['id' => 'writing', 'heading' => $sections['writing'], 'paragraphs' => [
            __('Go to Posts and choose Write a post. Give the post a clear title, then a standfirst: one or two sentences that sum it up. The standfirst shows under the title, in lists of posts and when the post is shared.'),
            __('Write the post in the main box. Use the plus button to add an image, a video, a pull quote, a button or a newsletter sign-up. Pick one category in the sidebar before you save.'),
        ]])

        @include('alt-blog::guide.section', ['id' => 'images', 'heading' => $sections['images'], 'paragraphs' => [
            __('Every image needs a short description for people who cannot see it. Say what the image shows and why it is there, in a sentence. Leave out "image of".'),
            __('If an image is only there to look nice and adds nothing to the post, tick "It is decorative" instead. Screen readers then skip it.'),
            __('The featured image is cropped for the top of the post and for link previews. Set a focal point on the image so the important part stays in the frame.'),
        ]])

        @include('alt-blog::guide.section', ['id' => 'headings', 'heading' => $sections['headings'], 'paragraphs' => [
            __('Break long posts up with headings. Use the largest heading for the main sections and the smaller ones inside them, in order. Do not pick a heading for its size alone.'),
            __('For long posts, turn on "Show a table of contents" in the sidebar. It lists the headings beside the post so readers can jump to the part they need.'),
        ]])

        @include('alt-blog::guide.section', ['id' => 'categories', 'heading' => $sections['categories'], 'paragraphs' => [
            __('Each post has one category, the subject it fits best. Readers use categories to browse the blog.'),
            __('Tags are optional and a post can have several. Pick a suggested tag where one fits rather than making a near copy, so posts on the same subject stay together. A tag page is kept out of search results until it has a few posts.'),
            __('The posts shown as related at the end of a post come from the same category and shared tags. To choose them yourself, pick them under Related posts.'),
        ]])

        @include('alt-blog::guide.section', ['id' => 'authors', 'heading' => $sections['authors'], 'paragraphs' => [
            __('Add the people who write for the blog under Authors. Guest writers do not need an account.'),
            __('Link an author to their control panel account and their new posts are filled in with them as the author.'),
        ]])

        @include('alt-blog::guide.section', ['id' => 'scheduling', 'heading' => $sections['scheduling'], 'paragraphs' => [
            __('To publish now, leave Publish on as today and save the post as published.'),
            __('To schedule a post, set Publish on to a future date and time and save it as published. It stays hidden until then and goes live on its own. Scheduled posts are listed on the dashboard.'),
            __('Save a post without publishing to keep it as a draft. Drafts are listed on the dashboard too.'),
        ]])

        @include('alt-blog::guide.section', ['id' => 'sharing', 'heading' => $sections['sharing'], 'paragraphs' => [
            __('Search engines and link previews use the title, the standfirst and the featured image. You only need the Search and sharing tab to say something different there.'),
            __('New posts are added to the site\'s feed, which feed readers and email newsletter tools can follow.'),
        ]])

        @if ($helpUrl || $supportUrl)
            <ui-card>
                <ui-heading size="lg" text="{{ __('Need a hand?') }}"></ui-heading>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($helpUrl)
                        <ui-button href="{{ $helpUrl }}" text="{{ __('Help') }}"></ui-button>
                    @endif
                    @if ($supportUrl)
                        <ui-button href="{{ $supportUrl }}" text="{{ __('Contact support') }}"></ui-button>
                    @endif
                </div>
            </ui-card>
        @endif
    </div>
@endsection
