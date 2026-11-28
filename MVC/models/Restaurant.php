<?php
// restaurants table model

class Restaurant {
    private $pdo;
    function __construct($pdo) { $this->pdo = $pdo; }

    function create($name, $location, $area, $bg, $goals) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO restaurants (name, location, area, short_background, goals)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$name, $location, $area, $bg, $goals]);
        return $this->pdo->lastInsertId();
    }

    function update($id, $name, $location, $area, $bg, $goals) {
        $stmt = $this->pdo->prepare(
            "UPDATE restaurants
             SET name=?, location=?, area=?, short_background=?, goals=?
             WHERE id=?"
        );
        $stmt->execute([$name, $location, $area, $bg, $goals, $id]);
    }

    function delete($id) {
        // cascade in schema kills menu_items
        $stmt = $this->pdo->prepare("DELETE FROM restaurants WHERE id=?");
        $stmt->execute([$id]);
    }

    function find($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM restaurants WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // restaurants have no photo column, so list cards use the newest menu photo
    // (the same one the restaurant page shows as its hero) as `cover_image`
    private const LIST_COLUMNS = "r.*,
        (SELECT m.image_path FROM menu_items m
          WHERE m.restaurant_id = r.id AND m.image_path IS NOT NULL AND m.image_path <> ''
          ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS cover_image";

    function all() {
        $stmt = $this->pdo->query(
            "SELECT " . self::LIST_COLUMNS . " FROM restaurants r ORDER BY r.created_at DESC, r.id DESC"
        );
        return $stmt->fetchAll();
    }

    // free-text search + optional filters. used by AJAX and normal list page.
    function search($q = '', $location = '', $area = '') {
        $sql = "SELECT " . self::LIST_COLUMNS . " FROM restaurants r WHERE 1=1";
        $params = [];
        if ($q !== '') {
            $sql .= " AND r.name LIKE ?";
            $params[] = '%' . $q . '%';
        }
        if ($location !== '') {
            $sql .= " AND r.location LIKE ?";
            $params[] = '%' . $location . '%';
        }
        if ($area !== '') {
            $sql .= " AND r.area LIKE ?";
            $params[] = '%' . $area . '%';
        }
        $sql .= " ORDER BY r.created_at DESC, r.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    function count_all() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM restaurants")->fetchColumn();
    }
}
