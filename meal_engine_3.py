# ==========================================================
# Python compatibility for Experta
# ==========================================================

import collections
import collections.abc

# Experta/frozendict compatibility with Python 3.10+
if not hasattr(collections, "Mapping"):
    collections.Mapping = collections.abc.Mapping

import os
import json
import requests
from datetime import datetime, timedelta
from fastapi import FastAPI, HTTPException, Depends
from fastapi.middleware.cors import CORSMiddleware
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
import mysql.connector
from pydantic import BaseModel

from experta import KnowledgeEngine, Rule, Fact, Field, MATCH, TEST

# ============================================================
# CONFIGURATION
# ============================================================

DB_CONFIG = {
    "host": os.getenv("DB_HOST", "127.0.0.1"),
    "port": int(os.getenv("DB_PORT", "3306")),
    "database": os.getenv("DB_DATABASE", "meal-planner"),
    "user": os.getenv("DB_USERNAME", "root"),
    "password": os.getenv("DB_PASSWORD", ""),
}

LARAVEL_URL = os.getenv("LARAVEL_URL", "http://127.0.0.1:9000")

app = FastAPI(title="Meal Planning Rule Engine", version="2.1")
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)
security = HTTPBearer()


class MealPlanRequest(BaseModel):
    token: str


# ============================================================
# DATABASE (unchanged - infra, not inference)
# ============================================================

def get_database():
    return mysql.connector.connect(**DB_CONFIG)


def get_user_from_token(token):
    try:
        response = requests.get(
            f"{LARAVEL_URL}/api/user",
            headers={"Authorization": f"Bearer {token}", "Accept": "application/json"},
            timeout=10
        )
    except requests.RequestException:
        raise HTTPException(status_code=503, detail="Could not connect to Laravel.")

    if response.status_code == 401:
        raise HTTPException(status_code=401, detail="Invalid or expired token.")
    if response.status_code != 200:
        raise HTTPException(status_code=response.status_code, detail=f"Laravel returned: {response.text}")

    return response.json()


def get_user(user_id):
    connection = get_database()
    cursor = connection.cursor(dictionary=True)
    cursor.execute(
        """
        SELECT id, first_name, last_name, gender, age, height, weight,
               diet_preferences, daily_meals, daily_water, allergies, diseases, goal
        FROM users WHERE id = %s
        """,
        (user_id,)
    )
    user = cursor.fetchone()
    cursor.close()
    connection.close()
    if user is None:
        raise HTTPException(status_code=404, detail="User not found.")
    return user


def get_foods():
    connection = get_database()
    cursor = connection.cursor(dictionary=True)
    cursor.execute(
        """
        SELECT
            f.food_id, f.food_name, f.food_category, f.ingredients,
            f.calories, f.carbs_g, f.fat_g, f.protein_g, f.fiber_g,
            f.sodium_mg, f.saturated_fat_g, f.cholesterol_mg, f.sugar_g,
            f.breakfast, f.lunch, f.dinner, f.snack,
            f.vegetarian, f.vegan,
            f.contains_alcohol, f.contains_pork, f.halal,
            f.weight_loss, f.weight_gain, f.muscle_gain, f.diabetes_friendly,
            f.high_protein, f.high_fiber, f.low_calorie, f.high_calorie, f.heart_healthy,
            f.contains_dairy, f.contains_eggs, f.contains_gluten,
            f.contains_nuts, f.contains_soy, f.contains_seafood,
            fi.image_path
        FROM foods f
        LEFT JOIN food_images fi ON fi.food_id = f.food_id
        WHERE f.calories IS NOT NULL AND f.calories > 0
        """
    )
    foods = cursor.fetchall()
    cursor.close()
    connection.close()
    return foods


# ============================================================
# STATIC KNOWLEDGE BASE
# ============================================================

GOAL_RULES = {
    "lose weight":    {"calorie_adjustment": -500, "food_column": "weight_loss"},
    "maintain weight": {"calorie_adjustment": 0,    "food_column": None},
    "gain weight":    {"calorie_adjustment": 500,  "food_column": "weight_gain"},
    "muscle gain":    {"calorie_adjustment": 0,    "food_column": "muscle_gain"},
}

MACRO_RULES = {
    "muscle gain": {"protein": 0.35, "carbs": 0.45, "fat": 0.20},
    "default":     {"protein": 0.25, "carbs": 0.50, "fat": 0.25},
}

MEAL_RULES = {"breakfast": 0.25, "lunch": 0.35, "dinner": 0.25, "snack": 0.15}

DAIRY_TERMS = {"lactose", "dairy", "milk", "حساسية لاكتوز", "حليب", "ألبان"}
GLUTEN_TERMS = {"gluten", "gluten intolerance", "حساسية جلوتين"}
NUT_TERMS = {"nuts", "nut", "المكسرات", "مكسرات"}
SOY_TERMS = {"soy", "soy allergy", "الصويا"}
SEAFOOD_TERMS = {"seafood", "shellfish", "سمك", "مأكولات بحرية"}
EGG_TERMS = {"egg", "eggs", "egg allergy", "بيض"}

VEGAN_TERMS = {"vegan", "نباتي صرف"}
VEGETARIAN_TERMS = {"vegetarian", "نباتي"}
HEART_TERMS = {"heart healthy", "heart-healthy", "heart health", "صحي للقلب", "صحة القلب"}
HALAL_TERMS = {"halal", "حلال"}
SPECIAL_PREFS = VEGAN_TERMS | VEGETARIAN_TERMS | HEART_TERMS | HALAL_TERMS

# ---- disease vocab (matched against user.diseases, a JSON array) ----
DIABETES_TERMS = {"diabetes", "diabetic", "type 1 diabetes", "type 2 diabetes", "السكري", "سكري"}
HYPERTENSION_TERMS = {"hypertension", "high blood pressure", "blood pressure", "ضغط الدم", "ضغط"}
HEART_DISEASE_TERMS = {"heart disease", "cardiovascular disease", "cardiac disease", "أمراض القلب", "مرض القلب"}
HIGH_CHOLESTEROL_TERMS = {"high cholesterol", "cholesterol", "الكوليسترول"}
CELIAC_TERMS = {"celiac", "celiac disease", "coeliac", "السيلياك"}
KIDNEY_TERMS = {"kidney disease", "renal disease", "chronic kidney disease", "ckd", "أمراض الكلى"}

# ---- clinical thresholds (per serving, before scaling) ----
SODIUM_LIMIT_MG = 500          # hypertension / heart disease cap
SATURATED_FAT_LIMIT_G = 5      # heart disease / high cholesterol cap
CHOLESTEROL_LIMIT_MG = 60      # heart disease / high cholesterol cap
SUGAR_LIMIT_G = 15             # diabetes cap, used alongside the diabetes_friendly flag
PROTEIN_LIMIT_KIDNEY_G = 25    # renal diets typically restrict protein load per serving

BAD_WORDS_BY_MEAL = {
    "breakfast": {"juice", "syrup", "candy", "concentrate", "drink"},
    "lunch": {"juice", "syrup", "candy", "drink", "smoothie"},
    "dinner": {"juice", "syrup", "candy", "drink", "smoothie"},
    "snack": {"syrup", "candy", "juice", "concentrate"},
}

PROTEIN_SOURCE_TERMS = {
    "chicken": ["chicken", "دجاج"],
    "beef": ["beef", "steak", "لحم"],
    "fish": ["fish", "salmon", "tuna", "سمك"],
    "eggs": ["egg", "بيض"],
    "seafood": ["shrimp", "prawn", "seafood", "مأكولات بحرية"],
    "soy": ["soy", "tofu"],
    "legumes": ["bean", "lentil", "chickpea", "عدس", "حمص", "فاصوليا"],
    "dairy": ["milk", "cheese", "yogurt"],
    "nuts": ["almond", "peanut", "walnut"],
}


# ============================================================
# NORMALIZATION HELPERS
# ============================================================

normalize = lambda value: "" if value is None else str(value).strip().lower()


def parse_json_array(value):
    if value is None:
        return []
    if isinstance(value, list):
        return value
    try:
        decoded = json.loads(value)
        return decoded if isinstance(decoded, list) else []
    except Exception:
        return list(filter(bool, map(str.strip, value.replace(";", ",").split(","))))


build_user_rules = lambda user: {
    "goal": normalize(user["goal"]),
    "preferences": list(map(normalize, parse_json_array(user["diet_preferences"]))),
    "allergies": list(map(normalize, parse_json_array(user["allergies"]))),
    "diseases": list(map(normalize, parse_json_array(user["diseases"]))),
}


# ============================================================
# EXPERTA FACTS
# ============================================================

class UserProfile(Fact):
    """goal, preferences, allergies, diseases"""
    pass


class FoodItem(Fact):
    """flattened boolean/text/numeric attributes of one food row"""
    pass


class Rejected(Fact):
    """food_id + reason, asserted whenever a food fails a rule"""
    pass


class MealContext(Fact):
    """meal_type, goal, late_night, excluded_protein, remaining_calories - the
    per-selection-round context that meal-scoring rules match against"""
    pass


class ScoreAdjustment(Fact):
    """food_id, delta - asserted by scoring rules; summed per food_id after
    engine.run() to pick the best candidate, replacing the old score()
    closure full of if/elif branches"""
    pass


# ============================================================
# INFERENCE ENGINE - FOOD FILTERING
# ============================================================

class FoodFilterEngine(KnowledgeEngine):

    # ---------------- hard exclusions ----------------
    @Rule(FoodItem(food_id=MATCH.fid, contains_alcohol=True))
    def reject_alcohol(self, fid):
        self.declare(Rejected(food_id=fid, reason="alcohol"))

    @Rule(FoodItem(food_id=MATCH.fid, contains_pork=True))
    def reject_pork(self, fid):
        self.declare(Rejected(food_id=fid, reason="pork"))

    # ---------------- allergy rules ----------------
    @Rule(FoodItem(food_id=MATCH.fid, contains_dairy=True),
          UserProfile(allergies=MATCH.allergies),
          TEST(lambda allergies: any(map(DAIRY_TERMS.__contains__, allergies))))
    def reject_dairy(self, fid):
        self.declare(Rejected(food_id=fid, reason="dairy_allergy"))

    @Rule(FoodItem(food_id=MATCH.fid, contains_gluten=True),
          UserProfile(allergies=MATCH.allergies),
          TEST(lambda allergies: any(map(GLUTEN_TERMS.__contains__, allergies))))
    def reject_gluten(self, fid):
        self.declare(Rejected(food_id=fid, reason="gluten_allergy"))

    @Rule(FoodItem(food_id=MATCH.fid, contains_nuts=True),
          UserProfile(allergies=MATCH.allergies),
          TEST(lambda allergies: any(map(NUT_TERMS.__contains__, allergies))))
    def reject_nuts(self, fid):
        self.declare(Rejected(food_id=fid, reason="nut_allergy"))

    @Rule(FoodItem(food_id=MATCH.fid, contains_soy=True),
          UserProfile(allergies=MATCH.allergies),
          TEST(lambda allergies: any(map(SOY_TERMS.__contains__, allergies))))
    def reject_soy(self, fid):
        self.declare(Rejected(food_id=fid, reason="soy_allergy"))

    @Rule(FoodItem(food_id=MATCH.fid, contains_seafood=True),
          UserProfile(allergies=MATCH.allergies),
          TEST(lambda allergies: any(map(SEAFOOD_TERMS.__contains__, allergies))))
    def reject_seafood(self, fid):
        self.declare(Rejected(food_id=fid, reason="seafood_allergy"))

    @Rule(FoodItem(food_id=MATCH.fid, contains_eggs=True),
          UserProfile(allergies=MATCH.allergies),
          TEST(lambda allergies: any(map(EGG_TERMS.__contains__, allergies))))
    def reject_eggs(self, fid):
        self.declare(Rejected(food_id=fid, reason="egg_allergy"))

    # ---------------- diet rules ----------------
    @Rule(FoodItem(food_id=MATCH.fid, vegan=MATCH.is_vegan),
          UserProfile(preferences=MATCH.prefs),
          TEST(lambda prefs, is_vegan: any(map(VEGAN_TERMS.__contains__, prefs)) and not is_vegan))
    def reject_not_vegan(self, fid):
        self.declare(Rejected(food_id=fid, reason="vegan_required"))

    @Rule(FoodItem(food_id=MATCH.fid, vegetarian=MATCH.is_veg),
          UserProfile(preferences=MATCH.prefs),
          TEST(lambda prefs, is_veg: any(map(VEGETARIAN_TERMS.__contains__, prefs)) and not is_veg))
    def reject_not_vegetarian(self, fid):
        self.declare(Rejected(food_id=fid, reason="vegetarian_required"))

    # ---------------- halal preference rule ----------------
    # Mirrors reject_not_vegan/reject_not_vegetarian: `halal` is fetched from
    # the foods table but was never checked anywhere. If the user's
    # preferences mention halal, non-halal food is rejected outright.
    @Rule(FoodItem(food_id=MATCH.fid, halal=MATCH.is_halal),
          UserProfile(preferences=MATCH.prefs),
          TEST(lambda prefs, is_halal: any(map(HALAL_TERMS.__contains__, prefs)) and not is_halal))
    def reject_not_halal(self, fid):
        self.declare(Rejected(food_id=fid, reason="halal_required"))

    # ---------------- health preference rule ----------------
    @Rule(FoodItem(food_id=MATCH.fid, heart_healthy=MATCH.hh),
          UserProfile(preferences=MATCH.prefs),
          TEST(lambda prefs, hh: any(map(HEART_TERMS.__contains__, prefs)) and not hh))
    def reject_not_heart_healthy(self, fid):
        self.declare(Rejected(food_id=fid, reason="heart_healthy_required"))

    # ---------------- disease-driven rules ----------------
    # `diseases` was declared as a UserProfile field and populated on every
    # request, but no rule ever read it. These five close that gap using
    # columns (halal/diabetes_friendly/sodium_mg/saturated_fat_g/
    # cholesterol_mg/sugar_g/protein_g) that get_foods() already selects.

    # Diabetes: prefer the diabetes_friendly flag first; also hard-cap sugar
    # as a second line of defense for foods the flag hasn't been set on yet.
    @Rule(FoodItem(food_id=MATCH.fid, diabetes_friendly=MATCH.diabetes_friendly),
          UserProfile(diseases=MATCH.diseases),
          TEST(lambda diseases, diabetes_friendly: any(map(DIABETES_TERMS.__contains__, diseases)) and not diabetes_friendly))
    def reject_diabetes_unfriendly(self, fid):
        self.declare(Rejected(food_id=fid, reason="diabetes_unfriendly"))

    @Rule(FoodItem(food_id=MATCH.fid, sugar_g=MATCH.sugar_g),
          UserProfile(diseases=MATCH.diseases),
          TEST(lambda diseases, sugar_g: any(map(DIABETES_TERMS.__contains__, diseases)) and sugar_g > SUGAR_LIMIT_G))
    def reject_high_sugar_diabetes(self, fid):
        self.declare(Rejected(food_id=fid, reason="high_sugar_diabetes"))

    # Hypertension: cap sodium.
    @Rule(FoodItem(food_id=MATCH.fid, sodium_mg=MATCH.sodium_mg),
          UserProfile(diseases=MATCH.diseases),
          TEST(lambda diseases, sodium_mg: any(map(HYPERTENSION_TERMS.__contains__, diseases)) and sodium_mg > SODIUM_LIMIT_MG))
    def reject_high_sodium_hypertension(self, fid):
        self.declare(Rejected(food_id=fid, reason="high_sodium_hypertension"))

    # Heart disease / high cholesterol: cap sodium, saturated fat, and
    # dietary cholesterol. Sodium is shared with the hypertension rule
    # above since the two conditions overlap clinically.
    @Rule(FoodItem(food_id=MATCH.fid, sodium_mg=MATCH.sodium_mg),
          UserProfile(diseases=MATCH.diseases),
          TEST(lambda diseases, sodium_mg: any(map((HEART_DISEASE_TERMS | HIGH_CHOLESTEROL_TERMS).__contains__, diseases)) and sodium_mg > SODIUM_LIMIT_MG))
    def reject_high_sodium_heart(self, fid):
        self.declare(Rejected(food_id=fid, reason="high_sodium_heart"))

    @Rule(FoodItem(food_id=MATCH.fid, saturated_fat_g=MATCH.sat_fat),
          UserProfile(diseases=MATCH.diseases),
          TEST(lambda diseases, sat_fat: any(map((HEART_DISEASE_TERMS | HIGH_CHOLESTEROL_TERMS).__contains__, diseases)) and sat_fat > SATURATED_FAT_LIMIT_G))
    def reject_high_saturated_fat(self, fid):
        self.declare(Rejected(food_id=fid, reason="high_saturated_fat"))

    @Rule(FoodItem(food_id=MATCH.fid, cholesterol_mg=MATCH.cholesterol_mg),
          UserProfile(diseases=MATCH.diseases),
          TEST(lambda diseases, cholesterol_mg: any(map((HEART_DISEASE_TERMS | HIGH_CHOLESTEROL_TERMS).__contains__, diseases)) and cholesterol_mg > CHOLESTEROL_LIMIT_MG))
    def reject_high_cholesterol(self, fid):
        self.declare(Rejected(food_id=fid, reason="high_cholesterol"))

    # Celiac disease: a stricter gluten cutoff than the allergy rule above,
    # because celiac may be logged under `diseases` rather than `allergies`.
    @Rule(FoodItem(food_id=MATCH.fid, contains_gluten=True),
          UserProfile(diseases=MATCH.diseases),
          TEST(lambda diseases: any(map(CELIAC_TERMS.__contains__, diseases))))
    def reject_gluten_celiac(self, fid):
        self.declare(Rejected(food_id=fid, reason="celiac"))

    # Kidney disease: renal diets commonly restrict protein load per meal.
    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein_g),
          UserProfile(diseases=MATCH.diseases),
          TEST(lambda diseases, protein_g: any(map(KIDNEY_TERMS.__contains__, diseases)) and protein_g > PROTEIN_LIMIT_KIDNEY_G))
    def reject_high_protein_kidney(self, fid):
        self.declare(Rejected(food_id=fid, reason="high_protein_kidney"))

    # ---------------- disliked ingredient rule ----------------
    @Rule(FoodItem(food_id=MATCH.fid, ingredients=MATCH.ingredients),
          UserProfile(preferences=MATCH.prefs),
          TEST(lambda prefs, ingredients: any(
              map(lambda p: p not in SPECIAL_PREFS and p in ingredients, prefs)
          )))
    def reject_disliked_ingredient(self, fid):
        self.declare(Rejected(food_id=fid, reason="disliked_ingredient"))

    # ---------------- generic free-text allergy rule ----------------
    # Catches ANY stated allergy (e.g. "garlic", "cinnamon", "shellfish
    # extract") by checking it against the food's name + ingredients text,
    # not just the 6 hard-coded allergen columns above. This is what makes
    # arbitrary allergies work, not only dairy/gluten/nuts/soy/seafood/eggs.
    @Rule(FoodItem(food_id=MATCH.fid, name=MATCH.name, ingredients=MATCH.ingredients),
          UserProfile(allergies=MATCH.allergies),
          TEST(lambda allergies, name, ingredients: any(
              map(lambda a: bool(a) and (a in name or a in ingredients), allergies)
          )))
    def reject_allergy_text_match(self, fid):
        self.declare(Rejected(food_id=fid, reason="allergy_text_match"))


def get_allowed_foods(foods, rules):
    engine = FoodFilterEngine()
    engine.reset()

    engine.declare(UserProfile(
        goal=rules["goal"],
        preferences=rules["preferences"],
        allergies=rules["allergies"],
        diseases=rules["diseases"],
    ))

    to_fact = lambda food: FoodItem(
        food_id=food["food_id"],
        name=normalize(food["food_name"]),
        vegan=bool(food["vegan"]),
        vegetarian=bool(food["vegetarian"]),
        halal=bool(food["halal"]),
        diabetes_friendly=bool(food["diabetes_friendly"]),
        contains_dairy=bool(food["contains_dairy"]),
        contains_gluten=bool(food["contains_gluten"]),
        contains_nuts=bool(food["contains_nuts"]),
        contains_soy=bool(food["contains_soy"]),
        contains_seafood=bool(food["contains_seafood"]),
        contains_eggs=bool(food["contains_eggs"]),
        contains_alcohol=bool(food["contains_alcohol"]),
        contains_pork=bool(food["contains_pork"]),
        heart_healthy=bool(food["heart_healthy"]),
        ingredients=normalize(food["ingredients"]),
        sodium_mg=float(food["sodium_mg"] or 0),
        saturated_fat_g=float(food["saturated_fat_g"] or 0),
        cholesterol_mg=float(food["cholesterol_mg"] or 0),
        sugar_g=float(food["sugar_g"] or 0),
        protein_g=float(food["protein_g"] or 0),
    )

    list(map(engine.declare, map(to_fact, foods)))
    engine.run()

    rejected_ids = set(map(
        lambda f: f["food_id"],
        filter(lambda f: isinstance(f, Rejected), engine.facts.values())
    ))

    foods_by_id = {food["food_id"]: food for food in foods}

    return list(map(
        foods_by_id.__getitem__,
        filter(lambda fid: fid not in rejected_ids, foods_by_id.keys())
    ))


# ============================================================
# CALORIE / MACRO / WATER RULES (pure math, HOF style)
# ============================================================

def calculate_calories(user, rules):
    weight = float(user["weight"] or 0)
    height = float(user["height"] or 0)
    age = int(user["age"] or 0)
    gender = normalize(user["gender"])

    bmr_by_gender = {
        "male": (10 * weight) + (6.25 * height) - (5 * age) + 5,
        "female": (10 * weight) + (6.25 * height) - (5 * age) - 161,
    }
    bmr = bmr_by_gender.get(gender, bmr_by_gender["female"])
    maintenance = bmr * 1.4

    goal_rule = GOAL_RULES.get(rules["goal"], GOAL_RULES["maintain weight"])
    daily_calories = maintenance + goal_rule["calorie_adjustment"]
    safety_warning = daily_calories < 1200
    daily_calories = max(daily_calories, 1200)

    return {
        "bmr": bmr,
        "maintenance_calories": maintenance,
        "daily_calories": daily_calories,
        "safety_warning": safety_warning,
    }


def calculate_macros(goal, calories):
    rule = MACRO_RULES.get(goal, MACRO_RULES["default"])
    return {
        "protein_g": round(calories * rule["protein"] / 4, 2),
        "carbs_g": round(calories * rule["carbs"] / 4, 2),
        "fat_g": round(calories * rule["fat"] / 9, 2),
        "protein_percent": rule["protein"] * 100,
        "carbs_percent": rule["carbs"] * 100,
        "fat_percent": rule["fat"] * 100,
    }


calculate_water = lambda weight: float(weight or 0) * 0.035

calculate_meal_targets = lambda calories: {
    meal: round(calories * share) for meal, share in MEAL_RULES.items()
}


# ============================================================
# INFERENCE ENGINE - MEAL SCORING
# ============================================================
# Every conditional bonus/penalty that used to live inside food_quality_score
# as an if/elif is now its own Rule that asserts a ScoreAdjustment. The old
# "prefer unused / prefer a different protein source / prefer light food
# late at night, but fall back to the full list if that leaves nothing" if
# blocks in select_meal are now soft ScoreAdjustment penalties/bonuses
# instead of hard filter-then-fallback code - the fallback behavior falls
# out naturally because a penalty just makes an option less attractive, it
# never removes it. Net effect is the same food gets chosen when nothing
# better is available, which is what the original fallback also did.
#
# What's intentionally NOT turned into rules: the greedy "pick the best
# food, subtract its calories, repeat up to twice" loop in select_meal, the
# 7-day loop in generate_week_plan, and small structural steps like
# stripping punctuation for food_identity() or de-duplicating identical
# dish names. Those are iteration and state management, not domain
# knowledge - there's no "if" being replaced there, just a for-loop driving
# a process. An expert system matches facts against rules; it doesn't drive
# "do this N times" control flow, so forcing that into rules would just
# hide the loop behind a re-run of the engine per iteration for no benefit.

class MealScoringEngine(KnowledgeEngine):

    # ---------------- base nutrient rules ----------------
    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), TEST(lambda protein: protein >= 10))
    def score_protein_10(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=10))

    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), TEST(lambda protein: protein >= 20))
    def score_protein_20(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=10))

    @Rule(FoodItem(food_id=MATCH.fid, fiber_g=MATCH.fiber), TEST(lambda fiber: fiber >= 3))
    def score_fiber_3(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=5))

    @Rule(FoodItem(food_id=MATCH.fid, fiber_g=MATCH.fiber), TEST(lambda fiber: fiber >= 6))
    def score_fiber_6(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=5))

    # ---------------- goal rules ----------------
    @Rule(FoodItem(food_id=MATCH.fid, high_protein=True), MealContext(goal="muscle gain"))
    def score_muscle_high_protein(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=25))

    @Rule(FoodItem(food_id=MATCH.fid, muscle_gain=True), MealContext(goal="muscle gain"))
    def score_muscle_gain_flag(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=20))

    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), MealContext(goal="muscle gain"),
          TEST(lambda protein: protein >= 20))
    def score_muscle_protein_20(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), MealContext(goal="muscle gain"),
          TEST(lambda protein: protein >= 30))
    def score_muscle_protein_30(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=10))

    @Rule(FoodItem(food_id=MATCH.fid, low_calorie=True), MealContext(goal="lose weight"))
    def score_loss_low_calorie(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=20))

    @Rule(FoodItem(food_id=MATCH.fid, high_protein=True), MealContext(goal="lose weight"))
    def score_loss_high_protein(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    @Rule(FoodItem(food_id=MATCH.fid, high_fiber=True), MealContext(goal="lose weight"))
    def score_loss_high_fiber(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=10))

    @Rule(FoodItem(food_id=MATCH.fid, high_calorie=True), MealContext(goal="gain weight"))
    def score_gain_high_calorie(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    @Rule(FoodItem(food_id=MATCH.fid, high_protein=True), MealContext(goal="gain weight"))
    def score_gain_high_protein(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    # ---------------- meal-type rules ----------------
    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), MealContext(meal_type="breakfast"),
          TEST(lambda protein: protein >= 15))
    def score_breakfast_protein_15(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), MealContext(meal_type="breakfast"),
          TEST(lambda protein: protein >= 25))
    def score_breakfast_protein_25(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=10))

    @Rule(FoodItem(food_id=MATCH.fid, carbs_g=MATCH.carbs), MealContext(meal_type="breakfast"),
          TEST(lambda carbs: carbs >= 20))
    def score_breakfast_carbs_20(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=8))

    @Rule(FoodItem(food_id=MATCH.fid, carbs_g=MATCH.carbs, protein_g=MATCH.protein, fat_g=MATCH.fat),
          MealContext(meal_type="breakfast"),
          TEST(lambda carbs, protein, fat: carbs > 70 and protein < 5 and fat < 5))
    def penalty_breakfast_carb_heavy(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=-30))

    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), MealContext(meal_type=MATCH.meal_type),
          TEST(lambda meal_type, protein: meal_type in ("lunch", "dinner") and protein >= 20))
    def score_maindish_protein_20(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=20))

    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), MealContext(meal_type=MATCH.meal_type),
          TEST(lambda meal_type, protein: meal_type in ("lunch", "dinner") and protein >= 30))
    def score_maindish_protein_30(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    @Rule(FoodItem(food_id=MATCH.fid, fiber_g=MATCH.fiber), MealContext(meal_type=MATCH.meal_type),
          TEST(lambda meal_type, fiber: meal_type in ("lunch", "dinner") and fiber >= 5))
    def score_maindish_fiber_5(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=10))

    @Rule(FoodItem(food_id=MATCH.fid, high_protein=True), MealContext(meal_type="dinner"))
    def score_dinner_high_protein(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    @Rule(FoodItem(food_id=MATCH.fid, carbs_g=MATCH.carbs, protein_g=MATCH.protein),
          MealContext(meal_type=MATCH.meal_type),
          TEST(lambda meal_type, carbs, protein: meal_type in ("lunch", "dinner") and carbs > 70 and protein < 5))
    def penalty_maindish_carb_heavy(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=-30))

    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), MealContext(meal_type="snack"),
          TEST(lambda protein: protein >= 10))
    def score_snack_protein_10(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    @Rule(FoodItem(food_id=MATCH.fid, protein_g=MATCH.protein), MealContext(meal_type="snack"),
          TEST(lambda protein: protein >= 20))
    def score_snack_protein_20(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=15))

    @Rule(FoodItem(food_id=MATCH.fid, high_protein=True), MealContext(meal_type="snack"))
    def score_snack_high_protein_flag(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=20))

    @Rule(FoodItem(food_id=MATCH.fid, fiber_g=MATCH.fiber), MealContext(meal_type="snack"),
          TEST(lambda fiber: fiber >= 3))
    def score_snack_fiber_3(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=8))

    @Rule(FoodItem(food_id=MATCH.fid, carbs_g=MATCH.carbs, protein_g=MATCH.protein, fat_g=MATCH.fat),
          MealContext(meal_type="snack"),
          TEST(lambda carbs, protein, fat: carbs > 60 and protein < 5 and fat < 5))
    def penalty_snack_carb_heavy(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=-35))

    # ---------------- naming penalty ----------------
    @Rule(FoodItem(food_id=MATCH.fid, name=MATCH.name), MealContext(meal_type=MATCH.meal_type),
          TEST(lambda meal_type, name: any(word in name for word in BAD_WORDS_BY_MEAL.get(meal_type, set()))))
    def penalty_bad_word(self, fid, meal_type):
        self.declare(ScoreAdjustment(food_id=fid, delta=-30 if meal_type == "breakfast" else -35))

    # ---------------- selection-preference rules ----------------
    # Formerly the "prefer unused foods, else fall back to reused ones"
    # if-block in select_meal. A used food is still eligible, just
    # penalized enough that any unused alternative wins.
    @Rule(FoodItem(food_id=MATCH.fid, already_used=True))
    def penalty_already_used(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=-40))

    # Formerly the "prefer a different protein source than the previous
    # meal, else fall back" if-block.
    @Rule(FoodItem(food_id=MATCH.fid, protein_source=MATCH.source), MealContext(excluded_protein=MATCH.excluded),
          TEST(lambda excluded, source: excluded is not None and source == excluded))
    def penalty_repeated_protein_source(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=-20))

    # Formerly apply_late_night_rule()'s "restrict to low_calorie foods
    # after 9pm, else fall back to everything" if-block.
    @Rule(FoodItem(food_id=MATCH.fid, low_calorie=True), MealContext(late_night=True))
    def score_late_night_light(self, fid):
        self.declare(ScoreAdjustment(food_id=fid, delta=25))

    # ---------------- calorie-fit rule ----------------
    # Formerly the calorie_score math inside choose_best_food's score()
    # closure.
    @Rule(FoodItem(food_id=MATCH.fid, calories=MATCH.calories), MealContext(remaining_calories=MATCH.remaining))
    def score_calorie_proximity(self, fid, calories, remaining):
        difference = abs(calories - remaining)
        calorie_score = max(0, 50 - (difference / max(remaining, 1)) * 50)
        self.declare(ScoreAdjustment(food_id=fid, delta=calorie_score))


def score_candidates(candidates, meal_type, goal, remaining_calories, used_ids, excluded_protein, late_night):
    engine = MealScoringEngine()
    engine.reset()

    engine.declare(MealContext(
        meal_type=meal_type,
        goal=goal,
        late_night=late_night,
        excluded_protein=excluded_protein,
        remaining_calories=float(remaining_calories),
    ))

    to_scoring_fact = lambda food: FoodItem(
        food_id=food["food_id"],
        name=normalize(food["food_name"]),
        calories=float(food["calories"] or 0),
        protein_g=float(food["protein_g"] or 0),
        carbs_g=float(food["carbs_g"] or 0),
        fat_g=float(food["fat_g"] or 0),
        fiber_g=float(food["fiber_g"] or 0),
        high_protein=bool(food["high_protein"]),
        muscle_gain=bool(food["muscle_gain"]),
        low_calorie=bool(food["low_calorie"]),
        high_calorie=bool(food["high_calorie"]),
        high_fiber=bool(food["high_fiber"]),
        protein_source=protein_source(food),
        already_used=food["food_id"] in used_ids,
    )

    list(map(engine.declare, map(to_scoring_fact, candidates)))
    engine.run()

    scores = {food["food_id"]: 0.0 for food in candidates}
    for fact in engine.facts.values():
        if isinstance(fact, ScoreAdjustment):
            scores[fact["food_id"]] += fact["delta"]

    return scores


# ============================================================
# MEAL GENERATION (loop/state control - not domain rules, see note above)
# ============================================================

def protein_source(food):
    name = normalize(" ".join([
        str(food["food_name"] or ""),
        str(food["ingredients"] or ""),
        str(food["food_category"] or "")
    ]))
    for source, words in PROTEIN_SOURCE_TERMS.items():
        if any(word in name for word in words):
            return source
    return "other"


def suitable_for_meal(food, meal_type):
    return bool(food[meal_type]) and float(food["calories"] or 0) > 0


def food_identity(food):
    name = normalize(food["food_name"])
    for char in [",", ".", "-", "_", "'", '"', "(", ")", "/"]:
        name = name.replace(char, " ")
    return " ".join(name.split())


def is_duplicate_food(food, selected_foods):
    identity = food_identity(food)
    return any(food_identity(s) == identity for s in selected_foods)


def choose_best_food(foods, meal_type, remaining_calories, goal, used_ids, excluded_protein, late_night):
    candidates = [f for f in foods if float(f["calories"] or 0) > 0]
    if not candidates:
        return None

    scores = score_candidates(candidates, meal_type, goal, remaining_calories, used_ids, excluded_protein, late_night)
    foods_by_id = {f["food_id"]: f for f in candidates}
    return foods_by_id[max(scores, key=scores.get)]


def calculate_serving(food, remaining_calories):
    calories = float(food["calories"])
    if calories <= 0:
        return 0, 0
    serving = max(0.25, min(remaining_calories / calories, 4))
    actual_calories = calories * serving
    if actual_calories > remaining_calories:
        serving = remaining_calories / calories
        actual_calories = calories * serving
    return serving, actual_calories


def select_meal(allowed_foods, meal_type, target_calories, used_ids, excluded_protein, late_night, goal="maintain weight"):
    foods = [f for f in allowed_foods if suitable_for_meal(f, meal_type)]

    seen, unique_foods = set(), []
    for food in foods:
        identity = food_identity(food)
        if identity not in seen:
            seen.add(identity)
            unique_foods.append(food)
    foods = unique_foods

    if not foods:
        return []

    selected = []
    remaining = float(target_calories)
    max_foods = 2

    for _ in range(max_foods):
        if remaining <= 1:
            break
        candidates = [f for f in foods if not is_duplicate_food(f, [i["food"] for i in selected])]
        if not candidates:
            break
        food = choose_best_food(candidates, meal_type, remaining, goal, used_ids, excluded_protein, late_night)
        if food is None:
            break
        serving, calories = calculate_serving(food, remaining)
        if serving <= 0 or calories <= 0:
            break
        selected.append({"food": food, "serving": serving, "calories": calories})
        remaining -= calories
        foods = [f for f in foods if f["food_id"] != food["food_id"]]

    return selected


# ============================================================
# STORAGE / OUTPUT (unchanged)
# ============================================================

def save_planned_meal(user, food, meal_type, date):
    connection = get_database()
    cursor = connection.cursor()
    cursor.execute(
        """
        INSERT INTO planned_meals (user_id, food_id, meal_type, planned_date, created_at, updated_at)
        VALUES (%s, %s, %s, %s, NOW(), NOW())
        """,
        (user["id"], food["food_id"], meal_type, date.strftime("%Y-%m-%d"))
    )
    meal_id = cursor.lastrowid
    connection.commit()
    cursor.close()
    connection.close()
    return meal_id


def build_meal_output(meal_id, food, meal_type, date, serving, target_calories):
    return {
        "id": meal_id,
        "image": f"{LARAVEL_URL}/storage{food['image_path']}" if food.get("image_path") else None,
        "meal_type": meal_type,
        "food_id": food["food_id"],
        "food_name": food["food_name"],
        "serving": round(serving, 2),
        "calories": round(float(food["calories"]) * serving, 2),
        "protein": round(float(food["protein_g"] or 0) * serving, 2),
        "carbs": round(float(food["carbs_g"] or 0) * serving, 2),
        "fat": round(float(food["fat_g"] or 0) * serving, 2),
        "target_calories": target_calories,
        "planned_date": date.strftime("%Y-%m-%d"),
    }


# ============================================================
# WEEK GENERATION
# ============================================================

def generate_week_plan(user):
    rules = build_user_rules(user)
    foods = get_foods()
    calories = calculate_calories(user, rules)
    daily_calories = calories["daily_calories"]
    macros = calculate_macros(rules["goal"], daily_calories)
    water = calculate_water(user["weight"])
    meal_targets = calculate_meal_targets(daily_calories)

    allowed_foods = get_allowed_foods(foods, rules)
    if not allowed_foods:
        raise HTTPException(status_code=422, detail="No suitable foods were found for this user.")

    connection = get_database()
    cursor = connection.cursor()
    today = datetime.now()
    week_start = (today - timedelta(days=today.weekday())).replace(hour=0, minute=0, second=0, microsecond=0)
    week_end = week_start + timedelta(days=6)

    cursor.execute(
        "DELETE FROM planned_meals WHERE user_id = %s AND planned_date BETWEEN %s AND %s",
        (user["id"], week_start.strftime("%Y-%m-%d"), week_end.strftime("%Y-%m-%d"))
    )
    connection.commit()
    cursor.close()
    connection.close()

    weekly_plan = []
    used_food_ids = set()
    late_night = today.hour >= 21

    for day_number in range(7):
        date = week_start + timedelta(days=day_number)
        day_meals = []

        breakfast = select_meal(allowed_foods, "breakfast", meal_targets["breakfast"], used_food_ids, None, False, rules["goal"])
        for item in breakfast:
            used_food_ids.add(item["food"]["food_id"])
            meal_id = save_planned_meal(user, item["food"], "breakfast", date)
            day_meals.append(build_meal_output(meal_id, item["food"], "breakfast", date, item["serving"], meal_targets["breakfast"]))

        lunch = select_meal(allowed_foods, "lunch", meal_targets["lunch"], used_food_ids, None, False, rules["goal"])
        for item in lunch:
            used_food_ids.add(item["food"]["food_id"])
            meal_id = save_planned_meal(user, item["food"], "lunch", date)
            day_meals.append(build_meal_output(meal_id, item["food"], "lunch", date, item["serving"], meal_targets["lunch"]))

        lunch_protein = protein_source(lunch[0]["food"]) if lunch else None

        dinner = select_meal(allowed_foods, "dinner", meal_targets["dinner"], used_food_ids, lunch_protein, late_night, rules["goal"])
        for item in dinner:
            used_food_ids.add(item["food"]["food_id"])
            meal_id = save_planned_meal(user, item["food"], "dinner", date)
            day_meals.append(build_meal_output(meal_id, item["food"], "dinner", date, item["serving"], meal_targets["dinner"]))

        snack = select_meal(allowed_foods, "snack", meal_targets["snack"], used_food_ids, None, False, rules["goal"])
        for item in snack:
            used_food_ids.add(item["food"]["food_id"])
            meal_id = save_planned_meal(user, item["food"], "snack", date)
            day_meals.append(build_meal_output(meal_id, item["food"], "snack", date, item["serving"], meal_targets["snack"]))

        weekly_plan.append({"date": date.strftime("%Y-%m-%d"), "meals": day_meals})

    return {
        "message": "Weekly meal plan generated successfully.",
        "user": {
            "id": user["id"],
            "name": user["first_name"] + " " + user["last_name"],
            "goal": user["goal"],
            "weight": user["weight"],
            "height": user["height"],
            "age": user["age"],
        },
        "nutrition": {
            "maintenance_calories": round(calories["maintenance_calories"]),
            "daily_calories": round(daily_calories),
            "water_liters": round(water, 2),
            "macros": macros,
            "meal_targets": meal_targets,
            "safety_warning": calories["safety_warning"],
            "late_night_rule": "A light dinner was prioritized because it is after 9 PM." if late_night else None,
        },
        "week": weekly_plan,
    }


# ============================================================
# API
# ============================================================

@app.post("/generate")
def generate(credentials: HTTPAuthorizationCredentials = Depends(security)):
    token = credentials.credentials
    authenticated_user = get_user_from_token(token)
    user = get_user(authenticated_user["id"])
    return generate_week_plan(user)


@app.get("/")
def health():
    return {"status": "ok", "engine": "experta rule-based meal planner"}
