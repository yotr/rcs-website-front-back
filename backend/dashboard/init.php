<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../api/Database.php';
require_once __DIR__ . '/../api/GalleryRepository.php';
require_once __DIR__ . '/../api/EventRepository.php';
require_once __DIR__ . '/../api/ExperienceRepository.php';
require_once __DIR__ . '/../api/HighlightsRepository.php';
require_once __DIR__ . '/../api/TeacherRepository.php';
require_once __DIR__ . '/../api/LeadershipRepository.php';
require_once __DIR__ . '/../api/ReceptionRepository.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/auth.php';

