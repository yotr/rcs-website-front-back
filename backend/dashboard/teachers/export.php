<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();

// Only editors and admins can export
if (!canManageGallery()) {
    setFlash('error', 'You do not have permission to export teachers.');
    header('Location: /backend/dashboard/teachers/index.php');
    exit;
}

require_once __DIR__ . '/../../api/TeacherRepository.php';

$repository = new TeacherRepository(Database::connection());

// Get all teachers
$teachers = $repository->getAll();

// Set headers for Excel download
$filename = 'teachers_export_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Add BOM for UTF-8 to ensure Excel displays special characters correctly
echo "\xEF\xBB\xBF";

// Open output stream
$output = fopen('php://output', 'w');

// Write header row
fputcsv($output, ['Name', 'Position', 'Email', 'Nationality'], ',');

// Write data rows
foreach ($teachers as $teacher) {
    fputcsv($output, [
        $teacher['name'] ?? '',
        $teacher['title'] ?? '',
        $teacher['email'] ?? '',
        $teacher['nationality'] ?? '',
    ], ',');
}

fclose($output);
exit;

