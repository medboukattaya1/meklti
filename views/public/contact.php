<article class="page-static">
    <div class="container narrow">
        <h1><?= e(t('contact.title')) ?></h1>
        <p class="lead"><?= e(t('contact.lead')) ?></p>
        <div class="contact-cards">
            <div class="feature-card">
                <span class="feature-icon">✉️</span>
                <h3><?= e(t('contact.email_title')) ?></h3>
                <p><a href="mailto:contact@meklti.com">contact@meklti.com</a></p>
            </div>
            <div class="feature-card">
                <span class="feature-icon">📍</span>
                <h3><?= e(t('contact.address_title')) ?></h3>
                <p><?= e(t('contact.address')) ?></p>
            </div>
            <div class="feature-card">
                <span class="feature-icon">💬</span>
                <h3><?= e(t('contact.support_title')) ?></h3>
                <p><?= e(t('contact.support')) ?></p>
            </div>
        </div>
    </div>
</article>