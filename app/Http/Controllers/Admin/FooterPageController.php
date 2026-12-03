<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AboutUsPage;
use App\Models\AboutUsPageTranslation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Faq\app\Models\Faq;
use Modules\Language\app\Models\Language;
use Modules\PageBuilder\app\Models\CustomizeablePage;

class FooterPageController extends Controller
{
    public const FAQ_SLUG = 'footer-faq-content';

    private const PAGES = [
        'about-us' => ['About Us', 'about-us'],
        'faq' => ['FAQ', 'faq'],
        'privacy-policy' => ['Privacy Policy', 'privacy-policy'],
        'terms-condition' => ['Terms & Conditions', 'terms-contidions'],
        'disclaimer' => ['Disclaimer', 'disclaimer'],
    ];

    public function edit(Request $request, string $page = 'about-us'): View
    {
        $this->authorizePage($request, $page);
        $languages = $this->languages();
        $code = $this->resolveLanguage($languages, $request->query('code'));

        return view('admin.pages.footer-content', [
            'pages' => self::PAGES,
            'page' => $page,
            'code' => $code,
            'languages' => $languages,
            'content' => $this->plainText($this->existingContent($page, $code)),
            'publicUrl' => url($page === 'disclaimer' ? 'page/disclaimer' : $page),
        ]);
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        $this->authorizePage($request, $page);
        $data = $request->validate([
            'content' => ['required', 'string', 'max:100000'],
        ]);
        $selectedCode = $request->query('code') ?? $request->input('code');
        $languages = $this->languages();
        $code = $this->resolveLanguage($languages, $selectedCode);

        if ($languages->isNotEmpty() && $selectedCode !== null && $selectedCode !== $code) {
            return redirect()->route('admin.footer-pages.edit', ['page' => $page, 'code' => $code])
                ->withInput(['content' => $data['content']])
                ->with('footer-language-warning', __('That language is no longer available. Your text is still below. Review the language and click Save and publish again.'));
        }

        $text = str_replace(["\r\n", "\r"], "\n", $data['content']);
        [$title, $slug] = self::PAGES[$page];

        DB::transaction(function () use ($page, $title, $slug, $code, $text) {
            $previous = $this->existingContent($page, $code);
            $html = $previous !== '' && $this->plainText($previous) === $text
                ? $previous
                : $this->formatContent($text, $page === 'faq');

            if ($page === 'about-us') {
                $about = AboutUsPage::first() ?? new AboutUsPage;
                $about->fill(['status' => true])->save();
                $translation = $about->translations()->where('lang_code', $code)->first() ?? new AboutUsPageTranslation;
                $translation->forceFill(['lang_code' => $code, 'about_description' => $html]);
                $about->translations()->save($translation);
                return;
            }

            $record = CustomizeablePage::updateOrCreate(
                ['slug' => $page === 'faq' ? self::FAQ_SLUG : $slug],
                ['status' => true],
            );
            $record->translations()->updateOrCreate(['lang_code' => $code], ['title' => __($title), 'description' => $html]);
        });

        return redirect()->route('admin.footer-pages.edit', ['page' => $page, 'code' => $code])
            ->with('message', __('Page saved.'));
    }

    private function languages(): Collection
    {
        return Language::orderBy('name')->get(['code', 'name', 'is_default']);
    }

    private function resolveLanguage(Collection $languages, mixed $selectedCode): string
    {
        $sessionCode = getSessionLanguage();

        if (is_string($selectedCode) && $languages->contains('code', $selectedCode)) {
            return $selectedCode;
        }

        return $languages->firstWhere('code', $sessionCode)?->code
            ?? $languages->firstWhere('is_default', true)?->code
            ?? $languages->first()?->code
            ?? $sessionCode;
    }

    private function authorizePage(Request $request, string $page): void
    {
        abort_unless($request->user('admin')?->is_super_admin, 403);
        abort_unless(isset(self::PAGES[$page]), 404);
    }

    private function existingContent(string $page, string $code): string
    {
        if ($page === 'about-us') {
            return AboutUsPage::first()?->getTranslation($code)?->about_description ?? '';
        }

        $slug = $page === 'faq' ? self::FAQ_SLUG : self::PAGES[$page][1];
        $html = CustomizeablePage::whereSlug($slug)->first()?->translations()->where('lang_code', $code)->value('description');
        if ($page === 'disclaimer' && $html === '<p>Content for this disclaimer has not yet been added.</p>') {
            return '';
        }
        if ($page !== 'faq' || $html !== null) {
            return $html ?? '';
        }

        $faqs = Faq::active()
            ->whereHas('category', fn ($query) => $query->active())
            ->with(['translations' => fn ($query) => $query->where('lang_code', $code)])
            ->orderBy('faq_category_id')->orderBy('id')->get();

        $text = $faqs->pluck('translations')->flatten()->values()->map(
            fn ($translation, $index) => ($index + 1).'. '.$this->plainText($translation->question ?? '')
                ."\n".$this->plainText($translation->answer ?? '')
        )->implode("\n\n");

        return $text !== '' ? $this->formatContent($text, true) : '';
    }

    private function plainText(string $html): string
    {
        $html = preg_replace('/<br\s*\/?>\r?\n?|<\/(?:li|summary)>/i', "\n", $html);
        $html = preg_replace('/<\/(?:p|div|h[1-6]|details|ul|ol)>/i', "\n\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\n{3,}/', "\n\n", $text));
    }

    private function formatContent(string $text, bool $isFaq): string
    {
        $paragraphs = static fn (string $copy) => '<p>'.implode("</p>\n<p>", array_map(
            static fn (string $paragraph) => nl2br(e($paragraph), false),
            preg_split('/\n[ \t]*\n+/', trim($copy)),
        )).'</p>';

        if (!$isFaq) {
            return $paragraphs($text);
        }

        $sections = preg_split('/(?=^(?:\d+[.)]\s+|Q:\s*).+\?\s*$)/mi', $text, -1, PREG_SPLIT_NO_EMPTY);
        return implode("\n", array_map(static function (string $section) use ($paragraphs) {
            $lines = explode("\n", trim($section), 2);
            if (count($lines) < 2 || !preg_match('/^(?:\d+[.)]\s+|Q:\s*).+\?$/i', trim($lines[0]))) {
                return $paragraphs($section);
            }

            return '<details class="mb-3"><summary class="fw-bold">'.e(trim($lines[0])).'</summary>'
                .$paragraphs(trim($lines[1])).'</details>';
        }, $sections));
    }
}
