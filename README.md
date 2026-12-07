# Avocado – Personalized Rule-Based AI Meal Planning App

Avocado is a personalized meal-planning application that combines food classification with a rule-based recommendation system to generate meal plans based on user requirements.

The project explores the integration of AI-assisted food classification, expert systems, and a web backend.

## Features

### Food Classification
- Food classification using Ollama.
- Food data processing and classification.
- Structured food information for the meal-planning system.

### Rule-Based Meal Planning
- Expert system implemented using Experta.
- Personalized meal-plan generation through predefined rules.
- Nutritional requirements and meal distribution.
- Rule-based decisions rather than LLM-generated meal plans.

### Backend
- Laravel application.
- REST API backend.
- MySQL database integration.
- Backend services for application functionality.

## Project Structure

- `meal_engine_3.py` – Python meal-planning engine.
- `project2_1.py` – Python food classification and related processing.
- `ParallelProgramming/` – Laravel backend application.

## Technologies

- Python
- Ollama
- Experta
- PHP
- Laravel
- MySQL

## Backend Setup

Navigate to the backend directory:

`cd ParallelProgramming`

Install PHP dependencies:

`composer install`

Create your environment file:

`copy .env.example .env`

Generate the Laravel application key:

`php artisan key:generate`

Configure your database credentials in `.env`, then run:

`php artisan migrate`

Start the development server:

`php artisan serve`

## Python Components

The Python scripts are located in the project root.

Their execution may require Python dependencies and a configured Ollama installation. Refer to the source files for their specific configuration.

## Project Goal

The goal of Avocado is to demonstrate how traditional rule-based expert systems can be integrated with AI-assisted food classification and a backend application to support personalized meal planning.

## Author

Created by Hala Almohammad.
