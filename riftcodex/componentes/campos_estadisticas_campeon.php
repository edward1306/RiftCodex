<?php
require_once dirname(__DIR__) . '/servicios/estadisticas_wild_rift.php';

$statsChampionId = isset($statsChampionId) ? (int) $statsChampionId : 0;
$statsFieldsReady = false;
$statsIdentityOptions = [];
$statsMapping = null;
try {
    $statsFieldsReady = wr_stats_schema_ready($conn);
    if ($statsFieldsReady) {
        $statsIdentityOptions = wr_stats_identity_options($conn);
        if ($statsChampionId > 0) $statsMapping = wr_stats_mapping_get($conn, $statsChampionId);
    }
} catch (Throwable $statsFieldsError) {
    // La edicion del perfil debe seguir disponible si el cache aun no esta listo.
    $statsFieldsReady = false;
}
$statsSelectedId = '__auto__';
if ($statsMapping && ($statsMapping['mapping_source'] ?? '') === 'manual') {
    $statsSelectedId = (string) ($statsMapping['external_id'] ?? '');
}
$statsMappedExternalId = $statsMapping ? (string) ($statsMapping['external_id'] ?? '') : '';
$statsKnownIds = [];
?>
<div class="grupo-formulario champion-stats-identity-field">
    <?php if ($statsFieldsReady): ?>
        <label for="stats_external_id">Vinculacion de estadisticas · China</label>
        <input type="hidden" name="stats_mapping_present" value="1">
        <select id="stats_external_id" name="stats_external_id" aria-describedby="statsIdentityHelp">
            <option value="__auto__" <?php echo $statsSelectedId === '__auto__' ? 'selected' : ''; ?>>Automatico: solo coincidencias verificadas</option>
            <option value="" <?php echo $statsSelectedId === '' ? 'selected' : ''; ?>>Sin vincular</option>
            <?php foreach ($statsIdentityOptions as $statsIdentity): ?>
                <?php
                $statsOptionId = (string) ($statsIdentity['id'] ?? '');
                if ($statsOptionId === '' || isset($statsKnownIds[$statsOptionId])) continue;
                $statsKnownIds[$statsOptionId] = true;
                $statsOptionName = trim((string) ($statsIdentity['name'] ?? '')) ?: $statsOptionId;
                ?>
                <option value="<?php echo htmlspecialchars($statsOptionId, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $statsSelectedId === $statsOptionId ? 'selected' : ''; ?>><?php echo htmlspecialchars($statsOptionName . ' — ' . $statsOptionId, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
            <?php if ($statsMappedExternalId !== '' && !isset($statsKnownIds[$statsMappedExternalId])): ?>
                <option value="<?php echo htmlspecialchars($statsMappedExternalId, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $statsSelectedId === $statsMappedExternalId ? 'selected' : ''; ?>><?php echo htmlspecialchars($statsMappedExternalId . ' — vinculacion guardada', ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endif; ?>
        </select>
        <small id="statsIdentityHelp">Relaciona este perfil con el campeon de la fuente. El ID externo no es el ID local de tu base de datos. Esta lista utiliza el ultimo catalogo almacenado.</small>
        <?php if ($statsMappedExternalId !== ''): ?>
            <small>Vinculacion actual: <?php echo htmlspecialchars($statsMappedExternalId, ENT_QUOTES, 'UTF-8'); ?> · Riot key: <?php echo htmlspecialchars((string) ($statsMapping['riot_key'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> · Wild Rift hero_id: <?php echo htmlspecialchars((string) ($statsMapping['hero_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>.</small>
        <?php elseif ($statsChampionId > 0): ?>
            <small>Este campeon todavia no tiene una vinculacion verificada. Sus estadisticas no se asignaran por suposicion.</small>
        <?php endif; ?>
        <?php if (!$statsIdentityOptions): ?>
            <small>El catalogo aun no esta disponible. Actualiza las estadisticas desde Meta para cargarlo; puedes conservar la vinculacion actual o dejar la deteccion automatica.</small>
        <?php endif; ?>
    <?php else: ?>
        <small>La vinculacion de estadisticas estara disponible despues de aplicar la migracion 012 y cargar los datos desde Meta. Puedes guardar el perfil mientras tanto.</small>
    <?php endif; ?>
</div>
