# C4 Level 4: Code, the core domain model

This page shows the main entities of the database and the PHP model classes that read and write
them. It is for developers. Only the fields and relations that `MVC/database/schema.sql` and the
models show are listed. Field names only: no values.

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string email
        +string password_hash
        +enum role
        +string profile_picture
        +string remember_token
    }
    class Restaurant {
        +int id
        +string name
        +string location
        +string area
    }
    class MenuItem {
        +int id
        +string name
        +decimal price
        +string image_path
    }
    class Review {
        +int id
        +text comment
    }
    class RestaurantReview {
        +int id
        +text comment
    }
    class FoodPost {
        +int id
        +string title
        +text content
        +enum post_type
    }
    class FoodComment {
        +int id
        +text comment
    }
    Restaurant "1" *-- "0..*" MenuItem : offers
    User "1" --> "0..*" Review : writes
    MenuItem "1" *-- "0..*" Review : has
    User "1" --> "0..*" RestaurantReview : writes
    Restaurant "1" *-- "0..*" RestaurantReview : has
    User "1" --> "0..*" FoodPost : writes
    FoodPost "1" *-- "0..*" FoodComment : has
    User "1" --> "0..*" FoodComment : writes
    Restaurant "0..1" --> "0..*" FoodPost : tagged in
    MenuItem "0..1" --> "0..*" FoodPost : tagged in
```

## Elements

| Entity | Table | Model class | Notes |
|--------|-------|-------------|-------|
| User | `users` | `MVC/models/User.php` | `role` is `admin` or `member`. Only the hash of the remember-me token is stored. |
| Restaurant | `restaurants` | `MVC/models/Restaurant.php` | Has a location and an area, both searched with `LIKE`. |
| MenuItem | `menu_items` | `MVC/models/MenuItem.php` | `price` is positive (`CHECK`). Deleted with its restaurant (`ON DELETE CASCADE`). |
| Review | `reviews` | `MVC/models/Review.php` | A member comment on a menu item. |
| RestaurantReview | `restaurant_reviews` | `MVC/models/RestaurantReview.php` | A member comment on a restaurant. |
| FoodPost | `food_experience_posts` | `MVC/models/FoodPost.php` | `post_type` is `restaurant`, `food` or `both`. Optional links to a restaurant and a menu item. |
| FoodComment | `food_experience_comments` | `MVC/models/FoodComment.php` | A comment on a food experience post. |

## Relationships

| From | To | Cardinality | Deletion (from the schema) |
|------|----|-------------|----------------------------|
| Restaurant | MenuItem | one to many | Cascade |
| User | Review | one to many | Cascade |
| MenuItem | Review | one to many | Cascade |
| User | RestaurantReview | one to many | Cascade |
| Restaurant | RestaurantReview | one to many | Cascade |
| User | FoodPost | one to many | Cascade |
| FoodPost | FoodComment | one to many | Cascade |
| User | FoodComment | one to many | Cascade |
| Restaurant | FoodPost | optional, one to many | Set to NULL |
| MenuItem | FoodPost | optional, one to many | Set to NULL |

Hosting tables `app_sessions` and `app_uploads` (in `MVC/database/hosting.sql`) are not part of
the domain model. They hold session data and uploaded image bytes.

**Evidence:** `MVC/database/schema.sql`, `MVC/database/hosting.sql`, `MVC/models/*.php`
