<?php
return ['label' => 'Careers', 'fields' => array_merge(
    hero_fields('Careers', 'Careers at Meridian',
        'Join our passionate team of educators and staff members dedicated to shaping the future of education.', 'concepts-2'),
    [
        ['key' => 'intro_title', 'group' => 'Join our team', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Join our team'],
        ['key' => 'intro_body', 'group' => 'Join our team', 'label' => 'Text', 'type' => 'textarea', 'max' => 1500, 'required' => true,
         'default' => "We're looking for passionate educators and staff members to join the Meridian family."],
        ['key' => 'perks', 'group' => 'Join our team', 'label' => 'What we offer', 'type' => 'lines', 'hint' => 'One per line.',
         'default' => "Competitive compensation packages\nProfessional development opportunities\nA supportive and collaborative work environment"],
        ['key' => 'form_title', 'group' => 'Application form', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true, 'default' => 'Apply now'],
        ['key' => 'form_note', 'group' => 'Application form', 'label' => 'Text above the form', 'type' => 'textarea', 'max' => 400,
         'default' => 'Send your details and CV. Our team reviews every application and will contact shortlisted candidates.'],
    ],
    seo_fields('Careers | Meridian School Kompally',
        'Join our passionate team of educators and staff members at Meridian School Kompally. View open positions and apply for teaching and administrative roles.')
)];
