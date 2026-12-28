<?php
namespace App;

/** Every section type an editor can place on a page. Each has a view in views/sections/{type}.php */
final class Sections
{
    public static function types(): array
    {
        $head = [['kicker', 'Small label', 'text'], ['title', 'Heading', 'textarea', null, 'Wrap words in *stars* to highlight them.'], ['text', 'Intro text', 'textarea']];
        $anchor = [['anchor', 'Anchor ID (for links like #works)', 'text'], ['style', 'Background', 'select', ['a' => 'Dark', 'b' => 'Navy']]];
        $icon = ['icon', 'Icon name', 'text', null, 'Bootstrap Icons name, e.g. tools, water, shield-check'];
        $iconItems = fn(string $label) => ['items', $label, 'repeater', [$icon, ['title', 'Title', 'text'], ['text', 'Text', 'textarea']]];
        $links = fn(string $n, string $label) => [$n, $label, 'repeater', [$icon, ['label', 'Label', 'text'], ['url', 'Link', 'url'], ['style', 'Style', 'select', ['gold' => 'Solid', 'ghost' => 'Outline']]]];
        $photos = ['items', 'Photos', 'repeater', [['image', 'Image', 'image'], ['title', 'Title', 'text'], ['text', 'Caption', 'text']]];
        $stats = ['stats', 'Figures', 'repeater', [['value', 'Value', 'text'], ['label', 'Label', 'text']]];
        return [
            'hero_home' => ['Home hero with photo slider', [['kicker', 'Small label', 'text'], ['title', 'Heading', 'textarea'], ['text', 'Text', 'textarea'], ['pills', 'Highlights', 'repeater', [$icon, ['text', 'Text', 'text']]], ['tagline', 'Tagline', 'text'], $links('buttons', 'Buttons'), $stats, ['slides', 'Slides', 'repeater', [['image', 'Image', 'image'], ['title', 'Description', 'text']]], ['chip_title', 'Badge title', 'text'], ['chip_text', 'Badge text', 'text']]],
            'page_hero' => ['Page banner', [['kicker', 'Small label', 'text'], ['title', 'Heading (H1)', 'textarea'], ['text', 'Text', 'textarea'], ['image', 'Background image', 'image'], $links('buttons', 'Buttons'), $stats]],
            'subnav' => ['Sticky in-page links', [['items', 'Links', 'repeater', [['label', 'Label', 'text'], ['url', 'Anchor, e.g. #story', 'url']]]]],
            'service_cards' => ['Service cards (from Services)', [...$head, ...$anchor, ['button', 'Button under cards', 'text']]],
            'service_list' => ['Service list with search (from Services)', [...$head, ...$anchor]],
            'why' => ['Image with feature list', [...$head, ...$anchor, ['image', 'Image', 'image'], $iconItems('Features')]],
            'story' => ['Story with two photos', [...$head, ...$anchor, ['badges', 'Badges', 'repeater', [$icon, ['title', 'Title', 'text'], ['text', 'Text', 'text']]], ['image1', 'Photo 1', 'image'], ['image2', 'Photo 2', 'image'], ['card_value', 'Card figure', 'text'], ['card_label', 'Card label', 'text']]],
            'emergency' => ['Emergency band', [['title', 'Heading', 'text'], ['text', 'Text', 'text']]],
            'steps' => ['Process steps', [...$head, ...$anchor, $iconItems('Steps')]],
            'fix_grid' => ['Quick-fix links around a circle', [...$head, ...$anchor, ['big', 'Circle big text', 'text'], ['small', 'Circle small text', 'text'], $links('left', 'Left links'), $links('right', 'Right links')]],
            'videos' => ['Video slider / grid', [...$head, ...$anchor, ['items', 'Videos', 'repeater', [['title', 'Title', 'text'], ['youtube', 'YouTube link', 'text', null, 'Paste the video link, e.g. https://www.youtube.com/watch?v=… or a youtu.be / Shorts link.'], ['image', 'Thumbnail (optional, YouTube picture is used if empty)', 'image'], ['category', 'Filter group', 'text']]]]],
            'gallery_slider' => ['Photo slider', [...$head, ...$anchor, $photos]],
            'gallery_grid' => ['Photo grid', [...$head, ...$anchor, $photos]],
            'commitments' => ['Commitments / guarantees', [...$head, ...$anchor, ['seal_big', 'Seal letter', 'text'], ['seal_small', 'Seal text', 'text'], $iconItems('Items')]],
            'read_more' => ['Long text with Read More', [...$anchor, ['intro', 'Intro (HTML)', 'html'], ['items', 'List', 'repeater', [['title', 'Title', 'text'], ['text', 'Text', 'text']]], ['outro', 'Closing text', 'textarea']]],
            'tabs' => ['Tabbed content', [...$head, ...$anchor, $iconItems('Tabs')]],
            'flip_cards' => ['Flip cards', [...$head, ...$anchor, ['items', 'Cards', 'repeater', [['title', 'Title', 'text'], ['text', 'Back text', 'textarea']]]]],
            'cards' => ['Feature cards', [...$head, ...$anchor, $iconItems('Cards')]],
            'faq' => ['FAQ', [...$head, ...$anchor, ['search', 'Show search box', 'check'], ['items', 'Questions', 'repeater', [['q', 'Question', 'text'], ['a', 'Answer', 'textarea']]]]],
            'cta' => ['Call to action', [['title', 'Heading', 'text'], ['text', 'Text', 'text']]],
            'rich_text' => ['Free text', [...$head, ...$anchor, ['body', 'Content', 'html']]],
            'blog_list' => ['Blog list (from Posts)', [...$head, ...$anchor]],
            'contact_cards' => ['Contact cards (from Settings)', [...$head, ...$anchor, ['picker', 'Show service picker', 'check']]],
            'map' => ['Map (from Settings)', []],
            'awards' => ['Awards & recognitions', [...$head, ...$anchor, ['items', 'Awards', 'repeater', [['title', 'Award or recognition name', 'text'], ['issuer', 'Given by', 'text'], ['year', 'Year', 'text'], ['text', 'Short description (optional)', 'textarea'], ['image', 'Badge or certificate picture (optional)', 'image'], ['link', 'Link to verify (optional)', 'text', null, 'Full link starting with https://']]]]],
            'reviews' => ['Client reviews slider (from Client reviews)', [...$head, ...$anchor]],
            'coverage' => ['Coverage areas', [...$head, ...$anchor, ['areas', 'Areas', 'lines', null, 'One per line. Empty uses the list in Settings > Shared blocks.']]],
            'enquiry_form' => ['Enquiry form (texts in Settings)', []],
        ];
    }
}
