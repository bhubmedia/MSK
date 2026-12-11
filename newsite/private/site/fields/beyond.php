<?php
$photoCard = [
    ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true],
    ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'max' => 400, 'required' => true],
    ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'required' => true],
    ['key' => 'alt', 'label' => 'What the photo shows', 'type' => 'text', 'max' => 200, 'required' => true],
];
return ['label' => 'Beyond Academics', 'fields' => array_merge(
    hero_fields('Beyond academics', 'Beyond Education at Meridian School Kompally',
        'Learning does not end when textbooks close. Our focus goes beyond education, into experiences that shape confidence, character, creativity, resilience, and emotional strength.', 'beyond-academics'),
    [
        ['key' => 'campus_title', 'group' => 'Campus', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Campus: a space designed for growth'],
        ['key' => 'campus_intro', 'group' => 'Campus', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 800,
         'default' => 'Our 6-acre campus breathes curiosity, creativity, and discovery. From smart AC classrooms to STEAM and innovation labs, every corner encourages children to observe, build, experiment, move, and imagine.'],
        ['key' => 'campus', 'group' => 'Campus', 'label' => 'Spaces', 'type' => 'list', 'item' => 'Space', 'add' => true, 'fields' => $photoCard, 'default' => items(['title', 'text', 'image', 'alt'], [
            ['STEAM & innovation lab', 'Hands-on robotics, coding, and scientific exploration.', 'campus-steam', 'Teacher and students working on a project in the STEAM lab'],
            ['AC smart classrooms', 'Digital learning with interactive whiteboards.', 'about-smartboard', 'A student working on a large touch-screen smart board in class'],
            ['Art & music studios', 'Creative expression through visual and performing arts.', 'gallery-guitar', 'A music teacher playing the guitar for a group of young students'],
            ['World-class library', 'Developing thinkers and independent learners.', 'concepts-2', 'A teacher checking students\' work at their desks'],
        ])],
        ['key' => 'campus_note', 'group' => 'Campus', 'label' => 'Closing line', 'type' => 'text', 'max' => 200,
         'default' => 'A digital, child-safe, future-ready campus that combines global learning with Indian values.'],

        ['key' => 'sports_title', 'group' => 'Sports', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Sports: building strength, discipline and confidence'],
        ['key' => 'sports_body', 'group' => 'Sports', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'required' => true, 'hint' => 'Leave a blank line between paragraphs.',
         'default' => "Sports at Meridian Kompally are more than physical activities. They're life lessons. With one of the finest sports infrastructures in Kompally, students build discipline, teamwork, focus, and resilience through daily practice and structured coaching.\n\n"
            . "Coaching Beyond, our cricket academy partner, offers advanced training for aspiring athletes. Through sports, students develop confidence, leadership, emotional balance, and mental toughness."],
        ['key' => 'sports_facilities', 'group' => 'Sports', 'label' => 'Facilities', 'type' => 'lines', 'hint' => 'One per line.',
         'default' => "Mini Olympic-size swimming pool\nFull soccer ground\nCricket nets\nPickleball and basketball courts\nSkating and archery\nIndoor games"],
        ['key' => 'sports_photos', 'group' => 'Sports', 'label' => 'Photos', 'type' => 'list', 'item' => 'Photo', 'add' => true, 'fields' => [
            ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'required' => true],
            ['key' => 'alt', 'label' => 'What the photo shows', 'type' => 'text', 'max' => 200, 'required' => true],
        ], 'default' => items(['image', 'alt'], [
            ['sports-character', 'Students roller skating around cones on the skating rink'],
            ['gallery-cricket', 'Students practising cricket, with a batter facing the bowler'],
            ['sports-2', 'Students playing basketball on the outdoor court'],
        ])],

        ['key' => 'fitness_title', 'group' => 'Health & fitness', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true,
         'default' => 'Health & fitness: wellness that shapes the whole child'],
        ['key' => 'fitness_body', 'group' => 'Health & fitness', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'required' => true,
         'default' => "Health and fitness are woven into daily routines. A structured Physical Education curriculum, trained instructors, and a safe sports environment give every child, from Pre-Primary to Senior School, the chance to move, play, and grow strong.\n\n"
            . "Swimming, running, skating, yoga, fitness drills, and outdoor play support overall wellness, and we put the same care into emotional intelligence, mindfulness, and stress-free learning."],
        ['key' => 'fitness_points', 'group' => 'Health & fitness', 'label' => 'Programmes', 'type' => 'lines', 'hint' => 'One per line, written as Heading: short text.',
         'default' => "Yoga & mindfulness: Daily practices for inner calm and focus\nStructured PE programme: Age-appropriate physical education for all\nSafe outdoor play: Secure spaces for natural exploration\nFitness routines: Healthy habits for life\nEmotional well-being: Nurturing positive mental health"],
    ],
    photo_fields('fitness', 'Health & fitness', 'about-yoga', 'Rows of students doing yoga on mats on the green school field'),
    [
        ['key' => 'early_title', 'group' => 'Pre-Primary', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true,
         'default' => 'Pre-Primary activities: where curiosity becomes confidence'],
        ['key' => 'early_body', 'group' => 'Pre-Primary', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'required' => true,
         'default' => "Our Early Years programme is built on the belief that children learn best through play, exploration, and hands-on activities, inspired by global early childhood practice and full of individual attention.\n\n"
            . "Each activity develops communication, creativity, emotional comfort, social skills, and early problem-solving. Our Pre-Primary classrooms are vibrant, child-safe, and full of chances to discover. This is where a lifelong love of learning begins."],
        ['key' => 'early_points', 'group' => 'Pre-Primary', 'label' => 'Activities', 'type' => 'lines', 'hint' => 'One per line.',
         'default' => "Music & movement\nStorytelling\nFree play\nArt exploration\nAV learning\nShow & Tell\nEarly numeracy"],
    ],
    photo_fields('early', 'Pre-Primary', 'early-explore-1', 'A young child counting beads on an abacus'),
    [
        ['key' => 'closing_title', 'group' => 'Closing', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'More than education. A journey of growth.'],
        ['key' => 'closing_body', 'group' => 'Closing', 'label' => 'Text', 'type' => 'textarea', 'max' => 1200,
         'default' => 'From campus design to sports training, health programmes to early learning, every part of Meridian is crafted to nurture the whole child and prepare students for life. That is why families who want more than academics choose us as one of the best holistic schools in Kompally, Hyderabad.'],
    ],
    [faq_field([
        ['What does "Beyond Education" mean at Meridian?', 'Learning doesn\'t end when textbooks close. Campus life, sports, health and fitness, the arts, and early-years activities all help children build confidence, character, creativity, and resilience.'],
        ['How does your campus support learning beyond books?', 'Smart AC classrooms, STEAM and innovation labs, art and music studios, and a library give children spaces to observe, build, experiment, move, and imagine.'],
        ['What sports facilities do students get?', 'A mini Olympic-size swimming pool, a full soccer ground, cricket nets, pickleball and basketball courts, and spaces for skating, archery, and indoor games. Coaching Beyond, our cricket academy partner, offers advanced training.'],
        ['How do you focus on student health and fitness?', 'A structured Physical Education curriculum with trained instructors, plus swimming, running, skating, yoga, fitness drills, and outdoor play. We also focus on mindfulness and emotional well-being.'],
        ['What activities are offered in Pre-Primary?', 'Music and movement, storytelling, free play, art exploration, AV learning, Show & Tell, early numeracy, and sensory activities.'],
        ['Why is Meridian considered one of the best holistic schools in Kompally?', 'Every part of school life, from campus design to sports, health programmes, and early learning, is built to nurture the whole child, not only academics.'],
    ])],
    seo_fields('Beyond Education School in Kompally | Campus, Sports, Activities',
        'Explore how Meridian School Kompally goes beyond education with sports, fitness, pre-primary activities, campus life, arts, STEAM, and holistic development.')
)];
