<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// CORS Preflight
if ($_SERVER['REQUEST_METHOD'] === "OPTIONS") {
    http_response_code(200);
    exit;
}

// Koneksi Database
$conn = new mysqli("localhost", "root", "", "sekolah");
if ($conn->connect_error) {
    echo json_encode(["error" => $conn->connect_error]);
    exit;
}

$table  = $_GET['table'] ?? null;
$id     = $_GET['id'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents("php://input"), true) ?: [];

// Daftar tabel yang diizinkan
$allowedTables = ["students", "classes", "teachers", "subjects", "enrollments", "grades", "attendance", "rooms", "parents", "schedules"];
if (!in_array($table, $allowedTables)) {
    echo json_encode(["error" => "Table '$table' not allowed"]);
    exit;
}

/* =================== DEFAULT GET =================== */
if ($method === "GET" && $table !== "grades" && $table !== "attendance" && $table !== "schedules") {
    if ($id) {
        $stmt = $conn->prepare("SELECT * FROM $table WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc());
    } else {
        $result = $conn->query("SELECT * FROM $table ORDER BY id DESC");
        $data = [];
        while ($row = $result->fetch_assoc()) $data[] = $row;
        echo json_encode($data);
    }
    exit;
}

/* =================== STUDENTS =================== */
if ($table === "students") {

    if ($method === "POST") {
        $stmt = $conn->prepare("
            INSERT INTO students (nis, full_name, birth_date, gender, parent_id, class_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssssii",
            $input['nis'], $input['full_name'], $input['birth_date'],
            $input['gender'], $input['parent_id'], $input['class_id']
        );
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("
            UPDATE students 
            SET nis=?, full_name=?, birth_date=?, gender=?, parent_id=?, class_id=?
            WHERE id=?
        ");
        $stmt->bind_param("ssssiii",
            $input['nis'], $input['full_name'], $input['birth_date'],
            $input['gender'], $input['parent_id'], $input['class_id'], $id
        );
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM students WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

/* =================== TEACHERS =================== */
if ($table === "teachers") {

    if ($method === "POST") {
        $stmt = $conn->prepare("INSERT INTO teachers (full_name, email, phone, address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $input['full_name'], $input['email'], $input['phone'], $input['address']);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("UPDATE teachers SET full_name=?, email=?, phone=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $input['full_name'], $input['email'], $input['phone'], $input['address'], $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM teachers WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

/* =================== CLASSES =================== */
if ($table === "classes") {

    // GET (ambil semua / satu)
    if ($method === "GET") {
        if ($id) {
            $stmt = $conn->prepare("
                SELECT c.id, c.name, c.homeroom_teacher_id,
                       t.name AS homeroom_teacher
                FROM classes c
                LEFT JOIN teachers t ON c.homeroom_teacher_id = t.id
                WHERE c.id = ?
            ");
            $stmt->bind_param("i", $id);
        } else {
            $stmt = $conn->prepare("
                SELECT c.id, c.name, c.homeroom_teacher_id,
                       t.name AS homeroom_teacher
                FROM classes c
                LEFT JOIN teachers t ON c.homeroom_teacher_id = t.id
                ORDER BY c.id ASC
            ");
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];

        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        echo json_encode($id ? $data[0] : $data);
        exit;
    }

    // POST (tambah kelas)
    if ($method === "POST") {
        $stmt = $conn->prepare("
            INSERT INTO classes (name, homeroom_teacher_id)
            VALUES (?, ?)
        ");
        $stmt->bind_param("si", $input['name'], $input['homeroom_teacher_id']);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    // PUT (update kelas)
    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("
            UPDATE classes
            SET name=?, homeroom_teacher_id=?
            WHERE id=?
        ");
        $stmt->bind_param("sii", $input['name'], $input['homeroom_teacher_id'], $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    // DELETE
    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM classes WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

/* =================== SUBJECTS =================== */
if ($table === "subjects") {

    if ($method === "POST") {
        $stmt = $conn->prepare("INSERT INTO subjects (code, name, description) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $input['code'], $input['name'], $input['description']);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("UPDATE subjects SET code=?, name=?, description=? WHERE id=?");
        $stmt->bind_param("sssi", $input['code'], $input['name'], $input['description'], $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM subjects WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

/* =================== ENROLLMENTS =================== */
if ($table === "enrollments") {

    if ($method === "POST") {
        $stmt = $conn->prepare("INSERT INTO enrollments (student_id, class_id, year, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $input['student_id'], $input['class_id'], $input['year'], $input['status']);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("UPDATE enrollments SET student_id=?, class_id=?, year=?, status=? WHERE id=?");
        $stmt->bind_param("iissi", $input['student_id'], $input['class_id'], $input['year'], $input['status'], $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM enrollments WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

/* =================== GRADES =================== */
if ($table === "grades") {

    if ($method === "GET") {
        $result = $conn->query("
            SELECT grades.*, subjects.name AS subject_name, teachers.full_name AS teacher_name 
            FROM grades
            LEFT JOIN subjects ON grades.subject_id = subjects.id
            LEFT JOIN teachers ON grades.teacher_id = teachers.id
            ORDER BY grades.id DESC
        ");
        $data = [];
        while ($row = $result->fetch_assoc()) $data[] = $row;
        echo json_encode($data);
        exit;
    }

    if ($method === "POST") {
        $stmt = $conn->prepare("
            INSERT INTO grades (enrollment_id, subject_id, teacher_id, score, type)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiiss", $input['enrollment_id'], $input['subject_id'], $input['teacher_id'], $input['score'], $input['type']);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("
            UPDATE grades SET enrollment_id=?, subject_id=?, teacher_id=?, score=?, type=? WHERE id=?
        ");
        $stmt->bind_param("iiissi", $input['enrollment_id'], $input['subject_id'], $input['teacher_id'], $input['score'], $input['type'], $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM grades WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

/* =================== ATTENDANCE =================== */
if ($table === "attendance") {

    // ✅ GET ONE
    if ($method === "GET" && $id) {
        $stmt = $conn->prepare("
            SELECT 
                a.*, 
                s.full_name AS student_name
            FROM attendance a
            LEFT JOIN enrollments e ON a.enrollment_id = e.id
            LEFT JOIN students s ON e.student_id = s.id
            WHERE a.id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc());
        exit;
    }

    // ✅ GET ALL
    if ($method === "GET") {
        $result = $conn->query("
            SELECT 
                a.*, 
                s.full_name AS student_name
            FROM attendance a
            LEFT JOIN enrollments e ON a.enrollment_id = e.id
            LEFT JOIN students s ON e.student_id = s.id
            ORDER BY a.date DESC
        ");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    // ✅ INSERT
    if ($method === "POST") {
        $stmt = $conn->prepare("
            INSERT INTO attendance (enrollment_id, date, status, note) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "isss", 
            $input['enrollment_id'], 
            $input['date'], 
            $input['status'], 
            $input['note']
        );
        $stmt->execute();
        echo json_encode(["status" => "OK", "message" => "Attendance added successfully"]);
        exit;
    }

    // ✅ UPDATE (Perbaikan: 'notes' → 'note')
    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("
            UPDATE attendance 
            SET enrollment_id = ?, date = ?, status = ?, note = ? 
            WHERE id = ?
        ");
        $stmt->bind_param(
            "isssi", 
            $input['enrollment_id'], 
            $input['date'], 
            $input['status'], 
            $input['note'], 
            $id
        );
        $stmt->execute();
        echo json_encode(["status" => "OK", "message" => "Attendance updated successfully"]);
        exit;
    }

    // ✅ DELETE
    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM attendance WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK", "message" => "Attendance deleted successfully"]);
        exit;
    }
}

/* =================== ROOMS (FIXED) =================== */
if ($table === "rooms") {

    if ($method === "GET") {
        $result = $conn->query("SELECT * FROM rooms ORDER BY id DESC");
        $data = [];
        while ($row = $result->fetch_assoc()) $data[] = $row;
        echo json_encode($data);
        exit;
    }

    if ($method === "POST") {
        $stmt = $conn->prepare("INSERT INTO rooms (room_code, room_name, capacity, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssis", $input['room_code'], $input['room_name'], $input['capacity'], $input['description']);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("UPDATE rooms SET room_code=?, room_name=?, capacity=?, description=? WHERE id=?");
        $stmt->bind_param("ssisi", $input['room_code'], $input['room_name'], $input['capacity'], $input['description'], $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM rooms WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

/* =================== PARENTS =================== */
if ($table === "parents") {
    if ($method === "POST") {
        $stmt = $conn->prepare("INSERT INTO parents (full_name, phone, address) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $input['full_name'], $input['phone'], $input['address']);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("UPDATE parents SET full_name=?, phone=?, address=? WHERE id=?");
        $stmt->bind_param("sssi", $input['full_name'], $input['phone'], $input['address'], $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM parents WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

/* =================== SCHEDULES =================== */
if ($table === "schedules") {

    // ✅ GET ONE
    if ($method === "GET" && $id) {
        $stmt = $conn->prepare("
            SELECT sc.*, 
                   c.name AS class_name, 
                   s.name AS subject_name, 
                   t.full_name AS teacher_name,
                   r.name AS room_name
            FROM schedules sc
            LEFT JOIN classes c ON sc.class_id = c.id
            LEFT JOIN subjects s ON sc.subject_id = s.id
            LEFT JOIN teachers t ON sc.teacher_id = t.id
            LEFT JOIN rooms r ON sc.room_id = r.id
            WHERE sc.id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc());
        exit;
    }

    // ✅ GET ALL
    if ($method === "GET") {
        $result = $conn->query("
            SELECT sc.*, 
                   c.name AS class_name, 
                   s.name AS subject_name, 
                   t.full_name AS teacher_name,
                   r.name AS room_name
            FROM schedules sc
            LEFT JOIN classes c ON sc.class_id = c.id
            LEFT JOIN subjects s ON sc.subject_id = s.id
            LEFT JOIN teachers t ON sc.teacher_id = t.id
            LEFT JOIN rooms r ON sc.room_id = r.id
            ORDER BY FIELD(sc.day, 'Mon','Tue','Wed','Thu','Fri','Sat')
        ");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    // ✅ INSERT
    if ($method === "POST") {
        $stmt = $conn->prepare("
            INSERT INTO schedules (class_id, subject_id, teacher_id, room_id, day, start_time, end_time)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "iiiisss",
            $input['class_id'],
            $input['subject_id'],
            $input['teacher_id'],
            $input['room_id'],
            $input['day'],
            $input['start_time'],
            $input['end_time']
        );
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    // ✅ UPDATE
    if ($method === "PUT" && $id) {
        $stmt = $conn->prepare("
            UPDATE schedules 
            SET class_id=?, subject_id=?, teacher_id=?, room_id=?, day=?, start_time=?, end_time=?
            WHERE id=?
        ");
        $stmt->bind_param(
            "iiiisssi",
            $input['class_id'],
            $input['subject_id'],
            $input['teacher_id'],
            $input['room_id'],
            $input['day'],
            $input['start_time'],
            $input['end_time'],
            $id
        );
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }

    // ✅ DELETE
    if ($method === "DELETE" && $id) {
        $stmt = $conn->prepare("DELETE FROM schedules WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "OK"]);
        exit;
    }
}

echo json_encode(["error" => "Invalid request"]);
$conn->close();
