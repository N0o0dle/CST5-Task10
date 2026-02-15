<?php
include "connection.php";

// --- 1. AUTOMATICALLY CREATE TABLE (IF NOT EXISTS) ---
$tableSql = "CREATE TABLE IF NOT EXISTS entries (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Title VARCHAR(255) NOT NULL,
    Content TEXT NOT NULL,
    EntryDate DATE NOT NULL
)";
if (!mysqli_query($conn, $tableSql)) {
    die("Error creating table: " . mysqli_error($conn));
}

// --- 2. HANDLE DELETE ---
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete']; // Security: Cast to integer
    $sql = "DELETE FROM entries WHERE Id='$deleteId'";
    mysqli_query($conn, $sql);
    header("Location: index.php"); // Redirect to clear URL
    exit;
}

// --- 3. HANDLE EDIT (FETCH DATA) ---
$editId = '';
$Title = '';
$Content = '';
$EntryDate = date('Y-m-d'); // Default to today

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $result_edit = mysqli_query($conn, "SELECT * FROM entries WHERE Id='$editId'");
    $row_edit = mysqli_fetch_assoc($result_edit);
    
    if ($row_edit) {
        $Title = $row_edit['Title'];
        $Content = $row_edit['Content'];
        $EntryDate = $row_edit['EntryDate'];
    }
}

// --- 4. HANDLE FORM SUBMISSION (ADD OR UPDATE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Security: Escape inputs
    $Title = mysqli_real_escape_string($conn, $_POST['Title']);
    $Content = mysqli_real_escape_string($conn, $_POST['Content']);
    $EntryDate = mysqli_real_escape_string($conn, $_POST['EntryDate']);
    
    // Check if we are editing an existing ID
    $saveId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

    if ($saveId > 0) {
        // UPDATE
        $sql = "UPDATE entries SET 
                    Title='$Title', 
                    Content='$Content', 
                    EntryDate='$EntryDate' 
                WHERE Id='$saveId'";
    } else {
        // ADD NEW
        $sql = "INSERT INTO entries (Title, Content, EntryDate)
                VALUES ('$Title', '$Content', '$EntryDate')";
    }

    if (mysqli_query($conn, $sql)) {
        header("Location: index.php");
        exit;
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// --- 5. GET ALL ENTRIES ---
$result = mysqli_query($conn, "SELECT * FROM entries ORDER BY EntryDate DESC, Id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Journal</title>
    <link rel="stylesheet" href="styles.css"/>
</head>
<body>

    <h1 class="titol" style="text-align:center;">Daily Journal</h1>

    <form method="POST" action="<?php echo $editId ? '?edit='.$editId : 'index.php'; ?>">
        <label><b>Title</b></label>
        <input type="text" name="Title" value="<?php echo htmlspecialchars($Title); ?>" required>

        <label><b>Content</b></label>
        <textarea name="Content" rows="5" required><?php echo htmlspecialchars($Content); ?></textarea>

        <label><b>Date</b></label>
        <input type="date" name="EntryDate" value="<?php echo $EntryDate; ?>" required>

        <button type="submit"><?php echo $editId ? 'Update Entry' : 'Add Entry'; ?></button>
        
        <?php if($editId): ?>
            <a href="index.php"><button type="button" class="cancel">Cancel</button></a>
        <?php endif; ?>
    </form>

    <hr>

    <h2>All Entries</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Content</th>
                <th>Entry Date</th>
                <th></th> </tr>
        </thead>
        <tbody>
            <?php
            if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $dateDisplay = date("M j, Y", strtotime($row['EntryDate']));
                    
                    echo "<tr>";
                    echo "<td>" . $row['Id'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['Title']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['Content']) . "</td>";
                    echo "<td>" . $dateDisplay . "</td>";
                    
                    // The Action Buttons (Edit | Delete)
                    echo "<td>
                            <a href='?edit=".$row['Id']."' class='action-link'>Edit</a> | 
                            <a href='?delete=".$row['Id']."' class='action-link delete-link' onclick='return confirm(\"Are you sure you want to delete this entry?\")'>Delete</a>
                          </td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5' style='text-align:center;'>No entries found.</td></tr>";
            }
            ?>
        </tbody>
    </table>

</body>
</html>