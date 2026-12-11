<?php
$photoFields = [
    ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true],
    ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'max' => 800, 'required' => true],
    ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'required' => true],
    ['key' => 'alt', 'label' => 'What the photo shows', 'type' => 'text', 'max' => 200, 'required' => true],
];
return ['label' => 'About Meridian School', 'fields' => array_merge(
    hero_fields('About Meridian School', 'Best IB & CBSE School in Kompally, Hyderabad',
        "Meridian School Kompally isn't just a school. It's a space where children learn to think, create, express, and become confident versions of themselves.", 'campus-welcome'),
    [
        ['key' => 'about_title', 'group' => 'Who we are', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'About Meridian School, Kompally'],
        ['key' => 'about_body', 'group' => 'Who we are', 'label' => 'Text', 'type' => 'textarea', 'max' => 2000, 'required' => true, 'hint' => 'Leave a blank line between paragraphs.',
         'default' => "Built on values, strengthened by experience, and shaped by a team that genuinely cares, Meridian has evolved into one of the best schools in Kompally and a preferred choice for families searching for CBSE and IB schools in Kompally, Hyderabad.\n\nWith both the CBSE and the International Baccalaureate (IB) curriculum offered at our campus, students benefit from a global learning framework that encourages inquiry, creativity, concept-driven understanding, and personal excellence. Here, every day is designed to help students grow with curiosity, discipline, joy, and purpose."],

        ...photo_fields('about', 'Who we are', 'about-assembly', 'Students lined up in house colours for assembly on the school field, with the school building behind'),

    ['key' => 'vision_title', 'group' => 'Vision', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true, 'default' => 'What we aim for'],
        ['key' => 'vision_intro', 'group' => 'Vision', 'label' => 'Text before the quote', 'type' => 'textarea', 'max' => 600,
         'default' => 'We envision a world where every child feels seen, heard, and supported, where learning is exciting and meaningful, not stressful.'],
        ['key' => 'vision_quote', 'group' => 'Vision', 'label' => 'Quote', 'type' => 'text', 'max' => 200, 'required' => true,
         'default' => 'Empower learners to know who they are today and who they can become tomorrow.', 'hint' => 'Quotation marks are added for you.'],
        ['key' => 'vision_more', 'group' => 'Vision', 'label' => 'Text after the quote', 'type' => 'textarea', 'max' => 600,
         'default' => "To achieve this, we blend CBSE academic strength with IB's global inquiry-based approach, so students develop life skills, discipline, creativity, international-mindedness, and values that shape their character."],

        ['key' => 'philosophy_title', 'group' => 'Philosophy', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true, 'default' => 'What we believe'],
        ['key' => 'philosophy_intro', 'group' => 'Philosophy', 'label' => 'Text', 'type' => 'textarea', 'max' => 600,
         'default' => 'A school should shape more than marks. It should shape the mind, behaviour, and character. Whichever pathway a child chooses, our philosophy stays rooted in three principles:'],
        ['key' => 'beliefs', 'group' => 'Philosophy', 'label' => 'Principles', 'type' => 'lines', 'max' => 1000, 'required' => true,
         'default' => "Learning must feel natural, not forced\nEducation should build confidence, not pressure\nEvery child deserves to grow in their own way"],

        ['key' => 'standout_title', 'group' => 'Why we stand out', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Why we stand out among the top schools in Kompally'],
        ['key' => 'standout_body', 'group' => 'Why we stand out', 'label' => 'Text', 'type' => 'textarea', 'max' => 1000,
         'default' => "Excellence doesn't happen overnight. It comes from consistency, commitment, and a clear vision. Our dual curriculum options (IB + CBSE) make us one of the few schools in the region offering both national and international pathways."],
        ['key' => 'standout_points', 'group' => 'Why we stand out', 'label' => 'Highlights', 'type' => 'lines', 'max' => 1000,
         'default' => "Featured in Times School Rankings\nRecognised for quality teaching\nLoved by parents\nTrusted for consistent student outcomes"],

        ...photo_fields('standout', 'Why we stand out', 'about-presentation', 'Young students holding up leaves as they present to their class in front of a smart board'),

    ['key' => 'edge_title', 'group' => 'The Meridian edge', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Learning beyond books'],
        ['key' => 'edge_intro', 'group' => 'The Meridian edge', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 400,
         'default' => 'Whether in CBSE or IB, students experience a learning journey that goes far beyond textbooks.'],
        ['key' => 'edge', 'group' => 'The Meridian edge', 'label' => 'Rows', 'type' => 'list', 'item' => 'Row', 'add' => true, 'fields' => $photoFields, 'default' => [
            ['title' => 'Enrichment & clubs', 'image' => 'about-labs', 'alt' => 'Two students working together in the physics lab', 'show' => true,
             'text' => 'Our curriculum includes robotics, coding, SpellBee, academic enrichment, public speaking, communication training, and student-led clubs that strengthen leadership, creativity, and problem-solving. IB learners benefit from inquiry-driven, research-based and reflective learning, while CBSE students gain structured academic depth and exam readiness.'],
            ['title' => 'Sports that build discipline', 'image' => 'about-yoga', 'alt' => 'Rows of students doing yoga on mats on the green school field', 'show' => true,
             'text' => 'Sports are a foundation for resilience, teamwork, and mental strength. From a mini Olympic-size swimming pool to cricket nets, football ground, badminton, taekwondo, archery, chess, and skating, students explore and excel in a wide range of sports.'],
            ['title' => 'A strong start in the early years', 'image' => 'early-years', 'alt' => 'Pre-Primary children sitting in a circle with their teacher', 'show' => true,
             'text' => 'The early years programme blends IB-inspired inquiry with CBSE-based foundational skills. Children learn through exploration, storytelling, music, movement, AV sessions, and hands-on activities that build confidence, communication, and curiosity.'],
        ]],

        ['key' => 'campus_title', 'group' => 'Campus', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'An international-standard campus built for real learning'],
        ['key' => 'campus_intro', 'group' => 'Campus', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 400,
         'default' => 'A child spends most of their day at school, so the campus must inspire. Every corner encourages expression, collaboration, and fearless participation.'],
        ['key' => 'facilities', 'group' => 'Campus', 'label' => 'Facilities', 'type' => 'list', 'item' => 'Facility', 'add' => true, 'fields' => $photoFields, 'default' => [
            ['title' => 'Digital classrooms', 'image' => 'about-smartboard', 'alt' => 'A student working on a large touch-screen smart board in class', 'show' => true,
             'text' => 'Interactive tools, smart boards, and modern teaching support help students fall in love with learning.'],
            ['title' => 'Advanced laboratories', 'image' => 'about-labs', 'alt' => 'Two students working together in the physics lab', 'show' => true,
             'text' => 'Practical labs for Science, Math, Robotics, and Computers encourage experimentation and problem-solving.'],
            ['title' => 'Green, noise-free campus', 'image' => 'about-yoga', 'alt' => 'Rows of students doing yoga on mats on the green school field', 'show' => true,
             'text' => 'A peaceful environment where students can think clearly, stay focused, and feel emotionally safe.'],
            ['title' => 'Ergonomic learning spaces', 'image' => 'about-art', 'alt' => 'Students drawing with crayons at a table in the art room', 'show' => true,
             'text' => 'Every desk, chair, and classroom is designed with comfort and concentration in mind.'],
            ['title' => 'Amphitheatre & activity zones', 'image' => 'about-music', 'alt' => 'Students playing keyboards together in the music room', 'show' => true,
             'text' => 'Spaces where students perform, speak, present, and overcome stage fear.'],
        ]],

        ['key' => 'approach_title', 'group' => 'Our approach', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'A student-centred approach that creates confident young leaders'],
        ['key' => 'approach_intro', 'group' => 'Our approach', 'label' => 'Text before the list', 'type' => 'textarea', 'max' => 600,
         'default' => 'We respect the individuality of every learner. Whether they choose the rigour of CBSE or the global approach of IB, we ensure:'],
        ['key' => 'approach_points', 'group' => 'Our approach', 'label' => 'List', 'type' => 'lines', 'max' => 1000,
         'default' => "Personal attention\nStrong academic tracking\nEmotional and social development\nLeadership and communication skills\nA balanced, joyful school experience"],
        ['key' => 'approach_closing', 'group' => 'Our approach', 'label' => 'Text after the list', 'type' => 'textarea', 'max' => 600,
         'default' => 'Meridian School Kompally is a promise: an education that is academically strong, globally relevant, emotionally supportive, and personally empowering. You are in the right place.'],
    ...photo_fields('approach', 'Our approach', 'about-teacher', 'A teacher guiding students as they work at their desks'),
    ],
    seo_fields('Best CBSE School In Kompally Hyderabad | IB School Hyderabad', 'IB & CBSE School in Kompally, Hyderabad. Offering a well-rounded curriculum, modern facilities, and a nurturing environment to foster student growth.')
)];
