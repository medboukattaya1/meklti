<?php /** Opening hours editor — supports split shifts per day. */
$hours = $hours ?? [];
?>
<div class="card">
    <h1><?= e(t('nav.hours')) ?></h1>
    <p class="muted"><?= e(t('hours.help')) ?></p>
    <form method="post" action="<?= url('dashboard/hours') ?>" class="form">
        <?= csrf_field() ?>
        <div class="hours-editor">
            <?php foreach (WEEKDAYS as $day):
                $d = $hours[$day] ?? ['enabled' => false, 'slots' => []]; ?>
                <fieldset class="hours-day" data-day="<?= e($day) ?>">
                    <legend>
                        <label class="check-field inline">
                            <input type="checkbox" name="enabled[<?= e($day) ?>]" value="1" <?= !empty($d['enabled']) ? 'checked' : '' ?>>
                            <span><?= e(t('days.' . $day)) ?></span>
                        </label>
                    </legend>
                    <div class="hours-slots">
                        <?php $slots = !empty($d['slots']) ? $d['slots'] : [['open' => '08:00', 'close' => '22:00']]; ?>
                        <?php foreach ($slots as $i => $slot): ?>
                            <div class="slot-row">
                                <input type="time" name="open[<?= e($day) ?>][]" value="<?= e($slot['open'] ?? '') ?>"
                                    <?= empty($d['enabled']) ? 'disabled' : '' ?>>
                                <span class="slot-sep">–</span>
                                <input type="time" name="close[<?= e($day) ?>][]" value="<?= e($slot['close'] ?? '') ?>"
                                    <?= empty($d['enabled']) ? 'disabled' : '' ?>>
                                <button type="button" class="btn btn-ghost btn-sm slot-remove"
                                    aria-label="<?= e(t('hours.remove_shift')) ?>">✕</button>
                            </div>
                        <?php endforeach; ?>
                        <button type="button" class="btn btn-ghost btn-sm add-slot" data-day="<?= e($day) ?>">+
                            <?= e(t('hours.add_shift')) ?></button>
                    </div>
                </fieldset>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary"><?= e(t('dash.save')) ?></button>
    </form>
</div>
<template id="slotTemplate">
    <div class="slot-row">
        <input type="time" name="open[DAY][]" value="08:00">
        <span class="slot-sep">–</span>
        <input type="time" name="close[DAY][]" value="22:00">
        <button type="button" class="btn btn-ghost btn-sm slot-remove">✕</button>
    </div>
</template>