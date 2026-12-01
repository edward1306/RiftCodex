UPDATE campeones
SET imagen_icono = imagen
WHERE (imagen_icono IS NULL OR imagen_icono = '')
  AND imagen LIKE 'https://ddragon.leagueoflegends.com/cdn/15.6.1/img/champion/%.png';

UPDATE campeones
SET imagen_icono = CONCAT(
    'https://ddragon.leagueoflegends.com/cdn/15.6.1/img/champion/',
    SUBSTRING_INDEX(SUBSTRING_INDEX(imagen, '/splash/', -1), '_', 1),
    '.png'
)
WHERE (imagen_icono IS NULL OR imagen_icono = '')
  AND imagen LIKE 'https://ddragon.leagueoflegends.com/cdn/img/champion/splash/%';

UPDATE campeones
SET imagen_icono = 'https://ddragon.leagueoflegends.com/cdn/15.6.1/img/champion/Chogath.png'
WHERE nombre = 'Cho''Gath'
  AND (imagen_icono IS NULL OR imagen_icono = '');

UPDATE campeones
SET imagen_icono = 'https://ddragon.leagueoflegends.com/cdn/15.6.1/img/champion/Leona.png'
WHERE nombre = 'Leona'
  AND (imagen_icono IS NULL OR imagen_icono = '');
