<?php
// Los archivos SQL nuevos se detectan aunque todavia no tengan una descripcion aqui.
return [
    '001_create_champion_builds.sql' => ['title' => 'Builds de campeones', 'description' => 'Crea las builds y sus listas ordenadas de items.'],
    '002_seed_wild_rift_items_7_1.sql' => ['title' => 'Catalogo inicial de items', 'description' => 'Agrega los items de Wild Rift 7.1 que todavia no existen.', 'type' => 'data', 'repeatable' => true],
    '003_add_champion_detail_images.sql' => ['title' => 'Imagenes del detalle', 'description' => 'Añade las imagenes de rostro y fondo a los campeones.'],
    '004_seed_champion_face_images.sql' => ['title' => 'Completar rostros de campeones', 'description' => 'Completa las imagenes de rostro que estan vacias.', 'type' => 'data', 'repeatable' => true],
    '005_create_champion_analysis.sql' => ['title' => 'Analisis y habilidades', 'description' => 'Crea los atributos de composicion y las habilidades de cada campeon.'],
    '006_create_ability_effects.sql' => ['title' => 'Efectos de habilidades', 'description' => 'Añade el registro de efectos de control y sus condiciones.'],
    '007_optimize_runtime_schema.sql' => ['title' => 'Configuracion y optimizacion', 'description' => 'Actualiza configuracion, sugerencias, permisos e indices de consulta.'],
    '008_add_ability_content.sql' => ['title' => 'Contenido de habilidades', 'description' => 'Añade imagenes, descripciones y el espacio de la habilidad pasiva.'],
    '009_add_transformation_kits_and_build_alternatives.sql' => ['title' => 'Kits y alternativas de builds', 'description' => 'Crea los kits de transformacion y los items alternativos por build.'],
    '010_add_item_category.sql' => ['title' => 'Areas de items', 'description' => 'Permite clasificar los items en peleadores, asesinos, tiradores, magicos, defensivos, soporte y botas.'],
    '011_add_multiple_item_categories.sql' => ['title' => 'Varias areas por item', 'description' => 'Permite asignar varias areas al mismo item y conserva las clasificaciones anteriores.'],
    '012_add_wildrift_statistics.sql' => ['title' => 'Estadisticas reales de Wild Rift', 'description' => 'Añade el cache persistente de estadisticas y la vinculacion entre campeones locales e identificadores de la fuente.'],
    '013_split_tiers_by_role.sql' => ['title' => 'Tier list por linea', 'description' => 'Separa los tiers por campeon y posicion, conservando las clasificaciones actuales en los roles de su ficha.'],
    '014_add_profile_photo.sql' => ['title' => 'Foto de perfil', 'description' => 'Guarda una foto cuadrada por usuario, accesible solo desde su sesion.'],
];
