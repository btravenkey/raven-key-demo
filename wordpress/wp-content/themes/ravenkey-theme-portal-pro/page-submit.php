<?php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
/**
 * Template Name: Community Submission Portal
 * Enhancement #13 — Secure community material submission form.
 * Captures file uploads + metadata and queues them for archivist review.
 */
get_header();

$errors    = [];
$success   = false;
$nonce_key = 'ravenkey_submission_nonce';
$max_upload_size = 10 * 1024 * 1024; // 10 MB

if ('POST' === $_SERVER['REQUEST_METHOD']) {
    if (!wp_verify_nonce($_POST[$nonce_key] ?? '', 'ravenkey_community_submit')) {
        $errors[] = 'Security check failed. Please refresh and submit again.';
    }
}

if ('POST' === $_SERVER['REQUEST_METHOD'] && empty($errors)) {
    $name        = sanitize_text_field(trim($_POST['contributor_name'] ?? ''));
    $email       = sanitize_email(trim($_POST['contributor_email'] ?? ''));
    $village     = sanitize_text_field(trim($_POST['village'] ?? ''));
    $title       = sanitize_text_field(trim($_POST['item_title'] ?? ''));
    $description = sanitize_textarea_field(trim($_POST['description'] ?? ''));
    $item_date   = sanitize_text_field(trim($_POST['item_date'] ?? ''));
    $rights_ok   = !empty($_POST['rights_confirm']);
    $honeypot    = trim($_POST['website'] ?? '');
    $attachments = [];

    if ($honeypot !== '') {
        // Spam — silently ignore
        $success = true;
    } else {
        if ($name === '')        $errors[] = 'Your name is required.';
        if (!is_email($email))  $errors[] = 'A valid email address is required.';
        if ($village === '')     $errors[] = 'Please select or enter a village.';
        if ($title === '')       $errors[] = 'A title for the material is required.';
        if (!$rights_ok)        $errors[] = 'You must confirm you have the right to submit this material.';
        if (empty($_FILES['material']['name'][0])) {
            $errors[] = 'At least one file is required.';
        }

        if (!empty($_FILES['material']['name']) && is_array($_FILES['material']['name'])) {
            $allowed_mimes = [
                'image/jpeg',
                'image/png',
                'image/gif',
                'audio/mpeg',
                'audio/wav',
                'audio/x-wav',
                'application/pdf',
                'text/plain',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];

            foreach ($_FILES['material']['name'] as $idx => $original_name) {
                if ($original_name === '') {
                    continue;
                }
                $upload_error = (int) ($_FILES['material']['error'][$idx] ?? UPLOAD_ERR_NO_FILE);
                $tmp_name = (string) ($_FILES['material']['tmp_name'][$idx] ?? '');
                $size = (int) ($_FILES['material']['size'][$idx] ?? 0);
                $safe_name = sanitize_file_name((string) $original_name);

                if ($upload_error !== UPLOAD_ERR_OK) {
                    $errors[] = sprintf('Upload failed for "%s".', $safe_name ?: 'unnamed file');
                    continue;
                }
                if ($tmp_name === '' || !is_uploaded_file($tmp_name)) {
                    $errors[] = sprintf('Uploaded file could not be validated: "%s".', $safe_name ?: 'unnamed file');
                    continue;
                }
                if ($size <= 0 || $size > $max_upload_size) {
                    $errors[] = sprintf('File size exceeds 10 MB limit: "%s".', $safe_name ?: 'unnamed file');
                    continue;
                }

                $file_info = wp_check_filetype_and_ext($tmp_name, $safe_name);
                $mime_type = (string) ($file_info['type'] ?? '');
                if ($mime_type === '' || !in_array($mime_type, $allowed_mimes, true)) {
                    $errors[] = sprintf('Unsupported file type: "%s".', $safe_name ?: 'unnamed file');
                    continue;
                }

                $attachments[] = $tmp_name;
            }
        }

        if (empty($errors)) {
            // Build email body for archivist review
            $review_email = get_option('ravenkey_submission_email', get_option('admin_email'));
            $subject      = "[Ravenkey Submission] {$title} — submitted by {$name}";
            $body         = implode("\n", [
                "A new community material submission has been received.",
                "",
                "Contributor: {$name}",
                "Email: {$email}",
                "Village: {$village}",
                "Item Title: {$title}",
                "Item Date: " . ($item_date ?: 'Not provided'),
                "Description: " . ($description ?: 'Not provided'),
                "",
                "Submitted: " . gmdate('Y-m-d H:i:s') . " UTC",
                "From: " . home_url('/submit/'),
                "",
                "ACTION NEEDED: Log in to the archive admin to review and publish this submission.",
            ]);
            $headers = [
                'Content-Type: text/plain; charset=UTF-8',
                'Reply-To: ' . $name . ' <' . $email . '>',
            ];
            wp_mail($review_email, $subject, $body, $headers, $attachments);
            // Auto-reply to contributor
            wp_mail($email,
                'Thank you for your Ravenkey submission',
                "Hello {$name},\n\nThank you for submitting \"{$title}\" to Ravenkey. Our archivists will review your contribution and may contact you with follow-up questions.\n\nThank you for helping preserve community history.\n\n— The Ravenkey Team",
                ['Content-Type: text/plain; charset=UTF-8']
            );
            $success = true;
        }
    }
}
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Community Archive</span>
      <h1>Submit a historical record</h1>
      <p>Share photographs, documents, oral history recordings, or other materials for inclusion in the community archive. All submissions are reviewed by a Ravenkey archivist before publication.</p>
    </div>
  </section>

  <section class="section page-content-section">
    <div class="wrap">
      <div class="grid-2">
        <div>

          <?php if ($success): ?>
          <div class="form-message form-message-success">
            <strong>Submission received!</strong> Thank you for contributing to the community archive. An archivist will review your materials and may follow up by email.
          </div>
          <?php else: ?>

          <?php if (!empty($errors)): ?>
          <div class="form-message form-message-error">
            <strong>Please correct the following:</strong>
            <ul style="margin:8px 0 0; padding-left:18px">
              <?php foreach ($errors as $err): ?>
              <li><?php echo esc_html($err); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>

          <form class="contact-form" method="post" action="#submission-form" enctype="multipart/form-data" id="submission-form">
            <?php wp_nonce_field('ravenkey_community_submit', $nonce_key); ?>

            <!-- Honeypot -->
            <div class="contact-honeypot" aria-hidden="true">
              <label for="website">Leave blank</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-grid">
              <div class="field">
                <label for="contributor_name">Your name <span aria-hidden="true">*</span></label>
                <input type="text" id="contributor_name" name="contributor_name" required value="<?php echo esc_attr($_POST['contributor_name'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="contributor_email">Your email <span aria-hidden="true">*</span></label>
                <input type="email" id="contributor_email" name="contributor_email" required value="<?php echo esc_attr($_POST['contributor_email'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="village">Village or community <span aria-hidden="true">*</span></label>
                <input type="text" id="village" name="village" required placeholder="e.g. Nulato" value="<?php echo esc_attr($_POST['village'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="item_date">Approximate date of material</label>
                <input type="text" id="item_date" name="item_date" placeholder="e.g. 1972 or circa 1950s" value="<?php echo esc_attr($_POST['item_date'] ?? ''); ?>">
              </div>
              <div class="field field-full">
                <label for="item_title">Title or description of material <span aria-hidden="true">*</span></label>
                <input type="text" id="item_title" name="item_title" required value="<?php echo esc_attr($_POST['item_title'] ?? ''); ?>">
              </div>
              <div class="field field-full">
                <label for="description">Additional context (optional)</label>
                <textarea id="description" name="description" rows="4" placeholder="Names, events, locations, or other relevant details…"><?php echo esc_textarea($_POST['description'] ?? ''); ?></textarea>
              </div>
              <div class="field field-full">
                <label for="material">Upload file(s) — photos, documents, audio <span aria-hidden="true">*</span></label>
                <input type="file" id="material" name="material[]" multiple accept="image/*,audio/*,.pdf,.doc,.docx,.txt">
                <p class="small" style="margin-top:6px">Maximum 10 MB per file. Accepted: JPG, PNG, PDF, MP3, WAV, DOC.</p>
              </div>
              <div class="field field-full">
                <label>
                  <input type="checkbox" name="rights_confirm" value="1" <?php checked(!empty($_POST['rights_confirm'])); ?>>
                  I confirm that I have the right to share these materials, and I understand they will be reviewed before publication.
                  <span aria-hidden="true">*</span>
                </label>
              </div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary" id="submit-contribution">Submit for review</button>
            </div>
          </form>

          <?php endif; ?>

        </div>
        <aside>
          <div class="card">
            <h3>What happens next?</h3>
            <ul class="list">
              <li>An archivist reviews your submission within 5–10 business days.</li>
              <li>You may be contacted for additional context or clarification.</li>
              <li>Approved materials are catalogued and published to the archive.</li>
              <li>You will be credited as the contributor unless you request anonymity.</li>
            </ul>
          </div>
          <div class="card" style="margin-top:18px">
            <h3>Cultural considerations</h3>
            <p>Ravenkey respects community sovereignty over cultural materials. If you have questions about permissions, rights, or appropriate handling, please <a href="<?php echo esc_url(home_url('/contact/')); ?>">contact us</a> before submitting.</p>
          </div>
        </aside>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
