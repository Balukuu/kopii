<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * "Step 1 of 3" with a bar and the step names.
 *
 * @var int   $step
 * @var array $titles step number => name
 */
$total = count($titles);
?>
<div class="wizard-progress">
    <p class="wizard-progress-text" id="wizard-progress-label">Step <?= (int) $step ?> of <?= $total ?>: <strong><?= e($titles[$step] ?? '') ?></strong></p>
    <progress value="<?= (int) $step ?>" max="<?= $total ?>" aria-labelledby="wizard-progress-label"></progress>
    <ol class="wizard-steps" aria-hidden="true">
        <?php foreach ($titles as $n => $name): ?>
            <li class="<?= $n < $step ? 'is-done' : ($n === $step ? 'is-current' : '') ?>"><span class="tnum"><?= (int) $n ?></span> <?= e($name) ?></li>
        <?php endforeach; ?>
    </ol>
</div>
