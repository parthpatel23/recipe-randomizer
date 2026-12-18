-- Recipe Randomizer — sample data
-- Recipes 1–4 and ingredients 1–10 are the original project data,
-- recovered from the old database. The rest are extra sample recipes.
USE recipe_randomizer;

INSERT INTO ingredients (id, name, category) VALUES
(1, 'Potato', 'Vegetables'),
(2, 'Onion', 'Vegetables'),
(3, 'Tomato', 'Vegetables'),
(4, 'Garlic', 'Vegetables'),
(5, 'Rice', 'Grains'),
(6, 'Salt', 'Spices'),
(7, 'Chicken Breast', 'Meat'),
(8, 'Butter', 'Dairy'),
(9, 'Milk', 'Dairy'),
(10, 'Paneer', 'Dairy'),
(11, 'Egg', 'Meat'),
(12, 'Green Peas', 'Vegetables'),
(13, 'Carrot', 'Vegetables'),
(14, 'Spinach', 'Vegetables'),
(15, 'Ginger', 'Vegetables'),
(16, 'Cumin Seeds', 'Spices'),
(17, 'Chili Powder', 'Spices'),
(18, 'Garam Masala', 'Spices'),
(19, 'Pasta', 'Grains'),
(20, 'Bread', 'Grains'),
(21, 'Cheese', 'Dairy'),
(22, 'Sugar', 'Other'),
(23, 'Oil', 'Other');

INSERT INTO recipes (id, title, description, instructions, vegetarian) VALUES
(1, 'Garlic Rice', 'Simple and flavorful garlic rice.',
 'Cook rice and mix with sautéed garlic and salt.', 1),
(2, 'Chicken Curry', 'A classic spiced chicken curry.',
 'Cook chicken with onion, tomato, and salt.', 0),
(3, 'Mashed Potatoes', 'Creamy mashed potatoes with butter.',
 'Boil potatoes and mash with butter and salt.', 1),
(4, 'Tomato Soup', 'Smooth and creamy tomato soup.',
 'Boil tomatoes, blend, season, and serve.', 1),
(5, 'Chicken Fried Rice', 'Quick and delicious chicken fried rice.',
 '1. Cook the rice and let it cool.\n2. Stir-fry diced chicken in oil until golden.\n3. Add onion, garlic, carrot and peas; cook for 3 minutes.\n4. Toss in the rice and salt, stir-fry on high heat and serve.', 0),
(6, 'Paneer Butter Masala', 'Soft paneer cubes in a rich tomato-butter gravy.',
 '1. Sauté onion, ginger and garlic in butter.\n2. Add chopped tomato, chili powder and salt; cook until soft and blend.\n3. Simmer the gravy with garam masala and a splash of milk.\n4. Add paneer cubes and cook for 5 minutes.', 1),
(7, 'Jeera Rice', 'Fragrant basmati rice tempered with cumin.',
 '1. Heat oil and fry cumin seeds until they crackle.\n2. Add washed rice, salt and water.\n3. Cover and cook until the water is absorbed.', 1),
(8, 'Masala Omelette', 'Fluffy eggs with onion, tomato and spices.',
 '1. Whisk eggs with chopped onion, tomato, chili powder and salt.\n2. Pour into a hot oiled pan.\n3. Cook both sides until set.', 0),
(9, 'Aloo Matar', 'Homestyle potato and green peas curry.',
 '1. Sauté onion, ginger and garlic in oil.\n2. Add tomato, chili powder and salt; cook to a paste.\n3. Add diced potato, peas and water; simmer until tender.\n4. Finish with garam masala.', 1),
(10, 'Palak Paneer', 'Paneer in a smooth, mildly spiced spinach gravy.',
 '1. Blanch spinach and blend to a purée.\n2. Sauté onion, garlic and ginger in oil.\n3. Add the purée, salt and garam masala; simmer.\n4. Stir in paneer cubes and cook for 3 minutes.', 1),
(11, 'Cheesy Pasta', 'Creamy pasta in a buttery cheese sauce.',
 '1. Boil pasta in salted water and drain.\n2. Melt butter, add milk and cheese, and stir into a sauce.\n3. Toss the pasta in the sauce and serve hot.', 1),
(12, 'Egg Fried Rice', 'Classic fried rice with scrambled egg and vegetables.',
 '1. Scramble eggs in oil and set aside.\n2. Stir-fry garlic, carrot and peas.\n3. Add cooked rice, salt and the eggs; toss on high heat.', 0),
(13, 'Garlic Bread', 'Crispy bread with garlic butter.',
 '1. Mix soft butter with crushed garlic and a pinch of salt.\n2. Spread on bread slices, top with cheese if you like.\n3. Toast until golden.', 1),
(14, 'Vegetable Soup', 'Light and warming mixed vegetable soup.',
 '1. Sauté onion and garlic in butter.\n2. Add carrot, peas, potato, salt and water.\n3. Simmer for 15 minutes and serve.', 1);

INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity) VALUES
-- Garlic Rice (original)
(1, 5, '1 cup'), (1, 4, '2 cloves'), (1, 6, '1 tsp'),
-- Chicken Curry (original)
(2, 7, '500 g'), (2, 2, '2 pcs'), (2, 3, '2 pcs'), (2, 6, '1 tsp'),
-- Mashed Potatoes (original)
(3, 1, '2 pcs'), (3, 8, '1 tbsp'), (3, 6, '1 tsp'),
-- Tomato Soup (original)
(4, 3, '3 pcs'), (4, 6, '1/2 tsp'),
-- Chicken Fried Rice
(5, 5, '2 cups'), (5, 7, '250 g'), (5, 2, '1 pcs'), (5, 4, '3 cloves'), (5, 13, '1 pcs'), (5, 12, '1/2 cup'), (5, 23, '2 tbsp'), (5, 6, '1 tsp'),
-- Paneer Butter Masala
(6, 10, '250 g'), (6, 8, '2 tbsp'), (6, 3, '3 pcs'), (6, 2, '1 pcs'), (6, 15, '1 inch'), (6, 4, '3 cloves'), (6, 17, '1 tsp'), (6, 18, '1/2 tsp'), (6, 9, '1/4 cup'), (6, 6, '1 tsp'),
-- Jeera Rice
(7, 5, '1 cup'), (7, 16, '1 tsp'), (7, 23, '1 tbsp'), (7, 6, '1/2 tsp'),
-- Masala Omelette
(8, 11, '3 pcs'), (8, 2, '1 pcs'), (8, 3, '1 pcs'), (8, 17, '1/4 tsp'), (8, 23, '1 tbsp'), (8, 6, '1 pinch'),
-- Aloo Matar
(9, 1, '3 pcs'), (9, 12, '1 cup'), (9, 2, '1 pcs'), (9, 3, '2 pcs'), (9, 15, '1 inch'), (9, 4, '2 cloves'), (9, 17, '1 tsp'), (9, 18, '1/2 tsp'), (9, 23, '2 tbsp'), (9, 6, '1 tsp'),
-- Palak Paneer
(10, 14, '1 bunch'), (10, 10, '200 g'), (10, 2, '1 pcs'), (10, 4, '3 cloves'), (10, 15, '1 inch'), (10, 18, '1/2 tsp'), (10, 23, '1 tbsp'), (10, 6, '1 tsp'),
-- Cheesy Pasta
(11, 19, '200 g'), (11, 8, '1 tbsp'), (11, 9, '1 cup'), (11, 21, '100 g'), (11, 6, '1 tsp'),
-- Egg Fried Rice
(12, 5, '2 cups'), (12, 11, '2 pcs'), (12, 4, '2 cloves'), (12, 13, '1 pcs'), (12, 12, '1/2 cup'), (12, 23, '2 tbsp'), (12, 6, '1 tsp'),
-- Garlic Bread
(13, 20, '4 slices'), (13, 8, '2 tbsp'), (13, 4, '4 cloves'), (13, 21, '50 g'), (13, 6, '1 pinch'),
-- Vegetable Soup
(14, 2, '1 pcs'), (14, 4, '2 cloves'), (14, 13, '1 pcs'), (14, 12, '1/2 cup'), (14, 1, '1 pcs'), (14, 8, '1 tbsp'), (14, 6, '1 tsp');
