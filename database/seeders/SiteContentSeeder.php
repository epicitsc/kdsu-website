<?php

namespace Database\Seeders;

use App\Models\GlobalSection;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\Setting;
use App\Support\SiteData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the content of the original static index.html so the CMS site looks
 * the same on day one. Every former "#" link points to an editable placeholder
 * page. Safe to run once on an empty database.
 */
class SiteContentSeeder extends Seeder
{
    /** @var array<string, int> slug => page id */
    private array $pages = [];

    public function run(): void
    {
        $this->copyImages();
        $this->settings();
        $this->placeholderPages();
        $cta = $this->globalCta();
        $this->newsPosts();
        $this->homePage($cta->id);
        $this->menus();

        Setting::put('privacy_link', $this->pageLink('privacy'));
        SiteData::flush();
    }

    private function copyImages(): void
    {
        foreach (['site-ceremony.jpg', 'campus-plan.jpg', 'ceremony-blessing.jpg', 'royal-kasho.jpg', 'emblem.png'] as $file) {
            $source = public_path('images/'.$file);
            if (File::exists($source) && ! Storage::disk('public')->exists('media/'.$file)) {
                Storage::disk('public')->put('media/'.$file, File::get($source));
            }
        }
    }

    private function settings(): void
    {
        Setting::putMany([
            'site_name' => 'Kesang Do-ngak ShedrupLing',
            'site_tagline' => 'Shechen International Buddhist University',
            'show_top_bar' => true,
            'show_language_switch' => true,
            'language_alt_label' => 'རྫོང་ཁ',
            'footer_address' => "Pelrithang, Gelephu Gewog\nGelephu Mindfulness City, Bhutan",
            'copyright' => '© {year} KESANG DO-NGAK SHEDRUP LING LTD.',
            'hide_from_search' => true,
            'default_meta_description' => 'Kesang Do-ngak ShedrupLing is an international institution for advanced Buddhist studies in the Shechen tradition, being built at Gelephu Mindfulness City, Bhutan.',
            'mail_enabled' => false,
            'turnstile_enabled' => false,
        ]);
    }

    private function placeholderPages(): void
    {
        $titles = [
            'about' => 'About', 'study' => 'Study', 'admissions' => 'Admissions', 'support' => 'Support',
            'future-students' => 'Future students', 'international-applicants' => 'International applicants',
            'supporters' => 'Supporters', 'scholars-and-partners' => 'Scholars and partners', 'press' => 'Press',
            'contact' => 'Contact', 'search' => 'Search', 'sign-in' => 'Sign in', 'accessibility' => 'Accessibility',
            'privacy' => 'Privacy', 'terms' => 'Terms', 'sitemap' => 'Sitemap',
        ];

        foreach ($titles as $slug => $title) {
            $page = Page::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'status' => 'published',
                'blocks' => [
                    $this->block('rich_text', [
                        'content_html' => '<p>Information about '.e(Str::lower($title) === 'sign in' ? 'signing in' : Str::lower($title)).' will be published here soon.</p>',
                        'width' => 'narrow',
                    ]),
                ],
            ]);
            $this->pages[$slug] = $page->id;
        }
    }

    private function globalCta(): GlobalSection
    {
        return GlobalSection::query()->firstOrCreate(['name' => 'Register interest form'], [
            'blocks' => [
                $this->block('cta', [
                    'heading' => 'Hear first when applications open',
                    'text' => 'No account needed. We will only write about admissions and important news.',
                    'email_label' => 'Email address',
                    'country_label' => 'Country',
                    'button_label' => 'Register interest',
                    'consent' => 'We will only use your email to write about admissions and important news.',
                    'success_message' => 'Thank you. We will write to you when applications open.',
                ], anchor: 'register'),
            ],
        ]);
    }

    private function newsPosts(): void
    {
        NewsPost::query()->firstOrCreate(['slug' => 'groundbreaking-ceremony-held-at-pelrithang'], [
            'title' => 'Groundbreaking ceremony held at Pelrithang',
            'published_on' => '2025-11-08',
            'cover_image' => 'media/ceremony-blessing.jpg',
            'cover_alt' => 'A lama and monks making an offering over a sand mandala at the groundbreaking',
            'excerpt' => 'The groundbreaking ceremony for Kesang Do-ngak ShedrupLing was held on the cleared site at Pelrithang, Gelephu Gewog.',
            'body' => '<p>The groundbreaking ceremony for Kesang Do-ngak ShedrupLing was held on 8 November 2025 on the cleared site at Pelrithang, Gelephu Gewog, in Gelephu Mindfulness City.</p>',
            'gallery' => [
                ['image' => 'media/site-ceremony.jpg', 'alt' => 'Monks and guests at the groundbreaking ceremony on the cleared site, with forested hills behind', 'caption' => 'Groundbreaking ceremony, Pelrithang, 8 November 2025'],
            ],
            'status' => 'published',
        ]);

        NewsPost::query()->firstOrCreate(['slug' => 'royal-kasho-granted-to-the-first-eight-gmc-spiritual-projects'], [
            'title' => 'Royal Kasho granted to the first eight GMC spiritual projects',
            'published_on' => '2025-05-01',
            'date_label' => 'May 2025',
            'cover_image' => 'media/royal-kasho.jpg',
            'cover_alt' => 'Monks holding Royal Kashos wrapped in white scarves inside a temple',
            'excerpt' => 'Kesang Do-ngak ShedrupLing is one of the first eight spiritual projects at Gelephu Mindfulness City to receive a Royal Kasho.',
            'body' => '<p>In May 2025, Royal Kashos were granted to the first eight spiritual projects at Gelephu Mindfulness City. Kesang Do-ngak ShedrupLing is one of them.</p>',
            'status' => 'published',
        ]);
    }

    private function homePage(int $ctaId): void
    {
        Page::query()->updateOrCreate(['slug' => 'home'], [
            'title' => 'Home',
            'is_home' => true,
            'status' => 'published',
            'meta_description' => 'Kesang Do-ngak ShedrupLing is an international institution for advanced Buddhist studies in the Shechen tradition, being built at Gelephu Mindfulness City, Bhutan.',
            'blocks' => [
                $this->block('hero', [
                    'eyebrow' => 'Gelephu Mindfulness City, Bhutan',
                    'heading' => 'Read closely. Reason clearly. *Translate faithfully.*',
                    'lead' => 'Kesang Do-ngak ShedrupLing is an international institution for advanced Buddhist studies in the Shechen tradition, being built at Gelephu Mindfulness City, Bhutan.',
                    'buttons' => [
                        ['label' => 'Register interest', 'style' => 'white', 'link' => ['type' => 'anchor', 'anchor' => 'register']],
                        ['label' => 'Read our vision', 'style' => 'ghost', 'link' => $this->pageLink('about')],
                    ],
                    'image' => 'media/site-ceremony.jpg',
                    'image_alt' => 'Monks and guests at the groundbreaking ceremony on the cleared site, with forested hills behind',
                    'caption' => 'Groundbreaking ceremony, Pelrithang, 8 November 2025',
                ]),
                $this->block('facts', [
                    'aria_label' => 'Where the project stands',
                    'items' => [
                        ['label' => 'Royal Kasho', 'value' => 'May 2025', 'note' => 'One of the first eight GMC spiritual projects'],
                        ['label' => 'Groundbreaking', 'value' => '8 November 2025', 'note' => 'Pelrithang, Gelephu Gewog'],
                        ['label' => 'Applications', 'value' => 'Not open yet', 'note_link_label' => 'Register interest', 'note' => 'to hear first', 'note_link' => ['type' => 'anchor', 'anchor' => 'register']],
                        ['label' => 'Opening', 'value' => 'To be confirmed', 'note' => 'Aiming to finish alongside Gelephu International Airport'],
                    ],
                ]),
                $this->block('intro', [
                    'heading' => 'An education in *reading, reasoning and translating* the classical texts.',
                    'text' => "Master's and, eventually, doctoral studies are planned in philosophy, epistemology, history, classical languages and translation, open to students from Bhutan and abroad. KDS plans to form affiliations with reputed universities for accreditation. Programmes will be published once approved.",
                    'link_label' => 'About study at KDS',
                    'link' => $this->pageLink('study'),
                ]),
                $this->block('areas', [
                    'eyebrow' => 'Planned areas of study',
                    'heading' => 'Five fields, one tradition of learning',
                    'items' => [
                        ['title' => 'Buddhist philosophy', 'tag' => 'Planned', 'size' => 'auto', 'link' => ['type' => 'none']],
                        ['title' => 'Classical languages', 'description' => 'Tibetan and Sanskrit.', 'tag' => 'Planned', 'size' => 'auto', 'link' => ['type' => 'none']],
                        ['title' => 'Epistemology', 'tag' => 'Planned', 'size' => 'auto', 'link' => ['type' => 'none']],
                        ['title' => 'History', 'tag' => 'Planned', 'size' => 'auto', 'link' => ['type' => 'none']],
                        ['title' => 'Text translation', 'tag' => 'Planned', 'size' => 'auto', 'link' => ['type' => 'none']],
                    ],
                ]),
                $this->block('place', [
                    'image' => 'media/campus-plan.jpg',
                    'image_alt' => "Aerial artist's impression of the proposed campus: red-roofed buildings among forest",
                    'caption' => 'Proposed campus plan (artist’s impression)',
                    'eyebrow' => 'Place',
                    'heading' => 'At Gelephu Mindfulness City',
                    'text' => 'Gelephu Mindfulness City lists Kesang Do-ngak ShedrupLing among its endorsed spiritual projects, as an institution for Buddhist wisdom and compassion studies.',
                    'rows' => [
                        ['label' => 'Location', 'value' => 'Pelrithang, Gelephu Gewog'],
                        ['label' => 'Initiated by', 'value' => 'Shechen Rabjam Rinpoche'],
                        ['label' => 'Status', 'value' => 'Being built; not yet open'],
                    ],
                ]),
                $this->block('routes', [
                    'eyebrow' => 'Find your way in',
                    'heading' => 'Information for',
                    'items' => [
                        ['title' => 'Future students', 'text' => 'How admission is planned to work for applicants from Bhutan and abroad.', 'link' => $this->pageLink('future-students')],
                        ['title' => 'Supporters', 'text' => 'Who is behind KDS, what support will build, and who to speak to.', 'link' => $this->pageLink('supporters')],
                        ['title' => 'Scholars and partners', 'text' => 'Academic direction, translation work, and how to propose a collaboration.', 'link' => $this->pageLink('scholars-and-partners')],
                        ['title' => 'Press', 'text' => 'Fact sheet, approved spellings, images and a media contact.', 'link' => $this->pageLink('press')],
                    ],
                ]),
                $this->block('latest_news', [
                    'heading' => 'Progress and news',
                    'all_label' => 'All news',
                    'mode' => 'latest',
                    'count' => 2,
                ]),
                $this->block('global_section', ['section_id' => $ctaId]),
            ],
        ]);
    }

    private function menus(): void
    {
        if (Menu::query()->exists()) {
            return;
        }

        $menu = fn (string $name, string $placement, int $sort, ?string $heading = null) => Menu::query()->create([
            'name' => $name, 'placement' => $placement, 'sort' => $sort, 'heading' => $heading, 'is_visible' => true,
        ]);
        $item = function (Menu $menu, string $label, array $link, int $sort, string $style = 'link', ?int $parent = null): MenuItem {
            return MenuItem::query()->create([
                'menu_id' => $menu->id, 'parent_id' => $parent, 'label' => $label, 'link' => $link,
                'style' => $style, 'sort' => $sort, 'is_visible' => true,
            ]);
        };

        $register = ['type' => 'anchor', 'anchor' => 'register', 'page_id' => Page::query()->where('slug', 'home')->value('id')];
        $news = ['type' => 'url', 'url' => '/news'];

        $top = $menu('Top bar', 'top', 1);
        $info = $item($top, 'Information for', ['type' => 'none'], 1);
        foreach (['future-students' => 'Future students', 'international-applicants' => 'International applicants', 'supporters' => 'Supporters', 'scholars-and-partners' => 'Scholars and partners', 'press' => 'Press'] as $i => $label) {
            $item($top, $label, $this->pageLink($i), 0, 'link', $info->id);
        }
        // Give children a stable order.
        MenuItem::query()->where('parent_id', $info->id)->orderBy('id')->get()->each(fn ($c, $n) => $c->update(['sort' => $n + 1]));
        $item($top, 'Search', $this->pageLink('search'), 2);
        $item($top, 'Sign in', $this->pageLink('sign-in'), 3);

        $main = $menu('Main menu', 'main', 2);
        $item($main, 'About', $this->pageLink('about'), 1);
        $item($main, 'Study', $this->pageLink('study'), 2);
        $item($main, 'Admissions', $this->pageLink('admissions'), 3);
        $item($main, 'Progress', $news, 4);
        $item($main, 'Support', $this->pageLink('support'), 5);
        $item($main, 'Register interest', $register, 6, 'button');

        $explore = $menu('Footer: Explore', 'footer', 3, 'Explore');
        foreach ([['About', $this->pageLink('about')], ['Study', $this->pageLink('study')], ['Admissions', $this->pageLink('admissions')], ['Progress', $news], ['Support', $this->pageLink('support')]] as $n => [$label, $link]) {
            $item($explore, $label, $link, $n + 1);
        }

        $infoFor = $menu('Footer: Information for', 'footer', 4, 'Information for');
        foreach (['future-students' => 'Future students', 'supporters' => 'Supporters', 'scholars-and-partners' => 'Scholars and partners', 'press' => 'Press'] as $slug => $label) {
            $item($infoFor, $label, $this->pageLink($slug), 0);
        }
        MenuItem::query()->where('menu_id', $infoFor->id)->orderBy('id')->get()->each(fn ($c, $n) => $c->update(['sort' => $n + 1]));

        $touch = $menu('Footer: Get in touch', 'footer', 5, 'Get in touch');
        $item($touch, 'Contact', $this->pageLink('contact'), 1);
        $item($touch, 'Register interest', $register, 2);
        $item($touch, 'Sign in', $this->pageLink('sign-in'), 3);

        $legal = $menu('Footer: Legal links', 'legal', 6);
        foreach (['accessibility' => 'Accessibility', 'privacy' => 'Privacy', 'terms' => 'Terms', 'sitemap' => 'Sitemap'] as $slug => $label) {
            $item($legal, $label, $this->pageLink($slug), 0);
        }
        MenuItem::query()->where('menu_id', $legal->id)->orderBy('id')->get()->each(fn ($c, $n) => $c->update(['sort' => $n + 1]));
    }

    /** @return array<string, mixed> */
    private function pageLink(string $slug): array
    {
        return ['type' => 'page', 'page_id' => $this->pages[$slug] ?? Page::query()->where('slug', $slug)->value('id')];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{type: string, data: array<string, mixed>}
     */
    private function block(string $type, array $data, ?string $anchor = null): array
    {
        return [
            'type' => $type,
            'data' => [
                ...$data,
                'visible' => true,
                'hide_on_mobile' => false,
                'anchor' => $anchor,
                'background' => 'default',
                'spacing' => 'normal',
            ],
        ];
    }
}
