<?php
/**
 * Shared Validation & Sanitization Helpers for Internship Opportunities
 */

if (!function_exists('normalize_internship_image_url')) {
    function normalize_internship_image_url($url) {
        if (empty($url)) return '';
        $url = trim($url);
        if (preg_match('/drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?id=)([a-zA-Z0-9_-]+)/i', $url, $matches)) {
            return "https://lh3.googleusercontent.com/d/" . $matches[1];
        }
        return $url;
    }
}

if (!function_exists('is_valid_http_url')) {
    function is_valid_http_url($url) {
        $url = trim((string)$url);
        if ($url === '') return true;
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }
        if (empty($host) || (strpos($host, '.') === false && strtolower($host) !== 'localhost')) {
            return false;
        }
        return true;
    }
}

if (!function_exists('resolve_dropdown_with_other')) {
    function resolve_dropdown_with_other($selected, $custom, $default = '') {
        $selected = trim((string)$selected);
        $custom = trim((string)$custom);
        if ($selected === 'Other') {
            return $custom;
        }
        return $selected !== '' ? $selected : $default;
    }
}

if (!function_exists('parse_and_validate_internship_input')) {
    function parse_and_validate_internship_input($post, $isEdit = false, $defaultStatus = 'Draft') {
        $errors = [];

        $company_name = trim($post['company_name'] ?? '');
        $company_website = trim($post['company_website'] ?? '');
        $company_location = trim($post['company_location'] ?? '');
        $company_logo_url = trim($post['company_logo_url'] ?? '');

        $internship_title = trim($post['internship_title'] ?? '');
        $categoryRaw = trim($post['category'] ?? '');
        $categoryCustom = trim($post['category_custom'] ?? '');
        $category = resolve_dropdown_with_other($categoryRaw, $categoryCustom);

        $short_description = trim($post['short_description'] ?? '');
        $description = trim($post['description'] ?? '');
        $responsibilities = trim($post['responsibilities'] ?? '');
        $requirements = trim($post['requirements'] ?? '');
        $eligibility = trim($post['eligibility'] ?? '');

        $duration = trim($post['duration'] ?? '');

        $workModeRaw = trim($post['work_mode'] ?? 'Remote');
        $workModeCustom = trim($post['work_mode_custom'] ?? '');
        $work_mode = resolve_dropdown_with_other($workModeRaw, $workModeCustom, 'Remote');

        $location = trim($post['location'] ?? '');

        $stipendTypeRaw = trim($post['stipend_type'] ?? 'Paid');
        $stipendTypeCustom = trim($post['stipend_type_custom'] ?? '');
        $stipend_type = resolve_dropdown_with_other($stipendTypeRaw, $stipendTypeCustom, 'Paid');

        $stipend_amount = trim($post['stipend_amount'] ?? '');
        $openingsRaw = trim($post['openings'] ?? '');
        $openings = null;
        if ($openingsRaw !== '') {
            if (!ctype_digit($openingsRaw) || (int)$openingsRaw < 1) {
                $errors[] = "Number of openings must be a whole number of at least 1.";
            } else {
                $openings = (int)$openingsRaw;
            }
        }

        $start_date = !empty(trim($post['start_date'] ?? '')) ? trim($post['start_date']) : null;
        $application_deadline = trim($post['application_deadline'] ?? '');

        $application_email = trim($post['application_email'] ?? '');
        $application_url = trim($post['application_url'] ?? '');
        $contact_person = trim($post['contact_person'] ?? '');
        $contact_phone = trim($post['contact_phone'] ?? '');
        $application_instructions = trim($post['application_instructions'] ?? '');
        $poster_url = trim($post['poster_url'] ?? '');

        $project_title = trim($post['project_title'] ?? '');
        $project_description = trim($post['project_description'] ?? '');
        $project_technologies = trim($post['project_technologies'] ?? '');
        $project_outcomes = trim($post['project_outcomes'] ?? '');
        $project_url = trim($post['project_url'] ?? '');

        $is_public = !empty($post['is_public']) ? 1 : 0;
        $show_in_past = !empty($post['show_in_past']) ? 1 : 0;

        $status = trim($post['status'] ?? $defaultStatus);
        $valid_statuses = ['Draft', 'Published', 'Scheduled', 'Closed'];
        if (!in_array($status, $valid_statuses, true)) {
            $status = $defaultStatus;
        }

        $scheduled_at_raw = trim($post['scheduled_at'] ?? '');
        $scheduled_at = null;

        // Required field checks
        if ($company_name === '') $errors[] = "Company Name is required.";
        if ($internship_title === '') $errors[] = "Internship Title is required.";
        if ($category === '') {
            $errors[] = ($categoryRaw === 'Other')
                ? "Please specify a custom Category / Domain."
                : "Category / Domain is required.";
        }
        if ($workModeRaw === 'Other' && $workModeCustom === '') {
            $errors[] = "Please specify a custom Work Mode.";
        }
        if ($stipendTypeRaw === 'Other' && $stipendTypeCustom === '') {
            $errors[] = "Please specify a custom Stipend Type.";
        }
        if ($description === '') $errors[] = "Full Description is required.";
        if ($application_deadline === '') {
            $errors[] = "Application Deadline is required.";
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $application_deadline) || !strtotime($application_deadline)) {
            $errors[] = "Application Deadline must be a valid date.";
        }

        if ($start_date !== null && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) || !strtotime($start_date))) {
            $errors[] = "Expected Start Date must be a valid date.";
        }

        if (mb_strlen($short_description) > 300) {
            $errors[] = "Short Description must not exceed 300 characters.";
        }

        if ($short_description === '' && $description !== '') {
            $short_description = mb_substr(strip_tags($description), 0, 200) . '...';
        }

        // URL validations
        if (!is_valid_http_url($company_website)) {
            $errors[] = "Company Website URL must be a valid link starting with http:// or https://.";
        }
        if (!is_valid_http_url($application_url)) {
            $errors[] = "External Company Application URL must be a valid link starting with http:// or https://.";
        }
        if (!is_valid_http_url($company_logo_url)) {
            $errors[] = "Company Logo URL must be a valid link starting with http:// or https://.";
        }
        if (!is_valid_http_url($poster_url)) {
            $errors[] = "Announcement Poster / Brochure URL must be a valid link starting with http:// or https://.";
        }
        if (!is_valid_http_url($project_url)) {
            $errors[] = "Project URL must be a valid link starting with http:// or https://.";
        }

        // Email validation
        if ($application_email !== '' && !filter_var($application_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please provide a valid Application Email address.";
        }

        // Phone validation
        if ($contact_phone !== '') {
            $digitsOnly = preg_replace('/\D/', '', $contact_phone);
            if (!preg_match('/^[+\d\s().-]{7,25}$/', $contact_phone) || strlen($digitsOnly) < 7 || strlen($digitsOnly) > 15) {
                $errors[] = "Please enter a valid Contact Phone Number (7 to 15 digits).";
            }
        }

        // Deadline & Scheduled Publish validations
        $today = date('Y-m-d');
        if ($application_deadline !== '' && !$isEdit && $application_deadline < $today) {
            $errors[] = "Application Deadline cannot be in the past.";
        }

        if ($status === 'Scheduled') {
            if ($scheduled_at_raw === '') {
                $errors[] = "Please select a Scheduled Publish Date & Time.";
            } else {
                $schedTs = strtotime($scheduled_at_raw);
                if ($schedTs === false) {
                    $errors[] = "Scheduled Publish Date & Time is invalid.";
                } else {
                    if ($schedTs <= time()) {
                        $errors[] = "Scheduled Publish Date & Time must be in the future.";
                    }
                    if ($application_deadline !== '' && $schedTs > strtotime($application_deadline . ' 23:59:59')) {
                        $errors[] = "Scheduled Publish Date & Time cannot be after the Application Deadline.";
                    }
                    $scheduled_at = date('Y-m-d H:i:s', $schedTs);
                }
            }
        }

        return [
            'errors' => $errors,
            'data' => [
                'company_name' => $company_name,
                'company_website' => $company_website,
                'company_location' => $company_location,
                'company_logo_url' => normalize_internship_image_url($company_logo_url),
                'internship_title' => $internship_title,
                'category' => $category,
                'short_description' => $short_description,
                'description' => $description,
                'responsibilities' => $responsibilities,
                'requirements' => $requirements,
                'eligibility' => $eligibility,
                'duration' => $duration,
                'work_mode' => $work_mode,
                'location' => $location,
                'stipend_type' => $stipend_type,
                'stipend_amount' => $stipend_amount,
                'openings' => $openings,
                'start_date' => $start_date,
                'application_deadline' => $application_deadline,
                'application_email' => $application_email,
                'application_url' => $application_url,
                'contact_person' => $contact_person,
                'contact_phone' => $contact_phone,
                'application_instructions' => $application_instructions,
                'poster_url' => normalize_internship_image_url($poster_url),
                'project_title' => $project_title,
                'project_description' => $project_description,
                'project_technologies' => $project_technologies,
                'project_outcomes' => $project_outcomes,
                'project_url' => $project_url,
                'is_public' => $is_public,
                'show_in_past' => $show_in_past,
                'status' => $status,
                'scheduled_at' => $scheduled_at,
            ]
        ];
    }
}

if (!function_exists('process_internship_gallery_inserts')) {
    /**
     * Save newly queued gallery rows from either uploaded files or Image/Google Drive URLs.
     */
    function process_internship_gallery_inserts(PDO $pdo, $internshipId, $galleryDir, array $allowedExts, $startSort = 0) {
        $captions   = $_POST['gallery_captions'] ?? [];
        $categories = $_POST['gallery_categories'] ?? [];
        $urls       = $_POST['gallery_image_urls'] ?? [];
        $files      = $_FILES['gallery_images'] ?? [];

        $maxIdx = max(
            is_array($captions) ? count($captions) : 0,
            is_array($categories) ? count($categories) : 0,
            is_array($urls) ? count($urls) : 0,
            (isset($files['name']) && is_array($files['name'])) ? count($files['name']) : 0
        );
        if ($maxIdx <= 0) return;

        $stmtGal = $pdo->prepare("INSERT INTO internship_gallery (internship_id, image_path, caption, photo_category, sort_order) VALUES (?, ?, ?, ?, ?)");
        $sortOrder = (int)$startSort;

        for ($idx = 0; $idx < $maxIdx; $idx++) {
            $savedPath = '';
            $hasFile = isset($files['error'][$idx]) && $files['error'][$idx] === UPLOAD_ERR_OK;
            if ($hasFile) {
                $ext = strtolower(pathinfo((string)($files['name'][$idx] ?? ''), PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExts, true) && (($files['size'][$idx] ?? 0) <= 8 * 1024 * 1024)) {
                    $galFilename = 'gallery_' . $internshipId . '_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($files['tmp_name'][$idx], $galleryDir . $galFilename)) {
                        $savedPath = 'uploads/internships/gallery/' . $galFilename;
                    }
                }
            }

            if ($savedPath === '') {
                $rawUrl = trim((string)($urls[$idx] ?? ''));
                if ($rawUrl !== '' && is_valid_http_url($rawUrl)) {
                    $savedPath = normalize_internship_image_url($rawUrl);
                }
            }

            if ($savedPath !== '') {
                $stmtGal->execute([
                    $internshipId,
                    $savedPath,
                    trim((string)($captions[$idx] ?? '')),
                    trim((string)($categories[$idx] ?? '')),
                    $sortOrder++
                ]);
            }
        }
    }
}
