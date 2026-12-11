<?php
$photoCard = [
    ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true],
    ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'max' => 400, 'required' => true],
    ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'required' => true],
    ['key' => 'alt', 'label' => 'What the photo shows', 'type' => 'text', 'max' => 200, 'required' => true],
];
$pairsHint = 'One per line, written as Heading: short text.';
return ['label' => 'Activity Based Learning', 'fields' => array_merge(
    hero_fields('Academics', 'Activity-Based Learning at Meridian School Kompally',
        'Activity-based learning is not a classroom strategy here. It is a learning culture. Every corridor, lab, studio, and open space on our 6-acre campus is designed to make children move, explore, question, build, and create.', 'campus-steam'),
    [
        ['key' => 'intro_title', 'group' => 'Learning by doing', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Learning by doing, not memorising'],
        ['key' => 'intro_body', 'group' => 'Learning by doing', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'required' => true, 'hint' => 'Leave a blank line between paragraphs.',
         'default' => "In a world that rewards problem-solvers and thinkers, we make sure our learners don't just memorise. They connect concepts to life. As one of the best activity-based learning schools in Kompally, Hyderabad, we believe real understanding happens only when children learn by doing.\n\n"
            . "Traditional classrooms teach children what to learn. Activity-based learning teaches them how to learn. Through hands-on experiments, collaborative projects, real-world problem-solving, and creative expression, students develop critical thinking, communication skills, and the confidence to apply knowledge beyond the classroom."],
        ['key' => 'intro_points', 'group' => 'Learning by doing', 'label' => 'Key ideas', 'type' => 'lines', 'hint' => 'One per line. Shown as small tags.',
         'default' => "Exploration\nInquiry\nCreativity\nHands-on learning\nReal-world connection"],
    ],
    photo_fields('intro', 'Learning by doing', 'blog-early-years', 'Senior students gathered around a table in the physics lab'),
    [
        ['key' => 'subjects_title', 'group' => 'Subjects', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'How we redefined the learning experience'],
        ['key' => 'subjects_intro', 'group' => 'Subjects', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 400,
         'default' => 'Every lesson becomes an experience, every concept a discovery, and every student an active participant in their own learning.'],
        ['key' => 'subjects', 'group' => 'Subjects', 'label' => 'Subjects', 'type' => 'list', 'item' => 'Subject', 'add' => true, 'fields' => $photoCard, 'default' => items(['title', 'text', 'image', 'alt'], [
            ['Science', 'Hands-on laboratory experiences that bring scientific concepts to life.', 'blog-environment', 'Students in lab coats doing an experiment in the chemistry lab'],
            ['Maths', 'Visual and tactile exploration of mathematical concepts.', 'subject-math', 'Teacher using an abacus and the smart board in a maths class'],
            ['Languages', 'Interactive language learning through creative expression.', 'subject-language', 'A student matching letter tiles laid out on a desk'],
            ['Technology', 'Problem-solving through building and programming.', 'technology-lab', 'A student looking through a telescope'],
        ])],

        ['key' => 'spaces_title', 'group' => 'Campus', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'A campus designed for experience'],
        ['key' => 'spaces_intro', 'group' => 'Campus', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 400,
         'default' => 'Our 6-acre campus has purpose-built spaces that inspire curiosity and make hands-on exploration part of every day.'],
        ['key' => 'spaces', 'group' => 'Campus', 'label' => 'Spaces', 'type' => 'list', 'item' => 'Space', 'add' => true, 'fields' => $photoCard, 'default' => items(['title', 'text', 'image', 'alt'], [
            ['Smart AC classrooms', 'Built for interaction, with digital boards, comfortable seating, and collaborative learning spaces.', 'blog-preschool', 'Teacher showing a world map on the smart board to her class'],
            ['STEAM & innovation labs', 'Where ideas become experiments, with technology for hands-on discovery.', 'campus-steam', 'Teacher and students working on a project in the STEAM lab'],
            ['Robotics & coding (CognoSpace)', 'Problem-solving and creation through programming, robotics kits, and computational thinking.', 'gallery-coding', 'A student working at a computer in the computer lab'],
            ['Art & music studios', 'Painting, music, dance, and drama, with our INDFAME and Torrins partnerships.', 'art-music', 'Students colouring with crayons at a table in the art room'],
            ['Sports infrastructure', 'Movement-based learning with football, basketball, athletics, and swimming.', 'campus-sport', 'Students running on the outdoor sports court'],
            ['Digital, child-safe campus', 'CCTV monitoring, secure access, and digital safety protocols.', 'campus-care', 'Teacher helping young children with a classroom activity'],
        ])],

        ['key' => 'stages_title', 'group' => 'Stages', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Learning by doing at every age'],
        ['key' => 'stages', 'group' => 'Stages', 'label' => 'Stages', 'type' => 'list', 'item' => 'Stage', 'add' => true, 'fields' => [
            ['key' => 'label', 'label' => 'Ages or grades', 'type' => 'text', 'max' => 40, 'required' => true],
            ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true],
            ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'max' => 1500, 'required' => true],
            ['key' => 'points', 'label' => 'Highlights', 'type' => 'lines', 'hint' => $pairsHint],
            ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'required' => true],
            ['key' => 'alt', 'label' => 'What the photo shows', 'type' => 'text', 'max' => 200, 'required' => true],
        ], 'default' => items(['label', 'title', 'text', 'points', 'image', 'alt'], [
            ['Ages 3 – 6', 'Early Years: exploring the world through touch, sound and play',
             'For our youngest learners, activity-based learning is the core of the Early Years programme. Instead of worksheets and rigid routines, children discover the world through stories, hands-on toys, sensory activities, music and movement, art, show-and-tell, and imaginative play. Teachers guide them gently, so they feel safe, curious, and free to explore.',
             "Sensory activities: Touch, feel, and explore\nStorytelling & music: Language through rhythm\nMovement play: Learning through motion\nEarly numeracy: Numbers through play\nEmotional comfort: A safe, nurturing space\nConfidence building: Celebrating every step",
             'early-explore-2', 'Pre-primary children clapping and cheering together'],
            ['Grades 1 – 8', 'Primary & Middle School: turning concepts into experiences',
             'Learning becomes deeper and more structured. Lessons include experiments, visual tools, project work, small-group discussions, integrated arts, storytelling, field interactions, coding, robotics, and life-skill activities. Every unit ends with children showing what they learned, through presentations, models, creative projects, or problem-solving tasks.',
             "Experiments: Hands-on laboratory experiences\nProject work: Collaborative learning projects\nDiscussions: Critical thinking forums\nIntegrated arts: Learning through creativity\nField interactions: Real-world exploration\nStudent showcase: Every unit ends with a presentation",
             'concepts-2', 'A teacher checking students\' work at their desks'],
            ['Grades 9 – 12', 'Senior School: real-world thinking and independent learning',
             'Activity-based learning becomes research-driven, collaborative, and future-ready. Students design projects, run experiments, present case studies, interpret data, build prototypes, and take part in debates, community service, and leadership activities. They don\'t just learn answers. They learn how to ask the right questions.',
             "Research-driven learning\nCase studies & prototypes\nDebates & discussions\nCommunity service",
             'why-3', 'Students and their teacher doing an experiment in the science lab'],
        ])],

        ['key' => 'why_title', 'group' => 'Why it works', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true,
         'default' => 'Why activity-based learning works so well at Meridian'],
        ['key' => 'why_body', 'group' => 'Why it works', 'label' => 'Text', 'type' => 'textarea', 'max' => 1500,
         'default' => 'Meridian Kompally is built for experiential learning. Our campus, teachers, curriculum, and partnerships all support interactive education, so every element lets students turn theory into understanding.'],
        ['key' => 'why_points', 'group' => 'Why it works', 'label' => 'Reasons', 'type' => 'lines', 'hint' => $pairsHint,
         'default' => "Smart classrooms: Interaction through digital learning\nSTEAM & innovation labs: Ideas turned into experiments\nRobotics & coding: Problem-solving with CognoSpace\nArt & music: Creativity with INDFAME and Torrins\nLife skills: Emotional intelligence with Lean Hyphen\nSports infrastructure: Discipline and resilience\nDigital, child-safe campus: Safe, research-based learning"],

        ['key' => 'difference', 'group' => 'The Meridian difference', 'label' => 'Statement', 'type' => 'lines', 'hint' => 'One sentence per line. The last line is highlighted.',
         'default' => "We don't ask children to sit still and listen.\nWe ask them to imagine, build, question, explore, experiment, create, and grow.\nThis is learning that stays.\nThis is education for life, not just exams."],
    ],
    [faq_field([
        ['What makes Meridian Kompally known for activity-based learning?', 'Activity-based learning is our learning culture, not a single method. Smart classrooms, STEAM and innovation labs, robotics and coding, art and music studios, and sports facilities across our 6-acre campus let children learn by doing.'],
        ['How does activity-based learning improve academic performance?', 'When children experiment, build, and present, they understand concepts instead of memorising them. That understanding lasts longer and helps them apply what they know in new situations.'],
        ['Does activity-based learning suit IB and CBSE programmes?', 'Yes. It fits IB\'s inquiry-led approach and the NEP-aligned CBSE framework, and helps students in both apply concepts to real-life contexts.'],
        ['Are activity-based methods used in all subjects?', 'Yes. Science, Maths, Languages, and Technology all use hands-on activities, projects, and presentations, and every unit ends with students showing what they learned.'],
        ['How does Meridian ensure safety during activities?', 'Activities are guided by teachers, and the campus is child-safe, with CCTV monitoring, secure access, and digital safety protocols.'],
        ['Why is activity-based learning important in modern education?', 'The world rewards problem-solvers and thinkers. Learning by doing builds critical thinking, communication, collaboration, and the confidence to use knowledge beyond the classroom.'],
    ])],
    seo_fields('Activity-Based Learning school Kompally | Meridian Hyderabad',
        'Discover activity-based learning at Meridian Kompally. Hands-on learning, STEAM labs, robotics, sports, and real-world experiences that strengthen understanding.')
)];
