<?php
defined('KOPII_APP') or exit('Direct access denied.');
$role = (string) (current_user()['role'] ?? '');
?>
<section class="section-pad">
    <div class="container">
        <div class="auth-card auth-card-narrow" style="text-align:center;">
            <h1 style="margin:0 0 0.5rem; color:var(--navy-900);">This part of the console is not open to your role</h1>
            <p class="text-muted" style="margin:0 0 1.5rem;">
                You are signed in as <?= e(STAFF_ROLES[$role]['label'] ?? 'a team member') ?>. If you need this section, ask a Kopii administrator to change your role.
            </p>
            <div style="display:flex; justify-content:center; gap:0.75rem; flex-wrap:wrap;">
                <a href="<?= e(route_url('/admin')) ?>" class="btn btn-primary">Back to the admin overview</a>
            </div>
        </div>
    </div>
</section>
