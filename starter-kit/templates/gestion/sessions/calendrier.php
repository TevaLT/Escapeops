<?php
/** @var string $lundi */
/** @var string $precedente */
/** @var string $suivante */
/** @var string $aujourdhui */
/** @var list<array{date: string, sessions: list<array<string, mixed>>}> $jours */
$titre = 'Calendrier des sessions';
$moisComplets = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$moisCourts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$joursComplets = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$lundiDate = new DateTimeImmutable($lundi);
require __DIR__ . '/../../partials/header.php';
?>
<p><a href="/gestion/sessions">← Vue liste</a></p>
<section class="hero">
    <p class="eyebrow">Gestion</p>
    <h1>Calendrier des sessions</h1>
    <p>Semaine du lundi <?= e($lundiDate->format('j')) ?> <?= e($moisComplets[(int) $lundiDate->format('n') - 1]) ?></p>
</section>
<nav class="calendrier-navigation" aria-label="Navigation du calendrier">
    <a href="?semaine=<?= e($precedente) ?>">← Semaine précédente</a>
    <a href="/gestion/sessions/calendrier">Cette semaine</a>
    <a href="?semaine=<?= e($suivante) ?>">Semaine suivante →</a>
</nav>
<section class="calendrier" aria-label="Sessions de la semaine">
    <?php foreach ($jours as $jour): ?>
        <?php $date = new DateTimeImmutable($jour['date']); ?>
        <article class="calendrier-jour<?= $jour['date'] === $aujourdhui ? ' aujourdhui' : '' ?>">
            <h2><?= e($joursComplets[(int) $date->format('w')]) ?> <?= e($date->format('j')) ?> <?= e($moisCourts[(int) $date->format('n') - 1]) ?></h2>
            <?php if ($jour['sessions'] === []): ?>
                <p class="empty">Aucune session.</p>
            <?php else: ?>
                <?php foreach ($jour['sessions'] as $session): ?>
                    <?php $annulee = $session['statut'] === 'ANNULEE'; ?>
                    <a class="calendrier-session<?= $annulee ? ' annulee' : '' ?>" href="/espace/sessions/<?= (int) $session['id_session'] ?>">
                        <strong><?= e(heure_fr($session['date_debut'])) ?>–<?= e(heure_fr($session['date_fin'])) ?></strong>
                        <span><?= e($session['salle']) ?></span>
                        <span><?= $session['gm_nom'] !== null ? e($session['gm_prenom'] . ' ' . $session['gm_nom']) : 'personnel manquant' ?></span>
                        <?php if ($session['groupe'] !== null): ?><span><?= e($session['groupe']) ?></span><?php endif; ?>
                        <span class="badge badge-statut-<?= e(strtolower($session['statut'])) ?>"><?= e(libelle_statut($session['statut'])) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
