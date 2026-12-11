<?php
return ['label' => 'Contact', 'fields' => array_merge(
    hero_fields('Get in touch', 'Contact Us', 'Call, message or visit us. Or send an enquiry and our team will get back to you.', 'campus-welcome'),
    [
        ['key' => 'hours', 'group' => 'Office hours', 'label' => 'Office hours', 'type' => 'list', 'item' => 'Row', 'add' => true,
         'hint' => 'Address, phone, WhatsApp and email come from Website settings.',
         'fields' => [
             ['key' => 'days', 'label' => 'Days', 'type' => 'text', 'max' => 60, 'required' => true],
             ['key' => 'time', 'label' => 'Hours', 'type' => 'text', 'max' => 60, 'required' => true],
         ],
         'default' => [
             ['days' => 'Monday to Friday', 'time' => '9am to 7pm', 'show' => true],
             ['days' => 'Saturday', 'time' => '9am to 3pm', 'show' => true],
             ['days' => 'Sunday', 'time' => 'Closed', 'show' => true],
         ]],
        ['key' => 'form_title', 'group' => 'Enquiry form', 'label' => 'Form heading', 'type' => 'text', 'max' => 80, 'required' => true, 'default' => 'Send an enquiry'],
    ],
    seo_fields('Contact Us | Meridian School Kompally', "Get in touch with Meridian School Kompally. Find our address, phone number, email, and submit an enquiry form. We're located in Kompally, Hyderabad.")
)];
