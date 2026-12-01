<?php
require_once dirname(__DIR__) . '/servicios/analisis_campeon.php';

function obtener_campeon_matchup($conn, $id) {
    $stmt = $conn->prepare("SELECT nombre, rol, COALESCE(NULLIF(imagen_icono, ''), imagen) AS imagen FROM campeones WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $campeon = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $campeon ?: ['nombre' => 'Campeon desconocido', 'rol' => '', 'imagen' => ''];
}

function obtener_relaciones_matchup($conn, $id, $tabla, $columna) {
    $stmt = $conn->prepare("SELECT c.nombre
                            FROM {$tabla} r
                            INNER JOIN campeones c ON r.{$columna} = c.id
                            WHERE r.campeon_id = ?
                            ORDER BY c.nombre ASC");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $relaciones = [];
    while ($fila = $resultado->fetch_assoc()) {
        $relaciones[] = $fila['nombre'];
    }
    $stmt->close();

    return $relaciones;
}

$repetidos_nombres = [];
foreach ($repetidos as $id) {
    $campeonRepetido = obtener_campeon_matchup($conn, (int) $id);
    $repetidos_nombres[] = $campeonRepetido['nombre'];
}

$aliadosData = [];
$enemigosData = [];
$counter_counts = [];
$counter_counts_enemigos = [];

foreach ($aliados as $id) {
    $id = (int) $id;
    $campeon = obtener_campeon_matchup($conn, $id);
    $counters = obtener_relaciones_matchup($conn, $id, 'campeon_counters', 'counter_id');
    $fuertes = obtener_relaciones_matchup($conn, $id, 'campeon_fuertes', 'fuerte_id');

    foreach ($counters as $counter) {
        if (!isset($counter_counts[$counter])) {
            $counter_counts[$counter] = [];
        }
        $counter_counts[$counter][] = $campeon['nombre'];
    }

    $aliadosData[] = [
        'id' => $id,
        'campeon' => $campeon,
        'counters' => $counters,
        'fuertes' => $fuertes
    ];
}

foreach ($enemigos as $id) {
    $id = (int) $id;
    $campeon = obtener_campeon_matchup($conn, $id);
    $counters = obtener_relaciones_matchup($conn, $id, 'campeon_counters', 'counter_id');
    $fuertes = obtener_relaciones_matchup($conn, $id, 'campeon_fuertes', 'fuerte_id');

    foreach ($counters as $counter) {
        if (!isset($counter_counts_enemigos[$counter])) {
            $counter_counts_enemigos[$counter] = [];
        }
        $counter_counts_enemigos[$counter][] = $campeon['nombre'];
    }

    $enemigosData[] = [
        'id' => $id,
        'campeon' => $campeon,
        'counters' => $counters,
        'fuertes' => $fuertes
    ];
}

$amenazasComunes = array_filter($counter_counts, function ($afectados) {
    return count(array_unique($afectados)) >= 2;
});
$oportunidadesComunes = array_filter($counter_counts_enemigos, function ($afectados) {
    return count(array_unique($afectados)) >= 2;
});

$analisisAliados = champion_team_analysis($conn, $aliados);
$analisisEnemigos = champion_team_analysis($conn, $enemigos);
$condicionesEnemigas = champion_team_conditional_effects($conn, $enemigos);
$avisosTacticos = [];

if ($analisisEnemigos['revisados'] > 0) {
    if ($analisisEnemigos['control_area'] >= 2) {
        $avisosTacticos[] = 'El rival tiene varias fuentes de control en area; evita pelear demasiado agrupado.';
    }
    if ($analisisEnemigos['control_objetivo'] >= 3) {
        $avisosTacticos[] = 'El rival tiene mucho control dirigido y puede bloquear con facilidad a un objetivo prioritario.';
    }
    if ($analisisEnemigos['campeones_movilidad'] >= 3 && ($analisisAliados['control_objetivo'] + $analisisAliados['antimovilidad']) < 3) {
        $avisosTacticos[] = 'La movilidad rival es alta frente a pocas respuestas de control dirigido o antimovilidad en tu equipo.';
    }
    if ($analisisEnemigos['movilidad_total'] >= 8) {
        $avisosTacticos[] = 'La composicion rival tiene movilidad muy alta y puede entrar o salir rapidamente de las peleas.';
    }
    if ($analisisEnemigos['control_condicional'] >= 3 && $analisisEnemigos['control_condicional'] > $analisisEnemigos['control_directo']) {
        $avisosTacticos[] = 'Gran parte del control rival depende de condiciones; esta atento a sus activadores durante las peleas.';
    }
}
?>

<?php if (!empty($aliados) || !empty($enemigos)): ?>
<div class="matchup-insights">
    <h4>Lectura rapida</h4>
    <div class="matchup-insight-cards">
        <div class="matchup-insight-card">
            <span class="matchup-insight-label">Aliados</span>
            <strong><?php echo count($aliados); ?>/5</strong>
            <small>Composicion propia</small>
        </div>
        <div class="matchup-insight-card">
            <span class="matchup-insight-label">Enemigos</span>
            <strong><?php echo count($enemigos); ?>/5</strong>
            <small>Composicion rival</small>
        </div>
        <div class="matchup-insight-card">
            <span class="matchup-insight-label">Cruces clave</span>
            <strong><?php echo count($amenazasComunes) + count($oportunidadesComunes); ?></strong>
            <small>Amenazas y oportunidades detectadas</small>
        </div>
    </div>

    <div class="matchup-insight-grid">
        <div class="matchup-insight-block">
            <h5>Oportunidades contra enemigos</h5>
            <?php if (!empty($oportunidadesComunes)): ?>
                <?php foreach ($oportunidadesComunes as $counter => $afectados): ?>
                    <p>Considera <strong><?php echo htmlspecialchars($counter); ?></strong>: responde bien contra <?php echo htmlspecialchars(implode(', ', array_unique($afectados))); ?>.</p>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="matchup-empty-note">Sin oportunidades repetidas por ahora.</p>
            <?php endif; ?>
        </div>

        <div class="matchup-insight-block">
            <h5>Amenazas contra tus aliados</h5>
            <?php if (!empty($amenazasComunes)): ?>
                <?php foreach ($amenazasComunes as $counter => $afectados): ?>
                    <p>Cuidado con <strong><?php echo htmlspecialchars($counter); ?></strong>: presiona a <?php echo htmlspecialchars(implode(', ', array_unique($afectados))); ?>.</p>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="matchup-empty-note">Sin amenazas repetidas por ahora.</p>
            <?php endif; ?>
        </div>
    </div>

    <section class="matchup-tactical-analysis">
        <div class="matchup-tactical-heading">
            <div>
                <span>Etiquetas y habilidades</span>
                <h5>Perfil tactico de composicion</h5>
            </div>
        </div>

        <div class="matchup-team-analysis-grid">
            <?php
            $teamAnalyses = [
                ['label' => 'Tu equipo', 'class' => 'is-ally', 'data' => $analisisAliados],
                ['label' => 'Equipo rival', 'class' => 'is-enemy', 'data' => $analisisEnemigos]
            ];
            ?>
            <?php foreach ($teamAnalyses as $teamAnalysis): ?>
                <?php $teamData = $teamAnalysis['data']; ?>
                <article class="matchup-team-analysis <?php echo $teamAnalysis['class']; ?>">
                    <div class="matchup-team-analysis-head">
                        <div>
                            <span><?php echo $teamAnalysis['label']; ?></span>
                            <strong><?php echo $teamData['revisados']; ?>/<?php echo $teamData['campeones']; ?> revisados</strong>
                        </div>
                        <div class="matchup-analysis-levels">
                            <span>Control: <strong><?php echo champion_control_level($teamData); ?></strong></span>
                            <span>Movilidad: <strong><?php echo champion_mobility_level($teamData); ?></strong></span>
                        </div>
                    </div>

                    <div class="matchup-analysis-metrics">
                        <div><strong><?php echo $teamData['control_objetivo']; ?></strong><span>Control a objetivo</span></div>
                        <div><strong><?php echo $teamData['control_area']; ?></strong><span>Control en area</span></div>
                        <div><strong><?php echo $teamData['control_directo']; ?></strong><span>Control directo</span></div>
                        <div><strong><?php echo $teamData['control_condicional']; ?></strong><span>Control condicional</span></div>
                        <div><strong><?php echo $teamData['control_skillshot']; ?></strong><span>Skillshots de control</span></div>
                        <div><strong><?php echo $teamData['habilidades_movilidad']; ?></strong><span>Habilidades moviles</span></div>
                    </div>

                    <div class="matchup-trait-summary">
                        <?php foreach (champion_composition_highlights($teamData) as $highlight): ?>
                            <span><?php echo htmlspecialchars($highlight); ?></span>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($teamData['revisados'] < $teamData['campeones']): ?>
                        <p class="matchup-analysis-incomplete">Analisis parcial: faltan campeones por clasificar.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($condicionesEnemigas)): ?>
            <?php $effectTypeLabels = champion_effect_types(); $difficultyLabels = champion_effect_difficulties(); ?>
            <div class="matchup-conditional-effects">
                <h6>Condiciones de control rival</h6>
                <ul>
                    <?php foreach ($condicionesEnemigas as $conditionalEffect): ?>
                        <?php
                        $typeKey = $conditionalEffect['tipo'] ?? '';
                        $typeLabel = $effectTypeLabels[$typeKey]['label'] ?? $typeKey;
                        $difficulty = (int) ($conditionalEffect['dificultad'] ?? 2);
                        $abilityLabel = trim((string) ($conditionalEffect['habilidad'] ?? ''));
                        if ($abilityLabel === '') {
                            $abilityLabel = strtoupper($conditionalEffect['slot'] ?? '');
                        }
                        ?>
                        <li>
                            <strong><?php echo htmlspecialchars($conditionalEffect['campeon']); ?></strong>
                            <span><?php echo htmlspecialchars($abilityLabel . ' - ' . $typeLabel); ?></span>
                            <small><?php echo htmlspecialchars($conditionalEffect['condicion'] ?: 'Condicion sin descripcion'); ?> - <?php echo htmlspecialchars($difficultyLabels[$difficulty] ?? 'Media'); ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($avisosTacticos)): ?>
            <div class="matchup-tactical-alerts">
                <?php foreach ($avisosTacticos as $aviso): ?>
                    <p><?php echo htmlspecialchars($aviso); ?></p>
                <?php endforeach; ?>
            </div>
        <?php elseif ($analisisEnemigos['revisados'] === 0 && !empty($enemigos)): ?>
            <p class="matchup-analysis-empty">Aun no hay campeones rivales clasificados para generar alertas tacticas.</p>
        <?php endif; ?>
    </section>
</div>
<?php endif; ?>

<?php if (!empty($aliadosData)): ?>
<div class="equipo-resultado">
    <div class="matchup-result-heading">
        <h4>Aliados</h4>
        <span><?php echo count($aliadosData); ?> picks</span>
    </div>
    <div class="cards-fila">
    <?php foreach ($aliadosData as $data): ?>
    <?php
    $camp = $data['campeon'];
    $counter_list = array_map(function ($nombre) use ($repetidos_nombres) {
        $nota = in_array($nombre, $repetidos_nombres, true) ? ' (cuidado)' : '';
        return htmlspecialchars($nombre) . $nota;
    }, $data['counters']);
    $fuerte_list = array_map(function ($nombre) use ($repetidos_nombres) {
        $nota = in_array($nombre, $repetidos_nombres, true) ? ' (destacado)' : '';
        return htmlspecialchars($nombre) . $nota;
    }, $data['fuertes']);
    ?>
    <div class="campeon-card destacado-aliado" data-group="aliados" data-champion-id="<?php echo (int) $data['id']; ?>">
        <img src="<?php echo htmlspecialchars($camp['imagen']); ?>" alt="<?php echo htmlspecialchars($camp['nombre']); ?>" loading="lazy" decoding="async">
        <h5><?php echo htmlspecialchars($camp['nombre']); ?></h5>
        <small><?php echo htmlspecialchars($camp['rol']); ?></small>
        <p><strong>Debil contra:</strong> <?php echo !empty($counter_list) ? implode(', ', $counter_list) : 'Sin datos'; ?></p>
        <p><strong>Fuerte contra:</strong> <?php echo !empty($fuerte_list) ? implode(', ', $fuerte_list) : 'Sin datos'; ?></p>
    </div>
    <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($enemigosData)): ?>
<div class="equipo-resultado">
    <div class="matchup-result-heading">
        <h4>Enemigos</h4>
        <span><?php echo count($enemigosData); ?> picks</span>
    </div>
    <div class="cards-fila">
    <?php foreach ($enemigosData as $data): ?>
    <?php
    $camp = $data['campeon'];
    $counter_list = array_map(function ($nombre) use ($repetidos_nombres) {
        $nota = in_array($nombre, $repetidos_nombres, true) ? ' (considera elegirlo)' : '';
        return htmlspecialchars($nombre) . $nota;
    }, $data['counters']);
    $fuerte_list = array_map(function ($nombre) {
        return htmlspecialchars($nombre);
    }, $data['fuertes']);
    ?>
    <div class="campeon-card destacado-enemigo" data-group="enemigos" data-champion-id="<?php echo (int) $data['id']; ?>">
        <img src="<?php echo htmlspecialchars($camp['imagen']); ?>" alt="<?php echo htmlspecialchars($camp['nombre']); ?>" loading="lazy" decoding="async">
        <h5><?php echo htmlspecialchars($camp['nombre']); ?></h5>
        <small><?php echo htmlspecialchars($camp['rol']); ?></small>
        <p><strong>Debil contra:</strong> <?php echo !empty($counter_list) ? implode(', ', $counter_list) : 'Sin datos'; ?></p>
        <p><strong>Fuerte contra:</strong> <?php echo !empty($fuerte_list) ? implode(', ', $fuerte_list) : 'Sin datos'; ?></p>
    </div>
    <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
