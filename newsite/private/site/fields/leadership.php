<?php
return ['label' => 'Leadership Team', 'fields' => array_merge(
    hero_fields('About Meridian School', 'Meridian Leadership', 'Meet the leaders who shape excellence and inspire the next generation at Meridian School, Kompally.', 'about-assembly'),
    [
        ['key' => 'leaders', 'group' => 'Leaders', 'label' => 'Leaders', 'type' => 'list', 'item' => 'Leader', 'add' => true,
         'hint' => 'Leave a blank line between paragraphs of a bio. Upload a portrait in Photos & files first, then choose it here.',
         'fields' => [
             ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'max' => 120, 'required' => true],
             ['key' => 'role', 'label' => 'Role', 'type' => 'text', 'max' => 120, 'required' => true],
             ['key' => 'bio', 'label' => 'Biography', 'type' => 'textarea', 'max' => 6000, 'required' => true],
             ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'required' => true, 'hint' => 'A portrait works best.'],
         ],
         'default' => [
             ['name' => 'Ms. Renuka Butta', 'role' => 'Founder, Meridian Schools', 'image' => 'leader-renuka', 'show' => true, 'bio' => implode("\n\n", [
                 'Ms. Renuka Butta is a passionate educationist and visionary leader committed to redefining quality education. As the Founder of Meridian School, Kompally, she envisioned an institution that goes beyond traditional academics to nurture confident, compassionate, and future-ready individuals.',
                 'With a strong belief that education is the foundation for lifelong success, she established Meridian School with a focus on holistic development, integrating academic excellence, innovation, values, and character-building. Her leadership emphasises creating a safe, inspiring, and student-centred environment where every child is encouraged to explore their potential.',
                 'Under her guidance, Meridian School, Kompally has grown into a progressive learning space equipped with modern infrastructure, advanced learning methodologies, and a culture that promotes creativity, critical thinking, and global awareness.',
                 'Ms. Renuka Butta remains deeply committed to purpose-driven education, continuous improvement, and inclusivity. She believes that every child deserves equal opportunities to thrive and that empowered educators are key to shaping empowered learners. Her mission is to create leaders of tomorrow who are confident, responsible, and prepared for the challenges of a dynamic world.',
             ])],
             ['name' => 'Ms. Lalitha Naidu Injety', 'role' => 'President, Meridian Group of Schools', 'image' => 'leader-lalitha', 'show' => true, 'bio' => implode("\n\n", [
                 'Ms. Lalitha Naidu Injety is a distinguished educationist with nearly 40 years of experience in shaping academic excellence. Holding a Master of Philosophy in Education, she began her leadership journey as the Founder Principal of Shadan Group of Modern Schools and later led the Diamond Jubilee High School, Hyderabad, an Aga Khan institution. As Regional Head for Aga Khan Education Service, she managed schools across Southern India and partnered with the Government of Andhra Pradesh on education outreach programmes.',
                 'A Master Trainer with certifications from prestigious institutions like Phillips Andover, USA, and Queen’s University, Canada, she has always prioritised professional development. In 2009, as Principal of Meridian School, Madhapur, she transformed it into one of Hyderabad’s leading schools.',
                 'Currently, as President of Meridian Schools, Hyderabad, Ms. Lalitha Naidu remains committed to her core values of purpose, passion, and pedagogy. She is a strong advocate for inclusivity in education, ensuring that no child is left behind, and continues to inspire educational excellence through her leadership.',
             ])],
             ['name' => 'Ms. Michelle Pepper', 'role' => 'Founder Principal, Meridian School Kompally', 'image' => 'principal', 'show' => true, 'bio' => implode("\n\n", [
                 'Ms. Michelle Pepper is the Founder Principal of Meridian School, Kompally, bringing over 18 years of rich and diverse experience in education, counselling psychology, leadership, and school transformation. Having previously served as the Headmistress of Meridian School, Banjara Hills, she now leads the Kompally branch with vision, purpose, and passion.',
                 'A dynamic educational leader, teacher trainer, and psychologist, Ms. Michelle has positively impacted the lives of more than 5,000 students from diverse backgrounds, nurturing confidence, resilience, and a growth mindset. Her academic foundation includes an M.A. in Psychology, an MBA in HR & Marketing, and a PGDM in Counselling, Guidance, and Inclusive Education.',
                 'With global exposure ranging from her early professional experience at IBM, Mumbai, to serving as a Communication Executive in Singapore and as a faculty member at Clique College, Maldives, she brings a broad, international perspective to education. Rooted in a disciplined background influenced by the armed forces ethos, she integrates structure, integrity, and accountability into the school culture, while leading with empathy and compassion.',
                 'An advocate of inclusive learning, student voice, and experiential education, Ms. Michelle has spearheaded platforms such as TEDx events, Model United Nations (MUN), and Entrepreneurship Summits, and has been invited as a speaker on prominent platforms including Azim Premji University.',
                 'Under her leadership, Meridian School, Kompally is envisioned as a future-ready, inclusive, and values-driven institution where excellence is nurtured, individuality is celebrated, and every learner is prepared to thrive in a dynamic global world.',
             ])],
         ]],
    ],
    seo_fields('Leadership Team | Meridian School Kompally Hyderabad', 'Meet the leadership team at Meridian School, Kompally—President, Founder, and Founder Principal driving excellence and holistic education.')
)];
