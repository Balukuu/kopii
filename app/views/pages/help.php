<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array  $faqs         groups from app/config/faqs.php
 * @var string $supportEmail the support address from env.php, or ''
 */
// The search works without JavaScript (?q= filters on the server); app.js filters as you type.
$q = trim((string) ($_GET['q'] ?? ''));
$words = array_filter(preg_split('/\s+/', function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q)) ?: []);
$matches = static function (string $text) use ($words): bool {
    $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    foreach ($words as $w) {
        if (!str_contains($text, $w)) {
            return false;
        }
    }
    return true;
};
$found = 0;
$supportWa = support_whatsapp();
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

<section class="section-pad-sm">
    <div class="container help-wrap">
        <h1 class="page-title">How can we help?</h1>

        <form method="GET" action="<?= e(route_url('/help')) ?>" class="help-search" role="search">
            <label for="help-q">Search the questions</label>
            <div class="help-search-row">
                <input type="search" id="help-q" name="q" value="<?= e($q) ?>" aria-describedby="help-q-hint" data-filter-choices="#help-list" autocomplete="off">
                <button type="submit" class="btn btn-primary">Search</button>
            </div>
            <span class="hint" id="help-q-hint">e.g. password, payment, verified</span>
        </form>

        <div class="help-contact">
            <?php if ($supportWa !== ''): ?>
                <a class="btn btn-whatsapp" href="<?= e(whatsapp_url($supportWa, __('help.wa_greeting'))) ?>" target="_blank" rel="noopener"><?= svg_icon('whatsapp', 20) ?> Chat with Kopii on WhatsApp</a>
            <?php endif; ?>
            <a class="btn btn-outline" href="<?= e(route_url('/contact', ['topic' => 'problem'])) ?>">Report a problem</a>
            <a class="btn btn-ghost" href="<?= e(route_url('/safety')) ?>">Safety tips</a>
        </div>

        <fieldset class="help-groups" id="help-list">
            <legend class="visually-hidden">Questions</legend>
            <?php foreach ($faqs as $i => $group): ?>
                <section class="help-group" aria-labelledby="help-<?= (int) $i ?>">
                    <h2 id="help-<?= (int) $i ?>"><?= e($group['title']) ?></h2>
                    <div class="faq-list">
                        <?php foreach ($group['items'] as [$question, $answer]): ?>
                            <?php $show = $words === [] || $matches($question . ' ' . $answer); $found += $show ? 1 : 0; ?>
                            <details class="faq-item" data-choice-text="<?= e(strtolower($question . ' ' . $answer)) ?>"<?= $show ? '' : ' hidden' ?><?= $words !== [] && $show ? ' open' : '' ?>>
                                <summary><?= e($question) ?></summary>
                                <p><?= e($answer) ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
            <p class="hint" data-filter-empty<?= $found > 0 ? ' hidden' : '' ?>>No question matches. Try another word, or <a href="<?= e(route_url('/contact')) ?>">ask the Kopii team</a>.</p>
        </fieldset>

        <h2>Still need help?</h2>
        <p>
            <a href="<?= e(route_url('/contact')) ?>">Write to the Kopii team</a><?= $supportEmail !== '' ? ' or email <a href="mailto:' . e($supportEmail) . '">' . e($supportEmail) . '</a>' : '' ?>.
            We usually reply within two working days. See also the <a href="<?= e(route_url('/listing-rules')) ?>">listing rules</a> and <a href="<?= e(route_url('/terms')) ?>">terms</a>.
        </p>
    </div>
</section>
