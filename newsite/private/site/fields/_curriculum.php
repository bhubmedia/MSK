<?php
// Field builder shared by the IB and CBSE pages (fields/ib.php, fields/cbse.php): same sections, different wording.
$cardFields = [
    ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true],
    ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'max' => 600, 'required' => true],
];
return fn(array $d) => array_merge(
    hero_fields(...$d['hero']),
    [
        ['key' => 'about_title', 'group' => 'About the curriculum', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => $d['about'][0]],
        ['key' => 'about_body', 'group' => 'About the curriculum', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'required' => true,
         'hint' => 'Leave a blank line between paragraphs.', 'default' => $d['about'][1]],
        ['key' => 'about_points', 'group' => 'About the curriculum', 'label' => 'Key ideas', 'type' => 'lines', 'default' => $d['about'][2],
         'hint' => 'One per line. Shown as small tags under the text. Leave empty to hide.'],
    ],
    photo_fields('about', 'About the curriculum', $d['about'][3], $d['about'][4]),
    [
        ['key' => 'benefits_title', 'group' => 'Benefits', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => $d['benefits'][0]],
        ['key' => 'benefits_intro', 'group' => 'Benefits', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 400, 'default' => $d['benefits'][1]],
        ['key' => 'benefits', 'group' => 'Benefits', 'label' => 'Benefits', 'type' => 'list', 'item' => 'Benefit', 'add' => true, 'fields' => $cardFields,
         'default' => items(['title', 'text'], $d['benefits'][2])],

        ['key' => 'stages_title', 'group' => 'Age groups', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => $d['stages'][0]],
        ['key' => 'stages_intro', 'group' => 'Age groups', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 400, 'default' => $d['stages'][1]],
        ['key' => 'stages', 'group' => 'Age groups', 'label' => 'Stages', 'type' => 'list', 'item' => 'Stage', 'add' => true, 'default' => items(['label', 'title', 'text'], $d['stages'][2]), 'fields' => [
            ['key' => 'label', 'label' => 'Grades', 'type' => 'text', 'max' => 40, 'required' => true, 'hint' => 'For example Grades 6 – 10.'],
            ['key' => 'title', 'label' => 'Stage name', 'type' => 'text', 'max' => 80, 'required' => true],
            ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'max' => 600, 'required' => true],
        ]],
        ['key' => 'stages_note', 'group' => 'Age groups', 'label' => 'Note under the stages', 'type' => 'textarea', 'max' => 400, 'default' => $d['stages'][3]],

        ['key' => 'subjects_title', 'group' => 'Subjects', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => $d['subjects'][0]],
        ['key' => 'subjects_body', 'group' => 'Subjects', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'default' => $d['subjects'][1],
         'hint' => 'Leave a blank line between paragraphs.'],
        ['key' => 'subjects', 'group' => 'Subjects', 'label' => 'Subjects', 'type' => 'list', 'item' => 'Subject', 'add' => true, 'fields' => $cardFields,
         'default' => items(['title', 'text'], $d['subjects'][2])],

        ['key' => 'standout_title', 'group' => 'Why Meridian', 'label' => 'Heading', 'type' => 'text', 'max' => 160, 'required' => true, 'default' => $d['standout'][0]],
        ['key' => 'standout_body', 'group' => 'Why Meridian', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'required' => true, 'default' => $d['standout'][1],
         'hint' => 'Leave a blank line between paragraphs.'],
        ['key' => 'standout_points', 'group' => 'Why Meridian', 'label' => 'Highlights', 'type' => 'lines', 'default' => $d['standout'][2]],
        ['key' => 'standout_quote', 'group' => 'Why Meridian', 'label' => 'Quote', 'type' => 'textarea', 'max' => 300, 'default' => $d['standout'][3],
         'hint' => 'Optional. Quotation marks are added for you.'],
    ],
    photo_fields('standout', 'Why Meridian', $d['standout'][4], $d['standout'][5]),
    [faq_field($d['faqs'])],
    seo_fields(...$d['seo'])
);
