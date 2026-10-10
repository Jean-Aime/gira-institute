<?php
class Course {
    private $conn;
    private $table_name = "courses";

    public $id;
    public $title;
    public $description;
    public $instructor_id;
    public $price;
    public $image;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " SET title=:title, description=:description, instructor_id=:instructor_id, price=:price, image=:image";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":instructor_id", $this->instructor_id);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":image", $this->image);
        
        return $stmt->execute();
    }

    public function readAll() {
        $query = "SELECT c.*, u.username as instructor_name FROM " . $this->table_name . " c LEFT JOIN users u ON c.instructor_id = u.id ORDER BY c.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT c.*, u.username as instructor_name FROM " . $this->table_name . " c LEFT JOIN users u ON c.instructor_id = u.id WHERE c.id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->instructor_id = $row['instructor_id'];
            $this->price = $row['price'];
            $this->image = $row['image'];
            return true;
        }
        return false;
    }

    public function enroll($user_id) {
        $query = "INSERT INTO enrollments SET user_id=:user_id, course_id=:course_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":course_id", $this->id);
        return $stmt->execute();
    }

    public function isEnrolled($user_id) {
        $query = "SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->bindParam(2, $this->id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function getEnrolledCourses($user_id) {
        $query = "SELECT c.*, e.progress FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->execute();
        return $stmt;
    }
}
?>