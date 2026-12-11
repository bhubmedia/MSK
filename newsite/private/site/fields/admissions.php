<?php
return ['label' => 'Admissions', 'fields' => array_merge(
    hero_fields('Admissions {year} open', 'Admissions Enquiry', "Share your child's details and the class you're applying for. Our admissions team will guide you through the next steps.", 'admissions'),
    [
        ['key' => 'classes_title', 'group' => 'Classes', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Pre-K to Grade 8'],
        ['key' => 'classes', 'group' => 'Classes', 'label' => 'Class groups', 'type' => 'list', 'item' => 'Group', 'add' => true,
         'fields' => [
             ['key' => 'title', 'label' => 'Group name', 'type' => 'text', 'max' => 60, 'required' => true],
             ['key' => 'classes', 'label' => 'Classes', 'type' => 'text', 'max' => 120, 'required' => true],
         ],
         'default' => [
             ['title' => 'Early Years', 'classes' => 'Pre-K, Nursery, EPY-1, EPY-2', 'show' => true],
             ['title' => 'Primary Years', 'classes' => 'PYP-1 to PYP-5', 'show' => true],
             ['title' => 'Middle School', 'classes' => 'Grade 6 to Grade 8', 'show' => true],
         ]],
        ['key' => 'classes_note', 'group' => 'Classes', 'label' => 'Note under the groups', 'type' => 'text', 'max' => 200,
         'default' => 'Choose the IB or CBSE pathway. Our team will help you decide which suits your child.',
         'hint' => 'The words IB and CBSE link to their curriculum pages.'],

        ['key' => 'steps_title', 'group' => 'What happens next', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'What happens next'],
        ['key' => 'steps', 'group' => 'What happens next', 'label' => 'Steps', 'type' => 'list', 'item' => 'Step', 'add' => true,
         'fields' => [
             ['key' => 'title', 'label' => 'Step', 'type' => 'text', 'max' => 80, 'required' => true],
             ['key' => 'text', 'label' => 'Description', 'type' => 'text', 'max' => 200],
         ],
         'default' => [
             ['title' => 'Send your enquiry', 'text' => 'Fill in the form. It reaches our admissions team straight away.', 'show' => true],
             ['title' => 'We review your details', 'text' => 'A team member checks the details and prepares the next step.', 'show' => true],
             ['title' => 'We call or email you', 'text' => 'Usually within 24 to 48 hours, with guidance and any documents needed.', 'show' => true],
         ]],

        ['key' => 'help_title', 'group' => 'Helpdesk box', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'default' => 'Prefer to talk?'],
        ['key' => 'help_text', 'group' => 'Helpdesk box', 'label' => 'Line under it', 'type' => 'text', 'max' => 120, 'default' => 'Admissions helpdesk, Monday to Saturday'],
        ['key' => 'form_title', 'group' => 'Enquiry form', 'label' => 'Form heading', 'type' => 'text', 'max' => 80, 'required' => true, 'default' => 'Admissions enquiry'],
    ],
    seo_fields('Admissions {year} | Meridian School Kompally', 'Learn about the admissions process and submit an admissions enquiry for Meridian School Kompally.')
)];
