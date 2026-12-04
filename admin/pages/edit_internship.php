<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../api/db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: manage_internships.php?error=" . urlencode("Invalid internship ID."));
    exit;
}

// Fetch record
$stmt = $pdo->prepare("SELECT * FROM internship_opportunities WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    header("Location: manage_internships.php?error=" . urlencode("Internship not found or has been deleted."));
    exit;
}

// Fetch existing gallery photos
$galStmt = $pdo->prepare("SELECT * FROM internship_gallery WHERE internship_id = ? ORDER BY sort_order ASC, id ASC");
$galStmt->execute([$id]);
$galleryPhotos = $galStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Edit Internship: " . $item['internship_title'];
require_once '../includes/layout_header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Edit Internship Opportunity</h1>
        <p>Updating specifications for <?php echo htmlspecialchars($item['internship_title']); ?> at <?php echo htmlspecialchars($item['company_name']); ?></p>
    </div>
    <div class="page-header-actions">
        <a href="manage_internships.php" class="btn-header"><i class="fa-solid fa-arrow-left"></i> Back to Internships</a>
    </div>
</div>

<div class="card">
    <form action="../api/edit_internship_action.php" method="POST" enctype="multipart/form-data" id="editInternshipForm">
        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">

        <!-- SECTION 1: Company Information -->
        <div class="form-section-title"><i class="fa-solid fa-building"></i> Section 1: Company Information</div>

        <div class="form-row">
            <div class="form-group">
                <label for="company_name">Company Name <span style="color: #ef4444;">*</span></label>
                <input type="text" id="company_name" name="company_name" required value="<?php echo htmlspecialchars($item['company_name']); ?>">
            </div>
            <div class="form-group">
                <label for="company_location">Company Location / Headquarters</label>
                <input type="text" id="company_location" name="company_location" value="<?php echo htmlspecialchars($item['company_location'] ?? ''); ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="company_logo">Company Logo (Replace File or Image URL)</label>
                <?php
                    $isLogoUrl = !empty($item['company_logo']) && preg_match('#^https?://#i', $item['company_logo']);
                ?>
                <div class="dual-media-inputs" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <input type="file" id="company_logo" name="company_logo" accept="image/jpeg,image/png,image/webp,image/gif" style="flex: 1; min-width: 170px;">
                    <input type="url" id="company_logo_url" name="company_logo_url" value="<?php echo $isLogoUrl ? htmlspecialchars($item['company_logo']) : ''; ?>" placeholder="Or paste Logo Image URL / Drive link" style="flex: 1.3; min-width: 200px;">
                </div>
                <span class="form-help">Upload a new file (max 5MB) OR paste an image / Google Drive link.</span>

                <?php if (!empty($item['company_logo'])): ?>
                    <div style="margin-top: 0.75rem; display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <img src="<?php echo htmlspecialchars($isLogoUrl ? $item['company_logo'] : '../../' . ltrim($item['company_logo'], '/')); ?>" alt="Current Logo" style="width: 44px; height: 44px; object-fit: contain; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc;">
                        <label class="remove-media-pill" for="remove_logo_cb">
                            <input type="checkbox" name="remove_logo" id="remove_logo_cb" value="1">
                            <span><i class="fa-solid fa-trash-can"></i> Remove current logo</span>
                        </label>
                    </div>
                <?php endif; ?>
                <div id="logoPreviewContainer" style="margin-top: 0.65rem; display: none;">
                    <p style="font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.25rem;">New Logo Preview:</p>
                    <img id="logoPreviewImg" src="" alt="Logo Preview" style="width: 44px; height: 44px; object-fit: contain; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc;">
                </div>
            </div>
            <div class="form-group">
                <label for="company_website">Company Website URL</label>
                <input type="url" id="company_website" name="company_website" value="<?php echo htmlspecialchars($item['company_website'] ?? ''); ?>" placeholder="https://example.com">
                <span class="form-help">Must start with http:// or https://</span>
            </div>
        </div>

        <!-- SECTION 2: Internship Information -->
        <div class="form-section-title"><i class="fa-solid fa-briefcase"></i> Section 2: Internship Information</div>

        <div class="form-row">
            <div class="form-group">
                <label for="internship_title">Internship Title <span style="color: #ef4444;">*</span></label>
                <input type="text" id="internship_title" name="internship_title" required value="<?php echo htmlspecialchars($item['internship_title']); ?>">
            </div>

            <div class="form-group">
                <?php
                $standardCategories = [
                    'Web Development', 'Mobile App Development', 'Artificial Intelligence / ML',
                    'Data Science & Analytics', 'Cloud & DevOps', 'UI/UX Design', 'Cyber Security',
                    'Embedded Systems / IoT'
                ];
                $isCustomCategory = !in_array($item['category'], $standardCategories);
                ?>
                <label for="category">Category / Domain <span style="color: #ef4444;">*</span></label>
                <select id="category" name="category" required>
                    <?php foreach($standardCategories as $scat): ?>
                        <option value="<?php echo htmlspecialchars($scat); ?>" <?php echo ($item['category'] === $scat) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($scat); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="Other" <?php echo $isCustomCategory ? 'selected' : ''; ?>>Other</option>
                </select>
                <div id="categoryCustomWrap" style="margin-top: 0.5rem; <?php echo $isCustomCategory ? 'display: block;' : 'display: none;'; ?>">
                    <input type="text" id="category_custom" name="category_custom" value="<?php echo $isCustomCategory ? htmlspecialchars($item['category']) : ''; ?>" placeholder="Enter custom category name">
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description">Short Description <span style="color: #ef4444;">*</span></label>
            <input type="text" id="short_description" name="short_description" required maxlength="300" value="<?php echo htmlspecialchars($item['short_description']); ?>">
            <span class="form-help" style="display: flex; justify-content: space-between; gap: 0.5rem;">
                <span>Shown on internship cards. Keep it concise.</span>
                <span id="shortDescCounter">0 / 300 characters</span>
            </span>
        </div>

        <div class="form-group">
            <label for="description">Full Description <span style="color: #ef4444;">*</span></label>
            <textarea id="description" name="description" required rows="5"><?php echo htmlspecialchars($item['description']); ?></textarea>
        </div>

        <div class="form-group">
            <label for="responsibilities">Key Responsibilities</label>
            <textarea id="responsibilities" name="responsibilities" rows="4"><?php echo htmlspecialchars($item['responsibilities'] ?? ''); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="requirements">Required Skills & Technologies</label>
                <textarea id="requirements" name="requirements" rows="4"><?php echo htmlspecialchars($item['requirements'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label for="eligibility">Eligibility Criteria</label>
                <textarea id="eligibility" name="eligibility" rows="4"><?php echo htmlspecialchars($item['eligibility'] ?? ''); ?></textarea>
            </div>
        </div>

        <!-- SECTION 3: Specifications -->
        <div class="form-section-title"><i class="fa-solid fa-sliders"></i> Section 3: Specifications</div>

        <div class="form-row">
            <div class="form-group">
                <label for="duration">Duration</label>
                <input type="text" id="duration" name="duration" value="<?php echo htmlspecialchars($item['duration'] ?? ''); ?>" placeholder="e.g. 3 Months, 6 Months">
            </div>

            <div class="form-group">
                <?php
                $standardWorkModes = ['Remote', 'On-site', 'Hybrid'];
                $savedWorkMode = trim($item['work_mode'] ?? 'Remote');
                $isCustomWorkMode = !empty($savedWorkMode) && !in_array($savedWorkMode, $standardWorkModes);
                ?>
                <label for="work_mode">Work Mode</label>
                <select id="work_mode" name="work_mode">
                    <?php foreach($standardWorkModes as $swm): ?>
                        <option value="<?php echo htmlspecialchars($swm); ?>" <?php echo ($savedWorkMode === $swm) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($swm); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="Other" <?php echo $isCustomWorkMode ? 'selected' : ''; ?>>Other</option>
                </select>
                <div id="workModeCustomWrap" style="margin-top: 0.5rem; <?php echo $isCustomWorkMode ? 'display: block;' : 'display: none;'; ?>">
                    <input type="text" id="work_mode_custom" name="work_mode_custom" value="<?php echo $isCustomWorkMode ? htmlspecialchars($savedWorkMode) : ''; ?>" placeholder="Specify custom work mode">
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="location">Location (City / Office)</label>
                <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($item['location'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="openings">Number of Openings</label>
                <input type="number" id="openings" name="openings" min="1" value="<?php echo htmlspecialchars($item['openings'] ?? ''); ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <?php
                $standardStipendTypes = ['Paid', 'Unpaid', 'Performance-based', 'Not disclosed'];
                $savedStipendType = trim($item['stipend_type'] ?? 'Paid');
                $isCustomStipend = !empty($savedStipendType) && !in_array($savedStipendType, $standardStipendTypes);
                ?>
                <label for="stipend_type">Stipend Type</label>
                <select id="stipend_type" name="stipend_type">
                    <?php foreach($standardStipendTypes as $sst): ?>
                        <option value="<?php echo htmlspecialchars($sst); ?>" <?php echo ($savedStipendType === $sst) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($sst); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="Other" <?php echo $isCustomStipend ? 'selected' : ''; ?>>Other</option>
                </select>
                <div id="stipendTypeCustomWrap" style="margin-top: 0.5rem; <?php echo $isCustomStipend ? 'display: block;' : 'display: none;'; ?>">
                    <input type="text" id="stipend_type_custom" name="stipend_type_custom" value="<?php echo $isCustomStipend ? htmlspecialchars($savedStipendType) : ''; ?>" placeholder="Specify custom stipend type">
                </div>
            </div>

            <div class="form-group">
                <label for="stipend_amount">Stipend Amount / Terms</label>
                <input type="text" id="stipend_amount" name="stipend_amount" value="<?php echo htmlspecialchars($item['stipend_amount'] ?? ''); ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="start_date">Expected Start Date</label>
                <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($item['start_date'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="application_deadline">Application Deadline <span style="color: #ef4444;">*</span></label>
                <input type="date" id="application_deadline" name="application_deadline" required value="<?php echo htmlspecialchars($item['application_deadline']); ?>">
                <span class="form-help">Active listings require this date to be today or in the future.</span>
            </div>
        </div>

        <!-- SECTION 4: Contact & Application Details -->
        <div class="form-section-title"><i class="fa-solid fa-paper-plane"></i> Section 4: Contact & Application Information</div>

        <div class="alert" id="contactWarningNotice" style="background: rgba(249,68,13,0.08); border: 1px solid rgba(249,68,13,0.25); color: #c2410c; margin-bottom: 1.25rem; font-size: 0.85rem;">
            <i class="fa-solid fa-circle-info"></i> <strong>Notice:</strong> At least one valid contact method (Email or Application URL) recommended.
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="application_email">Application Email</label>
                <input type="email" id="application_email" name="application_email" value="<?php echo htmlspecialchars($item['application_email'] ?? ''); ?>" placeholder="e.g. careers@company.com">
            </div>

            <div class="form-group">
                <label for="application_url">External Company Application URL</label>
                <input type="url" id="application_url" name="application_url" value="<?php echo htmlspecialchars($item['application_url'] ?? ''); ?>" placeholder="https://company.com/careers/apply">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="contact_person">Contact Person / Recruiter Name</label>
                <input type="text" id="contact_person" name="contact_person" value="<?php echo htmlspecialchars($item['contact_person'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="contact_phone">Contact Phone Number</label>
                <input type="text" id="contact_phone" name="contact_phone" value="<?php echo htmlspecialchars($item['contact_phone'] ?? ''); ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="application_instructions">Application Instructions</label>
            <textarea id="application_instructions" name="application_instructions" rows="3"><?php echo htmlspecialchars($item['application_instructions'] ?? ''); ?></textarea>
        </div>

        <!-- SECTION 5: Poster / Brochure -->
        <div class="form-section-title"><i class="fa-solid fa-file-image"></i> Section 5: Official Announcement Poster / Brochure</div>

        <div class="form-group">
            <label for="poster">Announcement Poster / Brochure (Replace Image / PDF or URL)</label>
            <?php
                $isPosterUrl = !empty($item['poster_path']) && preg_match('#^https?://#i', $item['poster_path']);
                $isPosterPdf = !empty($item['poster_path']) && (bool)preg_match('/\.pdf(\?.*)?$/i', $item['poster_path']);
                $posterSrc = $isPosterUrl ? $item['poster_path'] : '../../' . ltrim($item['poster_path'] ?? '', '/');
            ?>
            <div class="dual-media-inputs" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <input type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,.pdf" style="flex: 1; min-width: 200px;">
                <input type="url" id="poster_url" name="poster_url" value="<?php echo $isPosterUrl ? htmlspecialchars($item['poster_path']) : ''; ?>" placeholder="Or paste Poster / Brochure Image or PDF URL / Drive link" style="flex: 1.4; min-width: 240px;">
            </div>
            <span class="form-help">Max 10MB (JPG, PNG, WEBP, GIF, PDF) OR paste a direct image / PDF / Google Drive link.</span>

            <?php if (!empty($item['poster_path'])): ?>
                <div style="margin-top: 0.75rem;">
                    <p style="font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.35rem;">Current Poster / Brochure:</p>
                    <?php if ($isPosterPdf): ?>
                        <div style="display: inline-flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #cbd5e1; background: rgba(11, 83, 148, 0.06);">
                            <i class="fa-solid fa-file-pdf" style="font-size: 1.5rem; color: #ef4444;"></i>
                            <div>
                                <div style="font-size: 0.85rem; font-weight: 600;">PDF Brochure Attached</div>
                                <a href="<?php echo htmlspecialchars($posterSrc); ?>" target="_blank" rel="noopener noreferrer" style="font-size: 0.78rem; color: var(--brand-primary); font-weight: 600;">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Open Current PDF
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <img src="<?php echo htmlspecialchars($posterSrc); ?>" alt="Current Poster" style="max-height: 200px; border-radius: 8px; border: 1px solid #cbd5e1;">
                    <?php endif; ?>
                    <div style="margin-top: 0.65rem;">
                        <label class="remove-media-pill" for="remove_poster_cb">
                            <input type="checkbox" name="remove_poster" id="remove_poster_cb" value="1">
                            <span><i class="fa-solid fa-trash-can"></i> Remove current brochure / poster</span>
                        </label>
                    </div>
                </div>
            <?php endif; ?>

            <div id="posterPreviewContainer" style="margin-top: 1rem; display: none;">
                <p style="font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">New Brochure / Poster Preview:</p>
                <img id="posterPreviewImg" src="" alt="Poster Preview" style="max-height: 250px; border-radius: 8px; border: 1px solid #cbd5e1;">
                <div id="posterPdfPreview" style="display: none; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid #cbd5e1; background: rgba(11, 83, 148, 0.06); margin-top: 0.35rem;">
                    <i class="fa-solid fa-file-pdf" style="font-size: 1.5rem; color: #ef4444;"></i>
                    <div>
                        <div style="font-size: 0.85rem; font-weight: 600;">New PDF Brochure Selected</div>
                        <div id="posterPdfName" style="font-size: 0.78rem; color: #64748b; word-break: break-all;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 6: Project / Work Details (Optional) -->
        <div class="form-section-title"><i class="fa-solid fa-diagram-project"></i> Section 6: Project / Work Details <span style="font-size: 0.78rem; font-weight: 500; opacity: 0.75;">(Optional &mdash; ideal for archived / completed internships)</span></div>

        <div class="form-row">
            <div class="form-group">
                <label for="project_title">Project Title</label>
                <input type="text" id="project_title" name="project_title" value="<?php echo htmlspecialchars($item['project_title'] ?? ''); ?>" placeholder="e.g. Smart Attendance &amp; Lab Analytics Portal">
            </div>

            <div class="form-group">
                <label for="project_url">Project / Showcase URL</label>
                <input type="url" id="project_url" name="project_url" value="<?php echo htmlspecialchars($item['project_url'] ?? ''); ?>" placeholder="https://github.com/org/project or live URL">
                <span class="form-help">Optional live demo, repository, or documentation URL (must start with http:// or https://).</span>
            </div>
        </div>

        <div class="form-group">
            <label for="project_description">Project Description</label>
            <textarea id="project_description" name="project_description" rows="3" placeholder="Summarize the project scope, modules developed, or work completed during the internship..."><?php echo htmlspecialchars($item['project_description'] ?? ''); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="project_technologies">Technologies Used</label>
                <input type="text" id="project_technologies" name="project_technologies" value="<?php echo htmlspecialchars($item['project_technologies'] ?? ''); ?>" placeholder="e.g. PHP, MySQL, React, Docker, Python (comma or line separated)">
            </div>

            <div class="form-group">
                <label for="project_outcomes">Project Outcomes / Achievements</label>
                <textarea id="project_outcomes" name="project_outcomes" rows="2" placeholder="e.g. Reduced manual reporting time by 60%; deployed across 3 labs."><?php echo htmlspecialchars($item['project_outcomes'] ?? ''); ?></textarea>
            </div>
        </div>

        <!-- SECTION 7: Internship Photo Gallery (Optional) -->
        <div class="form-section-title"><i class="fa-solid fa-images"></i> Section 7: Internship Photo Gallery <span style="font-size: 0.78rem; font-weight: 500; opacity: 0.75;">(Optional)</span></div>

        <div class="form-group">
            <?php if (!empty($galleryPhotos)): ?>
                <label style="margin-bottom: 0.6rem; display: block;">Uploaded Photographs (<?php echo count($galleryPhotos); ?>)</label>
                <div class="admin-gallery-grid" style="margin-bottom: 1.25rem;">
                    <?php
                        $photoCategories = [
                            'Group Photograph',
                            'Internship Activities',
                            'Training Session',
                            'Project Demonstration',
                            'Closing Event',
                            'Certificate Distribution',
                            'Other'
                        ];
                    ?>
                    <?php foreach ($galleryPhotos as $gp):
                        $gpId = (int)$gp['id'];
                        $gpSrc = preg_match('#^https?://#i', $gp['image_path']) ? $gp['image_path'] : '../../' . ltrim($gp['image_path'], '/');
                        $gpLabel = !empty($gp['caption']) ? $gp['caption'] : (($gp['photo_category'] ?? 'Photo') . ' #' . $gpId);
                    ?>
                        <div class="admin-gallery-item" id="existing-gallery-item-<?php echo $gpId; ?>">
                            <div class="admin-gallery-thumb">
                                <img src="<?php echo htmlspecialchars($gpSrc); ?>" alt="<?php echo htmlspecialchars($gpLabel); ?>">
                            </div>
                            <div class="admin-gallery-body">
                                <label style="font-size: 0.72rem; margin: 0; color: var(--slate-text);">Category</label>
                                <select name="existing_gallery_categories[<?php echo $gpId; ?>]" style="font-size: 0.8rem; padding: 0.42rem 0.6rem;">
                                    <?php foreach ($photoCategories as $pCat): ?>
                                        <option value="<?php echo htmlspecialchars($pCat); ?>" <?php echo (($gp['photo_category'] ?? 'Group Photograph') === $pCat) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($pCat); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <label style="font-size: 0.72rem; margin: 0; color: var(--slate-text);">Caption</label>
                                <input type="text" name="existing_gallery_captions[<?php echo $gpId; ?>]" value="<?php echo htmlspecialchars($gp['caption'] ?? ''); ?>" placeholder="Optional caption..." style="font-size: 0.8rem; padding: 0.42rem 0.6rem;">
                                <label style="font-size: 0.72rem; margin: 0; color: var(--slate-text);">Replace File or Paste URL / Drive Link</label>
                                <input type="file" name="replace_gallery_images[<?php echo $gpId; ?>]" accept="image/jpeg,image/png,image/webp,image/gif" style="font-size: 0.75rem; padding: 0.35rem;">
                                <input type="url" name="replace_gallery_urls[<?php echo $gpId; ?>]" value="<?php echo preg_match('#^https?://#i', $gp['image_path']) ? htmlspecialchars($gp['image_path']) : ''; ?>" placeholder="Or Image URL / Google Drive link" class="gallery-url-input" style="font-size: 0.78rem; padding: 0.42rem 0.6rem;">
                                <button type="button"
                                        class="btn-remove-media"
                                        style="width: 100%; margin-top: 0.15rem;"
                                        onclick="confirmDeleteExistingGalleryPhoto(<?php echo $gpId; ?>, <?php echo (int)$id; ?>, <?php echo htmlspecialchars(json_encode($gpLabel), ENT_QUOTES, 'UTF-8'); ?>)">
                                    <i class="fa-solid fa-trash-can"></i> Delete Photo
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <label>Add New Internship Photographs or Image / Drive URLs (Group photos, activities, training sessions, demos, closing events, certificates)</label>
            <span class="form-help" style="display: block; margin-bottom: 0.75rem;">Max 8MB per photo (JPG, PNG, WEBP, GIF) OR paste a direct image URL / Google Drive link. Empty fields will not appear on the public page.</span>
            <div id="newGalleryRowsContainer" class="admin-gallery-grid"></div>
            <button type="button" id="btnAddGalleryRows" class="btn-add" style="margin-top: 0.75rem;">
                <i class="fa-solid fa-plus"></i> Add Photograph
            </button>
        </div>

        <!-- SECTION 8: Status, Visibility & Publishing Settings -->
        <div class="form-section-title"><i class="fa-solid fa-gear"></i> Section 8: Status, Visibility &amp; Publishing Settings</div>

        <div class="form-row">
            <div class="form-group">
                <label for="status">Opportunity Status <span style="color: #ef4444;">*</span></label>
                <select id="status" name="status" required>
                    <option value="Draft" <?php echo ($item['status'] === 'Draft') ? 'selected' : ''; ?>>Draft (Hidden from public website)</option>
                    <option value="Published" <?php echo ($item['status'] === 'Published') ? 'selected' : ''; ?>>Published (Visible on website)</option>
                    <option value="Scheduled" <?php echo ($item['status'] === 'Scheduled') ? 'selected' : ''; ?>>Scheduled (Auto-publish at set date &amp; time)</option>
                    <option value="Closed" <?php echo ($item['status'] === 'Closed') ? 'selected' : ''; ?>>Closed (Archived / Internship History)</option>
                </select>
            </div>

            <div class="form-group" id="schedulePublishWrap" style="display: <?php echo ($item['status'] === 'Scheduled') ? 'block' : 'none'; ?>;">
                <?php
                    $schedVal = !empty($item['scheduled_at']) ? date('Y-m-d\TH:i', strtotime($item['scheduled_at'])) : '';
                ?>
                <label for="scheduled_at">Scheduled Publish Date &amp; Time <span style="color: #ef4444;">*</span></label>
                <input type="datetime-local" id="scheduled_at" name="scheduled_at" value="<?php echo htmlspecialchars($schedVal); ?>">
                <span class="form-help">The opportunity stays hidden until this date &amp; time, then auto-publishes.</span>
            </div>
        </div>

        <?php
            $isPublicChecked = !isset($item['is_public']) || (int)$item['is_public'] === 1;
            $showInPastChecked = !isset($item['show_in_past']) || (int)$item['show_in_past'] === 1;
        ?>
        <div class="form-row" style="margin-top: 0.5rem;">
            <label class="visibility-toggle-card" for="is_public">
                <div class="visibility-toggle-text">
                    <strong>Public Visibility</strong>
                    <span>Show this internship on the public website. When OFF, it will be hidden from all public sections.</span>
                </div>
                <span class="admin-switch">
                    <input type="checkbox" id="is_public" name="is_public" value="1" <?php echo $isPublicChecked ? 'checked' : ''; ?>>
                    <span class="admin-switch-slider"></span>
                </span>
            </label>

            <label class="visibility-toggle-card" for="show_in_past">
                <div class="visibility-toggle-text">
                    <strong>Show in Internship History</strong>
                    <span>When this internship is closed or its application deadline passes, keep it visible in the Internship History section of the website.</span>
                </div>
                <span class="admin-switch">
                    <input type="checkbox" id="show_in_past" name="show_in_past" value="1" <?php echo $showInPastChecked ? 'checked' : ''; ?>>
                    <span class="admin-switch-slider"></span>
                </span>
            </label>
        </div>

        <div style="margin-top: 2rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
            <button type="submit" class="btn-submit" id="submitBtn">
                <i class="fa-solid fa-floppy-disk"></i> Update Internship Opportunity
            </button>
            <a href="manage_internships.php" class="btn-cancel">
                <i class="fa-solid fa-xmark"></i> Cancel
            </a>
        </div>

    </form>
</div>

<script src="../assets/js/internship_form_validation.js?v=1.2"></script>

<?php require_once '../includes/layout_footer.php'; ?>
