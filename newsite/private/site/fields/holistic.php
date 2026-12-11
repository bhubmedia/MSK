<?php
return ['label' => 'Holistic Education', 'fields' => array_merge(
    hero_fields('Academics', 'Holistic Education at Meridian School, Kompally',
        'Holistic education at Meridian goes beyond textbooks, examinations, and traditional learning methods. It shapes the mind, body, emotions, values, creativity, and character of every child.', 'holistic-why'),
    [
        ['key' => 'intro_title', 'group' => 'Introduction', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'Education for the whole child'],
        ['key' => 'intro_body', 'group' => 'Introduction', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'required' => true, 'hint' => 'Leave a blank line between paragraphs.',
         'default' => "As one of the best holistic schools in Kompally, Hyderabad, we follow a student-centred approach that blends academics with life skills, sports with creativity, and discipline with emotional strength.\n\n"
            . "Our goal is simple: help children become confident learners, responsible individuals, and compassionate human beings. Through a balanced blend of IB and CBSE holistic learning approaches, students not only excel academically but also grow socially, mentally, and emotionally."],
    ],
    photo_fields('intro', 'Introduction', 'holistic', 'A teacher with young students exploring a model of teeth in class'),
    [
        ['key' => 'why_title', 'group' => 'Why Meridian', 'label' => 'Heading', 'type' => 'text', 'max' => 160, 'required' => true,
         'default' => 'Why Meridian is the best holistic school in Kompally, Hyderabad'],
        ['key' => 'why_body', 'group' => 'Why Meridian', 'label' => 'Text', 'type' => 'textarea', 'max' => 2500, 'required' => true, 'hint' => 'Leave a blank line between paragraphs.',
         'default' => "We integrate holistic development into every layer of the school experience. Our IB and CBSE programmes support whole-child development, balancing academics with creativity, sports, emotional well-being, and a global perspective.\n\n"
            . "With experienced teachers, a peaceful green campus, digital classrooms, sports facilities, well-equipped labs, and a caring school culture, every learner gets the guidance and environment they need to grow. Parents choose Meridian because we build confident communicators, emotionally strong individuals, ethical leaders, and compassionate global citizens, not only good results."],
        ['key' => 'why_points', 'group' => 'Why Meridian', 'label' => 'What we develop', 'type' => 'lines', 'hint' => 'One per line. Shown as small tags.',
         'default' => "Mind\nBody\nEmotions\nValues\nCreativity\nCharacter"],

        ['key' => 'stages_title', 'group' => 'Stages', 'label' => 'Heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => 'How holistic learning grows with your child'],
        ['key' => 'stages_intro', 'group' => 'Stages', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 400,
         'default' => 'From the first day of Pre-Primary to the last year of Senior School, the focus shifts as children grow.'],
        ['key' => 'stages', 'group' => 'Stages', 'label' => 'Stages', 'type' => 'list', 'item' => 'Stage', 'add' => true, 'fields' => [
            ['key' => 'label', 'label' => 'Small heading', 'type' => 'text', 'max' => 60, 'required' => true, 'hint' => 'For example The nurturing stage.'],
            ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true],
            ['key' => 'text', 'label' => 'Text', 'type' => 'textarea', 'max' => 1500, 'required' => true, 'hint' => 'Leave a blank line between paragraphs.'],
            ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'required' => true],
            ['key' => 'alt', 'label' => 'What the photo shows', 'type' => 'text', 'max' => 200, 'required' => true],
        ], 'default' => items(['label', 'title', 'text', 'image', 'alt'], [
            ['The nurturing stage', 'Pre-Primary',
             "The holistic journey begins the moment a young child steps into our Pre-Primary programme. Learning is rooted in curiosity, joy, exploration, and emotional comfort. Teachers act as gentle facilitators who guide children through storytelling, music, movement, free play, early numeracy, and sensory activities.\n\n"
             . "Rather than pushing academics early, we focus on communication, emotional independence, social behaviour, and imagination. This nurturing environment builds confidence, empathy, and a positive attitude toward learning.",
             'holistic-preprimary', 'Pre-primary children smiling and showing their paint-covered hands'],
            ['Academic and emotional development', 'Primary and Middle School',
             "Holistic education shifts from foundational nurturing to balanced academic and emotional growth. Subjects across our CBSE and IB programmes are taught through discussions, experiments, visual tools, research projects, and real-life applications.\n\n"
             . "Sports, performing arts, communication training, robotics, coding, and life skills are part of the weekly timetable. Children develop problem-solving, leadership, emotional balance, self-discipline, and independent thinking.",
             'ib-primary', 'Primary students learning with abacus frames in class'],
            ['The moulding stage', 'Senior School',
             "Senior School is where students are shaped into young adults ready for the world. They are guided to discover their strengths, passions, and career interests while building deeper academic mastery.\n\n"
             . "Through structured academics, IB-style inquiry, research projects, debates, internships, community programmes, and constant mentoring, students learn to manage time, make decisions, handle pressure, communicate well, and set long-term goals.",
             'cbse-lab', 'Students doing an experiment in the science lab'],
        ])],
    ],
    [faq_field([
        ['What is holistic education?', 'Holistic education focuses on the overall growth of a child: academically, emotionally, socially, physically, and creatively, rather than only exam-based learning.'],
        ['Why is Meridian considered the best holistic school in Kompally?', 'Holistic development runs through every part of school life at Meridian. Experienced teachers, a green campus, digital classrooms, sports facilities, labs, and a caring culture help every child grow as a confident communicator and an emotionally strong, ethical individual.'],
        ['How does holistic education help children?', 'It builds confidence, communication, emotional balance, problem-solving, and independent thinking alongside strong academics, so children are ready for life, not only for exams.'],
        ['Does holistic learning work with IB and CBSE?', 'Yes. Both programmes at Meridian are delivered with a whole-child approach that balances academics with creativity, sports, emotional well-being, and a global perspective.'],
        ['What programs support holistic development at Meridian?', 'Sports, performing arts, communication training, robotics, coding, and life skills are part of the weekly timetable, with debates, community programmes, and personality development sessions in Senior School.'],
        ['Is holistic education suitable for all age groups?', 'Yes. It starts with play, stories, and emotional comfort in Pre-Primary, grows into balanced academic and emotional development in Primary and Middle School, and becomes mentoring and real-world readiness in Senior School.'],
    ])],
    seo_fields('Holistic Education school Kompally | Whole-Child Development',
        'Meridian School Kompally offers holistic education focused on academics, creativity, emotional growth, sports, life skills, and real-world readiness.')
)];
