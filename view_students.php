
<?php

require_once "config/database.php";

function calculateAge($date_of_birth)
{
    if (empty($date_of_birth)) {
        return "";
    }

    $birthDate = new DateTime($date_of_birth);
    $today = new DateTime();

    return $today->diff($birthDate)->y;
}

function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');
$student_id = strtoupper(trim($_GET['student_id'] ?? ''));

$student = null;
$clubs = [];
$error_message = "";

// =====================================
// View Student Details
// =====================================

if ($student_id !== '') {

    $sql = "SELECT
                s.*,
                d.department_name,
                se.session_name,
                b.batch_name,
                y.year_name,
                sm.semester_name
            FROM students s
            LEFT JOIN departments d
                ON s.department_id = d.department_id
            LEFT JOIN sessions se
                ON s.session_id = se.session_id
            LEFT JOIN batches b
                ON s.batch_id = b.batch_id
            LEFT JOIN years y
                ON s.year_id = y.year_id
            LEFT JOIN semesters sm
                ON s.semester_id = sm.semester_id
            WHERE s.student_id = ?";

    $stmt = $conn->prepare($sql);

    if ($stmt) {

        $stmt->bind_param("s", $student_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $student = $result->fetch_assoc();

        if (!$student) {
            $error_message = "Student not found.";
        }

        $stmt->close();

    } else {
        $error_message = "Query preparation failed.";
    }

    // Load Club Memberships

    if ($student !== null) {

        $club_sql = "SELECT c.club_name
                     FROM student_clubs sc
                     INNER JOIN clubs c
                        ON sc.club_id = c.club_id
                     WHERE sc.student_id = ?
                     ORDER BY c.club_id";

        $club_stmt = $conn->prepare($club_sql);

        if ($club_stmt) {

            $club_stmt->bind_param("s", $student_id);
            $club_stmt->execute();

            $club_result = $club_stmt->get_result();

            while ($club = $club_result->fetch_assoc()) {
                $clubs[] = $club['club_name'];
            }

            $club_stmt->close();
        }
    }
}

// =====================================
// Student List and Search
// =====================================

$result = null;

if ($student_id === '') {

    $sql = "SELECT
                students.*,
                departments.department_name,
                sessions.session_name,
                batches.batch_name,
                years.Year_name,
                semesters.semester_name
            FROM students
            LEFT JOIN departments
                ON students.department_id = departments.department_id
            LEFT JOIN sessions
                ON students.session_id = sessions.session_id
            LEFT JOIN batches
                ON students.batch_id = batches.batch_id
            LEFT JOIN years
                ON students.year_id = years.Year_id
            LEFT JOIN semesters
                ON students.semester_id = semesters.semester_id";

    if ($search !== '') {

        $sql .= " WHERE students.student_id = ?";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Failed to prepare student search.");
        }

        $stmt->bind_param("s", $search);
        $stmt->execute();

        $result = $stmt->get_result();

    } else {

        $result = $conn->query($sql);

    }

    if (!$result) {
        die("Failed to retrieve student data.");
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Information</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            width: 95%;
            max-width: 1400px;
            margin: 40px auto;
        }

        .header {
            background: #1f4e78;
            color: white;
            padding: 25px;
            border-radius: 10px 10px 0 0;
            text-align: center;
        }

        .header h1 {
            margin: 0 0 8px;
        }

        .header p {
            margin: 0;
        }

        .card {
            background: white;
            padding: 25px;
            margin-top: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-input {
            width: 300px;
            max-width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }

        button {
            padding: 10px 18px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            font-size: 14px;
        }

        .search-button {
            background: #1f4e78;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1200px;
        }

        th {
            background: #1f4e78;
            color: white;
            padding: 12px;
            text-align: left;
            white-space: nowrap;
        }

        td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            vertical-align: middle;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .student-image {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #ddd;
            display: block;
        }

        .no-image {
            color: #888;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            align-items: center;
            white-space: nowrap;
        }

        .view-button,
        .update-button,
        .delete-button {
            display: inline-block;
            min-width: 65px;
            padding: 7px 12px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
            text-align: center;
        }

        .view-button {
            background: #198754;
        }

        .update-button {
            background: #f0ad4e;
        }

        .delete-button {
            background: #dc3545;
        }

        .back-button {
            display: inline-block;
            margin-bottom: 15px;
            padding: 10px 18px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .student-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 20px;
        }

        .info-box {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            overflow-wrap: anywhere;
        }

        .info-box strong {
            display: block;
            margin-bottom: 6px;
            color: #1f4e78;
        }

        .detail-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        .actions {
            margin-top: 25px;
            display: flex;
            gap: 10px;
        }

        .message-error {
            color: #dc3545;
            background: #f8d7da;
            padding: 12px;
            border-radius: 6px;
            margin-top: 15px;
        }

        @media (max-width: 700px) {
            .container {
                width: 98%;
                margin: 15px auto;
            }

            .card {
                padding: 15px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-input {
                width: 100%;
            }

            .student-info {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Student Information</h1>
        <p>Manage Registered Students</p>
    </div>

    <?php if ($student_id === ''): ?>

        <!-- Student List -->

        <div class="card">

            <form method="GET" action="" class="search-form">

                <input
                    type="text"
                    name="search"
                    class="search-input"
                    placeholder="Enter Student ID"
                    value="<?php echo e($search); ?>"
                    oninput="if(this.value.trim() === '') {
                        window.location.href = 'view_students.php';
                    }"
                >

                <button type="submit" class="search-button">
                    Search
                </button>

            </form>

            <div class="table-wrapper">

                <table border="1" cellpadding="8" cellspacing="0">

                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>First Name</th>
                            <th>Middle Name</th>
                            <th>Last Name</th>
                            <th>Father Name</th>
                            <th>Mother Name</th>
                            <th>Date of Birth</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>Department</th>
                            <th>Session</th>
                            <th>Batch</th>
                            <th>Year</th>
                            <th>Semester</th>
                            <th>Image</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result->num_rows > 0): ?>

                        <?php while ($row = $result->fetch_assoc()): ?>

                            <tr>
                                <td><?php echo e($row['student_id']); ?></td>
                                <td><?php echo e($row['first_name']); ?></td>
                                <td><?php echo e($row['middle_name']); ?></td>
                                <td><?php echo e($row['last_name']); ?></td>
                                <td><?php echo e($row['father_name']); ?></td>
                                <td><?php echo e($row['mother_name']); ?></td>
                                <td><?php echo e($row['date_of_birth']); ?></td>
                                <td><?php echo calculateAge($row['date_of_birth']); ?></td>
                                <td><?php echo e($row['gender']); ?></td>
                                <td><?php echo e($row['phone']); ?></td>
                                <td><?php echo e($row['email']); ?></td>
                                <td><?php echo e($row['address']); ?></td>
                                <td><?php echo e($row['department_name'] ?? 'N/A'); ?></td>
                                <td><?php echo e($row['session_name'] ?? 'N/A'); ?></td>
                                <td><?php echo e($row['batch_name'] ?? 'N/A'); ?></td>
                                <td><?php echo e($row['Year_name'] ?? 'N/A'); ?></td>
                                <td><?php echo e($row['semester_name'] ?? 'N/A'); ?></td>

                                <td>
                                    <?php if (!empty($row['image_path'])): ?>
                                        <img
                                            src="<?php echo e($row['image_path']); ?>"
                                            alt="Student Image"
                                            class="student-image"
                                        >
                                    <?php else: ?>
                                        <span class="no-image">No image</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="action-buttons">

                                        <a
                                            href="view_students.php?student_id=<?php echo urlencode($row['student_id']); ?>"
                                            class="view-button"
                                        >
                                            View
                                        </a>

                                        <a
                                            href="update_student.php?student_id=<?php echo urlencode($row['student_id']); ?>"
                                            class="update-button"
                                        >
                                            Update
                                        </a>

                                        <a
                                            href="delete_student.php?student_id=<?php echo urlencode($row['student_id']); ?>"
                                            class="delete-button"
                                        >
                                            Delete
                                        </a>

                                    </div>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="19">No student records found.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>
        </div>

    <?php else: ?>

        <!-- Student Details -->

        <?php if (!empty($error_message)): ?>

            <div class="card message-error">
                <?php echo e($error_message); ?>
            </div>

        <?php elseif ($student !== null): ?>

            <div class="card">

                <a href="view_students.php" class="back-button">
                    Back to Student List
                </a>

                <h2>Student Details</h2>

                <div class="student-info">

                    <div class="info-box">
                        <strong>Student ID</strong>
                        <?php echo e($student['student_id']); ?>
                    </div>

                    <div class="info-box">
                        <strong>Full Name</strong>
                        <?php
                        echo e(trim(
                            ($student['first_name'] ?? '') . " " .
                            ($student['middle_name'] ?? '') . " " .
                            ($student['last_name'] ?? '')
                        ));
                        ?>
                    </div>

                    <div class="info-box">
                        <strong>Father Name</strong>
                        <?php echo e($student['father_name']); ?>
                    </div>

                    <div class="info-box">
                        <strong>Mother Name</strong>
                        <?php echo e($student['mother_name']); ?>
                    </div>

                    <div class="info-box">
                        <strong>Date of Birth</strong>
                        <?php echo e($student['date_of_birth']); ?>
                    </div>

                    <div class="info-box">
                        <strong>Age</strong>
                        <?php echo calculateAge($student['date_of_birth']); ?>
                    </div>

                    <div class="info-box">
                        <strong>Gender</strong>
                        <?php echo e($student['gender']); ?>
                    </div>

                    <div class="info-box">
                        <strong>Phone</strong>
                        <?php echo e($student['phone']); ?>
                    </div>

                    <div class="info-box">
                        <strong>Email</strong>
                        <?php echo e($student['email']); ?>
                    </div>

                    <div class="info-box">
                        <strong>Department</strong>
                        <?php echo e($student['department_name'] ?? 'N/A'); ?>
                    </div>

                    <div class="info-box">
                        <strong>Session</strong>
                        <?php echo e($student['session_name'] ?? 'N/A'); ?>
                    </div>

                    <div class="info-box">
                        <strong>Batch</strong>
                        <?php echo e($student['batch_name'] ?? 'N/A'); ?>
                    </div>

                    <div class="info-box">
                        <strong>Year</strong>
                        <?php echo e($student['year_name'] ?? 'N/A'); ?>
                    </div>

                    <div class="info-box">
                        <strong>Semester</strong>
                        <?php echo e($student['semester_name'] ?? 'N/A'); ?>
                    </div>

                    <div class="info-box">
                        <strong>Address</strong>
                        <?php echo nl2br(e($student['address'])); ?>
                    </div>

                    <div class="info-box">
                        <strong>Club Membership</strong>

                        <?php if (!empty($clubs)): ?>
                            <?php echo e(implode(", ", $clubs)); ?>
                        <?php else: ?>
                            No club selected.
                        <?php endif; ?>
                    </div>

                    <div class="info-box">
                        <strong>Student Image</strong>

                        <?php if (!empty($student['image_path'])): ?>
                            <img
                                src="<?php echo e($student['image_path']); ?>"
                                alt="Student Image"
                                class="detail-image"
                            >
                        <?php else: ?>
                            No image uploaded.
                        <?php endif; ?>
                    </div>

                </div>

                <div class="actions">

                    <a
                        href="update_student.php?student_id=<?php echo urlencode($student['student_id']); ?>"
                        class="update-button"
                    >
                        Update
                    </a>

                    <a
                        href="delete_student.php?student_id=<?php echo urlencode($student['student_id']); ?>"
                        class="delete-button"
                    >
                        Delete
                    </a>

                </div>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
