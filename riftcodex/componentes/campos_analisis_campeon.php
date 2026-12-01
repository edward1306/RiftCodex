<?php
$analysisData = isset($analysisData) && is_array($analysisData) ? $analysisData : champion_analysis_defaults();
$traitValues = $analysisData['traits'];
$abilityValues = $analysisData['abilities'];
$effectTypes = champion_effect_types();
$effectApplications = champion_effect_applications();
$effectDifficulties = champion_effect_difficulties();
?>

<section class="champion-form-card champion-analysis-card" id="analisis-composicion" data-editor-section>
    <div class="champion-form-card-head">
        <span class="form-step">03</span>
        <div>
            <h2>Analisis de composicion</h2>
            <p>Clasifica al campeon y los efectos principales de sus habilidades.</p>
        </div>
    </div>

    <label class="analysis-reviewed-toggle">
        <input type="checkbox" name="traits[revisado]" value="1" <?php echo !empty($traitValues['revisado']) ? 'checked' : ''; ?>>
        <span>Analisis revisado</span>
    </label>

    <div class="analysis-traits-grid">
        <?php foreach (champion_trait_definitions() as $traitKey => $traitLabel): ?>
            <?php $traitValue = champion_analysis_level($traitValues[$traitKey] ?? 0); ?>
            <label class="analysis-trait-control">
                <span><?php echo htmlspecialchars($traitLabel); ?></span>
                <output data-trait-output="<?php echo htmlspecialchars($traitKey); ?>"><?php echo $traitValue; ?></output>
                <input type="range" name="traits[<?php echo htmlspecialchars($traitKey); ?>]" data-trait-input="<?php echo htmlspecialchars($traitKey); ?>" min="0" max="3" step="1" value="<?php echo $traitValue; ?>">
            </label>
        <?php endforeach; ?>
    </div>

    <div class="analysis-abilities-head">
        <h3>Habilidades</h3>
        <span>Kit principal · los kits adicionales se gestionan despues de crear el campeon</span>
    </div>

    <div class="analysis-abilities-grid">
        <?php foreach (champion_ability_slots() as $slot => $slotLabel): ?>
            <?php $ability = $abilityValues[$slot]; ?>
            <article class="analysis-ability-card">
                <div class="analysis-ability-title">
                    <strong><?php echo $slotLabel; ?></strong>
                    <input type="text" name="abilities[<?php echo $slot; ?>][nombre]" value="<?php echo htmlspecialchars($ability['nombre'] ?? ''); ?>" placeholder="Nombre de habilidad">
                </div>

                <div class="analysis-ability-content-fields <?php echo $slot === 'p' ? 'has-description' : 'image-only'; ?>">
                    <label>
                        <span>Imagen de la habilidad</span>
                        <input type="url" name="abilities[<?php echo $slot; ?>][imagen]" value="<?php echo htmlspecialchars($ability['imagen'] ?? ''); ?>" placeholder="https://.../habilidad.png">
                    </label>
                    <?php if ($slot === 'p'): ?>
                        <label>
                            <span>Descripcion de la pasiva</span>
                            <textarea name="abilities[p][descripcion]" rows="3" placeholder="Explica brevemente que hace la pasiva"><?php echo htmlspecialchars($ability['descripcion'] ?? ''); ?></textarea>
                        </label>
                    <?php endif; ?>
                </div>

                <?php $abilityEffects = isset($ability['effects']) && is_array($ability['effects']) ? $ability['effects'] : []; ?>
                <div class="analysis-effects-section">
                    <div class="analysis-effects-head">
                        <span>Efectos de control</span>
                        <button type="button" data-add-effect="<?php echo $slot; ?>" data-next-index="<?php echo count($abilityEffects); ?>">Agregar efecto</button>
                    </div>

                    <div class="analysis-effects-list" data-effect-list="<?php echo $slot; ?>">
                        <p class="analysis-effect-empty" <?php echo !empty($abilityEffects) ? 'hidden' : ''; ?>>Sin efectos registrados.</p>
                        <?php foreach ($abilityEffects as $effectIndex => $effect): ?>
                            <article class="analysis-effect-row" data-effect-row>
                                <div class="analysis-effect-main">
                                    <select name="abilities[<?php echo $slot; ?>][effects][<?php echo $effectIndex; ?>][tipo]" aria-label="Tipo de efecto">
                                        <?php foreach ($effectTypes as $typeKey => $typeData): ?>
                                            <option value="<?php echo htmlspecialchars($typeKey); ?>" <?php echo ($effect['tipo'] ?? '') === $typeKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($typeData['label']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="abilities[<?php echo $slot; ?>][effects][<?php echo $effectIndex; ?>][aplicacion]" aria-label="Aplicacion del efecto">
                                        <?php foreach ($effectApplications as $applicationKey => $applicationLabel): ?>
                                            <option value="<?php echo htmlspecialchars($applicationKey); ?>" <?php echo ($effect['aplicacion'] ?? '') === $applicationKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($applicationLabel); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="analysis-remove-effect" data-remove-effect>Eliminar</button>
                                </div>

                                <label class="analysis-condition-toggle">
                                    <input type="checkbox" name="abilities[<?php echo $slot; ?>][effects][<?php echo $effectIndex; ?>][es_condicional]" value="1" data-condition-toggle <?php echo !empty($effect['es_condicional']) ? 'checked' : ''; ?>>
                                    <span>Requiere condicion</span>
                                </label>

                                <div class="analysis-condition-fields <?php echo !empty($effect['es_condicional']) ? 'is-visible' : ''; ?>" data-condition-fields>
                                    <input type="text" name="abilities[<?php echo $slot; ?>][effects][<?php echo $effectIndex; ?>][condicion]" value="<?php echo htmlspecialchars($effect['condicion'] ?? ''); ?>" placeholder="Describe la condicion">
                                    <select name="abilities[<?php echo $slot; ?>][effects][<?php echo $effectIndex; ?>][dificultad]" aria-label="Dificultad de activacion">
                                        <?php foreach ($effectDifficulties as $difficultyValue => $difficultyLabel): ?>
                                            <option value="<?php echo $difficultyValue; ?>" <?php echo (int) ($effect['dificultad'] ?? 2) === $difficultyValue ? 'selected' : ''; ?>><?php echo htmlspecialchars($difficultyLabel); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="analysis-ability-footer">
                    <label class="analysis-mobility-control">
                        <span>Movilidad</span>
                        <select name="abilities[<?php echo $slot; ?>][movilidad]">
                            <option value="0" <?php echo (int) ($ability['movilidad'] ?? 0) === 0 ? 'selected' : ''; ?>>0 - No tiene movilidad</option>
                            <option value="1" <?php echo (int) ($ability['movilidad'] ?? 0) === 1 ? 'selected' : ''; ?>>1 - Aumenta su velocidad de movimiento</option>
                            <option value="2" <?php echo (int) ($ability['movilidad'] ?? 0) === 2 ? 'selected' : ''; ?>>2 - Dash corto o salto de muro</option>
                            <option value="3" <?php echo (int) ($ability['movilidad'] ?? 0) === 3 ? 'selected' : ''; ?>>3 - Varios dashes o desplazamiento largo</option>
                        </select>
                    </label>
                    <label class="analysis-antimobility-toggle"><input type="checkbox" name="abilities[<?php echo $slot; ?>][antimovilidad]" value="1" <?php echo !empty($ability['antimovilidad']) ? 'checked' : ''; ?>><span>Antimovilidad</span></label>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<template id="abilityEffectTemplate">
    <article class="analysis-effect-row" data-effect-row>
        <div class="analysis-effect-main">
            <select name="abilities[__SLOT__][effects][__INDEX__][tipo]" aria-label="Tipo de efecto">
                <?php foreach ($effectTypes as $typeKey => $typeData): ?>
                    <option value="<?php echo htmlspecialchars($typeKey); ?>"><?php echo htmlspecialchars($typeData['label']); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="abilities[__SLOT__][effects][__INDEX__][aplicacion]" aria-label="Aplicacion del efecto">
                <?php foreach ($effectApplications as $applicationKey => $applicationLabel): ?>
                    <option value="<?php echo htmlspecialchars($applicationKey); ?>"><?php echo htmlspecialchars($applicationLabel); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="analysis-remove-effect" data-remove-effect>Eliminar</button>
        </div>
        <label class="analysis-condition-toggle">
            <input type="checkbox" name="abilities[__SLOT__][effects][__INDEX__][es_condicional]" value="1" data-condition-toggle>
            <span>Requiere condicion</span>
        </label>
        <div class="analysis-condition-fields" data-condition-fields>
            <input type="text" name="abilities[__SLOT__][effects][__INDEX__][condicion]" placeholder="Describe la condicion">
            <select name="abilities[__SLOT__][effects][__INDEX__][dificultad]" aria-label="Dificultad de activacion">
                <?php foreach ($effectDifficulties as $difficultyValue => $difficultyLabel): ?>
                    <option value="<?php echo $difficultyValue; ?>" <?php echo $difficultyValue === 2 ? 'selected' : ''; ?>><?php echo htmlspecialchars($difficultyLabel); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </article>
</template>
