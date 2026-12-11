<?php
/** @var string $maintenant */
/** @var list<array{id_salle: int, nom: string, sessions: list<array<string, mixed>>}> $salles */
$titre = 'Régie';
$rafraichir = 30;
require __DIR__ . '/../partials/header.php';
$formatEtat = static function (array $session): string {
    $minutes = (int) $session['regie']['minutes'];
    // Au-delà d'une heure : « 7 h 32 » plutôt que « 452 min »
    $duree = $minutes >= 60 ? intdiv($minutes, 60) . ' h ' . sprintf('%02d', $minutes % 60) : $minutes . ' min';
    return match ($session['regie']['etat']) {
        \App\Domain\ControlRoom::EN_COURS => $duree . ' restantes',
        \App\Domain\ControlRoom::DEPASSEMENT => 'dépasse de ' . $duree,
        \App\Domain\ControlRoom::EN_RETARD => 'en retard de ' . $duree,
        \App\Domain\ControlRoom::A_VENIR => 'commence dans ' . $duree,
        \App\Domain\ControlRoom::INTERROMPUE => 'interrompue : voir la fiche',
        default => 'Terminée',
    };
};
?>
<section class="hero regie-entete">
    <p class="eyebrow">Espace du personnel</p>
    <h1>Régie</h1>
    <p class="regie-heure"><?= e((new DateTimeImmutable($maintenant))->format('H:i')) ?></p>
    <p>Page actualisée toutes les 30 secondes. <a href="/espace/regie">Actualiser maintenant</a></p>
</section>
<section class="regie-salles" aria-label="État des salles">
    <?php foreach ($salles as $salle): ?>
        <article class="regie-salle">
            <h2><?= e($salle['nom']) ?></h2>
            <?php if ($salle['sessions'] === []): ?>
                <p class="empty">Aucune session aujourd'hui.</p>
            <?php else: ?>
                <?php foreach (array_slice($salle['sessions'], 0, 2) as $index => $session): ?>
                    <a class="regie-session" href="/espace/sessions/<?= (int) $session['id_session'] ?>">
                        <span class="regie-prochain-label"><?= $index === 0 && $session['regie']['etat'] !== \App\Domain\ControlRoom::A_VENIR ? 'Maintenant' : ($index === 0 ? 'Prochaine' : 'Ensuite') ?></span>
                        <strong><?= e(heure_fr($session['date_debut'])) ?>–<?= e(heure_fr($session['date_fin'])) ?></strong>
                        <span><?= $session['gm_nom'] !== null ? e($session['gm_prenom'] . ' ' . $session['gm_nom']) : 'personnel manquant' ?></span>
                        <?php if ($session['groupe'] !== null): ?><span><?= e($session['groupe']) ?></span><?php endif; ?>
                        <span class="badge badge-statut-<?= e(strtolower($session['statut'])) ?>"><?= e(libelle_statut($session['statut'])) ?></span>
                        <span class="regie-etat regie-etat-<?= e(strtolower($session['regie']['etat'])) ?>"><?= e(\App\Domain\ControlRoom::label($session['regie']['etat'])) ?> · <?= e($formatEtat($session)) ?></span>
                    </a>
                <?php endforeach; ?>
                <?php if (count($salle['sessions']) === 1): ?><p class="empty">Aucune autre session aujourd'hui.</p><?php endif; ?>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
