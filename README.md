# AVOCADO — Personalized AI Meal Planning Application

AVOCADO is a personalized meal-planning application that generates weekly meal plans according to each user's nutritional requirements, dietary preferences, allergies, health conditions, and personal goals.

The project combines a Flutter mobile application, a Laravel REST API, a Python-based meal-generation service, and rule-based artificial intelligence using Experta. MySQL stores user profiles, food information, and generated meal plans.

The system combines nutritional calculations, food classification, expert-system rules, and meal-scoring techniques to produce meal plans tailored to individual needs.

## 1. Main Features

- **Personalized meal planning:** Generates seven-day meal plans based on user profiles and nutritional requirements.
- **Nutritional calculations:** Calculates daily calorie requirements, macronutrient targets, and estimated water intake.
- **Dietary restriction handling:** Identifies and excludes foods that conflict with allergies, dietary preferences, or health conditions.
- **Intelligent meal selection:** Evaluates suitable foods using scoring rules that consider nutritional value, meal category, personal goals, and variety.
- **Food classification:** Combines language-model classification with deterministic, rule-based food-property classification.
- **User management:** Provides registration, authentication, profile management, and other application services.
- **Food information:** Stores nutritional information and food properties in a centralized database and provides food images to the application.

## 2. System Architecture

AVOCADO is composed of several components, each responsible for a specific part of the application.

| Component | Responsibility |
|---|---|
| Flutter | Mobile user interface and interaction with the application |
| Laravel | REST API, authentication, user management, and application services |
| Python / FastAPI | Meal-generation API and coordination of the meal-generation process |
| Experta | Rule-based food classification, filtering, and meal scoring |
| MySQL | Persistent storage for users, food information, and meal plans |
| Ollama | Language-model-based food meal-category classification |
| Pandas | Food dataset loading and processing |

### How the components work together

The application uses Flutter as its user interface, Laravel as its main application backend, and Python as the intelligent meal-generation service.

The overall workflow is:

1. Users interact with the Flutter application to register, complete their profiles, specify dietary preferences, and set personal goals.
2. Laravel handles authentication and manages the application's user-related data through its REST API.
3. When a user requests a weekly meal plan, the Python FastAPI service authenticates the request using the user's Laravel access token.
4. The Python service retrieves the user's complete profile and available food information from MySQL.
5. The meal-generation engine calculates nutritional requirements and applies Experta rules to identify suitable foods.
6. The scoring system evaluates the remaining foods and selects appropriate candidates for each meal.
7. The generated meals are stored in MySQL and returned to the Flutter application.
8. Laravel also provides the application's other API functionality, including user management, food information, meal-related operations, progress tracking, and food image access.

The project also includes a separate food-classification pipeline that prepares food information and assigns dietary, nutritional, and meal-category properties to food items.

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

The main Python meal-generation service. It contains the FastAPI endpoints, authentication integration, database access, nutritional calculations, Experta filtering and scoring engines, meal-selection logic, and weekly plan generation.

**`project2_1.py`**

The food-classification and processing pipeline. It combines Ollama-based meal-category classification with Experta-based food-property classification and a separate Experta validation engine.

**`ParallelProgramming/`**

The Laravel backend. It contains the REST API, authentication, controllers, models, database migrations, and services responsible for the application's backend functionality.

**`comprehensive_foods_usda.csv`**

The food dataset used by the food-classification pipeline.

**`requirements.txt`**

The Python dependencies required by the meal-generation service and food-processing script.

## 4. Python Meal Generation Engine

The main meal-generation logic is implemented in `meal_engine_3.py`, using Python, FastAPI, MySQL, and Experta.

The generation process consists of several stages.

### 4.1 Authentication and Data Retrieval

FastAPI receives the authenticated user's Laravel Sanctum Bearer token and validates it through Laravel's API.

After successful authentication, the Python service retrieves the user's complete profile from MySQL.

The profile contains information such as:

- Age, gender, height, and weight.
- Dietary preferences.
- Preferred number of daily meals.
- Allergies.
- Health conditions.
- Personal nutritional goal.

The engine also retrieves available foods and their associated information, including:

- Calories, protein, carbohydrates, and fat.
- Ingredients and food names.
- Meal-category suitability.
- Dietary properties.
- Health-related properties.
- Allergen information.
- Food image paths.

This information provides the input required by the nutritional and rule-based processing stages.

### 4.2 Nutritional Calculations

The engine estimates the user's daily nutritional requirements using the Mifflin-St Jeor equation.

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

The maintenance calorie estimate is calculated using an activity factor of 1.4:

```text
Maintenance Calories = BMR × 1.4
```

The engine then adjusts the target according to the user's goal:

| Goal | Calorie adjustment |
|---|---:|
| Lose weight | -500 kcal |
| Maintain weight | 0 kcal |
| Gain weight | +500 kcal |
| Build muscle | 0 kcal |

The resulting calorie target has a minimum floor of 1200 kcal. If the calculated target falls below this value, the engine also returns a safety warning.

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

The estimated daily water requirement is calculated as:

```text
Daily Water Intake = Weight × 0.035
```

The result is expressed in liters.

**Daily meal distribution**

The daily calorie target is divided between the four meal categories:

| Meal | Percentage |
|---|---:|
| Breakfast | 25% |
| Lunch | 35% |
| Dinner | 25% |
| Snacks | 15% |

These targets guide the selection and portioning of foods.

### 4.3 Experta Food Filtering Engine

The `FoodFilterEngine` uses Experta to apply dietary and health-related rules to the available food items.

Each food is evaluated against the user's profile. Rules identify foods that should be excluded because they conflict with the user's restrictions or health requirements.

Examples include:

- Rejecting alcohol and pork.
- Excluding foods containing ingredients associated with the user's allergies.
- Enforcing vegan, vegetarian, and halal preferences.
- Applying sugar restrictions for diabetes.
- Applying sodium restrictions for hypertension and heart disease.
- Applying saturated-fat and cholesterol restrictions for relevant health conditions.
- Rejecting gluten-containing foods for users with celiac disease.
- Applying protein restrictions for kidney disease.
- Excluding foods containing ingredients the user dislikes.

The engine uses Experta facts such as `UserProfile`, `FoodItem`, and `Rejected` to represent the information being evaluated.

When a rule identifies an unsuitable food, it creates a rejection fact. The final allowed-food list excludes all rejected food IDs.

This filtering stage ensures that unsuitable foods are removed before meal selection begins.

### 4.4 Experta Meal Scoring Engine

After filtering, the `MealScoringEngine` evaluates the remaining food candidates.

It applies scoring rules that consider nutritional properties, the user's goals, meal categories, and variety.

Examples of scoring considerations include:

- High protein and fiber content.
- Suitability for muscle gain or weight loss.
- Compatibility with the current meal category.
- Proximity to the remaining calorie target.
- Foods already selected for the weekly plan.
- Repeated protein sources.
- Foods that are less appropriate for a particular meal.
- Late-night meal preferences.

Some scoring effects include:

| Condition | Scoring effect |
|---|---:|
| High protein | Bonus |
| High fiber | Bonus |
| Suitable for muscle gain | Bonus |
| Suitable for weight loss | Bonus |
| Food already used | -40 |
| Repeated protein source | -20 |
| Low-calorie food late at night | +25 |
| Unsuitable meal category | Penalty |

The engine also calculates a calorie-proximity score to favor foods that fit the remaining calorie target.

Experta represents the application's decision-making knowledge through rules and facts. The actual iteration, candidate selection, portion calculations, and weekly scheduling are handled by ordinary Python code.

### 4.5 Meal Selection

Once filtering and scoring are complete, Python builds individual meals using the highest-scoring suitable foods.

The selection process is:

1. Retrieve foods suitable for the current meal category.
2. Remove duplicate food names.
3. Evaluate the available candidates using the scoring engine.
4. Select the highest-scoring candidate.
5. Calculate an appropriate serving size.
6. Update the remaining calorie target.
7. Repeat selection when appropriate, with a maximum of two foods per meal.

Serving sizes are constrained to avoid extremely small or large portions. The engine also adjusts portions to avoid exceeding the remaining calorie target.

Food IDs are tracked to reduce repetition across the weekly plan. Lunch protein sources are also considered when selecting dinner.

### 4.6 Weekly Plan Generation and Storage

The engine generates a seven-day plan containing:

- Breakfast.
- Lunch.
- Dinner.
- Snacks.

For each day, it selects suitable foods, calculates serving sizes, and records the nutritional information.

The generated meals are stored directly in the MySQL `planned_meals` table.

Before generating a new plan, the service removes the user's existing planned meals for the current Monday-to-Sunday week.

The generated response contains information such as:

- Meal ID.
- Food ID and name.
- Serving size.
- Calories.
- Protein, carbohydrates, and fat.
- Target calories.
- Planned date.
- Food image URL.

Food image URLs use Laravel's public storage paths, allowing the Flutter application to retrieve the corresponding images.

## 5. Food Classification Pipeline

The project includes a separate food-data processing pipeline implemented in `project2_1.py`.

Its purpose is to enrich the food dataset with meal-category, nutritional, dietary, and health-related classifications.

The pipeline combines two approaches:

- **Ollama:** Uses a language model to determine suitable meal categories for each food.
- **Experta:** Applies deterministic rules to classify food properties and nutritional characteristics.

A second Experta engine checks the combined results for inconsistencies.

### 5.1 Dataset Preparation

The script loads `comprehensive_foods_usda.csv` using Pandas.

It normalizes food information, including names, categories, types, ingredients, and nutritional values.

It also prepares text fields for rule-based classification, allergen detection, and validation.

Keyword dictionaries and regular expressions are used to identify relevant food ingredients and properties, including:

- Meat and seafood.
- Dairy and eggs.
- Honey and animal-derived ingredients.
- Alcohol and pork.
- Gluten-containing ingredients.
- Nuts and soy.
- Other common allergens.
- Added sugars and processed-food indicators.

### 5.2 Ollama Meal-Category Classification

The script communicates with a locally running Ollama service using the `llama3.1:8b` model.

For each food item, it sends information such as the food name, category, type, and ingredients.

The model classifies the food into four meal categories:

- Breakfast.
- Lunch.
- Dinner.
- Snacks.

It returns structured JSON containing the food ID and the corresponding classification values.

The script parses the response and associates each classification with its original food item.

### 5.3 Experta Food Classification Engine

The `FoodClassificationEngine` performs rule-based classification of food properties.

It receives a `FoodProfile` fact containing the food's textual information and nutritional values.

Experta rules evaluate properties such as:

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

The engine also determines properties related to:

- Alcohol presence.
- Pork presence.
- Halal status.
- Dairy presence.
- Egg presence.
- Gluten presence.
- Nut presence.
- Soy presence.
- Seafood presence.

For example, the vegan classification uses ingredient-related rules to identify animal-derived ingredients, while high-protein classification uses a nutritional threshold.

The resulting properties are added to the food's classification data.

### 5.4 Experta Validation Engine

After meal-category and food-property classifications have been produced, the results are combined and passed to the `FoodValidationEngine`.

This separate Experta engine checks for contradictions and potentially incorrect classifications.

Examples include:

- A food classified as halal despite containing a known haram indicator.
- A food classified as vegetarian despite containing meat or seafood.
- A food classified as vegan despite containing dairy, eggs, or seafood.
- A food classified as both low-calorie and high-calorie.
- A food classified as suitable for muscle gain without being classified as high-protein.

If inconsistencies are detected, the food is flagged for review rather than being included in the main validated output.

### 5.5 Output Files

The pipeline generates two CSV files:

**`food_classification_6.csv`**

Contains food items whose combined classifications pass the validation rules.

**`needs_review.csv`**

Contains food items with detected inconsistencies, together with descriptions of the corresponding validation errors.

Both outputs preserve the original food information and include the newly generated classification properties.

### 5.6 Classification Workflow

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
      - Breakfast          - Vegetarian / Vegan
      - Lunch              - Nutritional Properties
      - Dinner             - Health-related Properties
      - Snacks             - Allergens / Restrictions
            |                   |
            +---------+---------+
                      |
                      v
               Combine Results
                      |
                      v
              Experta Validation
                      |
                +-----+-----+
                |           |
                v           v
           No Errors    Errors Found
                |           |
                v           v
       food_classification  needs_review
             _6.csv            .csv
```

This pipeline prepares enriched food data that can be used by the application's food and meal-planning functionality.

## 6. Laravel Backend

The Laravel application, located in `ParallelProgramming/`, provides the REST API and backend functionality.

It uses Laravel Sanctum for API token authentication and MySQL for persistent application data.

Its responsibilities include:

- User registration and login.
- User authentication and logout.
- Personal and lifestyle information management.
- Health information and dietary preferences.
- User goals and profile management.
- Food information retrieval.
- Meal-plan management.
- Progress tracking.
- Dashboard data.
- Food image serving.

### Important API Endpoints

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
| GET | `/api/foods` | Retrieve available foods |
| GET | `/api/foods/{foodId}` | Retrieve a specific food |
| GET | `/api/plan` | Retrieve meal-plan information |
| GET | `/api/plan/weekly` | Retrieve the weekly plan |
| POST | `/api/plan/generate` | Generate a meal plan through the Laravel API implementation |
| POST | `/api/analyze-image` | Analyze an uploaded image |

Laravel also contains services and controllers for meal-related operations, allowing the backend to manage application data and provide the functionality required by the mobile application.

## 7. Technologies Used

| Technology | Usage |
|---|---|
| Flutter | Mobile application frontend |
| PHP / Laravel | REST API and backend services |
| Laravel Sanctum | API token authentication |
| Python | Meal-generation and food-processing logic |
| FastAPI | Python meal-generation API |
| Experta | Rule-based expert system |
| MySQL | Database |
| Pandas | Food dataset processing |
| Ollama | Language-model-based food classification |
| Requests | HTTP communication between services |

## 8. Installation and Setup

### Prerequisites

Install the following:

- PHP and Composer compatible with the Laravel project.
- Python and pip.
- MySQL.
- Node.js and npm if working with Laravel frontend assets.
- Ollama, with the `llama3.1:8b` model, if running the separate food-classification pipeline.

### Step 1 — Clone the repository

```bash
git clone <repository-url>
cd Avocado
```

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

Generate the application key:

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

Make sure the MySQL database exists and contains the required application tables.

Run migrations if the database has not already been initialized:

```powershell
php artisan migrate
```

Create the public storage link:

```powershell
php artisan storage:link
```

Start the Laravel backend:

```powershell
php artisan serve --port=9000
```

The Laravel API will be available at:

```text
http://127.0.0.1:9000
```

### Step 3 — Set up the Python meal-generation service

Open another terminal in the project root:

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

Install the Python dependencies:

```powershell
pip install -r requirements.txt
```

The Python service reads the following environment variables:

| Variable | Default |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `meal-planner` |
| `DB_USERNAME` | `root` |
| `DB_PASSWORD` | Empty |
| `LARAVEL_URL` | `http://127.0.0.1:9000` |

If your configuration differs, set the appropriate values in PowerShell. For example:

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

The service will be available at:

```text
http://127.0.0.1:8000
```

Its root endpoint can be used to check whether the service is running:

```text
http://127.0.0.1:8000/
```

### Step 4 — Set up the food-classification pipeline (optional)

This step is only required when running `project2_1.py`.

Install and start Ollama, then download the required model:

```powershell
ollama pull llama3.1:8b
```

Make sure Ollama is running and execute the script from the project root:

```powershell
python project2_1.py
```

The script processes the food dataset and generates the classification and review CSV files.

### Step 5 — Connect the Flutter application

Configure the Flutter application with the appropriate backend addresses.

The Python meal-generation endpoint is:

```text
POST http://127.0.0.1:8000/generate
```

The request must include the authenticated user's Laravel Sanctum token:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

The service addresses must be reachable from the environment running Flutter. For example, an Android emulator or physical device may require a different host address instead of `127.0.0.1`.

## 9. Running the Application

For the normal weekly meal-generation functionality:

1. Start MySQL.
2. Start the Laravel backend.
3. Start the Python FastAPI meal-generation service.
4. Run the Flutter application.

Laravel and FastAPI must both remain available while the meal-generation functionality is being used.

Ollama is not needed for normal meal generation. It is only required when running the separate food-classification pipeline.

## 10. Important Notes

- Keep actual `.env` files and database credentials out of version control.
- Use `.env.example` as the Laravel configuration template.
- The Python meal engine connects directly to MySQL for user profiles, food information, and planned meals.
- Laravel provides authentication services used by the Python meal-generation API.
- Food images are served through Laravel's public storage.
- The food-classification pipeline and live meal-generation service have different purposes: one enriches food data, while the other generates personalized meal plans.
- The database must contain the required tables and food information before meal generation can work.
- The current FastAPI CORS configuration is permissive and should be restricted appropriately before production deployment.

## 11. Future Improvements

Potential improvements include:

- More advanced nutritional optimization and food recommendations.
- Improved meal variety across multiple weeks.
- More flexible serving-size optimization.
- Additional dietary and health-related rules.
- Improved food classification and validation.
- More comprehensive automated testing.
- Production deployment and service configuration.

---

**AVOCADO** combines mobile application development, backend services, nutritional calculations, language-model-assisted food classification, and rule-based artificial intelligence to create personalized weekly meal plans that account for individual nutritional needs and dietary constraints.