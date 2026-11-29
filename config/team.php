<?php

/*
 * Mga gumawa ng system, para sa public About page.
 * Static lang ito: walang database, walang form, kaya walang puwedeng galawin ng users.
 * Ang photo ay filename sa public/imgs/team/ (WebP, square, mga 400x400).
 */
return [
    'course' => 'BSCS 3A',

    'members' => [
        [
            'name' => 'Andreana Isabel Gaces',
            'photo' => 'gaces.webp',
            'role' => 'Backend Developer & Documentation',
            'details' => 'Builds most of the backend with her partner, helps on the frontend, and writes the project documentation.',
        ],
        [
            'name' => 'Yhessamine Khym Moguies',
            'photo' => 'moguies.webp',
            'role' => 'Frontend Developer & Documentation Reviewer',
            'details' => 'Builds most of the frontend with her partner, helps on the backend, and double-checks the documentation.',
        ],
        [
            'name' => 'Jannah Andrea Lingan',
            'photo' => 'lingan.webp',
            'role' => 'Diagrams & Feedback Recorder',
            'details' => 'Makes the diagrams for the documentation and the system, and records every mistake and advice given to the team.',
        ],
        [
            'name' => 'Stephen Gian Pineda',
            'photo' => 'pineda.webp',
            'role' => 'Diagrams & Tester',
            'details' => 'Makes the diagrams for the documentation and the system, and tests the system to look for errors.',
        ],
    ],
];