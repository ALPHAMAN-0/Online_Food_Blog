# 1. Introduction and goals

Purpose: say what Foodly is, what it must do, and which qualities matter most.

## Purpose

Foodly is an online food blog. Visitors browse restaurants and menu items. Members post reviews
on menu items and restaurants, and share food experience posts with comments. Admins manage
restaurants, menu items, members and the content that members write. The README says the app was
built for "Web Technologies Project 07", a course project (`README.md`).

## Requirements overview

The key features are below. The full list, with IDs, sources and tests, is in the
[RTM](../05-rtm/README.md) (FR-01 to FR-20 and NFR-01 to NFR-13).

- **Accounts:** register, log in, log out, "Remember Me" auto-login, profile update with a
  photo, password change (FR-05 to FR-09).
- **Browse:** home page, restaurant list with filters, restaurant page, menu item page with its
  reviews (FR-01 to FR-03).
- **Search:** AJAX search and filter for restaurants and menu items (FR-04).
- **Reviews:** members post and delete reviews on menu items and restaurants over AJAX (FR-10, FR-11).
- **Food experience:** members create, edit and delete posts, and comment on them (FR-12, FR-13).
- **Admin:** dashboard, restaurant and menu CRUD with image upload, member removal, and
  moderation of reviews, posts and comments (FR-14 to FR-18).

## Quality goals

| Priority | Goal | Motivation and evidence |
|----------|------|-------------------------|
| 1 | Security of accounts and user content | Hashed passwords, prepared statements, CSRF tokens, role checks. NFR-01 to NFR-06 ([RTM](../05-rtm/README.md#non-functional-requirements)). Source: `README.md` (Security section). |
| 2 | Runs on serverless hosts without a lasting disk | Sessions and uploads in MySQL, container start with self-install. NFR-07, NFR-08. Source: `README.md` (Deploying section). |
| 3 | Simple to read and change | No framework, no build step, few runtime dependencies. Source: `README.md` (Tech stack), `composer.json`. Motivation (inferred). |
| 4 | Behaviour is checked by automated tests | PHPUnit suites for unit, feature and live checks, run in CI. Source: `phpunit.xml`, `.github/workflows/tests.yml`. Motivation (inferred). |

## Stakeholders

| Role | Expectation |
|------|-------------|
| Visitor | Browse restaurants, menu items and food posts; search |
| Member | Post reviews and food experience posts; manage the profile |
| Admin | Manage restaurants, menu items, members and content |
| Maintainer | Change and deploy the code; keep the tests passing |
| Course staff (inferred) | Assess the project, based on the "Project 07" name in `README.md` |

**Evidence:** `README.md`, `composer.json`, `phpunit.xml`, `.github/workflows/tests.yml`,
`MVC/controllers/`
