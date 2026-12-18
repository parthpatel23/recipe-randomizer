# 🍳 Recipe Randomizer

**Smart meal planning & recipe recommendation system** built with PHP and MySQL.

Tell it what's in your kitchen, and Recipe Randomizer suggests recipes you can cook, picks a random one when you can't decide, and helps you plan the week's meals — then exports the plan as a PDF.

![Dashboard](screenshots/dashboard.png)

## Features

- **User accounts** – register and log in (passwords hashed with `password_hash`)
- **Pantry management** – add ingredients with amounts, update amounts, remove items
- **"You can almost cook…"** – recipes ranked by how many of their ingredients you already have
- **Recipe search** – by recipe name, description or ingredient, with Veg / Non-Veg labels
- **🎲 Random recipe** – picks a random recipe that uses your pantry ingredients, respecting your saved dietary preference (Both / Veg / Non-Veg)
- **Recipe details** – instructions plus an ingredient checklist showing what's already in your pantry
- **Add recipes** – title, description, instructions, vegetarian toggle and an ingredient checklist grouped by category (new ingredients are created on the fly)
- **Meal plan calendar** – plan Breakfast / Lunch / Dinner on any date (FullCalendar), click a meal to view or remove it
- **PDF export** – download your meal plan as a clean table PDF (Dompdf)

## Screenshots

| Random recipe | Recipe details |
| --- | --- |
| ![Find a recipe](screenshots/random.png) | ![Recipe details](screenshots/recipe.png) |

| Meal plan calendar | Add a recipe |
| --- | --- |
| ![Meal plan](screenshots/meal_plan.png) | ![Add recipe](screenshots/add_recipe.png) |

Sample PDF export: [sample-meal-plan.pdf](screenshots/sample-meal-plan.pdf)

## Tech Stack

- **Backend:** PHP 8 (mysqli, prepared statements)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML, CSS, Bootstrap 5, JavaScript
- **Calendar:** FullCalendar
- **PDF:** Dompdf
- **Dev setup:** Docker Compose (or XAMPP)

## Random Recipe Algorithm

```sql
SELECT r.id, r.title, COUNT(*) AS matches
FROM recipes r
JOIN recipe_ingredients ri ON r.id = ri.recipe_id
WHERE ri.ingredient_id IN (
  SELECT ingredient_id FROM pantry WHERE user_id = ?
)
GROUP BY r.id, r.title
HAVING matches > 0
ORDER BY RAND()
LIMIT 1;
```

A vegetarian / non-vegetarian filter is added from the user's saved preference. If nothing in the pantry matches, it falls back to any random recipe.

## Database Design

| Table | Purpose |
| --- | --- |
| `users` | Accounts (username, email, hashed password) |
| `dietary_preferences` | Each user's preference: both / veg / nonveg |
| `ingredients` | Ingredient names and categories |
| `recipes` | Title, description, instructions, vegetarian flag |
| `recipe_ingredients` | Which ingredients (and how much) each recipe needs |
| `pantry` | What each user has, with amount and date added |
| `meal_plan` | Planned meals: date, Breakfast/Lunch/Dinner, note |

Schema: [`database/schema.sql`](database/schema.sql) · Sample data: [`database/seed.sql`](database/seed.sql)

## Getting Started

### Option 1 — Docker (easiest)

```bash
git clone https://github.com/parthpatel23/recipe-randomizer.git
cd recipe-randomizer
docker compose up -d --build
```

Open **http://localhost:8080** and log in with the demo account:

- **Username:** `demo`
- **Password:** `DemoPass123`

The database is created and filled with sample recipes automatically. Stop it with `docker compose down` (add `-v` to reset the data).

### Option 2 — XAMPP

1. Copy the project folder into `C:\xampp\htdocs\recipe-randomizer`.
2. In the project folder, run `composer install` (needed for PDF export).
3. Start **Apache** and **MySQL** in the XAMPP Control Panel.
4. In phpMyAdmin, import `database/schema.sql`, then `database/seed.sql`, then (optional) `database/demo.sql`.
5. Open **http://localhost/recipe-randomizer**.

Database settings live in `includes/db.php` (defaults: `localhost`, user `root`, no password, database `recipe_randomizer`).

## Project Structure

```
recipe-randomizer/
├── index.php              # Dashboard: pantry + suggestions
├── find_recipe.php        # Search + random recipe
├── recipe.php             # Recipe details + add to meal plan
├── add_recipe.php         # Add a new recipe
├── meal_plan.php          # Meal plan calendar
├── save_meal_plan.php     # Save a planned meal (form or JSON)
├── delete_meal.php        # Remove a planned meal
├── meal_events.php        # Calendar events feed (JSON)
├── export_meal_plan.php   # PDF export
├── login.php / register.php / logout.php
├── includes/              # db.php, helpers, header/footer
├── assets/                # CSS, favicon
├── database/              # schema.sql, seed.sql, demo.sql
├── Dockerfile
└── docker-compose.yml
```

## Security

- Prepared statements for every query
- Passwords hashed with `password_hash` / `password_verify`
- CSRF tokens on every form and AJAX request
- All output escaped with `htmlspecialchars`
- Users can only see and change their own pantry and meal plan

## Future Enhancements

- AI-powered recipe generator
- Automatic nutrition calculator
- Ingredient expiry alerts

## Author

**Parth Patel** — Full-Stack Developer
Portfolio: https://parthpatel23.github.io · GitHub: [@parthpatel23](https://github.com/parthpatel23)
