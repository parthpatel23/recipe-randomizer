-- Optional demo account so you can try the app straight away.
-- Login: demo / DemoPass123  (change or delete it for real use)
USE recipe_randomizer;

INSERT INTO users (id, username, email, password) VALUES
(1, 'demo', 'demo@recipe-randomizer.test', '$2y$10$3jHdvkfJh9lnnOi.AzB0ZelKD4Ol5oGAg7CzRyknknUnVPgka7trG');

INSERT INTO dietary_preferences (user_id, preference) VALUES (1, 'both');

-- Same pantry as the original project's test user
INSERT INTO pantry (user_id, ingredient_id, amount) VALUES
(1, 2, '2 pcs'),   -- Onion
(1, 3, '3 pcs'),   -- Tomato
(1, 4, '5 cloves'),-- Garlic
(1, 5, '1 kg'),    -- Rice
(1, 6, '200 g'),   -- Salt
(1, 7, '500 g');   -- Chicken Breast
