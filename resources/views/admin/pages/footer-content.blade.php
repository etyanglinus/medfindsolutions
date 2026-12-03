@extends('admin.master_layout')

@section('title')
    <title>{{ __('Footer Pages') }}</title>
@endsection

@section('admin-content')
    <div class="main-content">
        <section class="section">
            <x-admin.breadcrumb :title="__('Footer Pages')" :list="[__('Dashboard') => route('admin.dashboard'), __('Footer Pages') => '#']" />
            <div class="card">
                <div class="card-body">
                    <nav class="nav nav-pills flex-wrap mb-4" aria-label="{{ __('Footer pages') }}">
                        @foreach ($pages as $key => [$label])
                            <a class="nav-link {{ $page === $key ? 'active' : '' }}"
                                @if ($page === $key) aria-current="page" @endif
                                href="{{ route('admin.footer-pages.edit', ['page' => $key]) }}">{{ __($label) }}</a>
                        @endforeach
                    </nav>

                    @if (session('message'))
                        <div class="alert alert-success" role="status">{{ session('message') }}</div>
                    @endif

                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                        <h2 class="h4 mb-2">{{ __($pages[$page][0]) }}</h2>
                        @if ($hasDraft)
                            <a class="btn btn-outline-primary mb-2"
                                href="{{ route('admin.footer-pages.edit', ['page' => $page, 'draft' => $showDraft ? null : 1]) }}">
                                {{ $showDraft ? __('View saved content') : __('Open supplied draft') }}
                            </a>
                        @endif
                    </div>
                    @if ($showDraft)
                        <p class="text-muted">{{ __('This draft becomes public when you click Save and publish.') }}
                            @if ($page === 'disclaimer')
                                {{ __('Replace the effective date placeholder before publishing.') }}
                            @endif
                        </p>
                    @endif
                    <form method="POST" action="{{ route('admin.footer-pages.update', ['page' => $page]) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label id="footer-content-label" for="footer-page-content">{{ __('Page content') }}</label>
                            <p id="footer-paste-help" class="text-muted">
                                {{ __('Paste from Word to keep headings, bold, italics, and lists. Use the toolbar to edit the formatting.') }}
                                @if ($page === 'faq')
                                    {{ __('Put each numbered question on its own line, followed by its answer.') }}
                                @endif
                            </p>
                            <div id="footer-rich-editor" hidden>
                                <div class="footer-editor-tools" role="group" aria-label="{{ __('Text formatting') }}">
                                    <button type="button" data-command="formatBlock" data-value="p">{{ __('Paragraph') }}</button>
                                    <button type="button" data-command="formatBlock" data-value="h2">{{ __('Heading') }}</button>
                                    <button type="button" data-command="bold"><strong>{{ __('Bold') }}</strong></button>
                                    <button type="button" data-command="italic"><em>{{ __('Italic') }}</em></button>
                                    <button type="button" data-command="underline"><u>{{ __('Underline') }}</u></button>
                                    <button type="button" data-command="insertUnorderedList">{{ __('Bullets') }}</button>
                                    <button type="button" data-command="insertOrderedList">{{ __('Numbered list') }}</button>
                                    <button type="button" data-command="insertHorizontalRule">{{ __('Divider') }}</button>
                                    <button type="button" data-command="undo">{{ __('Undo') }}</button>
                                    <button type="button" data-command="redo">{{ __('Redo') }}</button>
                                </div>
                                <div id="footer-document" class="footer-editor-paper" contenteditable="true"
                                    role="textbox" aria-multiline="true" aria-required="true"
                                    aria-labelledby="footer-content-label" aria-describedby="footer-paste-help"></div>
                                <p id="footer-editor-error" class="text-danger mt-2" role="alert" hidden>{{ __('Enter page content before publishing.') }}</p>
                                <textarea id="footer-editor-initial" disabled hidden>{{ old('format') === 'rich' ? old('content') : $editorHtml }}</textarea>
                            </div>
                            <textarea id="footer-page-content" name="content" class="form-control"
                                rows="18" style="height:auto; min-height:360px" maxlength="100000"
                                aria-describedby="footer-paste-help" required>{{ old('format') === 'rich' ? $content : old('content', $content) }}</textarea>
                            @error('content') <p class="text-danger mt-2" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Save and publish') }}</button>
                        <a class="btn btn-outline-secondary" href="{{ $publicUrl }}" target="_blank" rel="noopener">{{ __('View public page') }}</a>
                    </form>
                </div>
            </div>
        </section>
    </div>
@endsection


@push('css')
    <style>
        .footer-editor-tools { display: flex; flex-wrap: wrap; gap: .35rem; padding: .65rem; background: #eef4f6; border: 1px solid #d5e1e5; border-radius: .65rem .65rem 0 0; }
        .footer-editor-tools button { background: #fff; border: 1px solid #c6d5da; border-radius: .35rem; color: #193b46; padding: .35rem .65rem; }
        .footer-editor-tools button:hover, .footer-editor-tools button:focus-visible { background: #def2ef; border-color: #4c918e; }
        .footer-editor-paper { min-height: 24rem; max-height: 68vh; overflow: auto; background: #fff; color: #19333c; border: 1px solid #d5e1e5; border-top: 0; padding: clamp(1.25rem, 4vw, 3rem); line-height: 1.7; overflow-wrap: anywhere; }
        .footer-editor-paper:focus { outline: 2px solid #469792; outline-offset: -2px; }
        .footer-editor-paper ul, .footer-editor-paper ol { padding-inline-start: 1.6rem; }
        .footer-editor-paper ul { list-style: disc; }
        .footer-editor-paper ol { list-style: decimal; }
        .footer-editor-paper td, .footer-editor-paper th { border: 1px solid #c6d5da; padding: .4rem; }
    </style>
@endpush

@push('js')
<script>
    (() => {
        const shell = document.getElementById('footer-rich-editor');
        if (!shell || typeof document.execCommand !== 'function') return;

        const editor = document.getElementById('footer-document');
        const textarea = document.getElementById('footer-page-content');
        const error = document.getElementById('footer-editor-error');
        const form = textarea.form;
        const allowed = new Set('p br div h1 h2 h3 h4 h5 h6 b strong i em u s blockquote ul ol li hr a table thead tbody tr th td'.split(' '));
        const blocked = new Set('script style iframe object embed svg math template noscript video audio img'.split(' '));

        function normalizeHtml(html) {
            const input = document.createElement('template');
            input.innerHTML = html;
            const output = document.createElement('div');

            function copy(node, target) {
                if (node.nodeType === Node.TEXT_NODE) {
                    target.append(document.createTextNode(node.data));
                    return;
                }
                if (node.nodeType !== Node.ELEMENT_NODE || blocked.has(node.localName)) return;

                let tag = node.localName;
                const wordHeading = tag === 'p' && /\bMsoHeading([1-6])\b/i.exec(node.className);
                if (wordHeading) tag = 'h' + Math.min(Number(wordHeading[1]) + 1, 6);

                const container = allowed.has(tag) ? document.createElement(tag) : target;
                if (container !== target) {
                    target.append(container);
                    if (tag === 'a') {
                        const href = (node.getAttribute('href') || '').trim();
                        try {
                            if (href && ['http:', 'https:', 'mailto:', 'tel:'].includes(new URL(href, location.href).protocol)) {
                                container.setAttribute('href', href);
                            }
                        } catch {}
                    }
                    for (const name of ['start', 'colspan', 'rowspan']) {
                        const value = node.getAttribute(name);
                        if (value && /^\d{1,5}$/.test(value)) container.setAttribute(name, value);
                    }
                }

                const styles = node.style;
                const formatting = [
                    [styles?.fontWeight === 'bold' || Number(styles?.fontWeight) >= 600, 'strong'],
                    [styles?.fontStyle === 'italic', 'em'],
                    [styles?.textDecoration?.includes('underline'), 'u'],
                ];
                let children = container;
                for (const [active, wrapper] of formatting) {
                    if (active && tag !== wrapper) {
                        const element = document.createElement(wrapper);
                        children.append(element);
                        children = element;
                    }
                }
                for (const child of node.childNodes) copy(child, children);
            }

            for (const node of input.content.childNodes) copy(node, output);
            return output.innerHTML;
        }

        const initial = document.getElementById('footer-editor-initial').value;
        editor.innerHTML = normalizeHtml(initial);
        if (!initial && textarea.value.trim()) editor.textContent = textarea.value;
        textarea.hidden = true;
        textarea.required = false;
        shell.hidden = false;
        document.getElementById('footer-content-label').removeAttribute('for');

        shell.querySelectorAll('[data-command]').forEach(button => {
            button.addEventListener('mousedown', event => event.preventDefault());
            button.addEventListener('click', () => {
                editor.focus();
                document.execCommand(button.dataset.command, false, button.dataset.value || null);
            });
        });
        editor.addEventListener('paste', event => {
            if (!event.clipboardData) return;
            event.preventDefault();
            const html = event.clipboardData.getData('text/html');
            if (html) {
                document.execCommand('insertHTML', false, normalizeHtml(html));
            } else {
                document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
            }
        });
        editor.addEventListener('drop', event => event.preventDefault());
        editor.addEventListener('input', () => { error.hidden = true; });
        form.addEventListener('submit', event => {
            if (!editor.textContent.trim()) {
                event.preventDefault();
                error.hidden = false;
                editor.focus();
                return;
            }

            textarea.value = normalizeHtml(editor.innerHTML);
            const format = document.createElement('input');
            format.type = 'hidden';
            format.name = 'format';
            format.value = 'rich';
            form.append(format);
        });
    })();
</script>
@endpush