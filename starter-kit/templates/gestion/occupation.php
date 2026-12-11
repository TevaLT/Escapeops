<?php
/** @var int $jours */
/** @var list<int> $periodes */
/** @var string $du */
/** @var string $au */
/** @var list<array{id_salle: int, nom: string, offertes: int, reservees: int, taux: ?int}> $salles */
/** @var array{offertes: int, reservees: int, taux: ?int} $total */
$titre = "Taux d'occupation";
require __DIR__ . '/../partials/header.php';
?>
<p><a href="/gestion">← Tableau de bord</a></p>

<section class="hero">
    <p class="eyebrow">Gestion</p>
    <h1>Taux d'occupation</h1>
    <p>Sessions proposées du <?= e(jour_fr($du)) ?> au <?= e(jour_fr($au)) ?> (sessions annulées exclues) : une session est occupée si un groupe a confirmé sa réservation.</p>
</section>

<nav class="subnav" aria-label="Période">
    <?php foreach ($periodes as $periode): ?>
        <a href="/gestion/occupation?jours=<?= (int) $periode ?>"><?= $periode === $jours ? '<strong>' . (int) $periode . ' jours</strong>' : (int) $periode . ' jours' ?></a>
    <?php endforeach; ?>
</nav>

<table>
    <thead>
    <tr><th>Salle</th><th>Sessions proposées</th><th>Sessions occupées</th><th>Taux</th></tr>
    </thead>
    <tbody>
    <?php foreach ($salles as $salle): ?>
        <tr>
            <td><a href="/gestion/salles/<?= (int) $salle['id_salle'] ?>"><?= e($salle['nom']) ?></a></td>
            <td><?= (int) $salle['offertes'] ?></td>
            <td><?= (int) $salle['reservees'] ?></td>
            <td>
                <?php if ($salle['taux'] === null): ?>
                    <?= e('—') ?>
                <?php else: ?>
                    <?= (int) $salle['taux'] ?> % <meter min="0" max="100" value="<?= (int) $salle['taux'] ?>"><?= (int) $salle['taux'] ?> %</meter>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <tr>
        <td><strong>Toutes les salles</strong></td>
        <td><strong><?= (int) $total['offertes'] ?></strong></td>
        <td><strong><?= (int) $total['reservees'] ?></strong></td>
        <td>
            <?php if ($total['taux'] === null): ?>
                <strong><?= e('—') ?></strong>
            <?php else: ?>
                <strong><?= (int) $total['taux'] ?> %</strong> <meter min="0" max="100" value="<?= (int) $total['taux'] ?>"><?= (int) $total['taux'] ?> %</meter>
            <?php endif; ?>
        </td>
    </tr>
    </tbody>
</table>
<?php require __DIR__ . '/../partials/footer.php'; ?>
