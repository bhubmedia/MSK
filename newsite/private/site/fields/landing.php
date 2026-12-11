<?php
return ['label' => 'Ad landing page (IB & CBSE)', 'fields' => [
    ['key' => 'badge', 'group' => 'Top', 'label' => 'Small heading', 'type' => 'text', 'max' => 80, 'default' => 'Admissions open for {year}',
     'hint' => '{year} becomes the admissions year from Website settings.'],
    ['key' => 'title', 'group' => 'Top', 'label' => 'Page heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Best IB & CBSE School in Kompally, Hyderabad'],
    ['key' => 'subtitle', 'group' => 'Top', 'label' => 'Line under the heading', 'type' => 'text', 'max' => 160, 'default' => 'Give your child the right start for a successful future.'],
    ['key' => 'highlights', 'group' => 'Top', 'label' => 'Highlights', 'type' => 'lines', 'hint' => 'One per line.',
     'default' => "IB & CBSE curriculum options\n6-acre modern campus\nActivity-based learning\nStrong academics + life skills"],
    ['key' => 'visit_text', 'group' => 'Top', 'label' => 'Text under the highlights', 'type' => 'textarea', 'max' => 400,
     'default' => 'Book a campus visit today. Our team will walk you through the IB & CBSE pathways, facilities, and the right fit for your child.'],
    ['key' => 'hero_image', 'group' => 'Top', 'label' => 'Background photo', 'type' => 'image', 'required' => true, 'default' => 'admissions'],
    ['key' => 'form_title', 'group' => 'Form', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true, 'default' => 'Book a campus visit'],
    ['key' => 'form_intro', 'group' => 'Form', 'label' => 'Text', 'type' => 'textarea', 'max' => 300,
     'default' => "Take the next step towards your child's future. Fill in the form and our team will contact you."],
    ['key' => 'form_note', 'group' => 'Form', 'label' => 'Note under the button', 'type' => 'text', 'max' => 120, 'default' => 'Limited seats available for {year}'],

    ['key' => 'sections', 'group' => 'Sections', 'label' => 'Sections', 'type' => 'list', 'item' => 'Section', 'add' => true,
     'hint' => 'Shown as cards below the form, in this order.', 'fields' => [
        ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true],
        ['key' => 'text', 'label' => 'Text before the list', 'type' => 'textarea', 'max' => 800],
        ['key' => 'points', 'label' => 'List', 'type' => 'lines', 'hint' => 'One per line.'],
        ['key' => 'after', 'label' => 'Text after the list', 'type' => 'textarea', 'max' => 400],
     ], 'default' => items(['title', 'text', 'points', 'after'], [
        ['A school that focuses on real learning, not just marks', "Meridian School Kompally is designed to help children grow with confidence, clarity, and real-world skills. With both IB and CBSE curriculum options, parents can choose the learning path that best suits their child.", '',
         'If you are searching for the best schools in Kompally, Hyderabad, Meridian offers the right balance of academics, skills, and environment.'],
        ['Why parents choose Meridian School Kompally', '', "IB and CBSE curriculum on one campus\nActivity-based learning approach\nFocus on communication and confidence\nSafe and student-friendly environment\nStrong academic foundation with skill development", ''],
        ['IB & CBSE: choose what\'s right for your child', '', "CBSE: strong academic structure, concept clarity and exam readiness, best suited for competitive exams\nIB: a global curriculum with inquiry-based learning, creativity and independent thinking", 'Not sure which is right? Our team will guide you.'],
        ['A learning approach that builds confidence', "At Meridian, children don't just learn. They experience.", "Activity-based learning\nHands-on understanding\nInteractive classrooms\nReal concept clarity", 'This helps students build confidence, communicate better, and perform better academically.'],
        ['A 6-acre campus designed for growth', '', "Smart classrooms\nRobotics and innovation labs\nSwimming, cricket, and football\nArt, music, and creative activity spaces\nA safe and secure campus", 'Everything your child needs to learn, grow, and succeed.'],
        ['A strong foundation starts early', 'Our Pre-Primary programme focuses on:', "Confidence building\nCommunication skills\nPlay-based learning\nEmotional development", ''],
        ['Beyond academics: complete development', 'Students at Meridian also gain exposure to:', "Sports and physical fitness\nLeadership and life skills\nCreativity and innovation\nPublic speaking and communication", 'So children are prepared not just for exams, but for life.'],
     ])],

    ['key' => 'closing_title', 'group' => 'Closing', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => "Don't wait: admissions closing soon"],
    ['key' => 'closing_text', 'group' => 'Closing', 'label' => 'Text', 'type' => 'textarea', 'max' => 300, 'default' => "Secure your child's admission today. Call us or book a visit in one click."],
]];
