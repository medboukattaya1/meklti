<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="hero-badge"><?= e(t('hero.badge')) ?></span>
            <h1 class="hero-title"><?= e(t('hero.title')) ?></h1>
            <p class="hero-desc"><?= e(t('hero.desc')) ?></p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="<?= url('contact') ?>"><?= e(t('hero.cta_primary')) ?></a>
                <a class="btn btn-outline btn-lg" href="#how"><?= e(t('hero.cta_secondary')) ?></a>
            </div>
            <ul class="hero-points">
                <li><?= e(t('hero.point1')) ?></li>
                <li><?= e(t('hero.point2')) ?></li>
                <li><?= e(t('hero.point3')) ?></li>
            </ul>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="mockup-phone">
                <div class="mockup-screen">
                    <div class="mockup-cover"></div>
                    <div class="mockup-logo"></div>
                    <div class="mockup-name"></div>
                    <div class="mockup-status"><?= e(t('demo.open_now')) ?></div>
                    <div class="mockup-tabs">
                        <span class="on"></span><span></span><span></span>
                    </div>
                    <div class="mockup-card">
                        <div class="mockup-img"></div>
                        <div class="mockup-lines"><span class="w60"></span><span class="w40"></span></div>
                    </div>
                    <div class="mockup-card">
                        <div class="mockup-img alt"></div>
                        <div class="mockup-lines"><span class="w50"></span><span class="w30"></span></div>
                    </div>
                </div>
            </div>
            <div class="mockup-qr">
                <img src="<?= asset('images/qr-demo.svg') ?>" alt="" width="110" height="110">
                <span><?= e(t('demo.scan')) ?></span>
            </div>
        </div>
    </div>
</section>

<section class="section" id="features">
    <div class="container">
        <div class="section-head">
            <h2><?= e(t('features.title')) ?></h2>
            <p><?= e(t('features.subtitle')) ?></p>
        </div>
        <div class="features-grid">
            <?php foreach ([
                ['🍽️', 'features.f1', 'features.f1d'],
                ['📱', 'features.f2', 'features.f2d'],
                ['📝', 'features.f3', 'features.f3d'],
                ['🕐', 'features.f4', 'features.f4d'],
                ['🖼️', 'features.f5', 'features.f5d'],
                ['📍', 'features.f6', 'features.f6d'],
                ['📲', 'features.f7', 'features.f7d'],
                ['⚙️', 'features.f8', 'features.f8d'],
            ] as [$icon, $title, $desc]): ?>
                <article class="feature-card">
                    <span class="feature-icon"><?= $icon ?></span>
                    <h3><?= e(t($title)) ?></h3>
                    <p><?= e(t($desc)) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="usage">
    <div class="container">
        <div class="section-head">
            <h2><?= e(t('usage.title')) ?></h2>
            <p><?= e(t('usage.subtitle')) ?></p>
        </div>
        <div class="usage-grid">
            <?php foreach ([
                ['usage-table.jpg', 'usage.u1', 'usage.u1d'],
                ['usage-reception.jpg', 'usage.u2', 'usage.u2d'],
                ['usage-sticker.jpg', 'usage.u3', 'usage.u3d'],
            ] as [$img, $title, $desc]): ?>
                <article class="usage-card">
                    <div class="usage-visual">
                        <img src="<?= asset('images/' . $img) ?>" alt="" loading="lazy" width="400" height="300">
                    </div>
                    <h3><?= e(t($title)) ?></h3>
                    <p><?= e(t($desc)) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="seo">
    <div class="container">
        <div class="seo-feature">
            <div class="seo-feature-copy">
                <span class="hero-badge">🔍 <?= e(t('seo.indexed')) ?></span>
                <h2><?= e(t('seo.title')) ?></h2>
                <p><?= e(t('seo.desc')) ?></p>
                <a class="btn btn-primary" href="<?= url('contact') ?>"><?= e(t('hero.cta_primary')) ?></a>
            </div>
            <div class="seo-feature-visual" aria-hidden="true">
                <div class="seo-card seo-card-1">
                    <span class="seo-card-url">meklti.tn/r/le-gourmet</span>
                    <span class="seo-card-title">Le Gourmet — Restaurant à Sfax</span>
                    <span class="seo-card-link">https://meklti.tn/r/le-gourmet</span>
                    <span class="seo-card-desc">Cuisine tunisienne et méditerranéenne...</span>
                </div>
                <div class="seo-card seo-card-2">
                    <span class="seo-card-url">meklti.tn/r/da-pietro</span>
                    <span class="seo-card-title">Da Pietro — Pizzeria à Tunis</span>
                    <span class="seo-card-link">https://meklti.tn/r/da-pietro</span>
                    <span class="seo-card-desc">Pizza napolitaine au feu de bois...</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="how">
    <div class="container">
        <div class="section-head">
            <h2><?= e(t('how.title')) ?></h2>
            <p><?= e(t('how.subtitle')) ?></p>
        </div>
        <ol class="steps-grid">
            <li class="step-card">
                <span class="step-num">1</span>
                <h3><?= e(t('how.s1')) ?></h3>
                <p><?= e(t('how.s1d')) ?></p>
            </li>
            <li class="step-card">
                <span class="step-num">2</span>
                <h3><?= e(t('how.s2')) ?></h3>
                <p><?= e(t('how.s2d')) ?></p>
            </li>
            <li class="step-card">
                <span class="step-num">3</span>
                <h3><?= e(t('how.s3')) ?></h3>
                <p><?= e(t('how.s3d')) ?></p>
            </li>
        </ol>
    </div>
</section>

<section class="section" id="pricing">
    <div class="container">
        <div class="section-head">
            <h2><?= e(t('pricing.title')) ?></h2>
            <p><?= e(t('pricing.subtitle')) ?></p>
        </div>
        <div class="pricing-grid">
            <article class="pricing-card">
                <div class="price-tag">
                    <span class="price-amount">0<sup>DT</sup></span>
                    <span class="price-period"><?= e(t('pricing.free_period')) ?></span>
                </div>
                <h3><?= e(t('pricing.free_name')) ?></h3>
                <ul class="pricing-list">
                    <li><?= e(t('pricing.p1')) ?></li>
                    <li><?= e(t('pricing.p2')) ?></li>
                    <li><?= e(t('pricing.p3')) ?></li>
                    <li><?= e(t('pricing.p4')) ?></li>
                    <li><?= e(t('pricing.p5')) ?></li>
                </ul>
                <a class="btn btn-primary btn-lg" href="<?= url('contact') ?>"><?= e(t('hero.cta_primary')) ?></a>
            </article>
            <article class="pricing-card pricing-card--featured">
                <span class="pricing-badge"><?= e(t('pricing.annual_badge')) ?></span>
                <div class="price-tag">
                    <span class="price-amount">100<sup>DT</sup></span>
                    <span class="price-period"><?= e(t('pricing.annual_period')) ?></span>
                </div>
                <h3><?= e(t('pricing.annual_name')) ?></h3>
                <ul class="pricing-list">
                    <li><?= e(t('pricing.a1')) ?></li>
                    <li><?= e(t('pricing.a2')) ?></li>
                    <li><?= e(t('pricing.a3')) ?></li>
                    <li><?= e(t('pricing.a4')) ?></li>
                    <li><?= e(t('pricing.a5')) ?></li>
                </ul>
                <a class="btn btn-primary btn-lg" href="<?= url('contact') ?>"><?= e(t('hero.cta_primary')) ?></a>
            </article>
            <article class="pricing-card pricing-card--permanent">
                <div class="price-tag">
                    <span class="price-amount">250<sup>DT</sup></span>
                    <span class="price-period">∞ <?= e(t('pricing.permanent_period')) ?></span>
                </div>
                <h3><?= e(t('pricing.permanent_name')) ?></h3>
                <ul class="pricing-list">
                    <li><?= e(t('pricing.pm1')) ?></li>
                    <li><?= e(t('pricing.pm2')) ?></li>
                    <li><?= e(t('pricing.pm3')) ?></li>
                    <li><?= e(t('pricing.pm4')) ?></li>
                </ul>
                <a class="btn btn-primary btn-lg" href="<?= url('contact') ?>"><?= e(t('hero.cta_primary')) ?></a>
            </article>
        </div>
        <p class="pricing-note"><?= e(t('pricing.note')) ?></p>
    </div>
</section>

<section class="section section-cta">
    <div class="container cta-inner">
        <h2><?= e(t('cta.title')) ?></h2>
        <p><?= e(t('cta.desc')) ?></p>
        <a class="btn btn-light btn-lg" href="<?= url('contact') ?>"><?= e(t('hero.cta_primary')) ?></a>
    </div>
</section>