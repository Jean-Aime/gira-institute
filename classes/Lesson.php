<?php
class Lesson {
    private $conn;
    private $table_name = "lessons";

    public $id;
    public $course_id;
    public $title;
    public $content;
    public $video_url;
    public $order_num;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " SET course_id=:course_id, title=:title, content=:content, video_url=:video_url, order_num=:order_num";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":course_id", $this->course_id);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":video_url", $this->video_url);
        $stmt->bindParam(":order_num", $this->order_num);
        
        return $stmt->execute();
    }

    public function getByCourse($course_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE course_id = ? ORDER BY order_num ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $course_id);
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->course_id = $row['course_id'];
            $this->title = $row['title'];
            $this->content = $row['content'];
            $this->video_url = $row['video_url'];
            $this->order_num = $row['order_num'];
            return true;
        }
        return false;
    }
}
?>