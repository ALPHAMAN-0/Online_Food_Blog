# 6. Runtime view

Purpose: show four scenarios that matter most, step by step. Each diagram follows the code in
the file named under it.

## Scenario 1: member logs in with "Remember Me"

A member posts the login form. If "Remember Me" is ticked, the server stores a hash of a random
token and sets a cookie for 30 days.

Source: `MVC/controllers/auth/login.php`, `MVC/config/session.php`, `MVC/models/User.php`.

```mermaid
sequenceDiagram
    participant B as Browser
    participant F as Front controller
    participant L as Login controller
    participant U as User model
    participant D as Database
    B->>F: POST login with csrf_token and remember flag
    F->>F: session started from session.php
    F->>L: route login
    L->>L: csrf_check
    L->>U: find_by_email
    U->>D: SELECT from users by email
    D-->>U: user row
    L->>L: password_verify on hash
    L->>L: session_regenerate_id
    L->>L: store user_id name and role in session
    L->>U: set_remember_token with sha256 of random token
    U->>D: UPDATE users remember_token
    L-->>B: Set-Cookie remember_token for 30 days and redirect
```

On a later visit without a session, `app_session_start` in `MVC/config/session.php` reads the
`remember_token` cookie, hashes it, looks it up, and logs the user in again. A wrong password
gets the same generic message as an unknown email. The login controller has no attempt counter
(see [risk R-04](11-risks-and-technical-debt.md)).

## Scenario 2: member posts a review on a menu item (AJAX)

Source: `MVC/public/js/reviews.js`, `MVC/controllers/api/reviews_add.php`, `MVC/models/Review.php`.

```mermaid
sequenceDiagram
    participant B as Browser
    participant C as reviews_add controller
    participant M as Review model
    participant D as Database
    B->>C: POST api reviews add with CSRF token in header or body
    C->>C: csrf_check
    alt not a member
        C-->>B: JSON 403 Members only
    else member
        C->>C: check comment is not empty and at most 500 characters
        C->>D: find menu item
        alt menu item missing
            C-->>B: JSON 404
        else found
            C->>M: create with menu item id user id and comment
            M->>D: INSERT into reviews
            C-->>B: JSON ok with the new review
        end
    end
```

Points to note: the CSRF check comes first, so a request without a valid token never reaches the
member check. The comment is trimmed before the length check.

## Scenario 3: container starts and prepares the database

Source: `deploy/start.sh`, `MVC/database/install.php`, `MVC/database/Installer.php`.

```mermaid
sequenceDiagram
    participant V as Container runtime
    participant S as foodly-start script
    participant I as install.php
    participant R as Installer
    participant D as Database
    V->>S: start container
    S->>I: php install.php --seed with 25 s timeout
    I->>R: install with seed flag and admin password
    R->>D: GET_LOCK foodly_install
    R->>D: create tables if users table is missing
    R->>D: create hosting tables app_sessions and app_uploads
    R->>D: load seed.sql only if users table is empty
    R->>D: set admin password if ADMIN_PASSWORD is set and data was seeded
    R->>D: RELEASE_LOCK
    I-->>S: log lines
    S->>V: exec apache2-foreground
```

If the database is not reachable, or the install takes longer than 25 seconds, the start script
prints a message and Apache starts anyway. The lock wait inside the installer is 20 seconds.

## Scenario 4: visitor searches restaurants and menu items

Source: `MVC/public/js/search.js`, `MVC/controllers/api/search.php`, `MVC/models/Restaurant.php`,
`MVC/models/MenuItem.php`.

```mermaid
sequenceDiagram
    participant B as Browser
    participant A as search controller
    participant R as Restaurant model
    participant M as MenuItem model
    participant D as Database
    B->>A: GET api search with q location area
    A->>R: search with name location and area filters
    R->>D: SELECT restaurants with LIKE filters
    A->>M: search by name when q is not empty
    M->>D: SELECT menu items with LIKE filter
    A-->>B: JSON with restaurants and items
```

Search does not require login. Each restaurant filter uses `LIKE` with the user's text wrapped in
`%`. The `%` and `_` characters in the text are not escaped (see [risk R-11](11-risks-and-technical-debt.md)).

**Evidence:** `MVC/controllers/auth/login.php`, `MVC/config/session.php`, `MVC/controllers/api/reviews_add.php`,
`MVC/controllers/api/search.php`, `MVC/models/Restaurant.php`, `deploy/start.sh`, `MVC/database/Installer.php`
