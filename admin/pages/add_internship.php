<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = "Add Internship Opportunity";
require_once '../includes/layout_header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Add New Internship Opportunity</h1>
        <p>Publish a verified internship position with role details, specifications, and direct employer contact info.</p>
    </div>
</div>

<div class="card">
    <form action="../api/add_internship.php" method="POST" enctype="multipart/form-data" id="addInternshipForm">
        
        <!-- SECTION 1: Company Information -->
        <div class="form-section-title"><i class="fa-solid fa-building"></i> Section 1: Company Information</div>

        <div class="form-row">
            <div class="form-group">
                <label for="company_name">Company Name <span style="color: #ef4444;">*</span></label>
                <input type="text" id="company_name" name="company_name" required placeholder="e.g. Acme Technologies Inc.">
            </div>
            <div class="form-group">
                <label for="company_location">Company Location / Headquarters</label>
                <input type="text" id="company_location" name="company_location" placeholder="e.g. Kochi, Kerala, India">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="company_logo">Company Logo (File Upload or Image URL)</label>
                <div class="dual-media-inputs" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <input type="file" id="company_logo" name="company_logo" accept="image/jpeg,image/png,image/webp,image/gif" style="flex: 1; min-width: 170px;">
                    <input type="url" id="company_logo_url" name="company_logo_url" placeholder="Or paste Logo Image URL / Drive link" style="flex: 1.3; min-width: 200px;">
                </div>
                <span class="form-help">Max 5MB (PNG, JPG, WEBP) OR paste a direct image / Google Drive link.</span>
                <div id="logoPreviewContainer" style="margin-top: 0.65rem; display: none;">
                    <img id="logoPreviewImg" src="" alt="Logo Preview" style="width: 48px; height: 48px; object-fit: contain; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc;">
                </div>
            </div>
            <div class="form-group">
                <label for="company_website">Company Website URL</label>
                <input type="url" id="company_website" name="company_website" placeholder="https://example.com">
                <span class="form-help">Must start with http:// or https://</span>
            </div>
        </div>

        <!-- SECTION 2: Internship Information -->
        <div class="form-section-title"><i class="fa-solid fa-briefcase"></i> Section 2: Internship Information</div>

        <div class="form-row">
            <div class="form-group">
                <label for="internship_title">Internship Title <span style="color: #ef4444;">*</span></label>
                <input type="text" id="internship_title" name="internship_title" required placeholder="e.g. Junior Full-Stack Developer Intern">
            </div>

            <div class="form-group">
                <label for="category">Category / Domain <span style="color: #ef4444;">*</span></label>
                <select id="category" name="category" required>
                    <option value="" disabled selected>Select Category</option>
                    <option value="Web Development">Web Development</option>
                    <option value="Mobile App Development">Mobile App Development</option>
                    <option value="Artificial Intelligence / ML">Artificial Intelligence / ML</option>
                    <option value="Data Science & Analytics">Data Science & Analytics</option>
                    <option value="Cloud & DevOps">Cloud & DevOps</option>
                    <option value="UI/UX Design">UI/UX Design</option>
                    <option value="Cyber Security">Cyber Security</option>
                    <option value="Embedded Systems / IoT">Embedded Systems / IoT</option>
                    <option value="Other">Other</option>
                </select>
                <div id="categoryCustomWrap" style="margin-top: 0.5rem; display: none;">
                    <input type="text" id="category_custom" name="category_custom" placeholder="Enter custom category name">
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description">Short Description <span style="color: #ef4444;">*</span></label>
            <input type="text" id="short_description" name="short_description" required maxlength="300" placeholder="Concise overview shown on internship listing cards (max 300 characters)...">
            <span class="form-help" style="display: flex; justify-content: space-between; gap: 0.5rem;">
                <span>This summary appears directly on the opportunity card.</span>
                <span id="shortDescCounter">0 / 300 characters</span>
            </span>
        </div>

        <div class="form-group">
            <label for="description">Full Description <span style="color: #ef4444;">*</span></label>
            <textarea id="description" name="description" required rows="5" placeholder="Detailed description of the internship position, mission, team structure, and technologies involved..."></textarea>
        </div>

        <div class="form-group">
            <label for="responsibilities">Key Responsibilities</label>
            <textarea id="responsibilities" name="responsibilities" rows="4" placeholder="List core tasks, day-to-day work, features to build, etc. (one per line recommended)..."></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="requirements">Required Skills & Technologies</label>
                <textarea id="requirements" name="requirements" rows="4" placeholder="e.g. React, Node.js, SQL, Git, REST APIs..."></textarea>
            </div>
            <div class="form-group">
                <label for="eligibility">Eligibility Criteria</label>
                <textarea id="eligibility" name="eligibility" rows="4" placeholder="e.g. MCA / B.Tech / M.Tech students, 2025/2026 batches, minimum 7.0 CGPA..."></textarea>
            </div>
        </div>

        <!-- SECTION 3: Specifications -->
        <div class="form-section-title"><i class="fa-solid fa-sliders"></i> Section 3: Specifications</div>

        <div class="form-row">
            <div class="form-group">
                <label for="duration">Duration</label>
                <input type="text" id="duration" name="duration" placeholder="e.g. 3 Months, 6 Months">
            </div>

            <div class="form-group">
                <label for="work_mode">Work Mode</label>
                <select id="work_mode" name="work_mode">
                    <option value="Remote">Remote</option>
                    <option value="On-site">On-site</option>
                    <option value="Hybrid">Hybrid</option>
                    <option value="Other">Other</option>
                </select>
                <div id="workModeCustomWrap" style="margin-top: 0.5rem; display: none;">
                    <input type="text" id="work_mode_custom" name="work_mode_custom" placeholder="Specify custom work mode">
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="location">Location (City / Office)</label>
                <input type="text" id="location" name="location" placeholder="e.g. Kakkanad, Kochi (or 'Remote - India')">
            </div>

            <div class="form-group">
                <label for="openings">Number of Openings</label>
                <input type="number" id="openings" name="openings" min="1" placeholder="e.g. 2">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="stipend_type">Stipend Type</label>
                <select id="stipend_type" name="stipend_type">
                    <option value="Paid">Paid</option>
                    <option value="Unpaid">Unpaid</option>
                    <option value="Performance-based">Performance-based</option>
                    <option value="Not disclosed">Not disclosed</option>
                    <option value="Other">Other</option>
                </select>
                <div id="stipendTypeCustomWrap" style="margin-top: 0.5rem; display: none;">
                    <input type="text" id="stipend_type_custom" name="stipend_type_custom" placeholder="Specify custom stipend type">
                </div>
            </div>

            <div class="form-group">
                <label for="stipend_amount">Stipend Amount / Terms</label>
                <input type="text" id="stipend_amount" name="stipend_amount" placeholder="e.g. ₹15,000 / month, ₹10,000 - ₹20,000">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="start_date">Expected Start Date</label>
                <input type="date" id="start_date" name="start_date">
            </div>

            <div class="form-group">
                <label for="application_deadline">Application Deadline <span style="color: #ef4444;">*</span></label>
                <input type="date" id="application_deadline" name="application_deadline" required min="<?php echo date('Y-m-d'); ?>">
                <span class="form-help">After this date, the opportunity will automatically expire and disappear from public view.</span>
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
                <input type="email" id="application_email" name="application_email" placeholder="e.g. careers@company.com">
                <span class="form-help">Visitors will receive a one-click mailto link and copy button.</span>
            </div>

            <div class="form-group">
                <label for="application_url">External Company Application URL</label>
                <input type="url" id="application_url" name="application_url" placeholder="https://company.com/careers/apply">
                <span class="form-help">Direct link to apply on the company's portal (must start with http:// or https://).</span>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="contact_person">Contact Person / Recruiter Name</label>
                <input type="text" id="contact_person" name="contact_person" placeholder="e.g. John Doe, HR Lead">
            </div>

            <div class="form-group">
                <label for="contact_phone">Contact Phone Number</label>
                <input type="text" id="contact_phone" name="contact_phone" placeholder="e.g. +91 98765 43210">
            </div>
        </div>

        <div class="form-group">
            <label for="application_instructions">Application Instructions</label>
            <textarea id="application_instructions" name="application_instructions" rows="3" placeholder="e.g. Send your resume and GitHub profile with subject line 'Application for Web Intern - [Your Name]'..."></textarea>
        </div>

        <!-- SECTION 5: Poster / Brochure -->
        <div class="form-section-title"><i class="fa-solid fa-file-image"></i> Section 5: Official Announcement Poster / Brochure</div>

        <div class="form-group">
            <label for="poster">Announcement Poster / Brochure (Image / PDF Upload or URL)</label>
            <div class="dual-media-inputs" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <input type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,.pdf" style="flex: 1; min-width: 200px;">
                <input type="url" id="poster_url" name="poster_url" placeholder="Or paste Poster / Brochure Image or PDF URL / Drive link" style="flex: 1.4; min-width: 240px;">
            </div>
            <span class="form-help">Max 10MB (JPG, PNG, WEBP, GIF, PDF) OR paste a direct image / PDF / Google Drive link. Featured prominently at the top of the details page.</span>
            
            <div id="posterPreviewContainer" style="margin-top: 1rem; display: none;">
                <p style="font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Selected Poster / Brochure Preview:</p>
                <img id="posterPreviewImg" src="" alt="Poster Preview" style="max-height: 250px; border-radius: 8px; border: 1px solid #cbd5e1;">
                <div id="posterPdfPreview" style="display: none; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid #cbd5e1; background: rgba(11, 83, 148, 0.06); margin-top: 0.35rem;">
                    <i class="fa-solid fa-file-pdf" style="font-size: 1.5rem; color: #ef4444;"></i>
                    <div>
                        <div style="font-size: 0.85rem; font-weight: 600;">PDF Brochure Ready</div>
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
                <input type="text" id="project_title" name="project_title" placeholder="e.g. Smart Attendance &amp; Lab Analytics Portal">
            </div>

            <div class="form-group">
                <label for="project_url">Project / Showcase URL</label>
                <input type="url" id="project_url" name="project_url" placeholder="https://github.com/org/project or live URL">
                <span class="form-help">Optional live demo, repository, or documentation URL (must start with http:// or https://).</span>
            </div>
        </div>

        <div class="form-group">
            <label for="project_description">Project Description</label>
            <textarea id="project_description" name="project_description" rows="3" placeholder="Summarize the project scope, modules developed, or work completed during the internship..."></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="project_technologies">Technologies Used</label>
                <input type="text" id="project_technologies" name="project_technologies" placeholder="e.g. PHP, MySQL, React, Docker, Python (comma or line separated)">
            </div>

            <div class="form-group">
                <label for="project_outcomes">Project Outcomes / Achievements</label>
                <textarea id="project_outcomes" name="project_outcomes" rows="2" placeholder="e.g. Reduced manual reporting time by 60%; deployed across 3 labs."></textarea>
            </div>
        </div>

        <!-- SECTION 7: Internship Group Photo Gallery (Optional) -->
        <div class="form-section-title"><i class="fa-solid fa-images"></i> Section 7: Internship Photo Gallery <span style="font-size: 0.78rem; font-weight: 500; opacity: 0.75;">(Optional)</span></div>

        <div class="form-group">
            <label>Upload Internship Photographs or Image / Drive URLs (Group photos, training sessions, activities, project demos, closing events, certificates)</label>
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
                    <option value="Draft">Draft (Hidden from public website)</option>
                    <option value="Published" selected>Published (Immediately visible on website)</option>
                    <option value="Scheduled">Scheduled (Auto-publish at set date &amp; time)</option>
                    <option value="Closed">Closed (Archived / Internship History)</option>
                </select>
                <span class="form-help">Published opportunities with active deadlines appear in Current Opportunities. Closed or expired opportunities appear in Internship History when enabled below.</span>
            </div>

            <div class="form-group" id="schedulePublishWrap" style="display: none;">
                <label for="scheduled_at">Scheduled Publish Date &amp; Time <span style="color: #ef4444;">*</span></label>
                <input type="datetime-local" id="scheduled_at" name="scheduled_at" min="<?php echo date('Y-m-d\TH:i'); ?>">
                <span class="form-help">The opportunity will stay hidden until this exact date &amp; time, then auto-publish.</span>
            </div>
        </div>

        <div class="form-row" style="margin-top: 0.5rem;">
            <label class="visibility-toggle-card" for="is_public">
                <div class="visibility-toggle-text">
                    <strong>Public Visibility</strong>
                    <span>Show this internship on the public website. When OFF, it will be hidden from all public sections.</span>
                </div>
                <span class="admin-switch">
                    <input type="checkbox" id="is_public" name="is_public" value="1" checked>
                    <span class="admin-switch-slider"></span>
                </span>
            </label>

            <label class="visibility-toggle-card" for="show_in_past">
                <div class="visibility-toggle-text">
                    <strong>Show in Internship History</strong>
                    <span>When this internship is closed or its application deadline passes, keep it visible in the Internship History section of the website.</span>
                </div>
                <span class="admin-switch">
                    <input type="checkbox" id="show_in_past" name="show_in_past" value="1" checked>
                    <span class="admin-switch-slider"></span>
                </span>
            </label>
        </div>

        <div style="margin-top: 2rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
            <button type="submit" class="btn-submit" id="submitBtn">
                <i class="fa-solid fa-floppy-disk"></i> Save &amp; Publish Opportunity
            </button>
            <a href="manage_internships.php" class="btn-cancel">
                <i class="fa-solid fa-xmark"></i> Cancel
            </a>
        </div>

    </form>
</div>

<script src="../assets/js/internship_form_validation.js?v=1.2"></script>

<?php require_once '../includes/layout_footer.php'; ?>
