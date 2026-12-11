<?php
return ['label' => 'Page not found (404)', 'fields' => [
    ['key' => 'title', 'group' => 'Page', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true, 'default' => 'We couldn\'t find that page'],
    ['key' => 'message', 'group' => 'Page', 'label' => 'Text', 'type' => 'textarea', 'max' => 400,
     'default' => 'The page may have moved, or the address may have a typo. These links will get you back on track.'],
]];