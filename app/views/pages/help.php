<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array  $faqs         groups from app/config/faqs.php
 * @var string $supportEmail the support address from env.php, or ''
 */
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page">Help</li>
        </ol>
    </div>
</nav>

<section class="section-pad">
    <div class="container">
        <article class="legal-doc">
            <h1>Help &amp; frequently asked questions</h1>
            <p class="legal-updated">For customers and for businesses</p>

            <nav class="help-toc" aria-label="Help topics">
                <ul role="list">
                    <?php foreach ($faqs as $i => $group): ?>
                        <li><a href="#help-<?= (int) $i ?>"><?= e($group['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <?php foreach ($faqs as $i => $group): ?>
                <h2 id="help-<?= (int) $i ?>"><?= e($group['title']) ?></h2>
                <div class="faq-list">
                    <?php foreach ($group['items'] as [$question, $answer]): ?>
                        <details class="faq-item">
                            <summary><?= e($question) ?></summary>
                            <p><?= e($answer) ?></p>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <h2>Still need help?</h2>
            <p>
                Read the <a href="<?= e(route_url('/safety')) ?>">safety tips</a>, the <a href="<?= e(route_url('/listing-rules')) ?>">listing rules</a>
                and the <a href="<?= e(route_url('/terms')) ?>">terms of use</a>, or
                <a href="<?= e(route_url('/contact')) ?>">write to the Kopii team</a><?= $supportEmail !== '' ? ' at <a href="mailto:' . e($supportEmail) . '">' . e($supportEmail) . '</a>' : '' ?>.
                We usually reply within two working days.
            </p>
        </article>
    </div>
</section>
