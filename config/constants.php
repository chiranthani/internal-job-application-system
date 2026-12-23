<?php

class AppConstants {

    const APP_NAME = "ABC Company";
    const APP_TAGLINE = "RECRUITMENT PLATFORM";
    const LOGO_IMG_PATH = "/assets/images/logo.png";

    // employee role types
    const ROLE_HR_ADMIN = 1;
    const ROLE_APPLICANT = 2;

    // statuses
    const ACTIVE_STATUS = 1;
    const INACTIVE_STATUS = 0;
    
    const EMPLOYMENT_TYPES = ['Full-time','Part-time','Contract','Internship'];

    // job post status
    const JOB_STATUS_DRAFT = 'DRAFT';
    const JOB_STATUS_PUBLISHED = 'PUBLISHED';
    const JOB_STATUS_CLOSED = 'CLOSED';

    // application statues
    const APPLICATION_STATUS = [
        'APPLIED' => 'Applied',
        'IN_REVIEW' => 'In Review',
        'INTERVIEW'=> 'Interview',
        'REJECTED'=> 'Rejected',
        'OFFERED'=> 'Offer Made',
        'OFFER_REJECTED'=> 'Offer Rejected',
        'OFFER_ACCEPTED'=> 'Offer Accepted',
        'WITHDRAWN' => 'Withdrawn',
        'HIRED'=> 'Hired'
    ];

    const OFFER_RESPONSE = [
        'ACCEPTED' => 'Offer Accepted',
        'REJECTED' => 'Offer Rejected'
    ];
  

    // Application stage transitions
    const APPLICATION_STAGE_TRANSITIONS = [

        'APPLIED' => [
            'IN_REVIEW',
            'REJECTED'
        ],
        'IN_REVIEW' => [
            'INTERVIEW',
            'REJECTED'
        ],
        'INTERVIEW' => [
            'INTERVIEW',
            'OFFERED',
            'REJECTED'
        ],
        'OFFERED' => [
            'OFFER_ACCEPTED',
            'OFFER_REJECTED'
        ],
        'OFFER_ACCEPTED' => [
            'HIRED',
            'WITHDRAWN',
        ],
        'OFFER_REJECTED' => ['WITHDRAWN'],
        'HIRED' => [],
        'REJECTED' => [],
        'WITHDRAWN' => []

    ];

    const TERMINAL_APPLICATION_STAGES = [
        'REJECTED',
        'WITHDRAWN',
        'HIRED'
    ];

    const NOTIFICATION_TYPES = [
        'NEW_APPLICATION',
        'INTERVIEW_SCHEDULED',
        'OFFER_MADE',
        'OFFER_ACCEPTED',
        'OFFER_REJECTED',
        'JOB_VACANCY'
    ];
}
