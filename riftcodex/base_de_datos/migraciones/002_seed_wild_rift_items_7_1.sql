INSERT INTO items (nombre, imagen)
SELECT 'Boots', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/1001.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Boots');

INSERT INTO items (nombre, imagen)
SELECT 'Berserker''s Greaves', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3006.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Berserker''s Greaves');

INSERT INTO items (nombre, imagen)
SELECT 'Boots of Mana', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Boots of Mana');

INSERT INTO items (nombre, imagen)
SELECT 'Gluttonous Greaves', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Gluttonous Greaves');

INSERT INTO items (nombre, imagen)
SELECT 'Ionian Boots of Lucidity', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3158.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Ionian Boots of Lucidity');

INSERT INTO items (nombre, imagen)
SELECT 'Mercury''s Treads', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3111.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Mercury''s Treads');

INSERT INTO items (nombre, imagen)
SELECT 'Plated Steelcaps', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3047.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Plated Steelcaps');

INSERT INTO items (nombre, imagen)
SELECT 'Boots of Swiftness', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3009.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Boots of Swiftness');

INSERT INTO items (nombre, imagen)
SELECT 'Infinity Edge', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3031.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Infinity Edge');

INSERT INTO items (nombre, imagen)
SELECT 'Bloodthirster', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3072.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Bloodthirster');

INSERT INTO items (nombre, imagen)
SELECT 'Blade of the Ruined King', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3153.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Blade of the Ruined King');

INSERT INTO items (nombre, imagen)
SELECT 'Mortal Reminder', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3033.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Mortal Reminder');

INSERT INTO items (nombre, imagen)
SELECT 'Lord Dominik''s Regards', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3036.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Lord Dominik''s Regards');

INSERT INTO items (nombre, imagen)
SELECT 'Guardian Angel', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3026.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Guardian Angel');

INSERT INTO items (nombre, imagen)
SELECT 'Death''s Dance', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6333.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Death''s Dance');

INSERT INTO items (nombre, imagen)
SELECT 'Maw of Malmortius', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3156.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Maw of Malmortius');

INSERT INTO items (nombre, imagen)
SELECT 'Manamune', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3004.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Manamune');

INSERT INTO items (nombre, imagen)
SELECT 'Trinity Force', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3078.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Trinity Force');

INSERT INTO items (nombre, imagen)
SELECT 'Divine Sunderer', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6632.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Divine Sunderer');

INSERT INTO items (nombre, imagen)
SELECT 'Black Cleaver', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3071.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Black Cleaver');

INSERT INTO items (nombre, imagen)
SELECT 'Sterak''s Gage', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3053.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Sterak''s Gage');

INSERT INTO items (nombre, imagen)
SELECT 'Wit''s End', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3091.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Wit''s End');

INSERT INTO items (nombre, imagen)
SELECT 'Youmuu''s Ghostblade', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3142.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Youmuu''s Ghostblade');

INSERT INTO items (nombre, imagen)
SELECT 'Duskblade of Draktharr', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6691.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Duskblade of Draktharr');

INSERT INTO items (nombre, imagen)
SELECT 'Edge of Night', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3814.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Edge of Night');

INSERT INTO items (nombre, imagen)
SELECT 'Serpent''s Fang', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6695.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Serpent''s Fang');

INSERT INTO items (nombre, imagen)
SELECT 'Navori Quickblades', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6675.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Navori Quickblades');

INSERT INTO items (nombre, imagen)
SELECT 'Essence Reaver', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3508.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Essence Reaver');

INSERT INTO items (nombre, imagen)
SELECT 'The Collector', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6676.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'The Collector');

INSERT INTO items (nombre, imagen)
SELECT 'Runaan''s Hurricane', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3085.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Runaan''s Hurricane');

INSERT INTO items (nombre, imagen)
SELECT 'Rapid Firecannon', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3094.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Rapid Firecannon');

INSERT INTO items (nombre, imagen)
SELECT 'Phantom Dancer', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3046.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Phantom Dancer');

INSERT INTO items (nombre, imagen)
SELECT 'Statikk Shiv', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3087.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Statikk Shiv');

INSERT INTO items (nombre, imagen)
SELECT 'Stormrazor', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3095.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Stormrazor');

INSERT INTO items (nombre, imagen)
SELECT 'Immortal Shieldbow', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6673.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Immortal Shieldbow');

INSERT INTO items (nombre, imagen)
SELECT 'Magnetic Blaster', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Magnetic Blaster');

INSERT INTO items (nombre, imagen)
SELECT 'Solari Chargeblade', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Solari Chargeblade');

INSERT INTO items (nombre, imagen)
SELECT 'Rabadon''s Deathcap', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3089.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Rabadon''s Deathcap');

INSERT INTO items (nombre, imagen)
SELECT 'Luden''s Echo', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3285.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Luden''s Echo');

INSERT INTO items (nombre, imagen)
SELECT 'Infinity Orb', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Infinity Orb');

INSERT INTO items (nombre, imagen)
SELECT 'Liandry''s Torment', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6653.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Liandry''s Torment');

INSERT INTO items (nombre, imagen)
SELECT 'Morellonomicon', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3165.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Morellonomicon');

INSERT INTO items (nombre, imagen)
SELECT 'Void Staff', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3135.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Void Staff');

INSERT INTO items (nombre, imagen)
SELECT 'Riftmaker', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/4633.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Riftmaker');

INSERT INTO items (nombre, imagen)
SELECT 'Nashor''s Tooth', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3115.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Nashor''s Tooth');

INSERT INTO items (nombre, imagen)
SELECT 'Lich Bane', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3100.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Lich Bane');

INSERT INTO items (nombre, imagen)
SELECT 'Awakened Soulstealer', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Awakened Soulstealer');

INSERT INTO items (nombre, imagen)
SELECT 'Crown of the Shattered Queen', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/4644.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Crown of the Shattered Queen');

INSERT INTO items (nombre, imagen)
SELECT 'Rod of Ages', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6657.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Rod of Ages');

INSERT INTO items (nombre, imagen)
SELECT 'Archangel''s Staff', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3003.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Archangel''s Staff');

INSERT INTO items (nombre, imagen)
SELECT 'Horizon Focus', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/4628.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Horizon Focus');

INSERT INTO items (nombre, imagen)
SELECT 'Cosmic Drive', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/4629.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Cosmic Drive');

INSERT INTO items (nombre, imagen)
SELECT 'Oceanid''s Trident', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Oceanid''s Trident');

INSERT INTO items (nombre, imagen)
SELECT 'Crystalline Reflector', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Crystalline Reflector');

INSERT INTO items (nombre, imagen)
SELECT 'Rylai''s Crystal Scepter', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3116.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Rylai''s Crystal Scepter');

INSERT INTO items (nombre, imagen)
SELECT 'Banshee''s Veil', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3102.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Banshee''s Veil');

INSERT INTO items (nombre, imagen)
SELECT 'Sunfire Aegis', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3068.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Sunfire Aegis');

INSERT INTO items (nombre, imagen)
SELECT 'Searing Crown', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Searing Crown');

INSERT INTO items (nombre, imagen)
SELECT 'Randuin''s Omen', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3143.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Randuin''s Omen');

INSERT INTO items (nombre, imagen)
SELECT 'Thornmail', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3075.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Thornmail');

INSERT INTO items (nombre, imagen)
SELECT 'Frozen Heart', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3110.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Frozen Heart');

INSERT INTO items (nombre, imagen)
SELECT 'Dead Man''s Plate', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3742.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Dead Man''s Plate');

INSERT INTO items (nombre, imagen)
SELECT 'Force of Nature', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/4401.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Force of Nature');

INSERT INTO items (nombre, imagen)
SELECT 'Spirit Visage', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3065.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Spirit Visage');

INSERT INTO items (nombre, imagen)
SELECT 'Warmog''s Armor', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3083.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Warmog''s Armor');

INSERT INTO items (nombre, imagen)
SELECT 'Amaranth Twinguard', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Amaranth Twinguard');

INSERT INTO items (nombre, imagen)
SELECT 'Protector''s Vow', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Protector''s Vow');

INSERT INTO items (nombre, imagen)
SELECT 'Zeke''s Convergence', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3050.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Zeke''s Convergence');

INSERT INTO items (nombre, imagen)
SELECT 'Dawnshroud', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Dawnshroud');

INSERT INTO items (nombre, imagen)
SELECT 'Ardent Censer', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3504.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Ardent Censer');

INSERT INTO items (nombre, imagen)
SELECT 'Harmonic Echo', 'assets/logo.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Harmonic Echo');

INSERT INTO items (nombre, imagen)
SELECT 'Staff of Flowing Water', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/6616.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Staff of Flowing Water');

INSERT INTO items (nombre, imagen)
SELECT 'Imperial Mandate', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/4005.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Imperial Mandate');

INSERT INTO items (nombre, imagen)
SELECT 'Redemption Enchant', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3107.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Redemption Enchant');

INSERT INTO items (nombre, imagen)
SELECT 'Locket Enchant', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3190.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Locket Enchant');

INSERT INTO items (nombre, imagen)
SELECT 'Stasis Enchant', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3157.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Stasis Enchant');

INSERT INTO items (nombre, imagen)
SELECT 'Quicksilver Enchant', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3140.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Quicksilver Enchant');

INSERT INTO items (nombre, imagen)
SELECT 'Protobelt Enchant', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3152.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Protobelt Enchant');

INSERT INTO items (nombre, imagen)
SELECT 'Gargoyle Enchant', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3193.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Gargoyle Enchant');

INSERT INTO items (nombre, imagen)
SELECT 'Teleport Enchant', 'https://ddragon.leagueoflegends.com/cdn/14.24.1/img/item/3070.png'
WHERE NOT EXISTS (SELECT 1 FROM items WHERE nombre = 'Teleport Enchant');
