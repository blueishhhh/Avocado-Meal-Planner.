import collections
import collections.abc
# --- compatibility shim for experta on Python 3.10+ ---
if not hasattr(collections, "Mapping"):
    collections.Mapping = collections.abc.Mapping

import json
import re
import os
import csv
import traceback
import requests
import pandas as pd

from experta import KnowledgeEngine, Fact, Field, Rule, MATCH, TEST

# ==========================================================
# Configuration
# ==========================================================

CSV_FILE = r"C:/Users/P14s/School/project2/archive/comprehensive_foods_usda.csv"

print("Reading file:")
print(CSV_FILE)
print("Exists:", os.path.exists(CSV_FILE))
print("Size:", os.path.getsize(CSV_FILE), "bytes")

OLLAMA_URL = "http://localhost:11434/api/generate"
MODEL = "llama3.1:8b"
BATCH_SIZE = 1
MAX_RETRIES = 2

OUTPUT_CSV = "food_classification_6.csv"
REVIEW_CSV = "needs_review.csv"

# ==========================================================
# Load Dataset
# ==========================================================

print("Loading dataset...")

df = pd.read_csv(CSV_FILE, sep=";")

print(f"Loaded {len(df):,} foods")





def normalize_food_text(text):
    text = str(text).lower()

    # Normalize Unicode-ish punctuation
    text = text.replace("–", "-")
    text = text.replace("—", "-")
    text = text.replace("’", "'")

    # Treat separators as spaces
    text = re.sub(r"[/_,;|]+", " ", text)

    # Normalize repeated whitespace
    text = re.sub(r"\s+", " ", text)

    return text.strip()
# Vectorised cleaning (replaces the old `clean()` / `or 0` / `or ""` guards).
# This is data preparation only -- no classification logic lives here.
df["food_name"] = df["food_name"].map(normalize_food_text)
df["food_category"] = df["food_category"].map(normalize_food_text)
df["food_type"] = df["food_type"].map(normalize_food_text)
df["ingredients"] = df["ingredients"].map(normalize_food_text)
df["protein_g"] = df["protein_g"].map(normalize_food_text)
df["fiber_g"] = df["fiber_g"].map(normalize_food_text)
df["health_score"] = df["health_score"].map(normalize_food_text)

df["_text_rules"] = (
    df["food_name"]
    + " "
    + df["food_category"]
    + " "
    + df["food_type"]
    + " "
    + df["ingredients"]
).str.lower()
df["_text_allergen"] = (
    df["food_name"]
    + " "
    + df["food_category"]
    + " "
    + df["food_type"]
    + " "
    + df["ingredients"]
).str.lower()
df["_text_validate"] = (
    df["food_name"] + " " + df["food_category"] + " " + df["food_type"]
).str.lower()

# ==========================================================
# Output Columns
# ==========================================================

ORIGINAL_COLUMNS = list(pd.read_csv(CSV_FILE, sep=";", nrows=0).columns)

NEW_COLUMNS = [
    "food_id",
    "food_name",
    "food_category",
    "food_type",
    "breakfast",
    "lunch",
    "dinner",
    "snack",
    "vegetarian",
    "vegan",
    "contains_alcohol",
    "contains_pork",
    "halal",
    "weight_loss",
    "weight_gain",
    "muscle_gain",
    "diabetes_friendly",
    "high_protein",
    "high_fiber",
    "low_calorie",
    "high_calorie",
    "heart_healthy",
    "contains_dairy",
    "contains_eggs",
    "contains_gluten",
    "contains_nuts",
    "contains_soy",
    "contains_seafood",
]

CSV_COLUMNS = ORIGINAL_COLUMNS.copy()
for column in NEW_COLUMNS:
    if column not in CSV_COLUMNS:
        CSV_COLUMNS.append(column)

print("\nOutput columns:")
print(CSV_COLUMNS)

# ==========================================================
# Keyword knowledge (pure data -- consumed by TEST() guards below)
# ==========================================================
# ==========================================================
# SCIENTIFIC KEYWORD KNOWLEDGE
# ==========================================================
#
# These dictionaries are deterministic knowledge used by
# the Experta rule engine.
#
# IMPORTANT:
# Keyword detection is intentionally conservative.
# If an ingredient strongly indicates an animal product,
# allergen, alcohol, gluten source, etc., we prefer to flag it
# rather than silently classify it as safe.
# ==========================================================


# ==========================================================
# ANIMAL PRODUCTS
# ==========================================================

MEAT_WORDS = (
    # Beef
    "beef", "steak", "sirloin", "ribeye", "t-bone", "porterhouse",
    "tenderloin", "brisket", "flank steak", "skirt steak",
    "ground beef", "minced beef", "beef patty", "roast beef",
    "beef ribs", "beef liver", "beef heart", "beef kidney",
    "beef tongue", "beef gelatin",

    # Veal
    "veal", "veal chop", "veal cutlet", "veal liver",

    # Lamb / sheep
    "lamb", "mutton", "lamb chop", "lamb shoulder",
    "lamb leg", "lamb liver",

    # Goat
    "goat", "goat meat", "goat liver",

    # Poultry
    "chicken", "chicken breast", "chicken thigh", "chicken wing",
    "chicken leg", "chicken liver", "chicken stock",
    "chicken broth",
    "hen", "rooster",
    "turkey", "turkey breast", "turkey thigh",
    "duck", "duck breast", "duck leg",
    "goose",
    "quail", "pheasant", "partridge",
    "guinea fowl", "cornish hen",

    # Game
    "rabbit", "hare", "venison", "deer", "elk", "moose",
    "bison", "buffalo", "caribou", "reindeer",
    "antelope", "wild game",

    # Generic meat
    "meat", "meatball", "meat loaf", "meatloaf",
    "burger", "hamburger", "patty", "jerky",
    "ground meat", "minced meat",

    # Pork
    "pork", "pig", "hog", "boar", "wild boar",
    "pork chop", "pork loin", "pork shoulder",
    "pork belly", "pork ribs", "pork tenderloin",
    "ham", "bacon", "back bacon", "canadian bacon",
    "prosciutto", "pancetta", "guanciale", "lard",

    # Processed meat
    "salami", "pepperoni", "mortadella", "capicola",
    "coppa", "chorizo", "andouille", "kielbasa",
    "bratwurst", "frankfurter", "hot dog", "sausage",
    "meat sausage", "smoked sausage",
)


# ==========================================================
# SEAFOOD
# ==========================================================

SEAFOOD_WORDS = (
    # Generic
    "fish", "seafood", "shellfish",

    # Fish
    "salmon", "tuna", "cod", "haddock", "pollock",
    "halibut", "trout", "catfish", "tilapia",
    "mackerel", "herring", "anchovy", "anchovies",
    "sardine", "sardines", "bass", "perch", "snapper",
    "grouper", "sole", "flounder", "plaice", "whiting",
    "eel", "carp", "pike", "marlin", "swordfish",
    "mahi mahi", "mahi-mahi", "albacore", "yellowfin",
    "bluefin", "sockeye", "coho", "chinook",
    "whitefish", "hake", "monkfish", "mullet",

    # Crustaceans
    "shrimp", "prawn", "crab", "lobster", "crayfish",
    "crawfish", "langoustine", "krill",

    # Mollusks
    "clam", "clams", "mussel", "mussels",
    "oyster", "oysters", "scallop", "scallops",
    "cockle", "abalone",

    # Cephalopods
    "squid", "calamari", "octopus", "cuttlefish",

    # Fish products
    "caviar", "roe", "fish roe", "fish oil",
    "cod liver oil", "anchovy paste", "fish sauce",
    "oyster sauce",
)


# ==========================================================
# DAIRY
# ==========================================================

DAIRY_WORDS = (
    "milk",
    "whole milk",
    "skim milk",
    "skimmed milk",
    "low fat milk",
    "reduced fat milk",
    "condensed milk",
    "evaporated milk",
    "powdered milk",
    "milk powder",
    "nonfat dry milk",
    "dry milk",

    "cheese",
    "cheddar",
    "mozzarella",
    "parmesan",
    "parmesan cheese",
    "feta",
    "gouda",
    "brie",
    "camembert",
    "ricotta",
    "cottage cheese",
    "cream cheese",

    "cream",
    "heavy cream",
    "whipping cream",
    "sour cream",
    "double cream",

    "butter",
    "clarified butter",
    "ghee",

    "yogurt",
    "yoghurt",
    "greek yogurt",
    "greek yoghurt",
    "kefir",

    # Milk proteins
    "whey",
    "whey protein",
    "whey isolate",
    "whey concentrate",
    "casein",
    "caseinate",
    "sodium caseinate",
    "calcium caseinate",
    "milk protein",
    "milk protein concentrate",
    "milk protein isolate",

    # Milk sugar
    "lactose",
    "milk solids",
    "milk fat",
    "milk sugar",

    # Other dairy
    "buttermilk",
    "half and half",
    "custard",
)


# ==========================================================
# EGGS
# ==========================================================

EGG_WORDS = (
    "egg",
    "eggs",
    "egg white",
    "egg whites",
    "egg yolk",
    "egg yolks",
    "whole egg",
    "egg powder",
    "dried egg",
    "dried whole egg",
    "egg white powder",
    "egg yolk powder",
    "liquid egg",

    # Egg proteins
    "albumin",
    "ovalbumin",
    "ovomucoid",
    "ovotransferrin",

    # Common egg-containing products
    "mayonnaise",
    "mayo",
    "aioli",
    "meringue",
    "hollandaise",
)


# ==========================================================
# HONEY / BEE PRODUCTS
# ==========================================================

HONEY_WORDS = (
    "honey",
    "raw honey",
    "honey powder",
    "honeycomb",
    "royal jelly",
    "bee pollen",
    "beeswax",
)


# ==========================================================
# GELATIN / ANIMAL-DERIVED INGREDIENTS
# ==========================================================

ANIMAL_DERIVED_WORDS = (
    "gelatin",
    "gelatine",
    "hydrolyzed gelatin",
    "collagen",
    "animal collagen",
    "beef collagen",
    "porcine collagen",
    "bone broth",
    "bone stock",
    "beef stock",
    "chicken stock",
    "chicken broth",
    "beef broth",
    "meat extract",
    "animal fat",
    "lard",
    "tallow",
    "suet",
)


# ==========================================================
# ALCOHOL
# ==========================================================

ALCOHOL_WORDS = (
    "alcohol",
    "alcoholic",
    "ethanol",
    "ethyl alcohol",
    "spirits",
    "liquor",
    "liqueur",
    "cordial",

    # Beer
    "beer",
    "ale",
    "lager",
    "stout",
    "porter",
    "pilsner",
    "ipa",
    "malt liquor",

    # Wine
    "wine",
    "red wine",
    "white wine",
    "rose wine",
    "rosé",
    "champagne",
    "sparkling wine",
    "prosecco",
    "cava",
    "sherry",
    "port",
    "madeira",
    "marsala",
    "vermouth",

    # Spirits
    "vodka",
    "whiskey",
    "whisky",
    "bourbon",
    "scotch",
    "rye whiskey",
    "irish whiskey",
    "rum",
    "gin",
    "tequila",
    "mezcal",
    "brandy",
    "cognac",
    "armagnac",
    "absinthe",
    "ouzo",
    "arak",
    "arrack",
    "baijiu",
    "soju",
    "grappa",
    "aquavit",
    "schnapps",

    # Liqueurs
    "amaretto",
    "kahlua",
    "baileys",
    "irish cream",
    "frangelico",
    "cointreau",
    "grand marnier",
    "sambuca",
    "limoncello",
    "midori",
    "campari",
    "aperol",
    "jagermeister",
    "jägermeister",
    "drambuie",
    "benedictine",

    # Cocktails
    "cocktail",
    "martini",
    "margarita",
    "mojito",
    "daiquiri",
    "pina colada",
    "piña colada",
    "bloody mary",
    "manhattan",
    "old fashioned",
    "cosmopolitan",
    "negroni",
    "sidecar",
    "mai tai",
    "long island",
    "long island iced tea",
    "whiskey sour",
    "gin fizz",
    "tom collins",
    "mint julep",
    "sangria",
    "bellini",
    "mimosa",
)


# ==========================================================
# PORK
# ==========================================================

PORK_WORDS = (
    "pork",
    "pig",
    "hog",
    "boar",
    "wild boar",

    "ham",
    "bacon",
    "canadian bacon",
    "back bacon",
    "prosciutto",
    "pancetta",
    "guanciale",

    "salami",
    "pepperoni",
    "mortadella",
    "capicola",
    "coppa",
    "chorizo",
    "andouille",
    "kielbasa",
    "bratwurst",
    "hot dog",
    "frankfurter",
    "sausage",

    "pork chop",
    "pork loin",
    "pork shoulder",
    "pork belly",
    "pork ribs",
    "spare ribs",
    "baby back ribs",
    "ham hock",

    "lard",
    "bacon grease",
    "pork fat",

    # Important: gelatin can be porcine, but source is often unknown.
    "porcine gelatin",
    "pork gelatin",
)


# ==========================================================
# GLUTEN / GLUTEN-CONTAINING CEREALS
# ==========================================================

GLUTEN_WORDS = (
    # Cereals
    "wheat",
    "whole wheat",
    "wheat flour",
    "white flour",
    "bread flour",
    "all purpose flour",
    "all-purpose flour",
    "durum",
    "durum wheat",
    "semolina",
    "spelt",
    "einkorn",
    "emmer",
    "farro",
    "kamut",

    "barley",
    "malt",
    "barley malt",
    "malt extract",
    "malt vinegar",

    "rye",
    "rye flour",

    # Wheat products
    "bread",
    "breadcrumbs",
    "cracker",
    "crackers",
    "pasta",
    "noodles",
    "couscous",
    "bulgur",
    "seitan",
    "tortilla",
    "wrap",
    "pastry",
    "cake",
    "cookie",
    "biscuit",
    "muffin",
    "croissant",
    "bagel",
    "pretzel",

    # Wheat protein
    "gluten",
    "vital wheat gluten",
    "wheat gluten",
)


# ==========================================================
# TREE NUTS / PEANUT
# ==========================================================

NUTS_WORDS = (
    "peanut",
    "peanuts",
    "peanut butter",
    "peanut flour",
    "peanut oil",

    "almond",
    "almonds",
    "almond flour",
    "almond meal",
    "almond butter",
    "almond milk",

    "cashew",
    "cashews",
    "cashew butter",

    "walnut",
    "walnuts",
    "walnut oil",

    "pecan",
    "pecans",

    "hazelnut",
    "hazelnuts",
    "filbert",

    "pistachio",
    "pistachios",

    "macadamia",
    "macadamia nut",

    "brazil nut",
    "brazil nuts",

    "pine nut",
    "pine nuts",

    "chestnut",
    "chestnuts",

    "praline",
    "marzipan",
    "nougat",
)


# ==========================================================
# SOY
# ==========================================================

SOY_WORDS = (
    "soy",
    "soya",
    "soybean",
    "soybeans",
    "soy flour",
    "soy protein",
    "soy protein isolate",
    "soy protein concentrate",
    "soy milk",
    "soy sauce",
    "soy lecithin",
    "lecithin",

    "tofu",
    "bean curd",
    "tempeh",
    "miso",
    "edamame",
    "natto",

    "textured soy protein",
    "textured vegetable protein",
    "tvp",
)


# ==========================================================
# SEAFOOD ALLERGENS
# ==========================================================

ALLERGEN_SEAFOOD_WORDS = (
    "fish",
    "fish oil",
    "fish sauce",

    "salmon",
    "tuna",
    "cod",
    "haddock",
    "halibut",
    "trout",
    "mackerel",
    "sardine",
    "anchovy",
    "herring",
    "tilapia",
    "catfish",
    "snapper",
    "bass",
    "perch",
    "eel",

    "shrimp",
    "prawn",
    "crab",
    "lobster",
    "crayfish",
    "crawfish",

    "clam",
    "mussel",
    "oyster",
    "scallop",
    "octopus",
    "squid",
    "calamari",
    "cuttlefish",
    "shellfish",
    "seafood",

    "caviar",
    "roe",
)


# ==========================================================
# OTHER COMMON FOOD ALLERGENS
# ==========================================================

SESAME_WORDS = (
    "sesame",
    "sesame seed",
    "sesame seeds",
    "tahini",
    "sesame oil",
    "sesame paste",
)

MUSTARD_WORDS = (
    "mustard",
    "mustard seed",
    "mustard seeds",
    "mustard flour",
)

SULFITE_WORDS = (
    "sulfite",
    "sulfites",
    "sulphite",
    "sulphites",
    "sodium metabisulfite",
    "potassium metabisulfite",
)


# ==========================================================
# ADDED SUGAR / HIGHLY SWEET PRODUCTS
# ==========================================================

ADDED_SUGAR_WORDS = (
    "sugar",
    "brown sugar",
    "white sugar",
    "cane sugar",
    "cane syrup",
    "corn syrup",
    "high fructose corn syrup",
    "hfcs",
    "glucose syrup",
    "fructose syrup",
    "invert sugar",
    "molasses",
    "maple syrup",
    "agave syrup",
    "honey",
    "dextrose",
    "maltodextrin",
    "sucrose",
    "fructose",
    "glucose",
)


# ==========================================================
# HIGHLY PROCESSED FOOD INDICATORS
# ==========================================================

ULTRA_PROCESSED_WORDS = (
    "instant",
    "ready-to-eat",
    "ready to eat",
    "processed meat",
    "hot dog",
    "sausage",
    "nugget",
    "chicken nugget",
    "fish stick",
    "frozen meal",
    "processed cheese",
    "candy",
    "soft drink",
    "soda",
    "energy drink",
    "sweetened beverage",
    "snack cake",
)


# ==========================================================
# HALAL / HARAM INDICATORS
# ==========================================================
HALAL_POSITIVE_WORDS = ("apple", "banana", "rice", "potato", "broccoli", "bean", "lentil", "corn")

HARAM_WORDS = (
    # Alcohol
    "beer",
    "wine",
    "vodka",
    "rum",
    "whiskey",
    "whisky",
    "gin",
    "tequila",
    "brandy",
    "liqueur",
    "alcohol",
    "sake",

    # Pork
    "pork",
    "pig",
    "ham",
    "bacon",
    "lard",
    "prosciutto",
    "pancetta",
    "pepperoni",
    "salami",

    # Explicitly porcine
    "porcine",
    "pork gelatin",
    "porcine gelatin",
)


# ==========================================================
# POSITIVE FOOD GROUPS FOR DIET CLASSIFICATION
# ==========================================================

PLANT_FOOD_WORDS = (
    "fruit",
    "fruits",
    "vegetable",
    "vegetables",
    "legume",
    "legumes",
    "bean",
    "beans",
    "lentil",
    "lentils",
    "chickpea",
    "chickpeas",
    "pea",
    "peas",
    "rice",
    "oat",
    "oats",
    "corn",
    "potato",
    "sweet potato",
    "quinoa",
    "buckwheat",
    "millet",
    "vegetable oil",
    "olive oil",
    "coconut",
    "avocado",
)


# ==========================================================
# REGEX CREATION
# ==========================================================

def _word_pattern(words):
    """
    Build a case-insensitive word-boundary regex.

    Longer phrases are sorted first so that:
        'almond milk'
    is checked before:
        'milk'
    """

    words = sorted(words, key=len, reverse=True)

    return re.compile(
        r"(?<!\w)(?:"
        + "|".join(re.escape(w) for w in words)
        + r")(?!\w)",
        re.IGNORECASE
    )


MEAT_RE = _word_pattern(MEAT_WORDS)
SEAFOOD_RE = _word_pattern(SEAFOOD_WORDS)
DAIRY_RE = _word_pattern(DAIRY_WORDS)
EGG_RE = _word_pattern(EGG_WORDS)
HONEY_RE = _word_pattern(HONEY_WORDS)
ANIMAL_DERIVED_RE = _word_pattern(ANIMAL_DERIVED_WORDS)

ALCOHOL_RE = _word_pattern(ALCOHOL_WORDS)
PORK_RE = _word_pattern(PORK_WORDS)

GLUTEN_RE = _word_pattern(GLUTEN_WORDS)
NUTS_RE = _word_pattern(NUTS_WORDS)
SOY_RE = _word_pattern(SOY_WORDS)

SEAFOOD_ALLERGEN_RE = _word_pattern(ALLERGEN_SEAFOOD_WORDS)

SESAME_RE = _word_pattern(SESAME_WORDS)
MUSTARD_RE = _word_pattern(MUSTARD_WORDS)
SULFITE_RE = _word_pattern(SULFITE_WORDS)
ALLERGEN_SEAFOOD_RE = _word_pattern(ALLERGEN_SEAFOOD_WORDS)

ADDED_SUGAR_RE = _word_pattern(ADDED_SUGAR_WORDS)
ULTRA_PROCESSED_RE = _word_pattern(ULTRA_PROCESSED_WORDS)
HALAL_POSITIVE_RE = _word_pattern(HALAL_POSITIVE_WORDS)

HARAM_RE = _word_pattern(HARAM_WORDS)
PLANT_FOOD_RE = _word_pattern(PLANT_FOOD_WORDS)


# ==========================================================
# FACTS
# ==========================================================
class FoodProfile(Fact):
    food_id = Field(int)

    text_rules = Field(str)
    text_allergen = Field(str)
    text_validate = Field(str)

    calories = Field(float)
    carbs = Field(float)
    protein = Field(float)
    fat = Field(float)
    saturated_fat = Field(float)
    fiber = Field(float)
    sugar = Field(float)
    sodium = Field(float)
    cholesterol = Field(float)

    calcium = Field(float)
    iron = Field(float)
    vitamin_c = Field(float)

    health = Field(float)

# ==========================================================
# CLASSIFICATION RULE ENGINE
# ==========================================================

class FoodClassificationEngine(KnowledgeEngine):

    def __init__(self):
        super().__init__()
        self.result = {}

    # ---------------- vegetarian ----------------
# ==========================================================
# VEGETARIAN
# ==========================================================

    @Rule(
        FoodProfile(text_rules=MATCH.t),
        TEST(
            lambda t:
                MEAT_RE.search(t) is None
                and SEAFOOD_RE.search(t) is None
                and ANIMAL_DERIVED_RE.search(t) is None
        ),
        salience=20
    )
    def vegetarian_true(self, t):
        self.result["vegetarian"] = True


    @Rule(
        FoodProfile(text_rules=MATCH.t),
        TEST(
            lambda t:
                MEAT_RE.search(t) is not None
                or SEAFOOD_RE.search(t) is not None
                or ANIMAL_DERIVED_RE.search(t) is not None
        ),
        salience=20
    )
    def vegetarian_false(self, t):
        self.result["vegetarian"] = False
    # ---------------- vegan ----------------
# ==========================================================
# VEGAN
# ==========================================================

    @Rule(
        FoodProfile(text_rules=MATCH.t),
        TEST(
            lambda t:
                MEAT_RE.search(t) is None
                and SEAFOOD_RE.search(t) is None
                and DAIRY_RE.search(t) is None
                and EGG_RE.search(t) is None
                and HONEY_RE.search(t) is None
                and ANIMAL_DERIVED_RE.search(t) is None
        ),
        salience=20
    )
    def vegan_true(self, t):
        self.result["vegan"] = True


    @Rule(
        FoodProfile(text_rules=MATCH.t),
        TEST(
            lambda t:
                MEAT_RE.search(t) is not None
                or SEAFOOD_RE.search(t) is not None
                or DAIRY_RE.search(t) is not None
                or EGG_RE.search(t) is not None
                or HONEY_RE.search(t) is not None
                or ANIMAL_DERIVED_RE.search(t) is not None
        ),
        salience=20
    )
    def vegan_false(self, t):
        self.result["vegan"] = False
    # ---------------- high_protein ----------------

    @Rule(
    FoodProfile(protein=MATCH.p),
    TEST(lambda p: p >= 20),
    salience=20
    )
    def high_protein_true(self, p):
        self.result["high_protein"] = True


    @Rule(
        FoodProfile(protein=MATCH.p),
        TEST(lambda p: p < 20),
        salience=20
    )
    def high_protein_false(self, p):
        self.result["high_protein"] = False

    # ---------------- high_fiber ----------------

    @Rule(
    FoodProfile(fiber=MATCH.f),
    TEST(lambda f: f >= 5),
    salience=20
    )
    def high_fiber_true(self, f):
        self.result["high_fiber"] = True


    @Rule(
        FoodProfile(fiber=MATCH.f),
        TEST(lambda f: f < 5),
        salience=20
    )
    def high_fiber_false(self, f):
        self.result["high_fiber"] = False
    # ---------------- low_calorie / high_calorie ----------------

    @Rule(FoodProfile(calories=MATCH.c), TEST(lambda c: c <= 120), salience=10)
    def low_calorie_true(self, c):
        self.result["low_calorie"] = True

    @Rule(FoodProfile(calories=MATCH.c), TEST(lambda c: not (c <= 120)), salience=10)
    def low_calorie_false(self, c):
        self.result["low_calorie"] = False

    @Rule(FoodProfile(calories=MATCH.c), TEST(lambda c: c >= 350), salience=10)
    def high_calorie_true(self, c):
        self.result["high_calorie"] = True

    @Rule(FoodProfile(calories=MATCH.c), TEST(lambda c: not (c >= 350)), salience=10)
    def high_calorie_false(self, c):
        self.result["high_calorie"] = False

    # ---------------- heart_healthy ----------------
    @Rule(
        FoodProfile(
            health=MATCH.h,
            fiber=MATCH.f,
            saturated_fat=MATCH.sf,
            sodium=MATCH.na,
            cholesterol=MATCH.ch
        ),
        TEST(
            lambda h, f, sf, na, ch:
                h >= 70
                and f >= 3
                and sf <= 5
                and na <= 500
                and ch <= 75
        ),
        salience=30
    )
    def heart_healthy_true(
        self,
        h,
        f,
        sf,
        na,
        ch
    ):
        self.result["heart_healthy"] = True


    @Rule(
        FoodProfile(
            health=MATCH.h,
            fiber=MATCH.f,
            saturated_fat=MATCH.sf,
            sodium=MATCH.na,
            cholesterol=MATCH.ch
        ),
        TEST(
            lambda h, f, sf, na, ch:
                not (
                    h >= 70
                    and f >= 3
                    and sf <= 5
                    and na <= 500
                    and ch <= 75
                )
        ),
        salience=30
    )
    def heart_healthy_false(
        self,
        h,
        f,
        sf,
        na,
        ch
    ):
        self.result["heart_healthy"] = False

        @Rule(
            FoodProfile(sodium=MATCH.sodium),
            TEST(lambda sodium: sodium <= 140),
            salience=10
        )
        def low_sodium(self, sodium):
            self.result["_low_sodium"] = True


        @Rule(
            FoodProfile(sodium=MATCH.sodium),
            TEST(lambda sodium: sodium > 140),
            salience=10
        )
        def not_low_sodium(self, sodium):
            self.result["_low_sodium"] = False
    # ---------------- weight_loss ----------------

    @Rule(
        FoodProfile(
            calories=MATCH.c,
            protein=MATCH.p,
            fiber=MATCH.f,
            sugar=MATCH.s,
            saturated_fat=MATCH.sf
        ),
        TEST(
            lambda c, p, f, s, sf:
                c <= 250
                and p >= 5
                and f >= 3
                and s <= 15
                and sf <= 5
        ),
        salience=25
    )
    def weight_loss_true(self, c, p, f, s, sf):
        self.result["weight_loss"] = True


    @Rule(
        FoodProfile(
            calories=MATCH.c,
            protein=MATCH.p,
            fiber=MATCH.f,
            sugar=MATCH.s,
            saturated_fat=MATCH.sf
        ),
        TEST(
            lambda c, p, f, s, sf:
                not (
                    c <= 250
                    and p >= 5
                    and f >= 3
                    and s <= 15
                    and sf <= 5
                )
        ),
        salience=25
    )
    def weight_loss_false(self, c, p, f, s, sf):
        self.result["weight_loss"] = False

    # ---------------- weight_gain ----------------
    @Rule(
        FoodProfile(
            calories=MATCH.c,
            protein=MATCH.p,
            fiber=MATCH.f
        ),
        TEST(
            lambda c, p, f:
                (
                    c >= 350
                    and p >= 8
                )
                or
                (
                    c >= 450
                    and f >= 2
                )
        ),
        salience=25
    )
    def weight_gain_true(self, c, p, f):
        self.result["weight_gain"] = True


    @Rule(
        FoodProfile(
            calories=MATCH.c,
            protein=MATCH.p,
            fiber=MATCH.f
        ),
        TEST(
            lambda c, p, f:
                not (
                    (
                        c >= 350
                        and p >= 8
                    )
                    or
                    (
                        c >= 450
                        and f >= 2
                    )
                )
        ),
        salience=25
    )
    def weight_gain_false(self, c, p, f):
        self.result["weight_gain"] = False

    # ---------------- muscle_gain ----------------
    @Rule(
        FoodProfile(
            protein=MATCH.p,
            calories=MATCH.c,
            saturated_fat=MATCH.sf
        ),
        TEST(
            lambda p, c, sf:
                p >= 20
                and c >= 120
                and sf <= 8
        ),
        salience=25
    )
    def muscle_gain_true(self, p, c, sf):
        self.result["muscle_gain"] = True


    @Rule(
        FoodProfile(
            protein=MATCH.p,
            calories=MATCH.c,
            saturated_fat=MATCH.sf
        ),
        TEST(
            lambda p, c, sf:
                not (
                    p >= 20
                    and c >= 120
                    and sf <= 8
                )
        ),
        salience=25
    )
    def muscle_gain_false(self, p, c, sf):
        self.result["muscle_gain"] = False
    # ---------------- diabetes_friendly ----------------
    @Rule(
        FoodProfile(
            carbs=MATCH.carb,
            fiber=MATCH.f,
            sugar=MATCH.s,
            protein=MATCH.p,
            calories=MATCH.c
        ),
        TEST(
            lambda carb, f, s, p, c:
                c <= 250
                and f >= 3
                and (carb - f) <= 30
                and s <= 12
                and p >= 5
        ),
        salience=30
    )
    def diabetes_friendly_true(
        self,
        carb,
        f,
        s,
        p,
        c
    ):
        self.result["diabetes_friendly"] = True
    @Rule(
    FoodProfile(
        carbs=MATCH.carb,
        fiber=MATCH.f,
        sugar=MATCH.s,
        protein=MATCH.p,
        calories=MATCH.c
    ),
    TEST(
        lambda carb, f, s, p, c:
            not (
                c <= 250
                and f >= 3
                and (carb - f) <= 30
                and s <= 12
                and p >= 5
            )
    ),
    salience=30
    )
    def diabetes_friendly_false(
        self,
        carb,
        f,
        s,
        p,
        c
    ):
        self.result["diabetes_friendly"] = False
    # ---------------- contains_alcohol / contains_pork ----------------

    @Rule(FoodProfile(text_rules=MATCH.t), TEST(lambda t: ALCOHOL_RE.search(t) is not None), salience=10)
    def contains_alcohol_true(self, t):
        self.result["contains_alcohol"] = True

    @Rule(FoodProfile(text_rules=MATCH.t), TEST(lambda t: ALCOHOL_RE.search(t) is None), salience=10)
    def contains_alcohol_false(self, t):
        self.result["contains_alcohol"] = False

    @Rule(FoodProfile(text_rules=MATCH.t), TEST(lambda t: PORK_RE.search(t) is not None), salience=10)
    def contains_pork_true(self, t):
        self.result["contains_pork"] = True

    @Rule(FoodProfile(text_rules=MATCH.t), TEST(lambda t: PORK_RE.search(t) is None), salience=10)
    def contains_pork_false(self, t):
        self.result["contains_pork"] = False

    # ---------------- halal (False / True / None) ----------------
    # Priority is expressed purely through mutually-exclusive TEST guards,
    # highest salience wins if more than one could ever match.

    @Rule(FoodProfile(text_rules=MATCH.t),
          TEST(lambda t: ALCOHOL_RE.search(t) or PORK_RE.search(t)),
          salience=30)
    def halal_false(self, t):
        self.result["halal"] = False

    @Rule(FoodProfile(text_rules=MATCH.t),
          TEST(lambda t: not (ALCOHOL_RE.search(t) or PORK_RE.search(t))
               and ("fruits" in t or "vegetables" in t or HALAL_POSITIVE_RE.search(t))),
          salience=20)
    def halal_true(self, t):
        self.result["halal"] = True

    @Rule(FoodProfile(text_rules=MATCH.t),
          TEST(lambda t: not (ALCOHOL_RE.search(t) or PORK_RE.search(t))
               and not ("fruits" in t or "vegetables" in t or HALAL_POSITIVE_RE.search(t))),
          salience=10)
    def halal_none(self, t):
        self.result["halal"] = None

    # ---------------- allergens ----------------

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: DAIRY_RE.search(t) is not None), salience=10)
    def contains_dairy_true(self, t):
        self.result["contains_dairy"] = True

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: DAIRY_RE.search(t) is None), salience=10)
    def contains_dairy_false(self, t):
        self.result["contains_dairy"] = False

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: EGG_RE.search(t) is not None), salience=10)
    def contains_eggs_true(self, t):
        self.result["contains_eggs"] = True

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: EGG_RE.search(t) is None), salience=10)
    def contains_eggs_false(self, t):
        self.result["contains_eggs"] = False

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: GLUTEN_RE.search(t) is not None), salience=10)
    def contains_gluten_true(self, t):
        self.result["contains_gluten"] = True

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: GLUTEN_RE.search(t) is None), salience=10)
    def contains_gluten_false(self, t):
        self.result["contains_gluten"] = False

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: NUTS_RE.search(t) is not None), salience=10)
    def contains_nuts_true(self, t):
        self.result["contains_nuts"] = True

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: NUTS_RE.search(t) is None), salience=10)
    def contains_nuts_false(self, t):
        self.result["contains_nuts"] = False

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: SOY_RE.search(t) is not None), salience=10)
    def contains_soy_true(self, t):
        self.result["contains_soy"] = True

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: SOY_RE.search(t) is None), salience=10)
    def contains_soy_false(self, t):
        self.result["contains_soy"] = False

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: ALLERGEN_SEAFOOD_RE.search(t) is not None), salience=10)
    def contains_seafood_true(self, t):
        self.result["contains_seafood"] = True

    @Rule(FoodProfile(text_allergen=MATCH.t), TEST(lambda t: ALLERGEN_SEAFOOD_RE.search(t) is None), salience=10)
    def contains_seafood_false(self, t):
        self.result["contains_seafood"] = False



def classify_food(engine, food):
    engine.reset()
    engine.result = {}

    engine.declare(
        FoodProfile(
            food_id=food["food_id"],

            text_rules=food["_text_rules"],
            text_allergen=food["_text_allergen"],
            text_validate=food["_text_validate"],

            calories=float(food["calories"]),
            carbs=float(food["carbs_g"]),
            protein=float(food["protein_g"]),
            fat=float(food["fat_g"]),
            saturated_fat=float(food["saturated_fat_g"]),
            fiber=float(food["fiber_g"]),
            sugar=float(food["sugar_g"]),
            sodium=float(food["sodium_mg"]),
            cholesterol=float(food["cholesterol_mg"]),

            calcium=float(food["calcium_mg"]),
            iron=float(food["iron_mg"]),
            vitamin_c=float(food["vitamin_c_mg"]),

            health=float(food["health_score"]),
        )
    )

    engine.run()

    return engine.result
# ==========================================================
# VALIDATION RULE ENGINE
# ==========================================================

class ValidationFact(Fact):
    text_validate = Field(str)
    halal = Field(object)
    vegetarian = Field(bool)
    vegan = Field(bool)
    contains_dairy = Field(bool)
    contains_eggs = Field(bool)
    contains_seafood = Field(bool)
    low_calorie = Field(bool)
    high_calorie = Field(bool)
    muscle_gain = Field(bool)
    high_protein = Field(bool)

class FoodValidationEngine(KnowledgeEngine):

    def __init__(self):
        super().__init__()
        self.errors = []

    # ------------------------------------------------------
    # HALAL
    # ------------------------------------------------------

    @Rule(
        ValidationFact(
            halal=True,
            text_validate=MATCH.t
        ),
        TEST(lambda t: HARAM_RE.search(t) is not None)
    )
    def halal_conflict(self):
        self.errors.append("Halal conflict")

    # ------------------------------------------------------
    # VEGETARIAN
    # ------------------------------------------------------

    @Rule(
        ValidationFact(
            vegetarian=True,
            text_validate=MATCH.t
        ),
        TEST(
            lambda t:
                MEAT_RE.search(t) is not None
                or SEAFOOD_RE.search(t) is not None
                or ANIMAL_DERIVED_RE.search(t) is not None
        )
    )
    def vegetarian_conflict(self):
        self.errors.append("Vegetarian conflict")

    # ------------------------------------------------------
    # VEGAN
    # ------------------------------------------------------

    @Rule(
        ValidationFact(
            vegan=True,
            contains_dairy=True
        )
    )
    def vegan_conflict_dairy(self):
        self.errors.append("Vegan conflict")

    @Rule(
        ValidationFact(
            vegan=True,
            contains_eggs=True
        )
    )
    def vegan_conflict_eggs(self):
        self.errors.append("Vegan conflict")

    @Rule(
        ValidationFact(
            vegan=True,
            contains_seafood=True
        )
    )
    def vegan_conflict_seafood(self):
        self.errors.append("Vegan conflict")

    # ------------------------------------------------------
    # CALORIES
    # ------------------------------------------------------

    @Rule(
        ValidationFact(
            low_calorie=True,
            high_calorie=True
        )
    )
    def calorie_conflict(self):
        self.errors.append("Low & High calorie")

    # ------------------------------------------------------
    # MUSCLE GAIN
    # ------------------------------------------------------

    @Rule(
        ValidationFact(
            muscle_gain=True,
            high_protein=False
        )
    )
    def muscle_gain_conflict(self):
        self.errors.append("Muscle gain without protein")

def validate_food(engine, final):
    engine.reset()
    engine.errors = []
    engine.declare(ValidationFact(
        text_validate=final["_text_validate"],
        halal=final["halal"],
        vegetarian=final["vegetarian"],
        vegan=final["vegan"],
        contains_dairy=final["contains_dairy"],
        contains_eggs=final["contains_eggs"],
        contains_seafood=final["contains_seafood"],
        low_calorie=final["low_calorie"],
        high_calorie=final["high_calorie"],
        muscle_gain=final["muscle_gain"],
        high_protein=final["high_protein"],
    ))
    engine.run()
    # de-duplicate while preserving order, same effective output as the
    # original single-pass `errors` list (each condition can only add its
    # own message once, "Vegan conflict" being the only repeatable one).
    seen = []
    for e in engine.errors:
        (e not in seen) and seen.append(e)
    return seen


# ==========================================================
# Prompt (unchanged - Ollama classifies breakfast/lunch/dinner/snack)
# ==========================================================

def build_prompt(batch):
    foods = json.dumps(
        [
            {
                "food_id": f["food_id"],
                "food_name": f["food_name"],
                "food_category": f["food_category"],
                "food_type": f["food_type"],
                "ingredients": f["ingredients"],
            }
            for f in batch
        ],
        indent=2,
    )

    return f"""
You are a food classifier.

For each food return ONE object.

Return ONLY a JSON array.

Each object must contain ONLY:

food_id
breakfast
lunch
dinner
snack

Do not return any other fields.

The number of output objects MUST equal the number of input foods.

Foods:
{foods}
"""


def ask_llama(prompt):
    payload = {
        "model": MODEL,
        "prompt": prompt,
        "stream": False,
        "format": "json",
        "options": {"temperature": 0},
    }
    response = requests.post(OLLAMA_URL, json=payload, timeout=600)
    response.raise_for_status()
    return response.json()["response"]


def parse_response(text):
    text = text.strip()
    try:
        result = json.loads(text)
    except Exception:
        start = text.find("[")
        end = text.rfind("]")
        if start != -1 and end != -1:
            result = json.loads(text[start:end + 1])
        else:
            raise
    if isinstance(result, dict):
        result = [result]
    return result


# ==========================================================
# Main
# ==========================================================

foods = []
for _, row in df.iterrows():
    food = row.to_dict()
    food["food_id"] = int(row["fdc_id"])
    foods.append(food)

print(f"Prepared {len(foods)} foods")

output_file = open(OUTPUT_CSV, "w", newline="", encoding="utf-8")
writer = csv.DictWriter(output_file, fieldnames=CSV_COLUMNS, delimiter=";")
writer.writeheader()

review_file = open(REVIEW_CSV, "w", newline="", encoding="utf-8")
review_writer = csv.DictWriter(review_file, fieldnames=CSV_COLUMNS + ["errors"], delimiter=";")
review_writer.writeheader()

classification_engine = FoodClassificationEngine()
validation_engine = FoodValidationEngine()

for start in range(0, len(foods), BATCH_SIZE):

    batch = foods[start:start + BATCH_SIZE]

    print(f"\nProcessing {start + 1} - {start + len(batch)}")

    prompt = build_prompt(batch)

    success = False

    for attempt in range(MAX_RETRIES):

        try:
            response = ask_llama(prompt)
            results = parse_response(response)

            if isinstance(results, dict):
                if all(str(k).isdigit() for k in results.keys()):
                    normalized_results = {}
                    for food_id, data in results.items():
                        data["food_id"] = int(food_id)
                        normalized_results[int(food_id)] = data
                    results = normalized_results
                else:
                    if "food_id" not in results:
                        raise Exception("Ollama returned an object without food_id")
                    results = {int(results["food_id"]): results}

            elif isinstance(results, list):
                normalized_results = {}
                for r in results:
                    if "food_id" not in r:
                        raise Exception(f"Food object missing food_id: {r}")
                    food_id = int(r["food_id"])
                    normalized_results[food_id] = r
                results = normalized_results

            else:
                raise Exception(f"Unexpected Ollama response type: {type(results).__name__}")

            if len(results) != len(batch):
                raise Exception(f"Missing foods in response. Expected {len(batch)}, got {len(results)}")

            for i in range(len(batch)):

                rule_result = classify_food(classification_engine, batch[i])

                result = results.get(batch[i]["food_id"])

                if result is None:
                    raise Exception(f"Food {batch[i]['food_id']} missing from response")

                final = {
                    **batch[i],
                    **result,
                    **rule_result,
                    "food_id": batch[i]["food_id"],
                }

                errors = validate_food(validation_engine, final)

                if errors:
                    review = final.copy()
                    review["errors"] = ", ".join(errors)
                    review.pop("_text_rules", None)
                    review.pop("_text_allergen", None)
                    review.pop("_text_validate", None)
                    review_writer.writerow(review)
                    print(f"Review: {final['food_name']} -> {', '.join(errors)}")
                else:
                    row = final.copy()
                    row.pop("_text_rules", None)
                    row.pop("_text_allergen", None)
                    row.pop("_text_validate", None)
                    writer.writerow(row)
                    print(f"Saved: {final['food_name']}")

            success = True
            break

        except Exception as e:
            print(f"\n========== ATTEMPT {attempt + 1} FAILED ==========")
            print("Exception type:", type(e).__name__)
            print("Exception:", repr(e))
            traceback.print_exc()
            if "response" in locals():
                print("----- Llama response -----")
                print(response[:3000])
                print("--------------------------")
            print("==========================================\n")

    if not success:
        print("Skipping batch.")

output_file.close()
review_file.close()

print("\nFinished!")