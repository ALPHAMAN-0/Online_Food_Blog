# 1. Introduction and goals

## Purpose

Foodly is an online food blog. Visitors browse restaurants and menu items.
Members post reviews and food experience posts. Admins manage restaurants,
menu items, members and all user content. The README says the app was built
for "Web Technologies Project 07", a course project (`README.md`).

## Key features

- **Accounts:** register, log in, log out, "Remember Me" auto-login, profile
  update with photo, password change (`README.md`, `MVC/controllers/auth/`,
  `MVC/controllers/profile/`).
- **Browse:** visitor home page, restaurant list with filters, restaurant page,
  menu item page with its reviews (`MVC/controllers/home/`,
  `MVC/controllers/restaurants/`, `MVC/controllers/menu/`).
- **Search:** AJAX search and filter for restaurants and menu items
  (`MVC/controllers/api/search.php`, `MVC/public/js/search.js`).
- **Reviews:** members post and delete reviews on menu items and on
  restaurants, over AJAX (`MVC/controllers/api/reviews_add.php`,
  `MVC/controllers/api/restaurant_reviews_add.php`).
- **Food experience:** members create, edit and delete posts, and comment on
  them (`MVC/controllers/foodexperience/`, `MVC/controllers/api/foodexp_comment_add.php`).
- **Admin:** dashboard, restaurant and menu CRUD with image upload, member
  removal, and moderation of reviews, posts and comments
  (`MVC/controllers/admin/`, and the admin files in `MVC/controllers/api/`).

## Quality goals

| Priority | Goal | Why (source) |
|----------|------|--------------|
| 1 | Security of accounts and user content | Hashed passwords, prepared statements, CSRF tokens, role checks (`README.md` Security section) |
| 2 | Runs on serverless hosts without a lasting disk | Sessions and uploads in MySQL, container start with self-install (`README.md` Deploying section) |
| 3 | Simple to read and change | No framework, no build step, few runtime dependencies (`README.md`, `composer.json`) |
| 4 | Behaviour is checked by automated tests | PHPUnit suites for unit, feature and live checks, run in CI (`phpunit.xml`, `.github/workflows/tests.yml`) |

Goals 3 and 4 are inferred from the project structure and the test setup.

## Stakeholders

| Stakeholder | Interest |
|-------------|----------|
| Visitors | Browse restaurants, menu items and posts |
| Members | Post reviews and food experiences, manage their profile |
| Admins | Manage restaurants, menu items, members and content |
| Repository maintainers | Change and deploy the code, keep the tests green |
| Course staff (inferred) | Assess the project, based on the "Project 07" name in `README.md` |
