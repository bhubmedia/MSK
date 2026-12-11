<?php
// A blog post. Imported posts take their defaults from private/site/posts/<slug>.php (see cms_page_def()).
return ['label' => 'Blog post', 'fields' => [
    ['key' => 'title', 'group' => 'Post', 'label' => 'Title', 'type' => 'text', 'max' => 160, 'required' => true, 'default' => ''],
    ['key' => 'date', 'group' => 'Post', 'label' => 'Date', 'type' => 'date', 'required' => true, 'default' => date('Y-m-d'),
     'hint' => 'Posts are listed newest first.'],
    ['key' => 'category', 'group' => 'Post', 'label' => 'Category', 'type' => 'text', 'max' => 30, 'default' => '',
     'hint' => 'One or two words on the card, for example Curriculum, Parenting or Admissions.'],
    ['key' => 'excerpt', 'group' => 'Post', 'label' => 'Summary', 'type' => 'textarea', 'max' => 300, 'required' => true, 'default' => '',
     'hint' => 'Two sentences at most. Shown on the blog cards and under the title.'],
    ['key' => 'show', 'group' => 'Post', 'label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1',
     'hint' => 'Untick and publish to take the post off the website. It stays here and can be shown again.'],

    ['key' => 'image', 'group' => 'Cover photo', 'label' => 'Photo name', 'type' => 'image', 'required' => true, 'default' => '',
     'hint' => 'Choose from the photo library, or upload a new one in Photos & files.'],
    ['key' => 'image_alt', 'group' => 'Cover photo', 'label' => 'What the photo shows', 'type' => 'text', 'max' => 160, 'required' => true, 'default' => '',
     'hint' => 'One sentence, read out to people who cannot see the photo.'],

    ['key' => 'body', 'group' => 'Article', 'label' => 'Article text', 'type' => 'markdown', 'max' => 40000, 'required' => true, 'default' => '',
     'hint' => 'Leave a blank line between paragraphs. ## starts a heading, ### a smaller heading, - a bullet point. '
         . '**bold**, [link text](/admissions/), and ![what it shows](photo-name) on its own line for a photo (names are under each photo in Photos & files).'],

    ['key' => 'seo_title', 'group' => 'Search engines', 'label' => 'Page title (browser tab and Google)', 'type' => 'text', 'max' => 90, 'default' => '',
     'hint' => 'Best under 60 characters. Leave empty to use the post title.'],
    ['key' => 'seo_description', 'group' => 'Search engines', 'label' => 'Description shown in Google', 'type' => 'textarea', 'max' => 300, 'default' => '',
     'hint' => 'Best between 120 and 160 characters. Leave empty to use the summary.'],
]];
