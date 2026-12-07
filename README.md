# AVOCADO — Personalized AI Meal Planning Application

AVOCADO is a personalized meal-planning application that generates weekly meal plans based on a user's profile, nutritional goals, dietary preferences, allergies, and health conditions.

The project combines a Flutter frontend, a Laravel REST API backend, a Python FastAPI meal-generation service, and an Experta-based rule engine. MySQL is used to store user information, food data, and generated meal plans.

The main goal is to generate meal plans that are not only nutritionally appropriate but also respect individual dietary restrictions and preferences.

## 1. Main Features

- **Personalized meal planning:** Generates a seven-day meal plan based on the user's profile and nutritional requirements.
- **Nutritional calculations:** Calculates daily calorie requirements, macronutrients, and water intake.
- **Rule-based food filtering:** Uses Experta to reject foods that conflict with allergies, dietary preferences, or health conditions.
- **Intelligent meal selection:** Scores suitable foods according to nutritional targets, meal type, user goals, and variety.
- **Food classification:** Uses an Ollama language model in a separate processing pipeline to classify foods into meal categories.
- **User authentication:** Uses Laravel Sanctum to authenticate users and protect API requests.
- **Food information and images:** Retrieves food information from MySQL and serves food images through Laravel.

## 2. System Architecture

The application consists of several components that work together.

| Component | Responsibility |
|---|---|
| Flutter | User interface and communication with the backend services |
| Laravel | Authentication, user management, application APIs, and food image serving |
| FastAPI | Receives meal-generation requests and coordinates the Python meal engine |
| Experta | Applies rule-based filtering and scoring to food items |
| MySQL | Stores users, food information, and generated meal plans |
| Ollama | Used by a separate food-classification script |

### Meal generation architecture

**Important:** Flutter communicates directly with FastAPI when generating a meal plan. Laravel does not forward the meal-generation request to Python.

The communication flow is:

```text
                    Flutter Application
                            |
                            |
                  POST /generate
                  Authorization: Bearer token
                            |
                            v
                    Python FastAPI
                      Port 8000
                            |
                            |
                  Validate access token
                            |
                            v
                    Laravel API
                      Port 9000
                            |
                            |
                    GET /api/user
                            |
                            v
                  Authenticated user
                            |
                            |
                            v
                    Python FastAPI
                            |
                  Retrieve user profile
                    and food information
                            |
                            v
                     MySQL Database
                            |
                            v
                  Nutrition calculations
                            |
                            v
                   Experta Rule Engine
                            |
                            v
                  Meal selection and scoring
                            |
                            v
                 Save weekly plan in MySQL
                            |
                            v
                    Return JSON response
                            |
                            v
                    Flutter Application
```

### How the communication works

1. The user requests a weekly meal plan from the Flutter application.
2. Flutter sends a `POST /generate` request directly to the FastAPI service, including the user's Laravel Sanctum Bearer token.
3. FastAPI sends a request to Laravel's `GET /api/user` endpoint with that token.
4. Laravel validates the token and returns the authenticated user's information.
5. Python uses the authenticated user's ID to retrieve the complete profile and relevant food information directly from MySQL.
6. The Python meal engine calculates nutritional requirements, filters unsuitable foods, and generates the weekly plan.
7. The generated meals are saved directly into the MySQL `planned_meals` table.
8. FastAPI returns the generated plan as JSON to Flutter.

Laravel is therefore responsible for authentication and other application APIs, while Python handles the actual meal-generation process.

### Services that must be running

For the normal meal-generation workflow, the following services must be available:

- MySQL database.
- Laravel backend on port `9000`.
- Python FastAPI service on port `8000`.

Ollama is **not required** for normal weekly meal generation. It is only used by the separate food-classification script.

## 3. Project Structure

```text
Avocado/
│
├── ParallelProgramming/
│   ├── app/
│   │   ├── Http/
│   │   │   └── Controllers/
│   │   ├── Models/
│   │   └── Services/
│   │
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   └── migrations/
│   │
│   ├── public/
│   │   └── storage/
│   │
│   ├── resources/
│   ├── routes/
│   │   └── api.php
│   │
│   ├── storage/
│   ├── tests/
│   │
│   ├── .env.example
│   ├── artisan
│   ├── composer.json
│   └── package.json
│
├── meal_engine_3.py
├── project2_1.py
├── comprehensive_foods_usda.csv
├── requirements.txt
├── README.md
└── .gitignore
```

### Important files

**`meal_engine_3.py`**

The main Python meal-generation service. It contains:

- FastAPI endpoints.
- Laravel token validation.
- MySQL database connections and queries.
- User profile and food retrieval.
- Nutritional calculations.
- Experta filtering and scoring engines.
- Meal selection logic.
- Weekly plan generation and database storage.

**`project2_1.py`**

A separate food-classification and processing script. It communicates with Ollama to classify food items into breakfast, lunch, dinner, and snack categories. It also uses Experta to validate classification results.

**`ParallelProgramming/`**

The Laravel backend. It handles authentication, user registration, profiles, onboarding information, food-related endpoints, meal-related APIs, progress tracking, and other application functionality.

**`comprehensive_foods_usda.csv`**

The food dataset used in the project's food-data processing workflow.

**`requirements.txt`**

Contains the Python dependencies required by the Python services and scripts.

## 4. Python Meal Generation Engine

The main meal-generation service is implemented in `meal_engine_3.py` using FastAPI and Experta.

It is divided into several logical stages.

### 4.1 User Authentication and Data Retrieval

FastAPI receives the Bearer token from Flutter and validates it through Laravel.

After authentication, Python retrieves the user's profile from MySQL, including information such as:

- Age, gender, height, and weight.
- Dietary preferences.
- Daily meal preferences.
- Allergies.
- Health conditions.
- Personal goal.

It also retrieves available foods and their nutritional information, including calories, protein, carbohydrates, fats, ingredients, dietary flags, and meal-category flags.

### 4.2 Nutritional Calculations

The engine calculates the user's nutritional requirements using the Mifflin-St Jeor equation.

**Basal Metabolic Rate (BMR)**

For males:

```text
BMR = 10 × weight + 6.25 × height - 5 × age + 5
```

For females:

```text
BMR = 10 × weight + 6.25 × height - 5 × age - 161
```

Weight is measured in kilograms and height in centimeters.

**Daily calorie requirements**

```text
Maintenance Calories = BMR × 1.4
```

The engine then adjusts the calorie target according to the user's goal:

| Goal | Calorie adjustment |
|---|---:|
| Lose weight | -500 kcal |
| Maintain weight | 0 kcal |
| Gain weight | +500 kcal |
| Build muscle | 0 kcal |

The resulting target has a minimum floor of 1200 kcal. If the calculated value falls below this threshold, the engine also returns a safety warning.

**Macronutrient distribution**

For muscle gain:

- Protein: 35%
- Carbohydrates: 45%
- Fat: 20%

For other goals:

- Protein: 25%
- Carbohydrates: 50%
- Fat: 25%

The engine converts these percentages into grams using 4 kcal per gram of protein or carbohydrates and 9 kcal per gram of fat.

**Water intake**

```text
Daily Water Intake = Weight × 0.035
```

The result is expressed in liters.

**Daily meal distribution**

The daily calorie target is divided as follows:

| Meal | Percentage |
|---|---:|
| Breakfast | 25% |
| Lunch | 35% |
| Dinner | 25% |
| Snacks | 15% |

### 4.3 Experta Food Filtering Engine

The `FoodFilterEngine` uses Experta rules to determine which foods are suitable for a user.

Instead of relying on a single generic filter, the engine applies multiple rules based on the user's profile.

Examples include:

- Rejecting alcohol and pork.
- Rejecting foods containing ingredients associated with the user's allergies.
- Applying vegan, vegetarian, and halal restrictions.
- Applying diabetes-related sugar restrictions.
- Applying sodium restrictions for hypertension and heart disease.
- Applying saturated-fat and cholesterol restrictions for relevant health conditions.
- Rejecting gluten-containing foods for users with celiac disease.
- Applying protein restrictions for kidney disease.
- Rejecting foods containing ingredients the user dislikes.

The engine uses facts such as `UserProfile`, `FoodItem`, and `Rejected` to represent the information being evaluated.

When a rule is triggered, a rejection fact is created. The final allowed-food list excludes rejected food IDs.

### 4.4 Experta Meal Scoring Engine

After unsuitable foods have been removed, the `MealScoringEngine` evaluates the remaining candidates.

The engine applies scoring rules that consider:

- Protein and fiber content.
- The user's nutritional goal.
- The meal category.
- Calorie requirements.
- Foods already used in the plan.
- Repeated protein sources.
- Foods that are less appropriate for a particular meal.
- Late-night meal preferences.

Examples:

| Condition | Scoring effect |
|---|---|
| High protein | Bonus |
| High fiber | Bonus |
| Suitable for muscle gain | Bonus |
| Suitable for weight loss | Bonus |
| Food already used | -40 |
| Repeated protein source | -20 |
| Low-calorie food late at night | +25 |
| Unsuitable meal category | Penalty |

The calorie-proximity score also rewards foods that fit the remaining calorie target.

Experta is responsible for expressing the domain knowledge and decision rules. The actual iteration, candidate selection, and weekly scheduling are handled by ordinary Python code.

### 4.5 Meal Selection

Once foods have been filtered and scored, the Python selection logic builds individual meals.

The selection process:

1. Retrieves foods suitable for the current meal category.
2. Removes duplicate food names.
3. Scores the available candidates.
4. Selects the highest-scoring candidate.
5. Calculates a suitable serving size.
6. Updates the remaining calorie target.
7. Repeats selection when appropriate, with a maximum of two foods per meal.

Serving sizes are constrained to avoid extremely small or large portions. The engine also avoids exceeding the remaining calorie target.

Food IDs are tracked to reduce repetition across the weekly plan. Lunch protein sources are also considered when selecting dinner.

### 4.6 Weekly Plan Generation and Storage

The engine generates a seven-day plan containing:

- Breakfast.
- Lunch.
- Dinner.
- Snacks.

It calculates the meal targets, filters the food database, selects suitable foods, and saves the generated meals directly into MySQL.

The service removes the user's existing planned meals for the current Monday-to-Sunday week before inserting the newly generated plan.

The response includes meal information such as:

- Meal ID.
- Food ID and name.
- Serving size.
- Calories.
- Protein, carbohydrates, and fat.
- Target calories.
- Planned date.
- Food image URL.

Food image URLs are built using Laravel's storage URL, allowing Flutter to retrieve the images through the Laravel backend.

## 5. Food Classification Pipeline

The project includes a separate food-processing and classification pipeline implemented in `project2_1.py`.

This pipeline combines an Ollama language model with an Experta-based expert system to classify food items and determine their nutritional and dietary properties.

It uses two complementary classification approaches:

- **Ollama classification:** Determines which meal categories a food is suitable for.
- **Experta classification:** Determines food properties using predefined knowledge-based rules and nutritional thresholds.

A second Experta engine is then used to detect inconsistencies in the combined results.

### 5.1 Dataset Preparation

The script loads the food dataset from a CSV file using Pandas.

Before classification, it normalizes food information, including:

- Food names.
- Food categories.
- Food types.
- Ingredients.
- Nutritional values.

It also prepares separate text fields for rule-based classification, allergen detection, and validation.

A collection of scientific keyword dictionaries is defined to represent food-related knowledge, including:

- Meat and seafood.
- Dairy and eggs.
- Honey and animal-derived ingredients.
- Alcohol and pork.
- Gluten-containing ingredients.
- Nuts and soy.
- Other common allergens.
- Added sugars and highly processed food indicators.

These dictionaries are converted into regular expressions for consistent keyword detection.

### 5.2 Ollama Meal-Category Classification

The script communicates with a locally running Ollama service using the `llama3.1:8b` model.

For each food item, it sends information such as its name, category, type, and ingredients.

The model is instructed to classify the food into four meal categories:

- Breakfast.
- Lunch.
- Dinner.
- Snacks.

It returns structured JSON containing the food ID and the four classification values.

The script parses the response, checks that the expected food items are present, and associates each result with its corresponding food ID.

### 5.3 Experta Food Classification Engine

The `FoodClassificationEngine` is responsible for determining the dietary, nutritional, and health-related properties of each food item.

Unlike the Ollama classification stage, this engine uses deterministic rules defined through Experta.

It receives a `FoodProfile` fact containing the food's textual information and nutritional values.

The engine evaluates rules to classify properties such as:

| Property | Classification criteria |
|---|---|
| Vegetarian | Checks for meat, seafood, and animal-derived ingredients |
| Vegan | Checks for meat, seafood, dairy, eggs, honey, and animal-derived ingredients |
| High protein | Protein ≥ 20 g |
| High fiber | Fiber ≥ 5 g |
| Low calorie | Calories ≤ 120 |
| High calorie | Calories ≥ 350 |
| Heart healthy | Evaluates health score, fiber, saturated fat, sodium, and cholesterol |
| Weight loss | Evaluates calories, protein, fiber, sugar, and saturated fat |
| Weight gain | Evaluates calorie and protein or fiber thresholds |
| Muscle gain | Evaluates protein, calories, and saturated fat |
| Diabetes friendly | Evaluates calories, carbohydrates, fiber, sugar, and protein |

It also classifies:

- Alcohol presence.
- Pork presence.
- Halal status.
- Dairy presence.
- Egg presence.
- Gluten presence.
- Nut presence.
- Soy presence.
- Seafood presence.

For example, the vegan classification uses keyword rules to detect animal-derived ingredients, while the high-protein classification uses a nutritional threshold.

The classification results are stored in the engine's result dictionary.

### 5.4 Experta Validation Engine

After both classification stages have completed, their results are combined.

The `FoodValidationEngine` uses a separate set of Experta rules to identify potentially contradictory classifications.

Examples include:

- A food classified as halal while its name or category contains a known haram indicator.
- A food classified as vegetarian despite containing meat or seafood.
- A food classified as vegan despite containing dairy, eggs, or seafood.
- A food classified as both low-calorie and high-calorie.
- A food classified as suitable for muscle gain without being classified as high-protein.

If inconsistencies are detected, the food is written to a separate review file instead of the main output.

This makes it possible to identify classifications that may need manual inspection.

### 5.5 Output Files

The script generates two CSV files:

**`food_classification_6.csv`**

Contains food items whose combined classifications pass the validation rules.

**`needs_review.csv`**

Contains food items with detected inconsistencies, together with the corresponding error descriptions.

Both files contain the original food information and the newly generated classification properties.

### 5.6 Overall Classification Workflow

```text
              Original Food Dataset
                       |
                       v
                Pandas Data Loading
                       |
                       v
                 Text Normalization
                       |
             +---------+---------+
             |                   |
             v                   v
        Ollama LLM         Experta Classification
             |                   |
             v                   v
       Meal Categories      Food Properties
       Breakfast            Vegetarian / Vegan
       Lunch                Nutritional Properties
       Dinner               Health-related Properties
       Snacks               Allergens / Restrictions
             |                   |
             +---------+---------+
                       |
                       v
                Combine Results
                       |
                       v
              Experta Validation
                       |
                +------+------+
                |             |
                v             v
           No Errors       Errors Found
                |             |
                v             v
       food_classification  needs_review
             _6.csv             .csv
```

The pipeline therefore uses Ollama for meal-category classification, Experta for rule-based food-property classification, and a second Experta engine for consistency checking.

It is a separate food-data preparation process and does not require Ollama when the normal weekly meal-generation service is running.
## 6. Laravel Backend

The Laravel backend provides the application's REST API and authentication system.

It uses Laravel Sanctum for API token authentication.

Main responsibilities include:

- User registration and login.
- User authentication and logout.
- Personal and lifestyle information.
- Health information and dietary preferences.
- User goals and profile management.
- Food information retrieval.
- Meal-plan management.
- Progress tracking.
- Dashboard data.
- Food image serving.

### Important API endpoints

The following endpoints are defined in the Laravel API routes:

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/register` | Register a user |
| POST | `/api/login` | Authenticate a user |
| GET | `/api/user` | Retrieve the authenticated user |
| POST | `/api/logout` | Log out |
| POST | `/api/personal` | Save personal information |
| POST | `/api/lifestyle` | Save lifestyle information |
| POST | `/api/health` | Save health information |
| POST | `/api/goal` | Save the user's goal |
| GET | `/api/foods` | Retrieve foods |
| GET | `/api/foods/{foodId}` | Retrieve a specific food |
| GET | `/api/plan` | Retrieve meal-plan information |
| GET | `/api/plan/weekly` | Retrieve the weekly plan |
| POST | `/api/plan/generate` | Laravel-side meal generation |
| POST | `/api/analyze-image` | Analyze an uploaded image |

**Note about meal generation:** Laravel contains its own `POST /api/plan/generate` implementation through `AIController`. However, the normal Flutter meal-generation workflow described in this README calls the Python FastAPI `/generate` endpoint directly. These are separate generation paths.

## 7. Technologies Used

| Technology | Usage |
|---|---|
| Flutter | Frontend application |
| PHP / Laravel | REST API backend |
| Laravel Sanctum | API authentication |
| Python | Meal-generation and food-processing logic |
| FastAPI | Python API service |
| Experta | Rule-based expert system |
| MySQL | Database |
| Pandas | Food-data processing |
| Ollama | Food classification using a language model |
| Requests | HTTP communication between services |

## 8. Installation and Setup

### Prerequisites

Install the following before running the project:

- PHP and Composer versions compatible with the Laravel project's `composer.json`.
- Python 3.10 or later.
- MySQL.
- Node.js and npm if you need to build or work with Laravel frontend assets.
- Ollama only if you intend to run the separate food-classification pipeline.

### Step 1 — Clone the repository

```bash
git clone https://github.com/blueishhhh/Avocado-Meal-Planner..git
cd Avocado
```

Replace the repository URL if the GitHub repository name differs.

### Step 2 — Set up the Laravel backend

Open the Laravel directory:

```powershell
cd ParallelProgramming
```

Install PHP dependencies:

```powershell
composer install
```

Create the environment file:

```powershell
Copy-Item .env.example .env
```

Generate the Laravel application key:

```powershell
php artisan key:generate
```

Configure the database settings in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=meal-planner
DB_USERNAME=root
DB_PASSWORD=
```

Make sure the MySQL database exists and has the required application tables.

Run migrations if the database has not already been initialized:

```powershell
php artisan migrate
```

Create the public storage link if it has not already been created:

```powershell
php artisan storage:link
```

Start Laravel on port 9000:

```powershell
php artisan serve --port=9000
```

Laravel should now be accessible at:

```text
http://127.0.0.1:9000
```

Keep this terminal running.

### Step 3 — Set up the Python meal engine

Open a second terminal in the project root:

```powershell
cd Avocado
```

Create a virtual environment:

```powershell
python -m venv .venv
```

Activate it:

```powershell
.\.venv\Scripts\Activate.ps1
```

Install the dependencies:

```powershell
pip install -r requirements.txt
```

Configure the database connection if your MySQL settings differ from the defaults.

The Python service reads these environment variables:

| Variable | Default |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `meal-planner` |
| `DB_USERNAME` | `root` |
| `DB_PASSWORD` | Empty |
| `LARAVEL_URL` | `http://127.0.0.1:9000` |

For example, in PowerShell:

```powershell
$env:DB_HOST="127.0.0.1"
$env:DB_PORT="3306"
$env:DB_DATABASE="meal-planner"
$env:DB_USERNAME="root"
$env:DB_PASSWORD=""
$env:LARAVEL_URL="http://127.0.0.1:9000"
```

Start FastAPI:

```powershell
uvicorn meal_engine_3:app --host 127.0.0.1 --port 8000
```

The service should now be accessible at:

```text
http://127.0.0.1:8000
```

You can check that it is running by opening:

```text
http://127.0.0.1:8000/
```

The expected response is similar to:

```json
{
  "status": "ok",
  "engine": "experta rule-based meal planner"
}
```

Keep this terminal running as well.

### Step 4 — Connect the Flutter application

The Flutter application must use the correct service addresses.

For the normal meal-generation workflow:

```text
POST http://127.0.0.1:8000/generate
```

The request must include the authenticated user's Laravel Sanctum token:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

The Flutter application must be configured with addresses that are reachable from its runtime environment. For example, an Android emulator or a physical device may require a different host address instead of `127.0.0.1`.

## 9. Running the Application

For normal meal generation, start the services in this order:

1. Start MySQL.
2. Start the Laravel backend on port 9000.
3. Start the Python FastAPI service on port 8000.
4. Run the Flutter application.

Both Laravel and FastAPI must remain running while the meal-generation feature is being used.

The Flutter application communicates with FastAPI, and FastAPI communicates with Laravel for token validation and with MySQL for retrieving and saving data.

## 10. Important Notes

- Do not commit `.env` files or real database credentials.
- The Laravel `.env.example` file is provided as a configuration template.
- The Python meal engine connects directly to MySQL; it does not depend on Laravel forwarding database information.
- The Python service uses Laravel to validate the user's authentication token.
- Food images are served through Laravel's public storage URLs.
- Ollama is only needed for the separate food-classification pipeline.
- The CORS configuration in the Python service is permissive and should be restricted appropriately before production deployment.
- The database must contain the expected tables and food data before generating meal plans.

## 11. Future Improvements

Potential improvements include:

- More advanced food recommendations and nutritional scoring.
- Improved meal variety across multiple weeks.
- More flexible serving-size optimization.
- Additional dietary and medical restrictions.
- Improved food classification and validation.
- Production deployment and service configuration.
- More comprehensive automated testing.

---

**AVOCADO** combines conventional backend development with rule-based artificial intelligence to provide personalized meal planning based on nutritional requirements and individual dietary constraints.