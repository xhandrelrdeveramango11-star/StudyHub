<?php
// Fixed settings used across StudyHub. Change values here, not inside pages.

const APP_NAME     = 'StudyHub';
const TERMS_VERSION = '1.1';

// ----- Accounts -----
const EMAIL_DOMAIN           = '@gmail.com';   // email must look like name@gmail.com (not verified yet)
const NICKNAME_MIN           = 3;
const NICKNAME_MAX           = 30;
const NICKNAME_PATTERN       = '/^[A-Za-z0-9_.]+$/';
const NICKNAME_COOLDOWN_DAYS = 30;             // nickname can be changed once per 30 days
const AGE_MIN                = 10;
const AGE_MAX                = 100;
const PASSWORD_MIN           = 8;
const USER_TYPES             = ['student', 'teacher'];
const COURSE_OTHER           = 'Other';

// Courses shown for college students ("Other" lets them type their own)
const COURSES = [
    'BS Information Technology', 'BS Computer Science', 'BS Mathematics',
    'BS Architecture', 'BS Civil Engineering', 'BS Computer Engineering',
    'BS Electrical Engineering', 'BS Mechanical Engineering',
    'BS Nursing', 'BS Medical Technology', 'BS Pharmacy',
    'BS Business Administration', 'BS Accountancy',
    'BS Secondary Education', 'BS Elementary Education',
    'BS Psychology', 'BS Criminology', 'BS Hospitality Management',
    COURSE_OTHER,
];

// ----- Rooms -----
const ROOM_NAME_MAX      = 80;
const ROOM_DESC_MAX      = 300;
const ROOM_MAX_MEMBERS   = 50;
const ROOM_VISIBILITIES  = ['public', 'private'];

// ----- Image uploads -----
// The browser lets the user pick a photo up to 50 MB, shrinks it, and uploads the small copy.
// InfinityFree rejects files over 10 MB and POST bodies over about 30 MB, so the server limit stays lower.
const MAX_PICK_BYTES         = 52428800;   // 50 MB: largest original the browser will accept
const SERVER_MAX_IMAGE_BYTES = 8388608;    // 8 MB: largest file PHP will accept after shrinking
const POST_IMAGE_MAX_PX      = 2048;       // longest side of a post image after shrinking
const AVATAR_MAX_PX          = 512;        // longest side of a profile picture
const IMAGE_QUALITY          = 0.85;       // JPEG/WebP quality used by the browser (0 to 1)
const ALLOWED_IMAGE_TYPES    = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const UPLOAD_DIR_AVATARS     = 'uploads/avatars/';
const UPLOAD_DIR_POSTS       = 'uploads/private_posts/';  // ALL post images: blocked from direct access, served by serve_image.php

// ----- Study calendar -----
const WEEK_STARTS_ON    = 1;               // 1 = Monday
const STUDY_LEVEL_MINUTES = [30, 60, 120]; // level1 <30, level2 30-59, level3 60-119, level4 120+

// ----- Moderation -----
const WARNINGS_FOR_DEACTIVATION = 3;       // within the same calendar month
const VIOLATION_CATEGORIES = [
    'Disrespectful or harassing behavior',
    'Inappropriate content',
    'Sharing personal contact information',
    'Impersonation or fake account',
    'Academic dishonesty (cheating)',
    'Misleading academic information',
    'Spam',
    'Other',
];
const REPORT_REASONS = [
    'Inappropriate content',
    'Harassment or bullying',
    'Personal information shared',
    'Cheating or exam answers',
    'Misleading information',
    'Spam',
    'Other',
];

// ----- Misc -----
const PER_PAGE               = 10;      // posts per page
const STUDY_MIN_SECONDS      = 60;      // timer sessions shorter than 1 minute are not saved
const STUDY_MAX_SECONDS      = 57600;   // 16 hours max for one timer session
const MANUAL_MAX_SECONDS     = 86400;   // 24 hours max for one manual entry
const ASSET_VERSION          = '3';     // bump to force browsers to reload CSS/JS

// ----- Help and support -----
const PROBLEM_CATEGORIES = [
    'Something is not working',
    'Problem with my account',
    'Problem with a post, comment or user',
    'Suggestion or idea',
    'Other',
];

const SUPPORT_EMAIL = 'StudyHubServices@gmail.com';   // shown in Settings > Help and Support Center

// ----- StudyHub ID: a permanent, unique ID for every member (used to add people to rooms) -----
const PUBLIC_ID_PREFIX   = 'SH-';
const PUBLIC_ID_LENGTH   = 6;
const PUBLIC_ID_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';   // no 0, O, 1 or I, so IDs are easy to read and type
