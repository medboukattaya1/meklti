<?php
$form = $form ?? [];
$errors = $errors ?? [];
$field = static fn(string $name): string => e((string) ($form[$name] ?? ''));
?>
<main class="contact-page page-static">
    <div class="container">
        <header class="contact-heading">
            <span class="hero-badge"><?= e(t('contact.eyebrow')) ?></span>
            <h1><?= e(t('contact.title')) ?></h1>
            <p class="lead"><?= e(t('contact.lead')) ?></p>
        </header>

        <div class="contact-layout">
            <aside class="contact-aside" aria-label="<?= e(t('contact.details_title')) ?>">
                <p class="contact-aside-label"><?= e(t('contact.details_title')) ?></p>
                <h2><?= e(t('contact.aside_title')) ?></h2>
                <p><?= e(t('contact.aside_copy')) ?></p>

                <div class="contact-detail">
                    <span class="contact-detail-mark" aria-hidden="true">@</span>
                    <div>
                        <h3><?= e(t('contact.email_title')) ?></h3>
                        <a href="mailto:<?= e(CONTACT_TO) ?>"><?= e(CONTACT_TO) ?></a>
                    </div>
                </div>
                <div class="contact-detail">
                    <span class="contact-detail-mark" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 19l1.2-3A8 8 0 1 1 8 18.2L5 19Z" stroke="currentColor" stroke-width="2"/>
                            <path d="M9.3 8.5c.3-.4.7-.4 1-.1l1.1 1.2c.3.3.3.6.1.9l-.5.6c.6 1 1.3 1.6 2.4 2.1l.5-.5c.3-.3.6-.3.9-.1l1.2.8c.4.3.4.7.1 1.1-.5.7-1.2 1-2 .8-2.7-.7-5-3-5.8-5.7-.2-.4 0-.8.4-1.1Z" fill="currentColor" stroke="none"/>
                        </svg>
                    </span>
                    <div>
                        <h3>WhatsApp</h3>
                        <a href="https://wa.me/<?= e(CONTACT_WHATSAPP) ?>" target="_blank" rel="noopener"
                            dir="ltr">+<?= e(CONTACT_WHATSAPP) ?></a>
                    </div>
                </div>
                <div class="contact-detail">
                    <span class="contact-detail-mark" aria-hidden="true">⌖</span>
                    <div>
                        <h3><?= e(t('contact.address_title')) ?></h3>
                        <p><?= e(t('contact.address')) ?></p>
                    </div>
                </div>
                <div class="contact-detail">
                    <span class="contact-detail-mark" aria-hidden="true">↗</span>
                    <div>
                        <h3><?= e(t('contact.support_title')) ?></h3>
                        <p><?= e(t('contact.support')) ?></p>
                    </div>
                </div>
            </aside>

            <section class="contact-form-panel" aria-labelledby="contactFormTitle">
                <div class="contact-form-heading">
                    <p><?= e(t('contact.form_eyebrow')) ?></p>
                    <h2 id="contactFormTitle"><?= e(t('contact.form_title')) ?></h2>
                </div>

                <?php if ($errors): ?>
                    <div class="contact-error-summary" role="alert" aria-labelledby="contactErrorTitle" tabindex="-1">
                        <h3 id="contactErrorTitle"><?= e(t('contact.validation.fix_errors')) ?></h3>
                        <ul>
                            <?php foreach ($errors as $name => $error): ?>
                                <li><a href="#contact-<?= e($name) ?>"><?= e($error) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form class="form contact-form" action="<?= url('contact') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="field-row">
                        <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
                            <label for="contact-name"><?= e(t('contact.name')) ?> <span aria-hidden="true">*</span></label>
                            <input id="contact-name" name="name" type="text" autocomplete="name" maxlength="120" required
                                value="<?= $field('name') ?>"<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="contact-name-error"' : '' ?>>
                            <?php if (isset($errors['name'])): ?><p class="field-error" id="contact-name-error"><?= e($errors['name']) ?></p><?php endif; ?>
                        </div>
                        <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                            <label for="contact-email"><?= e(t('contact.email')) ?> <span aria-hidden="true">*</span></label>
                            <input id="contact-email" name="email" type="email" autocomplete="email" maxlength="254" dir="ltr" required
                                value="<?= $field('email') ?>"<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="contact-email-error"' : '' ?>>
                            <?php if (isset($errors['email'])): ?><p class="field-error" id="contact-email-error"><?= e($errors['email']) ?></p><?php endif; ?>
                        </div>
                    </div>
                    <div class="field<?= isset($errors['subject']) ? ' has-error' : '' ?>">
                        <label for="contact-subject"><?= e(t('contact.subject')) ?> <span aria-hidden="true">*</span></label>
                        <input id="contact-subject" name="subject" type="text" maxlength="160" required
                            value="<?= $field('subject') ?>"<?= isset($errors['subject']) ? ' aria-invalid="true" aria-describedby="contact-subject-error"' : '' ?>>
                        <?php if (isset($errors['subject'])): ?><p class="field-error" id="contact-subject-error"><?= e($errors['subject']) ?></p><?php endif; ?>
                    </div>
                    <div class="field<?= isset($errors['message']) ? ' has-error' : '' ?>">
                        <label for="contact-message"><?= e(t('contact.message')) ?> <span aria-hidden="true">*</span></label>
                        <textarea id="contact-message" name="message" rows="6" maxlength="5000" required
                            <?= isset($errors['message']) ? 'aria-invalid="true" aria-describedby="contact-message-error"' : '' ?>><?= $field('message') ?></textarea>
                        <?php if (isset($errors['message'])): ?><p class="field-error" id="contact-message-error"><?= e($errors['message']) ?></p><?php endif; ?>
                    </div>
                    <?php // honeypot: bots fill this hidden field, humans can't see it ?>
                    <div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
                        <label for="contact-website"><?= e(t('contact.captcha_honey')) ?></label>
                        <input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>
                    <?php [$captchaQ, $captchaA] = captcha_challenge(); ?>
                    <input type="hidden" name="captcha_hash" value="<?= e($captchaA) ?>">
                    <div class="field<?= isset($errors['captcha']) ? ' has-error' : '' ?>">
                        <label for="contact-captcha"><?= e(t('contact.captcha')) ?> <span aria-hidden="true">*</span></label>
                        <input id="contact-captcha" name="captcha" type="text" inputmode="numeric" dir="ltr"
                            required autocomplete="off" style="max-width:160px"
                            <?= isset($errors['captcha']) ? 'aria-invalid="true"' : '' ?>>
                        <span class="muted"><?= e($captchaQ) ?></span>
                        <?php if (isset($errors['captcha'])): ?><p class="field-error"><?= e($errors['captcha']) ?></p><?php endif; ?>
                    </div>
                    <p class="contact-privacy-note"><?= e(t('contact.privacy_note')) ?></p>
                    <button class="btn btn-primary btn-lg contact-submit" type="submit">
                        <?= e(t('contact.send')) ?><span aria-hidden="true">→</span>
                    </button>
                </form>
            </section>
        </div>
    </div>
</main>
