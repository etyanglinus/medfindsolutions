@props(['heading', 'type'])

<div class="mf-information">
    <header class="mf-information__hero {{ in_array($type, ['about-us', 'faq'], true) ? 'mf-information__hero--clinic' : '' }}">
        <div class="container mf-information__intro">
            <nav aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('home') }}">{{ __('Home') }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $heading }}</span>
            </nav>
            <h1>{{ $heading }}</h1>
        </div>
    </header>

    <div class="container">
        <div class="mf-information__layout">
            <article class="mf-information__article" aria-label="{{ $heading }}">
                {{ $slot }}
            </article>
            <aside class="mf-information__sidebar">
                <nav class="mf-information__panel" aria-label="{{ __('On this page') }}" data-section-nav hidden>
                    <h2>{{ __('On this page') }}</h2>
                    <ul></ul>
                </nav>
                <nav class="mf-information__panel" aria-label="{{ __('Related pages') }}">
                    <h2>{{ __('Related pages') }}</h2>
                    <ul>
                        @foreach ([
                            'about-us' => [__('About Us'), url('about-us')],
                            'privacy-policy' => [__('Privacy Policy'), route('website.privacy-policy')],
                            'terms-condition' => [__('Terms & Conditions'), route('website.termsCondition')],
                            'faq' => [__('FAQ'), route('website.faq')],
                            'disclaimer' => [__('Disclaimer'), route('website.page', ['slug' => 'disclaimer'])],
                        ] as $key => [$label, $url])
                            @if ($key !== $type)
                                <li><a href="{{ $url }}">{{ $label }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </nav>
            </aside>
        </div>
    </div>
</div>

<style>
    .mf-information { background: #eff6f6; color: #13313b; padding-bottom: clamp(3rem, 7vw, 6rem); }
    .mf-information__hero {
        --mf-information-photo: url('{{ asset('uploads/website-images/medfind-pages-policy.webp') }}');
        background: linear-gradient(90deg, #082c36 5%, rgba(8, 44, 54, .94) 32%, rgba(8, 44, 54, .46) 68%, rgba(8, 44, 54, .16)),
            var(--mf-information-photo) center 23% / cover;
        color: #fff;
        padding: clamp(3rem, 8vw, 6.6rem) 0 clamp(4rem, 9vw, 7.7rem);
    }
    .mf-information__hero--clinic { --mf-information-photo: url('{{ asset('uploads/website-images/medfind-pages-clinic.webp') }}'); }
    .mf-information__intro nav { display: flex; flex-wrap: wrap; gap: .55rem; font-size: .9rem; color: #e0f7f2; }
    .mf-information__intro nav a { color: inherit; text-decoration: underline; }
    .mf-information__intro h1 { color: #fff; font-size: clamp(2.2rem, 5vw, 4rem); line-height: 1.08; margin: .65rem 0 0; max-width: 14ch; }
    .mf-information__layout { display: grid; grid-template-columns: minmax(0, 1fr) 17rem; gap: 1.5rem; align-items: start; margin-top: -2rem; position: relative; }
    .mf-information__article, .mf-information__panel { background: #fff; border: 1px solid #d9e8e9; border-radius: 1rem; }
    .mf-information__article { font-size: 1.02rem; line-height: 1.75; overflow-wrap: anywhere; padding: clamp(1.25rem, 4vw, 3rem); }
    .mf-information__article > :last-child, .mf-information__answer > :last-child { margin-bottom: 0; }
    .mf-information__article h2, .mf-information__article h3 { color: #13313b; margin: 1.65rem 0 .65rem; scroll-margin-top: 7rem; }
    .mf-information__article h2:first-child, .mf-information__article h3:first-child { margin-top: 0; }
    .mf-information__article h2 { font-size: clamp(1.4rem, 3vw, 1.75rem); }
    .mf-information__article h3 { font-size: 1.15rem; }
    .mf-information__article figure { margin: 0 0 1.5rem; }
    .mf-information__article figure img { width: 100%; border-radius: .8rem; }
    .mf-information__article hr { margin: 2rem 0; border-color: #cbdfe0; }
    .mf-information__article table { display: block; overflow-x: auto; margin-bottom: 1rem; }
    .mf-information__article th, .mf-information__article td { border: 1px solid #d4e5e6; padding: .55rem .8rem; }
    .mf-information__article th { background: #eff7f6; }
    .mf-information__article p { color: #324c53; margin-bottom: .85rem; }
    .mf-information__article ul, .mf-information__article ol { padding-inline-start: 1.5rem; margin-bottom: 1rem; }
    .mf-information__article ul { list-style: disc; }
    .mf-information__article ol { list-style: decimal; }
    .mf-information__article a, .mf-information__panel a { color: #0b6264; text-decoration: underline; text-underline-offset: .17em; }
    .mf-information__article details { border: 1px solid #dae8e8; border-radius: .65rem; margin-bottom: .7rem; }
    .mf-information__article details[open] { background: #f4f9f9; border-color: #aad2d0; }
    .mf-information__article summary { cursor: pointer; font-weight: 700; padding: .9rem 1.05rem; }
    .mf-information__article summary::marker { color: #157b78; }
    .mf-information__answer { padding: 0 1.05rem 1rem; }
    .mf-information__sidebar { display: grid; gap: .9rem; }
    .mf-information__panel { padding: 1.15rem; }
    .mf-information__panel h2 { font-size: 1rem; margin: 0 0 .7rem; }
    .mf-information__panel ul { list-style: none; margin: 0; padding: 0; display: grid; gap: .5rem; }
    .mf-information__panel a { font-size: .9rem; display: inline-block; }
    @media (max-width: 991.98px) {
        .mf-information__layout { grid-template-columns: minmax(0, 1fr); }
        .mf-information__sidebar { grid-row: 1; grid-template-columns: repeat(auto-fit, minmax(min(13rem, 100%), 1fr)); }
        .mf-information__panel[data-section-nav] ul { max-height: 12rem; overflow: auto; }
    }
    @media (max-width: 575.98px) {
        .mf-information__hero {
            background-position: 64% 20%;
            background-image: linear-gradient(90deg, #082c36, rgba(8, 44, 54, .85) 60%, rgba(8, 44, 54, .47)),
                var(--mf-information-photo);
        }
    }
    @media (prefers-reduced-motion: no-preference) {
        .mf-information__intro, .mf-information__article { animation: mf-information-in .45s ease-out both; }
        .mf-information__article details[open] > .mf-information__answer { animation: mf-information-in .2s ease-out both; }
    }
    @keyframes mf-information-in {
        from { opacity: .65; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<script>
    (() => {
        const page = document.querySelector('.mf-information');
        const navigation = page.querySelector('[data-section-nav]');
        const headings = page.querySelectorAll('.mf-information__article h2, .mf-information__article summary');
        if (headings.length < 2) return;
        const list = navigation.querySelector('ul');
        headings.forEach((heading, index) => {
            heading.id ||= 'page-section-' + (index + 1);
            const link = document.createElement('a');
            link.href = '#' + heading.id;
            link.textContent = heading.textContent.trim();
            const item = document.createElement('li');
            item.append(link);
            list.append(item);
        });
        navigation.hidden = false;
    })();
</script>
