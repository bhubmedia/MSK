<?php
return ['label' => 'Thank-you page (after an enquiry)', 'fields' => [
    ['key' => 'title', 'group' => 'Message', 'label' => 'Heading', 'type' => 'text', 'max' => 80, 'required' => true, 'default' => 'Thank you!'],
    ['key' => 'message', 'group' => 'Message', 'label' => 'Message', 'type' => 'textarea', 'max' => 400, 'required' => true,
     'default' => 'We have received your submission. Our team will reach out shortly with the next steps.'],
    ['key' => 'response', 'group' => 'Message', 'label' => 'Response time line', 'type' => 'text', 'max' => 80, 'default' => '', 'hint' => 'Leave empty to show no line.'],
    ['key' => 'steps', 'group' => 'Next steps', 'label' => 'Steps', 'type' => 'list', 'item' => 'Step', 'add' => true,
     'fields' => [
         ['key' => 'title', 'label' => 'Step', 'type' => 'text', 'max' => 80, 'required' => true],
         ['key' => 'text', 'label' => 'Description', 'type' => 'text', 'max' => 200],
     ],
     'default' => [
         ['title' => 'Enquiry received', 'text' => 'Your form has been submitted and logged in our system.', 'show' => true],
         ['title' => 'Review by our team', 'text' => 'A team member checks the details and prepares the next step.', 'show' => true],
         ['title' => 'Call or email', 'text' => 'We contact you with guidance and any documents needed.', 'show' => true],
     ]],
]];
