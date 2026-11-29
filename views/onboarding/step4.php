<?php
$hours = $r['openingHours'] ?? [];
// A new restaurant has no saved schedule yet. Start with editable defaults so
// the first hours can be entered without requiring an extra enable click.
$firstHoursSetup = empty($hours);
?>
<form method="post" action="<?= url('onboarding/save/4') ?>" class="form">
    <?= csrf_field() ?>
    <p class="muted"><?= e(t('hours.help')) ?></p>
    <div class="hours-editor">
        <?php foreach (WEEKDAYS as $day):
            $d = $hours[$day] ?? ['enabled' => $firstHoursSetup, 'slots' => []]; ?>
            <fieldset class="hours-day" data-day="<?= e($day) ?>">
                <legend>
                    <label class="check-field inline">
                        <input type="checkbox" name="enabled[<?= e($day) ?>]" value="1" <?= !empty($d['enabled']) ? 'checked' : '' ?>>
                        <span><?= e(t('days.' . $day)) ?></span>
                    </label>
                </legend>
                <div class="hours-slots">
                    <?php $slots = !empty($d['slots']) ? $d['slots'] : [['open' => '08:00', 'close' => '22:00']]; ?>
                    <?php foreach ($slots as $slot): ?>
                        <div class="slot-row">
                            <input type="time" name="open[<?= e($day) ?>][]" value="<?= e($slot['open'] ?? '') ?>"
                                <?= empty($d['enabled']) ? 'disabled' : '' ?>>
                            <span class="slot-sep">–</span>
                            <input type="time" name="close[<?= e($day) ?>][]" value="<?= e($slot['close'] ?? '') ?>"
                                <?= empty($d['enabled']) ? 'disabled' : '' ?>>
                            <button type="button" class="btn btn-ghost btn-sm slot-remove">✕</button>
                        </div>
                    <?php endforeach; ?>
                    <button type="button" class="btn btn-ghost btn-sm add-slot" data-day="<?= e($day) ?>">+
                        <?= e(t('hours.add_shift')) ?></button>
                </div>
            </fieldset>
        <?php endforeach; ?>
    </div>
    <div class="onb-actions">
        <a class="btn btn-ghost btn-lg" href="<?= url('onboarding/step/3') ?>"><?= e(t('onb.back')) ?></a>
        <button type="submit" class="btn btn-primary btn-lg"><?= e(t('onb.next')) ?></button>
    </div>
</form>
<template id="slotTemplate">
    <div class="slot-row">
        <input type="time" name="open[DAY][]" value="08:00">
        <span class="slot-sep">–</span>
        <input type="time" name="close[DAY][]" value="22:00">
        <button type="button" class="btn btn-ghost btn-sm slot-remove">✕</button>
    </div>
</template>
